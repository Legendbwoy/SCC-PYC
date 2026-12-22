<?php

declare(strict_types=1);

namespace App\Modules\Payments\Services;

use App\Models\User;
use App\Modules\Accounting\Contracts\AccountingPostingServiceInterface;
use App\Modules\Accounting\DTOs\JournalLineData;
use App\Modules\Accounting\Models\FinancialApproval;
use App\Modules\Contributions\Contracts\ObligationAllocationServiceInterface;
use App\Modules\Contributions\Enums\ObligationStatus;
use App\Modules\Contributions\Models\ContributionCampaign;
use App\Modules\Contributions\Models\MemberObligation;
use App\Modules\Events\Models\PycEvent;
use App\Modules\Membership\Models\Member;
use App\Modules\Notifications\DTOs\DispatchNotificationData;
use App\Modules\Notifications\DTOs\NotificationRecipient;
use App\Modules\Notifications\Notifications\PortalAlertNotification;
use App\Modules\Notifications\Services\NotificationOrchestrator;
use App\Modules\Payments\Contracts\PaymentGatewayInterface;
use App\Modules\Payments\Models\Payment;
use App\Modules\Payments\Models\PaymentAllocation;
use App\Modules\Payments\Models\PaymentWebhook;
use App\Modules\Payments\Models\Receipt;
use App\Modules\Payments\Models\Refund;
use App\Modules\Payments\Models\Settlement;
use App\Support\Audit\AuditLogger;
use App\Support\Security\MakerCheckerGuard;
use App\Support\Security\PycPermission;
use App\Support\Shared\ReferenceGenerator;
use App\Support\Shared\ReferenceType;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Coordinates Paystack online checkout/verification, manual cash maker-checker workflow,
 * obligation allocations, sole-authority journal posting, receipts, refunds, and settlements (Spec Section 7 & 12.3).
 */
class PaymentService
{
    public function __construct(
        private readonly PaymentGatewayInterface $paymentGateway,
        private readonly PaystackService $paystackWebhookVerifier,
        private readonly ObligationAllocationServiceInterface $allocationService,
        private readonly AccountingPostingServiceInterface $postingService,
        private readonly ReceiptService $receiptService,
        private readonly MakerCheckerGuard $makerCheckerGuard,
        private readonly ReferenceGenerator $referenceGenerator,
        private readonly NotificationOrchestrator $notificationOrchestrator,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @param  list<array{obligation_id: int, amount_pesewas: int}>  $requestedAllocations
     * @return array{payment: Payment, authorization_url: string}
     */
    public function initializeOnlinePayment(
        Member $member,
        int $amountPesewas,
        array $requestedAllocations = [],
        ?User $actor = null,
    ): array {
        if ($amountPesewas <= 0) {
            throw new InvalidArgumentException('Payment amount must be greater than zero pesewas.');
        }

        $email = $member->email ?: $actor?->email;
        if (empty($email)) {
            throw new InvalidArgumentException('An email address is required to initialize Paystack checkout.');
        }

        $reference = $this->referenceGenerator->next(ReferenceType::Payment);

        $payment = Payment::query()->create([
            'reference' => $reference,
            'member_id' => $member->id,
            'amount_pesewas' => $amountPesewas,
            'currency' => 'GHS',
            'method' => 'paystack',
            'payment_status' => 'pending',
            'approval_status' => 'not_required',
            'requested_allocations' => $requestedAllocations !== [] ? $requestedAllocations : null,
            'recorded_by' => $actor?->id,
        ]);

        $checkout = $this->paymentGateway->initializeTransaction(
            reference: $reference,
            email: $email,
            amountPesewas: $amountPesewas,
            currency: 'GHS',
            metadata: [
                'member_id' => $member->id,
                'member_number' => $member->member_number,
                'payment_id' => $payment->id,
            ],
        );

        $payment->update([
            'provider_authorization_url' => $checkout['authorization_url'],
        ]);

        $this->auditLogger->log(
            event: 'payments.paystack_initialized',
            category: 'finance',
            description: "Initialized Paystack payment [{$payment->reference}] ({$payment->amountMoney()->format()}) for [{$member->member_number}].",
            auditable: $payment,
            actor: $actor,
        );

        return [
            'payment' => $payment->fresh() ?? $payment,
            'authorization_url' => $checkout['authorization_url'],
        ];
    }

    /**
     * Verifies a Paystack transaction reference server-side, validates amount/currency,
     * allocates obligations, posts balanced journal lines, issues receipt once, and notifies post-commit.
     */
    public function verifyOnlinePayment(string $reference, ?User $actor = null): Payment
    {
        $verification = $this->paymentGateway->verifyTransaction($reference);
        $mismatchError = null;
        $failedError = null;

        [$payment, $receipt] = DB::transaction(function () use ($reference, $verification, $actor, &$mismatchError, &$failedError): array {
            $locked = Payment::query()
                ->with(['member.account', 'receipt'])
                ->where('reference', $reference)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->payment_status === 'posted') {
                return [$locked, $locked->receipt];
            }

            if ($locked->method !== 'paystack') {
                throw new InvalidArgumentException('Only online Paystack payments can be verified via Paystack.');
            }

            if (! $verification['verified']) {
                $locked->update(['payment_status' => 'failed']);
                $failedError = "Paystack verification failed for reference [{$reference}] (status: {$verification['status']}).";

                return [$locked, null];
            }

            // Spec Section 7.3 & 17.2: Never trust client amount/currency — validate strictly against provider API
            if ($verification['currency'] !== $locked->currency || $verification['amount_pesewas'] !== $locked->amount_pesewas) {
                $locked->update(['payment_status' => 'failed']);

                $this->auditLogger->log(
                    event: 'security.payment_verification_mismatch',
                    category: 'security',
                    description: "Blocked Paystack verification mismatch on [{$locked->reference}]: expected {$locked->currency} {$locked->amount_pesewas}p, provider returned {$verification['currency']} {$verification['amount_pesewas']}p.",
                    auditable: $locked,
                    actor: $actor,
                );

                $mismatchError = 'Payment verification mismatch: amount or currency did not match expected payment record.';

                return [$locked, null];
            }

            $locked->update([
                'payment_status' => 'verified',
                'provider_reference' => $verification['provider_reference'],
                'verified_at' => now(),
            ]);

            $receipt = $this->allocatePostAndReceipt($locked, '1030', $actor);

            return [$locked->fresh(['receipt', 'allocations', 'journalEntry']), $receipt];
        });

        if ($failedError !== null) {
            throw new InvalidArgumentException($failedError);
        }

        if ($mismatchError !== null) {
            throw new InvalidArgumentException($mismatchError);
        }

        // Critical Payment Notification Rule (Spec Section 10.18): dispatch ONLY after commit, fail-safely!
        if ($receipt instanceof Receipt && $payment instanceof Payment) {
            $this->dispatchReceiptNotifications($payment, $receipt, false, $actor);
        }

        return $payment;
    }

