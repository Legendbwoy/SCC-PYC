<?php

declare(strict_types=1);

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\PrayerIntention;
use App\Models\PrayerIntentionReaction;
use App\Models\User;
use App\Modules\Notifications\Notifications\PortalAlertNotification;
use App\Support\Security\PycPermission;
use App\Support\Security\PycRole;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class PrayerWallController extends Controller
{
    /**
     * @var list<string>
     */
    public const CATEGORIES = [
        'Thanksgiving',
        'Exams & Studies',
        'Family & Health',
        'Work & Career',
        'Spiritual Growth',
        'Church & Youth',
    ];

    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $isPriest = $user->isPriest() || $user->can(PycPermission::PrayerIntentionsAcknowledge->value);
        $category = trim((string) $request->query('category', ''));
        $ackFilter = trim((string) $request->query('ack', ''));
        $visFilter = trim((string) $request->query('visibility', ''));
        $mineOnly = $request->boolean('mine');

        $intentions = collect();
        $prayedIds = [];
        $tablesReady = Schema::hasTable('prayer_intentions') && Schema::hasTable('prayer_intention_reactions');
        $hasVisibilityCol = $tablesReady && Schema::hasColumn('prayer_intentions', 'visibility');
        $hasAckCol = $tablesReady && Schema::hasColumn('prayer_intentions', 'acknowledged_at');

        if ($tablesReady) {
            $intentions = PrayerIntention::query()
                ->whereIn('status', ['active', 'answered'])
                ->when($hasVisibilityCol && ! $isPriest, function ($q) use ($user): void {
                    $q->where(function ($inner) use ($user): void {
                        $inner->where('visibility', 'public')
                            ->orWhereNull('visibility')
                            ->orWhere('user_id', $user->id);
                    });
                })
                ->when($hasVisibilityCol && in_array($visFilter, ['public', 'priest_only'], true), function ($q) use ($visFilter): void {
                    $q->where('visibility', $visFilter);
                })
                ->when($mineOnly, fn ($q) => $q->where('user_id', $user->id))
                ->when($hasAckCol && $ackFilter === 'pending', fn ($q) => $q->whereNull('acknowledged_at'))
                ->when($hasAckCol && $ackFilter === 'acknowledged', fn ($q) => $q->whereNotNull('acknowledged_at'))
                ->when($category !== '' && in_array($category, self::CATEGORIES, true), fn ($q) => $q->where('category', $category))
                ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
                ->orderByDesc('id')
                ->paginate(18)
                ->withQueryString();

            $prayedIds = PrayerIntentionReaction::query()
                ->where('user_id', $user->id)
                ->whereIn('intention_id', $intentions->pluck('id')->all())
                ->pluck('intention_id')
                ->map(static fn ($id): int => (int) $id)
                ->all();
        }

        return view('portal.prayer-wall', [
            'user' => $user,
            'isPriest' => $isPriest,
            'intentions' => $intentions,
            'prayedIds' => $prayedIds,
            'categories' => self::CATEGORIES,
            'selectedCategory' => $category,
            'ackFilter' => $ackFilter,
            'visFilter' => $visFilter,
            'mineOnly' => $mineOnly,
            'tablesReady' => $tablesReady,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (! Schema::hasTable('prayer_intentions')) {
            return back()->withErrors(['prayer' => 'Prayer Wall table is not migrated yet.']);
        }

        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'category' => ['required', 'string', 'in:'.implode(',', self::CATEGORIES)],
            'visibility' => ['nullable', 'string', 'in:public,priest_only'],
            'body' => ['required', 'string', 'min:5', 'max:600'],
            'is_anonymous' => ['nullable', 'boolean'],
        ]);

        $isAnon = $request->boolean('is_anonymous');
        $visibility = (string) ($validated['visibility'] ?? 'public');
        $payload = [
            'user_id' => $user->id,
            'author_name' => $isAnon ? 'Anonymous Youth' : $user->name,
            'category' => $validated['category'],
            'body' => trim(strip_tags((string) $validated['body'])),
            'is_anonymous' => $isAnon,
            'prayers_count' => 1,
            'status' => 'active',
        ];
        if (Schema::hasColumn('prayer_intentions', 'visibility')) {
            $payload['visibility'] = $visibility;
        }

        $intention = PrayerIntention::query()->create($payload);
        app(\App\Services\DailyStreakService::class)->recordActivity($user, 'prayer_wall');

        if ($visibility === 'priest_only') {
            User::role(PycRole::Priest->value)
                ->where('status', 'active')
                ->where('id', '!=', $user->id)
                ->get()
                ->each(function (User $priest) use ($intention): void {
                    $priest->notify(new PortalAlertNotification(
                        'New Private Prayer Intention',
                        ($intention->is_anonymous ? 'An anonymous member' : $intention->author_name)
                            ." submitted a private {$intention->category} prayer intention.",
                        'prayer_intention',
                        null,
                        ['url' => route('prayer-wall.index', ['visibility' => 'priest_only'])]
                    ));
                });
        }

        return redirect()
            ->route('prayer-wall.index')
            ->with('status', $visibility === 'priest_only'
                ? 'Your private prayer intention has been sent to our Priests.'
                : 'Your prayer intention has been shared with the CYC family and Priests.');
    }

    public function acknowledge(Request $request, PrayerIntention $intention): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->isPriest() || $user->can(PycPermission::PrayerIntentionsAcknowledge->value), 403);

        $validated = $request->validate([
            'priest_note' => ['nullable', 'string', 'max:500'],
        ]);

        $note = trim(strip_tags((string) ($validated['priest_note'] ?? '')));

        $intention->update([
            'acknowledged_by_user_id' => $user->id,
            'acknowledged_by_name' => $user->name,
            'acknowledged_at' => now(),
            'priest_note' => $note !== '' ? $note : $intention->priest_note,
        ]);

        if ($intention->user && (int) $intention->user_id !== (int) $user->id) {
            $intention->user->notify(new PortalAlertNotification(
                'Prayer Intention Acknowledged',
                "{$user->name} acknowledged your {$intention->category} prayer intention and is praying with you.",
                'prayer_acknowledgement',
                null,
                ['url' => route('prayer-wall.index', ['mine' => 1])]
            ));
        }

        return back()->with('status', 'Prayer intention acknowledged and member notified.');
    }

    public function pray(Request $request, PrayerIntention $intention): JsonResponse|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $existing = PrayerIntentionReaction::query()
            ->where('intention_id', $intention->id)
            ->where('user_id', $user->id)
            ->first();

        if ($existing) {
            $existing->delete();
            $intention->decrement('prayers_count');
            $prayed = false;
        } else {
            PrayerIntentionReaction::query()->create([
                'intention_id' => $intention->id,
                'user_id' => $user->id,
                'created_at' => now(),
            ]);
            $intention->increment('prayers_count');
            $prayed = true;
            app(\App\Services\DailyStreakService::class)->recordActivity($user, 'prayer_wall');
        }

        $count = max(0, (int) ($intention->fresh()?->prayers_count ?? 0));

        if ($request->expectsJson()) {
            return response()->json([
                'prayed' => $prayed,
                'prayers_count' => $count,
            ]);
        }

        return back();
    }

    public function markAnswered(Request $request, PrayerIntention $intention): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless((int) $intention->user_id === (int) $user->id || $user->isExecutiveOfficer(), 403);

        $intention->update([
            'status' => $intention->status === 'answered' ? 'active' : 'answered',
        ]);

        return back()->with('status', $intention->status === 'answered'
            ? 'Praise God! Marked as Answered Prayer.'
            : 'Re-opened prayer intention.');
    }

    public function destroy(Request $request, PrayerIntention $intention): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless((int) $intention->user_id === (int) $user->id || $user->isExecutiveOfficer(), 403);

        $intention->delete();

        return back()->with('status', 'Prayer intention removed.');
    }
}
