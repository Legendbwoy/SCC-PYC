@component('layouts.app', [
    'title' => 'API Health & Status',
    'heading' => 'API & Gateway Liveliness Monitor',
    'subheading' => 'Dedicated live health, authentication, and latency checks across all configured external APIs and core infrastructure.',
])
    @slot('headerActions')
        <button type="button"
                id="pycCheckAllApisBtn"
                onclick="window.pycCheckApiHealth(null)"
                class="btn-pyc-primary text-xs">
            Check All APIs
        </button>
    @endslot

    <!-- Summary Counts -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="pyc-kpi-green">
            <p class="text-xs font-medium text-slate-500">Healthy</p>
            <p id="pycApiCountHealthy" class="mt-1.5 text-2xl font-extrabold text-emerald-700">—</p>
        </div>
        <div class="pyc-kpi-amber">
            <p class="text-xs font-medium text-slate-500">Warnings</p>
            <p id="pycApiCountWarning" class="mt-1.5 text-2xl font-extrabold text-amber-700">—</p>
        </div>
        <div class="pyc-card p-4 border-l-4 border-rose-500">
            <p class="text-xs font-medium text-slate-500">Failed / Unreachable</p>
            <p id="pycApiCountError" class="mt-1.5 text-2xl font-extrabold text-rose-700">—</p>
        </div>
        <div class="pyc-kpi-blue">
            <p class="text-xs font-medium text-slate-500">Not Configured</p>
            <p id="pycApiCountUnconfigured" class="mt-1.5 text-2xl font-extrabold text-slate-700">—</p>
        </div>
    </div>

    <div class="flex items-center justify-between text-xs text-slate-500">
        <span>Each service check runs non-destructively with a 5-second timeout.</span>
        <span id="pycApiLastChecked" class="font-mono"></span>
    </div>

    <!-- Individual API Cards -->
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
        @foreach([
            ['key' => 'sms', 'name' => 'SMS Gateway', 'desc' => 'Arkesel V2 / Hubtel / Generic HTTP SMS dispatch & balance check.', 'configRoute' => route('communications.index')],
            ['key' => 'email', 'name' => 'Email SMTP', 'desc' => 'SMTP server TCP/TLS reachability and active mail transport.', 'configRoute' => route('communications.index')],
            ['key' => 'paystack', 'name' => 'Paystack Payments', 'desc' => 'Paystack REST API authentication and endpoint latency.', 'configRoute' => route('communications.index')],
            ['key' => 'hubtel', 'name' => 'Hubtel Payments', 'desc' => 'Hubtel Checkout & Transaction Status API reachability.', 'configRoute' => route('communications.index')],
            ['key' => 'google_sheets', 'name' => 'Google Sheets Sync', 'desc' => 'Spreadsheet connection & Google Sheets v4 API reachability.', 'configRoute' => route('membership.google-sync')],
            ['key' => 'voice_synthesis', 'name' => 'Rosary Studio HD Voice API', 'desc' => 'Optional Cloud Voice Synthesis API authentication & reachability.', 'configRoute' => route('admin.rosary-studio.index')],
            ['key' => 'infrastructure', 'name' => 'Core Database, Cache & Storage', 'desc' => 'Primary database ping, cache store, and public storage disk.', 'configRoute' => route('admin.settings.index')],
        ] as $api)
            <div data-api-card="{{ $api['key'] }}" class="pyc-card p-5 flex flex-col justify-between gap-4">
                <div class="space-y-2.5">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h2 data-api-name class="text-sm font-extrabold text-slate-900">{{ $api['name'] }}</h2>
                            <p class="text-[11px] text-slate-500 mt-0.5">{{ $api['desc'] }}</p>
                        </div>
                        <span data-api-badge class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600 shrink-0">
                            Pending
                        </span>
                    </div>

                    <div class="rounded-xl bg-slate-50/80 border border-slate-200/70 p-3 text-xs space-y-1">
                        <p data-api-detail class="text-slate-600 leading-relaxed">Waiting for liveliness check...</p>
                        <p data-api-latency class="text-[11px] font-mono text-slate-400"></p>
                    </div>
                </div>

                <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-100 text-xs">
                    <a href="{{ $api['configRoute'] }}" class="font-bold text-[#1E549F] hover:underline">Configure &rarr;</a>
                    <button type="button"
                            data-api-btn
                            onclick="window.pycCheckApiHealth('{{ $api['key'] }}')"
                            class="btn-pyc-outline py-1.5 px-3 text-[11px]">
                        Check Now
                    </button>
                </div>
            </div>
        @endforeach
    </div>

    <script>
        (function () {
            const state = {};

            function updateSummary() {
                const counts = { healthy: 0, warning: 0, error: 0, not_configured: 0 };
                for (const key of Object.keys(state)) {
                    const st = state[key];
                    if (st in counts) counts[st]++;
                }
                document.getElementById('pycApiCountHealthy').textContent = counts.healthy;
                document.getElementById('pycApiCountWarning').textContent = counts.warning;
                document.getElementById('pycApiCountError').textContent = counts.error;
                document.getElementById('pycApiCountUnconfigured').textContent = counts.not_configured;
            }

            function applyCheckResult(chk) {
                state[chk.key] = chk.status;
                const card = document.querySelector(`[data-api-card="${chk.key}"]`);
                if (!card) return;

                const nameEl = card.querySelector('[data-api-name]');
                const badgeEl = card.querySelector('[data-api-badge]');
                const detailEl = card.querySelector('[data-api-detail]');
                const latencyEl = card.querySelector('[data-api-latency]');

                if (nameEl) nameEl.textContent = chk.name;
                if (detailEl) detailEl.textContent = chk.detail;
                if (latencyEl) {
                    latencyEl.textContent = (chk.latency_ms !== null && chk.latency_ms !== undefined)
                        ? `Latency: ${chk.latency_ms} ms`
                        : 'Latency: —';
                }

                if (badgeEl) {
                    badgeEl.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-bold shrink-0';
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

            window.pycCheckApiHealth = async function (onlyKey) {
                const allBtn = document.getElementById('pycCheckAllApisBtn');
                const cardBtn = onlyKey ? document.querySelector(`[data-api-card="${onlyKey}"] [data-api-btn]`) : null;

                if (allBtn && !onlyKey) {
                    allBtn.disabled = true;
                    allBtn.textContent = 'Checking All...';
                }
                if (cardBtn) {
                    cardBtn.disabled = true;
                    cardBtn.textContent = 'Checking...';
                }

                try {
                    const res = await fetch(@json(route('admin.api-health.check')), {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': @json(csrf_token()),
                        },
                        body: JSON.stringify({ key: onlyKey }),
                    });
                    const data = await res.json();
                    if (res.ok && Array.isArray(data.checks)) {
                        for (const chk of data.checks) {
                            applyCheckResult(chk);
                        }
                        updateSummary();
                        const ts = document.getElementById('pycApiLastChecked');
                        if (ts && data.checked_at) {
                            ts.textContent = `Last checked: ${data.checked_at}`;
                        }
                    }
                } catch (_) {
                    if (window.pycToast) window.pycToast('error', 'Failed to run API liveliness check.');
                } finally {
                    if (allBtn && !onlyKey) {
                        allBtn.disabled = false;
                        allBtn.textContent = 'Check All APIs';
                    }
                    if (cardBtn) {
                        cardBtn.disabled = false;
                        cardBtn.textContent = 'Check Now';
                    }
                }
            };

            document.addEventListener('DOMContentLoaded', function () {
                window.pycCheckApiHealth(null);
            });
        })();
    </script>
@endcomponent