    /**
     * Validates Paystack HMAC-SHA512 signature, deduplicates provider event ID, and verifies server-side (Spec 13.7).
     */
    public function handlePaystackWebhook(string $rawPayload, string $signature): PaymentWebhook
    {
        if (! $this->paystackWebhookVerifier->verifySignature($rawPayload, $signature)) {
            throw new AuthorizationException('Invalid Paystack webhook signature.');
        }

        $decoded = json_decode($rawPayload, true);
        if (! is_array($decoded)) {
            throw new InvalidArgumentException('Malformed webhook JSON payload.');
        }

        $eventType = (string) ($decoded['event'] ?? 'unknown');
        $reference = (string) data_get($decoded, 'data.reference', '');
        $providerEventId = (string) (data_get($decoded, 'data.id') ?: ($eventType.':'.$reference));
        $payloadHash = hash('sha256', $rawPayload);

        try {
            $webhook = PaymentWebhook::query()->create([
                'provider' => 'paystack',
                'provider_event_id' => $providerEventId,
                'event_type' => $eventType,
                'reference' => $reference !== '' ? $reference : null,
                'payload_hash' => $payloadHash,
                'payload' => $decoded,
                'processing_status' => 'received',
            ]);
        } catch (QueryException) {
            return PaymentWebhook::query()
                ->where('provider', 'paystack')
                ->where('provider_event_id', $providerEventId)
                ->firstOrFail();
        }

        if ($eventType !== 'charge.success' || $reference === '') {
            $webhook->update([
                'processing_status' => 'ignored',
                'processed_at' => now(),
            ]);

            return $webhook;
        }

        try {
            $this->verifyOnlinePayment($reference);
            $webhook->update([
                'processing_status' => 'processed',
                'processed_at' => now(),
            ]);
        } catch (\Throwable $e) {
            $webhook->update([
                'processing_status' => 'failed',
                'processed_at' => now(),
                'error_message' => $e->getMessage(),
            ]);
        }

        return $webhook;
    }

    /**
     * Records a manual cash payment awaiting independent maker-checker approval (Spec Section 7.2 & 7.3).
     *
     * @param  list<array{obligation_id: int, amount_pesewas: int}>  $requestedAllocations
     */
    public function recordCashPayment(
        ?Member $member,
        int $amountPesewas,
        User $recorder,
        ?string $notes = null,
        array $requestedAllocations = [],
        ?string $donorName = null,
        ?string $donorPhone = null,
        string $paymentType = 'dues',
        ?int $eventId = null,
    ): Payment {
        if (! $recorder->can(PycPermission::PaymentsRecordCash->value)) {
            throw new AuthorizationException('You are not authorized to record manual cash payments.');
        }

        if ($amountPesewas <= 0) {
            throw new InvalidArgumentException('Cash payment amount must be greater than zero pesewas.');
        }

        $cleanDonorName = $member === null && trim((string) $donorName) !== '' ? trim((string) $donorName) : null;
        $cleanDonorPhone = $member === null && trim((string) $donorPhone) !== '' ? trim((string) $donorPhone) : null;
        $isAnonymous = $member === null && $cleanDonorName === null;
        $cleanType = in_array($paymentType, ['dues', 'event'], true) ? $paymentType : 'dues';

        $payment = DB::transaction(function () use ($member, $isAnonymous, $cleanDonorName, $cleanDonorPhone, $cleanType, $eventId, $amountPesewas, $recorder, $notes, $requestedAllocations): Payment {
            $reference = $this->referenceGenerator->next(ReferenceType::Payment);

            $created = Payment::query()->create([
                'reference' => $reference,
                'member_id' => $member?->id,
                'is_anonymous' => $isAnonymous,
                'donor_name' => $cleanDonorName,
                'donor_phone' => $cleanDonorPhone,
                'amount_pesewas' => $amountPesewas,
                'currency' => 'GHS',
                'method' => 'cash',
                'payment_type' => $cleanType,
                'event_id' => $cleanType === 'event' ? $eventId : null,
                'payment_status' => 'pending',
                'approval_status' => 'awaiting_approval',
                'requested_allocations' => $requestedAllocations !== [] ? $requestedAllocations : null,
                'recorded_by' => $recorder->id,
                'notes' => $notes,
            ]);

            $this->auditLogger->log(
                event: 'payments.cash_recorded',
                category: 'finance',
                description: 'Recorded '.($isAnonymous ? 'anonymous ' : 'manual ')."cash payment [{$created->reference}] ({$created->amountMoney()->format()}) awaiting independent approval.",
                auditable: $created,
                actor: $recorder,
            );

            return $created;
        });

        if ($member !== null) {
            $this->notificationOrchestrator->dispatch(new DispatchNotificationData(
                idempotencyKey: "cash_payment_pending:{$payment->id}",
                templateCode: 'cash_payment_pending',
                recipient: new NotificationRecipient(
                    userId: $member->account?->user_id,
                    memberId: (int) $member->id,
                    name: $member->fullName(),
                    email: $member->email,
                    phone: $member->phone,
                ),
                variables: [
                    'member_name' => $member->first_name,
                    'amount' => $payment->amountMoney()->formattedAmount(),
                    'payment_reference' => $payment->reference,
                ],
                channels: ['in_app', 'email'],
                eventName: 'payments.cash_recorded',
                relatedType: $payment->getMorphClass(),
                relatedId: (int) $payment->id,
                initiatedByUserId: (int) $recorder->id,
                failSafely: true,
            ));
        }

        try {
            $verifiers = User::query()
                ->where('status', 'active')
                ->whereKeyNot($recorder->id)
                ->permission(PycPermission::PaymentsVerifyManual->value)
                ->get();

            $donorLabel = $member?->fullName() ?? 'Anonymous Donor';
            foreach ($verifiers as $verifier) {
                $verifier->notify(new PortalAlertNotification(
                    title: "Payment Verification Required ({$payment->reference})",
                    message: "{$recorder->name} recorded a manual cash payment of {$payment->amountMoney()->format()} for {$donorLabel} awaiting independent verification.",
                    category: 'finance',
                    templateCode: 'cash_payment_pending',
                    extra: ['action_url' => route('payments.index')],
                ));
            }
        } catch (\Throwable) {
            // In-app verifier alert must never disrupt financial recording
        }

        return $payment;
    }

