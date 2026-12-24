<?php

declare(strict_types=1);

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\MemberFeedback;
use App\Models\User;
use App\Modules\Notifications\Notifications\PortalAlertNotification;
use App\Support\Security\PycPermission;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class FeedbackPortalController extends Controller
{
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $isAdminView = $user->isExecutiveOfficer()
            || $user->can(PycPermission::SettingsManage->value)
            || $user->can(PycPermission::UsersManage->value);

        $tablesReady = Schema::hasTable('member_feedback');
        $filter = $request->string('filter')->trim()->toString();

        if (! $tablesReady) {
            return view('portal.feedback.index', [
                'tablesReady' => false,
                'isAdminView' => $isAdminView,
                'filter' => $filter,
                'categories' => MemberFeedback::CATEGORIES,
                'stats' => ['avg' => 0, 'total' => 0, 'open_concerns' => 0, 'five_stars' => 0],
                'items' => collect(),
            ]);
        }

        $existingFeedback = null;
        if ($isAdminView) {
            $query = MemberFeedback::query()->with(['user', 'reviewer'])->latest('id');

            if ($filter === 'concerns') {
                $query->where('concern_flag', true);
            } elseif ($filter === 'pending') {
                $query->where('admin_status', 'new');
            } elseif ($filter === 'resolved') {
                $query->where('admin_status', 'resolved');
            }

            $all = MemberFeedback::query()->get(['rating', 'concern_flag', 'admin_status']);
            $stats = [
                'avg' => $all->count() > 0 ? round((float) $all->avg('rating'), 1) : 0.0,
                'total' => $all->count(),
                'open_concerns' => $all->where('concern_flag', true)->where('admin_status', '!=', 'resolved')->count(),
                'five_stars' => $all->where('rating', 5)->count(),
            ];

            $items = $query->paginate(20)->withQueryString();
        } else {
            $items = MemberFeedback::query()
                ->with('reviewer')
                ->where('user_id', $user->id)
                ->latest('id')
                ->paginate(15);

            $existingFeedback = $items->first();

            $stats = [
                'avg' => $items->count() > 0 ? round((float) $items->avg('rating'), 1) : 0.0,
                'total' => $items->total(),
                'open_concerns' => 0,
                'five_stars' => 0,
            ];
        }

        return view('portal.feedback.index', [
            'tablesReady' => true,
            'isAdminView' => $isAdminView,
            'filter' => $filter,
            'categories' => MemberFeedback::CATEGORIES,
            'stats' => $stats,
            'items' => $items,
            'existingFeedback' => $existingFeedback,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'category' => ['required', 'string', Rule::in(array_keys(MemberFeedback::CATEGORIES))],
            'subject' => ['nullable', 'string', 'max:120'],
            'comment' => ['nullable', 'string', 'max:1500'],
            'is_concern' => ['nullable', 'boolean'],
        ]);

        $rating = (int) $validated['rating'];
        $isConcern = $request->boolean('is_concern')
            || $validated['category'] === 'concern'
            || $rating <= 3;

        $payload = [
            'rating' => $rating,
            'category' => $validated['category'],
            'subject' => ! empty($validated['subject']) ? trim(strip_tags((string) $validated['subject'])) : null,
            'comment' => ! empty($validated['comment']) ? trim(strip_tags((string) $validated['comment'])) : null,
            'concern_flag' => $isConcern,
        ];

        $existing = MemberFeedback::query()
            ->where('user_id', $user->id)
            ->latest('id')
            ->first();

        if ($existing !== null) {
            if ($isConcern && $existing->admin_status === 'resolved') {
                $payload['admin_status'] = 'new';
            }
            $existing->update($payload);

            return redirect()
                ->route('feedback.index')
                ->with('status', 'Your rating & review has been updated.');
        }

        $feedback = MemberFeedback::query()->create(array_merge($payload, [
            'user_id' => $user->id,
            'admin_status' => 'new',
        ]));

        return redirect()
            ->route('feedback.index')
            ->with('status', $feedback->concern_flag
                ? 'Thank you! Your rating and concern have been logged for admin review.'
                : 'Thank you for rating and reviewing the CYC Portal!');
    }

    public function respond(Request $request, MemberFeedback $feedback): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless(
            $actor->isExecutiveOfficer()
            || $actor->can(PycPermission::SettingsManage->value)
            || $actor->can(PycPermission::UsersManage->value),
            403
        );

        $validated = $request->validate([
            'admin_status' => ['required', 'string', Rule::in(['new', 'reviewed', 'resolved'])],
            'admin_response' => ['nullable', 'string', 'max:1000'],
        ]);

        $responseText = trim(strip_tags((string) ($validated['admin_response'] ?? '')));

        $feedback->update([
            'admin_status' => $validated['admin_status'],
            'admin_response' => $responseText !== '' ? $responseText : $feedback->admin_response,
            'reviewed_by' => $actor->id,
            'reviewed_at' => now(),
        ]);

        if ($feedback->user && (int) $feedback->user_id !== (int) $actor->id) {
            $feedback->user->notify(new PortalAlertNotification(
                'Feedback Update',
                "An administrator marked your feedback as {$feedback->admin_status}" . ($responseText !== '' ? ": {$responseText}" : '.'),
                'feedback_response',
                null,
                ['url' => route('feedback.index')]
            ));
        }

        return back()->with('status', "Updated feedback status to {$feedback->admin_status}.");
    }
}
