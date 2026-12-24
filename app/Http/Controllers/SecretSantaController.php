<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\SecretSantaEntry;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SecretSantaController extends Controller
{
    public function results(Request $request): View
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->isExecutiveOfficer(), 403);

        $entries = Schema::hasTable('secret_santa_entries')
            ? SecretSantaEntry::query()
                ->with(['assignedEntry:id,full_name,chosen_number', 'user:id,name'])
                ->orderBy('chosen_number')
                ->get()
                ->each(static function (SecretSantaEntry $e): void {
                    $e->ensureQrCode();
                })
            : collect();

        $totalCount = $entries->count();
        $drawnCount = $entries->filter(static fn (SecretSantaEntry $e): bool => $e->assigned_entry_id !== null)->count();

        return view('portal.secret-santa-results', [
            'entries' => $entries,
            'totalCount' => $totalCount,
            'drawnCount' => $drawnCount,
            'pendingCount' => max(0, $totalCount - $drawnCount),
            'isVotingOpen' => SecretSantaEntry::isVotingOpen(),
            'santaEnabled' => SecretSantaEntry::isEnabled(),
            'drawsManuallyClosed' => SecretSantaEntry::areDrawsManuallyClosed(),
            'votingClosesAt' => SecretSantaEntry::votingClosesAt(),
            'receiptOpensAt' => SecretSantaEntry::receiptOpensAt(),
        ]);
    }

    public function updateConfig(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->isExecutiveOfficer() || $actor->can('settings.manage'), 403);

        $settings = app(\App\Support\Shared\SystemSettingService::class);
        $action = $request->input('config_action', 'save');

        if ($action === 'end_completely') {
            $settings->set('secret_santa.enabled', '0', 'events', 'boolean', null, true, $actor);
            $settings->set('secret_santa.draws_closed', '1', 'events', 'boolean', null, true, $actor);

            return back()->with('status', 'Secret Santa has been ended and hidden from members & guests.');
        }

        if ($action === 'reopen') {
            $settings->set('secret_santa.enabled', '1', 'events', 'boolean', null, true, $actor);
            $settings->set('secret_santa.draws_closed', '0', 'events', 'boolean', null, true, $actor);

            return back()->with('status', 'Secret Santa has been re-enabled and draws are open.');
        }

        $validated = $request->validate([
            'voting_closes_at' => ['required', 'date'],
            'receipt_opens_at' => ['required', 'date'],
            'santa_enabled' => ['nullable', 'boolean'],
            'draws_closed' => ['nullable', 'boolean'],
        ]);

        $closesAt = \Carbon\CarbonImmutable::parse($validated['voting_closes_at'], 'Africa/Accra')->format('Y-m-d H:i:s');
        $receiptAt = \Carbon\CarbonImmutable::parse($validated['receipt_opens_at'], 'Africa/Accra')->format('Y-m-d H:i:s');

        $settings->set('secret_santa.enabled', $request->boolean('santa_enabled') ? '1' : '0', 'events', 'boolean', null, true, $actor);
        $settings->set('secret_santa.draws_closed', $request->boolean('draws_closed') ? '1' : '0', 'events', 'boolean', null, true, $actor);
        $settings->set('secret_santa.voting_closes_at', $closesAt, 'events', 'string', null, true, $actor);
        $settings->set('secret_santa.receipt_opens_at', $receiptAt, 'events', 'string', null, true, $actor);

        return back()->with('status', 'Secret Santa schedule and status updated.');
    }

    public function destroyEntry(Request $request, SecretSantaEntry $entry): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->isExecutiveOfficer(), 403);

        $label = "{$entry->full_name} (#{$entry->chosen_number})";

        SecretSantaEntry::query()
            ->where('assigned_entry_id', $entry->id)
            ->update([
                'assigned_entry_id' => null,
                'drawn_at' => null,
            ]);

        $entry->delete();

        return back()->with('status', "Removed Secret Santa entry for {$label}. Any paired card is now available again.");
    }

    public function lookup(Request $request): JsonResponse
    {
        if (! Schema::hasTable('secret_santa_entries')) {
            return response()->json(['message' => 'Secret Santa table is not ready yet.'], 503);
        }

        if (! SecretSantaEntry::isEnabled()) {
            return response()->json(['message' => 'Secret Santa has ended for this season.'], 422);
        }

        if (! SecretSantaEntry::isVotingOpen()) {
            return response()->json([
                'message' => 'Secret Santa voting closed at End of Day on Friday (25 Dec 2026). Use the Receipt tab to reveal or scan QR codes!',
            ], 422);
        }

        $validated = $request->validate([
            'phone' => ['required', 'string', 'min:7', 'max:30'],
        ]);

        $normalized = SecretSantaEntry::normalizePhone($validated['phone']);
        if (strlen($normalized) < 7) {
            return response()->json(['message' => 'Please enter a valid phone number.'], 422);
        }

        $variants = SecretSantaEntry::phoneVariants($validated['phone']);
        $authUser = $request->user();
        if ($authUser !== null) {
            $authUser->loadMissing('memberAccount.member');
            $variants = array_values(array_unique(array_merge(
                $variants,
                SecretSantaEntry::phoneVariants($authUser->phone),
                SecretSantaEntry::phoneVariants($authUser->memberAccount?->member?->phone),
                SecretSantaEntry::phoneVariants($authUser->memberAccount?->member?->whatsapp_phone),
            )));
        }

        $existing = SecretSantaEntry::query()
            ->with('assignedEntry:id,full_name,chosen_number')
            ->where(function ($q) use ($variants, $authUser): void {
                if ($variants !== []) {
                    $q->whereIn('phone_normalized', $variants);
                }
                if ($authUser !== null) {
                    $q->orWhere('user_id', $authUser->id);
                }
            })
            ->first();

        if ($existing && $authUser !== null && $existing->user_id === null) {
            $existing->forceFill(['user_id' => $authUser->id])->save();
        }

        if ($existing) {
            if ($existing->assignedEntry !== null) {
                return response()->json([
                    'status' => 'already_drawn',
                    'entry' => [
                        'id' => (int) $existing->id,
                        'full_name' => $existing->full_name,
                        'chosen_number' => (int) $existing->chosen_number,
                    ],
                    'recipient' => [
                        'full_name' => $existing->assignedEntry->full_name,
                        'chosen_number' => (int) $existing->assignedEntry->chosen_number,
                    ],
                ]);
            }

            return response()->json([
                'status' => 'ready_to_draw',
                'entry' => [
                    'id' => (int) $existing->id,
                    'full_name' => $existing->full_name,
                    'chosen_number' => (int) $existing->chosen_number,
                ],
                'available_cards' => $this->availableCardsFor((int) $existing->id),
            ]);
        }

        return response()->json([
            'status' => 'new',
            'phone_normalized' => $normalized,
            'available_numbers' => $this->availableNumbers(),
        ]);
    }

    public function register(Request $request): JsonResponse
    {
        if (! Schema::hasTable('secret_santa_entries')) {
            return response()->json(['message' => 'Secret Santa table is not ready yet.'], 503);
        }

        if (! SecretSantaEntry::isEnabled()) {
            return response()->json(['message' => 'Secret Santa has ended for this season.'], 422);
        }

        if (! SecretSantaEntry::isVotingOpen()) {
            return response()->json([
                'message' => 'Secret Santa voting closed at End of Day on Friday (25 Dec 2026).',
            ], 422);
        }

        $validated = $request->validate([
            'phone' => ['required', 'string', 'min:7', 'max:30'],
            'full_name' => ['required', 'string', 'min:2', 'max:120'],
            'chosen_number' => ['required', 'integer', 'min:1', 'max:9999'],
        ]);

        $normalized = SecretSantaEntry::normalizePhone($validated['phone']);
        if (strlen($normalized) < 7) {
            return response()->json(['message' => 'Please enter a valid phone number.'], 422);
        }

        $variants = SecretSantaEntry::phoneVariants($validated['phone']);
        $authUser = $request->user();
        if ($authUser !== null) {
            $authUser->loadMissing('memberAccount.member');
            $variants = array_values(array_unique(array_merge(
                $variants,
                SecretSantaEntry::phoneVariants($authUser->phone),
                SecretSantaEntry::phoneVariants($authUser->memberAccount?->member?->phone),
                SecretSantaEntry::phoneVariants($authUser->memberAccount?->member?->whatsapp_phone),
            )));
        }

        $chosenNumber = (int) $validated['chosen_number'];
        $cleanName = trim(strip_tags((string) $validated['full_name']));
        if ($cleanName === '') {
            return response()->json(['message' => 'Please enter your full name.'], 422);
        }

        $result = DB::transaction(function () use ($authUser, $normalized, $variants, $validated, $cleanName, $chosenNumber): array {
            $existing = SecretSantaEntry::query()
                ->with('assignedEntry:id,full_name,chosen_number')
                ->where(function ($q) use ($variants, $authUser): void {
                    if ($variants !== []) {
                        $q->whereIn('phone_normalized', $variants);
                    }
                    if ($authUser !== null) {
                        $q->orWhere('user_id', $authUser->id);
                    }
                })
                ->lockForUpdate()
                ->first();

            if ($existing) {
                if ($authUser !== null && $existing->user_id === null) {
                    $existing->forceFill(['user_id' => $authUser->id])->save();
                }

                return ['duplicate' => true, 'entry' => $existing];
            }

            $numberTaken = SecretSantaEntry::query()
                ->where('chosen_number', $chosenNumber)
                ->lockForUpdate()
                ->exists();

            if ($numberTaken) {
                return ['number_taken' => true];
            }

            $entry = SecretSantaEntry::query()->create([
                'user_id' => $authUser?->id,
                'phone_normalized' => $normalized,
                'phone_display' => trim((string) $validated['phone']),
                'full_name' => $cleanName,
                'chosen_number' => $chosenNumber,
            ]);

            return ['entry' => $entry];
        });

        if (! empty($result['number_taken'])) {
            return response()->json([
                'message' => "Number #{$chosenNumber} was just claimed by someone else. Please pick another available number.",
                'available_numbers' => $this->availableNumbers(),
            ], 422);
        }

        /** @var SecretSantaEntry $entry */
        $entry = $result['entry'];
        $entry->ensureQrCode();

        if (! empty($result['duplicate']) && $entry->assignedEntry !== null) {
            return response()->json([
                'status' => 'already_drawn',
                'entry' => [
                    'id' => (int) $entry->id,
                    'full_name' => $entry->full_name,
                    'chosen_number' => (int) $entry->chosen_number,
                ],
                'recipient' => [
                    'full_name' => $entry->assignedEntry->full_name,
                    'chosen_number' => (int) $entry->assignedEntry->chosen_number,
                ],
            ]);
        }

        return response()->json([
            'status' => 'ready_to_draw',
            'entry' => [
                'id' => (int) $entry->id,
                'full_name' => $entry->full_name,
                'chosen_number' => (int) $entry->chosen_number,
            ],
            'available_cards' => $this->availableCardsFor((int) $entry->id),
        ]);
    }

    public function draw(Request $request): JsonResponse
    {
        if (! Schema::hasTable('secret_santa_entries')) {
            return response()->json(['message' => 'Secret Santa table is not ready yet.'], 503);
        }

        if (! SecretSantaEntry::isEnabled()) {
            return response()->json(['message' => 'Secret Santa has ended for this season.'], 422);
        }

        if (! SecretSantaEntry::isVotingOpen()) {
            return response()->json([
                'message' => 'Secret Santa voting closed at End of Day on Friday (25 Dec 2026).',
            ], 422);
        }

        $validated = $request->validate([
            'entry_id' => ['required', 'integer', 'exists:secret_santa_entries,id'],
            'target_entry_id' => ['required', 'integer', 'exists:secret_santa_entries,id'],
        ]);

        $entryId = (int) $validated['entry_id'];
        $targetId = (int) $validated['target_entry_id'];

        if ($entryId === $targetId) {
            return response()->json(['message' => 'You cannot pick your own number!'], 422);
        }

        $result = DB::transaction(function () use ($entryId, $targetId): array {
            $entry = SecretSantaEntry::query()->lockForUpdate()->findOrFail($entryId);

            if ($entry->assigned_entry_id !== null) {
                $existingRecipient = SecretSantaEntry::query()->find($entry->assigned_entry_id);

                return [
                    'already_drawn' => true,
                    'recipient' => $existingRecipient,
                ];
            }

            $alreadyClaimed = SecretSantaEntry::query()
                ->where('assigned_entry_id', $targetId)
                ->lockForUpdate()
                ->exists();

            if ($alreadyClaimed) {
                return ['claimed' => true];
            }

            $target = SecretSantaEntry::query()->lockForUpdate()->findOrFail($targetId);

            $entry->update([
                'assigned_entry_id' => $target->id,
                'drawn_at' => now(),
            ]);

            return ['recipient' => $target];
        });

        if (! empty($result['claimed'])) {
            return response()->json([
                'message' => 'That card was just picked by someone else! Choose another available card.',
                'available_cards' => $this->availableCardsFor($entryId),
            ], 422);
        }

        /** @var SecretSantaEntry|null $recipient */
        $recipient = $result['recipient'] ?? null;

        return response()->json([
            'ok' => true,
            'recipient' => [
                'full_name' => $recipient?->full_name ?? 'CYC Friend',
                'chosen_number' => (int) ($recipient?->chosen_number ?? 0),
            ],
        ]);
    }

    public function revealQrByNumber(Request $request): JsonResponse
    {
        if (! Schema::hasTable('secret_santa_entries')) {
            return response()->json(['message' => 'Secret Santa table is not ready yet.'], 503);
        }

        $validated = $request->validate([
            'chosen_number' => ['required', 'integer', 'min:1', 'max:9999'],
        ]);

        $entry = SecretSantaEntry::query()
            ->with('assignedEntry:id,full_name,chosen_number')
            ->where('chosen_number', (int) $validated['chosen_number'])
            ->first();

        if (! $entry) {
            return response()->json(['message' => 'No participant found with that Secret Santa number.'], 404);
        }

        $qrCode = $entry->ensureQrCode();

        return response()->json([
            'ok' => true,
            'entry' => [
                'full_name' => $entry->full_name,
                'chosen_number' => (int) $entry->chosen_number,
                'qr_code' => $qrCode,
            ],
            'recipient' => $entry->assignedEntry ? [
                'full_name' => $entry->assignedEntry->full_name,
                'chosen_number' => (int) $entry->assignedEntry->chosen_number,
            ] : null,
        ]);
    }

    public function scanReceipt(Request $request): JsonResponse
    {
        if (! Schema::hasTable('secret_santa_entries')) {
            return response()->json(['message' => 'Secret Santa table is not ready yet.'], 503);
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:80'],
        ]);

        $rawCode = strtoupper(trim($validated['code']));

        $gifter = SecretSantaEntry::query()
            ->with('assignedEntry:id,full_name,chosen_number')
            ->where('qr_code', $rawCode)
            ->first();

        if (! $gifter && preg_match('/^SANTA-(\d+)-[A-Z0-9]+$/', $rawCode, $m) === 1) {
            $candidate = SecretSantaEntry::query()
                ->with('assignedEntry:id,full_name,chosen_number')
                ->where('chosen_number', (int) $m[1])
                ->first();
            if ($candidate && $candidate->ensureQrCode() === $rawCode) {
                $gifter = $candidate;
            }
        }

        if (! $gifter) {
            return response()->json(['message' => 'Invalid or unrecognized Secret Santa QR receipt code.'], 404);
        }

        if ($gifter->gift_received_at === null) {
            $gifter->update(['gift_received_at' => now()]);
        }

        return response()->json([
            'ok' => true,
            'gifter' => [
                'full_name' => $gifter->full_name,
                'chosen_number' => (int) $gifter->chosen_number,
            ],
            'assigned_to' => $gifter->assignedEntry ? [
                'full_name' => $gifter->assignedEntry->full_name,
                'chosen_number' => (int) $gifter->assignedEntry->chosen_number,
            ] : null,
        ]);
    }

    /**
     * @return list<int>
     */
    private function availableNumbers(): array
    {
        $taken = SecretSantaEntry::query()
            ->pluck('chosen_number')
            ->map(static fn ($n): int => (int) $n)
            ->all();

        $poolSize = max(50, count($taken) + 25);
        $available = [];
        for ($i = 1; $i <= $poolSize; $i++) {
            if (! in_array($i, $taken, true)) {
                $available[] = $i;
            }
        }

        return $available;
    }

    /**
     * All other participants whose numbers have not yet been drawn by someone else.
     *
     * @return list<array{id: int, chosen_number: int}>
     */
    private function availableCardsFor(int $entryId): array
    {
        $claimedIds = SecretSantaEntry::query()
            ->whereNotNull('assigned_entry_id')
            ->pluck('assigned_entry_id')
            ->map(static fn ($id): int => (int) $id)
            ->all();

        return SecretSantaEntry::query()
            ->where('id', '!=', $entryId)
            ->when($claimedIds !== [], fn ($q) => $q->whereNotIn('id', $claimedIds))
            ->orderBy('chosen_number')
            ->get(['id', 'chosen_number'])
            ->map(static fn (SecretSantaEntry $item): array => [
                'id' => (int) $item->id,
                'chosen_number' => (int) $item->chosen_number,
            ])
            ->values()
            ->all();
    }

    private function normalizePhone(string $raw): string
    {
        return SecretSantaEntry::normalizePhone($raw);
    }
}