    /**
     * Independently approves a recorded cash payment, allocates obligations, posts to Cash in Hand (1010), and issues receipt.
     */
    public function approveCashPayment(Payment $payment, User $approver, ?string $notes = null): Payment
    {
        [$approvedPayment, $receipt] = DB::transaction(function () use ($payment, $approver, $notes): array {
            $locked = Payment::query()
                ->with(['member.account', 'receipt'])
                ->lockForUpdate()
                ->findOrFail($payment->id);

            if ($locked->method !== 'cash') {
                throw new InvalidArgumentException('Only manual cash payments use the cash approval workflow.');
            }

            if ($locked->payment_status === 'posted' && $locked->approval_status === 'approved') {
                return [$locked, $locked->receipt];
            }

            if ($locked->approval_status !== 'awaiting_approval') {
                throw new InvalidArgumentException("Cash payment [{$locked->reference}] is not awaiting approval.");
            }

            $this->makerCheckerGuard->assertCanApprove(
                approver: $approver,
                initiatorUserId: (int) $locked->recorded_by,
                requiredPermission: PycPermission::PaymentsApprove,
                contextLabel: "cash payment [{$locked->reference}]",
                auditable: $locked,
            );

            $locked->update([
                'approval_status' => 'approved',
                'payment_status' => 'verified',
                'approved_by' => $approver->id,
                'approved_at' => now(),
                'verified_at' => now(),
            ]);

            FinancialApproval::query()->create([
                'approvable_type' => $locked->getMorphClass(),
                'approvable_id' => $locked->id,
                'action_type' => 'cash_payment',
                'decision' => 'approved',
                'reason' => $notes ?: 'Independently verified cash receipt',
                'initiator_id' => (int) $locked->recorded_by,
                'approver_id' => $approver->id,
            ]);

            $receipt = $this->allocatePostAndReceipt($locked, '1010', $approver);

            return [$locked->fresh(['receipt', 'allocations', 'journalEntry']), $receipt];
        });

        if ($receipt instanceof Receipt && $approvedPayment instanceof Payment) {
            $this->dispatchReceiptNotifications($approvedPayment, $receipt, true, $approver);
        }

        return $approvedPayment;
    }

    public function resolvePostedPaymentToEvent(Payment $payment, PycEvent $event, User $actor): Payment
    {
        return $this->resolvePostedPaymentType($payment, 'event', $event, null, $actor);
    }

