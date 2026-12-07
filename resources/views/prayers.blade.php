<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0F2D59">
    <link rel="manifest" href="/manifest.webmanifest">
    <title>Catholic Prayers &amp; Interactive Rosary — {{ $pycBranding['organization_name'] ?? 'St. Cecilia CYC' }}</title>
    @if(!empty($pycBranding['favicon_url']))
        <link rel="icon" href="{{ $pycBranding['favicon_url'] }}">
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#F3F6FB] font-sans antialiased text-slate-900 overflow-x-hidden">

    <!-- Top Royal Navy Header -->
    <header class="bg-gradient-to-r from-[#071B3A] via-[#0F3060] to-[#1A4B90] text-white border-b-2 border-[#F5C542]">
        <div class="mx-auto max-w-[1440px] px-4 sm:px-6 lg:px-8 py-4 flex flex-wrap items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="focus:outline-none">
                <x-pyc-logo variant="dark" subtitle="Church Youth Council" size="sm" />
            </a>

            <div class="flex flex-wrap items-center gap-3 sm:gap-5">
                <a href="{{ route('home') }}" class="text-xs font-semibold text-sky-100 hover:text-[#F5C542] transition">&larr; Home</a>
                <a href="{{ route('gallery') }}" class="text-xs font-semibold text-sky-100 hover:text-[#F5C542] transition">Gallery</a>
                @auth
                    <a href="{{ route('dashboard') }}" class="btn-pyc-gold px-5 py-2 text-xs">Portal Dashboard</a>
                @else
                    <a href="{{ route('login') }}" class="btn-pyc-gold px-5 py-2 text-xs">Member Sign In</a>
                @endauth
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-[1440px] px-4 sm:px-6 lg:px-8 py-8 space-y-6">
        <!-- Hero Intro + Main Tabs -->
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-[#1E549F]">Spiritual Treasury</span>
                <h1 class="mt-1 text-2xl sm:text-3xl font-extrabold text-[#0B2545]">Catholic Prayers &amp; Holy Rosary</h1>
                <p class="mt-1 text-sm text-slate-600">Traditional Catholic prayers in English and Latin alongside an interactive bead-by-bead Holy Rosary.</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <!-- Primary Page Tabs -->
                <div class="inline-flex rounded-xl bg-white p-1 border border-slate-200 shadow-xs">
                    <button type="button" id="pycTabBtnPrayers" onclick="pycSwitchPrayerTab('prayers')"
                            class="px-4 py-2 rounded-lg text-xs font-extrabold transition cursor-pointer bg-[#0F2D59] text-white">
                        Catholic Prayers
                    </button>
                    <button type="button" id="pycTabBtnRosary" onclick="pycSwitchPrayerTab('rosary')"
                            class="px-4 py-2 rounded-lg text-xs font-extrabold transition cursor-pointer text-slate-600 hover:text-[#0F2D59]">
                        Interactive Rosary
                    </button>
                </div>

                <!-- Language Mode Selector -->
                <div class="inline-flex rounded-xl bg-white p-1 border border-slate-200 shadow-xs text-[11px] font-bold">
                    <button type="button" data-lang-btn="both" onclick="pycSetPrayerLang('both')"
                            class="px-3 py-1.5 rounded-lg bg-amber-100 text-[#0B2545] cursor-pointer">EN + LA</button>
                    <button type="button" data-lang-btn="en" onclick="pycSetPrayerLang('en')"
                            class="px-3 py-1.5 rounded-lg text-slate-600 hover:text-[#0B2545] cursor-pointer">English</button>
                    <button type="button" data-lang-btn="la" onclick="pycSetPrayerLang('la')"
                            class="px-3 py-1.5 rounded-lg text-slate-600 hover:text-[#0B2545] cursor-pointer">Latin</button>
                </div>
            </div>
        </div>

        <!-- TAB 1: CATEGORIZED CATHOLIC PRAYERS -->
        <section id="pycPanelPrayers" class="space-y-6">
            <!-- Category Filter + Live Search -->
            <div class="pyc-card p-4 flex flex-col md:flex-row md:items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" data-cat-btn="all" onclick="pycFilterCategory('all')"
                            class="px-3.5 py-1.5 rounded-full text-xs font-bold bg-[#0F2D59] text-white cursor-pointer">
                        All Categories
                    </button>
                    @foreach($prayerCategories as $cat)
                        <button type="button" data-cat-btn="{{ $cat['key'] }}" onclick="pycFilterCategory('{{ $cat['key'] }}')"
                                class="px-3.5 py-1.5 rounded-full text-xs font-bold bg-slate-100 text-slate-700 hover:bg-sky-50 cursor-pointer">
                            {{ $cat['name'] }}
                        </button>
                    @endforeach
                </div>

                <div class="w-full md:w-72">
                    <input type="search" id="pycPrayerSearch" oninput="pycFilterPrayers()"
                           placeholder="Search prayers (e.g. Creed, Michael, Pater)..."
                           class="pyc-input py-2 text-xs">
                </div>
            </div>

            <!-- Categories & Prayer Cards -->
            <div class="space-y-8">
                @foreach($prayerCategories as $cat)
                    <div class="pyc-prayer-category space-y-3" data-category="{{ $cat['key'] }}">
                        <div class="border-b border-slate-200 pb-2">
                            <h2 class="text-lg font-extrabold text-[#0B2545]">{{ $cat['name'] }}</h2>
                            <p class="text-xs text-slate-500">{{ $cat['description'] }}</p>
                        </div>

                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                            @foreach($cat['prayers'] as $prayer)
                                <article class="pyc-prayer-card pyc-card p-5 space-y-3 flex flex-col justify-between"
                                         data-search="{{ strtolower($prayer['title'].' '.$prayer['latinTitle'].' '.$prayer['occasion'].' '.$prayer['english'].' '.$prayer['latin']) }}">
                                    <div class="space-y-3">
                                        <div class="flex items-start justify-between gap-3">
                                            <div>
                                                <h3 class="text-base font-extrabold text-[#0B2545]">{{ $prayer['title'] }}</h3>
                                                <p class="text-xs font-semibold italic text-[#1E549F]">{{ $prayer['latinTitle'] }}</p>
                                            </div>
                                            <span class="px-2.5 py-1 rounded-full bg-sky-50 text-[#0F2D59] text-[10px] font-bold shrink-0">
                                                {{ $prayer['occasion'] }}
                                            </span>
                                        </div>

                                        <div class="pyc-prayer-columns grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                                            <div class="pyc-lang-en rounded-xl bg-slate-50 border border-slate-200/80 p-3.5 space-y-1">
                                                <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">English</span>
                                                <p class="text-xs leading-relaxed text-slate-700">{{ $prayer['english'] }}</p>
                                            </div>
                                            <div class="pyc-lang-la rounded-xl bg-amber-50/50 border border-amber-200/70 p-3.5 space-y-1">
                                                <span class="text-[10px] font-extrabold uppercase tracking-wider text-amber-700">Latina</span>
                                                <p class="text-xs leading-relaxed italic text-slate-700">{{ $prayer['latin'] }}</p>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="pt-2 border-t border-slate-100 flex items-center justify-end">
                                        <button type="button"
                                                onclick="pycCopyPrayer(this, @js($prayer['title']."\n\n".$prayer['english']."\n\n".$prayer['latin']))"
                                                class="text-[11px] font-bold text-[#1E549F] hover:text-[#0B2545] cursor-pointer">
                                            Copy Prayer
                                        </button>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <!-- TAB 2: INTERACTIVE HOLY ROSARY -->
        <section id="pycPanelRosary" class="hidden space-y-6">
            <!-- Mystery Selector Bar -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                @foreach($rosaryMysteries as $key => $set)
                    <button type="button" data-mystery-btn="{{ $key }}" onclick="pycSelectMystery('{{ $key }}')"
                            class="text-left pyc-card p-4 transition cursor-pointer border-2 {{ $key === $todayMysteryKey ? 'border-[#0F2D59] bg-sky-50/60' : 'border-transparent hover:border-slate-300' }}">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-extrabold text-[#0B2545]">{{ $set['title'] }}</span>
                            @if($key === $todayMysteryKey)
                                <span class="px-2 py-0.5 rounded-full bg-[#F5C542] text-[#0B2545] text-[10px] font-extrabold">Today</span>
                            @endif
                        </div>
                        <p class="text-[11px] font-bold text-[#1E549F] mt-0.5">{{ $set['days'] }}</p>
                        <p class="text-[11px] text-slate-500 mt-1">{{ $set['description'] }}</p>
                    </button>
                @endforeach
            </div>

            <!-- Interactive Rosary Workspace -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                <!-- Left 7 Cols: Active Bead & Prayer Card -->
                <div class="lg:col-span-7 pyc-card p-5 sm:p-6 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                        <div>
                            <p id="pycRosarySetLabel" class="text-[11px] font-extrabold uppercase tracking-wider text-[#1E549F]"></p>
                            <h2 id="pycRosaryStepTitle" class="text-lg sm:text-xl font-extrabold text-[#0B2545]"></h2>
                        </div>
                        <span id="pycRosaryCounter" class="px-3 py-1 rounded-full bg-[#0F2D59] text-[#F5C542] text-xs font-extrabold">
                            Bead 1 of 62
                        </span>
                    </div>

                    <!-- Progress Bar & Saved Session Banner -->
                    <div class="space-y-2">
                        <div class="h-2 w-full rounded-full bg-slate-100 overflow-hidden">
                            <div id="pycRosaryProgress" class="h-full bg-[#0F2D59] transition-all duration-300" style="width: 2%"></div>
                        </div>
                        <div id="pycRosaryResumeBanner" class="hidden rounded-xl bg-emerald-50 border border-emerald-200 px-3.5 py-2 flex flex-wrap items-center justify-between gap-2 text-xs">
                            <span class="font-semibold text-emerald-900">
                                <span class="font-extrabold">Saved Progress:</span> <span id="pycRosaryResumeText"></span>
                            </span>
                            <button type="button" onclick="pycRosaryStartOver()" class="font-extrabold text-rose-700 hover:underline cursor-pointer">
                                Start Over
                            </button>
                        </div>
                    </div>

                    <!-- Audio & Multi-Voice Studio Bar -->
                    <div class="rounded-xl bg-slate-50 border border-slate-200/90 p-3.5 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2.5">
                            <div class="flex items-center gap-2">
                                <button type="button" id="pycRosaryPlayBtn" onclick="pycRosaryTogglePlay()"
                                        class="inline-flex items-center gap-1.5 rounded-full bg-[#0F2D59] hover:bg-[#16407B] text-white px-4 py-2 text-xs font-extrabold shadow-xs transition cursor-pointer">
                                    <svg id="pycPlayIcon" class="h-4 w-4 text-[#F5C542]" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                                    <svg id="pycPauseIcon" class="hidden h-4 w-4 text-[#F5C542]" fill="currentColor" viewBox="0 0 24 24"><path d="M6 19h4V5H6v14zm8-14v14h4V5h-4z"/></svg>
                                    <span id="pycPlayBtnLabel">Play Audio</span>
                                </button>
                                <span id="pycAudioStatus" class="text-[11px] font-semibold text-slate-500">Ready</span>
                            </div>

                            <div class="flex flex-wrap items-center gap-3 text-[11px] font-semibold text-slate-700">
                                <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                    <input type="checkbox" id="pycAutoAdvance" checked onchange="pycSaveRosaryState()" class="rounded border-slate-300 text-[#0F2D59]">
                                    <span>Auto-Advance</span>
                                </label>
                                <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                    <input type="checkbox" id="pycDecadeChime" checked onchange="pycSaveRosaryState()" class="rounded border-slate-300 text-[#0F2D59]">
                                    <span>Decade Bell</span>
                                </label>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5 text-[11px]">
                            <div>
                                <label class="block font-bold text-slate-500 mb-0.5">Audio Language</label>
                                <select id="pycAudioLang" onchange="pycSaveRosaryState()" class="pyc-input py-1.5 text-xs bg-white">
                                    <option value="en">English</option>
                                    <option value="la">Latin (Latina)</option>
                                    <option value="both">English &amp; Latin</option>
                                </select>
                            </div>
                            <div>
                                <label class="block font-bold text-slate-500 mb-0.5">Leader Voice</label>
                                <select id="pycVoiceLeader" onchange="pycSaveRosaryState()" class="pyc-input py-1.5 text-xs bg-white">
                                    <option value="">Default System Voice</option>
                                </select>
                            </div>
                            <div>
                                <label class="block font-bold text-slate-500 mb-0.5">Response Voice (2nd Half)</label>
                                <select id="pycVoiceResponse" onchange="pycSaveRosaryState()" class="pyc-input py-1.5 text-xs bg-white">
                                    <option value="solo">Same as Leader (Solo)</option>
                                </select>
                            </div>
                            <div>
                                <label class="block font-bold text-slate-500 mb-0.5">Prayer Pace</label>
                                <select id="pycAudioRate" onchange="pycSaveRosaryState()" class="pyc-input py-1.5 text-xs bg-white">
                                    <option value="0.8">Contemplative (0.8x)</option>
                                    <option value="0.95" selected>Natural (0.95x)</option>
                                    <option value="1.05">Standard (1.05x)</option>
                                    <option value="1.2">Brisk (1.2x)</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Mystery Meditation Strip (shown during decades) -->
                    <div id="pycRosaryMysteryBox" class="hidden rounded-xl bg-amber-50/70 border border-amber-200 p-3.5 space-y-1">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span id="pycRosaryMysteryName" class="text-xs font-extrabold text-[#0B2545]"></span>
                            <span id="pycRosaryMysteryScripture" class="text-[11px] font-bold text-amber-800"></span>
                        </div>
                        <p id="pycRosaryMysteryMeditation" class="text-xs text-slate-700"></p>
                        <p id="pycRosaryMysteryFruit" class="text-[11px] font-semibold text-amber-900"></p>
                    </div>

                    <!-- Prayer Text (EN + LA) -->
                    <div class="pyc-prayer-columns grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div class="pyc-lang-en rounded-xl bg-slate-50 border border-slate-200 p-4 space-y-1.5">
                            <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">English</span>
                            <p id="pycRosaryPrayerEn" class="text-sm leading-relaxed text-slate-800"></p>
                        </div>
                        <div class="pyc-lang-la rounded-xl bg-amber-50/40 border border-amber-200/80 p-4 space-y-1.5">
                            <span class="text-[10px] font-extrabold uppercase tracking-wider text-amber-700">Latina</span>
                            <p id="pycRosaryPrayerLa" class="text-sm leading-relaxed italic text-slate-800"></p>
                        </div>
                    </div>

                    <!-- Navigation Controls -->
                    <div class="pt-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-2">
                            <button type="button" onclick="pycRosaryStep(-1)" class="btn-pyc-outline px-4 py-2 text-xs">
                                &larr; Previous Bead
                            </button>
                            <button type="button" onclick="pycRosaryStep(1)" class="btn-pyc-primary px-5 py-2 text-xs">
                                Next Bead &rarr;
                            </button>
                        </div>
                        <button type="button" onclick="pycRosaryStartOver()" class="text-xs font-bold text-rose-600 hover:text-rose-800 cursor-pointer">
                            Start Over
                        </button>
                    </div>
                </div>

                <!-- Right 5 Cols: Actual Interactive Clickable SVG Rosary -->
                <div class="lg:col-span-5 pyc-card p-4 sm:p-5 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <h3 class="text-sm font-extrabold text-[#0B2545]">Interactive Holy Rosary</h3>
                            <p class="text-[11px] text-slate-500">Click the Crucifix, Medal, or any bead to pray. Use &larr; / &rarr; keys to step.</p>
                        </div>
                        <span class="px-2 py-0.5 rounded-full bg-amber-50 border border-amber-200 text-[10px] font-bold text-amber-800">
                            59 Beads
                        </span>
                    </div>

                    <div class="rounded-2xl bg-gradient-to-b from-slate-50 to-sky-50/60 border border-slate-200/80 p-2 flex items-center justify-center">
                        <svg id="pycRosarySvg" viewBox="0 0 460 610" class="w-full max-w-[380px] h-auto select-none" role="img" aria-label="Interactive Catholic Rosary">
                            <defs>
                                <radialGradient id="beadActiveGrad" cx="35%" cy="30%" r="70%">
                                    <stop offset="0%" stop-color="#FEF08A"/>
                                    <stop offset="55%" stop-color="#F5C542"/>
                                    <stop offset="100%" stop-color="#B45309"/>
                                </radialGradient>
                                <radialGradient id="beadDoneGrad" cx="35%" cy="30%" r="70%">
                                    <stop offset="0%" stop-color="#6EE7B7"/>
                                    <stop offset="65%" stop-color="#10B981"/>
                                    <stop offset="100%" stop-color="#047857"/>
                                </radialGradient>
                                <radialGradient id="beadMajorGrad" cx="35%" cy="30%" r="70%">
                                    <stop offset="0%" stop-color="#93C5FD"/>
                                    <stop offset="55%" stop-color="#1E549F"/>
                                    <stop offset="100%" stop-color="#0B2545"/>
                                </radialGradient>
                                <radialGradient id="beadMinorGrad" cx="35%" cy="30%" r="70%">
                                    <stop offset="0%" stop-color="#FCA5A5"/>
                                    <stop offset="55%" stop-color="#B91C1C"/>
                                    <stop offset="100%" stop-color="#7F1D1D"/>
                                </radialGradient>
                                <filter id="beadGlow" x="-40%" y="-40%" width="180%" height="180%">
                                    <feDropShadow dx="0" dy="0" stdDeviation="4" flood-color="#F5C542" flood-opacity="0.9"/>
                                </filter>
                            </defs>

                            <!-- Chain & Structural Paths -->
                            <g id="pycRosaryChains" stroke="#94A3B8" stroke-width="2.2" fill="none"></g>

                            <!-- Clickable Beads, Medal & Crucifix -->
                            <g id="pycRosaryNodes"></g>
                        </svg>
                    </div>

                    <div class="flex flex-wrap items-center justify-center gap-4 text-[10px] font-semibold text-slate-500">
                        <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-[#B91C1C] inline-block"></span>Hail Mary</span>
                        <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded-full bg-[#1E549F] inline-block"></span>Our Father / Mystery</span>
                        <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-[#10B981] inline-block"></span>Completed</span>
                        <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-[#F5C542] ring-2 ring-[#0F2D59] inline-block"></span>Active</span>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <script>
        (function () {
            const mysteriesData = @json($rosaryMysteries);
            const corePrayers = @json($rosaryPrayers);
            let activeMysteryKey = @json($todayMysteryKey);
            let activeTab = 'prayers';
            let currentLang = 'both';
            let activeCategory = 'all';
            let beadIndex = 0;
            let beads = [];

            // Tabs
            window.pycSwitchPrayerTab = function (tab, skipSave = false) {
                activeTab = tab === 'rosary' ? 'rosary' : 'prayers';
                const isPrayers = activeTab === 'prayers';
                document.getElementById('pycPanelPrayers').classList.toggle('hidden', !isPrayers);
                document.getElementById('pycPanelRosary').classList.toggle('hidden', isPrayers);

                document.getElementById('pycTabBtnPrayers').className =
                    'px-4 py-2 rounded-lg text-xs font-extrabold transition cursor-pointer ' +
                    (isPrayers ? 'bg-[#0F2D59] text-white' : 'text-slate-600 hover:text-[#0F2D59]');
                document.getElementById('pycTabBtnRosary').className =
                    'px-4 py-2 rounded-lg text-xs font-extrabold transition cursor-pointer ' +
                    (!isPrayers ? 'bg-[#0F2D59] text-white' : 'text-slate-600 hover:text-[#0F2D59]');

                if (!skipSave) {
                    try {
                        history.replaceState(null, '', isPrayers ? '#prayers' : '#rosary');
                    } catch (_) {}
                    if (typeof window.pycSaveRosaryState === 'function') {
                        window.pycSaveRosaryState();
                    }
                }
            };

            // Language toggle
            window.pycSetPrayerLang = function (lang) {
                currentLang = lang;
                document.querySelectorAll('[data-lang-btn]').forEach(btn => {
                    const active = btn.getAttribute('data-lang-btn') === lang;
                    btn.className = 'px-3 py-1.5 rounded-lg cursor-pointer ' +
                        (active ? 'bg-amber-100 text-[#0B2545]' : 'text-slate-600 hover:text-[#0B2545]');
                });

                document.querySelectorAll('.pyc-lang-en').forEach(el => {
                    el.classList.toggle('hidden', lang === 'la');
                });
                document.querySelectorAll('.pyc-lang-la').forEach(el => {
                    el.classList.toggle('hidden', lang === 'en');
                });
                document.querySelectorAll('.pyc-prayer-columns').forEach(el => {
                    el.classList.toggle('sm:grid-cols-2', lang === 'both');
                });
            };

            // Category & search filter
            window.pycFilterCategory = function (cat) {
                activeCategory = cat;
                document.querySelectorAll('[data-cat-btn]').forEach(btn => {
                    const active = btn.getAttribute('data-cat-btn') === cat;
                    btn.className = 'px-3.5 py-1.5 rounded-full text-xs font-bold cursor-pointer ' +
                        (active ? 'bg-[#0F2D59] text-white' : 'bg-slate-100 text-slate-700 hover:bg-sky-50');
                });
                pycFilterPrayers();
            };

            window.pycFilterPrayers = function () {
                const q = (document.getElementById('pycPrayerSearch').value || '').trim().toLowerCase();
                document.querySelectorAll('.pyc-prayer-category').forEach(section => {
                    const cat = section.getAttribute('data-category');
                    const catMatches = activeCategory === 'all' || cat === activeCategory;
                    let visibleCards = 0;

                    section.querySelectorAll('.pyc-prayer-card').forEach(card => {
                        const text = card.getAttribute('data-search') || '';
                        const show = catMatches && (!q || text.includes(q));
                        card.classList.toggle('hidden', !show);
                        if (show) visibleCards++;
                    });

                    section.classList.toggle('hidden', visibleCards === 0);
                });
            };

            window.pycCopyPrayer = async function (btn, text) {
                try {
                    await navigator.clipboard.writeText(text);
                    const orig = btn.textContent;
                    btn.textContent = 'Copied!';
                    setTimeout(() => { btn.textContent = orig; }, 1500);
                } catch (_) {}
            };

            // Rosary Builder (mapped 1:1 to physical Rosary SVG coordinates)
            function loopPoint(slotIdx, totalSlots) {
                const cx = 230, cy = 195, rx = 166, ry = 152;
                const startA = Math.PI * 0.56;
                const endA = Math.PI * 2.44;
                const angle = startA + ((endA - startA) * slotIdx) / (totalSlots - 1);
                return {
                    x: Math.round(cx + rx * Math.cos(angle)),
                    y: Math.round(cy + ry * Math.sin(angle)),
                };
            }

            function buildRosaryBeads(mysteryKey) {
                const set = mysteriesData[mysteryKey];
                const list = [];

                // Crucifix (Sign of the Cross + Apostles' Creed)
                list.push({ group: 'Opening', prayerKey: 'sign_of_the_cross', label: 'Crucifix: Sign of the Cross', prayer: corePrayers.sign_of_the_cross, kind: 'crucifix', x: 230, y: 558 });
                list.push({ group: 'Opening', prayerKey: 'apostles_creed', label: 'Crucifix: Apostles’ Creed', prayer: corePrayers.apostles_creed, kind: 'crucifix', x: 230, y: 558 });

                // Stem (Our Father -> 3 Hail Marys -> Glory Be)
                list.push({ group: 'Opening', prayerKey: 'our_father', label: 'Opening Bead: Our Father', prayer: corePrayers.our_father, kind: 'major', x: 230, y: 500 });
                list.push({ group: 'Opening', prayerKey: 'hail_mary', label: 'Faith: 1st Hail Mary', prayer: corePrayers.hail_mary, kind: 'minor', x: 230, y: 468 });
                list.push({ group: 'Opening', prayerKey: 'hail_mary', label: 'Hope: 2nd Hail Mary', prayer: corePrayers.hail_mary, kind: 'minor', x: 230, y: 443 });
                list.push({ group: 'Opening', prayerKey: 'hail_mary', label: 'Charity: 3rd Hail Mary', prayer: corePrayers.hail_mary, kind: 'minor', x: 230, y: 418 });
                list.push({ group: 'Opening', prayerKey: 'glory_be', label: 'Stem: Glory Be', prayer: corePrayers.glory_be, kind: 'medal', x: 230, y: 347 });

                // 54 loop slots (Decade 1 Our Father sits on top stem bead (230, 386); Decades 2-5 Our Fathers sit on loop spacers)
                let loopSlot = 0;
                const totalLoopSlots = 54;

                set.mysteries.forEach((m, dIdx) => {
                    const groupName = `Decade ${m.number}: ${m.title}`;
                    const ourFatherPos = dIdx === 0 ? { x: 230, y: 386 } : loopPoint(loopSlot++, totalLoopSlots);

                    list.push({
                        group: groupName,
                        prayerKey: 'our_father',
                        label: `${m.number}${['st','nd','rd'][m.number-1] || 'th'} Mystery — Our Father`,
                        prayer: corePrayers.our_father,
                        mystery: m,
                        kind: 'major',
                        x: ourFatherPos.x,
                        y: ourFatherPos.y,
                    });

                    let lastHmPos = ourFatherPos;
                    for (let i = 1; i <= 10; i++) {
                        const pt = loopPoint(loopSlot++, totalLoopSlots);
                        lastHmPos = pt;
                        list.push({
                            group: groupName,
                            prayerKey: 'hail_mary',
                            label: `${m.title} — Hail Mary ${i} of 10`,
                            prayer: corePrayers.hail_mary,
                            mystery: m,
                            kind: 'minor',
                            x: pt.x,
                            y: pt.y,
                        });
                    }

                    list.push({
                        group: groupName,
                        prayerKey: 'glory_be',
                        label: `${m.title} — Glory Be`,
                        prayer: corePrayers.glory_be,
                        mystery: m,
                        kind: 'chain',
                        x: lastHmPos.x,
                        y: lastHmPos.y,
                    });
                    list.push({
                        group: groupName,
                        prayerKey: 'fatima_prayer',
                        label: `${m.title} — Fatima Prayer`,
                        prayer: corePrayers.fatima_prayer,
                        mystery: m,
                        kind: 'chain',
                        x: lastHmPos.x,
                        y: lastHmPos.y,
                    });
                });

                // Centerpiece Medal closing prayers
                list.push({ group: 'Closing', prayerKey: 'hail_holy_queen', label: 'Medal: Hail, Holy Queen (Salve Regina)', prayer: corePrayers.hail_holy_queen, kind: 'medal', x: 230, y: 347 });
                list.push({ group: 'Closing', prayerKey: 'rosary_concluding', label: 'Medal: Concluding Rosary Prayer', prayer: corePrayers.rosary_concluding, kind: 'medal', x: 230, y: 347 });

                return list;
            }

            function renderRosary() {
                const set = mysteriesData[activeMysteryKey];
                const b = beads[beadIndex];

                document.getElementById('pycRosarySetLabel').textContent = `${set.title} • ${set.days}`;
                document.getElementById('pycRosaryStepTitle').textContent = b.label;
                document.getElementById('pycRosaryCounter').textContent = `Step ${beadIndex + 1} of ${beads.length}`;
                document.getElementById('pycRosaryProgress').style.width = `${Math.round(((beadIndex + 1) / beads.length) * 100)}%`;

                const mBox = document.getElementById('pycRosaryMysteryBox');
                if (b.mystery) {
                    mBox.classList.remove('hidden');
                    document.getElementById('pycRosaryMysteryName').textContent = `Mystery ${b.mystery.number}: ${b.mystery.title}`;
                    document.getElementById('pycRosaryMysteryScripture').textContent = b.mystery.scripture;
                    document.getElementById('pycRosaryMysteryMeditation').textContent = b.mystery.meditation;
                    document.getElementById('pycRosaryMysteryFruit').textContent = `Fruit of the Mystery: ${b.mystery.fruit}`;
                } else {
                    mBox.classList.add('hidden');
                }

                document.getElementById('pycRosaryPrayerEn').textContent = b.prayer.english;
                document.getElementById('pycRosaryPrayerLa').textContent = b.prayer.latin;

                // Render Physical SVG Rosary
                const chainsEl = document.getElementById('pycRosaryChains');
                const nodesEl = document.getElementById('pycRosaryNodes');

                // Chain path: oval loop + vertical stem
                chainsEl.innerHTML = `
                    <ellipse cx="230" cy="195" rx="166" ry="152" stroke="#94A3B8" stroke-width="2.2" />
                    <line x1="230" y1="347" x2="230" y2="532" stroke="#94A3B8" stroke-width="2.2" />
                `;

                // Build unique physical nodes (beads + crucifix + medal)
                const physicalNodes = [];
                beads.forEach((item, idx) => {
                    if (item.kind === 'chain') return;
                    const existing = physicalNodes.find(n => n.x === item.x && n.y === item.y && n.kind === item.kind);
                    if (existing) {
                        existing.indices.push(idx);
                    } else {
                        physicalNodes.push({ ...item, indices: [idx] });
                    }
                });

                let svgHtml = '';

                physicalNodes.forEach(node => {
                    const isActive = node.indices.includes(beadIndex);
                    const maxIdx = Math.max(...node.indices);
                    const isDone = !isActive && beadIndex > maxIdx;
                    const jumpTo = node.indices[0];

                    if (node.kind === 'crucifix') {
                        const stroke = isActive ? '#F5C542' : (isDone ? '#10B981' : '#475569');
                        const fill = isActive ? '#0F2D59' : '#E2E8F0';
                        svgHtml += `
                            <g onclick="pycJumpBead(${jumpTo})" class="cursor-pointer" ${isActive ? 'filter="url(#beadGlow)"' : ''}>
                                <title>Crucifix: Sign of the Cross &amp; Apostles' Creed</title>
                                <circle cx="230" cy="558" r="28" fill="transparent" />
                                <rect x="225" y="528" width="10" height="62" rx="3" fill="${fill}" stroke="${stroke}" stroke-width="2.2"/>
                                <rect x="206" y="542" width="48" height="10" rx="3" fill="${fill}" stroke="${stroke}" stroke-width="2.2"/>
                                <circle cx="230" cy="547" r="3" fill="${isActive ? '#F5C542' : stroke}"/>
                            </g>
                        `;
                        return;
                    }

                    if (node.kind === 'medal') {
                        const stroke = isActive ? '#F5C542' : (isDone ? '#10B981' : '#1E549F');
                        const fill = isActive ? '#0F2D59' : '#F8FAFC';
                        svgHtml += `
                            <g onclick="pycJumpBead(${jumpTo})" class="cursor-pointer" ${isActive ? 'filter="url(#beadGlow)"' : ''}>
                                <title>Centerpiece Medal: Glory Be / Hail, Holy Queen</title>
                                <ellipse cx="230" cy="347" rx="14" ry="17" fill="${fill}" stroke="${stroke}" stroke-width="2.6"/>
                                <text x="230" y="352" text-anchor="middle" font-size="13" font-weight="bold" fill="${isActive ? '#F5C542' : stroke}">M</text>
                            </g>
                        `;
                        return;
                    }

                    const radius = node.kind === 'major' ? 9.5 : 6.2;
                    let fillUrl = node.kind === 'major' ? 'url(#beadMajorGrad)' : 'url(#beadMinorGrad)';
                    if (isActive) fillUrl = 'url(#beadActiveGrad)';
                    else if (isDone) fillUrl = 'url(#beadDoneGrad)';

                    const ring = isActive
                        ? `<circle cx="${node.x}" cy="${node.y}" r="${radius + 4}" fill="none" stroke="#0F2D59" stroke-width="2.2" />`
                        : '';

                    svgHtml += `
                        <g onclick="pycJumpBead(${jumpTo})" class="cursor-pointer" ${isActive ? 'filter="url(#beadGlow)"' : ''}>
                            <title>${node.label}</title>
                            ${ring}
                            <circle cx="${node.x}" cy="${node.y}" r="${radius}" fill="${fillUrl}" stroke="#FFFFFF" stroke-width="1.2" />
                        </g>
                    `;
                });

                nodesEl.innerHTML = svgHtml;
            }

            const STORAGE_KEY = 'pyc_rosary_state_v1';
            const studioAudioCache = new Map();
            let parishVoices = [];
            let parishRecordings = {};
            let studioVoices = [];
            let studioEnabled = false;
            let activeAudioEl = null;
            let isPlaying = false;
            let playToken = 0;
            let availableVoices = [];

            function updatePlayUI(playing, statusText) {
                isPlaying = playing;
                document.getElementById('pycPlayIcon').classList.toggle('hidden', playing);
                document.getElementById('pycPauseIcon').classList.toggle('hidden', !playing);
                document.getElementById('pycPlayBtnLabel').textContent = playing ? 'Pause Audio' : (beadIndex > 0 ? 'Resume Audio' : 'Play Audio');
                if (statusText !== undefined) {
                    document.getElementById('pycAudioStatus').textContent = statusText;
                }
            }

            function playDecadeBell() {
                if (!document.getElementById('pycDecadeChime')?.checked) return;
                try {
                    const AudioCtx = window.AudioContext || window.webkitAudioContext;
                    if (!AudioCtx) return;
                    const ctx = new AudioCtx();
                    const osc = ctx.createOscillator();
                    const gain = ctx.createGain();
                    osc.type = 'sine';
                    osc.frequency.setValueAtTime(528, ctx.currentTime);
                    gain.gain.setValueAtTime(0.08, ctx.currentTime);
                    gain.gain.exponentialRampToValueAtTime(0.0001, ctx.currentTime + 1.1);
                    osc.connect(gain);
                    gain.connect(ctx.destination);
                    osc.start();
                    osc.stop(ctx.currentTime + 1.15);
                } catch (_) {}
            }

            function voiceHumanScore(v) {
                const name = (v.name || '').toLowerCase();
                let score = 0;
                if (name.includes('natural') || name.includes('neural') || name.includes('online')) score += 100;
                if (name.includes('google')) score += 75;
                if (['samantha', 'daniel', 'karen', 'moira', 'serena', 'aria', 'jenny', 'guy', 'ryan', 'sonia', 'libby'].some(n => name.includes(n))) score += 50;
                if (name.includes('enhanced') || name.includes('premium')) score += 45;
                if ((v.lang || '').toLowerCase().startsWith('en')) score += 20;
                if (name.includes('espeak') || name.includes('desktop')) score -= 25;
                return score;
            }

            function populateVoices() {
                const leaderEl = document.getElementById('pycVoiceLeader');
                const respEl = document.getElementById('pycVoiceResponse');
                if (!leaderEl || !respEl) return;

                const prevLeader = leaderEl.value;
                const prevResp = respEl.value;

                availableVoices = ('speechSynthesis' in window)
                    ? [...(window.speechSynthesis.getVoices() || [])].sort((a, b) => voiceHumanScore(b) - voiceHumanScore(a))
                    : [];

                let parishHtml = '';
                if (parishVoices.length > 0) {
                    parishHtml = `<optgroup label="★ Parish Recorded Human Voices">` +
                        parishVoices.map(pv => `<option value="${pv.id}">★ ${pv.label}</option>`).join('') +
                        `</optgroup>`;
                }

                let studioHtml = '';
                if (studioEnabled && studioVoices.length > 0) {
                    studioHtml = `<optgroup label="★ Studio HD Human Voices">` +
                        studioVoices.map(sv => `<option value="${sv.id}">★ ${sv.label}</option>`).join('') +
                        `</optgroup>`;
                }

                const naturalVoices = availableVoices.filter(v => voiceHumanScore(v) >= 60);
                const standardVoices = availableVoices.filter(v => voiceHumanScore(v) < 60);

                const naturalHtml = naturalVoices.length > 0
                    ? `<optgroup label="★ Natural Neural Voices">` +
                      naturalVoices.map(v => `<option value="${v.voiceURI}">★ ${v.name} (${v.lang})</option>`).join('') +
                      `</optgroup>`
                    : '';

                const standardHtml = standardVoices.length > 0
                    ? `<optgroup label="Standard System Voices">` +
                      standardVoices.map(v => `<option value="${v.voiceURI}">${v.name} (${v.lang})</option>`).join('') +
                      `</optgroup>`
                    : '';

                leaderEl.innerHTML = `${parishHtml}${studioHtml}${naturalHtml}${standardHtml}` || '<option value="">Default System Voice</option>';
                respEl.innerHTML = `<option value="solo">Same as Leader (Solo)</option>${parishHtml}${studioHtml}${naturalHtml}${standardHtml}`;

                if (prevLeader && [...leaderEl.options].some(o => o.value === prevLeader)) {
                    leaderEl.value = prevLeader;
                } else if (parishVoices.length > 0) {
                    leaderEl.value = parishVoices[0].id;
                } else if (studioEnabled && studioVoices.length > 0) {
                    leaderEl.value = studioVoices[0].id;
                } else if (naturalVoices.length > 0) {
                    leaderEl.value = naturalVoices[0].voiceURI;
                }

                if (prevResp && [...respEl.options].some(o => o.value === prevResp)) {
                    respEl.value = prevResp;
                } else if (parishVoices.length > 1) {
                    respEl.value = parishVoices[1].id;
                } else if (studioEnabled && studioVoices.length > 1) {
                    respEl.value = studioVoices[1].id;
                } else if (naturalVoices.length > 1) {
                    respEl.value = naturalVoices[1].voiceURI;
                }
            }

            async function loadStudioVoices() {
                try {
                    const res = await fetch('{{ route('rosary.voices') }}');
                    if (!res.ok) return;
                    const data = await res.json();
                    studioEnabled = !!data.studioEnabled;
                    studioVoices = Array.isArray(data.voices) ? data.voices : [];
                    parishVoices = Array.isArray(data.parishVoices) ? data.parishVoices : [];
                    parishRecordings = data.parishRecordings || {};
                    populateVoices();
                } catch (_) {}
            }

            if ('speechSynthesis' in window) {
                populateVoices();
                window.speechSynthesis.onvoiceschanged = populateVoices;
            }
            loadStudioVoices();

            function splitCallAndResponse(text, isLatin) {
                const markers = isLatin
                    ? ['Sancta Maria,', 'Panem nostrum', 'Sicut erat']
                    : ['Holy Mary,', 'Give us this day', 'As it was in the beginning'];
                for (const m of markers) {
                    const idx = text.indexOf(m);
                    if (idx > 0) {
                        return [text.slice(0, idx).trim(), text.slice(idx).trim()];
                    }
                }
                return [text];
            }

            async function speakWithStudio(text, voiceId, rate, token) {
                const cacheKey = `${voiceId}|${rate}|${text}`;
                let audioUrl = studioAudioCache.get(cacheKey);
                if (!audioUrl) {
                    const res = await fetch('{{ route('rosary.speak') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        },
                        body: JSON.stringify({ text, voice: voiceId, speed: rate }),
                    });
                    if (!res.ok) return null;
                    const data = await res.json();
                    if (!data.available || !data.url) return null;
                    audioUrl = data.url;
                    studioAudioCache.set(cacheKey, audioUrl);
                }

                if (!isPlaying || token !== playToken) return false;

                return new Promise(resolve => {
                    const audio = new Audio(audioUrl);
                    activeAudioEl = audio;
                    audio.onended = () => {
                        activeAudioEl = null;
                        resolve(isPlaying && token === playToken);
                    };
                    audio.onerror = () => {
                        activeAudioEl = null;
                        resolve(false);
                    };
                    audio.play().catch(() => resolve(false));
                });
            }

            async function playRecordedUrl(url, rate, token) {
                if (!isPlaying || token !== playToken) return false;
                return new Promise(resolve => {
                    const audio = new Audio(url);
                    audio.playbackRate = Math.min(1.5, Math.max(0.7, rate));
                    activeAudioEl = audio;
                    audio.onended = () => {
                        activeAudioEl = null;
                        resolve(isPlaying && token === playToken);
                    };
                    audio.onerror = () => {
                        activeAudioEl = null;
                        resolve(false);
                    };
                    audio.play().catch(() => resolve(false));
                });
            }

            async function speakSegment(text, voiceURI, langCode, rate, token, prayerKey = null) {
                if (!isPlaying || token !== playToken) return false;

                if (voiceURI && voiceURI.startsWith('parish:') && prayerKey) {
                    const profile = voiceURI.split(':')[1];
                    const shortLang = langCode.startsWith('la') ? 'la' : 'en';
                    const url = parishRecordings[`${profile}:${shortLang}:${prayerKey}`];
                    if (url) {
                        return await playRecordedUrl(url, rate, token);
                    }
                }

                if (voiceURI && voiceURI.startsWith('studio:') && studioEnabled) {
                    const studioResult = await speakWithStudio(text, voiceURI, rate, token);
                    if (studioResult !== null) return studioResult;
                }

                return new Promise(resolve => {
                    if (!isPlaying || token !== playToken || !('speechSynthesis' in window)) {
                        resolve(false);
                        return;
                    }
                    const utter = new SpeechSynthesisUtterance(text);
                    utter.rate = rate;
                    utter.lang = langCode;
                    if (voiceURI && voiceURI !== 'solo' && !voiceURI.startsWith('studio:')) {
                        const found = availableVoices.find(v => v.voiceURI === voiceURI);
                        if (found) utter.voice = found;
                    } else if (availableVoices.length > 0) {
                        utter.voice = availableVoices[0];
                    }
                    utter.onend = () => resolve(isPlaying && token === playToken);
                    utter.onerror = () => resolve(false);
                    window.speechSynthesis.speak(utter);
                });
            }

            async function speakCurrentBead(token) {
                const b = beads[beadIndex];
                if (!b || !isPlaying || token !== playToken) return;

                const audioLang = document.getElementById('pycAudioLang')?.value || 'en';
                const rate = parseFloat(document.getElementById('pycAudioRate')?.value || '0.95');
                const leaderVoice = document.getElementById('pycVoiceLeader')?.value || '';
                const respSetting = document.getElementById('pycVoiceResponse')?.value || 'solo';
                const respVoice = respSetting === 'solo' ? leaderVoice : respSetting;

                if (b.mystery && b.kind === 'major') {
                    playDecadeBell();
                    const announce = `Mystery ${b.mystery.number}: ${b.mystery.title}. ${b.mystery.meditation}`;
                    document.getElementById('pycAudioStatus').textContent = `Announcing Mystery ${b.mystery.number}...`;
                    const okAnnounce = await speakSegment(announce, leaderVoice, 'en-US', rate, token);
                    if (!okAnnounce) return;
                }

                const tracks = [];
                if (audioLang === 'en' || audioLang === 'both') {
                    tracks.push({ text: b.prayer.english, lang: 'en-US', isLatin: false });
                }
                if (audioLang === 'la' || audioLang === 'both') {
                    tracks.push({ text: b.prayer.latin, lang: 'la', isLatin: true });
                }

                for (const track of tracks) {
                    const parts = respSetting === 'solo'
                        ? [track.text]
                        : splitCallAndResponse(track.text, track.isLatin);

                    for (let i = 0; i < parts.length; i++) {
                        const voice = i === 0 ? leaderVoice : respVoice;
                        document.getElementById('pycAudioStatus').textContent =
                            parts.length > 1
                                ? (i === 0 ? 'Leader speaking...' : 'Response speaking...')
                                : 'Praying...';
                        const ok = await speakSegment(parts[i], voice, track.lang, rate, token, b.prayerKey);
                        if (!ok) return;
                    }
                }

                if (!isPlaying || token !== playToken) return;

                const autoAdvance = document.getElementById('pycAutoAdvance')?.checked;
                if (autoAdvance && beadIndex < beads.length - 1) {
                    setTimeout(() => {
                        if (!isPlaying || token !== playToken) return;
                        beadIndex++;
                        renderRosary();
                        pycSaveRosaryState();
                        speakCurrentBead(token);
                    }, 450);
                } else {
                    updatePlayUI(false, beadIndex === beads.length - 1 ? 'Rosary Complete' : 'Paused');
                }
            }

            window.pycRosaryStopAudio = function (statusText = 'Paused') {
                playToken++;
                if (activeAudioEl) {
                    activeAudioEl.pause();
                    activeAudioEl = null;
                }
                if ('speechSynthesis' in window) {
                    window.speechSynthesis.cancel();
                }
                updatePlayUI(false, statusText);
            };

            window.pycRosaryTogglePlay = function () {
                if (parishVoices.length === 0 && !studioEnabled && !('speechSynthesis' in window)) {
                    updatePlayUI(false, 'Audio unsupported in this browser');
                    return;
                }
                if (isPlaying) {
                    pycRosaryStopAudio('Paused');
                    return;
                }
                if (activeAudioEl) {
                    activeAudioEl.pause();
                    activeAudioEl = null;
                }
                if ('speechSynthesis' in window) {
                    window.speechSynthesis.cancel();
                }
                const token = ++playToken;
                updatePlayUI(true, 'Starting...');
                speakCurrentBead(token);
            };

            window.pycSaveRosaryState = function () {
                try {
                    const state = {
                        activeTab,
                        mysteryKey: activeMysteryKey,
                        beadIndex,
                        audioLang: document.getElementById('pycAudioLang')?.value || 'en',
                        leaderVoice: document.getElementById('pycVoiceLeader')?.value || '',
                        responseVoice: document.getElementById('pycVoiceResponse')?.value || 'solo',
                        rate: document.getElementById('pycAudioRate')?.value || '0.95',
                        autoAdvance: !!document.getElementById('pycAutoAdvance')?.checked,
                        decadeChime: !!document.getElementById('pycDecadeChime')?.checked,
                    };
                    localStorage.setItem(STORAGE_KEY, JSON.stringify(state));
                } catch (_) {}
            };

            function applySavedRosaryState() {
                try {
                    const params = new URLSearchParams(window.location.search);
                    const queryMystery = params.get('mystery');
                    const hashTab = window.location.hash === '#rosary' ? 'rosary' : (window.location.hash === '#prayers' ? 'prayers' : null);
                    const raw = localStorage.getItem(STORAGE_KEY);
                    const s = raw ? JSON.parse(raw) : {};
                    const restoredTab = hashTab || s.activeTab;
                    if (restoredTab === 'rosary' || restoredTab === 'prayers') {
                        pycSwitchPrayerTab(restoredTab, true);
                    }
                    if (queryMystery && mysteriesData[queryMystery]) {
                        activeMysteryKey = queryMystery;
                        beadIndex = 0;
                        beads = buildRosaryBeads(activeMysteryKey);
                        return;
                    }
                    if (!raw) return;
                    if (s.mysteryKey && mysteriesData[s.mysteryKey]) {
                        activeMysteryKey = s.mysteryKey;
                        beads = buildRosaryBeads(activeMysteryKey);
                    }
                    if (typeof s.beadIndex === 'number' && s.beadIndex >= 0 && s.beadIndex < beads.length) {
                        beadIndex = s.beadIndex;
                    }
                    if (s.audioLang) document.getElementById('pycAudioLang').value = s.audioLang;
                    if (s.rate) document.getElementById('pycAudioRate').value = s.rate;
                    if (typeof s.autoAdvance === 'boolean') document.getElementById('pycAutoAdvance').checked = s.autoAdvance;
                    if (typeof s.decadeChime === 'boolean') document.getElementById('pycDecadeChime').checked = s.decadeChime;
                    setTimeout(() => {
                        if (s.leaderVoice) document.getElementById('pycVoiceLeader').value = s.leaderVoice;
                        if (s.responseVoice) document.getElementById('pycVoiceResponse').value = s.responseVoice;
                    }, 250);

                    if (beadIndex > 0) {
                        const banner = document.getElementById('pycRosaryResumeBanner');
                        document.getElementById('pycRosaryResumeText').textContent =
                            `Resumed from Step ${beadIndex + 1} of ${beads.length} (${mysteriesData[activeMysteryKey].title})`;
                        banner.classList.remove('hidden');
                    }
                } catch (_) {}
            }

            function refreshMysteryButtons() {
                document.querySelectorAll('[data-mystery-btn]').forEach(btn => {
                    const active = btn.getAttribute('data-mystery-btn') === activeMysteryKey;
                    btn.className = 'text-left pyc-card p-4 transition cursor-pointer border-2 ' +
                        (active ? 'border-[#0F2D59] bg-sky-50/60' : 'border-transparent hover:border-slate-300');
                });
            }

            window.pycSelectMystery = function (key) {
                pycRosaryStopAudio('Ready');
                activeMysteryKey = key;
                beadIndex = 0;
                beads = buildRosaryBeads(key);
                document.getElementById('pycRosaryResumeBanner').classList.add('hidden');
                refreshMysteryButtons();
                renderRosary();
                pycSaveRosaryState();
            };

            window.pycRosaryStep = function (delta) {
                const wasPlaying = isPlaying;
                if (wasPlaying) {
                    playToken++;
                    window.speechSynthesis?.cancel();
                }
                beadIndex = Math.max(0, Math.min(beads.length - 1, beadIndex + delta));
                document.getElementById('pycRosaryResumeBanner').classList.add('hidden');
                renderRosary();
                updatePlayUI(wasPlaying, wasPlaying ? 'Playing...' : 'Ready');
                pycSaveRosaryState();
                if (wasPlaying) speakCurrentBead(playToken);
            };

            window.pycJumpBead = function (idx) {
                const wasPlaying = isPlaying;
                if (wasPlaying) {
                    playToken++;
                    window.speechSynthesis?.cancel();
                }
                beadIndex = idx;
                document.getElementById('pycRosaryResumeBanner').classList.add('hidden');
                renderRosary();
                updatePlayUI(wasPlaying, wasPlaying ? 'Playing...' : 'Ready');
                pycSaveRosaryState();
                if (wasPlaying) speakCurrentBead(playToken);
            };

            window.pycRosaryStartOver = function () {
                pycRosaryStopAudio('Ready');
                beadIndex = 0;
                document.getElementById('pycRosaryResumeBanner').classList.add('hidden');
                renderRosary();
                updatePlayUI(false, 'Ready');
                pycSaveRosaryState();
            };

            document.addEventListener('keydown', function (e) {
                const rosaryVisible = !document.getElementById('pycPanelRosary').classList.contains('hidden');
                if (!rosaryVisible) return;
                if (e.key === 'ArrowRight') pycRosaryStep(1);
                if (e.key === 'ArrowLeft') pycRosaryStep(-1);
                if (e.code === 'Space' && !['INPUT', 'SELECT', 'TEXTAREA', 'BUTTON'].includes(document.activeElement?.tagName)) {
                    e.preventDefault();
                    pycRosaryTogglePlay();
                }
            });

            beads = buildRosaryBeads(activeMysteryKey);
            applySavedRosaryState();
            refreshMysteryButtons();
            renderRosary();
            updatePlayUI(false, 'Ready');
        })();
    </script>
</body>
</html>
