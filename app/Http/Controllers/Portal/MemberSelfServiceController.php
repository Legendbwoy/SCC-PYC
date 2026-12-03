<?php

declare(strict_types=1);

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Contributions\Services\OutstandingBalanceService;
use App\Modules\Events\Models\PycEvent;
use App\Modules\Events\Services\EventService;
use App\Modules\Notifications\Services\RecipientResolver;
use App\Modules\Payments\Models\Payment;
use App\Modules\Payments\Services\PaymentService;
use App\Support\Audit\AuditLogger;
use App\Support\Media\MediaManagementService;
use App\Support\Shared\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;

class MemberSelfServiceController extends Controller
{
    public function __construct(
        private readonly OutstandingBalanceService $balanceService,
        private readonly PaymentService $paymentService,
        private readonly EventService $eventService,
        private readonly RecipientResolver $recipientResolver,
        private readonly MediaManagementService $mediaService,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function profile(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $member = $user->memberAccount?->member()->with(['groups', 'statusHistories'])->first();

        return view('portal.member.profile', [
            'user' => $user,
            'member' => $member,
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $member = $user->memberAccount?->member;

        abort_if($member === null, 403, 'No linked PYC membership record is attached to this account.');

        $validated = $request->validate([
            'preferred_name' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:32'],
            'whatsapp_phone' => ['nullable', 'string', 'max:32'],
            'address' => ['nullable', 'string', 'max:255'],
            'employment_status' => ['nullable', 'string', 'max:190'],
            'institution_or_workplace' => ['nullable', 'string', 'max:190'],
            'occupation' => ['nullable', 'string', 'max:220'],
            'skills_talents' => ['nullable', 'string', 'max:500'],
            'emergency_contact_name' => ['nullable', 'string', 'max:150'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:32'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $normalizedPhone = ! empty($validated['phone'])
            ? $this->recipientResolver->normalizePhone($validated['phone'])
            : null;

        if (! empty($validated['phone']) && $normalizedPhone === null) {
            return back()->withErrors(['phone' => 'Please enter a valid Ghana or international phone number.'])->withInput();
        }

        $normalizedWhatsapp = ! empty($validated['whatsapp_phone'])
            ? $this->recipientResolver->normalizePhone($validated['whatsapp_phone'])
            : null;

        if (! empty($validated['whatsapp_phone']) && $normalizedWhatsapp === null) {
            return back()->withErrors(['whatsapp_phone' => 'Please enter a valid WhatsApp phone number.'])->withInput();
        }

        $oldValues = $member->only([
            'preferred_name',
            'phone',
            'whatsapp_phone',
            'address',
            'employment_status',
            'institution_or_workplace',
            'occupation',
            'skills_talents',
            'emergency_contact_name',
            'emergency_contact_phone',
        ]);

        $updates = [
            'preferred_name' => $request->exists('preferred_name') ? ($validated['preferred_name'] ?? null) : $member->preferred_name,
            'phone' => $normalizedPhone ?? $member->phone,
            'whatsapp_phone' => $request->exists('whatsapp_phone')
                ? ($normalizedWhatsapp ?? null)
                : ($member->whatsapp_phone ?? $normalizedPhone),
            'address' => $validated['address'] ?? null,
            'employment_status' => $request->exists('employment_status') ? ($validated['employment_status'] ?? null) : $member->employment_status,
            'institution_or_workplace' => $request->exists('institution_or_workplace') ? ($validated['institution_or_workplace'] ?? null) : $member->institution_or_workplace,
            'occupation' => $validated['occupation'] ?? null,
            'skills_talents' => $request->exists('skills_talents') ? ($validated['skills_talents'] ?? null) : $member->skills_talents,
            'emergency_contact_name' => $validated['emergency_contact_name'] ?? null,
            'emergency_contact_phone' => ! empty($validated['emergency_contact_phone'])
                ? ($this->recipientResolver->normalizePhone($validated['emergency_contact_phone']) ?? $validated['emergency_contact_phone'])
                : null,
        ];

        $member->update($updates);

        if ($normalizedPhone !== null) {
            $user->update(['phone' => $normalizedPhone]);
        }

        if ($request->hasFile('photo')) {
            /** @var UploadedFile $photoFile */
            $photoFile = $request->file('photo');
            $this->mediaService->updateMemberPhoto($member, $photoFile, $user);
        }

        $this->auditLogger->log(
            event: 'members.self_profile_updated',
            category: 'membership',
            description: "Member [{$member->member_number}] updated their personal contact details.",
            auditable: $member,
            oldValues: $oldValues,
            newValues: $updates,
            actor: $user,
        );

        return redirect()
            ->route('member.profile')
            ->with('status', 'Your membership contact profile has been updated.');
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
        ]);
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

        return view('portal.member.payments', [
            'user' => $user,
            'member' => $member,
            'payments' => $payments,
            'statement' => $statement,
        ]);
    }

    public function initializePayment(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $member = $user->memberAccount?->member;
        abort_if($member === null, 403);

        $validated = $request->validate([
            'amount_ghs' => ['required', 'string', 'regex:/^\d+(?:\.\d{1,2})?$/'],
        ]);

        $money = Money::fromMajorString($validated['amount_ghs'], 'GHS');

        $checkout = $this->paymentService->initializeOnlinePayment(
            member: $member,
            amountPesewas: $money->pesewas,
            actor: $user,
        );

        return redirect()->away($checkout['authorization_url']);
    }

    public function paymentCallback(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $reference = $request->string('reference')->trim()->toString();

        if ($reference === '') {
            return redirect()->route('member.payments');
        }

        try {
            $verified = $this->paymentService->verifyOnlinePayment($reference, $user);

            return redirect()
                ->route('member.payments')
                ->with('status', "Payment {$verified->reference} confirmed! Official Receipt {$verified->receipt?->receipt_number} has been issued.");
        } catch (\Throwable $e) {
            return redirect()
                ->route('member.payments')
                ->withErrors(['payment' => 'Could not verify online payment automatically: '.$e->getMessage()]);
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

        $this->eventService->cancelRegistration((int) $event->id, (int) $member->id, 'Cancelled via Member Portal');

        return redirect()
            ->route('member.events')
            ->with('status', "Your registration for {$event->title} has been cancelled.");
    }
}