    public function resolvePostedPaymentType(
        Payment $payment,
        string $targetType,
        ?PycEvent $event,
        ?ContributionCampaign $campaign,
        User $actor,
    ): Payment {
        $canResolve = $actor->can(PycPermission::AccountingPost->value)
            || $actor->can(PycPermission::PaymentsVerifyCash->value)
            || $actor->can(PycPermission::PaymentsApprove->value)
            || $actor->can(PycPermission::DuesGenerate->value)
            || $actor->can(PycPermission::DuesAdjust->value);

        if (! $canResolve) {
            throw new AuthorizationException('You are not authorized to reassign posted payments.');
        }

        if (! in_array($targetType, ['dues', 'event', 'campaign'], true)) {
            throw new InvalidArgumentException('Invalid target payment type.');
        }

        if ($targetType === 'event' && $event === null) {
            throw new InvalidArgumentException('Please select an Event.');
        }

        return DB::transaction(function () use ($payment, $targetType, $event, $campaign, $actor): Payment {
            $locked = Payment::query()
                ->with(['member', 'allocations.obligation', 'receipt', 'journalEntry'])
                ->lockForUpdate()
                ->findOrFail($payment->id);

            if ($locked->payment_status !== 'posted') {
                throw new InvalidArgumentException('Only posted payments can be resolved or reassigned.');
            }

            $targetLabel = match ($targetType) {
                'event' => "Event: {$event->title}",
                'campaign' => "Campaign: " . ($campaign?->title ?? 'Contribution'),
                default => 'Monthly Dues / General',
            };

            if ($locked->journal_entry_id !== null) {
                $this->postingService->reverse(
                    (int) $locked->journal_entry_id,
                    "Resolved payment {$locked->reference} to {$targetLabel}",
                    $actor,
                    true,
                );
            }

            foreach ($locked->allocations as $alloc) {
                $obligation = MemberObligation::query()->lockForUpdate()->find($alloc->member_obligation_id);
                if ($obligation !== null) {
                    $newAllocated = max(0, (int) $obligation->amount_allocated_pesewas - (int) $alloc->amount_pesewas);
                    $netDue = max(0, (int) $obligation->amount_due_pesewas + (int) $obligation->adjustment_pesewas);
                    $status = $newAllocated <= 0
                        ? ObligationStatus::Unpaid->value
                        : ($newAllocated >= $netDue ? ObligationStatus::Paid->value : ObligationStatus::PartiallyPaid->value);

                    $obligation->update([
                        'amount_allocated_pesewas' => $newAllocated,
                        'status' => $status,
                    ]);
                }
                $alloc->delete();
            }

            $explicitAllocations = [];
            $receiptAllocations = [];
            $creditAccountCode = $targetType === 'event' ? '4100' : '4000';

            if ($targetType === 'event' && $event !== null) {
                $event->loadMissing('contributionCampaign');
                if ($locked->member_id !== null && $event->contributionCampaign !== null) {
                    $evObligation = MemberObligation::query()->firstOrCreate(
                        [
                            'member_id' => $locked->member_id,
                            'contribution_campaign_id' => $event->contributionCampaign->id,
                            'period_key' => $event->reference,
                        ],
                        [
                            'period_start' => now()->toDateString(),
                            'period_end' => $event->starts_at->toDateString(),
                            'due_date' => $event->starts_at->toDateString(),
                            'amount_due_pesewas' => max($locked->amount_pesewas, (int) $event->contributionCampaign->amount_pesewas),
                            'currency' => $event->contributionCampaign->currency,
                            'status' => ObligationStatus::Unpaid->value,
                        ]
                    );

                    if ($evObligation->outstandingPesewas() < $locked->amount_pesewas) {
                        $evObligation->update([
                            'amount_due_pesewas' => (int) $evObligation->amount_allocated_pesewas + $locked->amount_pesewas,
                        ]);
                    }

                    $explicitAllocations[] = [
                        'obligation_id' => (int) $evObligation->id,
                        'amount_pesewas' => (int) $locked->amount_pesewas,
                    ];
                }

                $receiptAllocations = [[
                    'campaign' => "Event: {$event->title}",
                    'period' => $event->reference,
                    'amount_pesewas' => $locked->amount_pesewas,
                ]];
            } elseif ($targetType === 'campaign' && $campaign !== null) {
                $campaign->loadMissing('type');
                $isNonDuesCampaign = $campaign->frequency !== 'monthly'
                    || str_contains(strtolower((string) ($campaign->type?->name ?? '')), 'event');
                $creditAccountCode = (string) ($campaign->type?->income_account_code ?: ($isNonDuesCampaign ? '4100' : '4000'));
                if ($isNonDuesCampaign && $creditAccountCode === '4000') {
                    $creditAccountCode = '4100';
                }

                if ($locked->member_id !== null) {
                    $campPeriod = 'CAMP-' . now('Africa/Accra')->format('Y-m');
                    $campObligation = MemberObligation::query()->firstOrCreate(
                        [
                            'member_id' => $locked->member_id,
                            'contribution_campaign_id' => $campaign->id,
                            'period_key' => $campPeriod,
                        ],
                        [
                            'period_start' => now()->startOfMonth()->toDateString(),
                            'period_end' => now()->endOfMonth()->toDateString(),
                            'due_date' => now()->endOfMonth()->toDateString(),
                            'amount_due_pesewas' => max($locked->amount_pesewas, (int) $campaign->amount_pesewas),
                            'currency' => $campaign->currency,
                            'status' => ObligationStatus::Unpaid->value,
                        ]
                    );

                    if ($campObligation->outstandingPesewas() < $locked->amount_pesewas) {
                        $campObligation->update([
                            'amount_due_pesewas' => (int) $campObligation->amount_allocated_pesewas + $locked->amount_pesewas,
                        ]);
                    }

                    $explicitAllocations[] = [
                        'obligation_id' => (int) $campObligation->id,
                        'amount_pesewas' => (int) $locked->amount_pesewas,
                    ];
                }

                $receiptAllocations = [[
                    'campaign' => $campaign->title,
                    'period' => now('Africa/Accra')->format('Y-m'),
                    'amount_pesewas' => $locked->amount_pesewas,
                ]];
            }

            $locked->update([
                'payment_type' => $targetType === 'event' ? 'event' : 'dues',
                'event_id' => $targetType === 'event' ? $event?->id : null,
                'requested_allocations' => $explicitAllocations !== [] ? $explicitAllocations : null,
                'journal_entry_id' => null,
            ]);

            $debitAssetCode = $locked->method === 'cash' ? '1010' : '1030';
            $journal = $this->postingService->post(
                sourceType: 'payment',
                sourceId: (int) $locked->id,
                entryDate: now(),
                narration: "{$targetLabel} ({$locked->reference})",
                lines: [
                    new JournalLineData(
                        accountCode: $debitAssetCode,
                        debitPesewas: $locked->amount_pesewas,
                        description: "{$targetLabel} {$locked->reference} ({$locked->method})"
                    ),
                    new JournalLineData(
                        accountCode: $creditAccountCode,
                        creditPesewas: $locked->amount_pesewas,
                        description: "{$targetLabel} income ({$locked->reference})"
                    ),
                ],
                actor: $actor,
                idempotencyKey: "payment:resolve-type:{$locked->id}:{$targetType}:" . now()->timestamp,
            );

            if ($locked->member_id !== null && ! $locked->is_anonymous && ($explicitAllocations !== [] || $targetType === 'dues')) {
                $slices = $this->allocationService->allocate(
                    memberId: (int) $locked->member_id,
                    amountPesewas: $locked->amount_pesewas,
                    explicitAllocations: $explicitAllocations,
                    allowAdvanceGeneration: $targetType === 'dues',
                );
                foreach ($slices as $slice) {
                    PaymentAllocation::query()->create([
                        'payment_id' => $locked->id,
                        'member_obligation_id' => $slice['obligation_id'],
                        'amount_pesewas' => $slice['amount_pesewas'],
                    ]);
                }

                if ($targetType === 'dues') {
                    $locked->load('allocations.obligation.campaign');
                    $receiptAllocations = $locked->allocations->map(static fn ($alloc): array => [
                        'campaign' => $alloc->obligation?->campaign?->title ?? 'Monthly Youth Dues',
                        'period' => $alloc->obligation?->period_key ?? '',
                        'amount_pesewas' => $alloc->amount_pesewas,
                    ])->values()->all();
                }
            }

            $locked->update(['journal_entry_id' => $journal->id]);

            if ($locked->receipt !== null && $receiptAllocations !== []) {
                $snapshot = is_array($locked->receipt->snapshot) ? $locked->receipt->snapshot : [];
                $snapshot['allocations'] = $receiptAllocations;
                $snapshot['resolved_at'] = now()->toIso8601String();
                $snapshot['resolved_by'] = $actor->name;
                DB::table('receipts')
                    ->where('id', $locked->receipt->id)
                    ->update(['snapshot' => json_encode($snapshot, JSON_THROW_ON_ERROR)]);
            }

            $this->auditLogger->log(
                event: 'payments.resolved_type',
                category: 'finance',
                description: "Resolved posted payment [{$locked->reference}] ({$locked->amountMoney()->format()}) to [{$targetLabel}] via journal [{$journal->journal_number}].",
                auditable: $locked,
                actor: $actor,
            );

            return $locked->fresh(['member', 'event', 'receipt', 'journalEntry']) ?? $locked;
        });
    }

    public function rejectCashPayment(Payment $payment, User $approver, string $reason): Payment
    {
        if (trim($reason) === '') {
            throw new InvalidArgumentException('A rejection reason is required.');
        }

        $rejected = DB::transaction(function () use ($payment, $approver, $reason): Payment {
            $locked = Payment::query()->with('member.account')->lockForUpdate()->findOrFail($payment->id);

            if ($locked->method !== 'cash' || $locked->approval_status !== 'awaiting_approval') {
                throw new InvalidArgumentException('Only cash payments awaiting approval can be rejected.');
            }

            $this->makerCheckerGuard->assertCanApprove(
                approver: $approver,
                initiatorUserId: (int) $locked->recorded_by,
                requiredPermission: PycPermission::PaymentsApprove,
                contextLabel: "cash payment [{$locked->reference}]",
                auditable: $locked,
            );

            $locked->update([
                'approval_status' => 'rejected',
                'payment_status' => 'failed',
            ]);

            FinancialApproval::query()->create([
                'approvable_type' => $locked->getMorphClass(),
                'approvable_id' => $locked->id,
                'action_type' => 'cash_payment',
                'decision' => 'rejected',
                'reason' => $reason,
                'initiator_id' => (int) $locked->recorded_by,
                'approver_id' => $approver->id,
            ]);

            $this->auditLogger->log(
                event: 'payments.cash_rejected',
                category: 'finance',
                description: "Rejected cash payment [{$locked->reference}]: {$reason}",
                auditable: $locked,
                actor: $approver,
            );

            return $locked;
        });

        if ($rejected->member !== null) {
            $this->notificationOrchestrator->dispatch(new DispatchNotificationData(
                idempotencyKey: "cash_payment_rejected:{$rejected->id}",
                templateCode: 'cash_payment_rejected',
                recipient: new NotificationRecipient(
                    userId: $rejected->member->account?->user_id,
                    memberId: (int) $rejected->member->id,
                    name: $rejected->member->fullName(),
                    email: $rejected->member->email,
                    phone: $rejected->member->phone,
                ),
                variables: [
                    'member_name' => $rejected->member->first_name,
                    'amount' => $rejected->amountMoney()->formattedAmount(),
                    'payment_reference' => $rejected->reference,
                    'reason' => $reason,
                ],
                channels: ['in_app', 'email'],
                failSafely: true,
            ));
        }

        return $rejected;
    }

