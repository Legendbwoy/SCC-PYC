<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Services;

use App\Models\User;
use App\Modules\Notifications\DTOs\DispatchNotificationData;
use App\Modules\Notifications\Enums\DeliveryStatus;
use App\Modules\Notifications\Exceptions\TemplateValidationException;
use App\Modules\Notifications\Jobs\RetryNotificationJob;
use App\Modules\Notifications\Jobs\SendEmailNotificationJob;
use App\Modules\Notifications\Jobs\SendSmsNotificationJob;
use App\Modules\Notifications\Models\NotificationCampaign;
use App\Modules\Notifications\Models\NotificationDelivery;
use App\Modules\Notifications\Models\NotificationLog;
use App\Modules\Notifications\Models\NotificationTemplate;
use App\Modules\Notifications\Notifications\PortalAlertNotification;
use App\Support\Audit\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Central Notification Orchestrator (Spec Section 10.2, 10.13, 10.16, 10.18).
 * Resolves templates, validates variables, checks consent/preferences, deduplicates on idempotency key,
 * creates independent channel delivery records, and dispatches priority queue jobs safely.
 */
class NotificationOrchestrator
{
    private const HIGH_PRIORITY_TEMPLATES = [
        'account_invitation',
        'payment_successful',
        'payment_receipt',
        'cash_payment_approved',
        'refund_processed',
    ];

