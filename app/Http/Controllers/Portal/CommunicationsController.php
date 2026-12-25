<?php

declare(strict_types=1);

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Membership\Models\MemberGroup;
use App\Modules\Notifications\Models\NotificationCampaign;
use App\Modules\Notifications\Models\NotificationDelivery;
use App\Modules\Notifications\Models\NotificationTemplate;
use App\Modules\Notifications\Services\GsmSegmentEstimator;
use App\Modules\Notifications\Services\NotificationGatewayConfigService;
use App\Modules\Notifications\Services\NotificationOrchestrator;
use App\Modules\Notifications\Services\NotificationTemplateService;
use App\Support\Audit\AuditLogger;
use App\Support\Security\PycPermission;
use App\Support\Shared\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class CommunicationsController extends Controller
{
    public function __construct(
        private readonly NotificationTemplateService $templateService,
        private readonly NotificationOrchestrator $orchestrator,
        private readonly NotificationGatewayConfigService $gatewayConfigService,
        private readonly GsmSegmentEstimator $gsmEstimator,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user->can(PycPermission::NotificationsView->value), 403);

        $statusCounts = NotificationDelivery::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $channelCounts = NotificationDelivery::query()
            ->selectRaw('channel, count(*) as total')
            ->groupBy('channel')
            ->pluck('total', 'channel')
            ->all();

        $totalCostPesewas = $user->can(PycPermission::NotificationsViewCosts->value)
            ? (int) NotificationDelivery::query()->sum('cost_pesewas')
            : null;

        $recentDeliveries = $user->can(PycPermission::NotificationsViewDeliveryLogs->value)
            ? NotificationDelivery::query()->with('log')->latest('id')->limit(10)->get()
            : collect();

        return view('portal.communications.index', [
            'statusCounts' => $statusCounts,
            'channelCounts' => $channelCounts,
            'totalCost' => $totalCostPesewas !== null ? Money::fromPesewas($totalCostPesewas, 'GHS') : null,
            'templateCount' => NotificationTemplate::query()->where('is_active', true)->count(),
            'recentDeliveries' => $recentDeliveries,
            'smsEndpointConfigured' => trim((string) config('notifications.sms.generic_http.endpoint', '')) !== '',
            'gatewayConfig' => $this->gatewayConfigService->currentConfig(),
        ]);
    }

    public function templates(Request $request): View
    {
        abort_unless($request->user()?->can(PycPermission::NotificationsView->value), 403);

        $templates = NotificationTemplate::query()
            ->with(['currentVersion', 'versions'])
            ->orderBy('category')
            ->orderBy('code')
            ->orderBy('channel')
            ->get();

        return view('portal.communications.templates', [
            'templates' => $templates,
            'gsmEstimator' => $this->gsmEstimator,
        ]);
    }

    public function storeTemplate(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->can(PycPermission::NotificationsManageTemplates->value), 403);

        $template = $this->validateAndSaveTemplate($request, $actor);

        return redirect()
            ->route('communications.templates')
            ->with('status', "Saved [{$template->code}] ({$template->channel}) version v{$template->currentVersion?->version_number}.");
    }

    public function updateTemplate(Request $request, NotificationTemplate $template): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->can(PycPermission::NotificationsManageTemplates->value), 403);

        $saved = $this->validateAndSaveTemplate($request, $actor, $template);

        return redirect()
            ->route('communications.templates')
            ->with('status', "Updated [{$saved->code}] ({$saved->channel}) to version v{$saved->currentVersion?->version_number}.");
    }

    public function destroyTemplate(Request $request, NotificationTemplate $template): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->can(PycPermission::NotificationsManageTemplates->value), 403);

        $code = $template->code;
        $channel = $template->channel;

        DB::transaction(function () use ($template): void {
            $versionIds = $template->versions()->pluck('id');
            if ($versionIds->isNotEmpty()) {
                NotificationDelivery::query()
                    ->whereIn('notification_template_version_id', $versionIds)
                    ->update(['notification_template_version_id' => null]);
            }

            $template->update(['current_version_id' => null]);
            $template->versions()->delete();
            $template->delete();
        });

        $this->auditLogger->log(
            event: 'notifications.template_deleted',
            category: 'notifications',
            description: "Deleted notification template [{$code}] ({$channel}).",
            oldValues: ['code' => $code, 'channel' => $channel],
            actor: $actor,
        );

        return redirect()
            ->route('communications.templates')
            ->with('status', "Deleted template [{$code}] ({$channel}).");
    }

    private function validateAndSaveTemplate(
        Request $request,
        User $actor,
        ?NotificationTemplate $existing = null,
    ): NotificationTemplate {
        $validated = $request->validate([
            'code' => $existing ? ['nullable', 'string', 'max:80'] : ['required', 'string', 'max:80', 'regex:/^[a-z0-9_]+$/'],
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', Rule::in(['membership', 'events', 'finance', 'security', 'announcements', 'general'])],
            'channel' => $existing ? ['nullable', 'string', Rule::in(['sms', 'email', 'in_app'])] : ['required', 'string', Rule::in(['sms', 'email', 'in_app'])],
            'subject' => ['nullable', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:10000'],
            'required_variables_csv' => ['nullable', 'string', 'max:500'],
            'is_transactional' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'change_notes' => ['nullable', 'string', 'max:255'],
        ]);

        $vars = array_values(array_filter(array_map(
            'trim',
            explode(',', (string) ($validated['required_variables_csv'] ?? ''))
        )));

        return $this->templateService->saveTemplateVersion(
            code: $existing ? $existing->code : (string) $validated['code'],
            name: $validated['name'],
            category: $validated['category'],
            channel: $existing ? $existing->channel : (string) $validated['channel'],
            body: $validated['body'],
            subject: ! empty($validated['subject']) ? (string) $validated['subject'] : null,
            requiredVariables: $vars,
            isTransactional: $request->boolean('is_transactional', true),
            isActive: $request->boolean('is_active', true),
            changeNotes: ! empty($validated['change_notes']) ? (string) $validated['change_notes'] : null,
            actor: $actor,
        );
    }

    public function sendTest(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless(
            $actor->can(PycPermission::NotificationsManageProviders->value) || $actor->can(PycPermission::NotificationsSend->value),
            403
        );

        $validated = $request->validate([
            'channel' => ['required', 'string', Rule::in(['sms', 'email'])],
            'destination' => ['required', 'string', 'max:190'],
            'subject' => ['nullable', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:1000'],
        ]);

        $delivery = $this->orchestrator->sendAuthorizedTest(
            channel: $validated['channel'],
            destination: $validated['destination'],
            messageBody: $validated['message'],
            subject: $validated['subject'] ?? null,
            actor: $actor,
        );

        if ($delivery->status === 'failed') {
            return redirect()
                ->route('communications.index')
                ->withErrors(['destination' => "Test {$validated['channel']} (#{$delivery->id}) failed: ".($delivery->error_message ?: 'Unknown gateway error')]);
        }

        return redirect()
            ->route('communications.index')
            ->with('status', "Test {$validated['channel']} notification (#{$delivery->id}) processed with status: {$delivery->status}.");
    }

    public function updateSmsGateway(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->can(PycPermission::NotificationsManageProviders->value), 403);

        $validated = $request->validate([
            'sms_enabled' => ['nullable', 'boolean'],
            'sms_endpoint' => ['nullable', 'url', 'max:500'],
            'sms_method' => ['required', 'string', Rule::in(['POST', 'GET', 'PUT'])],
            'sms_auth_type' => ['required', 'string', Rule::in(['bearer', 'api_key_header', 'basic', 'custom_header', 'none'])],
            'sms_api_token' => ['nullable', 'string', 'max:500'],
            'sms_auth_header_name' => ['nullable', 'string', 'max:80'],
            'sms_basic_username' => ['nullable', 'string', 'max:120'],
            'sms_basic_password' => ['nullable', 'string', 'max:255'],
            'sms_sender_id' => ['required', 'string', 'max:20'],
            'sms_encoding' => ['required', 'string', Rule::in(['json', 'form'])],
            'sms_recipient_field' => ['required', 'string', 'max:40'],
            'sms_message_field' => ['required', 'string', 'max:40'],
            'sms_sender_field' => ['nullable', 'string', 'max:40'],
            'clear_sms_api_token' => ['nullable', 'boolean'],
            'clear_sms_basic_password' => ['nullable', 'boolean'],
        ]);

        $validated['sms_enabled'] = $request->boolean('sms_enabled');
        $validated['clear_sms_api_token'] = $request->boolean('clear_sms_api_token');
        $validated['clear_sms_basic_password'] = $request->boolean('clear_sms_basic_password');

        $this->gatewayConfigService->saveSmsConfig($validated, $actor);

        $this->auditLogger->log(
            event: 'notifications.sms_gateway_updated',
            category: 'notifications',
            description: 'Updated SMS API gateway configuration.',
            newValues: [
                'sms_enabled' => $validated['sms_enabled'],
                'sms_endpoint' => $validated['sms_endpoint'] ?? '',
                'sms_auth_type' => $validated['sms_auth_type'],
                'sms_sender_id' => $validated['sms_sender_id'],
            ],
            actor: $actor,
        );

        return redirect()
            ->route('communications.index')
            ->with('status', 'SMS API gateway configuration updated and applied.');
    }

    public function updateEmailGateway(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->can(PycPermission::NotificationsManageProviders->value), 403);

        $validated = $request->validate([
            'email_enabled' => ['nullable', 'boolean'],
            'mail_mailer' => ['required', 'string', Rule::in(['smtp', 'log', 'array'])],
            'mail_host' => ['nullable', 'string', 'max:190'],
            'mail_port' => ['required', 'integer', 'min:1', 'max:65535'],
            'mail_scheme' => ['nullable', 'string', Rule::in(['smtp', 'smtps'])],
            'mail_username' => ['nullable', 'string', 'max:190'],
            'mail_password' => ['nullable', 'string', 'max:255'],
            'mail_from_address' => ['required', 'email', 'max:190'],
            'mail_from_name' => ['required', 'string', 'max:120'],
            'mail_reply_to' => ['nullable', 'email', 'max:190'],
            'clear_mail_password' => ['nullable', 'boolean'],
        ]);

        $validated['email_enabled'] = $request->boolean('email_enabled');
        $validated['clear_mail_password'] = $request->boolean('clear_mail_password');

        $this->gatewayConfigService->saveEmailConfig($validated, $actor);

        $this->auditLogger->log(
            event: 'notifications.email_gateway_updated',
            category: 'notifications',
            description: 'Updated Email SMTP gateway configuration.',
            newValues: [
                'email_enabled' => $validated['email_enabled'],
                'mail_mailer' => $validated['mail_mailer'],
                'mail_host' => $validated['mail_host'] ?? '',
                'mail_port' => $validated['mail_port'],
                'mail_from_address' => $validated['mail_from_address'],
            ],
            actor: $actor,
        );

        return redirect()
            ->route('communications.index')
            ->with('status', 'Email SMTP configuration updated and applied.');
    }

    public function updatePaystackGateway(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->can(PycPermission::SettingsManage->value), 403);

        $validated = $request->validate([
            'paystack_enabled' => ['nullable', 'boolean'],
            'paystack_public_key' => ['nullable', 'string', 'max:190'],
            'paystack_secret_key' => ['nullable', 'string', 'max:255'],
            'paystack_webhook_secret' => ['nullable', 'string', 'max:255'],
            'paystack_base_url' => ['required', 'url', 'max:255'],
            'clear_paystack_secret_key' => ['nullable', 'boolean'],
            'clear_paystack_webhook_secret' => ['nullable', 'boolean'],
        ]);

        $validated['paystack_enabled'] = $request->boolean('paystack_enabled');
        $validated['clear_paystack_secret_key'] = $request->boolean('clear_paystack_secret_key');
        $validated['clear_paystack_webhook_secret'] = $request->boolean('clear_paystack_webhook_secret');

        $this->gatewayConfigService->savePaystackConfig($validated, $actor);

        $this->auditLogger->log(
            event: 'payments.paystack_gateway_updated',
            category: 'payments',
            description: 'Updated Paystack payment gateway configuration.',
            newValues: [
                'paystack_enabled' => $validated['paystack_enabled'],
                'paystack_base_url' => $validated['paystack_base_url'],
                'has_public_key' => ! empty($validated['paystack_public_key']),
            ],
            actor: $actor,
        );

        return redirect()
            ->route('communications.index')
            ->with('status', 'Paystack payment gateway configuration updated and applied.');
    }

    public function updateHubtelGateway(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->can(PycPermission::SettingsManage->value), 403);

        $validated = $request->validate([
            'active_payment_gateway' => ['required', 'string', Rule::in(['paystack', 'hubtel'])],
            'hubtel_enabled' => ['nullable', 'boolean'],
            'hubtel_api_id' => ['nullable', 'string', 'max:120'],
            'hubtel_api_secret' => ['nullable', 'string', 'max:255'],
            'hubtel_merchant_account' => ['nullable', 'string', 'max:60'],
            'hubtel_base_url' => ['required', 'url', 'max:255'],
            'hubtel_status_base_url' => ['required', 'url', 'max:255'],
            'clear_hubtel_api_secret' => ['nullable', 'boolean'],
        ]);

        $validated['hubtel_enabled'] = $request->boolean('hubtel_enabled');
        $validated['clear_hubtel_api_secret'] = $request->boolean('clear_hubtel_api_secret');

        $this->gatewayConfigService->saveHubtelConfig($validated, $actor);

        $this->auditLogger->log(
            event: 'payments.hubtel_gateway_updated',
            category: 'payments',
            description: 'Updated Hubtel payment gateway configuration.',
            newValues: [
                'active_payment_gateway' => $validated['active_payment_gateway'],
                'hubtel_enabled' => $validated['hubtel_enabled'],
                'hubtel_merchant_account' => $validated['hubtel_merchant_account'] ?? '',
                'hubtel_base_url' => $validated['hubtel_base_url'],
            ],
            actor: $actor,
        );

        return redirect()
            ->route('communications.index')
            ->with('status', 'Hubtel payment gateway configuration updated (Active gateway: '.strtoupper($validated['active_payment_gateway']).').');
    }

    public function checkGatewayHealth(Request $request): \Illuminate\Http\JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->can(PycPermission::NotificationsManageProviders->value), 403);

        return response()->json([
            'ok' => true,
            'checked_at' => now()->timezone('Africa/Accra')->format('d M Y, H:i:s'),
            'checks' => $this->gatewayConfigService->checkHealth(),
        ]);
    }

    public function deliveries(Request $request): View
    {
        abort_unless($request->user()?->can(PycPermission::NotificationsViewDeliveryLogs->value), 403);

        $channel = $request->string('channel')->trim()->toString();
        $status = $request->string('status')->trim()->toString();
        $search = $request->string('q')->trim()->toString();

        $query = NotificationDelivery::query()->with(['log', 'templateVersion'])->latest('id');

        if ($channel !== '') {
            $query->where('channel', $channel);
        }

        if ($status !== '') {
            $query->where('status', $status);
        }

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

        $retryableStatuses = ['failed', 'retrying', 'unknown', 'queued'];
        $retryableSmsCount = NotificationDelivery::query()
            ->where('channel', 'sms')
            ->whereIn('status', $retryableStatuses)
            ->count();
        $retryableEmailCount = NotificationDelivery::query()
            ->where('channel', 'email')
            ->whereIn('status', $retryableStatuses)
            ->count();

        return view('portal.communications.deliveries', [
            'deliveries' => $query->paginate(20)->withQueryString(),
            'selectedChannel' => $channel,
            'selectedStatus' => $status,
            'searchQuery' => $search,
            'retryableSmsCount' => $retryableSmsCount,
            'retryableEmailCount' => $retryableEmailCount,
        ]);
    }

    public function retryAllDeliveries(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->can(PycPermission::NotificationsRetryFailed->value), 403);

        $validated = $request->validate([
            'channel' => ['nullable', 'string', Rule::in(['sms', 'email'])],
            'q' => ['nullable', 'string', 'max:120'],
        ]);

        $channel = $validated['channel'] ?? null;
        $search = $validated['q'] ?? null;
        $summary = $this->orchestrator->retryAllFailed($channel, $actor, $search);

        if ($summary['total'] === 0) {
            return back()->with('status', 'No failed or pending SMS/Email deliveries found to retry.');
        }

        $label = $channel ? strtoupper($channel) : 'SMS & Email';
        $immediateCount = $summary['succeeded'] + $summary['failed'];
        if ($immediateCount > 0 && $summary['queued'] > 0) {
            $msg = "Processed {$immediateCount} {$label} delivery(ies) now ({$summary['succeeded']} sent/accepted, {$summary['failed']} still failing) and queued {$summary['queued']} more for background retry.";
        } elseif ($summary['queued'] > 0) {
            $msg = "Queued {$summary['queued']} {$label} delivery(ies) for background retry.";
        } else {
            $msg = "Retried {$summary['total']} {$label} delivery(ies): {$summary['succeeded']} sent/accepted, {$summary['failed']} still failing.";
        }

        if ($summary['remaining'] > 0) {
            $msg .= " {$summary['remaining']} more remaining — click Retry All again to process the next batch.";
        }

        return back()->with('status', $msg);
    }

    public function retryDeliveriesBatch(Request $request): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->can(PycPermission::NotificationsRetryFailed->value), 403);

        $validated = $request->validate([
            'channel' => ['nullable', 'string', Rule::in(['sms', 'email'])],
            'q' => ['nullable', 'string', 'max:120'],
            'after_id' => ['nullable', 'integer', 'min:0'],
        ]);

        $result = $this->orchestrator->retryFailedBatch(
            channel: $validated['channel'] ?? null,
            actor: $actor,
            search: $validated['q'] ?? null,
            afterId: (int) ($validated['after_id'] ?? 0),
            limit: 8,
        );

        return response()->json($result);
    }

    public function discardDelivery(Request $request, NotificationDelivery $delivery): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless(
            $actor->can(PycPermission::NotificationsRetryFailed->value)
            || $actor->can(PycPermission::NotificationsCancel->value),
            403
        );

        if (! in_array($delivery->status, ['failed', 'retrying', 'unknown', 'queued'], true)) {
            return back()->withErrors(['delivery' => "Delivery #{$delivery->id} is already {$delivery->status} and cannot be discarded."]);
        }

        $delivery->update(['status' => 'cancelled']);

        $this->auditLogger->log(
            event: 'notifications.delivery_discarded',
            category: 'notifications',
            description: "Discarded {$delivery->channel} delivery #{$delivery->id} ({$delivery->recipient_address}).",
            auditable: $delivery,
            actor: $actor,
        );

        return back()->with('status', "Discarded delivery #{$delivery->id}.");
    }

    public function discardAllDeliveries(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless(
            $actor->can(PycPermission::NotificationsRetryFailed->value)
            || $actor->can(PycPermission::NotificationsCancel->value),
            403
        );

        $validated = $request->validate([
            'channel' => ['nullable', 'string', Rule::in(['sms', 'email'])],
            'q' => ['nullable', 'string', 'max:120'],
        ]);

        $channels = ! empty($validated['channel']) ? [$validated['channel']] : ['sms', 'email'];
        $query = NotificationDelivery::query()
            ->whereIn('channel', $channels)
            ->whereIn('status', ['failed', 'retrying', 'unknown', 'queued']);

        $search = trim((string) ($validated['q'] ?? ''));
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

        $count = $query->update(['status' => 'cancelled', 'updated_at' => now()]);

        $this->auditLogger->log(
            event: 'notifications.deliveries_bulk_discarded',
            category: 'notifications',
            description: "Discarded {$count} failed/pending ".strtoupper(implode('/', $channels)).' deliveries.',
            actor: $actor,
        );

        return back()->with('status', $count > 0
            ? "Discarded {$count} failed/pending delivery(ies)."
            : 'No failed or pending deliveries found to discard.');
    }

    public function retryDelivery(Request $request, NotificationDelivery $delivery): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->can(PycPermission::NotificationsRetryFailed->value), 403);

        $this->orchestrator->retryFailedDelivery($delivery, $actor);
        $delivery->refresh();

        if ($delivery->status === 'failed') {
            return back()->withErrors(['delivery' => "Retry for delivery #{$delivery->id} failed: ".($delivery->last_error ?: 'Unknown gateway error')]);
        }

        return back()->with('status', "Delivery #{$delivery->id} retried (status: {$delivery->status}).");
    }

    public function resendDelivery(Request $request, NotificationDelivery $delivery): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless(
            $actor->can(PycPermission::NotificationsSend->value) || $actor->can(PycPermission::NotificationsRetryFailed->value),
            403
        );

        try {
            $updated = $this->orchestrator->resendDelivery($delivery, $actor);
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['delivery' => $e->getMessage()]);
        }

        if ($updated->status === 'failed') {
            return back()->withErrors(['delivery' => "Resend for delivery #{$updated->id} failed: ".($updated->last_error ?: 'Unknown gateway error')]);
        }

        return back()->with('status', "Delivery #{$updated->id} resent (status: {$updated->status}).");
    }

    public function campaigns(Request $request): View
    {
        abort_unless($request->user()?->can(PycPermission::NotificationsView->value), 403);

        if (NotificationCampaign::query()
            ->where('status', 'scheduled')
            ->whereNotNull('scheduled_at')
            ->where('scheduled_at', '<=', now())
            ->exists()) {
            $this->orchestrator->dispatchDueScheduledCampaigns();
        }

        return view('portal.communications.campaigns', [
            'campaigns' => NotificationCampaign::query()->with('creator')->latest('id')->paginate(15),
            'templates' => NotificationTemplate::query()->with('currentVersion')->where('is_active', true)->orderBy('name')->get(),
            'societies' => MemberGroup::query()->orderBy('name')->get(['id', 'name']),
            'roles' => Role::query()->orderBy('name')->get(['name']),
            'membersList' => User::query()->where('status', 'active')->orderBy('name')->get(['id', 'name', 'email', 'phone']),
            'preselectedTemplateId' => $request->integer('template_id') ?: null,
        ]);
    }

    public function previewAudience(Request $request): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless(
            $actor->can(PycPermission::NotificationsSend->value) || $actor->can(PycPermission::NotificationsSendBulk->value),
            403
        );

        $users = $this->orchestrator->resolveCampaignUsers([
            'target_mode' => $request->string('target_mode', 'bulk')->toString(),
            'target_user_id' => $request->integer('target_user_id') ?: null,
            'gender' => $request->string('gender')->trim()->toString(),
            'society_id' => $request->integer('society_id') ?: null,
            'role' => $request->string('role')->trim()->toString(),
            'marital_status' => $request->string('marital_status')->trim()->toString(),
            'employment_status' => $request->string('employment_status')->trim()->toString(),
            'membership_status' => $request->string('membership_status')->trim()->toString(),
        ]);

        return response()->json([
            'count' => $users->count(),
            'sample' => $users->take(5)->pluck('name')->values(),
        ]);
    }

    public function storeCampaign(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $targetMode = $request->string('target_mode', 'bulk')->toString();

        if ($targetMode === 'single') {
            abort_unless(
                $actor->can(PycPermission::NotificationsSend->value) || $actor->can(PycPermission::NotificationsSendBulk->value),
                403
            );
        } else {
            abort_unless($actor->can(PycPermission::NotificationsSendBulk->value), 403);
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'category' => ['required', 'string', Rule::in(['announcements', 'events'])],
            'channels' => ['required', 'array', 'min:1'],
            'channels.*' => ['string', Rule::in(['sms', 'email'])],
            'target_mode' => ['nullable', 'string', Rule::in(['bulk', 'single'])],
            'target_user_id' => ['required_if:target_mode,single', 'nullable', 'integer', 'exists:users,id'],
            'filter_gender' => ['nullable', 'string', Rule::in(['male', 'female'])],
            'filter_society_id' => ['nullable', 'integer', 'exists:member_groups,id'],
            'filter_role' => ['nullable', 'string', 'max:80'],
            'filter_marital_status' => ['nullable', 'string', Rule::in(['single', 'married'])],
            'filter_employment_status' => ['nullable', 'string', Rule::in(['student', 'employed', 'self_employed', 'unemployed'])],
            'filter_membership_status' => ['nullable', 'string', Rule::in(['active', 'pending', 'inactive'])],
            'subject' => ['nullable', 'string', 'max:255'],
            'sms_body' => ['nullable', 'string', 'max:640'],
            'email_body' => ['nullable', 'string', 'max:10000'],
            'scheduled_at' => ['nullable', 'date', 'after:now'],
        ]);

        $audienceFilter = array_filter([
            'target_mode' => $targetMode === 'single' ? 'single' : 'bulk',
            'target_user_id' => $targetMode === 'single' ? (int) ($validated['target_user_id'] ?? 0) : null,
            'gender' => $validated['filter_gender'] ?? null,
            'society_id' => ! empty($validated['filter_society_id']) ? (int) $validated['filter_society_id'] : null,
            'role' => $validated['filter_role'] ?? null,
            'marital_status' => $validated['filter_marital_status'] ?? null,
            'employment_status' => $validated['filter_employment_status'] ?? null,
            'membership_status' => $validated['filter_membership_status'] ?? null,
        ], static fn ($v) => $v !== null && $v !== '');

        $isScheduled = ! empty($validated['scheduled_at']);
        if ($isScheduled) {
            abort_unless($actor->can(PycPermission::NotificationsSchedule->value), 403);
        }

        $scheduledAt = $isScheduled
            ? \Carbon\CarbonImmutable::parse((string) $validated['scheduled_at'], 'Africa/Accra')
            : null;

        $campaign = NotificationCampaign::query()->create([
            'reference' => 'PYC-CMP-'.now()->year.'-'.strtoupper(Str::random(6)),
            'title' => $validated['title'],
            'category' => $validated['category'],
            'channels' => array_values($validated['channels']),
            'audience_filter' => $audienceFilter,
            'subject' => $validated['subject'] ?: $validated['title'],
            'sms_body' => $validated['sms_body'] ?: null,
            'email_body' => $validated['email_body'] ?: null,
            'status' => $isScheduled ? 'scheduled' : 'draft',
            'scheduled_at' => $scheduledAt,
            'created_by' => $actor->id,
        ]);

        if ($isScheduled) {
            $this->auditLogger->log(
                event: 'notifications.campaign_scheduled',
                category: 'notifications',
                description: "Scheduled campaign [{$campaign->reference}].",
                auditable: $campaign,
                actor: $actor,
            );

            return redirect()
                ->route('communications.campaigns')
                ->with('status', "Campaign {$campaign->reference} scheduled.");
        }

        $dispatched = $this->orchestrator->dispatchBulkCampaign($campaign, $actor);

        return redirect()
            ->route('communications.campaigns')
            ->with('status', "Communique {$dispatched->reference} dispatched to {$dispatched->total_recipients} consenting recipient(s).");
    }

    public function dispatchNow(Request $request, NotificationCampaign $campaign): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->can(PycPermission::NotificationsSendBulk->value), 403);

        $claimed = NotificationCampaign::query()
            ->whereKey($campaign->id)
            ->whereIn('status', ['draft', 'scheduled'])
            ->update(['status' => 'dispatching']);

        if ($claimed !== 1) {
            return back()->withErrors(['campaign' => 'This campaign has already been dispatched or cancelled.']);
        }

        $dispatched = $this->orchestrator->dispatchBulkCampaign($campaign->fresh() ?? $campaign, $actor);

        return redirect()
            ->route('communications.campaigns')
            ->with('status', "Communique {$dispatched->reference} dispatched to {$dispatched->total_recipients} consenting recipient(s).");
    }

    public function cancelCampaign(Request $request, NotificationCampaign $campaign): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->can(PycPermission::NotificationsCancel->value), 403);

        if ($campaign->status === 'completed') {
            return back()->withErrors(['campaign' => 'Completed campaigns cannot be cancelled.']);
        }

        $campaign->update([
            'status' => 'cancelled',
            'cancelled_at' => now(),
            'cancelled_by' => $actor->id,
        ]);

        $this->auditLogger->log(
            event: 'notifications.campaign_cancelled',
            category: 'notifications',
            description: "Cancelled bulk campaign [{$campaign->reference}].",
            auditable: $campaign,
            actor: $actor,
        );

        return back()->with('status', "Campaign {$campaign->reference} cancelled.");
    }
}
