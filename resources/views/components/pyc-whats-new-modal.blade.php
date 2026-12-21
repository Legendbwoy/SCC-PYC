@php
    $rollout = \App\Support\Shared\SystemRolloutsCatalog::latest();
    $rolloutAlreadyDismissed = auth()->check() && (auth()->user()?->seen_rollout_version === $rollout['version']);
@endphp

@if(! $rolloutAlreadyDismissed)
<div id="pycWhatsNewModal"
     class="fixed inset-0 z-[70] hidden items-center justify-center bg-slate-950/60 backdrop-blur-sm p-3 sm:p-5 overflow-y-auto"
     role="dialog"
     aria-modal="true"
     aria-labelledby="pycWhatsNewTitle">
    <div class="w-full max-w-2xl max-h-[88vh] flex flex-col rounded-3xl bg-white/95 backdrop-blur-xl border border-white/80 shadow-2xl overflow-hidden my-auto">
        <div class="shrink-0 bg-gradient-to-r from-[#081F3F] via-[#0F2D59] to-[#1E549F] px-5 sm:px-6 py-4 sm:py-5 text-white border-b-2 border-[#F5C542] flex items-start justify-between gap-3">
            <div>
                <div class="flex items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full bg-[#F5C542] text-[#081F3F] text-[10px] font-extrabold uppercase tracking-wider">
                        New Rollout &bull; v{{ $rollout['version'] }}
                    </span>
                    <span class="text-[11px] text-sky-200">{{ $rollout['released_at'] }}</span>
                </div>
                <h2 id="pycWhatsNewTitle" class="mt-2 text-lg font-extrabold tracking-tight">{{ $rollout['title'] }}</h2>
                <p class="mt-0.5 text-xs text-sky-100/90">{{ $rollout['subtitle'] }}</p>
            </div>
            <button type="button" onclick="window.pycDismissWhatsNew()" class="rounded-xl p-1.5 text-sky-200 hover:bg-white/10 hover:text-white cursor-pointer" aria-label="Close What's New">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <div class="flex-1 min-h-0 p-4 sm:p-6 overflow-y-auto space-y-3 overscroll-contain">
            @foreach($rollout['items'] as $item)
                <div class="rounded-2xl border border-slate-200/80 bg-slate-50/70 p-3.5 flex items-start justify-between gap-3">
                    <div class="min-w-0 space-y-1">
                        <div class="flex items-center gap-2">
                            <span class="px-2 py-0.5 rounded-full bg-sky-100 text-[#0F2D59] text-[10px] font-extrabold uppercase">
                                {{ $item['badge'] }}
                            </span>
                            <h3 class="text-xs sm:text-sm font-extrabold text-[#0B2545]">{{ $item['title'] }}</h3>
                        </div>
                        <p class="text-xs text-slate-600 leading-relaxed">{{ $item['description'] }}</p>
                    </div>
                    @if(!empty($item['url']))
                        <a href="{{ url($item['url']) }}"
                           onclick="window.pycMarkWhatsNewSeen()"
                           class="shrink-0 px-2.5 py-1 rounded-lg bg-[#0F2D59] text-white text-[10px] font-bold hover:bg-[#16407B]">
                            Explore
                        </a>
                    @endif
                </div>
            @endforeach
        </div>

        <div class="shrink-0 px-5 sm:px-6 py-3.5 sm:py-4 border-t border-slate-100 bg-slate-50/80 flex items-center justify-between gap-3">
            <span class="text-[11px] text-slate-400">St. Cecilia Church Youth Council</span>
            <button type="button" onclick="window.pycDismissWhatsNew()" class="btn-pyc-primary py-2 px-5 text-xs">
                Got It, Let&apos;s Go!
            </button>
        </div>
    </div>
</div>

<script>
    (function () {
        const VERSION = @json($rollout['version']);
        const STORAGE_KEY = 'pyc-whats-new-seen-version';
        const modal = document.getElementById('pycWhatsNewModal');

        window.pycMarkWhatsNewSeen = function () {
            try { localStorage.setItem(STORAGE_KEY, VERSION); } catch (_) {}
            @auth
                try {
                    fetch(@json(route('member.rollouts.dismiss')), {
                        method: 'POST',
                        keepalive: true,
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': @json(csrf_token()),
                        },
                        body: JSON.stringify({ version: VERSION }),
                    }).catch(function () {});
                } catch (_) {}
            @endauth
        };

        window.pycDismissWhatsNew = function () {
            window.pycMarkWhatsNewSeen();
            if (modal) {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }
        };

        function maybeShowWhatsNew() {
            if (!modal) return;
            try {
                if (localStorage.getItem(STORAGE_KEY) === VERSION) return;
            } catch (_) {}

            const birthdayModal = document.getElementById('pycBirthdayModal');
            if (birthdayModal && !birthdayModal.classList.contains('hidden')) {
                return;
            }
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => setTimeout(maybeShowWhatsNew, 450));
        } else {
            setTimeout(maybeShowWhatsNew, 450);
        }
    })();
</script>
@endif