    public function updatePendingCashPayment(
        Payment $payment,
        ?Member $member,
        int $amountPesewas,
        User $actor,
        ?string $notes = null,
        ?string $donorName = null,
        ?string $donorPhone = null,
    ): Payment {
        if ($amountPesewas <= 0) {
            throw new InvalidArgumentException('Cash payment amount must be greater than zero pesewas.');
        }

        return DB::transaction(function () use ($payment, $member, $amountPesewas, $actor, $notes, $donorName, $donorPhone): Payment {
            $locked = Payment::query()->with('member')->lockForUpdate()->findOrFail($payment->id);

            if ($locked->method !== 'cash' || $locked->approval_status !== 'awaiting_approval' || $locked->payment_status !== 'pending') {
                throw new InvalidArgumentException('Only cash payments awaiting approval can be edited.');
            }

            if ((int) $locked->recorded_by !== (int) $actor->id && ! $actor->can(PycPermission::SettingsManage->value)) {
                throw new AuthorizationException('Only the officer who recorded this pending cash payment (or an administrator) can edit it.');
            }

            $cleanDonorName = $member === null && trim((string) $donorName) !== '' ? trim((string) $donorName) : null;
            $cleanDonorPhone = $member === null && trim((string) $donorPhone) !== '' ? trim((string) $donorPhone) : null;
            $oldAmount = $locked->amountMoney()->format();
            $locked->update([
                'member_id' => $member?->id,
                'is_anonymous' => $member === null && $cleanDonorName === null,
                'donor_name' => $cleanDonorName,
                'donor_phone' => $cleanDonorPhone,
                'amount_pesewas' => $amountPesewas,
                'notes' => $notes,
            ]);

            $updated = $locked->fresh(['member', 'recorder']) ?? $locked;
            $label = $member ? $member->member_number : ($cleanDonorName ?: 'ANONYMOUS');

            $this->auditLogger->log(
                event: 'payments.cash_updated',
                category: 'finance',
                description: "Edited pending cash payment [{$updated->reference}] from {$oldAmount} to {$updated->amountMoney()->format()} for [{$label}].",
                auditable: $updated,
                actor: $actor,
            );

            return $updated;
        });
    }

    public function retractCashPayment(Payment $payment, User $actor, ?string $reason = null): Payment
    {
        return DB::transaction(function () use ($payment, $actor, $reason): Payment {
            $locked = Payment::query()->with('member')->lockForUpdate()->findOrFail($payment->id);

            if ($locked->method !== 'cash' || $locked->approval_status !== 'awaiting_approval' || $locked->payment_status !== 'pending') {
                throw new InvalidArgumentException('Only cash payments awaiting approval can be retracted.');
            }

            if ((int) $locked->recorded_by !== (int) $actor->id && ! $actor->can(PycPermission::SettingsManage->value)) {
                throw new AuthorizationException('Only the officer who recorded this pending cash payment (or an administrator) can retract it.');
            }

            $cleanReason = trim((string) $reason);
            $noteSuffix = $cleanReason !== '' ? " [Retracted: {$cleanReason}]" : ' [Retracted by recorder]';

            $locked->update([
                'approval_status' => 'cancelled',
                'payment_status' => 'cancelled',
                'notes' => trim(((string) $locked->notes) . $noteSuffix),
            ]);

            $this->auditLogger->log(
                event: 'payments.cash_retracted',
                category: 'finance',
                description: "Retracted pending cash payment [{$locked->reference}] ({$locked->amountMoney()->format()})" . ($cleanReason !== '' ? ": {$cleanReason}" : '.'),
                auditable: $locked,
                actor: $actor,
            );

            return $locked;
        });
    }

    /**
     * Processes an authorized refund with ledger reversal posting (Spec Section 7.3 & 13.4).
     */
    public function refundPayment(
        Payment $payment,
        int $refundPesewas,
        string $reason,
        string $refundChannel,
        User $actor,
    ): Refund {
        if (! $actor->can(PycPermission::PaymentsRefund->value)) {
            throw new AuthorizationException('You are not authorized to process payment refunds.');
        }

        if ($refundPesewas <= 0 || trim($reason) === '') {
            throw new InvalidArgumentException('Valid positive refund amount and reason are required.');
        }

        if (! in_array($refundChannel, ['cash', 'bank'], true)) {
            throw new InvalidArgumentException('Refunds can currently be requested for cash or bank payout only.');
        }

        return DB::transaction(function () use ($payment, $refundPesewas, $reason, $refundChannel, $actor): Refund {
            $locked = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            if (! in_array($locked->payment_status, ['posted', 'refunded'], true)) {
                throw new InvalidArgumentException('Only posted payments can be refunded.');
            }

            $alreadyReserved = (int) Refund::query()
                ->where('payment_id', $locked->id)
                ->whereIn('status', ['pending', 'processed'])
                ->sum('amount_pesewas');
            if ($refundPesewas > $locked->amount_pesewas - $alreadyReserved) {
                throw new InvalidArgumentException('Refund requests cannot exceed the unrefunded payment balance.');
            }

            $refund = Refund::query()->create([
                'reference' => $this->referenceGenerator->next(ReferenceType::Refund),
                'payment_id' => $locked->id,
                'amount_pesewas' => $refundPesewas,
                'currency' => $locked->currency,
                'reason' => $reason,
                'refund_channel' => $refundChannel,
                'status' => 'pending',
                'requested_by' => $actor->id,
            ]);

            $this->auditLogger->log(
                event: 'payments.refund_requested',
                category: 'finance',
                description: "Requested refund [{$refund->reference}] ({$refundPesewas}p) for payment [{$locked->reference}].",
                auditable: $refund,
                actor: $actor,
            );

            return $refund;
        });
    }

