<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\ApiHealthController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\ExecutiveProfileController;
use App\Http\Controllers\Admin\MediaGalleryController;
use App\Http\Controllers\Admin\RolePermissionController;
use App\Http\Controllers\Admin\RosaryStudioController;
use App\Http\Controllers\Admin\SystemSettingController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\Api\V1\ApiTokenController;
use App\Http\Controllers\Auth\MemberInvitationController;
use App\Http\Controllers\Portal\AccountingPortalController;
use App\Http\Controllers\Portal\CommunicationsController;
use App\Http\Controllers\Portal\ContributionsController;
use App\Http\Controllers\Portal\DashboardController;
use App\Http\Controllers\Portal\EventsPortalController;
use App\Http\Controllers\Portal\ExpensesPortalController;
use App\Http\Controllers\Portal\GoogleSyncController;
use App\Http\Controllers\Portal\LiturgicalRosterController;
use App\Http\Controllers\Portal\MemberSelfServiceController;
use App\Http\Controllers\Portal\MembershipController;
use App\Http\Controllers\Portal\ModuleOverviewController;
use App\Http\Controllers\Portal\NotificationPreferenceController;
use App\Http\Controllers\Portal\PaymentsPortalController;
use App\Http\Controllers\Portal\ReportsPortalController;
use App\Http\Controllers\Portal\SecurityProfileController;
use App\Http\Controllers\FaithGuideController;
use App\Http\Controllers\FaithMultiplayerController;
use App\Http\Controllers\PublicBooksController;
use App\Http\Controllers\PublicGalleryController;
use App\Http\Controllers\PublicGamesController;
use App\Http\Controllers\PublicReadingsController;
use App\Http\Controllers\PublicRosaryAudioController;
use App\Modules\Events\Models\PycEvent;
use App\Modules\Events\Services\LiturgicalCalendarService;
use App\Modules\Membership\Models\Member;
use App\Modules\Membership\Models\MemberGroup;
use App\Support\Liturgical\CatholicPrayersCatalog;
use App\Support\Media\Models\ExecutiveProfile;
use App\Support\Media\Models\MediaAsset;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

Route::get('/', static function () {
    $upcomingEvents = Schema::hasTable('events')
        ? PycEvent::query()
            ->visibleToMembersAndPublic()
            ->orderBy('starts_at')
            ->limit(9)
            ->get()
        : collect();

    $calendarEvents = Schema::hasTable('events')
        ? PycEvent::query()
            ->visibleToMembersAndPublic()
            ->whereBetween('starts_at', [
                now('Africa/Accra')->startOfMonth()->subMonth(),
                now('Africa/Accra')->endOfMonth()->addMonths(6),
            ])
            ->orderBy('starts_at')
            ->get()
        : collect();

    $ministries = Schema::hasTable('member_groups')
        ? MemberGroup::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->limit(8)
            ->get()
        : collect();

    $publicGalleryPhotos = Schema::hasTable('media_assets')
        ? MediaAsset::query()
            ->with('event')
            ->where('is_public', true)
            ->orderByDesc('is_featured')
            ->latest('id')
            ->limit(6)
            ->get()
        : collect();

    $executives = Schema::hasTable('executive_profiles')
        ? ExecutiveProfile::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
        : collect();

    $liturgicalDays = app(LiturgicalCalendarService::class)
        ->forMonthRange(now('Africa/Accra')->toImmutable()->startOfMonth()->subMonth(), 8);

    $birthdayCelebrants = Schema::hasTable('members')
        ? Member::birthdayCelebrantsToday()
        : collect();

    return view('welcome', [
        'upcomingEvents' => $upcomingEvents,
        'calendarEvents' => $calendarEvents,
        'liturgicalDays' => $liturgicalDays,
        'ministries' => $ministries,
        'publicGalleryPhotos' => $publicGalleryPhotos,
        'executives' => $executives,
        'birthdayCelebrants' => $birthdayCelebrants,
    ]);
})->name('home');

Route::get('/api/liturgical-calendar', static function (Request $request, LiturgicalCalendarService $liturgical) {
    $now = now('Africa/Accra');
    $year = max(1970, min(2100, (int) $request->integer('year', $now->year)));
    $month = max(1, min(12, (int) $request->integer('month', $now->month)));

    $start = CarbonImmutable::create($year, $month, 1, 0, 0, 0, 'Africa/Accra')->startOfMonth();
    $end = $start->endOfMonth();

    $events = Schema::hasTable('events')
        ? PycEvent::query()
            ->where('status', '!=', 'cancelled')
            ->whereBetween('starts_at', [$start, $end])
            ->orderBy('starts_at')
            ->get()
            ->map(static function (PycEvent $ev): array {
                $local = $ev->starts_at->timezone('Africa/Accra');

                return [
                    'id' => $ev->id,
                    'title' => $ev->title,
                    'eventType' => $ev->event_type ?? 'activity',
                    'eventTypeLabel' => $ev->eventTypeLabel(),
                    'date' => $local->format('Y-m-d'),
                    'dateLabel' => $local->format('D, M j'),
                    'time' => $local->format('g:i A'),
                    'venue' => $ev->venue,
                    'url' => auth()->check()
                        ? (auth()->user()->canAccessEventsAdmin() ? route('events.show', $ev) : route('member.events'))
                        : route('login'),
                ];
            })->values()
        : collect();

    return response()->json([
        'year' => $year,
        'month' => $month,
        'liturgical' => $liturgical->forMonth($year, $month),
        'events' => $events,
    ]);
})->name('liturgical-calendar.month');

