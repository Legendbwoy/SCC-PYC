<?php

declare(strict_types=1);

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Notifications\Models\NotificationConsent;
use App\Modules\Notifications\Models\NotificationPreference;
use App\Modules\Notifications\Services\NotificationConsentService;
use App\Support\Security\PycPermission;
use App\Support\Security\PycRole;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;

class NotificationPreferenceController extends Controller
{
    public function __construct(
        private readonly NotificationConsentService $consentService,
    ) {}

    public function show(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        $preference = NotificationPreference::query()->firstOrCreate(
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

        $consentHistory = NotificationConsent::query()
            ->where('user_id', $user->id)
            ->latest('id')
            ->limit(15)
            ->get();

        $inAppNotifications = $user->notifications()->latest()->limit(30)->get();
        $notificationUrls = [];
        foreach ($inAppNotifications as $alert) {
            $notificationUrls[$alert->id] = $this->resolveNotificationUrl($alert);
        }

        $openedNotification = null;
        $openId = trim((string) $request->query('open', ''));
        if ($openId !== '') {
            $openedNotification = $user->notifications()->whereKey($openId)->first();
            if ($openedNotification !== null && $openedNotification->read_at === null) {
                $openedNotification->markAsRead();
                $openedNotification->refresh();
            }
        }

        return view('portal.notification-preferences', [
            'user' => $user,
            'preference' => $preference,
            'consentHistory' => $consentHistory,
            'inAppNotifications' => $inAppNotifications,
            'notificationUrls' => $notificationUrls,
            'openedNotification' => $openedNotification,
            'unreadCount' => $user->unreadNotifications()->count(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless(
            $user->hasRole(PycRole::SuperAdmin->value) || $user->can(PycPermission::NotificationsManageProviders->value),
            403
        );

        $this->consentService->updatePreferences(
            user: $user,
            smsEnabled: $request->boolean('sms_enabled'),
            emailEnabled: $request->boolean('email_enabled'),
            inAppEnabled: $request->boolean('in_app_enabled'),
            categoryPreferences: [
                'events' => $request->boolean('category_events'),
                'announcements' => $request->boolean('category_announcements'),
            ],
            actor: $user,
        );

        if ($request->boolean('redirect_back')) {
            return redirect()
                ->back()
                ->with('status', 'Your communication preferences and consent record have been updated.');
        }

        return redirect()
            ->route('profile.notifications')
            ->with('status', 'Your communication preferences and consent record have been updated.');
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $user->unreadNotifications()->update(['read_at' => now()]);

        return redirect()
            ->back()
            ->with('status', 'All notifications marked as read.');
    }

    public function open(Request $request, string $notificationId): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $notification = $user->notifications()->whereKey($notificationId)->firstOrFail();

        if ($notification->read_at === null) {
            $notification->markAsRead();
        }

        $targetUrl = $this->resolveNotificationUrl($notification);
        if ($targetUrl !== null) {
            return redirect()->to($targetUrl);
        }

        return redirect()->route('profile.notifications', ['open' => $notification->id]);
    }

    public function markRead(Request $request, string $notificationId): RedirectResponse|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $notification = $user->notifications()->whereKey($notificationId)->firstOrFail();

        if ($notification->read_at === null) {
            $notification->markAsRead();
        }

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'unread_count' => $user->unreadNotifications()->count(),
            ]);
        }

        return redirect()
            ->back()
            ->with('status', 'Notification marked as read.');
    }

    private function resolveNotificationUrl(DatabaseNotification $notification): ?string
    {
        $data = is_array($notification->data) ? $notification->data : [];

        $explicitUrl = $data['action_url'] ?? $data['url'] ?? null;
        if (is_string($explicitUrl) && trim($explicitUrl) !== '') {
            return $explicitUrl;
        }

        $relatedType = strtolower((string) ($data['related_type'] ?? ''));
        $templateCode = strtolower((string) ($data['template_code'] ?? ''));
        $category = strtolower((string) ($data['category'] ?? ''));
        $type = strtolower((string) ($data['type'] ?? ''));

        if ($relatedType === 'liturgical_duty') {
            return route('roster.index');
        }

        if ($relatedType === 'event' || str_starts_with($templateCode, 'event_')) {
            return route('events.index');
        }

        if ($relatedType === 'payment'
            || $category === 'finance'
            || in_array($templateCode, [
                'cash_payment_pending',
                'cash_payment_approved',
                'cash_payment_rejected',
                'payment_receipt',
                'payment_successful',
                'payment_failed',
                'refund_processed',
                'dues_reminder',
                'outstanding_dues_balance',
            ], true)) {
            return route('payments.index');
        }

        if ($category === 'expenses' || str_starts_with($templateCode, 'expense_')) {
            return route('expenses.index');
        }

        if (in_array($category, ['prayer_intention', 'prayer_acknowledgement'], true) || str_starts_with($type, 'prayer_')) {
            return route('prayer-wall.index');
        }

        if ($category === 'feedback_response') {
            return route('feedback.index');
        }

        if (in_array($templateCode, ['member_welcome', 'membership_approved', 'membership_received', 'membership_rejected'], true)) {
            return route('profile.show');
        }

        return null;
    }
}
