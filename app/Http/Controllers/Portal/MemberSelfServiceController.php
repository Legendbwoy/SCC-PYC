<?php

declare(strict_types=1);

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Contributions\Models\MemberObligation;
use App\Modules\Contributions\Services\OutstandingBalanceService;
use App\Modules\Events\Models\PycEvent;
use App\Modules\Events\Services\EventService;
use App\Modules\Membership\Models\MemberGroup;
use App\Modules\Membership\Models\MemberProfileChangeRequest;
use App\Modules\Membership\Services\MemberProfileChangeService;
use App\Modules\Notifications\Services\RecipientResolver;
use App\Modules\Payments\Models\Payment;
use App\Modules\Payments\Services\PaymentService;
use App\Modules\Payments\Services\PaystackService;
use App\Support\Audit\AuditLogger;
use App\Support\Media\MediaManagementService;
use App\Support\Shared\Money;
use App\Support\Shared\SystemSettingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class MemberSelfServiceController extends Controller
{
    public function __construct(
        private readonly OutstandingBalanceService $balanceService,
        private readonly PaymentService $paymentService,
        private readonly PaystackService $paystackService,
        private readonly EventService $eventService,
        private readonly MemberProfileChangeService $profileChangeService,
        private readonly RecipientResolver $recipientResolver,
        private readonly MediaManagementService $mediaService,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function profile(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $member = $user->memberAccount?->member()->with(['groups', 'statusHistories'])->first();

        $pendingChangeRequest = $member !== null
            ? MemberProfileChangeRequest::query()
                ->where('member_id', $member->id)
                ->where('status', 'pending')
                ->latest('id')
                ->first()
            : null;

        $recentChangeRequests = $member !== null
            ? MemberProfileChangeRequest::query()
                ->with('reviewer')
                ->where('member_id', $member->id)
                ->latest('id')
                ->limit(5)
                ->get()
            : collect();

        return view('portal.member.profile', [
            'user' => $user,
            'member' => $member,
            'availableGroups' => MemberGroup::query()->where('is_active', true)->orderBy('name')->get(),
            'pendingChangeRequest' => $pendingChangeRequest,
            'recentChangeRequests' => $recentChangeRequests,
            'fieldLabels' => MemberProfileChangeService::FIELD_LABELS,
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $member = $user->memberAccount?->member()->with('groups')->first();

        abort_if($member === null, 403, 'No linked PYC membership record is attached to this account.');

        $request->validate([
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        /** @var UploadedFile|null $photo */
        $photo = $request->file('photo');

        try {
            $result = $this->profileChangeService->submitRequest(
                member: $member,
                input: $request->except(['_token', '_method', 'photo']),
                photo: $photo,
                actor: $user,
            );
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['profile' => $e->getMessage()])->withInput();
        }

        $instantCount = count($result['instant_fields']);
        $criticalCount = count($result['critical_fields']);

        if ($instantCount > 0 && $criticalCount > 0) {
            $msg = "Saved {$instantCount} personal profile field(s) immediately, and submitted {$criticalCount} critical ministry/sacrament update(s) for Admin / Secretary approval.";
        } elseif ($instantCount > 0) {
            $msg = "Your profile details ({$instantCount} field(s)) have been updated immediately.";
        } else {
            $msg = "Your critical ministry/sacrament update request ({$criticalCount} field(s)) has been submitted for Admin / Secretary approval.";
        }

        return redirect()
            ->route('member.profile')
            ->with('status', $msg);
    }

    public function cancelProfileChange(Request $request, MemberProfileChangeRequest $changeRequest): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $this->profileChangeService->cancelByMember($changeRequest, $user);

        return redirect()
            ->route('member.profile')
            ->with('status', 'Your pending profile update request has been withdrawn.');
    }

    public function dues(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $member = $user->memberAccount?->member;

        $statement = $member !== null
            ? $this->balanceService->memberStatement($member)
            : null;

        return view('portal.member.dues', [
            'user' => $user,
            'member' => $member,
            'statement' => $statement,
            'onlineGateway' => $this->paymentService->activeOnlineGateway(),
        ]);
    }

    public function downloadDuesStatement(Request $request, SystemSettingService $settingService): Response|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $member = $user->memberAccount?->member;

        if ($member === null) {
            return redirect()->route('member.dues')->withErrors(['statement' => 'No linked CYC membership record found.']);
        }

        $statement = $this->balanceService->memberStatement($member);
        $branding = $settingService->branding();
        $pdf = Pdf::loadView('pdf.member-statement', [
            'member' => $member,
            'statement' => $statement,
            'branding' => $branding,
        ]);

        $filename = 'cyc-statement-'.strtolower((string) ($member->member_number ?: $member->id)).'.pdf';

        return $pdf->download($filename);
    }

    public function payments(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $member = $user->memberAccount?->member;

        $payments = $member !== null
            ? Payment::query()->with('receipt')->where('member_id', $member->id)->latest('id')->paginate(15)
            : collect();

        $statement = $member !== null ? $this->balanceService->memberStatement($member) : null;

        $unpaidObligations = $member !== null
            ? MemberObligation::query()
                ->with('campaign')
                ->where('member_id', $member->id)
                ->whereIn('status', ['unpaid', 'partially_paid'])
                ->orderBy('due_date')
                ->orderBy('id')
                ->get()
            : collect();

        $onlineGateway = $this->paymentService->activeOnlineGateway();

        return view('portal.member.payments', [
            'user' => $user,
            'member' => $member,
            'payments' => $payments,
            'statement' => $statement,
            'unpaidObligations' => $unpaidObligations,
            'paystackMode' => $onlineGateway['mode'],
            'onlineGateway' => $onlineGateway,
            'paystackService' => $this->paystackService,
            'paymentLimits' => app(\App\Support\Finance\PaymentLimitsResolver::class)->resolveForMember($member),
            'minimumPayment' => app(\App\Support\Finance\PaymentLimitsResolver::class)->resolveForMember($member)['min_money'],
        ]);
    }

    public function initializePayment(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $member = $user->memberAccount?->member;
        abort_if($member === null, 403);

        if (! $this->paymentService->activeOnlineGateway()['configured']) {
            return redirect()
                ->route('member.payments')
                ->withErrors(['payment' => 'Online payments are coming soon. Please use Cash Collection via the Financial Secretary or Treasurer.']);
        }

        $validated = $request->validate([
            'amount_ghs' => ['required', 'string', 'regex:/^\d+(?:\.\d{1,2})?$/'],
            'obligation_ids' => ['nullable', 'array'],
            'obligation_ids.*' => [
                'integer',
                Rule::exists('member_obligations', 'id')->where('member_id', $member->id),
            ],
        ]);

        $money = Money::fromMajorString($validated['amount_ghs'], 'GHS');
        $limits = app(\App\Support\Finance\PaymentLimitsResolver::class)->resolveForMember($member);
        if ($money->pesewas < $limits['min_pesewas'] || $money->pesewas > $limits['max_online_pesewas']) {
            return back()
                ->withErrors(['amount_ghs' => "Please enter an amount between {$limits['min_money']->format()} and {$limits['max_online_money']->format()} ({$limits['label']})."])
                ->withInput();
        }

        $requestedAllocations = [];
        if (! empty($validated['obligation_ids'])) {
            $selectedObligations = MemberObligation::query()
                ->where('member_id', $member->id)
                ->whereIn('id', array_map('intval', $validated['obligation_ids']))
                ->orderBy('due_date')
                ->orderBy('id')
                ->get();

            $remaining = $money->pesewas;
            foreach ($selectedObligations as $ob) {
                if ($remaining <= 0) {
                    break;
                }
                $slice = min($remaining, $ob->outstandingPesewas());
                if ($slice > 0) {
                    $requestedAllocations[] = [
                        'obligation_id' => (int) $ob->id,
                        'amount_pesewas' => $slice,
                    ];
                    $remaining -= $slice;
                }
            }
        }

        try {
            $checkout = $this->paymentService->initializeOnlinePayment(
                member: $member,
                amountPesewas: $money->pesewas,
                requestedAllocations: $requestedAllocations,
                actor: $user,
            );
        } catch (\Throwable $e) {
            return back()
                ->withErrors(['payment' => 'Unable to initialize Paystack checkout right now: '.$e->getMessage()])
                ->withInput();
        }

        abort_unless($this->paystackService->isSafeCheckoutUrl($checkout['authorization_url']), 422, 'Untrusted checkout URL.');

        return redirect()->away($checkout['authorization_url']);
    }

    public function sandboxCheckout(Request $request, string $reference): View|RedirectResponse
    {
        abort_if(app()->isProduction(), 404);

        $payment = Payment::query()
            ->with(['member', 'receipt'])
            ->where('reference', $reference)
            ->firstOrFail();

        Gate::authorize('view', $payment);

        if ($payment->payment_status === 'posted' && $payment->receipt !== null) {
            return redirect()->route('payments.receipt.show', $payment);
        }

        return view('portal.member.paystack-sandbox', [
            'payment' => $payment,
            'member' => $payment->member,
        ]);
    }

    public function completeSandboxCheckout(Request $request, string $reference): RedirectResponse
    {
        abort_if(app()->isProduction(), 404);

        $payment = Payment::query()->where('reference', $reference)->firstOrFail();
        Gate::authorize('view', $payment);

        $validated = $request->validate([
            'outcome' => ['required', 'string', Rule::in(['success', 'cancelled'])],
            'channel' => ['nullable', 'string', Rule::in(['mobile_money', 'card', 'bank_transfer'])],
        ]);

        if ($validated['outcome'] === 'cancelled') {
            $this->paystackService->recordSandboxDecision(
                reference: $payment->reference,
                amountPesewas: $payment->amount_pesewas,
                currency: $payment->currency,
                status: 'abandoned',
                channel: (string) ($validated['channel'] ?? 'mobile_money'),
            );

            return redirect()
                ->route('member.payments')
                ->withErrors(['payment' => "Checkout for {$payment->reference} was cancelled."]);
        }

        $this->paystackService->recordSandboxDecision(
            reference: $payment->reference,
            amountPesewas: $payment->amount_pesewas,
            currency: $payment->currency,
            status: 'success',
            channel: (string) ($validated['channel'] ?? 'mobile_money'),
        );

        return redirect()->route('member.payments.callback', [
            'reference' => $payment->reference,
            'trxref' => $payment->reference,
        ]);
    }

    public function paymentCallback(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $reference = $request->string('reference')->trim()->toString()
            ?: $request->string('trxref')->trim()->toString();

        if ($reference === '' || ! preg_match('/^[A-Za-z0-9\-_]{3,64}$/', $reference)) {
            return redirect()->route('member.payments');
        }

        $payment = Payment::query()->where('reference', $reference)->firstOrFail();
        Gate::authorize('view', $payment);

        try {
            $verified = $this->paymentService->verifyOnlinePayment($reference, $user);

            if ($verified->receipt !== null) {
                return redirect()
                    ->route('payments.receipt.show', $verified)
                    ->with('status', "Payment {$verified->reference} confirmed! Official Receipt {$verified->receipt->receipt_number} has been issued.");
            }

            return redirect()
                ->route('member.payments')
                ->with('status', "Payment {$verified->reference} verified.");
        } catch (\Throwable) {
            return redirect()
                ->route('member.payments')
                ->withErrors(['payment' => "We could not confirm Paystack payment {$reference} yet. If you were debited, click Verify Status below or wait for automatic webhook confirmation."]);
        }
    }

    public function verifyPendingPayment(Request $request, Payment $payment): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        Gate::authorize('view', $payment);

        if ($payment->payment_status === 'posted' && $payment->receipt !== null) {
            return redirect()->route('payments.receipt.show', $payment);
        }

        try {
            $verified = $this->paymentService->verifyOnlinePayment($payment->reference, $user);

            return redirect()
                ->route('payments.receipt.show', $verified)
                ->with('status', "Payment {$verified->reference} verified and Official Receipt {$verified->receipt?->receipt_number} issued!");
        } catch (\Throwable) {
            return redirect()
                ->route('member.payments')
                ->withErrors(['payment' => "Paystack transaction {$payment->reference} has not been confirmed as paid."]);
        }
    }

    public function events(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $member = $user->memberAccount?->member;

        $events = PycEvent::query()
            ->with([
                'contributionCampaign',
                'galleryPhotos' => static fn ($q) => $q->where('is_public', true),
                'registrations' => static function ($q) use ($member): void {
                    if ($member !== null) {
                        $q->where('member_id', $member->id);
                    } else {
                        $q->whereRaw('1 = 0');
                    }
                },
            ])
            ->where('status', 'published')
            ->visibleToMembersAndPublic()
            ->orderBy('starts_at')
            ->get();

        return view('portal.member.events', [
            'member' => $member,
            'events' => $events,
        ]);
    }

    public function registerEvent(Request $request, PycEvent $event): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $member = $user->memberAccount?->member;
        abort_if($member === null, 403);

        if (! $this->paymentService->activeOnlineGateway()['configured']) {
            return redirect()
                ->route('member.payments')
                ->withErrors(['payment' => 'Online payments are coming soon. Please use Cash Collection via the Financial Secretary or Treasurer.']);
        }

        $this->eventService->registerMember((int) $event->id, (int) $member->id);

        return redirect()
            ->route('member.events')
            ->with('status', "You are registered for {$event->title}!");
    }

    public function cancelEventRegistration(Request $request, PycEvent $event): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $member = $user->memberAccount?->member;
        abort_if($member === null, 403);

        if (! $this->paymentService->activeOnlineGateway()['configured']) {
            return redirect()
                ->route('member.payments')
                ->withErrors(['payment' => 'Online payments are coming soon. Please use Cash Collection via the Financial Secretary or Treasurer.']);
        }

        $this->eventService->cancelRegistration((int) $event->id, (int) $member->id, 'Cancelled via Member Portal');

        return redirect()
            ->route('member.events')
            ->with('status', "Your registration for {$event->title} has been cancelled.");
    }
}
