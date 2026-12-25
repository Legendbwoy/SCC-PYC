@component('layouts.app', [
    'title' => 'Delivery Logs',
    'heading' => 'Channel Delivery Logs & Controlled Retry Queue',
    'subheading' => 'Independent SMS and email delivery records with template version lineage and retry controls.',
])
    @include('portal.communications.partials.nav')

    <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-2xs flex flex-wrap items-center justify-between gap-3">
        <form method="GET" action="{{ route('communications.deliveries') }}" class="flex flex-wrap items-center gap-3">
            <input type="text"
                   name="q"
                   value="{{ $searchQuery ?? '' }}"
                   placeholder="Search name, phone, email, or #ID..."
                   class="rounded-xl border border-slate-300 px-3.5 py-2 text-sm bg-white min-w-[230px]">

            <select name="channel" class="rounded-xl border border-slate-300 px-3.5 py-2 text-sm bg-white">
                <option value="">All Channels</option>
                @foreach(['sms', 'email', 'in_app'] as $ch)
                    <option value="{{ $ch }}" @selected($selectedChannel === $ch)>{{ strtoupper($ch) }}</option>
                @endforeach
            </select>

            <select name="status" class="rounded-xl border border-slate-300 px-3.5 py-2 text-sm bg-white">
                <option value="">All Statuses</option>
                @foreach(['queued', 'processing', 'accepted', 'sent', 'delivered', 'retrying', 'failed', 'cancelled', 'unknown'] as $st)
                    <option value="{{ $st }}" @selected($selectedStatus === $st)>{{ ucfirst($st) }}</option>
                @endforeach
            </select>

            <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800 cursor-pointer">
                Filter Logs
            </button>

            @if(($searchQuery ?? '') !== '' || $selectedChannel !== '' || $selectedStatus !== '')
                <a href="{{ route('communications.deliveries') }}" class="text-xs font-bold text-[#1E549F] hover:underline">
                    Clear
                </a>
            @endif
        </form>

        @can('notifications.retry_failed')
            @php
                $totalRetryable = ($retryableSmsCount ?? 0) + ($retryableEmailCount ?? 0);
            @endphp
            <div class="flex flex-wrap items-center gap-2">
                <button type="button"
                        onclick="window.pycStartRetryBatch('sms', {{ (int) ($retryableSmsCount ?? 0) }})"
                        @disabled(($retryableSmsCount ?? 0) === 0)
                        data-pyc-retry-btn
                        class="inline-flex items-center gap-1.5 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-bold text-slate-800 hover:bg-slate-50 disabled:opacity-45 disabled:cursor-not-allowed cursor-pointer">
                    <x-pyc-icon name="refresh" />
                    <span>Retry Failed SMS ({{ $retryableSmsCount ?? 0 }})</span>
                </button>

                <button type="button"
                        onclick="window.pycStartRetryBatch('email', {{ (int) ($retryableEmailCount ?? 0) }})"
                        @disabled(($retryableEmailCount ?? 0) === 0)
                        data-pyc-retry-btn
                        class="inline-flex items-center gap-1.5 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-bold text-slate-800 hover:bg-slate-50 disabled:opacity-45 disabled:cursor-not-allowed cursor-pointer">
                    <x-pyc-icon name="refresh" />
                    <span>Retry Failed Emails ({{ $retryableEmailCount ?? 0 }})</span>
                </button>

                <button type="button"
                        onclick="window.pycStartRetryBatch('', {{ (int) $totalRetryable }})"
                        @disabled($totalRetryable === 0)
                        data-pyc-retry-btn
                        class="inline-flex items-center gap-1.5 rounded-xl bg-[#0F2D59] px-3.5 py-2 text-xs font-bold text-white hover:bg-[#13386B] disabled:opacity-45 disabled:cursor-not-allowed cursor-pointer">
                    <x-pyc-icon name="refresh" />
                    <span>Retry All ({{ $totalRetryable }})</span>
                </button>

                <form method="POST"
                      action="{{ route('communications.deliveries.discard-all') }}"
                      data-swal-title="Discard All Failed / Pending?"
                      data-swal-confirm="Discard all {{ $totalRetryable }} failed/retrying/queued delivery(ies)? They will be marked cancelled and removed from the retry queue."
                      data-swal-confirm-text="Yes, Discard All"
                      data-swal-variant="danger">
                    @csrf
                    @if($selectedChannel !== '')
                        <input type="hidden" name="channel" value="{{ $selectedChannel }}">
                    @endif
                    <input type="hidden" name="q" value="{{ $searchQuery ?? '' }}">
                    <button type="submit"
                            @disabled($totalRetryable === 0)
                            class="inline-flex items-center gap-1.5 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2 text-xs font-bold text-rose-700 hover:bg-rose-100 disabled:opacity-45 disabled:cursor-not-allowed cursor-pointer">
                        <x-pyc-icon name="x" class="h-3.5 w-3.5" />
                        <span>Discard Failed ({{ $totalRetryable }})</span>
                    </button>
                </form>
            </div>
        @endcan
    </div>

    <!-- Live Batch Retry Progress Card -->
    <div id="pycRetryProgressCard" class="hidden rounded-2xl border border-sky-200 bg-sky-50/90 p-4 shadow-2xs space-y-2.5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2.5">
                <span id="pycRetrySpinner" class="h-4 w-4 rounded-full border-2 border-[#0F2D59] border-t-transparent animate-spin"></span>
                <p id="pycRetryTitle" class="text-xs font-extrabold text-[#0F2D59]">Retrying deliveries...</p>
            </div>
            <span id="pycRetryPct" class="text-xs font-extrabold text-[#1E549F]">0%</span>
        </div>
        <div class="w-full h-2.5 rounded-full bg-white border border-sky-200 overflow-hidden">
            <div id="pycRetryBar" class="h-full bg-gradient-to-r from-[#0F2D59] to-[#1E549F] transition-all duration-300" style="width: 0%"></div>
        </div>
        <p id="pycRetryStats" class="text-[11px] font-semibold text-slate-600">Preparing batch...</p>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3 text-left font-semibold">ID / Channel</th>
                        <th class="px-5 py-3 text-left font-semibold">Recipient</th>
                        <th class="px-5 py-3 text-left font-semibold">Template / Version</th>
                        <th class="px-5 py-3 text-left font-semibold">Status &amp; Attempts</th>
                        <th class="px-5 py-3 text-left font-semibold">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($deliveries as $delivery)
                        <tr class="align-top">
                            <td class="px-5 py-3.5 whitespace-nowrap text-xs">
                                <p class="font-mono text-slate-500">#{{ $delivery->id }}</p>
                                <span class="px-2 py-0.5 rounded bg-slate-100 font-semibold uppercase text-[10px] text-slate-700">{{ $delivery->channel }}</span>
                            </td>
                            <td class="px-5 py-3.5 text-xs">
                                <p class="font-medium text-slate-900">{{ $delivery->recipient_name ?? 'Recipient' }}</p>
                                <p class="font-mono text-slate-500">{{ $delivery->recipient_address }}</p>
                            </td>
                            <td class="px-5 py-3.5 text-xs">
                                <p class="font-mono font-bold text-[#1E549F]">{{ $delivery->log?->template_code ?? ($delivery->log?->event_name ?? 'custom') }}</p>
                                @if($delivery->templateVersion)
                                    <p class="text-[11px] text-slate-400">Version v{{ $delivery->templateVersion->version_number }}</p>
                                @endif
                                @if(!empty($delivery->rendered_body))
                                    <p class="mt-1 text-[11px] text-slate-600 max-w-xs truncate" title="{{ strip_tags((string) $delivery->rendered_body) }}">
                                        {{ \Illuminate\Support\Str::limit(trim(strip_tags((string) $delivery->rendered_body)), 75) }}
                                    </p>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-xs">
                                @php
                                    $statusDt = ($delivery->delivered_at ?? $delivery->sent_at ?? $delivery->updated_at ?? $delivery->created_at)?->timezone('Africa/Accra');
                                    $statusTimeLabel = $statusDt ? ($statusDt->isToday() ? 'Today, '.$statusDt->format('g:i A') : $statusDt->format('d M Y, g:i A')) : '';
                                @endphp
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="px-2 py-0.5 rounded-full font-semibold text-[11px] {{ in_array($delivery->status, ['sent', 'accepted', 'delivered']) ? 'bg-emerald-50 text-emerald-700' : ($delivery->status === 'failed' ? 'bg-rose-50 text-rose-700' : ($delivery->status === 'cancelled' ? 'bg-slate-100 text-slate-600' : 'bg-amber-50 text-amber-800')) }}">
                                        {{ $delivery->status }}
                                    </span>
                                    @if($statusTimeLabel !== '')
                                        <span class="text-[11px] text-slate-400">{{ $statusTimeLabel }}</span>
                                    @endif
                                </div>
                                <p class="mt-1 text-[11px] text-slate-500">Attempts: {{ $delivery->attempts }}</p>
                                @if($delivery->last_error)
                                    <p class="mt-1 text-[11px] text-rose-600 max-w-xs truncate" title="{{ $delivery->last_error }}">{{ $delivery->last_error }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-xs">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button"
                                            onclick="pycOpenDeliveryPreview(@js([
                                                'id' => $delivery->id,
                                                'channel' => strtoupper((string) $delivery->channel),
                                                'status' => $delivery->status,
                                                'recipient_name' => $delivery->recipient_name ?? 'Recipient',
                                                'recipient_address' => $delivery->recipient_address,
                                                'template' => $delivery->log?->template_code ?? ($delivery->log?->event_name ?? 'custom'),
                                                'subject' => $delivery->rendered_subject ?? '',
                                                'body' => trim(strip_tags((string) ($delivery->rendered_body ?? ''))),
                                                'segments' => $delivery->gsm_segments,
                                                'sent_at' => ($delivery->sent_at ?? $delivery->created_at)?->timezone('Africa/Accra')->format('d M Y, H:i:s'),
                                                'error' => $delivery->last_error ?? '',
                                            ]))"
                                            class="inline-flex items-center gap-1 rounded-lg border border-sky-200 bg-sky-50 px-2.5 py-1.5 text-xs font-bold text-[#0F2D59] hover:bg-sky-100 cursor-pointer">
                                        <x-pyc-icon name="eye" />
                                        <span>Preview</span>
                                    </button>
                                    @if(in_array($delivery->status, ['failed', 'retrying', 'unknown', 'queued']) && auth()->user()->can('notifications.retry_failed'))
                                        <form method="POST"
                                              action="{{ route('communications.deliveries.retry', $delivery) }}"
                                              data-swal-confirm="Retry sending this notification delivery?"
                                              data-swal-title="Retry Notification Delivery"
                                              data-swal-confirm-text="Yes, Retry Now"
                                              data-swal-variant="primary">
                                            @csrf
                                            <button type="submit" class="inline-flex items-center gap-1 rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-800 cursor-pointer">
                                                <x-pyc-icon name="refresh" />
                                                <span>Retry</span>
                                            </button>
                                        </form>
                                        <form method="POST"
                                              action="{{ route('communications.deliveries.discard', $delivery) }}"
                                              data-swal-confirm="Discard this failed/pending notification so it is no longer retried?"
                                              data-swal-title="Discard Notification"
                                              data-swal-confirm-text="Yes, Discard"
                                              data-swal-variant="danger">
                                            @csrf
                                            <button type="submit" class="inline-flex items-center gap-1 rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100 cursor-pointer">
                                                <x-pyc-icon name="x" class="h-3.5 w-3.5" />
                                                <span>Discard</span>
                                            </button>
                                        </form>
                                    @elseif(in_array($delivery->channel, ['sms', 'email']) && (auth()->user()->can('notifications.send') || auth()->user()->can('notifications.retry_failed')))
                                        <form method="POST"
                                              action="{{ route('communications.deliveries.resend', $delivery) }}"
                                              data-swal-confirm="Resend this {{ strtoupper($delivery->channel) }} message to {{ $delivery->recipient_address }}?"
                                              data-swal-title="Resend Notification"
                                              data-swal-confirm-text="Yes, Resend"
                                              data-swal-variant="primary">
                                            @csrf
                                            <button type="submit" class="inline-flex items-center gap-1 rounded-lg bg-[#0F2D59] px-3 py-1.5 text-xs font-semibold text-white hover:bg-[#13386B] cursor-pointer">
                                                <x-pyc-icon name="send" />
                                                <span>Resend</span>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-sm text-slate-400">No delivery records found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-6 py-3 border-t border-slate-100">
            {{ $deliveries->links() }}
        </div>
    </div>

    <!-- Exact Rendered Message Preview Modal -->
    <div id="pycDeliveryPreviewModal"
         class="fixed inset-0 z-[75] hidden items-center justify-center bg-slate-950/60 backdrop-blur-sm p-4"
         onclick="if (event.target === this) window.pycCloseDeliveryPreview()">
        <div class="w-full max-w-lg rounded-3xl bg-white border border-slate-200 shadow-2xl overflow-hidden">
            <div class="bg-[#0F2D59] px-5 py-4 text-white border-b-2 border-[#F5C542] flex items-center justify-between gap-3">
                <div>
                    <p id="pycPrevMeta" class="text-[10px] font-extrabold uppercase tracking-wider text-[#F5C542]"></p>
                    <h3 id="pycPrevRecipient" class="text-sm font-extrabold"></h3>
                </div>
                <button type="button" onclick="window.pycCloseDeliveryPreview()" class="rounded-lg p-1 text-sky-200 hover:bg-white/10 hover:text-white text-lg leading-none cursor-pointer">&times;</button>
            </div>
            <div class="p-5 space-y-3 text-xs">
                <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-500">
                    <span id="pycPrevTemplate" class="font-mono font-bold text-[#1E549F]"></span>
                    <span id="pycPrevTime"></span>
                </div>
                <div id="pycPrevSubjectWrap" class="hidden rounded-xl bg-slate-50 border border-slate-200 px-3.5 py-2">
                    <span class="text-[10px] font-extrabold uppercase text-slate-400 block">Subject</span>
                    <p id="pycPrevSubject" class="font-bold text-slate-900 mt-0.5"></p>
                </div>
                <div class="rounded-2xl bg-slate-50 border border-slate-200 p-4 space-y-1">
                    <span class="text-[10px] font-extrabold uppercase text-slate-400 block">Exact Message Sent / Queued</span>
                    <p id="pycPrevBody" class="text-xs text-slate-800 whitespace-pre-wrap leading-relaxed"></p>
                </div>
                <div id="pycPrevErrorWrap" class="hidden rounded-xl bg-rose-50 border border-rose-200 px-3.5 py-2 text-rose-700">
                    <span class="font-bold">Last Error:</span> <span id="pycPrevError"></span>
                </div>
                <div class="flex justify-end pt-1">
                    <button type="button" onclick="window.pycCloseDeliveryPreview()" class="btn-pyc-primary py-2 px-5 text-xs cursor-pointer">
                        Close
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        window.pycOpenDeliveryPreview = function (d) {
            const modal = document.getElementById('pycDeliveryPreviewModal');
            if (!modal) return;
            document.getElementById('pycPrevMeta').textContent = `#${d.id} • ${d.channel} • ${String(d.status || '').toUpperCase()}${d.segments ? ' • ' + d.segments + ' seg' : ''}`;
            document.getElementById('pycPrevRecipient').textContent = `${d.recipient_name} (${d.recipient_address})`;
            document.getElementById('pycPrevTemplate').textContent = d.template || 'custom';
            document.getElementById('pycPrevTime').textContent = d.sent_at || '';

            const subWrap = document.getElementById('pycPrevSubjectWrap');
            const subEl = document.getElementById('pycPrevSubject');
            if (d.subject) {
                subEl.textContent = d.subject;
                subWrap.classList.remove('hidden');
            } else {
                subWrap.classList.add('hidden');
            }

            document.getElementById('pycPrevBody').textContent = d.body || '(No rendered message body stored)';

            const errWrap = document.getElementById('pycPrevErrorWrap');
            const errEl = document.getElementById('pycPrevError');
            if (d.error) {
                errEl.textContent = d.error;
                errWrap.classList.remove('hidden');
            } else {
                errWrap.classList.add('hidden');
            }

            modal.classList.remove('hidden');
            modal.classList.add('flex');
        };

        window.pycCloseDeliveryPreview = function () {
            const modal = document.getElementById('pycDeliveryPreviewModal');
            if (!modal) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        };

        window.pycStartRetryBatch = async function (channel, total) {
            if (!total || total <= 0) return;
            const label = channel ? channel.toUpperCase() : 'SMS & Email';

            if (window.Swal) {
                const res = await window.Swal.fire({
                    title: `Retry All ${label}?`,
                    text: `Process all ${total} failed/pending ${label} delivery(ies) in live batches now?`,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, Retry All',
                    confirmButtonColor: '#0F2D59',
                });
                if (!res.isConfirmed) return;
            } else if (!confirm(`Process all ${total} failed/pending ${label} delivery(ies) now?`)) {
                return;
            }

            const card = document.getElementById('pycRetryProgressCard');
            const spinner = document.getElementById('pycRetrySpinner');
            const titleEl = document.getElementById('pycRetryTitle');
            const pctEl = document.getElementById('pycRetryPct');
            const barEl = document.getElementById('pycRetryBar');
            const statsEl = document.getElementById('pycRetryStats');

            document.querySelectorAll('[data-pyc-retry-btn]').forEach(b => b.disabled = true);
            card.classList.remove('hidden');
            spinner.classList.remove('hidden');
            titleEl.textContent = `Retrying ${total} ${label} delivery(ies)...`;

            let afterId = 0;
            let totalProcessed = 0;
            let totalSucceeded = 0;
            let totalFailed = 0;

            try {
                while (true) {
                    const res = await fetch(@json(route('communications.deliveries.retry-batch')), {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': @json(csrf_token()),
                        },
                        body: JSON.stringify({
                            channel: channel || null,
                            q: @json($searchQuery ?? ''),
                            after_id: afterId,
                        }),
                    });

                    if (!res.ok) {
                        throw new Error(`HTTP ${res.status}`);
                    }

                    const data = await res.json();
                    totalProcessed += Number(data.processed || 0);
                    totalSucceeded += Number(data.succeeded || 0);
                    totalFailed += Number(data.failed || 0);
                    afterId = Number(data.last_id || afterId);

                    const pct = Math.min(100, Math.round((totalProcessed / Math.max(1, total)) * 100));
                    pctEl.textContent = `${pct}%`;
                    barEl.style.width = `${pct}%`;
                    statsEl.textContent = `Processed ${totalProcessed} of ${total} • ${totalSucceeded} sent/accepted • ${totalFailed} still failing`;

                    if (!data.remaining || data.remaining <= 0 || Number(data.processed || 0) === 0) {
                        break;
                    }
                }

                spinner.classList.add('hidden');
                pctEl.textContent = '100%';
                barEl.style.width = '100%';
                titleEl.textContent = `Completed retrying ${totalProcessed} ${label} delivery(ies). Refreshing...`;
                setTimeout(() => window.location.reload(), 900);
            } catch (err) {
                spinner.classList.add('hidden');
                titleEl.textContent = 'Retry batch interrupted';
                statsEl.textContent = `Processed ${totalProcessed} (${totalSucceeded} sent, ${totalFailed} failing). Error: ${err?.message || 'Network error'}`;
                document.querySelectorAll('[data-pyc-retry-btn]').forEach(b => b.disabled = false);
            }
        };
    </script>
@endcomponent
