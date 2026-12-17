@props([
    'overlay' => false,
    'label' => 'Loading...',
])

@if($overlay)
    <div id="pycGlobalRosaryLoader"
         class="hidden fixed inset-0 z-[70] bg-slate-950/35 backdrop-blur-xs flex items-center justify-center p-4"
         role="status"
         aria-live="polite">
        <div class="rounded-3xl bg-white/95 border border-amber-200/80 shadow-2xl px-7 py-5 flex flex-col items-center gap-2.5">
            <svg class="h-16 w-14 overflow-visible" viewBox="0 0 80 92" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <circle cx="40" cy="36" r="24" stroke="#C9A66B" stroke-width="1.5" stroke-dasharray="2 2"/>
                <line x1="40" y1="60" x2="40" y2="74" stroke="#C9A66B" stroke-width="1.5"/>
                <rect x="38.5" y="73" width="3" height="14" rx="1" fill="#0F2D59"/>
                <rect x="34" y="77" width="12" height="3" rx="1" fill="#0F2D59"/>
                <circle class="pyc-rb pyc-rb-1"  cx="40"   cy="12"   r="3.8"/>
                <circle class="pyc-rb pyc-rb-2"  cx="54.1" cy="16.6" r="3.6"/>
                <circle class="pyc-rb pyc-rb-3"  cx="62.8" cy="28.6" r="3.6"/>
                <circle class="pyc-rb pyc-rb-4"  cx="62.8" cy="43.4" r="3.6"/>
                <circle class="pyc-rb pyc-rb-5"  cx="54.1" cy="55.4" r="3.6"/>
                <circle class="pyc-rb pyc-rb-6"  cx="40"   cy="60"   r="4.2"/>
                <circle class="pyc-rb pyc-rb-7"  cx="25.9" cy="55.4" r="3.6"/>
                <circle class="pyc-rb pyc-rb-8"  cx="17.2" cy="43.4" r="3.6"/>
                <circle class="pyc-rb pyc-rb-9"  cx="17.2" cy="28.6" r="3.6"/>
                <circle class="pyc-rb pyc-rb-10" cx="25.9" cy="16.6" r="3.6"/>
            </svg>
            <p id="pycGlobalRosaryLoaderLabel" class="text-xs font-extrabold tracking-wide text-[#0F2D59]">{{ $label }}</p>
        </div>
    </div>

    <style>
        .pyc-rb { fill: #CBD5E1; transform-box: fill-box; transform-origin: center; animation: pycRosaryBeadPulse 1.4s ease-in-out infinite; }
        .pyc-rb-1 { animation-delay: 0s; }
        .pyc-rb-2 { animation-delay: 0.14s; }
        .pyc-rb-3 { animation-delay: 0.28s; }
        .pyc-rb-4 { animation-delay: 0.42s; }
        .pyc-rb-5 { animation-delay: 0.56s; }
        .pyc-rb-6 { animation-delay: 0.70s; }
        .pyc-rb-7 { animation-delay: 0.84s; }
        .pyc-rb-8 { animation-delay: 0.98s; }
        .pyc-rb-9 { animation-delay: 1.12s; }
        .pyc-rb-10 { animation-delay: 1.26s; }
        @keyframes pycRosaryBeadPulse {
            0%, 100% { fill: #CBD5E1; transform: scale(1); }
            20%, 35% { fill: #F5C542; transform: scale(1.38); }
            50% { fill: #1E549F; transform: scale(1.12); }
        }
    </style>

    <script>
        (function () {
            const el = document.getElementById('pycGlobalRosaryLoader');
            const lbl = document.getElementById('pycGlobalRosaryLoaderLabel');
            if (!el) return;

            window.pycShowRosaryLoader = function (text) {
                if (lbl && text) lbl.textContent = text;
                el.classList.remove('hidden');
            };
            window.pycHideRosaryLoader = function () {
                el.classList.add('hidden');
            };

            document.addEventListener('submit', function (e) {
                const form = e.target;
                if (!(form instanceof HTMLFormElement)) return;
                if (form.target === '_blank' || form.hasAttribute('data-no-loader')) return;
                setTimeout(() => {
                    if (!e.defaultPrevented) {
                        window.pycShowRosaryLoader('Saving & processing...');
                    }
                }, 40);
            });

            document.addEventListener('click', function (e) {
                if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
                const link = e.target instanceof Element ? e.target.closest('a[href]') : null;
                if (!link) return;
                if (link.target === '_blank' || link.hasAttribute('download') || link.hasAttribute('data-no-loader')) return;
                const href = (link.getAttribute('href') || '').trim();
                if (!href || href.startsWith('#') || href.startsWith('mailto:') || href.startsWith('tel:') || href.startsWith('javascript:') || href.startsWith('blob:')) return;
                setTimeout(() => {
                    if (!e.defaultPrevented) {
                        window.pycShowRosaryLoader('Loading page...');
                    }
                }, 60);
            });

            window.addEventListener('pageshow', () => window.pycHideRosaryLoader());
        })();
    </script>
@else
    <div {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5']) }} role="status">
        <svg class="h-8 w-7 overflow-visible shrink-0" viewBox="0 0 80 92" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            <circle cx="40" cy="36" r="24" stroke="#C9A66B" stroke-width="2" stroke-dasharray="2 2"/>
            <rect x="38.5" y="72" width="3" height="14" rx="1" fill="#0F2D59"/>
            <rect x="34" y="76" width="12" height="3" rx="1" fill="#0F2D59"/>
            <circle class="pyc-rb pyc-rb-1"  cx="40"   cy="12"   r="4.2"/>
            <circle class="pyc-rb pyc-rb-2"  cx="54.1" cy="16.6" r="4.0"/>
            <circle class="pyc-rb pyc-rb-3"  cx="62.8" cy="28.6" r="4.0"/>
            <circle class="pyc-rb pyc-rb-4"  cx="62.8" cy="43.4" r="4.0"/>
            <circle class="pyc-rb pyc-rb-5"  cx="54.1" cy="55.4" r="4.0"/>
            <circle class="pyc-rb pyc-rb-6"  cx="40"   cy="60"   r="4.5"/>
            <circle class="pyc-rb pyc-rb-7"  cx="25.9" cy="55.4" r="4.0"/>
            <circle class="pyc-rb pyc-rb-8"  cx="17.2" cy="43.4" r="4.0"/>
            <circle class="pyc-rb pyc-rb-9"  cx="17.2" cy="28.6" r="4.0"/>
            <circle class="pyc-rb pyc-rb-10" cx="25.9" cy="16.6" r="4.0"/>
        </svg>
        @if($label !== '')
            <span class="text-xs font-bold text-[#0F2D59]">{{ $label }}</span>
        @endif
    </div>
@endif
