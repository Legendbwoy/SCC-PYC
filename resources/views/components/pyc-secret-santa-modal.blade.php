@php
    $santaIsGuest = auth()->guest();
    $santaIsOfficer = auth()->user()?->isExecutiveOfficer() ?? false;
    $santaUserPhone = auth()->user()?->phone ?? '';
    $santaUserName = auth()->user()?->name ?? '';
    $santaEnabled = \App\Models\SecretSantaEntry::isEnabled();
    $santaVotingOpen = \App\Models\SecretSantaEntry::isVotingOpen();
    $santaReceiptOpen = \App\Models\SecretSantaEntry::isReceiptDay();
    $santaClosesLabel = \App\Models\SecretSantaEntry::votingClosesAt()->format('D, M j (g:i A)');
@endphp

@if($santaEnabled || $santaIsOfficer)

<style>
    @keyframes pycSnowFall {
        0% { transform: translateY(-10px) rotate(0deg); opacity: 0; }
        20% { opacity: 0.85; }
        100% { transform: translateY(110px) rotate(180deg); opacity: 0; }
    }
    @keyframes pycSantaRevealFlip {
        0% { transform: perspective(900px) rotateY(90deg) scale(0.88); opacity: 0.3; }
        60% { transform: perspective(900px) rotateY(-10deg) scale(1.04); opacity: 1; }
        100% { transform: perspective(900px) rotateY(0deg) scale(1); opacity: 1; }
    }
    .pyc-snow {
        position: absolute;
        top: 0;
        color: rgba(255, 255, 255, 0.75);
        font-size: 12px;
        pointer-events: none;
        animation: pycSnowFall 4.5s linear infinite;
    }
    .pyc-santa-reveal {
        animation: pycSantaRevealFlip 0.75s cubic-bezier(0.22, 1, 0.36, 1) forwards;
        transform-style: preserve-3d;
    }
    @keyframes pycSantaFloat {
        0%, 100% { transform: translateY(-50%) scale(1); }
        50% { transform: translateY(calc(-50% - 5px)) scale(1.04); }
    }
    .pyc-santa-float {
        animation: pycSantaFloat 3.2s ease-in-out infinite;
    }
</style>

<!-- Floating Middle-Left Santa Image Trigger -->
@if($santaEnabled)
<button type="button"
        id="pycSecretSantaFab"
        onclick="window.pycOpenSecretSanta()"
        title="Open CYC Secret Santa"
        aria-label="Open CYC Secret Santa"
        class="pyc-santa-float fixed left-2 sm:left-3 top-1/2 z-40 flex flex-col items-center gap-1 group cursor-pointer focus:outline-none">
    <span class="relative h-14 w-14 sm:h-16 sm:w-16 rounded-full border-2 border-[#F5C542] shadow-2xl overflow-hidden flex items-center justify-center group-hover:scale-110 transition"
          style="background: linear-gradient(145deg, #7F1D1D 0%, #B91C1C 55%, #14532D 100%);">
        <!-- Crisp Vector Santa Claus Illustration -->
        <svg viewBox="0 0 64 64" class="h-12 w-12 sm:h-14 sm:w-14" aria-hidden="true">
            <path d="M16 26 C18 11, 38 7, 48 18 L52 24 L14 26 Z" fill="#DC2626"/>
            <circle cx="51" cy="21" r="4.5" fill="#FFFFFF"/>
            <rect x="13" y="23" width="38" height="6" rx="3" fill="#FFFFFF"/>
            <circle cx="32" cy="35" r="12" fill="#FDE6D2"/>
            <circle cx="27.5" cy="33" r="1.8" fill="#1E293B"/>
            <circle cx="36.5" cy="33" r="1.8" fill="#1E293B"/>
            <circle cx="24.5" cy="36.5" r="2.2" fill="#FCA5A5" opacity="0.8"/>
            <circle cx="39.5" cy="36.5" r="2.2" fill="#FCA5A5" opacity="0.8"/>
            <path d="M19 36 C19 50, 26 57, 32 57 C38 57, 45 50, 45 36 C41 40, 36 41, 32 41 C28 41, 23 40, 19 36 Z" fill="#FFFFFF"/>
            <path d="M23 38 C26 36, 30 37, 32 39 C34 37, 38 36, 41 38 C39 41, 35 42, 32 40 C29 42, 25 41, 23 38 Z" fill="#F8FAFC"/>
            <circle cx="32" cy="36" r="2.5" fill="#F87171"/>
        </svg>
    </span>
    <span style="background: linear-gradient(135deg, #991B1B 0%, #14532D 100%);"
          class="px-2 py-0.5 rounded-full border border-[#F5C542] text-[10px] font-extrabold text-[#F5C542] shadow-md whitespace-nowrap">
        Secret Santa
    </span>
</button>
@endif

