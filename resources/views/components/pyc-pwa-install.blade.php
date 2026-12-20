<!-- PWA Install Prompt & iOS Guided Installer -->
<div id="pycIosInstallBanner"
     class="hidden fixed bottom-20 inset-x-3 sm:left-auto sm:right-5 sm:bottom-5 sm:w-80 z-40 rounded-2xl bg-[#0B2545]/95 backdrop-blur-xl text-white border border-[#F5C542]/60 p-3.5 shadow-2xl">
    <div class="flex items-start justify-between gap-2.5">
        <div class="flex items-center gap-2.5 min-w-0">
            <img src="/images/cyc-app-icon-192.png" alt="CYC App" class="h-9 w-9 rounded-xl bg-white p-0.5 shrink-0">
            <div class="min-w-0">
                <p class="text-xs font-extrabold text-[#F5C542] truncate">Install CYC App</p>
                <p class="text-[11px] text-sky-100/90 leading-snug">Add to your Home Screen for quick access.</p>
            </div>
        </div>
        <button type="button" onclick="window.pycDismissPwaBanner()" class="text-sky-200 hover:text-white text-sm leading-none p-1 cursor-pointer" aria-label="Dismiss">&times;</button>
    </div>
    <div class="mt-2.5 flex items-center justify-end gap-2">
        <button type="button" onclick="window.pycTriggerPwaInstall()"
                class="w-full py-1.5 px-3 rounded-xl bg-[#F5C542] text-[#081F3F] text-xs font-extrabold hover:bg-[#eab626] transition cursor-pointer">
            Install Now
        </button>
    </div>
</div>

<script>
    (function () {
        if ('serviceWorker' in navigator) {
            let refreshing = false;
            const hadController = !!navigator.serviceWorker.controller;
            navigator.serviceWorker.addEventListener('controllerchange', function () {
                if (refreshing || !hadController) return;
                refreshing = true;
                window.location.reload();
            });

            navigator.serviceWorker.register('/sw.js', { updateViaCache: 'none' })
                .then(function (reg) {
                    reg.update().catch(function () {});
                    document.addEventListener('visibilitychange', function () {
                        if (!document.hidden) {
                            reg.update().catch(function () {});
                        }
                    });
                })
                .catch(function () {});
        }
        let deferredPwaPrompt = null;
        const sidebarBtn = document.getElementById('pycPwaInstallBtn');
        const banner = document.getElementById('pycIosInstallBanner');

        const isIos = /iphone|ipad|ipod/i.test(navigator.userAgent || '')
            || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
        const isStandalone = window.matchMedia?.('(display-mode: standalone)')?.matches
            || window.navigator.standalone === true;

        const showInstallTargets = function () {
            if (isStandalone) return;
            if (sidebarBtn) sidebarBtn.classList.remove('hidden');
            try {
                if (banner && !sessionStorage.getItem('pyc-pwa-banner-dismissed')) {
                    banner.classList.remove('hidden');
                }
            } catch (_) {}
        };

        window.pycDismissPwaBanner = function () {
            if (banner) banner.classList.add('hidden');
            try { sessionStorage.setItem('pyc-pwa-banner-dismissed', '1'); } catch (_) {}
        };

        window.pycTriggerPwaInstall = async function () {
            if (deferredPwaPrompt) {
                deferredPwaPrompt.prompt();
                await deferredPwaPrompt.userChoice;
                deferredPwaPrompt = null;
                if (sidebarBtn) sidebarBtn.classList.add('hidden');
                if (banner) banner.classList.add('hidden');
                return;
            }

            if (isIos) {
                const isSafari = /safari/i.test(navigator.userAgent || '') && !/crios|fxios|edgios/i.test(navigator.userAgent || '');
                const html = `
                    <div class="text-left space-y-2.5 text-xs text-slate-700">
                        <p class="text-slate-600">Apple iOS installs web apps in 2 quick taps${isSafari ? '' : ' (Safari or Chrome 16.4+)'}:</p>
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 space-y-2">
                            <p><strong>1.</strong> Tap the <strong>Share</strong> button <span class="inline-block px-1.5 py-0.5 rounded bg-sky-100 text-[#0F2D59] font-extrabold">&#8593;</span> at the bottom or top bar of your browser.</p>
                            <p><strong>2.</strong> Scroll down and tap <strong>Add to Home Screen</strong> <span class="inline-block px-1.5 py-0.5 rounded bg-amber-100 text-amber-900 font-extrabold">+</span>, then tap <strong>Add</strong>.</p>
                        </div>
                    </div>
                `;
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        title: 'Install CYC App on iPhone / iPad',
                        html: html,
                        confirmButtonText: 'Got It',
                        confirmButtonColor: '#0F2D59',
                    });
                }
            }
        };

        window.addEventListener('beforeinstallprompt', function (e) {
            e.preventDefault();
            deferredPwaPrompt = e;
            showInstallTargets();
        });

        if (isIos && !isStandalone) {
            showInstallTargets();
        }

        if (sidebarBtn) {
            sidebarBtn.addEventListener('click', window.pycTriggerPwaInstall);
        }
    })();
</script>