    public function __construct(
        private readonly NotificationTemplateService $templateService,
        private readonly NotificationConsentService $consentService,
        private readonly RecipientResolver $recipientResolver,
        private readonly GsmSegmentEstimator $gsmEstimator,
        private readonly DeliveryTrackingService $trackingService,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function dispatch(DispatchNotificationData $data): ?NotificationLog
    {
        if (! (bool) config('notifications.enabled', true)) {
            return null;
        }

        try {
            return $this->dispatchOrThrow($data);
        } catch (TemplateValidationException $exception) {
            if (! $data->failSafely) {
                throw $exception;
            }

            Log::error('Notification template validation failed safely without rolling back caller', [
                'template_code' => $data->templateCode,
                'idempotency_key' => $data->idempotencyKey,
                'error' => $exception->getMessage(),
            ]);

            return null;
        } catch (\Throwable $exception) {
            if (! $data->failSafely) {
                throw $exception;
            }

            Log::error('Notification orchestrator failed safely without rolling back caller', [
                'template_code' => $data->templateCode,
                'idempotency_key' => $data->idempotencyKey,
                'error' => $exception->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Authorized test-message sender for verifying SMS gateway & SMTP email configuration (Spec 16.2 & 17.3).
     */
    public function sendAuthorizedTest(
        string $channel,
        string $destination,
        string $messageBody,
        ?string $subject,
        User $actor,
    ): NotificationDelivery {
        $normalizedAddress = $channel === 'sms'
            ? $this->recipientResolver->normalizePhone($destination)
            : $this->recipientResolver->normalizeEmail($destination);

        if ($normalizedAddress === null) {
            throw new \InvalidArgumentException("Invalid recipient destination [{$destination}] for [{$channel}] test.");
        }

        $log = NotificationLog::query()->create([
            'idempotency_key' => 'test:'.$channel.':'.Str::uuid()->toString(),
            'user_id' => $actor->id,
            'template_code' => null,
            'category' => 'security',
            'is_transactional' => true,
            'event_name' => 'notifications.test_send',
            'status' => DeliveryStatus::Queued->value,
            'initiated_by' => $actor->id,
        ]);

        $gsm = $channel === 'sms' ? $this->gsmEstimator->estimate($messageBody) : null;

        $delivery = NotificationDelivery::query()->create([
            'notification_log_id' => $log->id,
            'channel' => $channel,
            'provider' => $this->providerNameForChannel($channel),
            'recipient_address' => $normalizedAddress,
            'recipient_name' => $actor->name,
            'rendered_subject' => $channel === 'email' ? ($subject ?: 'SCC-PYC SMTP Configuration Test') : null,
            'rendered_body' => $channel === 'email' ? nl2br(e($messageBody)) : $messageBody,
            'gsm_segments' => $gsm['segments'] ?? null,
            'status' => DeliveryStatus::Queued->value,
        ]);

        $this->auditLogger->log(
            event: 'notifications.test_dispatched',
            category: 'notifications',
            description: "Dispatched authorized [{$channel}] test message to [{$normalizedAddress}].",
            auditable: $delivery,
            actor: $actor,
        );

        if ($channel === 'sms') {
            SendSmsNotificationJob::dispatchSync($delivery->id);
        } else {
            SendEmailNotificationJob::dispatchSync($delivery->id);
        }

        return $delivery->fresh() ?? $delivery;
    }

    /**
     * Dispatches an authorized bulk announcement campaign to eligible users respecting optional consent (Spec 10.15 & 10.17).
     */
    public function dispatchBulkCampaign(NotificationCampaign $campaign, User $actor): NotificationCampaign
    {
        if (in_array($campaign->status, ['completed', 'cancelled'], true)) {
            return $campaign;
        }

        $campaign->update([
            'status' => 'processing',
            'dispatched_at' => now(),
        ]);

        $users = $this->resolveCampaignUsers((array) ($campaign->audience_filter ?? []));
        $bulkQueue = (string) config('notifications.queues.bulk', 'bulk_notifications');
        $churchName = (string) config('pyc.organization.parish_name', 'St. Cecilia Catholic Church Youth Council');
        $dispatchedCount = 0;

        foreach ($users as $targetUser) {
            $recipient = $this->recipientResolver->fromUser($targetUser);
            $idempotencyKey = "campaign:{$campaign->id}:user:{$targetUser->id}";

            if (NotificationLog::query()->where('idempotency_key', $idempotencyKey)->exists()) {
                continue;
            }

            $vars = [
                'member_name' => $recipient->name,
                'church_name' => $churchName,
                'email' => (string) ($recipient->email ?? ''),
                'phone' => (string) ($recipient->phone ?? ''),
            ];
            $renderVars = static function (string $text) use ($vars): string {
                foreach ($vars as $k => $v) {
                    $text = str_replace('{{'.$k.'}}', $v, $text);
                }

                return $text;
            };

            $log = NotificationLog::query()->create([
                'idempotency_key' => $idempotencyKey,
                'user_id' => $targetUser->id,
                'campaign_id' => $campaign->id,
                'category' => $campaign->category,
                'is_transactional' => false,
                'event_name' => 'notifications.bulk_campaign',
                'status' => DeliveryStatus::Queued->value,
                'initiated_by' => $actor->id,
            ]);

            $createdForRecipient = 0;

            foreach ((array) $campaign->channels as $channel) {
                if (! $this->consentService->canSend($recipient, (string) $channel, $campaign->category, false)) {
                    continue;
                }

                if ($channel === 'sms' && $recipient->phone !== null && ! empty($campaign->sms_body)) {
                    $smsText = $renderVars($campaign->sms_body);
                    $gsm = $this->gsmEstimator->estimate($smsText);
                    $delivery = NotificationDelivery::query()->create([
                        'notification_log_id' => $log->id,
                        'channel' => 'sms',
                        'provider' => $this->providerNameForChannel('sms'),
                        'recipient_address' => $recipient->phone,
                        'recipient_name' => $recipient->name,
                        'rendered_body' => $smsText,
                        'gsm_segments' => $gsm['segments'],
                        'status' => DeliveryStatus::Queued->value,
                    ]);
                    if (! app()->runningInConsole()) {
                        SendSmsNotificationJob::dispatchAfterResponse($delivery->id);
                    } else {
                        SendSmsNotificationJob::dispatch($delivery->id)->onQueue($bulkQueue);
                    }
                    $createdForRecipient++;
                } elseif ($channel === 'email' && $recipient->email !== null && ! empty($campaign->email_body)) {
                    $rawEmailBody = $renderVars($campaign->email_body);
                    $renderedEmailBody = preg_match('/<[a-z][\s\S]*>/i', $rawEmailBody) === 1
                        ? $rawEmailBody
                        : nl2br(e($rawEmailBody));
                    $renderedSubject = $renderVars($campaign->subject ?: $campaign->title);

                    $delivery = NotificationDelivery::query()->create([
                        'notification_log_id' => $log->id,
                        'channel' => 'email',
                        'provider' => $this->providerNameForChannel('email'),
                        'recipient_address' => $recipient->email,
                        'recipient_name' => $recipient->name,
                        'rendered_subject' => $renderedSubject,
                        'rendered_body' => $renderedEmailBody,
                        'status' => DeliveryStatus::Queued->value,
                    ]);
                    if (! app()->runningInConsole()) {
                        SendEmailNotificationJob::dispatchAfterResponse($delivery->id);
                    } else {
                        SendEmailNotificationJob::dispatch($delivery->id)->onQueue($bulkQueue);
                    }
                    $createdForRecipient++;
                }
            }

            if ($createdForRecipient > 0) {
                $dispatchedCount++;
            }

            // Always deliver In-App notification as default & backup when external SMS/SMTP are unconfigured
            if ($this->isChannelGloballyEnabled('in_app')
                && $this->consentService->canSend($recipient, 'in_app', $campaign->category, false)) {
                $inAppText = trim(strip_tags((string) ($campaign->sms_body ?: $campaign->email_body ?: $campaign->title)));
                $targetUser->notify(new PortalAlertNotification(
                    title: $renderVars($campaign->subject ?: $campaign->title),
                    message: $renderVars($inAppText),
                    category: $campaign->category,
                    templateCode: 'bulk_campaign',
                ));
                if ($createdForRecipient === 0) {
                    $dispatchedCount++;
                    $log->update(['status' => DeliveryStatus::Delivered->value]);
                }
            } elseif ($createdForRecipient === 0) {
                $log->update(['status' => 'suppressed']);
            }
        }

        $campaign->update([
            'status' => 'completed',
            'total_recipients' => $dispatchedCount,
        ]);

        $this->auditLogger->log(
            event: 'notifications.bulk_campaign_dispatched',
            category: 'notifications',
            description: "Dispatched bulk campaign [{$campaign->reference}] ({$campaign->title}) to {$dispatchedCount} consenting recipients.",
            auditable: $campaign,
            metadata: [
                'channels' => $campaign->channels,
                'recipients_count' => $dispatchedCount,
            ],
            actor: $actor,
        );

        return $campaign->fresh() ?? $campaign;
    }

    /**
     * Atomically claims and dispatches all scheduled campaigns whose scheduled_at <= now().
     */
    public function dispatchDueScheduledCampaigns(): int
    {
        $due = NotificationCampaign::query()
            ->where('status', 'scheduled')
            ->whereNotNull('scheduled_at')
            ->where('scheduled_at', '<=', now())
            ->orderBy('scheduled_at')
            ->get();

        $dispatched = 0;

        foreach ($due as $campaign) {
            $claimed = NotificationCampaign::query()
                ->whereKey($campaign->id)
                ->where('status', 'scheduled')
                ->update(['status' => 'dispatching']);

            if ($claimed !== 1) {
                continue;
            }

            $actor = $campaign->creator ?? User::query()->orderBy('id')->first();
            if ($actor === null) {
                $campaign->update(['status' => 'scheduled']);
                continue;
            }

            $this->dispatchBulkCampaign($campaign->fresh() ?? $campaign, $actor);
            $dispatched++;
        }

        return $dispatched;
    }

    /**
     * Resolves single or filtered bulk recipient users based on campaign audience_filter.
     *
     * @param  array<string, mixed>  $filter
     * @return EloquentCollection<int, User>
     */
    public function resolveCampaignUsers(array $filter): EloquentCollection
    {
        $query = User::query()->where('status', 'active');

        if (($filter['target_mode'] ?? 'bulk') === 'single' && ! empty($filter['target_user_id'])) {
            return $query->whereKey((int) $filter['target_user_id'])->get();
        }

        if (! empty($filter['role'])) {
            $roleName = (string) $filter['role'];
            $query->whereHas('roles', static fn (Builder $q) => $q->where('name', $roleName));
        }

        $hasMemberFilters = ! empty($filter['gender'])
            || ! empty($filter['society_id'])
            || ! empty($filter['marital_status'])
            || ! empty($filter['employment_status'])
            || ! empty($filter['membership_status']);

        if ($hasMemberFilters) {
            $query->whereHas('memberAccount.member', static function (Builder $mq) use ($filter): void {
                if (! empty($filter['gender'])) {
                    $gender = strtolower((string) $filter['gender']);
                    $mq->whereRaw('LOWER(gender) = ?', [$gender]);
                }
                if (! empty($filter['marital_status'])) {
                    $marital = strtolower((string) $filter['marital_status']);
                    $mq->whereRaw('LOWER(marital_status) = ?', [$marital]);
                }
                if (! empty($filter['employment_status'])) {
                    $emp = strtolower((string) $filter['employment_status']);
                    $mq->whereRaw('LOWER(employment_status) = ?', [$emp]);
                }
                if (! empty($filter['membership_status'])) {
                    $mq->where('status', (string) $filter['membership_status']);
                }
                if (! empty($filter['society_id'])) {
                    $societyId = (int) $filter['society_id'];
                    $mq->whereHas('groups', static fn (Builder $gq) => $gq->where('member_groups.id', $societyId));
                }
            });
        }

        return $query->orderBy('name')->get();
    }

    public function retryFailedDelivery(NotificationDelivery $delivery, User $actor): void
    {
        $delivery->update([
            'status' => DeliveryStatus::Retrying->value,
            'attempts' => 0,
            'next_retry_at' => null,
        ]);

        $this->auditLogger->log(
            event: 'notifications.manual_retry_queued',
            category: 'notifications',
            description: "Authorized manual retry executed for delivery #{$delivery->id} ({$delivery->channel}).",
            auditable: $delivery,
            actor: $actor,
        );

        if ($delivery->channel === 'sms') {
            SendSmsNotificationJob::dispatchSync($delivery->id);
        } elseif ($delivery->channel === 'email') {
            SendEmailNotificationJob::dispatchSync($delivery->id);
        }
    }

    /**
     * Processes one time-boxed batch of failed/retrying/queued/unknown deliveries for live UI progress.
     *
     * @return array{processed: int, succeeded: int, failed: int, last_id: int, remaining: int}
     */
    public function retryFailedBatch(?string $channel, User $actor, ?string $search = null, int $afterId = 0, int $limit = 8): array
    {
        $retryableStatuses = [
            DeliveryStatus::Failed->value,
            DeliveryStatus::Retrying->value,
            DeliveryStatus::Unknown->value,
            DeliveryStatus::Queued->value,
        ];

        $channels = in_array($channel, ['sms', 'email'], true)
            ? [$channel]
            : ['sms', 'email'];

        $query = NotificationDelivery::query()
            ->whereIn('channel', $channels)
            ->whereIn('status', $retryableStatuses)
            ->where('id', '>', $afterId);

        $search = trim((string) $search);
        if ($search !== '') {
            $like = '%'.$search.'%';
            $numericId = ctype_digit(ltrim($search, '#')) ? (int) ltrim($search, '#') : null;

            $query->where(static function ($q) use ($like, $numericId): void {
                $q->where('recipient_name', 'like', $like)
                    ->orWhere('recipient_address', 'like', $like)
                    ->orWhereHas('log', static function ($lq) use ($like): void {
                        $lq->where('template_code', 'like', $like)
                            ->orWhere('event_name', 'like', $like);
                    });

                if ($numericId !== null && $numericId > 0) {
                    $q->orWhere('id', $numericId);
                }
            });
        }

        $deliveries = $query->orderBy('id')->limit(max(1, min(15, $limit)))->get();

        $processed = 0;
        $succeeded = 0;
        $failed = 0;
        $lastId = $afterId;
        $startedAt = microtime(true);

        foreach ($deliveries as $delivery) {
            if ($processed > 0 && (microtime(true) - $startedAt) >= 8.0) {
                break;
            }

            $delivery->update([
                'status' => DeliveryStatus::Retrying->value,
                'attempts' => 0,
                'next_retry_at' => null,
            ]);

            if ($delivery->channel === 'sms') {
                SendSmsNotificationJob::dispatchSync($delivery->id);
            } elseif ($delivery->channel === 'email') {
                SendEmailNotificationJob::dispatchSync($delivery->id);
            }

            $delivery->refresh();
            $processed++;
            $lastId = (int) $delivery->id;

            if (in_array($delivery->status, [
                DeliveryStatus::Accepted->value,
                DeliveryStatus::Sent->value,
                DeliveryStatus::Delivered->value,
            ], true)) {
                $succeeded++;
            } else {
                $failed++;
            }
        }

        $remaining = (clone $query)->where('id', '>', $lastId)->count();

        if ($processed > 0 && $afterId === 0) {
            $this->auditLogger->log(
                event: 'notifications.bulk_retry_started',
                category: 'notifications',
                description: 'Started live batch retry for '.strtoupper(implode('/', $channels)).' deliveries.',
                actor: $actor,
            );
        }

        return [
            'processed' => $processed,
            'succeeded' => $succeeded,
            'failed' => $failed,
            'last_id' => $lastId,
            'remaining' => $remaining,
        ];
    }

    /**
     * Retries failed/retrying/queued/unknown SMS and/or Email deliveries.
     * Uses async queue dispatch when available; falls back to a time-boxed sync batch to prevent 504 timeouts.
     *
     * @return array{total: int, succeeded: int, failed: int, queued: int, remaining: int}
     */
    public function retryAllFailed(?string $channel, User $actor, ?string $search = null): array
    {
        $retryableStatuses = [
            DeliveryStatus::Failed->value,
            DeliveryStatus::Retrying->value,
            DeliveryStatus::Unknown->value,
            DeliveryStatus::Queued->value,
        ];

        $channels = in_array($channel, ['sms', 'email'], true)
            ? [$channel]
            : ['sms', 'email'];

        $query = NotificationDelivery::query()
            ->whereIn('channel', $channels)
            ->whereIn('status', $retryableStatuses);

        $search = trim((string) $search);
        if ($search !== '') {
            $like = '%'.$search.'%';
            $numericId = ctype_digit(ltrim($search, '#')) ? (int) ltrim($search, '#') : null;

            $query->where(static function ($q) use ($like, $numericId): void {
                $q->where('recipient_name', 'like', $like)
                    ->orWhere('recipient_address', 'like', $like)
                    ->orWhereHas('log', static function ($lq) use ($like): void {
                        $lq->where('template_code', 'like', $like)
                            ->orWhere('event_name', 'like', $like);
                    });

                if ($numericId !== null && $numericId > 0) {
                    $q->orWhere('id', $numericId);
                }
            });
        }

        $isSyncQueue = (string) config('queue.default', 'sync') === 'sync';
        $totalMatching = (clone $query)->count();
        $batchLimit = $isSyncQueue ? 15 : 500;

        $deliveries = $query
            ->orderBy('id')
            ->limit($batchLimit)
            ->get();

        $succeeded = 0;
        $failed = 0;
        $queued = 0;
        $processed = 0;
        $startedAt = microtime(true);
        $queueName = (string) config('notifications.queues.default', 'default');

        if (! $isSyncQueue && $deliveries->isNotEmpty()) {
            // Process up to 10 immediately (15s cap) so the officer sees instant feedback,
            // and queue the remainder so the request never hits a 504 timeout.
            $immediate = $deliveries->take(10);
            $deferred = $deliveries->slice(10);

            foreach ($immediate as $delivery) {
                if ($processed > 0 && (microtime(true) - $startedAt) >= 15.0) {
                    $deferred = $deliveries->slice($processed);
                    break;
                }

                $delivery->update([
                    'status' => DeliveryStatus::Retrying->value,
                    'attempts' => 0,
                    'next_retry_at' => null,
                ]);

                if ($delivery->channel === 'sms') {
                    SendSmsNotificationJob::dispatchSync($delivery->id);
                } elseif ($delivery->channel === 'email') {
                    SendEmailNotificationJob::dispatchSync($delivery->id);
                }

                $delivery->refresh();
                $processed++;

                if (in_array($delivery->status, [
                    DeliveryStatus::Accepted->value,
                    DeliveryStatus::Sent->value,
                    DeliveryStatus::Delivered->value,
                ], true)) {
                    $succeeded++;
                } else {
                    $failed++;
                }
            }

            if ($deferred->isNotEmpty()) {
                NotificationDelivery::query()
                    ->whereIn('id', $deferred->pluck('id')->all())
                    ->update([
                        'status' => DeliveryStatus::Retrying->value,
                        'attempts' => 0,
                        'next_retry_at' => null,
                    ]);

                foreach ($deferred as $delivery) {
                    if ($delivery->channel === 'sms') {
                        SendSmsNotificationJob::dispatch($delivery->id)->onQueue($queueName);
                    } elseif ($delivery->channel === 'email') {
                        SendEmailNotificationJob::dispatch($delivery->id)->onQueue($queueName);
                    }
                    $queued++;
                    $processed++;
                }
            }
        } else {
            foreach ($deliveries as $delivery) {
                // Time-box synchronous retries to 25s so Cloudflare/nginx never hits 504 Gateway Timeout
                if ($processed > 0 && (microtime(true) - $startedAt) >= 25.0) {
                    break;
                }

                $delivery->update([
                    'status' => DeliveryStatus::Retrying->value,
                    'attempts' => 0,
                    'next_retry_at' => null,
                ]);

                if ($delivery->channel === 'sms') {
                    SendSmsNotificationJob::dispatchSync($delivery->id);
                } elseif ($delivery->channel === 'email') {
                    SendEmailNotificationJob::dispatchSync($delivery->id);
                }

                $delivery->refresh();
                $processed++;

                if (in_array($delivery->status, [
                    DeliveryStatus::Accepted->value,
                    DeliveryStatus::Sent->value,
                    DeliveryStatus::Delivered->value,
                ], true)) {
                    $succeeded++;
                } else {
                    $failed++;
                }
            }
        }

        $remaining = max(0, $totalMatching - $processed);

        if ($processed > 0) {
            $channelLabel = $channel ? strtoupper($channel) : 'SMS & Email';
            $desc = $queued > 0
                ? "Queued {$queued} {$channelLabel} delivery(ies) for background retry."
                : "Retried {$processed} {$channelLabel} delivery(ies): {$succeeded} succeeded, {$failed} failed.";

            $this->auditLogger->log(
                event: 'notifications.bulk_retry_executed',
                category: 'notifications',
                description: $desc,
                metadata: [
                    'channel' => $channel ?? 'all',
                    'total' => $processed,
                    'succeeded' => $succeeded,
                    'failed' => $failed,
                    'queued' => $queued,
                    'remaining' => $remaining,
                ],
                actor: $actor,
            );
        }

        return [
            'total' => $processed,
            'succeeded' => $succeeded,
            'failed' => $failed,
            'queued' => $queued,
            'remaining' => $remaining,
        ];
    }

    public function resendDelivery(NotificationDelivery $delivery, User $actor): NotificationDelivery
    {
        if (! in_array($delivery->channel, ['sms', 'email'], true)) {
            throw new \InvalidArgumentException('Only SMS and Email deliveries can be resent.');
        }

        $delivery->update([
            'status' => DeliveryStatus::Queued->value,
            'provider_reference' => null,
            'attempts' => 0,
            'last_error' => null,
            'next_retry_at' => null,
        ]);

        $this->auditLogger->log(
            event: 'notifications.manual_resend_dispatched',
            category: 'notifications',
            description: "Authorized manual resend executed for delivery #{$delivery->id} ({$delivery->channel}).",
            auditable: $delivery,
            actor: $actor,
        );

        if ($delivery->channel === 'sms') {
            SendSmsNotificationJob::dispatchSync($delivery->id);
        } else {
            SendEmailNotificationJob::dispatchSync($delivery->id);
        }

        return $delivery->fresh() ?? $delivery;
    }

    private function dispatchOrThrow(DispatchNotificationData $data): NotificationLog
    {
        $existing = NotificationLog::query()
            ->with('deliveries')
            ->where('idempotency_key', $data->idempotencyKey)
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        $templates = NotificationTemplate::query()
            ->with('currentVersion')
            ->where('code', $data->templateCode)
            ->whereIn('channel', array_values(array_unique([...$data->channels, 'sms', 'email', 'in_app'])))
            ->where('is_active', true)
            ->get()
            ->keyBy('channel');

        if ($templates->isEmpty()) {
            throw new TemplateValidationException(
                "No active notification templates found for code [{$data->templateCode}]."
            );
        }

        // Pre-validate and render every active requested channel BEFORE creating records so missing variables prevent sending cleanly (Spec 17.3)
        $preparedDeliveries = [];
        $firstTemplate = $templates->first();
        $category = $firstTemplate->category;
        $isTransactional = $firstTemplate->is_transactional;
        $inAppRenderedFallback = null;

        foreach ($data->channels as $channel) {
            if (! $this->isChannelGloballyEnabled($channel)) {
                continue;
            }

            /** @var NotificationTemplate|null $template */
            $template = $templates->get($channel);
            if ($channel === 'in_app' && ($template === null || $template->currentVersion === null)) {
                $template = $templates->get('email') ?? $templates->get('sms');
            }
            if ($template === null || $template->currentVersion === null) {
                continue;
            }

            // Always validate variables even if recipient later turns out suppressed!
            $rendered = $this->templateService->renderVersion(
                version: $template->currentVersion,
                channel: $channel === 'in_app' ? $template->channel : $channel,
                variables: $data->variables,
            );

            if ($inAppRenderedFallback === null) {
                $inAppRenderedFallback = [
                    'subject' => $rendered['subject'] ?: Str::headline($data->templateCode),
                    'body' => trim(strip_tags((string) $rendered['body'])),
                ];
            }

            if (! $this->consentService->canSend($data->recipient, $channel, $category, $isTransactional)) {
                continue;
            }

            $address = match ($channel) {
                'sms' => $this->recipientResolver->normalizePhone($data->recipient->phone),
                'email' => $this->recipientResolver->normalizeEmail($data->recipient->email),
                'in_app' => $data->recipient->userId !== null ? 'user:'.$data->recipient->userId : null,
                default => null,
            };

            if ($address === null) {
                continue;
            }

            $preparedDeliveries[] = [
                'channel' => $channel,
                'version_id' => $template->currentVersion->id,
                'address' => $address,
                'subject' => $rendered['subject'],
                'body' => $channel === 'in_app' ? trim(strip_tags((string) $rendered['body'])) : $rendered['body'],
                'gsm_segments' => $rendered['gsm_estimate']['segments'] ?? null,
            ];
        }

        [$log, $createdDeliveries] = DB::transaction(function () use ($data, $category, $isTransactional, $preparedDeliveries): array {
            try {
                $log = NotificationLog::query()->create([
                    'idempotency_key' => $data->idempotencyKey,
                    'user_id' => $data->recipient->userId,
                    'member_id' => $data->recipient->memberId,
                    'campaign_id' => $data->campaignId,
                    'template_code' => $data->templateCode,
                    'category' => $category,
                    'is_transactional' => $isTransactional,
                    'event_name' => $data->eventName,
                    'related_type' => $data->relatedType,
                    'related_id' => $data->relatedId,
                    'variables' => $data->variables,
                    'status' => $preparedDeliveries === [] ? 'suppressed' : DeliveryStatus::Queued->value,
                    'initiated_by' => $data->initiatedByUserId,
                ]);
            } catch (QueryException) {
                $existingLog = NotificationLog::query()
                    ->with('deliveries')
                    ->where('idempotency_key', $data->idempotencyKey)
                    ->firstOrFail();

                return [$existingLog, []];
            }

            $deliveries = [];
            foreach ($preparedDeliveries as $item) {
                $deliveries[] = NotificationDelivery::query()->create([
                    'notification_log_id' => $log->id,
                    'notification_template_version_id' => $item['version_id'],
                    'channel' => $item['channel'],
                    'provider' => $this->providerNameForChannel($item['channel']),
                    'recipient_address' => $item['address'],
                    'recipient_name' => $data->recipient->name,
                    'rendered_subject' => $item['subject'],
                    'rendered_body' => $item['body'],
                    'gsm_segments' => $item['gsm_segments'],
                    'status' => DeliveryStatus::Queued->value,
                ]);
            }

            return [$log, $deliveries];
        });

        $queueName = $this->resolveQueueName($data);
        $useAfterResponse = ! app()->runningInConsole();

        /** @var NotificationDelivery $delivery */
        $sentInApp = false;
        foreach ($createdDeliveries as $delivery) {
            if ($delivery->channel === 'sms') {
                if ($useAfterResponse) {
                    SendSmsNotificationJob::dispatchAfterResponse($delivery->id);
                } else {
                    SendSmsNotificationJob::dispatch($delivery->id)->onQueue($queueName);
                }
            } elseif ($delivery->channel === 'email') {
                if ($useAfterResponse) {
                    SendEmailNotificationJob::dispatchAfterResponse($delivery->id);
                } else {
                    SendEmailNotificationJob::dispatch($delivery->id)->onQueue($queueName);
                }
            } elseif ($delivery->channel === 'in_app' && $data->recipient->userId !== null) {
                $user = User::query()->find($data->recipient->userId);
                if ($user !== null) {
                    $user->notify(new PortalAlertNotification(
                        title: $delivery->rendered_subject ?? Str::headline($data->templateCode),
                        message: $delivery->rendered_body,
                        category: $category,
                        templateCode: $data->templateCode,
                        extra: array_filter([
                            'related_type' => $data->relatedType,
                            'related_id' => $data->relatedId,
                        ], static fn (mixed $v): bool => $v !== null),
                    ));
                    $this->trackingService->markSubmitted($delivery, DeliveryStatus::Delivered->value);
                    $sentInApp = true;
                }
            }
        }

        // Guaranteed In-App backup when caller didn't explicitly include 'in_app' or external gateways are unconfigured
        if (! $sentInApp
            && $data->recipient->userId !== null
            && $inAppRenderedFallback !== null
            && $this->isChannelGloballyEnabled('in_app')
            && $this->consentService->canSend($data->recipient, 'in_app', $category, $isTransactional)) {
            $user = User::query()->find($data->recipient->userId);
            if ($user !== null) {
                $user->notify(new PortalAlertNotification(
                    title: $inAppRenderedFallback['subject'],
                    message: $inAppRenderedFallback['body'],
                    category: $category,
                    templateCode: $data->templateCode,
                    extra: array_filter([
                        'related_type' => $data->relatedType,
                        'related_id' => $data->relatedId,
                    ], static fn (mixed $v): bool => $v !== null),
                ));
            }
        }

        return $log->fresh(['deliveries']) ?? $log;
    }

    private function resolveQueueName(DispatchNotificationData $data): string
    {
        if ($data->priorityQueue !== null) {
            return $data->priorityQueue;
        }

        if ($data->campaignId !== null) {
            return (string) config('notifications.queues.bulk', 'bulk_notifications');
        }

        if (in_array($data->templateCode, self::HIGH_PRIORITY_TEMPLATES, true)) {
            return (string) config('notifications.queues.high_priority', 'high_priority');
        }

        return (string) config('notifications.queues.default', 'notifications');
    }

    private function isChannelGloballyEnabled(string $channel): bool
    {
        return match ($channel) {
            'sms' => (bool) config('notifications.sms.enabled', true),
            'email' => (bool) config('notifications.email.enabled', true),
            'in_app' => (bool) config('notifications.in_app.enabled', true),
            default => false,
        };
    }

    private function providerNameForChannel(string $channel): string
    {
        return match ($channel) {
            'sms' => (string) config('notifications.sms.driver', 'generic_http'),
            'email' => (string) config('notifications.email.mailer', 'smtp'),
            'in_app' => 'database',
            default => 'unknown',
        };
    }
}