    public function approveRefund(Refund $refund, User $approver): Refund
    {
        $refund = DB::transaction(function () use ($refund, $approver): Refund {
            $lockedRefund = Refund::query()->lockForUpdate()->findOrFail($refund->id);
            if ($lockedRefund->status !== 'pending') {
                throw new InvalidArgumentException('Only pending refunds can be approved.');
            }

            $payment = Payment::query()
                ->with(['member.account', 'allocations.obligation.campaign.type'])
                ->lockForUpdate()
                ->findOrFail($lockedRefund->payment_id);
            $this->makerCheckerGuard->assertCanApprove(
                approver: $approver,
                initiatorUserId: (int) $lockedRefund->requested_by,
                requiredPermission: PycPermission::PaymentsRefund,
                contextLabel: "refund [{$lockedRefund->reference}]",
                auditable: $lockedRefund,
            );

            $processed = (int) Refund::query()->where('payment_id', $payment->id)->where('status', 'processed')->sum('amount_pesewas');
            if ($lockedRefund->amount_pesewas > $payment->amount_pesewas - $processed) {
                throw new InvalidArgumentException('Approved refunds cannot exceed the remaining payment balance.');
            }

            $refundedByObligation = DB::table('refund_allocations')
                ->join('refunds', 'refunds.id', '=', 'refund_allocations.refund_id')
                ->where('refunds.payment_id', $payment->id)
                ->where('refunds.status', 'processed')
                ->groupBy('refund_allocations.member_obligation_id')
                ->selectRaw('refund_allocations.member_obligation_id, SUM(refund_allocations.amount_pesewas) as total')
                ->pluck('total', 'member_obligation_id');
            $recordedRefundAllocations = (int) DB::table('refund_allocations')
                ->join('refunds', 'refunds.id', '=', 'refund_allocations.refund_id')
                ->where('refunds.payment_id', $payment->id)
                ->where('refunds.status', 'processed')
                ->sum('refund_allocations.amount_pesewas');
            if ($recordedRefundAllocations !== $processed) {
                throw new InvalidArgumentException('This payment has legacy refunds without allocation details; review its ledger before processing another refund.');
            }

            $remaining = (int) $lockedRefund->amount_pesewas;
            $slices = [];
            $allocationsByObligation = $payment->allocations
                ->sortByDesc('id')
                ->groupBy('member_obligation_id');
            foreach ($allocationsByObligation as $obligationId => $obligationAllocations) {
                if ($remaining === 0) {
                    break;
                }
                $allocation = $obligationAllocations->first();
                $originallyAllocated = (int) $obligationAllocations->sum('amount_pesewas');
                $available = $originallyAllocated - (int) $refundedByObligation->get($obligationId, 0);
                $slice = min($remaining, max(0, $available));
                if ($slice === 0) {
                    continue;
                }
                $slices[] = [$allocation, $slice];
                $remaining -= $slice;
            }
            if ($remaining !== 0) {
                throw new InvalidArgumentException('Refund amount exceeds the payment allocations that remain refundable.');
            }

            $debitsByAccount = [];
            foreach ($slices as [$allocation, $slice]) {
                $obligation = $allocation->obligation;
                $obligation->amount_allocated_pesewas -= $slice;
                $required = $obligation->effectiveRequiredPesewas();
                $obligation->status = $obligation->amount_allocated_pesewas <= 0
                    ? ($required === 0 ? ObligationStatus::Waived->value : ObligationStatus::Unpaid->value)
                    : ($obligation->amount_allocated_pesewas >= $required ? ObligationStatus::Paid->value : ObligationStatus::PartiallyPaid->value);
                $obligation->save();

                $accountCode = (string) ($obligation->campaign?->type?->default_income_account_code ?? '4000');
                $debitsByAccount[$accountCode] = ($debitsByAccount[$accountCode] ?? 0) + $slice;
            }

            $lines = [];
            foreach ($debitsByAccount as $accountCode => $amount) {
                $lines[] = new JournalLineData(accountCode: $accountCode, debitPesewas: $amount, description: "Refund against {$payment->reference}");
            }
            $assetCode = $lockedRefund->refund_channel === 'cash' ? '1010' : '1020';
            $lines[] = new JournalLineData(accountCode: $assetCode, creditPesewas: $lockedRefund->amount_pesewas, description: "Refund payout {$lockedRefund->reference}");

            $journal = $this->postingService->post(
                sourceType: 'refund',
                sourceId: (int) $lockedRefund->id,
                entryDate: now(),
                narration: "Refund {$lockedRefund->reference} for payment {$payment->reference}: {$lockedRefund->reason}",
                lines: $lines,
                actor: $approver,
                idempotencyKey: "refund:{$lockedRefund->reference}",
            );

            foreach ($slices as [$allocation, $slice]) {
                DB::table('refund_allocations')->insert([
                    'refund_id' => $lockedRefund->id,
                    'member_obligation_id' => $allocation->member_obligation_id,
                    'amount_pesewas' => $slice,
                    'created_at' => now(),
                ]);
            }

            $lockedRefund->update([
                'status' => 'processed',
                'approved_by' => $approver->id,
                'approved_at' => now(),
                'processed_at' => now(),
                'journal_entry_id' => $journal->id,
            ]);
            FinancialApproval::query()->create([
                'approvable_type' => $lockedRefund->getMorphClass(),
                'approvable_id' => $lockedRefund->id,
                'action_type' => 'refund',
                'decision' => 'approved',
                'reason' => $lockedRefund->reason,
                'initiator_id' => (int) $lockedRefund->requested_by,
                'approver_id' => $approver->id,
            ]);

            $totalRefunded = $processed + $lockedRefund->amount_pesewas;
            if ($totalRefunded === $payment->amount_pesewas) {
                $payment->update(['payment_status' => 'refunded']);
            }
            $this->auditLogger->log(
                event: 'payments.refunded',
                category: 'finance',
                description: "Approved and processed refund [{$lockedRefund->reference}] ({$lockedRefund->amount_pesewas}p) for payment [{$payment->reference}].",
                auditable: $lockedRefund,
                actor: $approver,
            );

            return $lockedRefund->fresh();
        });

        $payment = $refund->payment()->with('member.account')->first();
        $member = $payment?->member;
        if ($member !== null) {
            $this->notificationOrchestrator->dispatch(new DispatchNotificationData(
                idempotencyKey: "refund_processed:{$refund->id}",
                templateCode: 'refund_processed',
                recipient: new NotificationRecipient(
                    userId: $member->account?->user_id,
                    memberId: (int) $member->id,
                    name: $member->fullName(),
                    email: $member->email,
                    phone: $member->phone,
                ),
                variables: [
                    'member_name' => $member->first_name,
                    'amount' => number_format($refund->amount_pesewas / 100, 2),
                    'refund_reference' => $refund->reference,
                ],
                channels: ['in_app', 'email'],
                failSafely: true,
            ));
        }

        return $refund;
    }

