<!-- PWA Install Modal (Centered) -->
<div id="pycIosInstallBanner"
     class="fixed inset-0 z-[75] hidden items-center justify-center bg-slate-950/60 backdrop-blur-sm p-4"
     role="dialog"
     aria-modal="true"
     aria-labelledby="pycInstallModalTitle">
    <div class="w-full max-w-sm rounded-3xl bg-[#0B2545]/95 backdrop-blur-xl text-white border-2 border-[#F5C542]/70 p-5 shadow-2xl space-y-4">
        <div class="flex items-start justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <img src="/images/cyc-app-icon-192.png" alt="CYC App" class="h-12 w-12 rounded-2xl bg-white p-0.5 shadow-md shrink-0">
                <div class="min-w-0">
                    <p id="pycInstallModalTitle" class="text-sm font-extrabold text-[#F5C542]">Install CYC App</p>
                    <p class="text-xs text-sky-100/90 leading-snug mt-0.5">Install on your device for a full-screen mobile app experience.</p>
                </div>
            </div>
            <button type="button" onclick="window.pycDismissPwaBanner()" class="rounded-xl p-1 text-sky-200 hover:bg-white/10 hover:text-white text-base leading-none cursor-pointer" aria-label="Dismiss">&times;</button>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" onclick="window.pycDismissPwaBanner()"
                    class="flex-1 py-2 px-3 rounded-xl border border-white/20 bg-white/10 text-xs font-bold text-sky-100 hover:bg-white/15 transition cursor-pointer">
                Later
            </button>
            <button type="button" onclick="window.pycTriggerPwaInstall()"
                    class="flex-1 py-2 px-3 rounded-xl bg-[#F5C542] text-[#081F3F] text-xs font-extrabold hover:bg-[#eab626] transition cursor-pointer">
                Install Now
            </button>
        </div>
    </div>
</div>

<script>
    (function () {
        if ('serviceWorker' in navigator) {
            let refreshing = false;
            const hadController = !!navigator.serviceWorker.controller;
            navigator.serviceWorker.addEventListener('controllerchange', function () {
                if (refreshing || !hadController) return;
                const santaModal = document.getElementById('pycSecretSantaModal');
                const santaOpen = santaModal && !santaModal.classList.contains('hidden');
                const activeTag = (document.activeElement?.tagName || '').toUpperCase();
                const isTyping = activeTag === 'INPUT' || activeTag === 'TEXTAREA' || activeTag === 'SELECT';
                if (santaOpen || isTyping) {
                    return;
                }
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
                    const whatsNew = document.getElementById('pycWhatsNewModal');
                    const birthday = document.getElementById('pycBirthdayModal');
                    if ((!whatsNew || whatsNew.classList.contains('hidden')) && (!birthday || birthday.classList.contains('hidden'))) {
                        banner.classList.remove('hidden');
                        banner.classList.add('flex');
                    }
                }
            } catch (_) {}
        };

        window.pycDismissPwaBanner = function () {
            if (banner) {
                banner.classList.add('hidden');
                banner.classList.remove('flex');
            }
            try { sessionStorage.setItem('pyc-pwa-banner-dismissed', '1'); } catch (_) {}
        };

        window.pycTriggerPwaInstall = async function () {
            if (deferredPwaPrompt) {
                deferredPwaPrompt.prompt();
                await deferredPwaPrompt.userChoice;
                deferredPwaPrompt = null;
                if (sidebarBtn) sidebarBtn.classList.add('hidden');
                window.pycDismissPwaBanner();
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
