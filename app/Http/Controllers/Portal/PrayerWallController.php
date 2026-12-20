<?php

declare(strict_types=1);

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\PrayerIntention;
use App\Models\PrayerIntentionReaction;
use App\Models\User;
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
        $category = trim((string) $request->query('category', ''));

        $intentions = collect();
        $prayedIds = [];
        $tablesReady = Schema::hasTable('prayer_intentions') && Schema::hasTable('prayer_intention_reactions');

        if ($tablesReady) {
            $intentions = PrayerIntention::query()
                ->whereIn('status', ['active', 'answered'])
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
            'intentions' => $intentions,
            'prayedIds' => $prayedIds,
            'categories' => self::CATEGORIES,
            'selectedCategory' => $category,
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
            'body' => ['required', 'string', 'min:5', 'max:600'],
            'is_anonymous' => ['nullable', 'boolean'],
        ]);

        $isAnon = $request->boolean('is_anonymous');
        PrayerIntention::query()->create([
            'user_id' => $user->id,
            'author_name' => $isAnon ? 'Anonymous Youth' : $user->name,
            'category' => $validated['category'],
            'body' => trim(strip_tags((string) $validated['body'])),
            'is_anonymous' => $isAnon,
            'prayers_count' => 1,
            'status' => 'active',
        ]);

        return redirect()
            ->route('prayer-wall.index')
            ->with('status', 'Your prayer intention has been shared with the CYC family.');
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