    public function rejectRefund(Refund $refund, User $approver, string $reason): Refund
    {
        if (trim($reason) === '') {
            throw new InvalidArgumentException('A rejection reason is required.');
        }

        return DB::transaction(function () use ($refund, $approver, $reason): Refund {
            $locked = Refund::query()->lockForUpdate()->findOrFail($refund->id);
            if ($locked->status !== 'pending') {
                throw new InvalidArgumentException('Only pending refunds can be rejected.');
            }
            $this->makerCheckerGuard->assertCanApprove(
                approver: $approver,
                initiatorUserId: (int) $locked->requested_by,
                requiredPermission: PycPermission::PaymentsRefund,
                contextLabel: "refund [{$locked->reference}]",
                auditable: $locked,
            );

            $locked->update(['status' => 'rejected', 'approved_by' => $approver->id, 'approved_at' => now()]);
            FinancialApproval::query()->create([
                'approvable_type' => $locked->getMorphClass(),
                'approvable_id' => $locked->id,
                'action_type' => 'refund',
                'decision' => 'rejected',
                'reason' => $reason,
                'initiator_id' => (int) $locked->requested_by,
                'approver_id' => $approver->id,
            ]);
            $this->auditLogger->log(
                event: 'payments.refund_rejected',
                category: 'finance',
                description: "Rejected refund [{$locked->reference}]: {$reason}",
                auditable: $locked,
                actor: $approver,
            );

            return $locked->fresh();
        });
    }

    /**
     * Records a Paystack bank settlement and posts Dr Bank (1020) + Dr Charges (5400) / Cr Paystack Clearing (1030) (Spec Section 8.3).
     */
    public function recordSettlement(
        string $providerSettlementReference,
        int $grossPesewas,
        int $feePesewas,
        string $settlementDate,
        User $actor,
    ): Settlement {
        if (! $actor->can(PycPermission::AccountingPost->value)) {
            throw new AuthorizationException('You are not authorized to post provider settlements.');
        }

        if ($grossPesewas <= 0 || $feePesewas < 0 || $feePesewas >= $grossPesewas) {
            throw new InvalidArgumentException('Invalid settlement gross/fee amounts.');
        }

        $netPesewas = $grossPesewas - $feePesewas;

        return DB::transaction(function () use ($providerSettlementReference, $grossPesewas, $feePesewas, $netPesewas, $settlementDate, $actor): Settlement {
            $lines = [
                new JournalLineData(accountCode: '1020', debitPesewas: $netPesewas, description: "Paystack bank settlement {$providerSettlementReference}"),
            ];

            if ($feePesewas > 0) {
                $lines[] = new JournalLineData(accountCode: '5400', debitPesewas: $feePesewas, description: "Paystack settlement fee {$providerSettlementReference}");
            }

            $lines[] = new JournalLineData(accountCode: '1030', creditPesewas: $grossPesewas, description: "Clear Paystack receivable {$providerSettlementReference}");

            $settlement = Settlement::query()->create([
                'provider' => 'paystack',
                'provider_settlement_reference' => $providerSettlementReference,
                'gross_amount_pesewas' => $grossPesewas,
                'fee_amount_pesewas' => $feePesewas,
                'net_amount_pesewas' => $netPesewas,
                'currency' => 'GHS',
                'settlement_date' => $settlementDate,
                'status' => 'posted',
                'recorded_by' => $actor->id,
            ]);

            $journal = $this->postingService->post(
                sourceType: 'settlement',
                sourceId: (int) $settlement->id,
                entryDate: Carbon::parse($settlementDate),
                narration: "Paystack settlement {$providerSettlementReference}",
                lines: $lines,
                actor: $actor,
                idempotencyKey: "settlement:{$providerSettlementReference}",
            );

            $settlement->update(['journal_entry_id' => $journal->id]);

            return $settlement->fresh(['journalEntry']) ?? $settlement;
        });
    }

    private function allocatePostAndReceipt(Payment $lockedPayment, string $debitAssetAccountCode, ?User $actor): Receipt
    {
        $explicitEmpty = empty($lockedPayment->requested_allocations);
        $isUnlinkedEventPayment = $lockedPayment->event_id !== null && $explicitEmpty;

        if ($lockedPayment->member_id === null || $lockedPayment->is_anonymous || $isUnlinkedEventPayment) {
            $lockedPayment->loadMissing('event');
            $isEvent = $lockedPayment->event_id !== null;
            $creditCode = $isEvent ? '4100' : '4000';
            $label = $isEvent
                ? ('Event: ' . ($lockedPayment->event?->title ?? 'CYC Event'))
                : ($lockedPayment->donor_name ? "Non-member contribution ({$lockedPayment->donor_name})" : 'Anonymous contribution');

            $journal = $this->postingService->post(
                sourceType: 'payment',
                sourceId: (int) $lockedPayment->id,
                entryDate: now(),
                narration: "{$label} {$lockedPayment->reference}",
                lines: [
                    new JournalLineData(
                        accountCode: $debitAssetAccountCode,
                        debitPesewas: $lockedPayment->amount_pesewas,
                        description: "{$label} {$lockedPayment->reference} ({$lockedPayment->method})"
                    ),
                    new JournalLineData(
                        accountCode: $creditCode,
                        creditPesewas: $lockedPayment->amount_pesewas,
                        description: "{$label} income ({$lockedPayment->reference})"
                    ),
                ],
                actor: $actor,
                idempotencyKey: "payment:post:{$lockedPayment->id}",
            );

            $lockedPayment->update([
                'payment_status' => 'posted',
                'posted_at' => now(),
                'journal_entry_id' => $journal->id,
            ]);

            $receipt = $this->receiptService->issueOnceForPostedPayment($lockedPayment);

            $this->auditLogger->log(
                event: 'payments.posted_and_receipted',
                category: 'finance',
                description: "Posted anonymous payment [{$lockedPayment->reference}] via journal [{$journal->journal_number}] and issued receipt [{$receipt->receipt_number}].",
                auditable: $lockedPayment,
                actor: $actor,
            );

            return $receipt;
        }

        /** @var list<array{obligation_id: int, amount_pesewas: int}> $explicit */
        $explicit = is_array($lockedPayment->requested_allocations) ? $lockedPayment->requested_allocations : [];

        $slices = $this->allocationService->allocate(
            memberId: (int) $lockedPayment->member_id,
            amountPesewas: $lockedPayment->amount_pesewas,
            explicitAllocations: $explicit,
            allowAdvanceGeneration: true,
        );

        foreach ($slices as $slice) {
            PaymentAllocation::query()->create([
                'payment_id' => $lockedPayment->id,
                'member_obligation_id' => $slice['obligation_id'],
                'amount_pesewas' => $slice['amount_pesewas'],
            ]);
        }

        // Group credits by income account code (e.g. 4000 Monthly Dues Income, 4100 Event Contributions Income)
        $creditsByAccount = [];
        foreach ($slices as $slice) {
            $code = $slice['income_account_code'];
            $creditsByAccount[$code] = ($creditsByAccount[$code] ?? 0) + $slice['amount_pesewas'];
        }

        $journalLines = [
            new JournalLineData(
                accountCode: $debitAssetAccountCode,
                debitPesewas: $lockedPayment->amount_pesewas,
                description: "Member payment {$lockedPayment->reference} ({$lockedPayment->method})"
            ),
        ];

        foreach ($creditsByAccount as $incomeCode => $creditAmount) {
            $journalLines[] = new JournalLineData(
                accountCode: (string) $incomeCode,
                creditPesewas: $creditAmount,
                description: "Allocated contribution income ({$lockedPayment->reference})"
            );
        }

        $journal = $this->postingService->post(
            sourceType: 'payment',
            sourceId: (int) $lockedPayment->id,
            entryDate: now(),
            narration: "Member payment {$lockedPayment->reference} ({$lockedPayment->member?->member_number})",
            lines: $journalLines,
            actor: $actor,
            idempotencyKey: "payment:post:{$lockedPayment->id}",
        );

        $lockedPayment->update([
            'payment_status' => 'posted',
            'posted_at' => now(),
            'journal_entry_id' => $journal->id,
        ]);

        $receipt = $this->receiptService->issueOnceForPostedPayment($lockedPayment);

        $this->auditLogger->log(
            event: 'payments.posted_and_receipted',
            category: 'finance',
            description: "Posted payment [{$lockedPayment->reference}] via journal [{$journal->journal_number}] and issued receipt [{$receipt->receipt_number}].",
            auditable: $lockedPayment,
            actor: $actor,
        );

        return $receipt;
    }

