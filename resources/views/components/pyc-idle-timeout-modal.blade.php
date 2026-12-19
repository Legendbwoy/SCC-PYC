@php
    $sessionMinutes = max(2, (int) config('session.lifetime', 120));
    $configuredIdle = max(1, (int) config('pyc.security.idle_timeout_minutes', 14));
    $idleWarnMinutes = min($configuredIdle, max(1, $sessionMinutes - 1));
    $countdownSeconds = max(15, min(300, (int) config('pyc.security.idle_countdown_seconds', 60)));
@endphp

<div id="pycIdleTimeoutModal"
     class="hidden fixed inset-0 z-[90] bg-slate-950/70 backdrop-blur-xs p-4 flex items-center justify-center"
     role="dialog"
     aria-modal="true"
     aria-labelledby="pycIdleModalTitle">
    <div class="max-w-md w-full bg-white rounded-3xl shadow-2xl overflow-hidden border border-slate-200">
        <div class="bg-[#0B2545] text-white px-6 py-4 flex items-center justify-between border-b-2 border-[#F5C542]">
            <div class="flex items-center gap-2.5">
                <span class="inline-flex h-8 w-8 items-center justify-center rounded-xl bg-[#F5C542]/15 text-[#F5C542]">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>
                    </svg>
                </span>
                <div>
                    <p class="text-[10px] font-extrabold uppercase tracking-wider text-[#F5C542]">Executive Session Security</p>
                    <h3 id="pycIdleModalTitle" class="text-sm font-extrabold">Are You Still There?</h3>
                </div>
            </div>
            <span id="pycIdleCountdownBadge" class="px-2.5 py-1 rounded-full bg-amber-500/20 border border-amber-400/40 font-mono text-xs font-extrabold text-[#F5C542]">
                01:00
            </span>
        </div>

        <div class="p-6 space-y-4 text-xs text-slate-600">
            <p class="leading-relaxed">
                Your officer/admin session has been idle for <strong class="text-slate-900">{{ $idleWarnMinutes }} minute(s)</strong>.
                To protect council records and financial controls, you will be automatically signed out in
                <strong id="pycIdleCountdownText" class="font-mono text-rose-600">60s</strong>.
            </p>

            <div class="w-full h-1.5 rounded-full bg-slate-100 overflow-hidden">
                <div id="pycIdleProgressBar" class="h-full bg-[#0F2D59] transition-all duration-1000 ease-linear" style="width: 100%;"></div>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-2 pt-2">
                <form id="pycIdleLogoutForm" method="POST" action="{{ route('logout') }}" class="inline">
                    @csrf
                    <button type="submit" class="px-4 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 font-bold text-slate-700 cursor-pointer transition">
                        Sign Out Now
                    </button>
                </form>
                <button type="button" id="pycIdleStayBtn" class="btn-pyc-primary py-2 px-5 text-xs">
                    Stay Signed In
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        const IDLE_LIMIT_MS = {{ $idleWarnMinutes * 60 * 1000 }};
        const WARN_SECONDS = {{ $countdownSeconds }};

        const modal = document.getElementById('pycIdleTimeoutModal');
        const badge = document.getElementById('pycIdleCountdownBadge');
        const textEl = document.getElementById('pycIdleCountdownText');
        const barEl = document.getElementById('pycIdleProgressBar');
        const stayBtn = document.getElementById('pycIdleStayBtn');
        const logoutForm = document.getElementById('pycIdleLogoutForm');
        if (!modal || !stayBtn || !logoutForm) return;

        let lastActivityAt = Date.now();
        let warnTimer = null;
        let countdownTimer = null;
        let remaining = WARN_SECONDS;
        let isWarningOpen = false;

        function formatMMSS(sec) {
            const m = Math.floor(sec / 60);
            const s = sec % 60;
            return String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
        }

        function renderCountdown() {
            if (badge) badge.textContent = formatMMSS(remaining);
            if (textEl) textEl.textContent = remaining + 's';
            if (barEl) barEl.style.width = Math.max(0, Math.round((remaining / WARN_SECONDS) * 100)) + '%';
        }

        function openWarning() {
            if (isWarningOpen) return;
            isWarningOpen = true;
            remaining = WARN_SECONDS;
            renderCountdown();
            modal.classList.remove('hidden');

            countdownTimer = setInterval(function () {
                remaining--;
                renderCountdown();
                if (remaining <= 0) {
                    clearInterval(countdownTimer);
                    countdownTimer = null;
                    logoutForm.submit();
                }
            }, 1000);
        }

        function scheduleWarning() {
            if (warnTimer) clearTimeout(warnTimer);
            warnTimer = setTimeout(openWarning, IDLE_LIMIT_MS);
        }

        function resetIdle() {
            if (isWarningOpen) return;
            const now = Date.now();
            if (now - lastActivityAt < 1000) return;
            lastActivityAt = now;
            scheduleWarning();
        }

        stayBtn.addEventListener('click', function () {
            if (countdownTimer) {
                clearInterval(countdownTimer);
                countdownTimer = null;
            }
            isWarningOpen = false;
            modal.classList.add('hidden');
            lastActivityAt = Date.now();
            scheduleWarning();

            // Lightweight keep-alive ping to refresh server session cookie
            fetch('{{ route('dashboard') }}', { method: 'HEAD', credentials: 'same-origin' }).catch(function () {});
        });

        ['mousemove', 'mousedown', 'keydown', 'scroll', 'touchstart'].forEach(function (evt) {
            window.addEventListener(evt, resetIdle, { passive: true });
        });

        scheduleWarning();
    })();
</script>