Route::get('/gallery', PublicGalleryController::class)->name('gallery');
Route::get('/gallery/download/{mediaAsset}', [PublicGalleryController::class, 'download'])->name('gallery.download');
Route::post('/gallery/download-bulk', [PublicGalleryController::class, 'downloadBulk'])->name('gallery.download-bulk');
Route::get('/readings', PublicReadingsController::class)->name('readings');
Route::get('/books', [PublicBooksController::class, 'index'])->name('books');
Route::get('/api/books/bible', [PublicBooksController::class, 'bibleChapter'])->name('books.bible');
Route::middleware('auth')->group(function (): void {
    Route::post('/books/hymns', [PublicBooksController::class, 'storeHymn'])->name('books.hymns.store');
    Route::delete('/books/hymns/{id}', [PublicBooksController::class, 'destroyHymn'])->name('books.hymns.destroy');
});
Route::get('/games', [PublicGamesController::class, 'index'])->name('games.index');
Route::post('/secret-santa/lookup', [\App\Http\Controllers\SecretSantaController::class, 'lookup'])->middleware('throttle:30,1')->name('secret-santa.lookup');
Route::post('/secret-santa/register', [\App\Http\Controllers\SecretSantaController::class, 'register'])->middleware('throttle:20,1')->name('secret-santa.register');
Route::post('/secret-santa/draw', [\App\Http\Controllers\SecretSantaController::class, 'draw'])->middleware('throttle:20,1')->name('secret-santa.draw');
Route::post('/secret-santa/receipt-code', [\App\Http\Controllers\SecretSantaController::class, 'revealQrByNumber'])->middleware('throttle:30,1')->name('secret-santa.receipt-code');
Route::post('/secret-santa/scan-receipt', [\App\Http\Controllers\SecretSantaController::class, 'scanReceipt'])->middleware('throttle:30,1')->name('secret-santa.scan-receipt');
Route::get('/receipts/verify/{receiptNumber?}', [PaymentsPortalController::class, 'verifyReceipt'])->middleware('throttle:60,1')->name('receipts.verify');
Route::get('/secret-santa/results', [\App\Http\Controllers\SecretSantaController::class, 'results'])->middleware('auth')->name('secret-santa.results');
Route::post('/secret-santa/config', [\App\Http\Controllers\SecretSantaController::class, 'updateConfig'])->middleware('auth')->name('secret-santa.config');
Route::delete('/secret-santa/results/{entry}', [\App\Http\Controllers\SecretSantaController::class, 'destroyEntry'])->middleware('auth')->name('secret-santa.results.destroy');
Route::get('/api/games/trivia-bank', [PublicGamesController::class, 'triviaBank'])->middleware('throttle:30,1')->name('games.trivia-bank');
Route::post('/games/score', [PublicGamesController::class, 'storeScore'])->middleware('throttle:20,1')->name('games.score');
Route::get('/api/faith-guide/faqs', [FaithGuideController::class, 'faqs'])->name('faith-guide.faqs');
Route::post('/api/faith-guide/ask', [FaithGuideController::class, 'ask'])->middleware('throttle:30,1')->name('faith-guide.ask');
Route::post('/api/faith-guide/faqs', [FaithGuideController::class, 'storeFaq'])
    ->middleware(['auth', 'throttle:20,1'])
    ->name('faith-guide.store');
