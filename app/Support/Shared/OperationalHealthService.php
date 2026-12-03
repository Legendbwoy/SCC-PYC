<?php

declare(strict_types=1);

namespace App\Support\Shared;

use App\Modules\Integrations\Models\SyncLog;
use App\Modules\Notifications\Models\NotificationDelivery;
use App\Modules\Payments\Models\PaymentWebhook;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

/**
 * Operational monitoring & health diagnostics (Spec Section 15.5).
 */
class OperationalHealthService
{
    /**
     * @return array<string, mixed>
     */
    public function check(): array
    {
        $dbHealthy = false;
        $dbLatencyMs = null;

        try {
            $start = microtime(true);
            DB::select('SELECT 1');
            $dbLatencyMs = round((microtime(true) - $start) * 1000, 2);
            $dbHealthy = true;
        } catch (\Throwable) {
            $dbHealthy = false;
        }

        $queueNames = array_values(array_unique(array_filter([
            (string) config('queue.connections.'.config('queue.default').'.queue', 'default'),
            (string) config('notifications.queues.high_priority', 'high_priority'),
            (string) config('notifications.queues.standard', 'notifications'),
            (string) config('notifications.queues.bulk', 'bulk_notifications'),
            (string) config('notifications.queues.webhooks', 'delivery_webhooks'),
        ])));
        $queueBacklog = [];
        $queueMonitorAvailable = false;
        if ($dbHealthy) {
            try {
                foreach ($queueNames as $queueName) {
                    $queueBacklog[$queueName] = Queue::connection()->size($queueName);
                }
                $queueMonitorAvailable = true;
            } catch (\Throwable) {
                $queueBacklog = [];
            }
        }

        $failedJobsCount = $dbHealthy ? (int) DB::table('failed_jobs')->count() : 0;
        $recentFailedJobs = $dbHealthy ? (int) DB::table('failed_jobs')->where('failed_at', '>=', now()->subHour())->count() : 0;
        $failedPaymentWebhooks = $dbHealthy ? PaymentWebhook::query()->where('processing_status', 'failed')->count() : 0;
        $recentFailedPaymentWebhooks = $dbHealthy ? PaymentWebhook::query()->where('processing_status', 'failed')->where('updated_at', '>=', now()->subHour())->count() : 0;
        $failedDeliveries = $dbHealthy ? NotificationDelivery::query()->where('status', 'failed')->count() : 0;
        $recentFailedDeliveries = $dbHealthy ? NotificationDelivery::query()->where('status', 'failed')->where('updated_at', '>=', now()->subHour())->count() : 0;
        $latestGoogleSync = $dbHealthy ? SyncLog::query()->where('provider', 'google_sheets')->latest('id')->first() : null;

        $storagePath = storage_path();
        $freeBytes = @disk_free_space($storagePath);
        $freeMb = is_float($freeBytes) || is_int($freeBytes) ? round($freeBytes / 1048576, 1) : null;

        $productionConfigSafe = ! app()->isProduction() || ! (bool) config('app.debug');

        $queueBacklogTotal = array_sum($queueBacklog);
        $queueHealthy = ! $queueMonitorAvailable || $queueBacklogTotal < 500;
        $failedJobsHealthy = $recentFailedJobs === 0;
        $integrationsHealthy = $recentFailedPaymentWebhooks === 0 && $recentFailedDeliveries === 0;
        $storageHealthy = $freeMb === null || $freeMb >= 500;
        $overallHealthy = $dbHealthy && $productionConfigSafe && $queueHealthy && $failedJobsHealthy && $integrationsHealthy && $storageHealthy;

        return [
            'healthy' => $overallHealthy,
            'checked_at' => now('Africa/Accra')->toIso8601String(),
            'environment' => app()->environment(),
            'database' => [
                'connected' => $dbHealthy,
                'latency_ms' => $dbLatencyMs,
            ],
            'queues' => [
                'backlog_by_queue' => $queueBacklog,
                'monitor_available' => $queueMonitorAvailable,
                'backlog_total' => $queueBacklogTotal,
                'healthy' => $queueHealthy,
                'failed_jobs' => $failedJobsCount,
                'recent_failed_jobs_last_hour' => $recentFailedJobs,
                'failed_jobs_healthy' => $failedJobsHealthy,
            ],
            'exceptions_and_integrations' => [
                'failed_payment_webhooks' => $failedPaymentWebhooks,
                'recent_failed_payment_webhooks_last_hour' => $recentFailedPaymentWebhooks,
                'failed_notification_deliveries' => $failedDeliveries,
                'recent_failed_notification_deliveries_last_hour' => $recentFailedDeliveries,
                'latest_google_sync_status' => $latestGoogleSync?->status ?? 'never_run',
                'healthy' => $integrationsHealthy,
            ],
            'storage' => [
                'free_mb' => $freeMb,
                'healthy' => $storageHealthy,
            ],
            'security' => [
                'production_debug_safe' => $productionConfigSafe,
                'admin_2fa_enforced' => (bool) config('pyc.security.enforce_admin_2fa', true),
                'maker_checker_enforced' => (bool) config('pyc.approvals.enforce_maker_checker', true),
            ],
        ];
    }
}