    private function dispatchReceiptNotifications(Payment $payment, Receipt $receipt, bool $isCashApproval, ?User $actor): void
    {
        $member = $payment->member;
        if ($member === null) {
            $donorPhone = trim((string) ($payment->donor_phone ?? ''));
            if ($donorPhone !== '') {
                $contributionLabel = $receipt->snapshot['allocations'][0]['campaign'] ?? 'PYC Contributions';
                $paymentDate = ($payment->posted_at ?? now())->timezone('Africa/Accra')->format('d M Y');

                $this->notificationOrchestrator->dispatch(new DispatchNotificationData(
                    idempotencyKey: "payment_receipt:sms:{$receipt->id}",
                    templateCode: 'payment_receipt',
                    recipient: new NotificationRecipient(
                        userId: null,
                        memberId: null,
                        name: $payment->payerDisplayName(),
                        email: null,
                        phone: $donorPhone,
                    ),
                    variables: [
                        'amount' => $payment->amountMoney()->formattedAmount(),
                        'contribution' => (string) $contributionLabel,
                        'receipt_number' => $receipt->receipt_number,
                        'payment_date' => $paymentDate,
                    ],
                    channels: ['sms'],
                    initiatedByUserId: $actor?->id,
                    failSafely: true,
                ));
            }

            return;
        }

        $recipient = new NotificationRecipient(
            userId: $member->account?->user_id,
            memberId: (int) $member->id,
            name: $member->fullName(),
            email: $member->email,
            phone: $member->phone,
        );

        $contributionLabel = $receipt->snapshot['allocations'][0]['campaign'] ?? 'PYC Contributions';
        $paymentDate = ($payment->posted_at ?? now())->timezone('Africa/Accra')->format('d M Y');

        if ($isCashApproval) {
            $this->notificationOrchestrator->dispatch(new DispatchNotificationData(
                idempotencyKey: "cash_payment_approved:{$payment->id}",
                templateCode: 'cash_payment_approved',
                recipient: $recipient,
                variables: [
                    'amount' => $payment->amountMoney()->formattedAmount(),
                    'contribution' => (string) $contributionLabel,
                    'receipt_number' => $receipt->receipt_number,
                    'payment_date' => $paymentDate,
                ],
                channels: ['in_app', 'email'],
                initiatedByUserId: $actor?->id,
                failSafely: true,
            ));
        }

        // Email + In-App full receipt details; SMS concise receipt per Section 10.9
        $this->notificationOrchestrator->dispatch(new DispatchNotificationData(
            idempotencyKey: "payment_receipt:sms:{$receipt->id}",
            templateCode: 'payment_receipt',
            recipient: $recipient,
            variables: [
                'amount' => $payment->amountMoney()->formattedAmount(),
                'contribution' => (string) $contributionLabel,
                'receipt_number' => $receipt->receipt_number,
                'payment_date' => $paymentDate,
            ],
            channels: ['sms'],
            initiatedByUserId: $actor?->id,
            failSafely: true,
        ));

        $this->notificationOrchestrator->dispatch(new DispatchNotificationData(
            idempotencyKey: "payment_receipt:email:{$receipt->id}",
            templateCode: 'payment_receipt',
            recipient: $recipient,
            variables: [
                'member_name' => $member->fullName(),
                'amount' => $payment->amountMoney()->formattedAmount(),
                'contribution' => (string) $contributionLabel,
                'receipt_number' => $receipt->receipt_number,
                'payment_date' => $paymentDate,
                'payment_method' => strtoupper($payment->method),
                'payment_reference' => $payment->reference,
            ],
            channels: ['email', 'in_app'],
            initiatedByUserId: $actor?->id,
            failSafely: true,
        ));
    }

    /**
     * @return array{configured: bool, gateway_key: string, gateway_label: string, mode: string}
     */
    public function activeOnlineGateway(): array
    {
        $gateway = strtolower(trim((string) config('pyc.payments.gateway', 'paystack')));
        $mode = method_exists($this->paymentGateway, 'mode')
            ? (string) $this->paymentGateway->mode()
            : 'unconfigured';

        $isConfigured = in_array($mode, ['live', 'test'], true);
        $label = match ($gateway) {
            'hubtel' => 'Hubtel',
            'paystack' => 'Paystack',
            default => 'Online Payment',
        };

        return [
            'configured' => $isConfigured,
            'gateway_key' => $gateway,
            'gateway_label' => $label,
            'mode' => $mode,
        ];
    }
}