<!-- Christmas Secret Santa Modal -->
<div id="pycSecretSantaModal"
     class="fixed inset-0 z-[80] hidden items-center justify-center bg-slate-950/75 backdrop-blur-sm p-3 sm:p-5 overflow-y-auto"
     role="dialog"
     aria-modal="true"
     aria-labelledby="pycSecretSantaTitle">
    <div class="w-full max-w-lg max-h-[90vh] flex flex-col rounded-3xl bg-white border-2 border-[#F5C542] shadow-2xl overflow-hidden my-auto text-slate-900">
        <!-- Christmas Decorated Header -->
        <div style="background: linear-gradient(135deg, #7F1D1D 0%, #B91C1C 52%, #14532D 100%);"
             class="relative shrink-0 overflow-hidden px-5 sm:px-6 py-4 sm:py-5 text-white border-b-4 border-[#F5C542]">
            <span class="pyc-snow" style="left: 12%; animation-delay: 0s;">&#10052;</span>
            <span class="pyc-snow" style="left: 34%; animation-delay: 1.3s;">&#10022;</span>
            <span class="pyc-snow" style="left: 58%; animation-delay: 0.7s;">&#10052;</span>
            <span class="pyc-snow" style="left: 78%; animation-delay: 2.1s;">&#10022;</span>
            <span class="pyc-snow" style="left: 90%; animation-delay: 1.7s;">&#10052;</span>

            <div class="relative flex items-start justify-between gap-3">
                <div>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-[#F5C542] text-[#081F3F] text-[10px] font-extrabold uppercase tracking-wider">
                        &#127876;
                        @if($santaVotingOpen && $santaReceiptOpen)
                            Draws Open until {{ $santaClosesLabel }} &bull; Receipts Live!
                        @elseif($santaVotingOpen)
                            Draws Open until {{ $santaClosesLabel }}
                        @else
                            Gift Exchange Receipt &bull; {{ \App\Models\SecretSantaEntry::receiptOpensAt()->format('D, M j') }}+
                        @endif
                    </span>
                    <h2 id="pycSecretSantaTitle" class="mt-2 text-lg sm:text-xl font-extrabold tracking-tight text-white">
                        {{ $santaVotingOpen ? 'CYC Secret Santa Draw' : 'Secret Santa Gift Receipt' }} &#127873;
                    </h2>
                    <p class="text-[11px] text-amber-100/90 mt-0.5">
                        {{ $santaVotingOpen ? "One unique number per person • Reveal who you're gifting!" : 'Reveal your QR Receipt or scan your gifter’s receipt to see who blessed you!' }}
                    </p>
                </div>
                <button type="button" onclick="window.pycDismissSecretSanta()"
                        class="rounded-xl p-1.5 text-amber-100 hover:bg-white/15 hover:text-white cursor-pointer"
                        aria-label="Close Secret Santa">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                </button>
            </div>
        </div>

        <!-- Body -->
        <div class="flex-1 min-h-0 overflow-y-auto p-5 sm:p-6 space-y-4">
            @if($santaIsOfficer)
                <div id="pycSantaDemoBar" class="hidden rounded-xl border border-amber-300 bg-amber-50 px-3 py-2 flex flex-wrap items-center justify-between gap-2 text-[11px]">
                    <span class="font-extrabold text-amber-900">Sandbox Demo Only &mdash; Fake Data (Zero DB Changes)</span>
                    <div class="flex items-center gap-1 font-bold">
                        <button type="button" onclick="window.pycSetSantaDemoMode('draw')"
                                class="px-2.5 py-1 rounded-lg bg-[#0F2D59] text-white cursor-pointer">Demo Draw</button>
                        <button type="button" onclick="window.pycSetSantaDemoMode('receipt')"
                                class="px-2.5 py-1 rounded-lg bg-[#991B1B] text-[#F5C542] cursor-pointer">Demo Receipt &amp; Scan</button>
                    </div>
                </div>
            @endif
            @if($santaVotingOpen && $santaReceiptOpen)
                <div class="grid grid-cols-2 gap-1.5 rounded-2xl bg-slate-100 p-1 text-xs font-extrabold">
                    <button type="button" onclick="window.pycSetSantaMode('draw')" id="pycSantaModeBtn-draw"
                            class="py-2 rounded-xl bg-[#0F2D59] text-white cursor-pointer">
                        &#127873; Draw Secret Santa
                    </button>
                    <button type="button" onclick="window.pycSetSantaMode('receipt')" id="pycSantaModeBtn-receipt"
                            class="py-2 rounded-xl text-slate-600 hover:text-slate-900 cursor-pointer">
                        &#128247; Gift Receipt &amp; Scan
                    </button>
                </div>
            @endif
            <div id="pycSantaError" class="hidden rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-bold text-rose-700"></div>

            <!-- STEP 1: Phone Number -->
            <form id="pycSantaStep1" onsubmit="return false;" class="{{ $santaVotingOpen ? '' : 'hidden' }} space-y-4">
                <div class="rounded-2xl bg-gradient-to-br from-rose-50 to-emerald-50/70 border border-amber-200/80 p-4 space-y-2">
                    <p class="text-xs font-extrabold text-[#7F1D1D]">Step 1 of 3 &bull; Verify Your Phone Number</p>
                    <p class="text-xs text-slate-600">Enter your phone number to prevent duplicate entries or view your drawn Secret Santa.</p>
                </div>
                <div>
                    <label for="pycSantaPhone" class="block text-xs font-bold text-slate-700 mb-1.5">Phone Number *</label>
                    <input type="tel" id="pycSantaPhone" required value="{{ $santaUserPhone }}"
                           placeholder="e.g. 024 123 4567"
                           class="pyc-input text-sm font-semibold">
                </div>
                <button type="submit" id="pycSantaLookupBtn"
                        style="background: linear-gradient(135deg, #991B1B 0%, #14532D 100%);"
                        class="w-full py-2.5 px-5 rounded-xl text-white text-xs font-extrabold shadow-md hover:opacity-95 transition cursor-pointer">
                    Continue &rarr;
                </button>
            </form>

            <!-- STEP 2: Full Name & Choose Available Number -->
            <form id="pycSantaStep2" onsubmit="return false;" class="hidden space-y-4">
                <div class="rounded-2xl bg-emerald-50/80 border border-emerald-200 p-4 space-y-1">
                    <p class="text-xs font-extrabold text-[#14532D]">Step 2 of 3 &bull; Your Name &amp; Lucky Number</p>
                    <p class="text-xs text-slate-600">Enter your full name and pick one available number below.</p>
                </div>

                <div>
                    <label for="pycSantaFullName" class="block text-xs font-bold text-slate-700 mb-1.5">Full Name *</label>
                    <input type="text" id="pycSantaFullName" required value="{{ $santaUserName }}"
                           placeholder="Enter your full name"
                           onkeydown="if (event.key === 'Enter') { event.preventDefault(); document.getElementById('pycSantaNumbersGrid')?.scrollIntoView({ behavior: 'smooth', block: 'nearest' }); }"
                           class="pyc-input text-sm">
                </div>

                <div class="space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <label class="block text-xs font-bold text-slate-700">Choose Your Number *</label>
                        <button type="button" onclick="window.pycSantaPickRandomNumber()"
                                class="text-[11px] font-extrabold text-[#991B1B] hover:underline cursor-pointer">
                            Pick Random Number
                        </button>
                    </div>
                    <input type="hidden" id="pycSantaChosenNumber" value="">
                    <div id="pycSantaNumbersGrid" class="grid grid-cols-5 sm:grid-cols-6 gap-2 max-h-44 overflow-y-auto p-1"></div>
                </div>

                <div class="flex items-center gap-2 pt-1">
                    <button type="button" onclick="window.pycSantaResetToStep1()"
                            class="px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50 cursor-pointer">
                        &larr; Back
                    </button>
                    <button type="submit" id="pycSantaRegisterBtn"
                            style="background: linear-gradient(135deg, #991B1B 0%, #14532D 100%);"
                            class="flex-1 py-2.5 px-5 rounded-xl text-white text-xs font-extrabold shadow-md hover:opacity-95 transition cursor-pointer">
                        Lock In My Number &rarr;
                    </button>
                </div>
            </form>

            <!-- STEP 3: Choose a Member's Number Card -->
            <div id="pycSantaStep3" class="hidden space-y-4">
                <div class="rounded-2xl bg-gradient-to-r from-amber-50 to-rose-50 border border-amber-200 p-4 space-y-1">
                    <p class="text-xs font-extrabold text-[#7F1D1D]">
                        Welcome, <span id="pycSantaPlayerName"></span> (#<span id="pycSantaPlayerNum"></span>)!
                    </p>
                    <p class="text-xs text-slate-600">Tap any mystery card below to reveal who you&apos;ll be gifting this Christmas!</p>
                </div>

                <div id="pycSantaCardsGrid" class="grid grid-cols-2 sm:grid-cols-3 gap-3 max-h-64 overflow-y-auto p-1"></div>

                <div id="pycSantaNoCards" class="hidden rounded-2xl border border-amber-200 bg-amber-50 p-5 text-center space-y-2">
                    <p class="text-2xl">&#127876;</p>
                    <p class="text-xs font-extrabold text-amber-900">No other un-drawn cards available yet!</p>
                    <p class="text-[11px] text-amber-800">As soon as another member enters their number, come back with your phone number to draw your Secret Santa card.</p>
                </div>
            </div>

            <!-- STEP 4: Animated Card Reveal -->
            <div id="pycSantaStep4" class="hidden space-y-4 text-center py-2">
                <div id="pycSantaRevealCard"
                     style="background: linear-gradient(135deg, #7F1D1D 0%, #B91C1C 52%, #14532D 100%);"
                     class="pyc-santa-reveal mx-auto max-w-sm rounded-3xl text-white border-4 border-[#F5C542] p-6 shadow-2xl space-y-3">
                    <div class="text-3xl">&#127873; &#10024; &#127876;</div>
                    <p class="text-[11px] font-extrabold uppercase tracking-widest text-[#F5C542]">
                        Your Secret Santa Match!
                    </p>
                    <p class="text-xs text-amber-100">You are gifting:</p>
                    <h3 id="pycSantaRecipientName" class="text-2xl font-extrabold text-white tracking-tight"></h3>
                    <div class="inline-block px-4 py-1 rounded-full bg-[#F5C542] text-[#081F3F] text-xs font-extrabold">
                        Number #<span id="pycSantaRecipientNum"></span>
                    </div>
                    <p class="text-[11px] text-emerald-100 pt-1">
                        Success! Keep it a cheerful Christmas secret until gift exchange day!
                    </p>
                </div>

                <div class="flex items-center justify-center gap-2 pt-2">
                    @if($santaIsGuest)
                        <button type="button" onclick="window.pycSantaResetToStep1()"
                                style="background: linear-gradient(135deg, #991B1B 0%, #14532D 100%);"
                                class="px-5 py-2.5 rounded-xl text-white text-xs font-extrabold shadow-md hover:opacity-95 cursor-pointer">
                            Again
                        </button>
                    @endif
                    <button type="button" onclick="window.pycDismissSecretSanta()"
                            class="px-5 py-2.5 rounded-xl border border-slate-200 bg-slate-100 text-slate-700 text-xs font-extrabold hover:bg-slate-200 cursor-pointer">
                        Close
                    </button>
                </div>
            </div>

            <!-- THURSDAY RECEIPT MODE (After Wednesday EOD Voting Close) -->
            <div id="pycSantaReceiptMode" class="{{ $santaVotingOpen ? 'hidden' : '' }} space-y-4">
                <div class="grid grid-cols-2 gap-1.5 rounded-xl bg-slate-100 p-1 text-xs font-extrabold">
                    <button type="button" data-receipt-tab="reveal" onclick="window.pycSwitchSantaReceiptTab('reveal')"
                            class="pyc-santa-rtab py-2 rounded-lg bg-[#991B1B] text-[#F5C542] cursor-pointer">
                        My QR Receipt
                    </button>
                    <button type="button" data-receipt-tab="scan" onclick="window.pycSwitchSantaReceiptTab('scan')"
                            class="pyc-santa-rtab py-2 rounded-lg text-slate-600 hover:text-[#0B2545] cursor-pointer">
                        Scan Gifter Receipt
                    </button>
                </div>

                <!-- Receipt Tab A: Enter Number to Reveal QR Code -->
                <div id="pycSantaReceiptPanel-reveal" class="pyc-santa-rpanel space-y-4">
                    <form id="pycSantaRevealQrForm" class="space-y-3">
                        <div class="rounded-2xl bg-amber-50/80 border border-amber-200 p-3.5 text-xs text-amber-900">
                            Enter your Secret Santa <strong>Number (#)</strong> to reveal your unique gift QR code.
                        </div>
                        <div class="flex gap-2">
                            <input type="number" id="pycSantaReceiptNumber" min="1" max="9999" required
                                   placeholder="Enter your # (e.g. 12)"
                                   class="pyc-input text-sm font-mono font-bold flex-1">
                            <button type="submit"
                                    style="background: linear-gradient(135deg, #991B1B 0%, #14532D 100%);"
                                    class="px-4 py-2 rounded-xl text-white text-xs font-extrabold cursor-pointer shrink-0">
                                Reveal QR
                            </button>
                        </div>
                    </form>

                    <div id="pycSantaQrResult" class="hidden rounded-2xl border-2 border-[#F5C542] bg-white p-4 text-center space-y-2.5">
                        <p class="text-xs font-extrabold text-[#7F1D1D]">
                            <span id="pycSantaQrOwnerName"></span> &bull; Number #<span id="pycSantaQrOwnerNum"></span>
                        </p>
                        <div class="mx-auto w-44 h-44 rounded-2xl border border-slate-200 bg-white p-2 flex items-center justify-center">
                            <img id="pycSantaQrImg" src="" alt="Secret Santa QR Receipt" class="w-full h-full object-contain">
                        </div>
                        <p id="pycSantaQrCodeText" class="font-mono text-xs font-extrabold text-[#0F2D59]"></p>
                        <p id="pycSantaQrGiftingNote" class="text-[11px] font-semibold text-emerald-700"></p>
                    </div>
                </div>

                <!-- Receipt Tab B: Camera Scan Gifter's Receipt -->
                <div id="pycSantaReceiptPanel-scan" class="pyc-santa-rpanel hidden space-y-4">
                    <div class="rounded-2xl bg-emerald-50/80 border border-emerald-200 p-3.5 text-xs text-emerald-900">
                        Open your camera to scan the QR receipt on your Christmas gift and reveal your Secret Santa!
                    </div>

                    <button type="button" id="pycSantaCamBtn" onclick="window.pycToggleSantaCamera()"
                            style="background: linear-gradient(135deg, #991B1B 0%, #14532D 100%);"
                            class="w-full py-2.5 px-4 rounded-xl text-white text-xs font-extrabold shadow-md cursor-pointer">
                        Open Camera to Scan Receipt
                    </button>

                    <div id="pycSantaCamWrap" class="hidden rounded-2xl bg-slate-950 p-3 space-y-2">
                        <video id="pycSantaCamVideo" autoplay playsinline class="w-full max-h-56 rounded-xl object-cover"></video>
                        <div class="flex items-center justify-between text-[11px] text-sky-200">
                            <span id="pycSantaCamStatus">Point camera at the QR receipt...</span>
                            <button type="button" onclick="window.pycStopSantaCamera()" class="font-bold text-rose-300 cursor-pointer">Stop</button>
                        </div>
                    </div>

                    <form id="pycSantaManualScanForm" class="flex gap-2">
                        <input type="text" id="pycSantaManualCode" required placeholder="Or enter SANTA-12-XXXX..."
                               class="pyc-input py-2 text-xs font-mono flex-1">
                        <button type="submit" class="px-4 py-2 rounded-xl bg-[#0F2D59] text-[#F5C542] text-xs font-extrabold cursor-pointer shrink-0">
                            Verify
                        </button>
                    </form>

                    <div id="pycSantaScannedResult"
                         style="background: linear-gradient(135deg, #7F1D1D 0%, #B91C1C 52%, #14532D 100%);"
                         class="hidden pyc-santa-reveal rounded-3xl text-white border-4 border-[#F5C542] p-5 text-center space-y-2 shadow-xl">
                        <div class="text-3xl">&#127873; &#10024; &#127877;</div>
                        <p class="text-[11px] font-extrabold uppercase tracking-widest text-[#F5C542]">Gift Receipt Verified!</p>
                        <p class="text-xs text-amber-100">Your Secret Santa Gifter is:</p>
                        <h3 id="pycSantaScannedGifterName" class="text-xl font-extrabold text-white"></h3>
                        <div class="inline-block px-3.5 py-1 rounded-full bg-[#F5C542] text-[#081F3F] text-xs font-extrabold">
                            Number #<span id="pycSantaScannedGifterNum"></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        const modal = document.getElementById('pycSecretSantaModal');
        const errBox = document.getElementById('pycSantaError');
        const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || @json(csrf_token());
        const STORAGE_KEY = 'pyc-secret-santa-dismissed';

        let currentPhone = '';
        let currentEntry = null;
        let availableNumbers = [];
        let santaDemoMode = false;

        const DEMO_SAMPLES = [
            { id: 9001, full_name: 'Demo User — Kwame Mensah', chosen_number: 4, qr_code: 'DEMO-SANTA-4-TEST' },
            { id: 9002, full_name: 'Demo User — Akosua Boateng', chosen_number: 9, qr_code: 'DEMO-SANTA-9-TEST' },
            { id: 9003, full_name: 'Demo User — Kofi Owusu', chosen_number: 15, qr_code: 'DEMO-SANTA-15-TEST' },
            { id: 9004, full_name: 'Demo User — Abena Osei', chosen_number: 22, qr_code: 'DEMO-SANTA-22-TEST' },
        ];

        function showError(msg) {
            if (!errBox) return;
            errBox.textContent = msg;
            errBox.classList.remove('hidden');
        }

        function clearError() {
            if (!errBox) return;
            errBox.textContent = '';
            errBox.classList.add('hidden');
        }

        function showStep(stepNum) {
            clearError();
            ['pycSantaStep1', 'pycSantaStep2', 'pycSantaStep3', 'pycSantaStep4'].forEach(function (id, idx) {
                const el = document.getElementById(id);
                if (el) el.classList.toggle('hidden', (idx + 1) !== stepNum);
            });
        }

        window.pycOpenSecretSanta = function () {
            santaDemoMode = false;
            document.getElementById('pycSantaDemoBar')?.classList.add('hidden');
            if (!modal) return;
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        };

        window.pycSetSantaDemoMode = function (mode) {
            santaDemoMode = true;
            document.getElementById('pycSantaDemoBar')?.classList.remove('hidden');
            const receiptBox = document.getElementById('pycSantaReceiptMode');
            if (mode === 'receipt') {
                ['pycSantaStep1', 'pycSantaStep2', 'pycSantaStep3', 'pycSantaStep4'].forEach(function (id) {
                    document.getElementById(id)?.classList.add('hidden');
                });
                receiptBox?.classList.remove('hidden');
                const numInput = document.getElementById('pycSantaReceiptNumber');
                if (numInput && !numInput.value) numInput.value = '4';
                const codeInput = document.getElementById('pycSantaManualCode');
                if (codeInput && !codeInput.value) codeInput.value = 'DEMO-SANTA-9-TEST';
            } else {
                receiptBox?.classList.add('hidden');
                window.pycStopSantaCamera?.();
                window.pycSantaResetToStep1();
                document.getElementById('pycSantaPhone').value = '0240000000';
                document.getElementById('pycSantaFullName').value = 'Demo Tester';
            }
        };

        window.pycOpenSecretSantaDemo = function (mode) {
            if (!modal) return;
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            window.pycSetSantaDemoMode(mode);
        };

        window.pycDismissSecretSanta = function () {
            window.pycStopSantaCamera?.();
            if (!modal) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            try { sessionStorage.setItem(STORAGE_KEY, '1'); } catch (_) {}
        };

        window.pycSantaResetToStep1 = function () {
            currentEntry = null;
            document.getElementById('pycSantaPhone').value = @json($santaUserPhone);
            document.getElementById('pycSantaFullName').value = @json($santaUserName);
            document.getElementById('pycSantaChosenNumber').value = '';
            showStep(1);
        };

        function renderAvailableNumbers(nums) {
            availableNumbers = nums || [];
            const grid = document.getElementById('pycSantaNumbersGrid');
            if (!grid) return;
            grid.innerHTML = '';
            availableNumbers.forEach(function (num) {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.setAttribute('data-santa-num', String(num));
                btn.className = 'py-2 rounded-xl border border-slate-200 bg-white text-xs font-extrabold text-[#0B2545] hover:border-[#991B1B] hover:bg-rose-50 cursor-pointer transition';
                btn.textContent = '#' + num;
                btn.onclick = function () { selectNumber(num); };
                grid.appendChild(btn);
            });
        }

        function selectNumber(num) {
            document.getElementById('pycSantaChosenNumber').value = String(num);
            document.querySelectorAll('[data-santa-num]').forEach(function (btn) {
                const active = Number(btn.getAttribute('data-santa-num')) === Number(num);
                btn.className = 'py-2 rounded-xl border text-xs font-extrabold cursor-pointer transition ' + (active
                    ? 'bg-[#991B1B] border-[#991B1B] text-[#F5C542] shadow-sm scale-105'
                    : 'border-slate-200 bg-white text-[#0B2545] hover:border-[#991B1B] hover:bg-rose-50');
            });
        }

        window.pycSantaPickRandomNumber = function () {
            if (!availableNumbers.length) return;
            const pick = availableNumbers[Math.floor(Math.random() * availableNumbers.length)];
            selectNumber(pick);
        };

        function renderDrawCards(entry, cards) {
            currentEntry = entry;
            document.getElementById('pycSantaPlayerName').textContent = entry.full_name;
            document.getElementById('pycSantaPlayerNum').textContent = String(entry.chosen_number);

            const grid = document.getElementById('pycSantaCardsGrid');
            const empty = document.getElementById('pycSantaNoCards');
            grid.innerHTML = '';

            if (!cards || cards.length === 0) {
                empty.classList.remove('hidden');
                showStep(3);
                return;
            }

            empty.classList.add('hidden');
            cards.forEach(function (c) {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'group rounded-2xl bg-gradient-to-br from-[#991B1B] to-[#14532D] text-white border-2 border-[#F5C542] p-4 text-center shadow-md hover:scale-105 transition cursor-pointer space-y-1.5';
                btn.innerHTML = '<div class="text-2xl">&#127873;</div>'
                    + '<div class="text-sm font-extrabold text-[#F5C542]">Card #' + c.chosen_number + '</div>'
                    + '<div class="text-[10px] text-amber-100 group-hover:text-white">Tap to Reveal</div>';
                btn.onclick = function () { drawCard(c.id, btn); };
                grid.appendChild(btn);
            });
            showStep(3);
        }

        function showReveal(recipient) {
            document.getElementById('pycSantaRecipientName').textContent = recipient.full_name;
            document.getElementById('pycSantaRecipientNum').textContent = String(recipient.chosen_number);
            const card = document.getElementById('pycSantaRevealCard');
            if (card) {
                card.classList.remove('pyc-santa-reveal');
                void card.offsetWidth;
                card.classList.add('pyc-santa-reveal');
            }
            showStep(4);
            if (typeof window.pycLaunchConfetti === 'function') {
                window.pycLaunchConfetti('pycLandingConfetti', 4500);
            }
        }

        async function drawCard(targetId, btn) {
            if (!currentEntry) return;
            clearError();

            if (santaDemoMode) {
                const picked = DEMO_SAMPLES.find(function (s) { return s.id === Number(targetId); }) || DEMO_SAMPLES[0];
                showReveal({ full_name: picked.full_name, chosen_number: picked.chosen_number });
                return;
            }

            btn.disabled = true;
            btn.classList.add('opacity-60');
            try {
                const res = await fetch('/secret-santa/draw', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                    },
                    body: JSON.stringify({
                        entry_id: currentEntry.id,
                        target_entry_id: targetId,
                    }),
                });
                const data = await res.json();
                if (!res.ok) {
                    showError(data.message || 'Unable to draw card.');
                    if (Array.isArray(data.available_cards)) {
                        renderDrawCards(currentEntry, data.available_cards);
                    }
                    return;
                }
                showReveal(data.recipient);
            } catch (_) {
                showError('Network error while drawing your card. Please try again.');
                btn.disabled = false;
                btn.classList.remove('opacity-60');
            }
        }

        document.getElementById('pycSantaStep1')?.addEventListener('submit', async function (e) {
            e.preventDefault();
            clearError();
            currentPhone = (document.getElementById('pycSantaPhone')?.value || '').trim();
            if (!currentPhone) return;

            if (santaDemoMode) {
                renderAvailableNumbers([1, 2, 3, 5, 6, 7, 8, 10, 11, 12]);
                showStep(2);
                return;
            }

            try {
                const res = await fetch('/secret-santa/lookup', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                    },
                    body: JSON.stringify({ phone: currentPhone }),
                });
                const data = await res.json();
                if (!res.ok) {
                    showError(data.message || 'Please enter a valid phone number.');
                    return;
                }
                if (data.status === 'already_drawn') {
                    currentEntry = data.entry;
                    showReveal(data.recipient);
                } else if (data.status === 'ready_to_draw') {
                    renderDrawCards(data.entry, data.available_cards || []);
                } else {
                    renderAvailableNumbers(data.available_numbers || []);
                    showStep(2);
                }
            } catch (_) {
                showError('Unable to verify phone number right now.');
            }
        });

        document.getElementById('pycSantaStep2')?.addEventListener('submit', async function (e) {
            e.preventDefault();
            clearError();
            const fullName = (document.getElementById('pycSantaFullName')?.value || '').trim();
            const chosenNumber = Number(document.getElementById('pycSantaChosenNumber')?.value || 0);
            if (!fullName) {
                showError('Please enter your full name.');
                return;
            }
            if (!chosenNumber) {
                showError('Please choose an available number.');
                return;
            }

            if (santaDemoMode) {
                renderDrawCards(
                    { id: 9999, full_name: fullName, chosen_number: chosenNumber },
                    DEMO_SAMPLES.map(function (s) { return { id: s.id, chosen_number: s.chosen_number }; })
                );
                return;
            }

            try {
                const res = await fetch('/secret-santa/register', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                    },
                    body: JSON.stringify({
                        phone: currentPhone,
                        full_name: fullName,
                        chosen_number: chosenNumber,
                    }),
                });
                const data = await res.json();
                if (!res.ok) {
                    showError(data.message || 'Could not save your number.');
                    if (Array.isArray(data.available_numbers)) {
                        renderAvailableNumbers(data.available_numbers);
                    }
                    return;
                }
                if (data.status === 'already_drawn') {
                    currentEntry = data.entry;
                    showReveal(data.recipient);
                } else {
                    renderDrawCards(data.entry, data.available_cards || []);
                }
            } catch (_) {
                showError('Network error while saving your entry.');
            }
        });

        window.pycSetSantaMode = function (mode) {
            const drawBtn = document.getElementById('pycSantaModeBtn-draw');
            const recBtn = document.getElementById('pycSantaModeBtn-receipt');
            const receiptBox = document.getElementById('pycSantaReceiptMode');
            const step1 = document.getElementById('pycSantaStep1');
            ['pycSantaStep1', 'pycSantaStep2', 'pycSantaStep3', 'pycSantaStep4'].forEach((id) => {
                document.getElementById(id)?.classList.add('hidden');
            });
            if (mode === 'receipt') {
                receiptBox?.classList.remove('hidden');
                if (drawBtn) drawBtn.className = 'py-2 rounded-xl text-slate-600 hover:text-slate-900 cursor-pointer';
                if (recBtn) recBtn.className = 'py-2 rounded-xl bg-[#991B1B] text-[#F5C542] cursor-pointer';
            } else {
                receiptBox?.classList.add('hidden');
                step1?.classList.remove('hidden');
                if (drawBtn) drawBtn.className = 'py-2 rounded-xl bg-[#0F2D59] text-white cursor-pointer';
                if (recBtn) recBtn.className = 'py-2 rounded-xl text-slate-600 hover:text-slate-900 cursor-pointer';
            }
        };

        // ---------------- THURSDAY RECEIPT & CAMERA SCANNER ----------------
        window.pycSwitchSantaReceiptTab = function (tab) {
            clearError();
            if (tab !== 'scan') window.pycStopSantaCamera?.();
            document.querySelectorAll('.pyc-santa-rpanel').forEach(function (p) { p.classList.add('hidden'); });
            document.getElementById('pycSantaReceiptPanel-' + tab)?.classList.remove('hidden');
            document.querySelectorAll('.pyc-santa-rtab').forEach(function (b) {
                const active = b.getAttribute('data-receipt-tab') === tab;
                b.className = 'pyc-santa-rtab py-2 rounded-lg cursor-pointer ' + (active
                    ? 'bg-[#991B1B] text-[#F5C542]'
                    : 'text-slate-600 hover:text-[#0B2545]');
            });
        };

        document.getElementById('pycSantaRevealQrForm')?.addEventListener('submit', async function (e) {
            e.preventDefault();
            clearError();
            const num = Number(document.getElementById('pycSantaReceiptNumber')?.value || 0);
            if (!num) return;

            if (santaDemoMode) {
                const demo = DEMO_SAMPLES.find(function (s) { return s.chosen_number === num; }) || {
                    full_name: 'Demo Participant',
                    chosen_number: num,
                    qr_code: 'DEMO-SANTA-' + num + '-TEST',
                };
                document.getElementById('pycSantaQrOwnerName').textContent = demo.full_name;
                document.getElementById('pycSantaQrOwnerNum').textContent = String(demo.chosen_number);
                document.getElementById('pycSantaQrCodeText').textContent = demo.qr_code;
                document.getElementById('pycSantaQrImg').src = 'https://api.qrserver.com/v1/create-qr-code/?size=200x200&margin=8&data=' + encodeURIComponent(demo.qr_code);
                document.getElementById('pycSantaQrGiftingNote').textContent = 'Demo Match: Demo User — Akosua Boateng (#9)';
                document.getElementById('pycSantaQrResult').classList.remove('hidden');
                return;
            }

            try {
                const res = await fetch('/secret-santa/receipt-code', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                    body: JSON.stringify({ chosen_number: num }),
                });
                const data = await res.json();
                if (!res.ok) {
                    showError(data.message || 'Number not found.');
                    return;
                }
                document.getElementById('pycSantaQrOwnerName').textContent = data.entry.full_name;
                document.getElementById('pycSantaQrOwnerNum').textContent = String(data.entry.chosen_number);
                document.getElementById('pycSantaQrCodeText').textContent = data.entry.qr_code;
                document.getElementById('pycSantaQrImg').src = 'https://api.qrserver.com/v1/create-qr-code/?size=200x200&margin=8&data=' + encodeURIComponent(data.entry.qr_code);
                const noteEl = document.getElementById('pycSantaQrGiftingNote');
                noteEl.textContent = data.recipient
                    ? ('You are gifting: ' + data.recipient.full_name + ' (#' + data.recipient.chosen_number + ')')
                    : '';
                document.getElementById('pycSantaQrResult').classList.remove('hidden');
            } catch (_) {
                showError('Unable to look up your QR receipt.');
            }
        });

        async function verifyScannedReceipt(code) {
            clearError();
            if (santaDemoMode) {
                window.pycStopSantaCamera?.();
                const demo = DEMO_SAMPLES.find(function (s) { return s.qr_code === code.toUpperCase(); }) || DEMO_SAMPLES[1];
                document.getElementById('pycSantaScannedGifterName').textContent = demo.full_name;
                document.getElementById('pycSantaScannedGifterNum').textContent = String(demo.chosen_number);
                const box = document.getElementById('pycSantaScannedResult');
                box.classList.remove('hidden', 'pyc-santa-reveal');
                void box.offsetWidth;
                box.classList.add('pyc-santa-reveal');
                return;
            }
            try {
                const res = await fetch('/secret-santa/scan-receipt', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                    body: JSON.stringify({ code: code }),
                });
                const data = await res.json();
                if (!res.ok) {
                    showError(data.message || 'Invalid QR receipt code.');
                    return;
                }
                window.pycStopSantaCamera?.();
                document.getElementById('pycSantaScannedGifterName').textContent = data.gifter.full_name;
                document.getElementById('pycSantaScannedGifterNum').textContent = String(data.gifter.chosen_number);
                const box = document.getElementById('pycSantaScannedResult');
                box.classList.remove('hidden', 'pyc-santa-reveal');
                void box.offsetWidth;
                box.classList.add('pyc-santa-reveal');
                if (typeof window.pycLaunchConfetti === 'function') {
                    window.pycLaunchConfetti('pycLandingConfetti', 4500);
                }
            } catch (_) {
                showError('Network error while verifying receipt.');
            }
        }

        document.getElementById('pycSantaManualScanForm')?.addEventListener('submit', function (e) {
            e.preventDefault();
            const code = (document.getElementById('pycSantaManualCode')?.value || '').trim();
            if (code) verifyScannedReceipt(code);
        });

        let santaCamStream = null;
        let santaCamTimer = null;

        window.pycStopSantaCamera = function () {
            if (santaCamTimer) { clearInterval(santaCamTimer); santaCamTimer = null; }
            if (santaCamStream) {
                santaCamStream.getTracks().forEach(function (t) { t.stop(); });
                santaCamStream = null;
            }
            document.getElementById('pycSantaCamWrap')?.classList.add('hidden');
            const btn = document.getElementById('pycSantaCamBtn');
            if (btn) btn.textContent = 'Open Camera to Scan Receipt';
        };

        window.pycToggleSantaCamera = async function () {
            const wrap = document.getElementById('pycSantaCamWrap');
            if (wrap && !wrap.classList.contains('hidden')) {
                window.pycStopSantaCamera();
                return;
            }
            if (!navigator.mediaDevices?.getUserMedia || (!('BarcodeDetector' in window) && typeof window.jsQR !== 'function')) {
                showError('Camera QR scanning is unavailable on this browser. Please enter the SANTA-... code manually below.');
                return;
            }
            try {
                try {
                    santaCamStream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' } } });
                } catch (_) {
                    santaCamStream = await navigator.mediaDevices.getUserMedia({ video: true });
                }
                const video = document.getElementById('pycSantaCamVideo');
                video.srcObject = santaCamStream;
                wrap.classList.remove('hidden');
                const btn = document.getElementById('pycSantaCamBtn');
                if (btn) btn.textContent = 'Stop Camera Scanner';

                const detector = ('BarcodeDetector' in window) ? new BarcodeDetector({ formats: ['qr_code'] }) : null;
                const canvas = document.createElement('canvas');
                const ctx = canvas.getContext('2d', { willReadFrequently: true });

                santaCamTimer = setInterval(async function () {
                    if (!video || video.readyState < 2) return;
                    try {
                        let foundCode = null;
                        if (detector) {
                            const codes = await detector.detect(video);
                            if (codes && codes.length > 0 && codes[0].rawValue) foundCode = codes[0].rawValue;
                        } else if (typeof window.jsQR === 'function' && ctx) {
                            canvas.width = video.videoWidth;
                            canvas.height = video.videoHeight;
                            ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
                            const img = ctx.getImageData(0, 0, canvas.width, canvas.height);
                            const decoded = window.jsQR(img.data, img.width, img.height, { inversionAttempts: 'dontInvert' });
                            if (decoded && decoded.data) foundCode = decoded.data;
                        }
                        if (foundCode) {
                            document.getElementById('pycSantaManualCode').value = foundCode;
                            verifyScannedReceipt(foundCode);
                        }
                    } catch (_) {}
                }, 350);
            } catch (_) {
                showError('Unable to access camera. Allow camera permission or enter the code manually.');
            }
        };
    })();
</script>
@endif
