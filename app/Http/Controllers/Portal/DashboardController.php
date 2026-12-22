<?php

declare(strict_types=1);

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Contributions\Models\MemberObligation;
use App\Modules\Contributions\Services\OutstandingBalanceService;
use App\Modules\Events\Models\EventRegistration;
use App\Modules\Events\Models\PycEvent;
use App\Modules\Expenses\Models\Expense;
use App\Modules\Membership\Models\Member;
use App\Modules\Membership\Models\MemberGroup;
use App\Modules\Notifications\Models\NotificationPreference;
use App\Modules\Payments\Models\Payment;
use App\Support\Audit\Models\AuditLog;
use App\Support\Security\PycPermission;
use App\Support\Security\PycRole;
use App\Support\Shared\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request, OutstandingBalanceService $balanceService): View
    {
        /** @var User $user */
        $user = $request->user();
        $currency = (string) config('pyc.organization.currency', 'GHS');

        $monthlyDues = Money::fromPesewas(
            (int) config('pyc.finance.monthly_dues_pesewas', 1000),
            $currency
        );

        $upcomingEventsQuery = PycEvent::query()
            ->with('contributionCampaign')
            ->visibleToMembersAndPublic()
            ->orderBy('starts_at');

        if ($user->isPriest()) {
            $hasPrayerTable = \Illuminate\Support\Facades\Schema::hasTable('prayer_intentions');
            $hasAckCol = $hasPrayerTable && \Illuminate\Support\Facades\Schema::hasColumn('prayer_intentions', 'acknowledged_at');
            $hasVisCol = $hasPrayerTable && \Illuminate\Support\Facades\Schema::hasColumn('prayer_intentions', 'visibility');

            $pendingIntentionsCount = ($hasPrayerTable && $hasAckCol)
                ? \App\Models\PrayerIntention::query()->whereNull('acknowledged_at')->count()
                : 0;
            $acknowledgedIntentionsCount = ($hasPrayerTable && $hasAckCol)
                ? \App\Models\PrayerIntention::query()->whereNotNull('acknowledged_at')->count()
                : 0;
            $privateIntentionsCount = ($hasPrayerTable && $hasVisCol)
                ? \App\Models\PrayerIntention::query()->where('visibility', 'priest_only')->count()
                : 0;
            $pendingIntentions = $hasPrayerTable
                ? \App\Models\PrayerIntention::query()
                    ->when($hasAckCol, fn ($q) => $q->whereNull('acknowledged_at'))
                    ->latest('id')
                    ->limit(8)
                    ->get()
                : collect();

            $hasChatTables = \Illuminate\Support\Facades\Schema::hasTable('direct_conversations')
                && \Illuminate\Support\Facades\Schema::hasTable('direct_messages');

            $recentConversations = $hasChatTables
                ? \App\Models\DirectConversation::query()
                    ->with(['userOne', 'userTwo', 'latestMessage'])
                    ->where(function ($q) use ($user): void {
                        $q->where('user_one_id', $user->id)->orWhere('user_two_id', $user->id);
                    })
                    ->orderByDesc('last_message_at')
                    ->limit(5)
                    ->get()
                : collect();

            $unreadDirectChatsCount = $hasChatTables
                ? \App\Models\DirectMessage::query()
                    ->where('sender_id', '!=', $user->id)
                    ->whereNull('read_at')
                    ->whereHas('conversation', function ($q) use ($user): void {
                        $q->where('user_one_id', $user->id)->orWhere('user_two_id', $user->id);
                    })
                    ->count()
                : 0;

            return view('portal.priest-dashboard', [
                'user' => $user,
                'pendingIntentionsCount' => $pendingIntentionsCount,
                'acknowledgedIntentionsCount' => $acknowledgedIntentionsCount,
                'privateIntentionsCount' => $privateIntentionsCount,
                'pendingIntentions' => $pendingIntentions,
                'recentConversations' => $recentConversations,
                'unreadDirectChatsCount' => $unreadDirectChatsCount,
                'upcomingEvents' => (clone $upcomingEventsQuery)->limit(4)->get(),
            ]);
        }

        if (! $user->isExecutiveOfficer()) {
            $memberAccount = $user->memberAccount()->with('member.groups')->first();
            $memberRecord = $memberAccount?->member;
            $statement = $memberRecord !== null ? $balanceService->memberStatement($memberRecord) : null;

            $upcomingEvents = (clone $upcomingEventsQuery)
                ->with([
                    'registrations' => static fn ($q) => $q->where('member_id', $memberRecord?->id ?? 0),
                ])
                ->limit(3)
                ->get();

            $recentPayments = $memberRecord !== null
                ? Payment::query()
                    ->with('receipt')
                    ->where('member_id', $memberRecord->id)
                    ->latest('created_at')
                    ->limit(4)
                    ->get()
                : collect();

            $recentRegistrations = $memberRecord !== null
                ? EventRegistration::query()
                    ->with('event')
                    ->where('member_id', $memberRecord->id)
                    ->latest('created_at')
                    ->limit(3)
                    ->get()
                : collect();

            $unreadNotificationsCount = $user->unreadNotifications()->count();
            $notificationPreference = NotificationPreference::query()->firstOrCreate(
                ['user_id' => $user->id],
                [
                    'sms_enabled' => true,
                    'email_enabled' => true,
                    'in_app_enabled' => true,
                    'category_preferences' => [
                        'events' => true,
                        'announcements' => true,
                    ],
                ]
            );

            $monthStart = now('Africa/Accra')->startOfMonth();
            $myQuizRounds = \Illuminate\Support\Facades\Schema::hasTable('faith_game_scores')
                ? \App\Models\FaithGameScore::query()->where('user_id', $user->id)->where('created_at', '>=', $monthStart)->count()
                : 0;
            $myEventsAttended = $memberRecord
                ? \App\Modules\Events\Models\EventRegistration::query()
                    ->where('member_id', $memberRecord->id)
                    ->where(static function ($q): void {
                        $q->where('status', 'attended')->orWhereNotNull('attended_at');
                    })
                    ->count()
                : 0;
            $myPrayersOffered = \Illuminate\Support\Facades\Schema::hasTable('prayer_intention_reactions')
                ? \App\Models\PrayerIntentionReaction::query()->where('user_id', $user->id)->count()
                : 0;
            $societyCup = \Illuminate\Support\Facades\Schema::hasTable('faith_game_scores')
                ? \App\Models\FaithGameScore::query()
                    ->whereNotNull('society_name')
                    ->where('society_name', '!=', '')
                    ->where('created_at', '>=', $monthStart)
                    ->selectRaw('society_name, SUM(score) as total_points')
                    ->groupBy('society_name')
                    ->orderByDesc('total_points')
                    ->limit(4)
                    ->get()
                : collect();

            $secretSantaEntry = null;
            if (\Illuminate\Support\Facades\Schema::hasTable('secret_santa_entries')) {
                $phoneVariants = array_values(array_unique(array_merge(
                    \App\Models\SecretSantaEntry::phoneVariants($memberRecord?->phone),
                    \App\Models\SecretSantaEntry::phoneVariants($memberRecord?->whatsapp_phone),
                    \App\Models\SecretSantaEntry::phoneVariants($user->phone),
                )));

                $secretSantaEntry = \App\Models\SecretSantaEntry::query()
                    ->with('assignedEntry:id,full_name,chosen_number')
                    ->where(function ($q) use ($user, $phoneVariants): void {
                        $q->where('user_id', $user->id);
                        if ($phoneVariants !== []) {
                            $q->orWhereIn('phone_normalized', $phoneVariants);
                        }
                    })
                    ->first();

                if ($secretSantaEntry && $secretSantaEntry->user_id === null) {
                    $secretSantaEntry->forceFill(['user_id' => $user->id])->save();
                }
            }

            return view('portal.member-dashboard', [
                'user' => $user,
                'member' => $memberRecord,
                'statement' => $statement,
                'monthlyDues' => $monthlyDues,
                'nextEvent' => $upcomingEvents->first(),
                'upcomingEvents' => $upcomingEvents,
                'recentPayments' => $recentPayments,
                'recentRegistrations' => $recentRegistrations,
                'unreadNotificationsCount' => $unreadNotificationsCount,
                'notificationPreference' => $notificationPreference,
                'onlineGateway' => app(\App\Modules\Payments\Services\PaymentService::class)->activeOnlineGateway(),
                'myQuizRounds' => $myQuizRounds,
                'myEventsAttended' => $myEventsAttended,
                'myPrayersOffered' => $myPrayersOffered,
                'societyCup' => $societyCup,
                'secretSantaEntry' => $secretSantaEntry,
                'streakSummary' => app(\App\Services\DailyStreakService::class)->summaryForUser($user),
            ]);
        }

        $recentAuditLogs = $user->can(PycPermission::AuditLogsView->value)
            ? AuditLog::query()->with('actor')->latest('created_at')->limit(6)->get()
            : collect();

        $duesTotals = $balanceService->totals();
        $monthlyDuesTotals = $balanceService->totals(frequency: 'monthly');
        $totalPostedPesewas = (int) Payment::query()
            ->where('payment_status', 'posted')
            ->sum('amount_pesewas');

        $currentMonthStart = now()->startOfMonth();
        $thisMonthDuesPesewas = (int) Payment::query()
            ->where('payment_status', 'posted')
            ->where('created_at', '>=', $currentMonthStart)
            ->sum('amount_pesewas');

        $pendingCashCount = Payment::query()
            ->where('approval_status', 'pending_approval')
            ->count();

        $pendingCashItems = $user->can(PycPermission::PaymentsView->value)
            ? Payment::query()
                ->with(['member', 'recorder'])
                ->where('approval_status', 'pending_approval')
                ->latest('created_at')
                ->limit(5)
                ->get()
            : collect();

        $pendingExpenseItems = $user->can(PycPermission::ExpensesView->value)
            ? Expense::query()
                ->with(['category', 'submitter'])
                ->whereIn('status', ['submitted', 'approved'])
                ->latest('created_at')
                ->limit(5)
                ->get()
            : collect();

        $paystackNetPesewas = (int) Payment::query()
            ->where('payment_status', 'posted')
            ->where('method', 'paystack')
            ->sum('amount_pesewas');

        $recentApplications = $user->can(PycPermission::MembersView->value)
            ? Member::query()
                ->latest('created_at')
                ->limit(5)
                ->get()
            : collect();

        $recentTransactions = $user->can(PycPermission::PaymentsView->value)
            ? Payment::query()
                ->with(['member', 'receipt'])
                ->where('payment_status', 'posted')
                ->latest('posted_at')
                ->latest('id')
                ->limit(5)
                ->get()
            : collect();

        // Build 6-month Payment vs Dues trend for Chart.js
        $trendLabels = [];
        $trendPayments = [];
        $trendDues = [];
        for ($i = 5; $i >= 0; $i--) {
            $monthDate = now()->subMonths($i);
            $periodKey = $monthDate->format('Y-m');
            $trendLabels[] = $monthDate->format('M');

            $monthPayPesewas = (int) Payment::query()
                ->where('payment_status', 'posted')
                ->whereBetween('created_at', [
                    $monthDate->copy()->startOfMonth(),
                    $monthDate->copy()->endOfMonth(),
                ])
                ->sum('amount_pesewas');

            $monthDuesPesewas = (int) MemberObligation::query()
                ->where('period_key', $periodKey)
                ->sum('amount_due_pesewas');

            $trendPayments[] = round($monthPayPesewas / 100, 2);
            $trendDues[] = round($monthDuesPesewas / 100, 2);
        }

        $trendExpenses = [];
        foreach (range(5, 0) as $monthsAgo) {
            $cursor = now()->startOfMonth()->subMonths($monthsAgo);
            $monthExpPesewas = (int) Expense::query()
                ->where('status', 'posted')
                ->whereBetween('expense_date', [$cursor->toDateString(), $cursor->copy()->endOfMonth()->toDateString()])
                ->sum('amount_pesewas');
            $trendExpenses[] = round($monthExpPesewas / 100, 2);
        }

        $eventAttendanceStats = PycEvent::query()
            ->withCount([
                'registrations as registered_count' => static fn ($q) => $q->whereIn('status', ['registered', 'attended']),
                'registrations as attended_count' => static fn ($q) => $q->where('status', 'attended'),
            ])
            ->where('status', '!=', 'cancelled')
            ->orderByDesc('starts_at')
            ->limit(4)
            ->get()
            ->map(static fn (PycEvent $ev): array => [
                'title' => $ev->title,
                'registered' => (int) $ev->registered_count,
                'attended' => (int) $ev->attended_count,
                'date' => $ev->starts_at->timezone('Africa/Accra')->format('M d'),
            ])->values()->all();

        $upcomingEvents = (clone $upcomingEventsQuery)->limit(3)->get();

        return view('portal.executive-dashboard', [
            'user' => $user,
            'monthlyDues' => $monthlyDues,
            'duesTotals' => $duesTotals,
            'monthlyDuesCollected' => $monthlyDuesTotals['collected'],
            'totalReceipts' => Money::fromPesewas($totalPostedPesewas, $currency),
            'thisMonthReceipts' => Money::fromPesewas($thisMonthDuesPesewas, $currency),
            'paystackNetReceipts' => Money::fromPesewas($paystackNetPesewas, $currency),
            'pendingCashItems' => $pendingCashItems,
            'pendingExpenseItems' => $pendingExpenseItems,
            'stats' => [
                'active_members' => Member::query()->where('status', 'active')->count(),
                'pending_members' => Member::query()->where('status', 'pending')->count(),
                'total_users' => User::query()->count(),
                'active_officers' => User::query()
                    ->whereHas('roles', static fn ($q) => $q->whereIn('name', PycRole::executiveRoleNames()))
                    ->where('status', 'active')
                    ->count(),
                'upcoming_events_count' => (clone $upcomingEventsQuery)->count(),
                'events_this_year' => PycEvent::query()->whereYear('starts_at', now()->year)->count(),
                'active_groups' => MemberGroup::query()->where('is_active', true)->count(),
                'pending_cash_approvals' => $pendingCashCount,
            ],
            'recentApplications' => $recentApplications,
            'recentTransactions' => $recentTransactions,
            'upcomingEvents' => $upcomingEvents,
            'paymentTrend' => [
                'labels' => $trendLabels,
                'payments' => $trendPayments,
                'dues' => $trendDues,
                'expenses' => $trendExpenses,
            ],
            'eventAttendanceStats' => $eventAttendanceStats,
            'recentAuditLogs' => $recentAuditLogs,
        ]);
    }
}
