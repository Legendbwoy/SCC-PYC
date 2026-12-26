<?php

declare(strict_types=1);

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Contributions\Enums\ObligationStatus;
use App\Modules\Contributions\Models\ContributionCampaign;
use App\Modules\Contributions\Models\MemberObligation;
use App\Modules\Events\Models\PycEvent;
use App\Modules\Membership\Models\Member;
use App\Modules\Payments\Models\Payment;
use App\Modules\Payments\Models\Settlement;
use App\Modules\Payments\Services\PaymentService;
use App\Modules\Payments\Services\PaystackService;
use App\Modules\Payments\Services\ReceiptService;
use App\Support\Security\PycPermission;
use App\Support\Shared\Money;
use App\Support\Shared\SystemSettingService;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentsPortalController extends Controller
{
    public function __construct(
        private readonly PaymentService $paymentService,
        private readonly PaystackService $paystackService,
        private readonly ReceiptService $receiptService,
        private readonly SystemSettingService $settingService,
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        if (Gate::denies('viewAny', Payment::class)) {
            return redirect()->route('member.payments');
        }

        $status = $request->string('status')->trim()->toString();
        $method = $request->string('method')->trim()->toString();
        $paymentTypeFilter = $request->string('payment_type')->trim()->toString();
        $campaignIdFilter = $request->integer('campaign_id');
        $eventIdFilter = $request->integer('event_id');

        $query = Payment::query()->with(['member', 'event', 'receipt', 'recorder', 'approver'])->latest('id');

        if ($status !== '') {
            $query->where('payment_status', $status);
        }

        if ($method !== '') {
            $query->where('method', $method);
        }

        if ($paymentTypeFilter !== '') {
            $query->where('payment_type', $paymentTypeFilter);
        }

        if ($eventIdFilter > 0) {
            $query->where('event_id', $eventIdFilter);
        }

        if ($campaignIdFilter > 0) {
            $query->where(static function ($q) use ($campaignIdFilter): void {
                $q->whereHas('allocations.obligation', static function ($oq) use ($campaignIdFilter): void {
                    $oq->where('contribution_campaign_id', $campaignIdFilter);
                })->orWhereHas('event', static function ($eq) use ($campaignIdFilter): void {
                    $eq->where('contribution_campaign_id', $campaignIdFilter);
                });
            });
        }

        $awaitingApproval = Payment::query()
            ->with(['member', 'event', 'recorder'])
            ->where('approval_status', 'awaiting_approval')
            ->latest('id')
            ->get();

        $postedTotal = (int) Payment::query()->where('payment_status', 'posted')->sum('amount_pesewas');
        $filteredPostedTotal = (int) (clone $query)->where('payment_status', 'posted')->sum('amount_pesewas');

        $minimumPaymentPesewas = max(100, (int) (app(\App\Support\Shared\SystemSettingService::class)->get('finance.minimum_payment_pesewas') ?? 100));

        return view('portal.payments.index', [
            'payments' => $query->paginate(20)->withQueryString(),
            'awaitingApproval' => $awaitingApproval,
            'postedTotal' => Money::fromPesewas($postedTotal),
            'filteredTotal' => Money::fromPesewas($filteredPostedTotal),
            'minimumPayment' => Money::fromPesewas($minimumPaymentPesewas, 'GHS'),
            'activeMembers' => Member::query()
                ->where('status', 'active')
                ->withoutOfficerOrPriestAccounts()
                ->orderBy('first_name')
                ->get(),
            'payableEvents' => PycEvent::query()
                ->with('contributionCampaign')
                ->where('status', '!=', 'cancelled')
                ->orderByDesc('starts_at')
                ->limit(50)
                ->get(),
            'payableCampaigns' => ContributionCampaign::query()
                ->where('status', 'active')
                ->orderBy('title')
                ->get(['id', 'title', 'amount_pesewas', 'currency']),
            'settlements' => Settlement::query()->latest('id')->limit(10)->get(),
            'filters' => [
                'status' => $status,
                'method' => $method,
                'payment_type' => $paymentTypeFilter,
                'campaign_id' => $campaignIdFilter > 0 ? $campaignIdFilter : '',
                'event_id' => $eventIdFilter > 0 ? $eventIdFilter : '',
            ],
            'paystackMode' => $this->paystackService->mode(),
        ]);
    }

    public function recordCash(Request $request): RedirectResponse
    {
        /** @var User $recorder */
        $recorder = $request->user();

        $validated = $request->validate([
            'is_anonymous' => ['nullable', 'boolean'],
            'member_id' => ['nullable', 'required_unless:is_anonymous,1', 'integer', 'exists:members,id'],
            'donor_name' => ['nullable', 'string', 'max:160'],
            'donor_phone' => ['nullable', 'string', 'max:32'],
            'payment_type' => ['nullable', 'string', 'in:dues,event'],
            'event_id' => ['nullable', 'required_if:payment_type,event', 'integer', 'exists:events,id'],
            'amount_ghs' => ['required', 'string', 'regex:/^\d+(?:\.\d{1,2})?$/'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $isAnonymous = $request->boolean('is_anonymous');
        $member = $isAnonymous ? null : Member::query()->findOrFail((int) $validated['member_id']);
        $donorName = $isAnonymous ? ($validated['donor_name'] ?? null) : null;
        $donorPhone = $isAnonymous ? ($validated['donor_phone'] ?? null) : null;
        $paymentType = (string) ($validated['payment_type'] ?? 'dues');
        $eventId = $paymentType === 'event' && ! empty($validated['event_id']) ? (int) $validated['event_id'] : null;
        $money = Money::fromMajorString($validated['amount_ghs'], 'GHS');

        if ($money->pesewas <= 0) {
            return redirect()
                ->back()
                ->withInput()
                ->withErrors(['amount_ghs' => 'Payment amount must be greater than GHS 0.00.']);
        }

        if (! $isAnonymous && $paymentType === 'dues') {
            $limits = app(\App\Support\Finance\PaymentLimitsResolver::class)->resolveForMember($member);
            if ($money->pesewas < $limits['min_pesewas']) {
                return redirect()
                    ->back()
                    ->withInput()
                    ->withErrors(['amount_ghs' => "Amount ({$money->format()}) is below the minimum payment of {$limits['min_money']->format()} ({$limits['label']}). Members may pay the minimum or more."]);
            }

            if ($limits['max_cash_pesewas'] > 0 && $money->pesewas > $limits['max_cash_pesewas']) {
                return redirect()
                    ->back()
                    ->withInput()
                    ->withErrors(['amount_ghs' => "Single cash entry ({$money->format()}) exceeds the {$limits['max_cash_money']->format()} limit ({$limits['label']})."]);
            }
        }

        $requestedAllocations = [];
        if ($paymentType === 'event' && $eventId !== null && $member !== null) {
            $event = PycEvent::query()->with('contributionCampaign')->findOrFail($eventId);
            if ($event->contributionCampaign !== null) {
                $obligation = MemberObligation::query()->firstOrCreate(
                    [
                        'member_id' => $member->id,
                        'contribution_campaign_id' => $event->contributionCampaign->id,
                        'period_key' => $event->reference,
                    ],
                    [
                        'period_start' => now()->toDateString(),
                        'period_end' => $event->starts_at->toDateString(),
                        'due_date' => $event->starts_at->toDateString(),
                        'amount_due_pesewas' => max($money->pesewas, (int) $event->contributionCampaign->amount_pesewas),
                        'currency' => $event->contributionCampaign->currency,
                        'status' => ObligationStatus::Unpaid->value,
                    ]
                );

                if ($obligation->outstandingPesewas() < $money->pesewas) {
                    return redirect()
                        ->back()
                        ->withInput()
                        ->withErrors(['amount_ghs' => "Amount ({$money->format()}) exceeds the remaining event fee balance for {$event->title}."]);
                }

                $requestedAllocations[] = [
                    'obligation_id' => (int) $obligation->id,
                    'amount_pesewas' => $money->pesewas,
                ];
            }
        }

        $payment = $this->paymentService->recordCashPayment(
            member: $member,
            amountPesewas: $money->pesewas,
            recorder: $recorder,
            notes: $validated['notes'] ?? null,
            requestedAllocations: $requestedAllocations,
            donorName: $donorName,
            donorPhone: $donorPhone,
            paymentType: $paymentType,
            eventId: $eventId,
        );

        return redirect()
            ->route('payments.index')
            ->with('status', "Recorded cash payment {$payment->reference} ({$money->format()}) — awaiting independent officer approval.");
    }

    public function approveCash(Request $request, Payment $payment): RedirectResponse
    {
        /** @var User $approver */
        $approver = $request->user();

        try {
            $approved = $this->paymentService->approveCashPayment(
                payment: $payment,
                approver: $approver,
                notes: $request->string('reason')->trim()->toString() ?: null,
            );
        } catch (InvalidArgumentException|DomainException $e) {
            return redirect()
                ->back()
                ->withErrors(['payment' => $e->getMessage().' You may reject this entry if the recorded amount is invalid.']);
        }

        return redirect()
            ->route('payments.index')
            ->with('status', "Approved {$approved->reference}, posted journal, and issued receipt {$approved->receipt?->receipt_number}.");
    }

    public function rejectCash(Request $request, Payment $payment): RedirectResponse
    {
        /** @var User $approver */
        $approver = $request->user();

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $this->paymentService->rejectCashPayment($payment, $approver, $validated['reason']);

        return redirect()
            ->route('payments.index')
            ->with('status', "Rejected cash entry {$payment->reference}.");
    }

    public function updateCash(Request $request, Payment $payment): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'is_anonymous' => ['nullable', 'boolean'],
            'member_id' => ['nullable', 'required_unless:is_anonymous,1', 'integer', 'exists:members,id'],
            'donor_name' => ['nullable', 'string', 'max:160'],
            'donor_phone' => ['nullable', 'string', 'max:32'],
            'amount_ghs' => ['required', 'string', 'regex:/^\d+(?:\.\d{1,2})?$/'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $isAnonymous = $request->boolean('is_anonymous');
        $member = $isAnonymous ? null : Member::query()->findOrFail((int) $validated['member_id']);
        $donorName = $isAnonymous ? ($validated['donor_name'] ?? null) : null;
        $donorPhone = $isAnonymous ? ($validated['donor_phone'] ?? null) : null;
        $money = Money::fromMajorString($validated['amount_ghs'], 'GHS');

        if ($money->pesewas <= 0) {
            return redirect()
                ->back()
                ->withInput()
                ->withErrors(['amount_ghs' => 'Payment amount must be greater than GHS 0.00.']);
        }

        if (! $isAnonymous) {
            $limits = app(\App\Support\Finance\PaymentLimitsResolver::class)->resolveForMember($member);
            if ($money->pesewas < $limits['min_pesewas']) {
                return redirect()
                    ->back()
                    ->withInput()
                    ->withErrors(['amount_ghs' => "Amount ({$money->format()}) is below the minimum payment of {$limits['min_money']->format()} ({$limits['label']})."]);
            }

            if ($limits['max_cash_pesewas'] > 0 && $money->pesewas > $limits['max_cash_pesewas']) {
                return redirect()
                    ->back()
                    ->withInput()
                    ->withErrors(['amount_ghs' => "Single cash entry ({$money->format()}) exceeds the {$limits['max_cash_money']->format()} limit ({$limits['label']})."]);
            }
        }

        $updated = $this->paymentService->updatePendingCashPayment(
            payment: $payment,
            member: $member,
            amountPesewas: $money->pesewas,
            actor: $actor,
            notes: $validated['notes'] ?? null,
            donorName: $donorName,
            donorPhone: $donorPhone,
        );

        return redirect()
            ->route('payments.index')
            ->with('status', "Updated pending cash payment {$updated->reference} ({$money->format()}).");
    }

    public function retractCash(Request $request, Payment $payment): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $retracted = $this->paymentService->retractCashPayment($payment, $actor, $validated['reason'] ?? null);

        return redirect()
            ->route('payments.index')
            ->with('status', "Retracted / cancelled pending cash payment {$retracted->reference}.");
    }

    public function resolveToEvent(Request $request, Payment $payment): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'event_id' => ['required', 'integer', 'exists:events,id'],
        ]);

        $event = PycEvent::query()->findOrFail((int) $validated['event_id']);
        $resolved = $this->paymentService->resolvePostedPaymentToEvent($payment, $event, $actor);

        return redirect()
            ->route('payments.index')
            ->with('status', "Resolved payment {$resolved->reference} ({$resolved->amountMoney()->format()}) to event \"{$event->title}\".");
    }

    public function resolveType(Request $request, Payment $payment): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'target_type' => ['required', 'string', 'in:dues,event,campaign'],
            'event_id' => ['nullable', 'required_if:target_type,event', 'integer', 'exists:events,id'],
            'campaign_id' => ['nullable', 'required_if:target_type,campaign', 'integer', 'exists:contribution_campaigns,id'],
        ]);

        $event = ! empty($validated['event_id']) ? PycEvent::query()->findOrFail((int) $validated['event_id']) : null;
        $campaign = ! empty($validated['campaign_id']) ? ContributionCampaign::query()->findOrFail((int) $validated['campaign_id']) : null;

        $resolved = $this->paymentService->resolvePostedPaymentType(
            payment: $payment,
            targetType: $validated['target_type'],
            event: $event,
            campaign: $campaign,
            actor: $actor,
        );

        return redirect()
            ->back()
            ->with('status', "Resolved payment {$resolved->reference} ({$resolved->amountMoney()->format()}) and updated the official receipt.");
    }

    public function showReceipt(Payment $payment): View
    {
        Gate::authorize('view', $payment);

        $payment->loadMissing(['receipt.member', 'journalEntry', 'member']);
        $receipt = $payment->receipt;
        abort_if($receipt === null, 404, 'Receipt not found.');

        return view('portal.payments.receipt', [
            'payment' => $payment,
            'receipt' => $receipt,
            'branding' => $this->settingService->branding(),
            'verificationDigest' => $this->receiptService->verificationDigest($receipt),
        ]);
    }

    public function downloadReceiptPdf(Request $request, Payment $payment): Response
    {
        Gate::authorize('view', $payment);

        $receipt = $payment->receipt;
        abort_if($receipt === null, 404, 'Receipt not found.');

        return $this->receiptService->downloadPdf($receipt, $request->boolean('inline'));
    }

    public function verifyOnline(Request $request, Payment $payment): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        Gate::authorize('viewAny', Payment::class);

        try {
            $verified = $this->paymentService->verifyOnlinePayment($payment->reference, $actor);

            return redirect()
                ->route('payments.receipt.show', $verified)
                ->with('status', "Paystack reference {$verified->reference} verified — Receipt {$verified->receipt?->receipt_number} issued.");
        } catch (\Throwable) {
            return redirect()
                ->route('payments.index')
                ->withErrors(['payment' => "Paystack verification did not confirm payment for {$payment->reference}."]);
        }
    }

    public function storeSettlement(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->can(PycPermission::AccountingPost->value), 403);

        $validated = $request->validate([
            'provider_settlement_reference' => ['required', 'string', 'max:160', 'unique:settlements,provider_settlement_reference'],
            'gross_ghs' => ['required', 'string', 'regex:/^\d+(?:\.\d{1,2})?$/'],
            'fee_ghs' => ['required', 'string', 'regex:/^\d+(?:\.\d{1,2})?$/'],
            'settlement_date' => ['required', 'date'],
        ]);

        $gross = Money::fromMajorString($validated['gross_ghs'], 'GHS');
        $fee = Money::fromMajorString($validated['fee_ghs'], 'GHS');

        $settlement = $this->paymentService->recordSettlement(
            providerSettlementReference: trim($validated['provider_settlement_reference']),
            grossPesewas: $gross->pesewas,
            feePesewas: $fee->pesewas,
            settlementDate: $validated['settlement_date'],
            actor: $actor,
        );

        return redirect()
            ->route('payments.index')
            ->with('status', "Recorded Paystack settlement {$settlement->provider_settlement_reference} and posted to bank ledger.");
    }

    public function exportCsv(): StreamedResponse
    {
        Gate::authorize('viewAny', Payment::class);

        $filename = 'cyc-payments-'.now('Africa/Accra')->format('Y-m-d').'.csv';

        return response()->streamDownload(function (): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fputcsv($out, ['Reference', 'Member No', 'Member Name', 'Method', 'Amount (GHS)', 'Payment Status', 'Approval Status', 'Receipt No', 'Date']);
            Payment::query()->with(['member', 'receipt'])->latest('id')->chunk(200, function ($rows) use ($out): void {
                foreach ($rows as $p) {
                    fputcsv($out, [
                        $p->reference,
                        $p->member?->member_number ?? '',
                        $p->member?->fullName() ?? '',
                        strtoupper($p->method),
                        $p->amountMoney()->formattedAmount(),
                        $p->payment_status,
                        $p->approval_status,
                        $p->receipt?->receipt_number ?? '',
                        ($p->posted_at ?? $p->created_at)?->timezone('Africa/Accra')->format('Y-m-d H:i') ?? '',
                    ]);
                }
            });
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function verifyReceipt(Request $request, ?string $receiptNumber = null): View
    {
        $lookup = trim((string) ($receiptNumber ?? $request->string('receipt_number')->toString()));
        $code = strtoupper(trim($request->string('code')->toString()));

        $receipt = $lookup !== ''
            ? \App\Modules\Payments\Models\Receipt::query()
                ->with(['payment.journalEntry', 'member'])
                ->where('receipt_number', $lookup)
                ->first()
            : null;

        $expectedCode = $receipt ? $this->receiptService->verificationDigest($receipt) : null;
        $codeMatches = $receipt !== null && ($code === '' || hash_equals((string) $expectedCode, $code));

        return view('portal.receipts.verify', [
            'lookup' => $lookup,
            'code' => $code,
            'receipt' => $receipt,
            'expectedCode' => $expectedCode,
            'codeMatches' => $codeMatches,
        ]);
    }
}