Route::post('/games/presence', [FaithMultiplayerController::class, 'presence'])->middleware('throttle:40,1')->name('games.presence');
Route::get('/portal/online-users', [FaithMultiplayerController::class, 'onlineUsers'])->middleware(['auth', 'throttle:60,1'])->name('portal.online-users');
Route::get('/games/rooms', [FaithMultiplayerController::class, 'listRooms'])->middleware('throttle:40,1')->name('games.rooms.index');
Route::post('/games/rooms', [FaithMultiplayerController::class, 'createRoom'])->middleware('throttle:15,1')->name('games.rooms.create');
Route::put('/games/rooms/{room}', [FaithMultiplayerController::class, 'updateRoom'])->middleware('throttle:20,1')->name('games.rooms.update');
Route::delete('/games/rooms/{room}', [FaithMultiplayerController::class, 'destroyRoom'])->middleware('throttle:15,1')->name('games.rooms.destroy');
Route::post('/games/rooms/join', [FaithMultiplayerController::class, 'joinRoom'])->middleware('throttle:20,1')->name('games.rooms.join');
Route::post('/games/rooms/{room}/invite', [FaithMultiplayerController::class, 'inviteMember'])->middleware('throttle:20,1')->name('games.rooms.invite');
Route::post('/games/rooms/{room}/decline', [FaithMultiplayerController::class, 'declineInvite'])->middleware('throttle:20,1')->name('games.rooms.decline');
Route::get('/games/rooms/{room}/state', [FaithMultiplayerController::class, 'roomState'])->middleware('throttle:60,1')->name('games.rooms.state');
Route::post('/games/rooms/{room}/start', [FaithMultiplayerController::class, 'startRoom'])->middleware('throttle:15,1')->name('games.rooms.start');
Route::post('/games/rooms/{room}/moderator', [FaithMultiplayerController::class, 'assignModerator'])->middleware('throttle:20,1')->name('games.rooms.moderator');
Route::post('/games/rooms/{room}/rules', [FaithMultiplayerController::class, 'updateRules'])->middleware('throttle:20,1')->name('games.rooms.rules');
Route::post('/games/rooms/{room}/restart', [FaithMultiplayerController::class, 'restartRoom'])->middleware('throttle:15,1')->name('games.rooms.restart');
Route::post('/games/rooms/{room}/new-game', [FaithMultiplayerController::class, 'newGameRoom'])->middleware('throttle:15,1')->name('games.rooms.new-game');
Route::post('/games/rooms/{room}/progress', [FaithMultiplayerController::class, 'updateProgress'])->middleware('throttle:40,1')->name('games.rooms.progress');
Route::post('/games/rooms/{room}/chat', [FaithMultiplayerController::class, 'sendChat'])->middleware('throttle:30,1')->name('games.rooms.chat');
Route::post('/games/rooms/{room}/chat/{message}/react', [FaithMultiplayerController::class, 'reactChat'])->middleware('throttle:60,1')->name('games.rooms.chat.react');
Route::post('/games/rooms/{room}/chat/{message}/pin', [FaithMultiplayerController::class, 'pinChat'])->middleware('throttle:30,1')->name('games.rooms.chat.pin');
Route::delete('/games/rooms/{room}/chat/{message}', [FaithMultiplayerController::class, 'deleteChat'])->middleware('throttle:30,1')->name('games.rooms.chat.delete');
Route::middleware('auth')->group(function (): void {
    Route::post('/games/questions', [PublicGamesController::class, 'storeQuestion'])->name('games.questions.store');
    Route::delete('/games/questions/{id}', [PublicGamesController::class, 'destroyQuestion'])->name('games.questions.destroy');
    Route::post('/games/who-am-i', [PublicGamesController::class, 'storeWhoAmI'])->name('games.who-am-i.store');
    Route::delete('/games/who-am-i/{id}', [PublicGamesController::class, 'destroyWhoAmI'])->name('games.who-am-i.destroy');
});
Route::get('/prayers', static function () {
    return view('prayers', [
        'prayerCategories' => CatholicPrayersCatalog::categories(),
        'rosaryMysteries' => CatholicPrayersCatalog::rosaryMysteries(),
        'rosaryPrayers' => CatholicPrayersCatalog::rosaryCorePrayers(),
        'todayMysteryKey' => CatholicPrayersCatalog::mysteryKeyForWeekday(now('Africa/Accra')->dayOfWeek),
    ]);
})->name('prayers');
Route::get('/api/rosary/voices', [PublicRosaryAudioController::class, 'voices'])->name('rosary.voices');
Route::post('/api/rosary/speak', [PublicRosaryAudioController::class, 'speak'])->name('rosary.speak');

Route::post('/two-factor-challenge/sms', [\App\Http\Controllers\Auth\SmsTwoFactorChallengeController::class, 'verify'])
    ->middleware(['guest', 'throttle:two-factor'])
    ->name('two-factor.sms.verify');
Route::post('/two-factor-challenge/resend-sms', [\App\Http\Controllers\Auth\SmsTwoFactorChallengeController::class, 'resend'])
    ->middleware(['guest', 'throttle:3,1'])
    ->name('two-factor.sms.resend');

Route::get('/invitations/{token}', [MemberInvitationController::class, 'show'])
    ->name('invitations.show');
Route::post('/invitations/{token}', [MemberInvitationController::class, 'store'])
    ->middleware('throttle:login')
    ->name('invitations.accept');

