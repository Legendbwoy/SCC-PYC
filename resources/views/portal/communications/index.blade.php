@component('layouts.app', [
    'title' => 'Communications Hub',
    'heading' => 'SMS, Email & In-App Communications Hub',
    'subheading' => 'Provider-independent notification engine with independent channel tracking, template versioning, and exponential retry controls.',
])
    @include('portal.communications.partials.nav')

    <!-- 4 Pastel KPI Cards -->
    <div class="pyc-snap-grid grid-cols-1 sm:grid sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="pyc-kpi-blue">
            <p class="text-xs font-medium text-slate-500">SMS Deliveries</p>
            <p class="mt-1.5 text-2xl font-extrabold text-slate-900">{{ number_format($channelCounts['sms'] ?? 0) }}</p>
            <p class="mt-1 text-xs font-semibold {{ $smsEndpointConfigured ? 'text-emerald-700' : 'text-amber-700' }}">
                {{ $smsEndpointConfigured ? 'HTTP Gateway Active' : 'Sandbox / Awaiting Endpoint' }}
            </p>
        </div>

        <div class="pyc-kpi-green">
            <p class="text-xs font-medium text-slate-500">Email Deliveries</p>
            <p class="mt-1.5 text-2xl font-extrabold text-slate-900">{{ number_format($channelCounts['email'] ?? 0) }}</p>
            <p class="mt-1 text-xs font-semibold text-emerald-700">Mailer: {{ strtoupper((string) config('notifications.email.mailer', 'smtp')) }}</p>
        </div>

        <div class="pyc-kpi-purple">
            <p class="text-xs font-medium text-slate-500">Active Channel Templates</p>
            <p class="mt-1.5 text-2xl font-extrabold text-slate-900">{{ number_format($templateCount) }}</p>
            <p class="mt-1 text-xs font-semibold text-violet-700">18 official trigger codes versioned</p>
        </div>

        <div class="pyc-kpi-amber">
            <p class="text-xs font-medium text-slate-500">Failed / Retrying</p>
            <p class="mt-1.5 text-2xl font-extrabold {{ (($statusCounts['failed'] ?? 0) > 0) ? 'text-rose-700' : 'text-slate-900' }}">
                {{ number_format(($statusCounts['failed'] ?? 0) + ($statusCounts['retrying'] ?? 0)) }}
            </p>
            @if($totalCost !== null)
                <p class="mt-1 text-xs font-semibold text-amber-700">SMS Cost: {{ $totalCost->format() }}</p>
            @else
                <p class="mt-1 text-xs font-semibold text-amber-700">5-step exponential retry active</p>
            @endif
        </div>
    </div>

    <!-- Provider Status + Authorized Test Sender -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="pyc-card p-6 space-y-4">
            <h2 class="text-base font-extrabold text-slate-900">Channel &amp; Queue Configuration</h2>
            <dl class="space-y-2.5 text-xs">
                <div class="flex justify-between py-2 border-b border-slate-100">
                    <dt class="text-slate-500">SMS Adapter Driver</dt>
                    <dd class="font-mono font-bold text-[#0F2D59]">{{ config('notifications.sms.driver') }} (Sender: {{ config('notifications.sms.generic_http.sender_id') }})</dd>
                </div>
                <div class="flex justify-between py-2 border-b border-slate-100">
                    <dt class="text-slate-500">Email Transport</dt>
                    <dd class="font-mono font-bold text-[#0F2D59]">{{ config('notifications.email.mailer') }} ({{ config('mail.from.address') }})</dd>
                </div>
                <div class="flex justify-between py-2 border-b border-slate-100">
                    <dt class="text-slate-500">Priority Queues</dt>
                    <dd class="font-mono text-slate-700">high_priority, notifications, bulk_notifications</dd>
                </div>
                <div class="flex justify-between py-2">
                    <dt class="text-slate-500">Retry Backoff Schedule</dt>
                    <dd class="font-mono text-slate-700">1m &rarr; 5m &rarr; 15m &rarr; 1h &rarr; 3h</dd>
                </div>
            </dl>
        </div>

        @if(auth()->user()->can('notifications.manage_providers') || auth()->user()->can('notifications.send'))
            <div class="pyc-card p-6">
                <h2 class="text-base font-extrabold text-slate-900 mb-1">Authorized Connection &amp; Test-Send</h2>
                <p class="text-xs text-slate-500 mb-4">Verify SMS gateway or SMTP email delivery. Every test dispatch is audited.</p>

                <form method="POST" action="{{ route('communications.test') }}" class="space-y-3.5">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Channel</label>
                            <select name="channel" class="pyc-input py-2 bg-white">
                                <option value="email">Email (SMTP)</option>
                                <option value="sms">SMS (Generic HTTP)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Recipient Email or Phone</label>
                            <input type="text" name="destination" required placeholder="officer@stceciliapyc.org or +23324..." class="pyc-input py-2">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Email Subject (optional for SMS)</label>
                        <input type="text" name="subject" value="SCC-CYC Notification Channel Test" class="pyc-input py-2">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Test Message Body</label>
                        <textarea name="message" rows="2" required class="pyc-input py-2">This is an authorized St. Cecilia CYC notification channel verification test.</textarea>
                    </div>
                    <button type="submit" class="btn-pyc-primary py-2 px-5 text-xs">
                        Dispatch Test Notification
                    </button>
                </form>
            </div>
        @endif
    </div>

    @can('notifications.manage_providers')
        <!-- API & Gateway Connection Health Checks -->
        <div class="pyc-card p-6 mt-6 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-extrabold text-slate-900">API &amp; Gateway Connection Health</h2>
                    <p class="text-xs text-slate-500">Run live non-destructive connectivity and authentication checks across SMS, Email SMTP, Paystack, and Hubtel.</p>
                </div>
                <div class="flex items-center gap-3">
                    <span id="pycHealthCheckedAt" class="text-[11px] text-slate-400"></span>
                    <button type="button"
                            id="pycRunHealthBtn"
                            onclick="window.pycRunGatewayHealthCheck()"
                            class="btn-pyc-primary py-2 px-4 text-xs">
                        Run Live Health Check
                    </button>
                </div>
            </div>

            <div id="pycHealthGrid" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3">
                @foreach([
                    ['key' => 'sms', 'name' => 'SMS Gateway'],
                    ['key' => 'email', 'name' => 'Email SMTP'],
                    ['key' => 'paystack', 'name' => 'Paystack Payments'],
                    ['key' => 'hubtel', 'name' => 'Hubtel Payments'],
                ] as $item)
                    <div data-health-card="{{ $item['key'] }}" class="rounded-xl border border-slate-200/80 bg-slate-50/70 p-3.5 space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <span data-health-name class="text-xs font-extrabold text-slate-900">{{ $item['name'] }}</span>
                            <span data-health-badge class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-200 text-slate-700">Idle</span>
                        </div>
                        <p data-health-detail class="text-[11px] text-slate-500">Click "Run Live Health Check" to test connection.</p>
                    </div>
                @endforeach
            </div>
        </div>

        <script>
            window.pycRunGatewayHealthCheck = async function () {
                const btn = document.getElementById('pycRunHealthBtn');
                const ts = document.getElementById('pycHealthCheckedAt');
                if (btn) {
                    btn.disabled = true;
                    btn.textContent = 'Checking...';
                }

                try {
                    const res = await fetch(@json(route('communications.gateway.health')), {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': @json(csrf_token()),
                        },
                    });
                    const data = await res.json();
                    if (res.ok && Array.isArray(data.checks)) {
                        if (ts && data.checked_at) ts.textContent = `Last checked: ${data.checked_at}`;
                        for (const chk of data.checks) {
                            const card = document.querySelector(`[data-health-card="${chk.key}"]`);
                            if (!card) continue;
                            const nameEl = card.querySelector('[data-health-name]');
                            const badgeEl = card.querySelector('[data-health-badge]');
                            const detailEl = card.querySelector('[data-health-detail]');

                            if (nameEl) nameEl.textContent = chk.name;
                            if (detailEl) {
                                const lat = chk.latency_ms !== null && chk.latency_ms !== undefined ? ` (${chk.latency_ms} ms)` : '';
                                detailEl.textContent = `${chk.detail}${lat}`;
                            }
                            if (badgeEl) {
                                badgeEl.className = 'px-2 py-0.5 rounded-full text-[10px] font-bold';
                                if (chk.status === 'healthy') {
                                    badgeEl.classList.add('bg-emerald-100', 'text-emerald-800');
                                    badgeEl.textContent = 'Healthy';
                                } else if (chk.status === 'warning') {
                                    badgeEl.classList.add('bg-amber-100', 'text-amber-800');
                                    badgeEl.textContent = 'Warning';
                                } else if (chk.status === 'error') {
                                    badgeEl.classList.add('bg-rose-100', 'text-rose-800');
                                    badgeEl.textContent = 'Failed';
                                } else {
                                    badgeEl.classList.add('bg-slate-200', 'text-slate-700');
                                    badgeEl.textContent = 'Not Configured';
                                }
                            }
                        }
                    }
                } catch (_) {
                    if (window.pycToast) window.pycToast('error', 'Failed to run gateway health check.');
                } finally {
                    if (btn) {
                        btn.disabled = false;
                        btn.textContent = 'Run Live Health Check';
                    }
                }
            };
        </script>

        <div class="grid grid-cols-1 xl:grid-cols-2 gap-6 mt-6">
            <!-- SMS API Gateway Configuration -->
            <div class="pyc-card p-6 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-extrabold text-slate-900">SMS API Gateway Configuration</h2>
                        <p class="text-xs text-slate-500">Configure any HTTP/REST SMS provider (Hubtel, Arkesel, mNotify, Twilio, Termii, etc.) without editing code.</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" onclick="pycApplyArkeselV1Preset()"
                                class="px-2.5 py-1 rounded-full bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 text-[11px] font-bold text-emerald-800 cursor-pointer transition">
                            Arkesel V1 Preset
                        </button>
                        <button type="button" onclick="pycApplyArkeselPreset()"
                                class="px-2.5 py-1 rounded-full bg-teal-50 hover:bg-teal-100 border border-teal-200 text-[11px] font-bold text-teal-800 cursor-pointer transition">
                            Arkesel V2 Preset
                        </button>
                        <button type="button" onclick="pycApplyHubtelPreset('sandbox')"
                                class="px-2.5 py-1 rounded-full bg-sky-50 hover:bg-sky-100 border border-sky-200 text-[11px] font-bold text-[#0F2D59] cursor-pointer transition">
                            Hubtel Sandbox Preset
                        </button>
                        <button type="button" onclick="pycApplyHubtelPreset('live')"
                                class="px-2.5 py-1 rounded-full bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 text-[11px] font-bold text-indigo-800 cursor-pointer transition">
                            Hubtel Live Preset
                        </button>
                        <span class="px-2.5 py-1 rounded-full text-[11px] font-bold {{ !empty($gatewayConfig['sms_endpoint']) && $gatewayConfig['sms_enabled'] ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                            {{ !empty($gatewayConfig['sms_endpoint']) && $gatewayConfig['sms_enabled'] ? 'Configured' : 'Awaiting Endpoint' }}
                        </span>
                    </div>
                </div>

                <form id="pycSmsGatewayForm" method="POST" action="{{ route('communications.gateway.sms') }}" class="space-y-3.5 text-xs">
                    @csrf
                    <label class="inline-flex items-center gap-2 font-semibold text-slate-700">
                        <input type="checkbox" name="sms_enabled" value="1" @checked($gatewayConfig['sms_enabled'] ?? true) class="rounded border-slate-300 text-[#0F2D59]">
                        <span>Enable SMS Gateway Dispatch</span>
                    </label>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">API Endpoint URL (HTTPS)</label>
                        <input type="url" name="sms_endpoint" value="{{ old('sms_endpoint', $gatewayConfig['sms_endpoint'] ?? '') }}" placeholder="https://api.provider.com/v1/sms/send" class="pyc-input py-2">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">HTTP Method</label>
                            <select name="sms_method" class="pyc-input py-2 bg-white">
                                @foreach(['POST', 'GET', 'PUT'] as $m)
                                    <option value="{{ $m }}" @selected(old('sms_method', $gatewayConfig['sms_method'] ?? 'POST') === $m)>{{ $m }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Request Encoding</label>
                            <select name="sms_encoding" class="pyc-input py-2 bg-white">
                                <option value="json" @selected(old('sms_encoding', $gatewayConfig['sms_encoding'] ?? 'json') === 'json')>JSON Body</option>
                                <option value="form" @selected(old('sms_encoding', $gatewayConfig['sms_encoding'] ?? 'json') === 'form')>Form URL-Encoded</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Sender ID</label>
                            <input type="text" name="sms_sender_id" required maxlength="20" value="{{ old('sms_sender_id', $gatewayConfig['sms_sender_id'] ?? 'SCC-PYC') }}" class="pyc-input py-2">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Auth Type</label>
                            <select name="sms_auth_type" class="pyc-input py-2 bg-white">
                                @foreach(['bearer' => 'Bearer Token', 'api_key_header' => 'API Key Header', 'basic' => 'Basic Auth', 'custom_header' => 'Custom Header', 'none' => 'None (Query/Open)'] as $val => $lbl)
                                    <option value="{{ $val }}" @selected(old('sms_auth_type', $gatewayConfig['sms_auth_type'] ?? 'bearer') === $val)>{{ $lbl }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Auth Header Name</label>
                            <input type="text" name="sms_auth_header_name" value="{{ old('sms_auth_header_name', $gatewayConfig['sms_auth_header_name'] ?? 'X-API-Key') }}" placeholder="X-API-Key or api-key" class="pyc-input py-2">
                        </div>
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="block font-semibold text-slate-700">API Token / Key (Encrypted at Rest)</label>
                            @if(!empty($gatewayConfig['has_sms_api_token']))
                                <label class="inline-flex items-center gap-1 text-[11px] text-rose-600 font-semibold">
                                    <input type="checkbox" name="clear_sms_api_token" value="1" class="rounded border-slate-300">
                                    <span>Clear saved token</span>
                                </label>
                            @endif
                        </div>
                        <input type="password" name="sms_api_token" autocomplete="new-password" placeholder="{{ !empty($gatewayConfig['has_sms_api_token']) ? '•••••••• (saved — leave blank to keep)' : 'Paste provider API token / key' }}" class="pyc-input py-2">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Basic Auth Username (optional)</label>
                            <input type="text" name="sms_basic_username" value="{{ old('sms_basic_username', $gatewayConfig['sms_basic_username'] ?? '') }}" class="pyc-input py-2">
                        </div>
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label class="block font-semibold text-slate-700">Basic Auth Password</label>
                                @if(!empty($gatewayConfig['has_sms_basic_password']))
                                    <label class="inline-flex items-center gap-1 text-[11px] text-rose-600 font-semibold">
                                        <input type="checkbox" name="clear_sms_basic_password" value="1" class="rounded border-slate-300">
                                        <span>Clear</span>
                                    </label>
                                @endif
                            </div>
                            <input type="password" name="sms_basic_password" autocomplete="new-password" placeholder="{{ !empty($gatewayConfig['has_sms_basic_password']) ? '•••••••• (saved)' : 'Optional' }}" class="pyc-input py-2">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-1 border-t border-slate-100">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Recipient Field</label>
                            <input type="text" name="sms_recipient_field" required value="{{ old('sms_recipient_field', $gatewayConfig['sms_recipient_field'] ?? 'to') }}" class="pyc-input py-2 font-mono">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Message Field</label>
                            <input type="text" name="sms_message_field" required value="{{ old('sms_message_field', $gatewayConfig['sms_message_field'] ?? 'message') }}" class="pyc-input py-2 font-mono">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Sender Field</label>
                            <input type="text" name="sms_sender_field" value="{{ old('sms_sender_field', $gatewayConfig['sms_sender_field'] ?? 'sender') }}" class="pyc-input py-2 font-mono">
                        </div>
                    </div>

                    <button type="submit" class="btn-pyc-primary py-2.5 px-5 text-xs">
                        Save SMS Gateway Settings
                    </button>
                </form>
                <script>
                    window.pycApplyHubtelPreset = function (mode) {
                        const f = document.getElementById('pycSmsGatewayForm');
                        if (!f) return;
                        f.querySelector('[name="sms_enabled"]').checked = true;
                        f.querySelector('[name="sms_endpoint"]').value = mode === 'sandbox'
                            ? 'https://developers.hubtel.com/sandbox/v1/smsc/v1/messages/send'
                            : 'https://smsc.hubtel.com/v1/messages/send';
                        f.querySelector('[name="sms_method"]').value = 'POST';
                        f.querySelector('[name="sms_encoding"]').value = 'json';
                        f.querySelector('[name="sms_auth_type"]').value = 'basic';
                        f.querySelector('[name="sms_recipient_field"]').value = 'To';
                        f.querySelector('[name="sms_message_field"]').value = 'Content';
                        f.querySelector('[name="sms_sender_field"]').value = 'From';
                        const userEl = f.querySelector('[name="sms_basic_username"]');
                        if (userEl) userEl.focus();
                    };

                    window.pycApplyArkeselV1Preset = function () {
                        const f = document.getElementById('pycSmsGatewayForm');
                        if (!f) return;
                        f.querySelector('[name="sms_enabled"]').checked = true;
                        f.querySelector('[name="sms_endpoint"]').value = 'https://sms.arkesel.com/sms/api';
                        f.querySelector('[name="sms_method"]').value = 'GET';
                        f.querySelector('[name="sms_encoding"]').value = 'form';
                        f.querySelector('[name="sms_auth_type"]').value = 'none';
                        f.querySelector('[name="sms_recipient_field"]').value = 'to';
                        f.querySelector('[name="sms_message_field"]').value = 'sms';
                        f.querySelector('[name="sms_sender_field"]').value = 'from';
                        const tokenEl = f.querySelector('[name="sms_api_token"]');
                        if (tokenEl) tokenEl.focus();
                    };

                    window.pycApplyArkeselPreset = function () {
                        const f = document.getElementById('pycSmsGatewayForm');
                        if (!f) return;
                        f.querySelector('[name="sms_enabled"]').checked = true;
                        f.querySelector('[name="sms_endpoint"]').value = 'https://sms.arkesel.com/api/v2/sms/send';
                        f.querySelector('[name="sms_method"]').value = 'POST';
                        f.querySelector('[name="sms_encoding"]').value = 'json';
                        f.querySelector('[name="sms_auth_type"]').value = 'api_key_header';
                        f.querySelector('[name="sms_auth_header_name"]').value = 'api-key';
                        f.querySelector('[name="sms_recipient_field"]').value = 'recipients';
                        f.querySelector('[name="sms_message_field"]').value = 'message';
                        f.querySelector('[name="sms_sender_field"]').value = 'sender';
                        const tokenEl = f.querySelector('[name="sms_api_token"]');
                        if (tokenEl) tokenEl.focus();
                    };
                </script>
            </div>

            <!-- Email SMTP Configuration -->
            <div class="pyc-card p-6 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-extrabold text-slate-900">Email SMTP Configuration</h2>
                        <p class="text-xs text-slate-500">Update SMTP host, credentials, and sender identity live without touching `.env` or code.</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" onclick="pycApplyEmailPreset('brevo')"
                                class="px-2.5 py-1 rounded-full bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 text-[11px] font-bold text-emerald-800 cursor-pointer transition">
                            Brevo (300/day Free)
                        </button>
                        <button type="button" onclick="pycApplyEmailPreset('resend')"
                                class="px-2.5 py-1 rounded-full bg-sky-50 hover:bg-sky-100 border border-sky-200 text-[11px] font-bold text-[#0F2D59] cursor-pointer transition">
                            Resend Preset
                        </button>
                        <button type="button" onclick="pycApplyEmailPreset('gmail')"
                                class="px-2.5 py-1 rounded-full bg-slate-100 hover:bg-slate-200 border border-slate-200 text-[11px] font-bold text-slate-700 cursor-pointer transition">
                            Gmail SMTP
                        </button>
                        <span class="px-2.5 py-1 rounded-full text-[11px] font-bold {{ !empty($gatewayConfig['mail_host']) && $gatewayConfig['email_enabled'] ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                            {{ strtoupper((string) ($gatewayConfig['mail_mailer'] ?? 'smtp')) }} &bull; {{ $gatewayConfig['email_enabled'] ? 'Active' : 'Paused' }}
                        </span>
                    </div>
                </div>

                @php
                    $isBrevoActive = str_contains(strtolower((string) old('mail_host', $gatewayConfig['mail_host'] ?? '')), 'brevo.com');
                @endphp
                <div id="pycBrevoGuideBox" class="{{ $isBrevoActive ? '' : 'hidden' }} rounded-2xl border border-emerald-200 bg-emerald-50/70 p-3.5 text-[11px] text-emerald-950 space-y-1">
                    <p class="font-extrabold text-emerald-900">Brevo Free SMTP Setup (300 emails/day):</p>
                    <ol class="list-decimal pl-4 space-y-0.5 text-emerald-900">
                        <li>In Brevo, open <strong>SMTP &amp; API &rarr; SMTP</strong> and copy your <strong>SMTP Login</strong> into <em>SMTP Username</em>.</li>
                        <li>Generate an <strong>SMTP Key</strong> and paste it into <em>SMTP Password / App Key</em>.</li>
                        <li>Add your domain (<code>scc-cyc.online</code>) under <strong>Senders &amp; Domains</strong> and paste the SPF/DKIM DNS records into Cloudflare, then run <strong>Send Test Email</strong> below.</li>
                    </ol>
                </div>

                <form id="pycEmailGatewayForm" method="POST" action="{{ route('communications.gateway.email') }}" class="space-y-3.5 text-xs">
                    @csrf
                    <label class="inline-flex items-center gap-2 font-semibold text-slate-700">
                        <input type="checkbox" name="email_enabled" value="1" @checked($gatewayConfig['email_enabled'] ?? true) class="rounded border-slate-300 text-[#0F2D59]">
                        <span>Enable Email Dispatch</span>
                    </label>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Mailer</label>
                            <select name="mail_mailer" class="pyc-input py-2 bg-white">
                                @foreach(['smtp' => 'SMTP', 'log' => 'Log (Testing)', 'array' => 'Array (Memory)'] as $mKey => $mLbl)
                                    <option value="{{ $mKey }}" @selected(old('mail_mailer', $gatewayConfig['mail_mailer'] ?? 'smtp') === $mKey)>{{ $mLbl }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block font-semibold text-slate-700 mb-1">SMTP Host</label>
                            <input type="text" name="mail_host" value="{{ old('mail_host', $gatewayConfig['mail_host'] ?? '') }}" placeholder="smtp.gmail.com or smtp.resend.com" class="pyc-input py-2">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">SMTP Port</label>
                            <input type="number" name="mail_port" required min="1" max="65535" value="{{ old('mail_port', $gatewayConfig['mail_port'] ?? '587') }}" class="pyc-input py-2">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Transport Scheme</label>
                            <select name="mail_scheme" class="pyc-input py-2 bg-white">
                                <option value="" @selected(old('mail_scheme', $gatewayConfig['mail_scheme'] ?? '') === '')>Auto / STARTTLS (Port 587)</option>
                                <option value="smtp" @selected(old('mail_scheme', $gatewayConfig['mail_scheme'] ?? '') === 'smtp')>smtp (STARTTLS)</option>
                                <option value="smtps" @selected(old('mail_scheme', $gatewayConfig['mail_scheme'] ?? '') === 'smtps')>smtps (SSL / Port 465)</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">SMTP Username</label>
                            <input type="text" name="mail_username" value="{{ old('mail_username', $gatewayConfig['mail_username'] ?? '') }}" placeholder="apikey or noreply@domain.org" class="pyc-input py-2">
                        </div>
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label class="block font-semibold text-slate-700">SMTP Password / App Key</label>
                                @if(!empty($gatewayConfig['has_mail_password']))
                                    <label class="inline-flex items-center gap-1 text-[11px] text-rose-600 font-semibold">
                                        <input type="checkbox" name="clear_mail_password" value="1" class="rounded border-slate-300">
                                        <span>Clear saved</span>
                                    </label>
                                @endif
                            </div>
                            <input type="password" name="mail_password" autocomplete="new-password" placeholder="{{ !empty($gatewayConfig['has_mail_password']) ? '•••••••• (saved — leave blank to keep)' : 'SMTP password / API key' }}" class="pyc-input py-2">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1 border-t border-slate-100">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">From Email Address</label>
                            <input type="email" name="mail_from_address" required value="{{ old('mail_from_address', $gatewayConfig['mail_from_address'] ?? '') }}" placeholder="noreply@stceciliapyc.org" class="pyc-input py-2">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">From Name</label>
                            <input type="text" name="mail_from_name" required value="{{ old('mail_from_name', $gatewayConfig['mail_from_name'] ?? '') }}" placeholder="St. Cecilia CYC" class="pyc-input py-2">
                        </div>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Reply-To Address (optional)</label>
                        <input type="email" name="mail_reply_to" value="{{ old('mail_reply_to', $gatewayConfig['mail_reply_to'] ?? '') }}" placeholder="secretary@stceciliapyc.org" class="pyc-input py-2">
                    </div>

                    <button type="submit" class="btn-pyc-primary py-2.5 px-5 text-xs">
                        Save Email SMTP Settings
                    </button>
                </form>

                <script>
                    window.pycApplyEmailPreset = function (provider) {
                        const form = document.getElementById('pycEmailGatewayForm');
                        if (!form) return;

                        const setVal = (name, val) => {
                            const el = form.querySelector(`[name="${name}"]`);
                            if (el) el.value = val;
                        };

                        const enabled = form.querySelector('[name="email_enabled"]');
                        if (enabled) enabled.checked = true;

                        const guide = document.getElementById('pycBrevoGuideBox');
                        if (guide) guide.classList.toggle('hidden', provider !== 'brevo');

                        if (provider === 'brevo') {
                            setVal('mail_mailer', 'smtp');
                            setVal('mail_host', 'smtp-relay.brevo.com');
                            setVal('mail_port', '587');
                            setVal('mail_scheme', 'smtp');
                            const fromAddr = form.querySelector('[name="mail_from_address"]');
                            if (fromAddr && (!fromAddr.value || fromAddr.value.includes('example'))) {
                                fromAddr.value = 'noreply@scc-cyc.online';
                            }
                            const fromName = form.querySelector('[name="mail_from_name"]');
                            if (fromName && !fromName.value) {
                                fromName.value = 'St. Cecilia CYC';
                            }
                        } else if (provider === 'resend') {
                            setVal('mail_mailer', 'smtp');
                            setVal('mail_host', 'smtp.resend.com');
                            setVal('mail_port', '587');
                            setVal('mail_scheme', 'smtp');
                            setVal('mail_username', 'resend');
                        } else if (provider === 'gmail') {
                            setVal('mail_mailer', 'smtp');
                            setVal('mail_host', 'smtp.gmail.com');
                            setVal('mail_port', '587');
                            setVal('mail_scheme', 'smtp');
                        }

                        const userInput = form.querySelector('[name="mail_username"]');
                        if (userInput) userInput.focus();
                    };
                </script>
            </div>
        </div>
    @endcan

    @can('settings.manage')
        <div class="pyc-card p-6 space-y-4 mt-6">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-extrabold text-slate-900">Paystack Payment Gateway Configuration</h2>
                    <p class="text-xs text-slate-500">Manage Paystack API keys, webhook secret, and checkout mode without touching `.env` or code.</p>
                </div>
                <span class="px-2.5 py-1 rounded-full text-[11px] font-bold {{ !empty($gatewayConfig['has_paystack_secret_key']) && ($gatewayConfig['paystack_enabled'] ?? true) ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                    {{ !empty($gatewayConfig['has_paystack_secret_key']) && ($gatewayConfig['paystack_enabled'] ?? true) ? 'Configured' : 'Sandbox / Awaiting Keys' }}
                </span>
            </div>

            <form method="POST" action="{{ route('communications.gateway.paystack') }}" class="space-y-3.5 text-xs">
                @csrf
                <label class="inline-flex items-center gap-2 font-semibold text-slate-700">
                    <input type="checkbox" name="paystack_enabled" value="1" @checked($gatewayConfig['paystack_enabled'] ?? true) class="rounded border-slate-300 text-[#0F2D59]">
                    <span>Enable Paystack Online Checkout</span>
                </label>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Paystack Public Key (`pk_live_...` or `pk_test_...`)</label>
                        <input type="text" name="paystack_public_key" value="{{ old('paystack_public_key', $gatewayConfig['paystack_public_key'] ?? '') }}" placeholder="pk_live_..." class="pyc-input py-2 font-mono">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Paystack API Base URL</label>
                        <input type="url" name="paystack_base_url" required value="{{ old('paystack_base_url', $gatewayConfig['paystack_base_url'] ?? 'https://api.paystack.co') }}" class="pyc-input py-2 font-mono">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="block font-semibold text-slate-700">Paystack Secret Key (Encrypted at Rest)</label>
                            @if(!empty($gatewayConfig['has_paystack_secret_key']))
                                <label class="inline-flex items-center gap-1 text-[11px] text-rose-600 font-semibold">
                                    <input type="checkbox" name="clear_paystack_secret_key" value="1" class="rounded border-slate-300">
                                    <span>Clear saved</span>
                                </label>
                            @endif
                        </div>
                        <input type="password" name="paystack_secret_key" autocomplete="new-password" placeholder="{{ !empty($gatewayConfig['has_paystack_secret_key']) ? '•••••••• (saved — leave blank to keep)' : 'sk_live_... or sk_test_...' }}" class="pyc-input py-2 font-mono">
                    </div>
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="block font-semibold text-slate-700">Paystack Webhook Secret (optional, Encrypted)</label>
                            @if(!empty($gatewayConfig['has_paystack_webhook_secret']))
                                <label class="inline-flex items-center gap-1 text-[11px] text-rose-600 font-semibold">
                                    <input type="checkbox" name="clear_paystack_webhook_secret" value="1" class="rounded border-slate-300">
                                    <span>Clear saved</span>
                                </label>
                            @endif
                        </div>
                        <input type="password" name="paystack_webhook_secret" autocomplete="new-password" placeholder="{{ !empty($gatewayConfig['has_paystack_webhook_secret']) ? '•••••••• (saved — leave blank to keep)' : 'Optional (defaults to Secret Key if blank)' }}" class="pyc-input py-2 font-mono">
                    </div>
                </div>

                <button type="submit" class="btn-pyc-primary py-2.5 px-5 text-xs">
                    Save Paystack Settings
                </button>
            </form>
        </div>

        <!-- Hubtel Online Checkout Payment Gateway Configuration -->
        <div class="pyc-card p-6 space-y-4 mt-6">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-extrabold text-slate-900">Hubtel Online Checkout Configuration</h2>
                    <p class="text-xs text-slate-500">Use Hubtel Online Checkout for dues &amp; contributions (or switch between Paystack and Hubtel live).</p>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" onclick="pycApplyHubtelPayPreset('sandbox')"
                            class="px-2.5 py-1 rounded-full bg-sky-50 hover:bg-sky-100 border border-sky-200 text-[11px] font-bold text-[#0F2D59] cursor-pointer transition">
                        Hubtel Pay Sandbox
                    </button>
                    <button type="button" onclick="pycApplyHubtelPayPreset('live')"
                            class="px-2.5 py-1 rounded-full bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 text-[11px] font-bold text-indigo-800 cursor-pointer transition">
                        Hubtel Pay Live
                    </button>
                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold {{ ($gatewayConfig['active_payment_gateway'] ?? 'paystack') === 'hubtel' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-700' }}">
                        Active: {{ strtoupper((string) ($gatewayConfig['active_payment_gateway'] ?? 'paystack')) }}
                    </span>
                </div>
            </div>

            <form id="pycHubtelPayForm" method="POST" action="{{ route('communications.gateway.hubtel') }}" class="space-y-3.5 text-xs">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-center">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Active Online Payment Gateway</label>
                        <select name="active_payment_gateway" class="pyc-input py-2 bg-white">
                            <option value="paystack" @selected(old('active_payment_gateway', $gatewayConfig['active_payment_gateway'] ?? 'paystack') === 'paystack')>Paystack</option>
                            <option value="hubtel" @selected(old('active_payment_gateway', $gatewayConfig['active_payment_gateway'] ?? 'paystack') === 'hubtel')>Hubtel Online Checkout</option>
                        </select>
                    </div>
                    <label class="inline-flex items-center gap-2 font-semibold text-slate-700 pt-4">
                        <input type="checkbox" name="hubtel_enabled" value="1" @checked($gatewayConfig['hubtel_enabled'] ?? true) class="rounded border-slate-300 text-[#0F2D59]">
                        <span>Enable Hubtel Checkout</span>
                    </label>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Hubtel API ID</label>
                        <input type="text" name="hubtel_api_id" value="{{ old('hubtel_api_id', $gatewayConfig['hubtel_api_id'] ?? '') }}" placeholder="z5ozaudv" class="pyc-input py-2 font-mono">
                    </div>
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="block font-semibold text-slate-700">Hubtel Secret Key (Encrypted)</label>
                            @if(!empty($gatewayConfig['has_hubtel_api_secret']))
                                <label class="inline-flex items-center gap-1 text-[11px] text-rose-600 font-semibold">
                                    <input type="checkbox" name="clear_hubtel_api_secret" value="1" class="rounded border-slate-300">
                                    <span>Clear saved</span>
                                </label>
                            @endif
                        </div>
                        <input type="password" name="hubtel_api_secret" autocomplete="new-password" placeholder="{{ !empty($gatewayConfig['has_hubtel_api_secret']) ? '•••••••• (saved — leave blank to keep)' : 'sk_test_... or live secret' }}" class="pyc-input py-2 font-mono">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Collection Account Number</label>
                        <input type="text" name="hubtel_merchant_account" value="{{ old('hubtel_merchant_account', $gatewayConfig['hubtel_merchant_account'] ?? '') }}" placeholder="2017366" class="pyc-input py-2 font-mono">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Checkout Initiate Base URL</label>
                        <input type="url" name="hubtel_base_url" required value="{{ old('hubtel_base_url', $gatewayConfig['hubtel_base_url'] ?? 'https://payproxyapi.hubtel.com') }}" class="pyc-input py-2 font-mono">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Transaction Status Base URL</label>
                        <input type="url" name="hubtel_status_base_url" required value="{{ old('hubtel_status_base_url', $gatewayConfig['hubtel_status_base_url'] ?? 'https://api-txnstatus.hubtel.com') }}" class="pyc-input py-2 font-mono">
                    </div>
                </div>

                <p class="text-[11px] text-slate-500">
                    Hubtel Webhook Callback URL: <code class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-800">{{ route('api.v1.webhooks.hubtel') }}</code>
                </p>

                <button type="submit" class="btn-pyc-primary py-2.5 px-5 text-xs">
                    Save Hubtel Payment Settings
                </button>
            </form>
            <script>
                window.pycApplyHubtelPayPreset = function (mode) {
                    const f = document.getElementById('pycHubtelPayForm');
                    if (!f) return;
                    f.querySelector('[name="active_payment_gateway"]').value = 'hubtel';
                    f.querySelector('[name="hubtel_enabled"]').checked = true;
                    f.querySelector('[name="hubtel_base_url"]').value = mode === 'sandbox'
                        ? 'https://developers.hubtel.com/sandbox/v1/payproxyapi'
                        : 'https://payproxyapi.hubtel.com';
                    f.querySelector('[name="hubtel_status_base_url"]').value = mode === 'sandbox'
                        ? 'https://developers.hubtel.com/sandbox/v1/api-txnstatus'
                        : 'https://api-txnstatus.hubtel.com';
                    const idEl = f.querySelector('[name="hubtel_api_id"]');
                    if (idEl) idEl.focus();
                };
            </script>
        </div>
    @endcan
@endcomponent
