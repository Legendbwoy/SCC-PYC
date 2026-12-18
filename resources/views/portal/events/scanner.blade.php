@component('layouts.app', [
    'title' => 'Event QR Check-In',
    'heading' => 'Event QR Check-In Scanner',
    'subheading' => 'Scan attendee QR passes or enter member numbers to log event attendance in real time.',
])
    @slot('headerActions')
        @if(auth()->user()->canAccessEventsAdmin())
            <a href="{{ route('events.index') }}" class="btn-pyc-outline py-2 px-4 text-xs">
                &larr; Events Management
            </a>
        @endif
    @endslot

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Left: Scanner & Manual Check-In -->
        <div class="lg:col-span-5 space-y-5">
            <div class="pyc-card overflow-hidden">
                <div class="pyc-card-header bg-[#0B2545] text-white border-b-2 border-[#F5C542]">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-[#F5C542]">Live Gate Check-In</p>
                        <h2 class="text-sm font-extrabold">Scan QR Pass or Enter Code</h2>
                    </div>
                </div>

                <div class="p-5 space-y-4">
                    <div>
                        <label for="pycScannerEventId" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Target Event
                        </label>
                        <select id="pycScannerEventId" class="pyc-input text-xs w-full">
                            <option value="">Auto-detect from QR Pass (PASS-...)</option>
                            @foreach($events as $ev)
                                <option value="{{ $ev->id }}" @selected($selectedEvent && $selectedEvent->id === $ev->id)>
                                    {{ $ev->title }} ({{ $ev->starts_at?->timezone('Africa/Accra')->format('d M Y') }}) — {{ $ev->attended_count }}/{{ $ev->registered_count }} checked in
                                </option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-[11px] text-slate-500">
                            Leave on <strong>Auto-detect</strong> for any <code class="font-mono">PASS-...</code> QR code, or select an event to also accept Member Numbers. Check-in opens <strong>{{ $preEventCheckinMinutes ?? 60 }} minute(s)</strong> before event start.
                        </p>
                    </div>

                    <form id="pycScannerForm" class="space-y-2.5">
                        @csrf
                        <label for="pycScannerCode" class="block text-xs font-bold text-slate-700">
                            QR Pass Code or Member Number
                        </label>
                        <div class="flex gap-2">
                            <input type="text"
                                   id="pycScannerCode"
                                   name="code"
                                   required
                                   autofocus
                                   autocomplete="off"
                                   placeholder="PASS-1-12-ABCD1234 or CYC-2026-0001"
                                   class="pyc-input py-2.5 text-xs flex-1 font-mono">
                            <button type="submit" id="pycScannerSubmitBtn" class="btn-pyc-primary py-2.5 px-4 text-xs shrink-0">
                                Log Check-In
                            </button>
                        </div>
                    </form>

                    <div class="pt-1 flex items-center justify-between gap-2">
                        <button type="button" id="pycCamToggleBtn" onclick="pycToggleGeneralQrScanner()" class="btn-pyc-outline py-2 px-3.5 text-xs w-full justify-center">
                            Start Camera QR Scanner
                        </button>
                    </div>

                    <div id="pycGeneralQrWrap" class="hidden rounded-xl border border-slate-200 bg-slate-950 p-3 space-y-2">
                        <video id="pycGeneralQrVideo" autoplay playsinline class="w-full max-h-64 rounded-lg object-cover"></video>
                        <div class="flex items-center justify-between text-[11px] text-sky-100">
                            <span id="pycGeneralQrStatus">Point camera at attendee’s QR Pass...</span>
                            <button type="button" onclick="pycStopGeneralQrScanner()" class="font-bold text-rose-300 hover:underline cursor-pointer">
                                Stop Camera
                            </button>
                        </div>
                    </div>

                    <!-- Live Feedback Banner -->
                    <div id="pycScanResultBanner" class="hidden rounded-xl border p-3.5 text-xs space-y-1">
                        <p id="pycScanResultTitle" class="font-extrabold text-sm"></p>
                        <p id="pycScanResultMeta" class="text-[11px] opacity-90"></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right: Recent Check-In Log -->
        <div class="lg:col-span-7">
            <div class="pyc-card overflow-hidden">
                <div class="pyc-card-header flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-sm font-extrabold text-slate-900">Recent Check-In Log</h2>
                        <p class="text-xs text-slate-500">Latest attendees checked in across church youth events.</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <a id="pycScannerExportBtn"
                           href="{{ route('events.scanner.export', $selectedEvent ? ['event_id' => $selectedEvent->id] : []) }}"
                           class="btn-pyc-outline py-1.5 px-3 text-[11px]">
                            Export CSV
                        </a>
                        <span id="pycSessionScanCount" class="inline-flex items-center px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[11px] font-bold">
                            {{ $recentCheckIns->count() }} logged
                        </span>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200/80 text-xs">
                        <thead class="pyc-thead uppercase text-slate-500">
                            <tr>
                                <th class="px-4 py-3 text-left font-bold">Attendee</th>
                                <th class="px-4 py-3 text-left font-bold">Event</th>
                                <th class="px-4 py-3 text-left font-bold">Pass Code</th>
                                <th class="px-4 py-3 text-left font-bold">Checked In</th>
                                <th class="px-4 py-3 text-left font-bold">Logged By</th>
                            </tr>
                        </thead>
                        <tbody id="pycCheckInLogBody" class="divide-y divide-slate-100">
                            @forelse($recentCheckIns as $reg)
                                <tr>
                                    <td class="px-4 py-3">
                                        <p class="font-bold text-slate-900">{{ $reg->member?->fullName() ?? 'Participant' }}</p>
                                        <p class="text-[11px] text-slate-500 font-mono">{{ $reg->member?->member_number ?? '—' }}</p>
                                    </td>
                                    <td class="px-4 py-3 text-slate-700 font-medium">
                                        {{ $reg->event?->title ?? 'Event' }}
                                    </td>
                                    <td class="px-4 py-3 font-mono text-[11px] text-slate-600">
                                        {{ $reg->passCode() }}
                                    </td>
                                    <td class="px-4 py-3 text-slate-600 whitespace-nowrap">
                                        {{ $reg->attended_at?->timezone('Africa/Accra')->format('d M Y, H:i') }}
                                    </td>
                                    <td class="px-4 py-3 text-slate-600">
                                        {{ $reg->recorder?->name ?? 'Officer' }}
                                    </td>
                                </tr>
                            @empty
                                <tr id="pycCheckInEmptyRow">
                                    <td colspan="5" class="px-4 py-8 text-center text-slate-500">
                                        No attendees checked in yet. Scan a QR pass or enter a code to begin.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script>
        (function () {
            const form = document.getElementById('pycScannerForm');
            const codeInput = document.getElementById('pycScannerCode');
            const eventSelect = document.getElementById('pycScannerEventId');
            const banner = document.getElementById('pycScanResultBanner');
            const bannerTitle = document.getElementById('pycScanResultTitle');
            const bannerMeta = document.getElementById('pycScanResultMeta');
            const logBody = document.getElementById('pycCheckInLogBody');
            const emptyRow = document.getElementById('pycCheckInEmptyRow');
            const csrfToken = form.querySelector('input[name="_token"]').value;

            let stream = null;
            let scanning = false;
            let lastScannedCode = '';
            let lastScannedAt = 0;
            let submitting = false;

            function playBeep(success) {
                try {
                    const ctx = new (window.AudioContext || window.webkitAudioContext)();
                    const osc = ctx.createOscillator();
                    const gain = ctx.createGain();
                    osc.type = 'sine';
                    osc.frequency.value = success ? 880 : 280;
                    gain.gain.value = 0.08;
                    osc.connect(gain);
                    gain.connect(ctx.destination);
                    osc.start();
                    osc.stop(ctx.currentTime + (success ? 0.14 : 0.25));
                } catch (_) {}
            }

            function showBanner(type, title, meta) {
                banner.classList.remove('hidden', 'bg-emerald-50', 'border-emerald-200', 'text-emerald-900', 'bg-amber-50', 'border-amber-200', 'text-amber-900', 'bg-rose-50', 'border-rose-200', 'text-rose-900');
                if (type === 'success') {
                    banner.classList.add('bg-emerald-50', 'border-emerald-200', 'text-emerald-900');
                } else if (type === 'warning') {
                    banner.classList.add('bg-amber-50', 'border-amber-200', 'text-amber-900');
                } else {
                    banner.classList.add('bg-rose-50', 'border-rose-200', 'text-rose-900');
                }
                bannerTitle.textContent = title;
                bannerMeta.textContent = meta || '';
            }

            function escapeHtml(str) {
                return String(str ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            }

            function prependLogRow(data) {
                if (emptyRow) emptyRow.remove();
                const tr = document.createElement('tr');
                tr.className = 'bg-emerald-50/40';
                tr.innerHTML = `
                    <td class="px-4 py-3">
                        <p class="font-bold text-slate-900">${escapeHtml(data.member)}</p>
                        <p class="text-[11px] text-slate-500 font-mono">${escapeHtml(data.member_number)}</p>
                    </td>
                    <td class="px-4 py-3 text-slate-700 font-medium">${escapeHtml(data.event_title)}</td>
                    <td class="px-4 py-3 font-mono text-[11px] text-slate-600">${escapeHtml(data.pass_code)}</td>
                    <td class="px-4 py-3 text-slate-600 whitespace-nowrap">${escapeHtml(data.attended_at)}</td>
                    <td class="px-4 py-3 text-slate-600">${escapeHtml(data.recorded_by)}</td>
                `;
                logBody.prepend(tr);
            }

            async function submitCheckIn(rawCode) {
                const code = (rawCode || '').trim();
                if (!code || submitting) return;
                submitting = true;

                try {
                    const res = await fetch(@json(route('events.scanner.check-in')), {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: JSON.stringify({
                            code: code,
                            event_id: eventSelect.value ? Number(eventSelect.value) : null,
                        }),
                    });

                    const data = await res.json();

                    if (!res.ok || !data.ok) {
                        playBeep(false);
                        showBanner('error', data.message || 'Check-in failed.', 'Verify the QR pass or selected event.');
                    } else if (data.already_checked_in) {
                        playBeep(true);
                        showBanner('warning', data.message, `${data.event_title} • Checked in at ${data.attended_at} by ${data.recorded_by}`);
                    } else {
                        playBeep(true);
                        showBanner('success', data.message, `${data.event_title} • ${data.society} • Logged at ${data.attended_at}`);
                        prependLogRow(data);
                    }
                } catch (_) {
                    playBeep(false);
                    showBanner('error', 'Network error while logging check-in.', 'Please check your connection and try again.');
                } finally {
                    submitting = false;
                    codeInput.value = '';
                    codeInput.focus();
                }
            }

            form.addEventListener('submit', function (e) {
                e.preventDefault();
                submitCheckIn(codeInput.value);
            });

            const exportBtn = document.getElementById('pycScannerExportBtn');
            const baseExportUrl = @json(route('events.scanner.export'));
            eventSelect.addEventListener('change', function () {
                if (exportBtn) {
                    exportBtn.href = eventSelect.value ? `${baseExportUrl}?event_id=${encodeURIComponent(eventSelect.value)}` : baseExportUrl;
                }
            });

            window.pycStopGeneralQrScanner = function () {
                scanning = false;
                if (stream) {
                    stream.getTracks().forEach(t => t.stop());
                    stream = null;
                }
                document.getElementById('pycGeneralQrWrap').classList.add('hidden');
                document.getElementById('pycCamToggleBtn').textContent = 'Start Camera QR Scanner';
            };

            window.pycToggleGeneralQrScanner = async function () {
                const wrap = document.getElementById('pycGeneralQrWrap');
                if (!wrap.classList.contains('hidden')) {
                    pycStopGeneralQrScanner();
                    return;
                }
                if (!navigator.mediaDevices?.getUserMedia || (!('BarcodeDetector' in window) && typeof window.jsQR !== 'function')) {
                    window.Swal?.fire({
                        icon: 'warning',
                        title: 'Camera QR Unsupported',
                        text: 'Camera access is unavailable in this browser. You can still type or USB-scan the Pass Code above.',
                    });
                    return;
                }
                try {
                    stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
                    const video = document.getElementById('pycGeneralQrVideo');
                    video.srcObject = stream;
                    wrap.classList.remove('hidden');
                    document.getElementById('pycCamToggleBtn').textContent = 'Stop Camera QR Scanner';
                    scanning = true;

                    const useNative = 'BarcodeDetector' in window;
                    const detector = useNative ? new BarcodeDetector({ formats: ['qr_code'] }) : null;
                    const canvas = !useNative ? document.createElement('canvas') : null;
                    const ctx = canvas ? canvas.getContext('2d', { willReadFrequently: true }) : null;

                    const tick = async () => {
                        if (!scanning) return;
                        try {
                            let rawVal = '';
                            if (detector) {
                                const codes = await detector.detect(video);
                                if (codes.length > 0 && codes[0].rawValue) {
                                    rawVal = codes[0].rawValue.trim();
                                }
                            } else if (canvas && ctx && video.readyState === video.HAVE_ENOUGH_DATA) {
                                canvas.width = video.videoWidth;
                                canvas.height = video.videoHeight;
                                ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
                                const imgData = ctx.getImageData(0, 0, canvas.width, canvas.height);
                                const decoded = window.jsQR(imgData.data, imgData.width, imgData.height, { inversionAttempts: 'dontInvert' });
                                if (decoded && decoded.data) {
                                    rawVal = decoded.data.trim();
                                }
                            }

                            if (rawVal) {
                                const now = Date.now();
                                if (rawVal !== lastScannedCode || (now - lastScannedAt) > 2500) {
                                    lastScannedCode = rawVal;
                                    lastScannedAt = now;
                                    codeInput.value = rawVal;
                                    await submitCheckIn(rawVal);
                                }
                            }
                        } catch (_) {}
                        requestAnimationFrame(tick);
                    };
                    requestAnimationFrame(tick);
                } catch (_) {
                    window.Swal?.fire({
                        icon: 'error',
                        title: 'Camera Access Blocked',
                        text: 'Unable to access camera. Please allow camera permission or enter the Pass Code manually.',
                    });
                }
            };
        })();
    </script>
@endcomponent