Route::middleware(['auth', 'pyc.active'])->group(function (): void {
    Route::get('/profile/security', [SecurityProfileController::class, 'show'])
        ->name('profile.security');
    Route::post('/profile/security/pin-2fa/enable', [SecurityProfileController::class, 'enablePinTwoFactor'])
        ->name('profile.security.pin-2fa.enable');
    Route::post('/profile/security/pin-2fa/disable', [SecurityProfileController::class, 'disablePinTwoFactor'])
        ->name('profile.security.pin-2fa.disable');
    Route::post('/profile/security/sms-2fa/enable', [SecurityProfileController::class, 'enableSmsTwoFactor'])
        ->name('profile.security.sms-2fa.enable');
    Route::post('/profile/security/sms-2fa/disable', [SecurityProfileController::class, 'disableSmsTwoFactor'])
        ->name('profile.security.sms-2fa.disable');
    Route::post('/profile/api-tokens', [ApiTokenController::class, 'store'])
        ->middleware(['throttle:login', 'pyc.2fa'])
        ->name('profile.api-tokens.store');
    Route::delete('/profile/api-tokens/{token}', [ApiTokenController::class, 'destroy'])
        ->middleware('pyc.2fa')
        ->name('profile.api-tokens.destroy');
    Route::post('/profile/avatar', [SecurityProfileController::class, 'updateAvatar'])
        ->name('profile.avatar.update');
    Route::delete('/profile/avatar', [SecurityProfileController::class, 'removeAvatar'])
        ->name('profile.avatar.destroy');

    Route::middleware(['pyc.password-changed', 'pyc.2fa'])->group(function (): void {
        Route::get('/dashboard', DashboardController::class)->name('dashboard');

        Route::get('/profile/notifications', [NotificationPreferenceController::class, 'show'])
            ->name('profile.notifications');
        Route::patch('/profile/notifications', [NotificationPreferenceController::class, 'update'])
            ->name('profile.notifications.update');
        Route::post('/profile/notifications/mark-all-read', [NotificationPreferenceController::class, 'markAllRead'])
            ->name('profile.notifications.mark-all-read');
        Route::get('/profile/notifications/{notificationId}/open', [NotificationPreferenceController::class, 'open'])
            ->name('profile.notifications.open');
        Route::post('/profile/notifications/{notificationId}/read', [NotificationPreferenceController::class, 'markRead'])
            ->name('profile.notifications.read');

        // Youth Bible Study Reflection Notes (Admin / Chaplain)
        Route::post('/readings/reflection', [PublicReadingsController::class, 'saveReflection'])
            ->name('readings.reflection.save');

        // Secretariat (General Secretary Minutes & Official Letters)
        Route::prefix('secretariat')->name('secretariat.')->group(function (): void {
            Route::get('/', [\App\Http\Controllers\Portal\SecretariatController::class, 'index'])->name('index');
            Route::get('/create', [\App\Http\Controllers\Portal\SecretariatController::class, 'create'])->name('create');
            Route::post('/', [\App\Http\Controllers\Portal\SecretariatController::class, 'store'])->name('store');
            Route::get('/{document}', [\App\Http\Controllers\Portal\SecretariatController::class, 'show'])->name('show');
            Route::get('/{document}/edit', [\App\Http\Controllers\Portal\SecretariatController::class, 'edit'])->name('edit');
            Route::put('/{document}', [\App\Http\Controllers\Portal\SecretariatController::class, 'update'])->name('update');
            Route::post('/{document}/publish', [\App\Http\Controllers\Portal\SecretariatController::class, 'publish'])->name('publish');
            Route::get('/{document}/pdf', [\App\Http\Controllers\Portal\SecretariatController::class, 'pdf'])->name('pdf');
            Route::delete('/{document}', [\App\Http\Controllers\Portal\SecretariatController::class, 'destroy'])->name('destroy');
        });

        // Youth Prayer Wall
        Route::get('/prayer-wall', [\App\Http\Controllers\Portal\PrayerWallController::class, 'index'])
            ->name('prayer-wall.index');
        Route::post('/prayer-wall', [\App\Http\Controllers\Portal\PrayerWallController::class, 'store'])
            ->middleware('throttle:20,1')
            ->name('prayer-wall.store');
        Route::post('/prayer-wall/{intention}/pray', [\App\Http\Controllers\Portal\PrayerWallController::class, 'pray'])
            ->middleware('throttle:60,1')
            ->name('prayer-wall.pray');
        Route::post('/prayer-wall/{intention}/answered', [\App\Http\Controllers\Portal\PrayerWallController::class, 'markAnswered'])
            ->name('prayer-wall.answered');
        Route::post('/prayer-wall/{intention}/acknowledge', [\App\Http\Controllers\Portal\PrayerWallController::class, 'acknowledge'])
            ->name('prayer-wall.acknowledge');
        Route::delete('/prayer-wall/{intention}', [\App\Http\Controllers\Portal\PrayerWallController::class, 'destroy'])
            ->name('prayer-wall.destroy');

        // Member & Priest Direct Chat
        Route::get('/chat', [\App\Http\Controllers\Portal\DirectChatController::class, 'index'])
            ->name('chat.index');
        Route::post('/chat/start', [\App\Http\Controllers\Portal\DirectChatController::class, 'start'])
            ->middleware('throttle:30,1')
            ->name('chat.start');
        Route::get('/chat/presence', [\App\Http\Controllers\Portal\DirectChatController::class, 'presence'])
            ->name('chat.presence');
        Route::get('/chat/media/{message}', [\App\Http\Controllers\Portal\DirectChatController::class, 'media'])
            ->name('chat.media');
        Route::get('/chat/{conversation}/messages', [\App\Http\Controllers\Portal\DirectChatController::class, 'messages'])
            ->name('chat.messages');
        Route::post('/chat/{conversation}/messages', [\App\Http\Controllers\Portal\DirectChatController::class, 'send'])
            ->middleware('throttle:60,1')
            ->name('chat.send');
        Route::post('/chat/{conversation}/messages/{message}/react', [\App\Http\Controllers\Portal\DirectChatController::class, 'react'])
            ->middleware('throttle:60,1')
            ->name('chat.react');
        Route::delete('/chat/{conversation}/messages/{message}', [\App\Http\Controllers\Portal\DirectChatController::class, 'destroyMessage'])
            ->middleware('throttle:30,1')
            ->name('chat.destroy-message');
        Route::post('/chat/{conversation}/report', [\App\Http\Controllers\Portal\DirectChatController::class, 'reportConversation'])
            ->middleware('throttle:15,1')
            ->name('chat.report');

        // CYC Youth Talent & Skills Directory
        Route::get('/talent-directory', [\App\Http\Controllers\Portal\TalentDirectoryController::class, 'index'])
            ->name('talent-directory.index');

        Route::get('/feedback', [\App\Http\Controllers\Portal\FeedbackPortalController::class, 'index'])
            ->name('feedback.index');
        Route::post('/feedback', [\App\Http\Controllers\Portal\FeedbackPortalController::class, 'store'])
            ->name('feedback.store');
        Route::patch('/feedback/{feedback}/respond', [\App\Http\Controllers\Portal\FeedbackPortalController::class, 'respond'])
            ->name('feedback.respond');

        // Liturgical Duty & Ministry Roster
        Route::get('/roster', [LiturgicalRosterController::class, 'index'])
            ->name('roster.index');
        Route::post('/roster', [LiturgicalRosterController::class, 'store'])
            ->name('roster.store');
        Route::post('/roster/notify-all', [LiturgicalRosterController::class, 'notifyAll'])
            ->name('roster.notify-all');
        Route::post('/roster/positions', [LiturgicalRosterController::class, 'savePositions'])
            ->name('roster.positions.save');
        Route::post('/roster/delegates', [LiturgicalRosterController::class, 'saveKnoltaDelegates'])
            ->name('roster.delegates.save');
        Route::put('/roster/{duty}', [LiturgicalRosterController::class, 'update'])
            ->name('roster.update');
        Route::post('/roster/{duty}/notify', [LiturgicalRosterController::class, 'notify'])
            ->name('roster.notify');
        Route::delete('/roster/{duty}', [LiturgicalRosterController::class, 'destroy'])
            ->name('roster.destroy');

        // Member Portal Self-Service Routes (Sprint 3, 5 & 7)
        Route::prefix('my')->name('member.')->group(function (): void {
            Route::get('/profile', [MemberSelfServiceController::class, 'profile'])->name('profile');
            Route::patch('/profile', [MemberSelfServiceController::class, 'updateProfile'])->name('profile.update');
            Route::delete('/profile/change-requests/{changeRequest}', [MemberSelfServiceController::class, 'cancelProfileChange'])
                ->name('profile.change-requests.cancel');
            Route::get('/dues', [MemberSelfServiceController::class, 'dues'])->name('dues');
            Route::get('/dues/statement', [MemberSelfServiceController::class, 'downloadDuesStatement'])->name('dues.statement');
            Route::get('/streak', [\App\Http\Controllers\Portal\DailyStreakController::class, 'status'])->name('streak.status');
            Route::post('/streak/check-in', [\App\Http\Controllers\Portal\DailyStreakController::class, 'checkIn'])->name('streak.checkin');
            Route::post('/rollouts/dismiss', [\App\Http\Controllers\Portal\DailyStreakController::class, 'dismissRollout'])->name('rollouts.dismiss');
            Route::get('/payments', [MemberSelfServiceController::class, 'payments'])->name('payments');
            Route::post('/payments/initialize', [MemberSelfServiceController::class, 'initializePayment'])
                ->middleware('throttle:payments-checkout')
                ->name('payments.initialize');
            Route::get('/payments/sandbox/{reference}', [MemberSelfServiceController::class, 'sandboxCheckout'])
                ->where('reference', '[A-Za-z0-9\-_]+')
                ->name('payments.sandbox');
            Route::post('/payments/sandbox/{reference}', [MemberSelfServiceController::class, 'completeSandboxCheckout'])
                ->where('reference', '[A-Za-z0-9\-_]+')
                ->middleware('throttle:payments-checkout')
                ->name('payments.sandbox.complete');
            Route::get('/payments/callback', [MemberSelfServiceController::class, 'paymentCallback'])
                ->middleware('throttle:payments-checkout')
                ->name('payments.callback');
            Route::post('/payments/{payment}/verify', [MemberSelfServiceController::class, 'verifyPendingPayment'])
                ->middleware('throttle:payments-checkout')
                ->name('payments.verify');
            Route::get('/events', [MemberSelfServiceController::class, 'events'])->name('events');
            Route::post('/events/{event}/register', [MemberSelfServiceController::class, 'registerEvent'])->name('events.register');
            Route::post('/events/{event}/cancel', [MemberSelfServiceController::class, 'cancelEventRegistration'])->name('events.cancel');
        });

        // Membership & Google Forms Integration (Sprint 2)
        Route::prefix('membership')->name('membership.')->group(function (): void {
            Route::get('/', [MembershipController::class, 'index'])->name('index');
            Route::get('/export-csv', [MembershipController::class, 'exportCsv'])->name('export-csv');
            Route::post('/', [MembershipController::class, 'store'])->name('store');
            Route::get('/change-requests', [MembershipController::class, 'changeRequests'])
                ->name('change-requests');
            Route::post('/change-requests/{changeRequest}/approve', [MembershipController::class, 'approveChangeRequest'])
                ->name('change-requests.approve');
            Route::post('/change-requests/{changeRequest}/reject', [MembershipController::class, 'rejectChangeRequest'])
                ->name('change-requests.reject');

            Route::get('/google-sync', [GoogleSyncController::class, 'index'])->name('google-sync');
            Route::put('/google-sync/connection', [GoogleSyncController::class, 'updateConnection'])
                ->name('google-sync.connection');
            Route::post('/google-sync/run', [GoogleSyncController::class, 'runSync'])
                ->name('google-sync.run');
            Route::post('/google-sync/import-csv', [GoogleSyncController::class, 'importCsv'])
                ->name('google-sync.import-csv');
            Route::post('/google-sync/{syncLog}/retry', [GoogleSyncController::class, 'retrySync'])
                ->name('google-sync.retry');

            Route::get('/{member}', [MembershipController::class, 'show'])->name('show');
            Route::patch('/{member}', [MembershipController::class, 'update'])->name('update');
            Route::post('/{member}/approve', [MembershipController::class, 'approve'])->name('approve');
            Route::post('/{member}/reject', [MembershipController::class, 'reject'])->name('reject');
            Route::post('/{member}/archive', [MembershipController::class, 'archive'])->name('archive');
            Route::post('/{member}/invite', [MembershipController::class, 'invite'])->name('invite');
            Route::post('/{member}/resend-credentials', [MembershipController::class, 'resendCredentials'])
                ->name('resend-credentials');
            Route::post('/{member}/photo', [MembershipController::class, 'updatePhoto'])->name('photo');
        });

        // Contributions, Monthly Dues & Obligations (Sprint 4)
        Route::prefix('contributions')->name('contributions.')->group(function (): void {
            Route::get('/', [ContributionsController::class, 'index'])->name('index');
            Route::get('/obligations', [ContributionsController::class, 'obligations'])->name('obligations');
            Route::post('/dues/generate', [ContributionsController::class, 'generateDues'])->name('dues.generate');
            Route::post('/campaigns', [ContributionsController::class, 'storeCampaign'])->name('campaigns.store');
            Route::put('/campaigns/{campaign}', [ContributionsController::class, 'updateCampaign'])->name('campaigns.update');
            Route::delete('/campaigns/{campaign}', [ContributionsController::class, 'destroyCampaign'])->name('campaigns.destroy');
            Route::post('/obligations/{obligation}/adjust', [ContributionsController::class, 'adjustObligation'])
                ->name('obligations.adjust');
        });

        // Payments, Maker-Checker Cash Approvals & Official PDF Receipts (Sprint 5)
        Route::prefix('payments')->name('payments.')->group(function (): void {
            Route::get('/', [PaymentsPortalController::class, 'index'])->name('index');
            Route::get('/export-csv', [PaymentsPortalController::class, 'exportCsv'])->name('export-csv');
            Route::post('/cash', [PaymentsPortalController::class, 'recordCash'])->name('cash.store');
            Route::put('/{payment}/cash', [PaymentsPortalController::class, 'updateCash'])->name('cash.update');
            Route::post('/{payment}/retract', [PaymentsPortalController::class, 'retractCash'])->name('retract');
            Route::post('/{payment}/resolve-event', [PaymentsPortalController::class, 'resolveToEvent'])->name('resolve-event');
            Route::post('/{payment}/resolve-type', [PaymentsPortalController::class, 'resolveType'])->name('resolve-type');
            Route::post('/settlements', [PaymentsPortalController::class, 'storeSettlement'])->name('settlements.store');
            Route::post('/{payment}/approve', [PaymentsPortalController::class, 'approveCash'])->name('approve');
            Route::post('/{payment}/reject', [PaymentsPortalController::class, 'rejectCash'])->name('reject');
            Route::post('/{payment}/verify', [PaymentsPortalController::class, 'verifyOnline'])
                ->middleware('throttle:payments-checkout')
                ->name('verify');
            Route::get('/{payment}/receipt', [PaymentsPortalController::class, 'showReceipt'])->name('receipt.show');
            Route::get('/{payment}/receipt/pdf', [PaymentsPortalController::class, 'downloadReceiptPdf'])->name('receipt.pdf');
        });

        // Double-Entry Accounting & Period Controls (Sprint 6)
        Route::prefix('accounting')->name('accounting.')->group(function (): void {
            Route::get('/', [AccountingPortalController::class, 'index'])->name('index');
            Route::post('/journals/{journal}/reverse', [AccountingPortalController::class, 'reverseJournal'])
                ->name('journals.reverse');
            Route::post('/periods/{period}/close', [AccountingPortalController::class, 'closePeriod'])
                ->name('periods.close');
            Route::post('/reconciliations', [AccountingPortalController::class, 'reconcile'])->name('reconciliations.store');
            Route::post('/reconciliations/{reconciliation}/refresh', [AccountingPortalController::class, 'refreshReconciliation'])
                ->name('reconciliations.refresh');
            Route::post('/cash-deposit', [AccountingPortalController::class, 'depositCashToBank'])
                ->name('cash-deposit');
        });

        // Expense Management & Dual Authorization (Sprint 6)
        Route::prefix('expenses')->name('expenses.')->group(function (): void {
            Route::get('/', [ExpensesPortalController::class, 'index'])->name('index');
            Route::post('/', [ExpensesPortalController::class, 'store'])->name('store');
            Route::post('/budgets', [ExpensesPortalController::class, 'storeBudget'])->name('budgets.store');
            Route::get('/budgets/{budget}', [ExpensesPortalController::class, 'showBudget'])->name('budgets.show');
            Route::get('/budgets/{budget}/pdf', [ExpensesPortalController::class, 'budgetPdf'])->name('budgets.pdf');
            Route::put('/budgets/{budget}', [ExpensesPortalController::class, 'updateBudget'])->name('budgets.update');
            Route::get('/{expense}/attachment', [ExpensesPortalController::class, 'attachment'])->name('attachment');
            Route::post('/{expense}/approve', [ExpensesPortalController::class, 'approve'])->name('approve');
            Route::post('/{expense}/reject', [ExpensesPortalController::class, 'reject'])->name('reject');
            Route::post('/{expense}/pay', [ExpensesPortalController::class, 'pay'])->name('pay');
        });

        // Parish Youth Events & Registrations (Sprint 7)
        Route::prefix('events')->name('events.')->group(function (): void {
            Route::get('/scanner', [EventsPortalController::class, 'scanner'])->name('scanner');
            Route::post('/scanner/check-in', [EventsPortalController::class, 'scannerCheckIn'])->name('scanner.check-in');
            Route::get('/scanner/export', [EventsPortalController::class, 'scannerExport'])->name('scanner.export');
            Route::get('/', [EventsPortalController::class, 'index'])->name('index');
            Route::post('/', [EventsPortalController::class, 'store'])->name('store');
            Route::get('/{event}', [EventsPortalController::class, 'show'])->name('show');
            Route::put('/{event}', [EventsPortalController::class, 'update'])->name('update');
            Route::delete('/{event}', [EventsPortalController::class, 'destroy'])->name('destroy');
            Route::post('/{event}/banner', [EventsPortalController::class, 'updateBanner'])->name('banner.update');
            Route::delete('/{event}/banner', [EventsPortalController::class, 'removeBanner'])->name('banner.destroy');
            Route::post('/{event}/announce', [EventsPortalController::class, 'announce'])->name('announce');
            Route::post('/{event}/remind', [EventsPortalController::class, 'remind'])->name('remind');
            Route::post('/{event}/cancel', [EventsPortalController::class, 'cancel'])->name('cancel');
            Route::post('/{event}/check-in', [EventsPortalController::class, 'checkInByPass'])->name('check-in');
            Route::get('/{event}/attendance/export', [EventsPortalController::class, 'exportAttendanceCsv'])->name('attendance.export');
            Route::post('/registrations/{registration}/attendance', [EventsPortalController::class, 'markAttendance'])
                ->name('attendance');
        });

        // Executive & Auditor Reports & PDF/CSV Exports (Sprint 7)
        Route::prefix('reports')->name('reports.')->group(function (): void {
            Route::get('/', [ReportsPortalController::class, 'index'])->name('index');
            Route::get('/executive-summary', [ReportsPortalController::class, 'executiveSummary'])
                ->name('executive-summary');
            Route::get('/comprehensive-pdf', [ReportsPortalController::class, 'comprehensivePdf'])
                ->name('comprehensive-pdf');
            Route::get('/export/{format}', [ReportsPortalController::class, 'export'])
                ->whereIn('format', ['pdf', 'csv'])
                ->name('export');
        });

        // Communications Hub (Milestone N1)
        Route::prefix('communications')->name('communications.')->group(function (): void {
            Route::get('/', [CommunicationsController::class, 'index'])->name('index');
            Route::get('/templates', [CommunicationsController::class, 'templates'])->name('templates');
            Route::post('/templates', [CommunicationsController::class, 'storeTemplate'])->name('templates.store');
            Route::put('/templates/{template}', [CommunicationsController::class, 'updateTemplate'])->name('templates.update');
            Route::delete('/templates/{template}', [CommunicationsController::class, 'destroyTemplate'])->name('templates.destroy');
            Route::post('/test', [CommunicationsController::class, 'sendTest'])
                ->middleware('throttle:notifications-test')
                ->name('test');
            Route::post('/gateway/sms', [CommunicationsController::class, 'updateSmsGateway'])
                ->name('gateway.sms');
            Route::post('/gateway/email', [CommunicationsController::class, 'updateEmailGateway'])
                ->name('gateway.email');
            Route::post('/gateway/paystack', [CommunicationsController::class, 'updatePaystackGateway'])
                ->name('gateway.paystack');
            Route::post('/gateway/hubtel', [CommunicationsController::class, 'updateHubtelGateway'])
                ->name('gateway.hubtel');
            Route::post('/gateway/health-check', [CommunicationsController::class, 'checkGatewayHealth'])
                ->name('gateway.health');
            Route::get('/deliveries', [CommunicationsController::class, 'deliveries'])->name('deliveries');
            Route::post('/deliveries/retry-all', [CommunicationsController::class, 'retryAllDeliveries'])
                ->name('deliveries.retry-all');
            Route::post('/deliveries/retry-batch', [CommunicationsController::class, 'retryDeliveriesBatch'])
                ->name('deliveries.retry-batch');
            Route::post('/deliveries/discard-all', [CommunicationsController::class, 'discardAllDeliveries'])
                ->name('deliveries.discard-all');
            Route::post('/deliveries/{delivery}/retry', [CommunicationsController::class, 'retryDelivery'])
                ->name('deliveries.retry');
            Route::post('/deliveries/{delivery}/discard', [CommunicationsController::class, 'discardDelivery'])
                ->name('deliveries.discard');
            Route::post('/deliveries/{delivery}/resend', [CommunicationsController::class, 'resendDelivery'])
                ->name('deliveries.resend');
            Route::get('/campaigns', [CommunicationsController::class, 'campaigns'])->name('campaigns');
            Route::get('/campaigns/preview-audience', [CommunicationsController::class, 'previewAudience'])
                ->name('campaigns.preview-audience');
            Route::post('/campaigns', [CommunicationsController::class, 'storeCampaign'])
                ->middleware('throttle:notifications-bulk')
                ->name('campaigns.store');
            Route::post('/campaigns/{campaign}/dispatch-now', [CommunicationsController::class, 'dispatchNow'])
                ->middleware('throttle:notifications-bulk')
                ->name('campaigns.dispatch-now');
            Route::post('/campaigns/{campaign}/cancel', [CommunicationsController::class, 'cancelCampaign'])
                ->name('campaigns.cancel');
        });

        Route::get('/modules/{module}', ModuleOverviewController::class)
            ->whereAlpha('module')
            ->name('modules.overview');

        Route::prefix('admin')->name('admin.')->group(function (): void {
            Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
            Route::post('/users', [UserManagementController::class, 'store'])->name('users.store');
            Route::get('/users/{user}', [UserManagementController::class, 'show'])->name('users.show');
            Route::patch('/users/{user}', [UserManagementController::class, 'update'])->name('users.update');
            Route::patch('/users/{user}/details', [UserManagementController::class, 'updateDetails'])->name('users.update-details');
            Route::post('/users/{user}/reset-password', [UserManagementController::class, 'resetPassword'])->name('users.reset-password');
            Route::post('/users/{user}/reset-two-factor', [UserManagementController::class, 'resetTwoFactor'])->name('users.reset-two-factor');

            Route::get('/roles', [RolePermissionController::class, 'index'])->name('roles.index');
            Route::post('/roles', [RolePermissionController::class, 'store'])->name('roles.store');
            Route::patch('/roles/{role}', [RolePermissionController::class, 'update'])->name('roles.update');
            Route::delete('/roles/{role}', [RolePermissionController::class, 'destroy'])->name('roles.destroy');

            Route::get('/settings', [SystemSettingController::class, 'index'])->name('settings.index');
            Route::put('/settings', [SystemSettingController::class, 'update'])->name('settings.update');
            Route::post('/settings/rosary-audio', [SystemSettingController::class, 'storeRosaryAudio'])->name('settings.rosary-audio.store');
            Route::delete('/settings/rosary-audio', [SystemSettingController::class, 'destroyRosaryAudio'])->name('settings.rosary-audio.destroy');

            Route::get('/rosary-studio', [RosaryStudioController::class, 'index'])->name('rosary-studio.index');
            Route::put('/rosary-studio/settings', [RosaryStudioController::class, 'updateSettings'])->name('rosary-studio.settings');
            Route::post('/rosary-studio/audio', [RosaryStudioController::class, 'storeAudio'])->name('rosary-studio.audio.store');
            Route::post('/rosary-studio/audio/activate', [RosaryStudioController::class, 'activateAudio'])->name('rosary-studio.audio.activate');
            Route::post('/rosary-studio/groups/activate', [RosaryStudioController::class, 'activateGroup'])->name('rosary-studio.groups.activate');
            Route::delete('/rosary-studio/audio', [RosaryStudioController::class, 'destroyAudio'])->name('rosary-studio.audio.destroy');

            Route::post('/books', [PublicBooksController::class, 'storeBook'])->name('books.store');
            Route::put('/books', [PublicBooksController::class, 'updateBook'])->name('books.update');
            Route::delete('/books', [PublicBooksController::class, 'destroyBook'])->name('books.destroy');

            Route::get('/media', [MediaGalleryController::class, 'index'])->name('media.index');
            Route::get('/media/download/{mediaAsset}', [MediaGalleryController::class, 'download'])->name('media.download');
            Route::post('/media/download-bulk', [MediaGalleryController::class, 'downloadBulk'])->name('media.download-bulk');
            Route::post('/media/gallery', [MediaGalleryController::class, 'storeGallery'])->name('media.gallery.store');
            Route::patch('/media/gallery/{mediaAsset}', [MediaGalleryController::class, 'updateGallery'])->name('media.gallery.update');
            Route::delete('/media/gallery/{mediaAsset}', [MediaGalleryController::class, 'destroyGallery'])->name('media.gallery.destroy');
            Route::post('/media/branding/{slot}', [MediaGalleryController::class, 'updateBrandingImage'])->name('media.branding.update');
            Route::delete('/media/branding/hero_image/slide/{index}', [MediaGalleryController::class, 'removeHeroSlide'])->name('media.branding.hero-slide.destroy');
            Route::delete('/media/branding/{slot}', [MediaGalleryController::class, 'removeBrandingImage'])->name('media.branding.destroy');

            Route::get('/executives', [ExecutiveProfileController::class, 'index'])->name('executives.index');
            Route::post('/executives', [ExecutiveProfileController::class, 'store'])->name('executives.store');
            Route::patch('/executives/{executive}', [ExecutiveProfileController::class, 'update'])->name('executives.update');
            Route::delete('/executives/{executive}/photo', [ExecutiveProfileController::class, 'removePhoto'])->name('executives.photo.destroy');
            Route::delete('/executives/{executive}', [ExecutiveProfileController::class, 'destroy'])->name('executives.destroy');

            Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');
            Route::get('/audit-logs/export', [AuditLogController::class, 'exportCsv'])->name('audit-logs.export');

            Route::get('/api-health', [ApiHealthController::class, 'index'])->name('api-health.index');
            Route::post('/api-health/check', [ApiHealthController::class, 'check'])->name('api-health.check');
        });
    });
});
