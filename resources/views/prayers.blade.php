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

    <!-- Top Royal Navy Header (Sticky App Bar) -->
    <header class="sticky top-0 z-30 bg-gradient-to-r from-[#071B3A]/95 via-[#0F3060]/95 to-[#1A4B90]/95 backdrop-blur-xl text-white border-b-2 border-[#F5C542]">
        <div class="mx-auto max-w-[1440px] px-3.5 sm:px-6 lg:px-8 py-2.5 sm:py-4 flex items-center justify-between gap-2 sm:gap-4">
            <div class="flex items-center gap-2 min-w-0">
                <a href="{{ route('home') }}" class="md:hidden pyc-tap inline-flex items-center justify-center h-9 w-9 rounded-xl bg-white/10 text-sky-100 hover:bg-white/20 shrink-0" aria-label="Back to Home">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5"/></svg>
                </a>
                <a href="{{ route('home') }}" class="focus:outline-none min-w-0 shrink-0 hidden md:block">
                    <x-pyc-logo variant="dark" subtitle="Church Youth Council" size="sm" />
                </a>
                <div class="md:hidden min-w-0">
                    <p class="text-[10px] font-extrabold uppercase tracking-wider text-[#F5C542] leading-none">Spiritual Treasury</p>
                    <p class="text-sm font-extrabold text-white truncate">Prayers &amp; Rosary</p>
                </div>
            </div>

            <div class="flex items-center gap-2 sm:gap-5 shrink-0">
                <a href="{{ route('home') }}" class="hidden md:inline text-xs font-semibold text-sky-100 hover:text-[#F5C542] transition">&larr; Home</a>
                <a href="{{ route('readings') }}" class="hidden md:inline text-xs font-semibold text-sky-100 hover:text-[#F5C542] transition">Daily Readings</a>
                <a href="{{ route('books') }}" class="hidden md:inline text-xs font-semibold text-sky-100 hover:text-[#F5C542] transition">Catholic Books</a>
                <a href="{{ route('gallery') }}" class="hidden md:inline text-xs font-semibold text-sky-100 hover:text-[#F5C542] transition">Gallery</a>
                @auth
                    <a href="{{ route('dashboard') }}" class="pyc-tap btn-pyc-gold px-3.5 sm:px-5 py-1.5 sm:py-2 text-[11px] sm:text-xs whitespace-nowrap">Portal</a>
                @else
                    <a href="{{ route('login') }}" class="pyc-tap btn-pyc-gold px-3.5 sm:px-5 py-1.5 sm:py-2 text-[11px] sm:text-xs whitespace-nowrap">Sign In</a>
                @endauth
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-[1440px] px-3.5 sm:px-6 lg:px-8 pt-5 pb-24 sm:py-8 space-y-5 sm:space-y-6">
        <!-- Hero Intro + Main Tabs -->
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-3 sm:gap-4">
            <div class="hidden sm:block">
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
            <div class="pyc-card p-3 sm:p-4 flex flex-col md:flex-row md:items-center justify-between gap-2.5 sm:gap-3">
                <div class="flex flex-nowrap sm:flex-wrap overflow-x-auto no-scrollbar items-center gap-2 pb-0.5 sm:pb-0">
                    <button type="button" data-cat-btn="all" onclick="pycFilterCategory('all')"
                            class="pyc-tap shrink-0 whitespace-nowrap px-3.5 py-1.5 rounded-full text-xs font-bold bg-[#0F2D59] text-white cursor-pointer">
                        All Categories
                    </button>
                    @foreach($prayerCategories as $cat)
                        <button type="button" data-cat-btn="{{ $cat['key'] }}" onclick="pycFilterCategory('{{ $cat['key'] }}')"
                                class="pyc-tap shrink-0 whitespace-nowrap px-3.5 py-1.5 rounded-full text-xs font-bold bg-slate-100 text-slate-700 hover:bg-sky-50 cursor-pointer">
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

            <!-- Angelus Reminders Banner -->
            <div class="pyc-card p-4 sm:p-5 border-l-4 border-l-[#F5C542] flex flex-wrap items-center justify-between gap-3">
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-xs font-extrabold text-[#0B2545]">&#128276; Daily Angelus Reminders (6:00 AM &bull; 12:00 PM &bull; 6:00 PM)</span>
                        <span data-angelus-status class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[10px] font-extrabold">Not Enabled</span>
                    </div>
                    <p class="text-[11px] text-slate-500">Allow device notifications for solemn church bells, mobile buzz, and the full Angelus voice player.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" onclick="window.pycEnableAngelusReminders && window.pycEnableAngelusReminders()"
                            class="px-3.5 py-2 rounded-xl bg-[#0F2D59] text-[#F5C542] text-xs font-extrabold hover:bg-[#1E549F] cursor-pointer">
                        Enable Device Alerts
                    </button>
                    <button type="button" onclick="window.pycOpenAngelusModal && window.pycOpenAngelusModal(true, 'The Angelus')"
                            class="px-3.5 py-2 rounded-xl border border-amber-300 bg-amber-50 text-amber-900 text-xs font-extrabold hover:bg-amber-100 cursor-pointer">
                        Pray Angelus Now
                    </button>
                </div>
            </div>

            <!-- Categories & Prayer Cards -->
            <div class="space-y-8">
                @foreach($prayerCategories as $cat)
                    <div class="pyc-prayer-category space-y-3" data-category="{{ $cat['key'] }}">
                        <div class="border-b border-slate-200 pb-2">
                            <h2 class="text-base sm:text-lg font-extrabold text-[#0B2545]">{{ $cat['name'] }}</h2>
                            <p class="hidden sm:block text-xs text-slate-500">{{ $cat['description'] }}</p>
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
        <section id="pycPanelRosary" class="hidden space-y-4 sm:space-y-6">
            <!-- Mystery Selector Bar (Compact Horizontal Snap Strip on Mobile) -->
            <div class="pyc-snap-grid grid-cols-1 sm:grid sm:grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-3">
                @foreach($rosaryMysteries as $key => $set)
                    <button type="button" data-mystery-btn="{{ $key }}" onclick="pycSelectMystery('{{ $key }}')"
                            class="pyc-tap text-left pyc-card p-3 sm:p-4 transition cursor-pointer border-2 {{ $key === $todayMysteryKey ? 'border-[#0F2D59] bg-sky-50/60' : 'border-transparent hover:border-slate-300' }}">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-extrabold text-[#0B2545]">{{ $set['title'] }}</span>
                            @if($key === $todayMysteryKey)
                                <span class="px-2 py-0.5 rounded-full bg-[#F5C542] text-[#0B2545] text-[10px] font-extrabold shrink-0">Today</span>
                            @endif
                        </div>
                        <p class="text-[11px] font-bold text-[#1E549F] mt-0.5">{{ $set['days'] }}</p>
                        <p class="hidden sm:block text-[11px] text-slate-500 mt-1">{{ $set['description'] }}</p>
                    </button>
                @endforeach
            </div>

            <!-- Interactive Rosary Workspace -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-6 items-start">
                <!-- Left 7 Cols: Active Bead & Prayer Card -->
                <div class="lg:col-span-7 pyc-card p-4 sm:p-6 space-y-3.5 sm:space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2.5 sm:pb-3">
                        <div class="min-w-0">
                            <p id="pycRosarySetLabel" class="text-[10px] sm:text-[11px] font-extrabold uppercase tracking-wider text-[#1E549F]"></p>
                            <h2 id="pycRosaryStepTitle" class="text-base sm:text-xl font-extrabold text-[#0B2545] truncate"></h2>
                        </div>
                        <span id="pycRosaryCounter" class="px-2.5 sm:px-3 py-1 rounded-full bg-[#0F2D59] text-[#F5C542] text-[11px] sm:text-xs font-extrabold shrink-0">
                            Bead 1 of 62
                        </span>
                    </div>

                    <!-- Progress Bar & Saved Session Banner -->
                    <div class="space-y-2">
                        <div class="h-2 w-full rounded-full bg-slate-100 overflow-hidden">
                            <div id="pycRosaryProgress" class="h-full bg-[#0F2D59] transition-all duration-300" style="width: 2%"></div>
                        </div>
                        <div id="pycRosaryResumeBanner" class="hidden rounded-xl bg-emerald-50 border border-emerald-200 px-3 py-1.5 flex flex-wrap items-center justify-between gap-2 text-xs">
                            <span class="font-semibold text-emerald-900">
                                <span class="font-extrabold">Saved:</span> <span id="pycRosaryResumeText"></span>
                            </span>
                            <button type="button" onclick="pycRosaryStartOver()" class="font-extrabold text-rose-700 hover:underline cursor-pointer">
                                Start Over
                            </button>
                        </div>
                    </div>

                    <!-- Compact Audio Controls + Settings Modal Trigger -->
                    <div class="rounded-xl bg-slate-50 border border-slate-200/90 px-3 py-2.5 flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2 min-w-0">
                            <button type="button" id="pycRosaryPlayBtn" onclick="pycRosaryTogglePlay()"
                                    class="pyc-tap inline-flex items-center gap-1.5 rounded-full bg-[#0F2D59] hover:bg-[#16407B] text-white px-3.5 sm:px-4 py-1.5 sm:py-2 text-xs font-extrabold shadow-xs transition cursor-pointer shrink-0">
                                <svg id="pycPlayIcon" class="h-4 w-4 text-[#F5C542]" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                                <svg id="pycPauseIcon" class="hidden h-4 w-4 text-[#F5C542]" fill="currentColor" viewBox="0 0 24 24"><path d="M6 19h4V5H6v14zm8-14v14h4V5h-4z"/></svg>
                                <span id="pycPlayBtnLabel">Play Audio</span>
                            </button>
                            <span id="pycAudioStatus" class="text-[11px] font-semibold text-slate-500 truncate">Ready</span>
                        </div>

                        <button type="button"
                                onclick="window.pycToggleRosarySettings(true)"
                                class="pyc-tap inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-bold text-[#0F2D59] hover:bg-sky-50 shadow-2xs cursor-pointer shrink-0"
                                title="Rosary Preferences">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.325.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 0 1 1.37.49l1.296 2.247a1.125 1.125 0 0 1-.26 1.431l-1.003.827c-.293.241-.438.613-.43.992a7.723 7.723 0 0 1 0 .255c-.008.378.137.75.43.991l1.004.827c.424.35.534.955.26 1.43l-1.298 2.247a1.125 1.125 0 0 1-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.47 6.47 0 0 1-.22.128c-.331.183-.581.495-.644.869l-.213 1.281c-.09.543-.56.94-1.11.94h-2.594c-.55 0-1.019-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 0 1-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 0 1-1.369-.49l-1.297-2.247a1.125 1.125 0 0 1 .26-1.431l1.004-.827c.292-.24.437-.613.43-.991a6.932 6.932 0 0 1 0-.255c.007-.38-.138-.751-.43-.992l-1.004-.827a1.125 1.125 0 0 1-.26-1.43l1.297-2.247a1.125 1.125 0 0 1 1.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.086.22-.128.332-.183.582-.495.644-.869l.214-1.28Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg>
                            <span>Settings</span>
                        </button>
                    </div>

                    <!-- Rosary Preferences Modal -->
                    <div id="pycRosarySettingsModal"
                         class="fixed inset-0 z-[75] hidden items-center justify-center bg-slate-950/60 backdrop-blur-sm p-4"
                         onclick="if (event.target === this) window.pycToggleRosarySettings(false)">
                        <div class="w-full max-w-md rounded-3xl bg-white border border-slate-200 shadow-2xl overflow-hidden">
                            <div class="bg-[#0F2D59] px-5 py-4 text-white border-b-2 border-[#F5C542] flex items-center justify-between">
                                <div>
                                    <p class="text-[10px] font-extrabold uppercase tracking-wider text-[#F5C542]">Interactive Rosary</p>
                                    <h3 class="text-sm font-extrabold">Rosary Preferences</h3>
                                </div>
                                <button type="button" onclick="window.pycToggleRosarySettings(false)" class="rounded-lg p-1 text-sky-200 hover:bg-white/10 hover:text-white text-lg leading-none cursor-pointer">&times;</button>
                            </div>
                            <div class="p-5 space-y-4 text-xs">
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <label class="block font-bold text-slate-600 mb-1">Audio Language</label>
                                        <select id="pycAudioLang" onchange="pycSaveRosaryState()" class="pyc-input py-2 text-xs bg-white">
                                            <option value="en">English</option>
                                            <option value="la">Latin (Latina)</option>
                                            <option value="both">English &amp; Latin</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block font-bold text-slate-600 mb-1">Prayer Pace</label>
                                        <select id="pycAudioRate" onchange="pycSaveRosaryState()" class="pyc-input py-2 text-xs bg-white">
                                            <option value="0.8">Contemplative (0.8x)</option>
                                            <option value="0.95" selected>Natural (0.95x)</option>
                                            <option value="1.05">Standard (1.05x)</option>
                                            <option value="1.2">Brisk (1.2x)</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="space-y-2.5 pt-1 border-t border-slate-100">
                                    <label class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 px-3.5 py-2.5 cursor-pointer">
                                        <span class="font-bold text-slate-700">Auto-Advance Beads</span>
                                        <input type="checkbox" id="pycAutoAdvance" checked onchange="pycSaveRosaryState()" class="h-4 w-4 rounded border-slate-300 text-[#0F2D59]">
                                    </label>
                                    <label class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 px-3.5 py-2.5 cursor-pointer">
                                        <span class="font-bold text-slate-700">Decade Bell Chime</span>
                                        <input type="checkbox" id="pycDecadeChime" checked onchange="pycSaveRosaryState()" class="h-4 w-4 rounded border-slate-300 text-[#0F2D59]">
                                    </label>
                                    <div class="rounded-xl border border-slate-200 px-3.5 py-2.5 flex items-center justify-between gap-3">
                                        <label class="inline-flex items-center gap-2 font-bold text-slate-700 cursor-pointer">
                                            <input type="checkbox" id="pycBgBells" onchange="pycToggleBgBells(); pycSaveRosaryState();" class="h-4 w-4 rounded border-slate-300 text-[#0F2D59]">
                                            <span>Background Church Bells</span>
                                        </label>
                                        <select id="pycBgBellsVol" onchange="pycSaveRosaryState()" title="Church Bells Volume"
                                                class="rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-[11px] font-bold text-slate-700">
                                            <option value="0.04">Soft</option>
                                            <option value="0.08" selected>Gentle</option>
                                            <option value="0.14">Present</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                                    @if(auth()->check() && auth()->user()->can('settings.manage'))
                                        <a href="{{ route('admin.rosary-studio.index') }}" class="text-[11px] font-bold text-[#1E549F] hover:underline">
                                            Configure Rosary Voices in Studio &rarr;
                                        </a>
                                    @else
                                        <span></span>
                                    @endif
                                    <button type="button" onclick="window.pycToggleRosarySettings(false)" class="btn-pyc-primary py-2 px-5 text-xs cursor-pointer">
                                        Done
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <script>
                        window.pycToggleRosarySettings = function (open) {
                            const m = document.getElementById('pycRosarySettingsModal');
                            if (!m) return;
                            m.classList.toggle('hidden', !open);
                            m.classList.toggle('flex', !!open);
                        };
                    </script>

                    {{-- Voice selection is governed centrally by Admin Rosary Studio --}}
                    <input type="hidden" id="pycVoiceLeader" value="">
                    <input type="hidden" id="pycVoiceResponse" value="solo">
                    <p id="pycVoiceEngineHint" class="hidden"></p>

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
            let neuralVoices = [];
            let neuralEnabled = false;
            let studioVoices = [];
            let studioEnabled = false;
            let activeAudioEl = null;
            let activeChorusEls = [];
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

            let bgBellsTimer = null;
            let bgBellsStep = 0;
            const BELL_NOTES = [293.66, 369.99, 440.00]; // D4, F#4, A4 warm cathedral triad

            function ringChurchBell(fundamental) {
                try {
                    const AudioCtx = window.AudioContext || window.webkitAudioContext;
                    if (!AudioCtx) return;
                    const ctx = new AudioCtx();
                    const master = parseFloat(document.getElementById('pycBgBellsVol')?.value || '0.08');
                    const partials = [
                        { ratio: 1.0, amp: 1.0, dur: 4.2 },
                        { ratio: 2.0, amp: 0.55, dur: 3.1 },
                        { ratio: 2.4, amp: 0.42, dur: 2.4 },
                        { ratio: 3.0, amp: 0.28, dur: 1.8 },
                        { ratio: 4.0, amp: 0.16, dur: 1.3 },
                    ];

                    partials.forEach(p => {
                        const osc = ctx.createOscillator();
                        const gain = ctx.createGain();
                        osc.type = 'sine';
                        osc.frequency.setValueAtTime(fundamental * p.ratio, ctx.currentTime);
                        gain.gain.setValueAtTime(0.0001, ctx.currentTime);
                        gain.gain.linearRampToValueAtTime(master * p.amp, ctx.currentTime + 0.02);
                        gain.gain.exponentialRampToValueAtTime(0.0001, ctx.currentTime + p.dur);
                        osc.connect(gain);
                        gain.connect(ctx.destination);
                        osc.start();
                        osc.stop(ctx.currentTime + p.dur + 0.05);
                    });

                    setTimeout(() => { ctx.close().catch(() => {}); }, 4500);
                } catch (_) {}
            }

            window.pycToggleBgBells = function () {
                const enabled = !!document.getElementById('pycBgBells')?.checked;
                if (bgBellsTimer) {
                    clearInterval(bgBellsTimer);
                    bgBellsTimer = null;
                }
                if (!enabled) return;

                ringChurchBell(BELL_NOTES[bgBellsStep % BELL_NOTES.length]);
                bgBellsStep++;

                bgBellsTimer = setInterval(() => {
                    if (!document.getElementById('pycBgBells')?.checked) {
                        clearInterval(bgBellsTimer);
                        bgBellsTimer = null;
                        return;
                    }
                    ringChurchBell(BELL_NOTES[bgBellsStep % BELL_NOTES.length]);
                    bgBellsStep++;
                }, 12000);
            };

            function voiceHumanScore(v, targetLang = 'en') {
                const name = (v.name || '').toLowerCase();
                const lang = (v.lang || '').toLowerCase();
                let score = 0;
                if (name.includes('natural') || name.includes('neural') || name.includes('online')) score += 100;
                if (name.includes('google')) score += 75;
                if (['samantha', 'daniel', 'karen', 'moira', 'serena', 'aria', 'jenny', 'guy', 'ryan', 'sonia', 'libby', 'elsa', 'diego', 'isabella', 'alice', 'luca'].some(n => name.includes(n))) score += 50;
                if (name.includes('enhanced') || name.includes('premium')) score += 45;

                if (targetLang === 'la') {
                    if (lang.startsWith('la')) score += 90;
                    else if (lang.startsWith('it')) score += 80; // Ecclesiastical Roman Latin pronunciation
                    else if (lang.startsWith('es')) score += 40;
                    else if (lang.startsWith('en')) score += 10;
                } else {
                    if (lang.startsWith('en')) score += 25;
                }

                if (name.includes('espeak') || name.includes('desktop')) score -= 25;
                return score;
            }

            function resolveBestVoiceForLang(langCode, preferredURI) {
                if (!availableVoices.length) return null;
                const isLatin = langCode.startsWith('la');

                if (preferredURI && preferredURI !== 'solo' && preferredURI !== 'chorus:congregation' && !preferredURI.startsWith('studio:') && !preferredURI.startsWith('church:')) {
                    const exact = availableVoices.find(v => v.voiceURI === preferredURI);
                    if (exact) {
                        // If praying Latin and user's selected voice is English-only, use best Latin/Italian natural voice if available
                        if (isLatin && (exact.lang || '').toLowerCase().startsWith('en')) {
                            const latinBest = [...availableVoices].sort((a, b) => voiceHumanScore(b, 'la') - voiceHumanScore(a, 'la'))[0];
                            if (latinBest && voiceHumanScore(latinBest, 'la') > voiceHumanScore(exact, 'la')) {
                                return latinBest;
                            }
                        }
                        return exact;
                    }
                }

                if (preferredURI === 'chorus:congregation') {
                    const leaderURI = document.getElementById('pycVoiceLeader')?.value || '';
                    const sorted = [...availableVoices].sort((a, b) => voiceHumanScore(b, isLatin ? 'la' : 'en') - voiceHumanScore(a, isLatin ? 'la' : 'en'));
                    return sorted.find(v => v.voiceURI !== leaderURI) || sorted[0];
                }

                const sorted = [...availableVoices].sort((a, b) => voiceHumanScore(b, isLatin ? 'la' : 'en') - voiceHumanScore(a, isLatin ? 'la' : 'en'));
                if (preferredURI && (preferredURI.startsWith('neural:') || preferredURI.startsWith('studio:'))) {
                    const isMale = ['neural:ryan', 'neural:guy', 'studio:onyx', 'studio:echo'].includes(preferredURI);
                    const isFemale = ['neural:sonia', 'neural:aria', 'studio:nova', 'studio:shimmer'].includes(preferredURI);
                    if (isMale) {
                        const m = sorted.find(v => /ryan|guy|mark|david|daniel|george|male|man|james|arthur|thomas/i.test(v.name || ''));
                        if (m) return m;
                    } else if (isFemale) {
                        const f = sorted.find(v => /sonia|aria|zira|samantha|victoria|karen|libby|jenny|female|woman|clara|mary/i.test(v.name || ''));
                        if (f) return f;
                    }
                }
                return sorted[0];
            }

            let adminDefaultsLoaded = false;

            function populateVoices() {
                const leaderEl = document.getElementById('pycVoiceLeader');
                const respEl = document.getElementById('pycVoiceResponse');
                if (!leaderEl || !respEl) return;

                availableVoices = ('speechSynthesis' in window)
                    ? [...(window.speechSynthesis.getVoices() || [])].sort((a, b) => voiceHumanScore(b, 'en') - voiceHumanScore(a, 'en'))
                    : [];

                if (leaderEl.tagName !== 'SELECT' || respEl.tagName !== 'SELECT') {
                    if (!adminDefaultsLoaded) {
                        const leaderParishVoices = parishVoices.filter(v => v.id !== 'church:response');
                        const respParishVoices = parishVoices.filter(v => v.id !== 'church:leader');
                        const naturalVoices = availableVoices.filter(v => voiceHumanScore(v, 'en') >= 60 || voiceHumanScore(v, 'la') >= 120);

                        if (!leaderEl.value) {
                            if (leaderParishVoices.length > 0) leaderEl.value = leaderParishVoices[0].id;
                            else if (neuralEnabled && neuralVoices.length > 0) leaderEl.value = neuralVoices[0].id;
                            else if (studioEnabled && studioVoices.length > 0) leaderEl.value = studioVoices[0].id;
                            else if (naturalVoices.length > 0) leaderEl.value = naturalVoices[0].voiceURI;
                        }
                        if (!respEl.value || respEl.value === 'solo') {
                            if (respParishVoices.length > 0) respEl.value = respParishVoices[0].id;
                            else respEl.value = 'chorus:congregation';
                        }
                    }
                    pycUpdateVoiceHint();
                    return;
                }

                const prevLeader = leaderEl.value;
                const prevResp = respEl.value;

                const leaderParishVoices = parishVoices.filter(v => v.id !== 'church:response');
                const respParishVoices = parishVoices.filter(v => v.id !== 'church:leader');

                let leaderParishHtml = '';
                if (leaderParishVoices.length > 0) {
                    leaderParishHtml = `<optgroup label="★ Church Recorded Leader Voice">` +
                        leaderParishVoices.map(pv => `<option value="${pv.id}">★ ${pv.label}</option>`).join('') +
                        `</optgroup>`;
                }

                let respParishHtml = '';
                if (respParishVoices.length > 0) {
                    respParishHtml = `<optgroup label="★ Church Recorded Response Voice">` +
                        respParishVoices.map(pv => `<option value="${pv.id}">★ ${pv.label}</option>`).join('') +
                        `</optgroup>`;
                }

                let studioHtml = '';
                if (studioEnabled && studioVoices.length > 0) {
                    studioHtml = `<optgroup label="Studio HD Voices">` +
                        studioVoices.map(sv => `<option value="${sv.id}">${sv.label}</option>`).join('') +
                        `</optgroup>`;
                }

                let neuralHtml = '';
                if (neuralEnabled && neuralVoices.length > 0) {
                    neuralHtml = `<optgroup label="Studio Natural Voices (EN &amp; Latin)">` +
                        neuralVoices.map(nv => `<option value="${nv.id}">${nv.label}</option>`).join('') +
                        `</optgroup>`;
                }

                const naturalVoices = availableVoices.filter(v => voiceHumanScore(v, 'en') >= 60 || voiceHumanScore(v, 'la') >= 120);
                const standardVoices = availableVoices.filter(v => !naturalVoices.includes(v));

                const naturalHtml = naturalVoices.length > 0
                    ? `<optgroup label="Enhanced Browser Voices (EN &amp; Latin)">` +
                      naturalVoices.map(v => `<option value="${v.voiceURI}">${v.name} (${v.lang})</option>`).join('') +
                      `</optgroup>`
                    : '';

                const standardHtml = standardVoices.length > 0
                    ? `<optgroup label="Standard System Voices">` +
                      standardVoices.map(v => `<option value="${v.voiceURI}">${v.name} (${v.lang})</option>`).join('') +
                      `</optgroup>`
                    : '';

                const chorusOption = `<option value="chorus:congregation">Choir / Congregation Chorus (3-Voice Unison)</option>`;

                leaderEl.innerHTML = `${leaderParishHtml}${neuralHtml}${studioHtml}${naturalHtml}${standardHtml}` || '<option value="">Default System Voice</option>';
                respEl.innerHTML = `${chorusOption}<option value="solo">Same as Leader (Solo)</option>${respParishHtml}${neuralHtml}${studioHtml}${naturalHtml}${standardHtml}`;

                if (prevLeader && [...leaderEl.options].some(o => o.value === prevLeader)) {
                    leaderEl.value = prevLeader;
                } else if (leaderParishVoices.length > 0) {
                    leaderEl.value = leaderParishVoices[0].id;
                } else if (neuralEnabled && neuralVoices.length > 0) {
                    leaderEl.value = neuralVoices[0].id;
                } else if (studioEnabled && studioVoices.length > 0) {
                    leaderEl.value = studioVoices[0].id;
                } else if (naturalVoices.length > 0) {
                    leaderEl.value = naturalVoices[0].voiceURI;
                }

                if (prevResp && [...respEl.options].some(o => o.value === prevResp)) {
                    respEl.value = prevResp;
                } else if (respParishVoices.length > 0) {
                    respEl.value = respParishVoices[0].id;
                } else {
                    respEl.value = 'chorus:congregation';
                }
                pycUpdateVoiceHint();
            }

            window.pycUpdateVoiceHint = function () {
                const hintEl = document.getElementById('pycVoiceEngineHint');
                const respVal = document.getElementById('pycVoiceResponse')?.value || '';
                if (!hintEl) return;
                if (respVal === 'chorus:congregation') {
                    hintEl.textContent = neuralEnabled
                        ? '★ 3 Distinct Human Neural Voices (Male + Female Stereo Unison) active.'
                        : ((parishVoices.length > 0 || studioEnabled)
                            ? '★ 5-Voice Stereo Choir & Sanctuary Reverb active.'
                            : '★ Choir Pad active.');
                } else if (respVal.startsWith('church:') || respVal.startsWith('studio:') || respVal.startsWith('neural:')) {
                    hintEl.textContent = '★ Realistic Human Neural / Recorded voice active.';
                } else {
                    hintEl.textContent = '';
                }
            };

            async function loadStudioVoices() {
                try {
                    const res = await fetch('{{ route('rosary.voices') }}');
                    if (!res.ok) return;
                    const data = await res.json();
                    neuralEnabled = !!data.neuralEnabled;
                    neuralVoices = Array.isArray(data.neuralVoices) ? data.neuralVoices : [];
                    studioEnabled = !!data.studioEnabled;
                    studioVoices = Array.isArray(data.voices) ? data.voices : [];
                    parishVoices = Array.isArray(data.parishVoices) ? data.parishVoices : [];
                    parishRecordings = data.parishRecordings || {};
                    populateVoices();

                    const lEl = document.getElementById('pycVoiceLeader');
                    const rEl = document.getElementById('pycVoiceResponse');
                    if (data.defaultLeaderVoice && lEl) {
                        lEl.value = data.defaultLeaderVoice;
                        adminDefaultsLoaded = true;
                    }
                    if (data.defaultResponseVoice && rEl) {
                        rEl.value = data.defaultResponseVoice;
                        adminDefaultsLoaded = true;
                    }
                    pycUpdateVoiceHint();
                } catch (_) {}
            }

            if ('speechSynthesis' in window) {
                populateVoices();
                window.speechSynthesis.onvoiceschanged = populateVoices;
            }
            const studioVoicesReady = loadStudioVoices();

            function splitCallAndResponse(text, isLatin) {
                const markers = isLatin
                    ? ['Sancta Maria,', 'Panem nostrum', 'Sicut erat', 'ascendit ad caelos', 'conduc in caelum', 'Eia, ergo, advocata', 'concede, quaesumus']
                    : ['Holy Mary,', 'Give us this day', 'As it was in the beginning', 'He ascended into heaven', 'lead all souls to Heaven', 'Turn then, most gracious advocate', 'grant, we beseech Thee'];
                for (const m of markers) {
                    const idx = text.indexOf(m);
                    if (idx > 0) {
                        return [text.slice(0, idx).trim(), text.slice(idx).trim()];
                    }
                }
                return [text];
            }

            function attachChoirChorusEffect(audioEl) {
                try {
                    const AudioCtx = window.AudioContext || window.webkitAudioContext;
                    if (!AudioCtx) return;
                    const ctx = new AudioCtx();
                    const src = ctx.createMediaElementSource(audioEl);
                    const dry = ctx.createGain();
                    dry.gain.value = 0.72;
                    src.connect(dry);
                    dry.connect(ctx.destination);

                    // 5-Voice Stereo Congregation Chorus with LFO Pitch Drift
                    const voices = [
                        { delay: 0.014, pan: -0.70, lfoHz: 1.7, depth: 0.0022, gain: 0.34 },
                        { delay: 0.027, pan: -0.35, lfoHz: 2.3, depth: 0.0028, gain: 0.32 },
                        { delay: 0.041, pan:  0.35, lfoHz: 1.9, depth: 0.0025, gain: 0.32 },
                        { delay: 0.056, pan:  0.70, lfoHz: 2.6, depth: 0.0031, gain: 0.30 },
                    ];

                    voices.forEach(v => {
                        const delay = ctx.createDelay(0.2);
                        delay.delayTime.value = v.delay;

                        const lfo = ctx.createOscillator();
                        lfo.frequency.value = v.lfoHz;
                        const lfoGain = ctx.createGain();
                        lfoGain.gain.value = v.depth;
                        lfo.connect(lfoGain);
                        lfoGain.connect(delay.delayTime);
                        lfo.start();

                        const voiceGain = ctx.createGain();
                        voiceGain.gain.value = v.gain;

                        if (typeof ctx.createStereoPanner === 'function') {
                            const panner = ctx.createStereoPanner();
                            panner.pan.value = v.pan;
                            src.connect(delay);
                            delay.connect(voiceGain);
                            voiceGain.connect(panner);
                            panner.connect(ctx.destination);
                        } else {
                            src.connect(delay);
                            delay.connect(voiceGain);
                            voiceGain.connect(ctx.destination);
                        }
                    });

                    // Warm Sanctuary Reverb tail
                    const convolver = ctx.createConvolver();
                    const len = ctx.sampleRate * 1.4;
                    const ir = ctx.createBuffer(2, len, ctx.sampleRate);
                    for (let ch = 0; ch < 2; ch++) {
                        const data = ir.getChannelData(ch);
                        for (let i = 0; i < len; i++) {
                            data[i] = (Math.random() * 2 - 1) * Math.pow(1 - i / len, 2.6);
                        }
                    }
                    convolver.buffer = ir;
                    const reverbGain = ctx.createGain();
                    reverbGain.gain.value = 0.22;
                    src.connect(convolver);
                    convolver.connect(reverbGain);
                    reverbGain.connect(ctx.destination);

                    audioEl.addEventListener('ended', () => { ctx.close().catch(() => {}); }, { once: true });
                } catch (_) {}
            }

            let choirPadState = null;
            function startChoirPad() {
                try {
                    const AudioCtx = window.AudioContext || window.webkitAudioContext;
                    if (!AudioCtx) return;
                    const ctx = new AudioCtx();
                    const filter = ctx.createBiquadFilter();
                    filter.type = 'lowpass';
                    filter.frequency.value = 480;

                    const master = ctx.createGain();
                    master.gain.setValueAtTime(0.0001, ctx.currentTime);
                    master.gain.linearRampToValueAtTime(0.025, ctx.currentTime + 0.6);

                    filter.connect(master);
                    master.connect(ctx.destination);

                    // Soft warm C-major liturgical organ/choir triad (C3, G3, E4)
                    const freqs = [130.81, 196.00, 329.63];
                    const oscs = freqs.map(f => {
                        const o = ctx.createOscillator();
                        o.type = 'triangle';
                        o.frequency.value = f;
                        o.connect(filter);
                        o.start();
                        return o;
                    });
                    choirPadState = { ctx, master, oscs };
                } catch (_) {}
            }

            function stopChoirPad() {
                if (!choirPadState) return;
                const { ctx, master, oscs } = choirPadState;
                choirPadState = null;
                try {
                    master.gain.exponentialRampToValueAtTime(0.0001, ctx.currentTime + 0.35);
                    setTimeout(() => {
                        oscs.forEach(o => { try { o.stop(); } catch (_) {} });
                        ctx.close().catch(() => {});
                    }, 400);
                } catch (_) {}
            }

            async function playChorusEnsemble(urls, token) {
                if (!isPlaying || token !== playToken || !urls.length) return false;
                const pans = [-0.45, 0.0, 0.45];

                // Sample-accurate Web Audio sync + cadence alignment so all 3 voices stay together
                const AudioCtx = window.AudioContext || window.webkitAudioContext;
                if (AudioCtx) {
                    let ctx = null;
                    try {
                        ctx = new AudioCtx();
                        if (ctx.state === 'suspended') {
                            await ctx.resume().catch(() => {});
                        }

                        const buffers = await Promise.all(urls.map(async (url) => {
                            const res = await fetch(url);
                            if (!res.ok) throw new Error('fetch failed');
                            const arr = await res.arrayBuffer();
                            return await ctx.decodeAudioData(arr);
                        }));

                        if (!isPlaying || token !== playToken) {
                            ctx.close().catch(() => {});
                            return false;
                        }

                        const sortedDurs = buffers.map(b => b.duration).sort((a, b) => a - b);
                        const targetDur = sortedDurs[Math.floor(sortedDurs.length / 2)] || buffers[0].duration;
                        const t0 = ctx.currentTime + 0.03;

                        return await new Promise(resolve => {
                            let settled = 0;
                            const sources = [];
                            let stopped = false;

                            const cleanup = (ok) => {
                                if (stopped) return;
                                stopped = true;
                                sources.forEach(s => { try { s.stop(); } catch (_) {} });
                                activeChorusEls = [];
                                ctx.close().catch(() => {});
                                resolve(ok);
                            };

                            activeChorusEls = [{
                                pause: () => cleanup(false),
                            }];

                            buffers.forEach((buf, idx) => {
                                const src = ctx.createBufferSource();
                                src.buffer = buf;
                                const ratio = targetDur > 0 ? (buf.duration / targetDur) : 1.0;
                                src.playbackRate.value = Math.min(1.08, Math.max(0.92, ratio));

                                const gain = ctx.createGain();
                                gain.gain.value = idx === 0 ? 0.62 : 0.48;

                                if (typeof ctx.createStereoPanner === 'function') {
                                    const panner = ctx.createStereoPanner();
                                    panner.pan.value = pans[idx % pans.length];
                                    src.connect(gain);
                                    gain.connect(panner);
                                    panner.connect(ctx.destination);
                                } else {
                                    src.connect(gain);
                                    gain.connect(ctx.destination);
                                }

                                src.onended = () => {
                                    settled++;
                                    if (settled >= buffers.length) {
                                        cleanup(isPlaying && token === playToken);
                                    }
                                };

                                sources.push(src);
                                src.start(t0);
                            });
                        });
                    } catch (_) {
                        if (ctx) ctx.close().catch(() => {});
                    }
                }

                // Fallback: synchronized HTMLAudioElement start after readyState >= 3
                const audios = urls.map((url, idx) => {
                    const a = new Audio(url);
                    a.crossOrigin = 'anonymous';
                    a.preload = 'auto';
                    a.volume = idx === 0 ? 0.72 : 0.58;
                    return a;
                });

                activeChorusEls = audios;

                await Promise.all(audios.map(a => new Promise(res => {
                    if (a.readyState >= 3) return res();
                    const done = () => { a.removeEventListener('canplaythrough', done); res(); };
                    a.addEventListener('canplaythrough', done, { once: true });
                    setTimeout(done, 1500);
                })));

                if (!isPlaying || token !== playToken) {
                    activeChorusEls = [];
                    return false;
                }

                return new Promise(resolve => {
                    let settled = 0;
                    const finishOne = () => {
                        settled++;
                        if (settled >= audios.length) {
                            activeChorusEls = [];
                            resolve(isPlaying && token === playToken);
                        }
                    };
                    audios.forEach(a => {
                        a.onended = finishOne;
                        a.onerror = finishOne;
                        a.play().catch(finishOne);
                    });
                });
            }

            const studioInFlightCache = new Map();

            function preloadAudioUrls(entry) {
                const list = (entry?.urls && entry.urls.length) ? entry.urls : (entry?.url ? [entry.url] : []);
                list.forEach(u => {
                    try {
                        const a = new Audio(u);
                        a.preload = 'auto';
                    } catch (_) {}
                });
            }

            async function fetchBackendAudio(text, voiceId, shortLang, rate) {
                const cacheKey = `${voiceId}|${shortLang}|${rate}|${text}`;
                if (studioAudioCache.has(cacheKey)) {
                    return studioAudioCache.get(cacheKey);
                }
                if (studioInFlightCache.has(cacheKey)) {
                    return await studioInFlightCache.get(cacheKey);
                }

                const promise = (async () => {
                    try {
                        const res = await fetch('{{ route('rosary.speak') }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            },
                            body: JSON.stringify({ text, voice: voiceId, lang: shortLang, speed: rate }),
                        });
                        if (!res.ok) return null;
                        const data = await res.json();
                        if (!data.available) return null;
                        const entry = { url: data.url, urls: Array.isArray(data.urls) ? data.urls : null };
                        studioAudioCache.set(cacheKey, entry);
                        preloadAudioUrls(entry);
                        return entry;
                    } catch (_) {
                        return null;
                    } finally {
                        studioInFlightCache.delete(cacheKey);
                    }
                })();

                studioInFlightCache.set(cacheKey, promise);
                return await promise;
            }

            function prefetchSegment(text, voiceURI, langCode, rate) {
                if (!text || !voiceURI) return;
                const shortLang = langCode.startsWith('la') ? 'la' : 'en';
                if (voiceURI === 'chorus:congregation' && neuralEnabled) {
                    fetchBackendAudio(text, 'chorus:congregation', shortLang, rate);
                } else if (voiceURI.startsWith('neural:') && neuralEnabled) {
                    fetchBackendAudio(text, voiceURI, shortLang, rate);
                } else if (voiceURI.startsWith('studio:') && studioEnabled) {
                    fetchBackendAudio(text, voiceURI, shortLang, rate);
                }
            }

            async function speakWithBackend(text, voiceId, shortLang, rate, token, withChoir = false) {
                const cached = await fetchBackendAudio(text, voiceId, shortLang, rate);
                if (!cached) return null;

                if (cached.urls && cached.urls.length > 1) {
                    return await playChorusEnsemble(cached.urls, token);
                }
                if (cached.url) {
                    return await playRecordedUrl(cached.url, 1.0, token, withChoir);
                }
                return null;
            }

            async function playRecordedUrl(url, rate, token, withChoir = false) {
                if (!isPlaying || token !== playToken) return false;
                return new Promise(resolve => {
                    const audio = new Audio(url);
                    audio.crossOrigin = 'anonymous';
                    audio.playbackRate = Math.min(1.5, Math.max(0.7, rate));
                    if (withChoir) {
                        attachChoirChorusEffect(audio);
                    }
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

            async function speakSegment(text, voiceURI, langCode, rate, token, prayerKey = null, isChorusResponse = false) {
                if (!isPlaying || token !== playToken) return false;
                const shortLang = langCode.startsWith('la') ? 'la' : 'en';

                if (voiceURI && voiceURI.startsWith('church:') && prayerKey) {
                    const profile = voiceURI.split(':')[1];
                    const url = parishRecordings[`${profile}:${shortLang}:${prayerKey}`];
                    if (url) {
                        return await playRecordedUrl(url, rate, token, isChorusResponse || profile === 'response');
                    }
                }

                if (voiceURI === 'chorus:congregation' && neuralEnabled) {
                    const chorusResult = await speakWithBackend(text, 'chorus:congregation', shortLang, rate, token, true);
                    if (chorusResult !== null) return chorusResult;
                }

                if (voiceURI && voiceURI.startsWith('neural:') && neuralEnabled) {
                    const neuralResult = await speakWithBackend(text, voiceURI, shortLang, rate, token, isChorusResponse);
                    if (neuralResult !== null) return neuralResult;
                }

                if (voiceURI && voiceURI.startsWith('studio:') && studioEnabled) {
                    const studioResult = await speakWithBackend(text, voiceURI, shortLang, rate, token, isChorusResponse);
                    if (studioResult !== null) return studioResult;
                }

                return new Promise(resolve => {
                    if (!isPlaying || token !== playToken || !('speechSynthesis' in window)) {
                        resolve(false);
                        return;
                    }
                    const utter = new SpeechSynthesisUtterance(text);
                    utter.rate = isChorusResponse ? Math.max(0.75, rate * 0.94) : rate;
                    utter.pitch = isChorusResponse ? 0.94 : 1.02;
                    utter.lang = langCode;

                    const bestVoice = resolveBestVoiceForLang(langCode, voiceURI);
                    if (bestVoice) {
                        utter.voice = bestVoice;
                        if (langCode.startsWith('la') && (bestVoice.lang || '').toLowerCase().startsWith('it')) {
                            utter.lang = bestVoice.lang;
                        }
                    }

                    if (isChorusResponse) {
                        startChoirPad();
                    }

                    utter.onend = () => {
                        stopChoirPad();
                        resolve(isPlaying && token === playToken);
                    };
                    utter.onerror = () => {
                        stopChoirPad();
                        resolve(false);
                    };
                    window.speechSynthesis.speak(utter);
                });
            }

            async function speakCurrentBead(token) {
                await studioVoicesReady;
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

                    if (parts.length > 1) {
                        const respVoicePrefetch = respSetting === 'chorus:congregation' && studioEnabled ? 'studio:alloy' : respVoice;
                        prefetchSegment(parts[1], respVoicePrefetch, track.lang, rate);
                    }

                    for (let i = 0; i < parts.length; i++) {
                        const isResp = i > 0;
                        const isChorus = isResp && (respSetting === 'chorus:congregation' || respSetting === 'church:response' || respSetting === 'studio:alloy');
                        const voice = isResp ? (respSetting === 'chorus:congregation' && studioEnabled ? 'studio:alloy' : respVoice) : leaderVoice;

                        // Prefetch next bead's opening while final part of current bead plays
                        if (i === parts.length - 1 && beadIndex + 1 < beads.length) {
                            const nb = beads[beadIndex + 1];
                            if (nb?.prayer) {
                                const nextText = track.isLatin ? nb.prayer.latin : nb.prayer.english;
                                const nextParts = respSetting === 'solo' ? [nextText] : splitCallAndResponse(nextText, track.isLatin);
                                if (nextParts[0]) {
                                    prefetchSegment(nextParts[0], leaderVoice, track.lang, rate);
                                }
                            }
                        }

                        document.getElementById('pycAudioStatus').textContent =
                            parts.length > 1
                                ? (isResp ? (isChorus ? 'Congregation / Choir responding...' : 'Response speaking...') : 'Leader speaking...')
                                : 'Praying...';
                        const ok = await speakSegment(parts[i], voice, track.lang, rate, token, b.prayerKey, isChorus);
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
                    @auth
                        if (beadIndex === beads.length - 1) {
                            fetch(@json(route('member.streak.checkin')), {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': @json(csrf_token()) },
                                body: JSON.stringify({ source: 'rosary' }),
                            }).catch(function () {});
                        }
                    @endauth
                }
            }

            window.pycRosaryStopAudio = function (statusText = 'Paused') {
                playToken++;
                stopChoirPad();
                if (activeAudioEl) {
                    activeAudioEl.pause();
                    activeAudioEl = null;
                }
                if (activeChorusEls.length > 0) {
                    activeChorusEls.forEach(a => { try { a.pause(); } catch (_) {} });
                    activeChorusEls = [];
                }
                if ('speechSynthesis' in window) {
                    window.speechSynthesis.cancel();
                }
                updatePlayUI(false, statusText);
            };

            window.pycRosaryTogglePlay = function () {
                if (parishVoices.length === 0 && !neuralEnabled && !studioEnabled && !('speechSynthesis' in window)) {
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
                if (document.getElementById('pycBgBells')?.checked && !bgBellsTimer) {
                    pycToggleBgBells();
                }
                const token = ++playToken;
                updatePlayUI(true, 'Starting...');
                speakCurrentBead(token);
            };

            function pycTodayKey() {
                const d = new Date();
                const m = String(d.getMonth() + 1).padStart(2, '0');
                const day = String(d.getDate()).padStart(2, '0');
                return `${d.getFullYear()}-${m}-${day}`;
            }

            window.pycSaveRosaryState = function () {
                try {
                    const state = {
                        savedDate: pycTodayKey(),
                        activeTab,
                        mysteryKey: activeMysteryKey,
                        beadIndex,
                        audioLang: document.getElementById('pycAudioLang')?.value || 'en',
                        leaderVoice: document.getElementById('pycVoiceLeader')?.value || '',
                        responseVoice: document.getElementById('pycVoiceResponse')?.value || 'solo',
                        rate: document.getElementById('pycAudioRate')?.value || '0.95',
                        autoAdvance: !!document.getElementById('pycAutoAdvance')?.checked,
                        decadeChime: !!document.getElementById('pycDecadeChime')?.checked,
                        bgBells: !!document.getElementById('pycBgBells')?.checked,
                        bgBellsVol: document.getElementById('pycBgBellsVol')?.value || '0.08',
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
                    const isSameDay = s.savedDate === pycTodayKey();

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

                    if (s.audioLang) document.getElementById('pycAudioLang').value = s.audioLang;
                    if (s.rate) document.getElementById('pycAudioRate').value = s.rate;
                    if (typeof s.autoAdvance === 'boolean') document.getElementById('pycAutoAdvance').checked = s.autoAdvance;
                    if (typeof s.decadeChime === 'boolean') document.getElementById('pycDecadeChime').checked = s.decadeChime;
                    if (s.bgBellsVol) document.getElementById('pycBgBellsVol').value = s.bgBellsVol;
                    if (typeof s.bgBells === 'boolean') document.getElementById('pycBgBells').checked = s.bgBells;
                    pycUpdateVoiceHint();

                    if (!isSameDay) {
                        // Reset daily bead progress & mystery on a new day while keeping audio/bell preferences
                        beadIndex = 0;
                        beads = buildRosaryBeads(activeMysteryKey);
                        window.pycSaveRosaryState();
                        return;
                    }

                    if (s.mysteryKey && mysteriesData[s.mysteryKey]) {
                        activeMysteryKey = s.mysteryKey;
                        beads = buildRosaryBeads(activeMysteryKey);
                    }
                    if (typeof s.beadIndex === 'number' && s.beadIndex >= 0 && s.beadIndex < beads.length) {
                        beadIndex = s.beadIndex;
                    }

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
    <x-pyc-faith-chatbot />
    <x-pyc-angelus-reminder />
    <x-pyc-rosary-loader overlay />
    <x-pyc-faith-bottom-dock />
</body>
</html>
