<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0F2D59">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="SCC-CYC">
    <link rel="apple-touch-icon" sizes="180x180" href="/images/cyc-app-icon-180.png">
    <link rel="manifest" href="/manifest.webmanifest">
    <script>
        (function () {
            const isStandalone = window.matchMedia?.('(display-mode: standalone)')?.matches || window.navigator.standalone === true;
            const isColdLaunch = !document.referrer && !sessionStorage.getItem('pyc-in-app');
            try { sessionStorage.setItem('pyc-in-app', '1'); } catch (_) {}
            if (isStandalone && isColdLaunch && !window.location.search.includes('landing=1')) {
                window.location.replace('/dashboard');
            }
        })();
    </script>
    <title>{{ $pycBranding['organization_name'] ?? 'St. Cecilia Catholic Church — Church Youth Council (CYC)' }}</title>
    @if(!empty($pycBranding['favicon_url']))
        <link rel="icon" href="{{ $pycBranding['favicon_url'] }}">
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#F3F6FB] font-sans antialiased text-slate-900 overflow-x-hidden pb-20 md:pb-0">

    <!-- Top Full-Bleed Split Hero & Liturgical Calendar Grid -->
    <section id="home" class="grid grid-cols-1 lg:grid-cols-12 bg-[#EBF2FA] border-b border-slate-200/80">
        <!-- Left 8 Columns: Royal Navy Hero with Admin-Configurable Banner Slider -->
        @php
            $heroSlides = $pycBranding['hero_slide_urls'] ?? (! empty($pycBranding['hero_image_url']) ? [$pycBranding['hero_image_url']] : []);
        @endphp
        <div class="lg:col-span-8 relative overflow-hidden bg-gradient-to-br from-[#071B3A] via-[#0F3060] to-[#1A4B90] text-white flex flex-col justify-between min-h-[380px] lg:min-h-[420px]">
            @if(count($heroSlides) > 0)
                <div id="pycHeroSlider" class="pointer-events-none absolute inset-0">
                    @foreach($heroSlides as $idx => $slideUrl)
                        <img src="{{ $slideUrl }}"
                             alt="{{ $pycBranding['organization_name'] ?? 'CYC' }} Banner {{ $idx + 1 }}"
                             data-hero-slide="{{ $idx }}"
                             class="pyc-hero-slide absolute inset-0 h-full w-full object-cover object-center transition-opacity duration-1000 {{ $idx === 0 ? 'opacity-100' : 'opacity-0' }}">
                    @endforeach
                </div>
                <div class="pointer-events-none absolute inset-0 bg-gradient-to-r from-[#071B3A]/95 via-[#0B254B]/80 to-[#0F3060]/30"></div>
                @if(count($heroSlides) > 1)
                    <div class="absolute bottom-4 right-5 z-20 flex items-center gap-1.5">
                        @foreach($heroSlides as $idx => $slideUrl)
                            <button type="button"
                                    onclick="window.pycGoToHeroSlide({{ $idx }})"
                                    aria-label="Go to banner slide {{ $idx + 1 }}"
                                    data-hero-dot="{{ $idx }}"
                                    class="pyc-hero-dot h-2 rounded-full transition-all cursor-pointer {{ $idx === 0 ? 'w-6 bg-[#F5C542]' : 'w-2 bg-white/45 hover:bg-white/75' }}"></button>
                        @endforeach
                    </div>
                    <script>
                        (function () {
                            const slides = Array.from(document.querySelectorAll('.pyc-hero-slide'));
                            const dots = Array.from(document.querySelectorAll('.pyc-hero-dot'));
                            if (slides.length <= 1) return;
                            let current = 0;
                            let timer = null;

                            function show(idx) {
                                current = (idx + slides.length) % slides.length;
                                slides.forEach((el, i) => {
                                    el.classList.toggle('opacity-100', i === current);
                                    el.classList.toggle('opacity-0', i !== current);
                                });
                                dots.forEach((dot, i) => {
                                    dot.className = 'pyc-hero-dot h-2 rounded-full transition-all cursor-pointer ' +
                                        (i === current ? 'w-6 bg-[#F5C542]' : 'w-2 bg-white/45 hover:bg-white/75');
                                });
                            }

                            function startTimer() {
                                if (timer) clearInterval(timer);
                                timer = setInterval(() => show(current + 1), 5000);
                            }

                            window.pycGoToHeroSlide = function (idx) {
                                show(idx);
                                startTimer();
                            };

                            startTimer();
                        })();
                    </script>
                @endif
            @else
                <div class="pointer-events-none absolute inset-0 opacity-35">
                    <div class="absolute -top-20 right-16 h-80 w-80 rounded-full bg-sky-300/35 blur-3xl"></div>
                    <div class="absolute bottom-0 right-10 h-64 w-96 rounded-full bg-amber-300/25 blur-3xl"></div>
                </div>
                <svg viewBox="0 0 640 360" fill="none" xmlns="http://www.w3.org/2000/svg"
                     class="pointer-events-none absolute right-0 bottom-8 h-72 w-auto opacity-30 hidden sm:block" aria-hidden="true">
                    <path d="M410 60L355 150H465L410 60Z" fill="#93C5FD"/>
                    <rect x="406" y="24" width="8" height="40" fill="#F5C542"/>
                    <rect x="394" y="36" width="32" height="8" fill="#F5C542"/>
                    <rect x="345" y="150" width="130" height="175" fill="#60A5FA"/>
                    <path d="M392 220C392 204 428 204 428 220V325H392V220Z" fill="#071B3A"/>
                    <circle cx="290" cy="245" r="14" fill="#F5C542" fill-opacity="0.8"/>
                    <circle cx="322" cy="242" r="14" fill="#38BDF8" fill-opacity="0.8"/>
                    <circle cx="354" cy="246" r="14" fill="#4ADE80" fill-opacity="0.8"/>
                </svg>
            @endif

            <div class="relative z-10 px-5 sm:px-8 lg:px-10 pt-5 pb-6 space-y-6 flex-1 flex flex-col justify-between">
                <!-- Navbar -->
                <nav class="flex flex-wrap items-center justify-between gap-4">
                    <a href="{{ route('home') }}" class="focus:outline-none">
                        <x-pyc-logo variant="dark" subtitle="Church Youth Council" size="sm" />
                    </a>

                    <div class="hidden xl:flex items-center gap-6 text-xs font-semibold text-sky-100/90">
                        <a href="#events" class="hover:text-[#F5C542] transition">Events</a>
                        <a href="{{ route('gallery') }}" class="hover:text-[#F5C542] transition">Gallery</a>
                        <a href="{{ route('prayers') }}" class="hover:text-[#F5C542] transition">Prayers &amp; Rosary</a>
                        <a href="{{ route('games.index') }}" class="hover:text-[#F5C542] transition">Games &amp; Quizzes</a>
                    </div>

                    <div class="flex items-center gap-2.5">
                        @auth
                            <a href="{{ route('dashboard') }}" class="btn-pyc-gold px-5 py-2 text-xs">
                                Portal Dashboard
                            </a>
                        @else
                            <a href="{{ route('login') }}"
                               class="inline-flex items-center justify-center rounded-full border border-white/50 bg-white/10 px-4 py-2 text-xs font-semibold text-white hover:bg-white/20 transition">
                                Member Portal Sign In
                            </a>
                            <a href="#about" class="btn-pyc-gold px-5 py-2 text-xs">
                                Join CYC
                            </a>
                        @endauth
                    </div>
                </nav>

                <!-- Hero Main Copy -->
                <div class="max-w-2xl space-y-3.5 py-2">
                    <h1 class="text-3xl sm:text-4xl lg:text-[2.95rem] font-extrabold tracking-tight leading-[1.12] text-white">
                        Faith &bull; Service &bull; Leadership
                    </h1>
                    <p class="text-sm sm:text-base text-sky-100/95 leading-relaxed max-w-xl">
                        Empowering the Youth of {{ $pycBranding['parish_name'] ?? 'St. Cecilia Catholic Church, Fafraha' }} to grow in Christ, serve the liturgy, and lead our community.
                    </p>
                    <div class="flex flex-wrap items-center gap-3 pt-1">
                        <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="btn-pyc-gold px-6 py-2.5 text-xs sm:text-sm">
                            {{ auth()->check() ? 'Open Portal' : 'Login' }}
                        </a>
                        <a href="#events"
                           class="inline-flex items-center justify-center rounded-full border border-white/60 bg-white/10 px-6 py-2.5 text-xs sm:text-sm font-semibold text-white hover:bg-white/20 transition">
                            Explore Upcoming Events
                        </a>
                    </div>
                </div>

                <!-- Bottom Glass Trust Strip -->
                <div class="pt-3.5 border-t border-white/15 flex flex-wrap items-center gap-x-6 gap-y-2 text-[11px] font-semibold text-sky-100/95">
                    <span class="inline-flex items-center gap-1.5">
                        <svg class="h-3.5 w-3.5 text-[#F5C542]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 9h3.75M15 12h3.75M15 15h3.75M4.5 19.5h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Z"/></svg>
                        Unified Youth Register
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <svg class="h-3.5 w-3.5 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Z"/></svg>
                        Transparent Paystack Dues
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <svg class="h-3.5 w-3.5 text-sky-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197"/></svg>
                        10 Active Ministries
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <svg class="h-3.5 w-3.5 text-amber-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z"/></svg>
                        Mandatory Officer 2FA
                    </span>
                </div>
            </div>
        </div>

        <!-- Right 4 Columns: Interactive Church Events & Liturgical Calendar -->
        <div class="lg:col-span-4 p-4 sm:p-5 flex flex-col justify-between bg-gradient-to-b from-[#F5F8FD] to-[#E4EDF8]">
            @php
                $calendarPayload = ($calendarEvents ?? collect())->map(function ($ev) {
                    $local = $ev->starts_at->timezone('Africa/Accra');
                    $url = auth()->check()
                        ? (auth()->user()->canAccessEventsAdmin() ? route('events.show', $ev) : route('member.events'))
                        : route('login');

                    return [
                        'id' => $ev->id,
                        'title' => $ev->title,
                        'eventType' => $ev->event_type ?? 'activity',
                        'eventTypeLabel' => method_exists($ev, 'eventTypeLabel') ? $ev->eventTypeLabel() : 'Youth Activity',
                        'date' => $local->format('Y-m-d'),
                        'dateLabel' => $local->format('D, M j'),
                        'time' => $local->format('g:i A'),
                        'venue' => $ev->venue,
                        'url' => $url,
                    ];
                })->values();
            @endphp

            <div class="rounded-2xl bg-white/95 border border-slate-200/80 shadow-xs p-4 space-y-2.5">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-wider text-[#1E549F]">Church &amp; Liturgical Calendar</p>
                        <h2 id="pycCalMonthLabel" class="text-sm sm:text-base font-extrabold text-[#0B2545]">
                            {{ now('Africa/Accra')->format('F Y') }}
                        </h2>
                    </div>
                    <div class="flex items-center gap-1">
                        <button type="button" onclick="pycCalShift(-1)"
                                class="h-7 w-7 rounded-lg border border-slate-200 bg-slate-50 hover:bg-sky-50 text-[#0F2D59] flex items-center justify-center cursor-pointer"
                                aria-label="Previous month">
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5"/></svg>
                        </button>
                        <button type="button" onclick="pycCalToday()"
                                class="px-2 h-7 rounded-lg border border-slate-200 bg-slate-50 hover:bg-sky-50 text-[10px] font-bold text-[#0F2D59] cursor-pointer">
                            Today
                        </button>
                        <button type="button" onclick="pycCalShift(1)"
                                class="h-7 w-7 rounded-lg border border-slate-200 bg-slate-50 hover:bg-sky-50 text-[#0F2D59] flex items-center justify-center cursor-pointer"
                                aria-label="Next month">
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
                        </button>
                    </div>
                </div>

                <!-- Weekday Header -->
                <div class="grid grid-cols-7 text-center text-[10px] font-bold uppercase text-slate-400">
                    <span>Sun</span><span>Mon</span><span>Tue</span><span>Wed</span><span>Thu</span><span>Fri</span><span>Sat</span>
                </div>

                <!-- Calendar Days Grid -->
                <div id="pycCalGrid" class="grid grid-cols-7 gap-1 text-center text-xs"></div>

                <!-- Legend -->
                <div class="flex flex-wrap items-center justify-between gap-2 text-[9px] text-slate-500 pt-0.5">
                    <span class="inline-flex items-center gap-1"><span class="h-1.5 w-1.5 rounded-full bg-purple-600"></span>Feast / Liturgy</span>
                    <span class="inline-flex items-center gap-1"><span class="h-1.5 w-1.5 rounded-full bg-[#1E549F]"></span>Church Activity</span>
                    <span class="inline-flex items-center gap-1"><span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>Celebration</span>
                </div>

                <!-- Selected Day Liturgical & Church Details -->
                <div class="pt-2 border-t border-slate-100 space-y-2">
                    <div id="pycCalLiturgicalBox" class="rounded-xl border border-slate-200/80 bg-slate-50/90 p-2.5 space-y-1.5"></div>

                    <div class="flex items-center justify-between text-[11px]">
                        <span id="pycCalSelectedLabel" class="font-extrabold text-[#0B2545]">Activities &amp; Celebrations</span>
                        <div class="flex items-center gap-2">
                            <a id="pycCalFullReadingsLink" href="{{ route('readings') }}" class="font-bold text-emerald-700 hover:underline">
                                Full Text &amp; Audio
                            </a>
                            <button type="button" onclick="pycCalOpenModal()" class="font-bold text-[#1E549F] hover:underline cursor-pointer">
                                Readings &amp; Details
                            </button>
                            @auth
                                @if(auth()->user()->canAccessEventsAdmin())
                                    <a href="{{ route('events.index') }}" class="font-bold text-slate-500 hover:text-[#0F2D59] hover:underline">Manage &rarr;</a>
                                @endif
                            @endauth
                        </div>
                    </div>
                    <div id="pycCalDayEvents" class="space-y-1.5 max-h-24 overflow-y-auto"></div>
                </div>
            </div>

            <!-- Liturgical Readings & Day Details Modal -->
            <div id="pycCalDetailModal"
                 onclick="if (event.target === this) pycCalCloseModal();"
                 class="hidden fixed inset-0 z-50 bg-slate-950/60 backdrop-blur-xs flex items-center justify-center p-4">
                <div class="w-full max-w-lg rounded-2xl bg-white shadow-2xl border border-slate-200 overflow-hidden">
                    <div class="bg-[#0B2545] text-white px-5 py-4 flex items-start justify-between gap-3 border-b-2 border-[#F5C542]">
                        <div>
                            <p id="pycCalModalMeta" class="text-[10px] font-bold uppercase tracking-wider text-[#F5C542]"></p>
                            <h3 id="pycCalModalTitle" class="text-base font-extrabold mt-0.5"></h3>
                        </div>
                        <button type="button" onclick="pycCalCloseModal()" class="rounded-lg p-1 text-sky-200 hover:bg-white/10 hover:text-white cursor-pointer" aria-label="Close modal">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                    <div id="pycCalModalBody" class="p-5 space-y-4 max-h-[75vh] overflow-y-auto text-xs text-slate-700"></div>
                </div>
            </div>

            <script>
                (function () {
                    const events = @json($calendarPayload);
                    const liturgicalMap = @json($liturgicalDays ?? []);
                    const loadedMonths = new Set();
                    const todayStr = @json(now('Africa/Accra')->format('Y-m-d'));
                    let viewDate = new Date({{ now('Africa/Accra')->year }}, {{ now('Africa/Accra')->month - 1 }}, 1);
                    let selectedDate = todayStr;

                    const monthNames = ['January','February','March','April','May','June','July','August','September','October','November','December'];
                    const colorDotMap = {
                        violet: 'bg-purple-600',
                        white: 'bg-amber-400',
                        red: 'bg-rose-600',
                        green: 'bg-emerald-600',
                        rose: 'bg-pink-500',
                    };
                    const colorBadgeMap = {
                        violet: 'bg-purple-100 text-purple-800 border-purple-200',
                        white: 'bg-amber-50 text-amber-800 border-amber-200',
                        red: 'bg-rose-100 text-rose-800 border-rose-200',
                        green: 'bg-emerald-100 text-emerald-800 border-emerald-200',
                        rose: 'bg-pink-100 text-pink-800 border-pink-200',
                    };

                    function pad(n) { return n < 10 ? '0' + n : '' + n; }
                    function esc(str) {
                        return String(str ?? '').replace(/[&<>"']/g, s => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[s]));
                    }

                    // Mark preloaded months
                    Object.keys(liturgicalMap).forEach(d => loadedMonths.add(d.slice(0, 7)));

                    async function ensureMonthLoaded(year, monthIndex) {
                        const key = `${year}-${pad(monthIndex + 1)}`;
                        if (loadedMonths.has(key)) return;
                        try {
                            const res = await fetch(`{{ route('liturgical-calendar.month') }}?year=${year}&month=${monthIndex + 1}`);
                            if (!res.ok) return;
                            const data = await res.json();
                            if (data.liturgical) {
                                Object.assign(liturgicalMap, data.liturgical);
                            }
                            if (Array.isArray(data.events)) {
                                data.events.forEach(ev => {
                                    if (!events.some(existing => existing.id === ev.id)) {
                                        events.push(ev);
                                    }
                                });
                            }
                            loadedMonths.add(key);
                        } catch (_) {}
                    }

                    function renderDayPanel(dateStr) {
                        const litBox = document.getElementById('pycCalLiturgicalBox');
                        const list = document.getElementById('pycCalDayEvents');
                        const label = document.getElementById('pycCalSelectedLabel');
                        const lit = liturgicalMap[dateStr];
                        const dayEvents = events.filter(e => e.date === dateStr);

                        if (lit) {
                            const dotCls = colorDotMap[lit.color] || 'bg-emerald-600';
                            const badgeCls = colorBadgeMap[lit.color] || 'bg-emerald-100 text-emerald-800 border-emerald-200';
                            const r = lit.readings || {};
                            const readingBits = [
                                r.first ? `<span><strong class="text-slate-700">1st:</strong> ${esc(r.first)}</span>` : '',
                                r.psalm ? `<span><strong class="text-slate-700">Ps:</strong> ${esc(r.psalm)}</span>` : '',
                                r.second ? `<span><strong class="text-slate-700">2nd:</strong> ${esc(r.second)}</span>` : '',
                                r.gospel ? `<span><strong class="text-[#0F2D59]">Gospel:</strong> ${esc(r.gospel)}</span>` : '',
                            ].filter(Boolean).join('');

                            litBox.innerHTML = `
                                <div class="flex items-center justify-between gap-2">
                                    <span class="inline-flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-wide text-slate-600">
                                        <span class="h-2 w-2 rounded-full ${dotCls}"></span>
                                        ${esc(lit.season)} &bull; Yr ${esc(lit.sundayCycle)}
                                    </span>
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded-md border text-[9px] font-bold ${badgeCls}">
                                        ${esc(lit.rank)} &bull; ${esc(lit.colorLabel)}
                                    </span>
                                </div>
                                <p class="text-[11px] font-extrabold text-[#0B2545] leading-snug">${esc(lit.title)}</p>
                                <div class="grid grid-cols-2 gap-x-2 gap-y-0.5 text-[10px] text-slate-500 pt-0.5">${readingBits}</div>
                            `;
                        } else {
                            litBox.innerHTML = `<p class="text-[11px] text-slate-400">Liturgical details loading…</p>`;
                        }

                        label.textContent = dateStr === todayStr ? 'Today (' + dateStr + ')' : 'Activities · ' + dateStr;

                        if (dayEvents.length === 0) {
                            const nextEv = events.find(e => e.date >= todayStr);
                            if (nextEv && dateStr === todayStr) {
                                list.innerHTML = `<a href="${nextEv.url}" class="block rounded-xl bg-sky-50/80 border border-sky-100 px-3 py-2 text-[11px] hover:bg-sky-100/70 transition"><span class="font-bold text-[#0F2D59]">Next: ${esc(nextEv.title)}</span><span class="block text-[10px] text-slate-500">${esc(nextEv.eventTypeLabel)} &bull; ${esc(nextEv.dateLabel)} &bull; ${esc(nextEv.time)}</span></a>`;
                            } else {
                                list.innerHTML = '<p class="text-[11px] text-slate-400 py-0.5">No church activities scheduled on this date.</p>';
                            }
                            return;
                        }

                        list.innerHTML = dayEvents.map(ev => {
                            const isCelebration = ev.eventType === 'celebration' || ev.eventType === 'liturgy';
                            const cardCls = isCelebration
                                ? 'bg-amber-50 border border-amber-200 text-[#0B2545] hover:bg-amber-100/70'
                                : 'bg-[#0F2D59] text-white hover:bg-[#16407B]';
                            const titleCls = isCelebration ? 'text-[#0B2545]' : 'text-[#F5C542]';
                            const subCls = isCelebration ? 'text-amber-800/80' : 'text-sky-100/90';

                            return `<a href="${ev.url}" class="block rounded-xl ${cardCls} px-3 py-2 text-[11px] transition">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-bold ${titleCls} truncate">${esc(ev.title)}</span>
                                    <span class="text-[9px] font-bold uppercase opacity-80 shrink-0">${esc(ev.eventTypeLabel)}</span>
                                </div>
                                <span class="text-[10px] ${subCls}">${esc(ev.time)} &bull; ${esc(ev.venue)}</span>
                            </a>`;
                        }).join('');
                    }

                    function renderCalendar() {
                        const y = viewDate.getFullYear();
                        const m = viewDate.getMonth();
                        document.getElementById('pycCalMonthLabel').textContent = monthNames[m] + ' ' + y;

                        const firstDay = new Date(y, m, 1).getDay();
                        const daysInMonth = new Date(y, m + 1, 0).getDate();
                        const grid = document.getElementById('pycCalGrid');
                        grid.innerHTML = '';

                        for (let i = 0; i < firstDay; i++) {
                            grid.insertAdjacentHTML('beforeend', '<span></span>');
                        }

                        for (let d = 1; d <= daysInMonth; d++) {
                            const dateStr = `${y}-${pad(m + 1)}-${pad(d)}`;
                            const dayEvs = events.filter(e => e.date === dateStr);
                            const hasEvent = dayEvs.length > 0;
                            const hasCelebration = dayEvs.some(e => e.eventType === 'celebration' || e.eventType === 'liturgy' || e.eventType === 'sacrament');
                            const lit = liturgicalMap[dateStr];
                            const isFeast = lit && ['Solemnity', 'Feast', 'Patronal Feast', 'Memorial'].includes(lit.rank);
                            const isToday = dateStr === todayStr;
                            const isSelected = dateStr === selectedDate;

                            let cls = 'relative h-8 rounded-lg text-[11px] font-semibold flex flex-col items-center justify-center transition cursor-pointer ';
                            if (isSelected) {
                                cls += 'bg-[#0F2D59] text-white font-bold shadow-xs';
                            } else if (isToday) {
                                cls += 'bg-[#F5C542]/25 text-[#0B2545] font-extrabold ring-1 ring-[#F5C542]';
                            } else if (hasEvent || isFeast) {
                                cls += 'bg-sky-50/90 text-[#0F2D59] font-bold hover:bg-sky-100';
                            } else {
                                cls += 'text-slate-600 hover:bg-slate-100';
                            }

                            const litDotCls = lit ? (colorDotMap[lit.color] || 'bg-emerald-600') : 'bg-slate-400';
                            const dots = [];
                            if (isFeast) {
                                dots.push(`<span class="h-1 w-1 rounded-full ${isSelected ? 'bg-white' : litDotCls}" title="${esc(lit.title)}"></span>`);
                            }
                            if (hasEvent) {
                                dots.push(`<span class="h-1 w-1 rounded-full ${isSelected ? 'bg-[#F5C542]' : (hasCelebration ? 'bg-amber-500' : 'bg-[#1E549F]')}"></span>`);
                            }

                            const dotRow = dots.length
                                ? `<span class="flex items-center gap-0.5 mt-0.5">${dots.join('')}</span>`
                                : '';

                            const btn = document.createElement('button');
                            btn.type = 'button';
                            btn.className = cls;
                            btn.title = lit ? lit.title : dateStr;
                            btn.innerHTML = `<span>${d}</span>${dotRow}`;
                            btn.onclick = () => {
                                selectedDate = dateStr;
                                renderCalendar();
                                renderDayPanel(dateStr);
                            };
                            grid.appendChild(btn);
                        }
                    }

                    window.pycCalOpenModal = function () {
                        const lit = liturgicalMap[selectedDate];
                        const dayEvs = events.filter(e => e.date === selectedDate);
                        const meta = document.getElementById('pycCalModalMeta');
                        const title = document.getElementById('pycCalModalTitle');
                        const body = document.getElementById('pycCalModalBody');

                        meta.textContent = lit
                            ? `${selectedDate} • ${lit.season} (Year ${lit.sundayCycle} / Weekday ${lit.weekdayCycle}) • ${lit.rank} • ${lit.colorLabel}`
                            : selectedDate;
                        title.textContent = lit ? lit.title : 'Church & Liturgical Day';

                        const r = (lit && lit.readings) ? lit.readings : {};
                        const readingsHtml = `
                            <div class="rounded-xl border border-slate-200 bg-slate-50 p-3.5 space-y-2.5">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="text-[11px] font-extrabold uppercase tracking-wider text-[#1E549F]">Daily Mass Readings</p>
                                    <a href="{{ route('readings') }}?date=${encodeURIComponent(selectedDate)}"
                                       class="rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white px-2.5 py-1 text-[10px] font-bold transition">
                                        Full Text &amp; Audio &rarr;
                                    </a>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                    ${r.first ? `<div class="rounded-lg bg-white border border-slate-200 p-2"><span class="block text-[10px] font-bold text-slate-400 uppercase">First Reading</span><span class="font-bold text-slate-900">${esc(r.first)}</span></div>` : ''}
                                    ${r.psalm ? `<div class="rounded-lg bg-white border border-slate-200 p-2"><span class="block text-[10px] font-bold text-slate-400 uppercase">Responsorial Psalm</span><span class="font-bold text-slate-900">${esc(r.psalm)}</span></div>` : ''}
                                    ${r.second ? `<div class="rounded-lg bg-white border border-slate-200 p-2"><span class="block text-[10px] font-bold text-slate-400 uppercase">Second Reading</span><span class="font-bold text-slate-900">${esc(r.second)}</span></div>` : ''}
                                    ${r.gospel ? `<div class="rounded-lg bg-white border border-sky-200 p-2"><span class="block text-[10px] font-bold text-[#1E549F] uppercase">Gospel</span><span class="font-bold text-[#0B2545]">${esc(r.gospel)}</span></div>` : ''}
                                </div>
                                ${lit && lit.note ? `<p class="text-[11px] text-slate-600 italic pt-1">${esc(lit.note)}</p>` : ''}
                            </div>
                        `;

                        const eventsHtml = dayEvs.length > 0
                            ? `<div class="space-y-2">
                                <p class="text-[11px] font-extrabold uppercase tracking-wider text-[#0B2545]">Church Activities &amp; Celebrations</p>
                                ${dayEvs.map(ev => `
                                    <a href="${ev.url}" class="block rounded-xl border border-slate-200 p-3 hover:bg-sky-50 transition">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="font-bold text-[#0B2545]">${esc(ev.title)}</span>
                                            <span class="px-2 py-0.5 rounded-full bg-sky-100 text-[#1E549F] text-[10px] font-bold">${esc(ev.eventTypeLabel)}</span>
                                        </div>
                                        <p class="text-[11px] text-slate-500 mt-0.5">${esc(ev.time)} &bull; ${esc(ev.venue)}</p>
                                    </a>
                                `).join('')}
                               </div>`
                            : '<p class="text-slate-400">No church youth activities or special celebrations scheduled for this date.</p>';

                        const rosaryHtml = lit && lit.rosaryMysteryKey
                            ? `<div class="rounded-xl border border-amber-200 bg-amber-50/70 p-3.5 flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <p class="text-[10px] font-extrabold uppercase tracking-wider text-amber-800">Daily Devotion &amp; Holy Rosary</p>
                                    <p class="text-xs font-bold text-[#0B2545] mt-0.5">${esc(lit.rosaryMysteryTitle)}</p>
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <a href="{{ route('prayers') }}?mystery=${encodeURIComponent(lit.rosaryMysteryKey)}#rosary"
                                       class="rounded-lg bg-[#0F2D59] hover:bg-[#16407B] text-white px-3 py-1.5 text-[11px] font-bold transition">
                                        Pray Rosary &rarr;
                                    </a>
                                    <a href="{{ route('prayers') }}"
                                       class="rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-[#0B2545] px-3 py-1.5 text-[11px] font-bold transition">
                                        Catholic Prayers
                                    </a>
                                </div>
                            </div>`
                            : '';

                        body.innerHTML = readingsHtml + rosaryHtml + eventsHtml;
                        document.getElementById('pycCalDetailModal').classList.remove('hidden');
                    };

                    window.pycCalCloseModal = function () {
                        document.getElementById('pycCalDetailModal').classList.add('hidden');
                    };

                    window.pycCalShift = async function (delta) {
                        viewDate = new Date(viewDate.getFullYear(), viewDate.getMonth() + delta, 1);
                        await ensureMonthLoaded(viewDate.getFullYear(), viewDate.getMonth());
                        renderCalendar();
                    };

                    window.pycCalToday = async function () {
                        const parts = todayStr.split('-');
                        viewDate = new Date(parseInt(parts[0], 10), parseInt(parts[1], 10) - 1, 1);
                        selectedDate = todayStr;
                        await ensureMonthLoaded(viewDate.getFullYear(), viewDate.getMonth());
                        renderCalendar();
                        renderDayPanel(todayStr);
                    };

                    renderCalendar();
                    renderDayPanel(selectedDate);
                })();
            </script>
        </div>
    </section>

    <!-- Main Bento Content -->
    <main class="mx-auto max-w-[1440px] px-4 sm:px-6 lg:px-8 pt-6 pb-8 space-y-6">
        <!-- Middle Row: 3 Columns (Events Cards + Ministries Grid + Photo/Video Gallery) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            <!-- Left 4 Columns: Upcoming Church Events & Liturgical Calendar -->
            <section id="events" class="lg:col-span-4 space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-extrabold text-[#0B2545]">Upcoming Church Events &amp; Calendar</h2>
                    <a href="{{ auth()->check() ? route('member.events') : route('login') }}" class="inline-flex items-center gap-1 text-xs font-bold text-[#1E549F] hover:underline">
                        <x-pyc-icon name="eye" class="h-3.5 w-3.5" />
                        <span>View All</span>
                    </a>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 lg:grid-cols-1 xl:grid-cols-3 gap-3">
                    @forelse($upcomingEvents->take(3) as $ev)
                        @php
                            $evPayload = [
                                'title' => $ev->title,
                                'date' => $ev->starts_at->timezone('Africa/Accra')->format('D, M j, Y • g:i A'),
                                'venue' => $ev->venue,
                                'description' => trim((string) ($ev->description ?? '')),
                                'banner' => $ev->bannerUrl() ?: ($pycBranding['default_event_banner_url'] ?? ''),
                            ];
                        @endphp
                        <div class="pyc-card-interactive p-3.5 flex flex-col justify-between space-y-2.5">
                            <div class="space-y-2">
                                <x-pyc-event-banner :src="$ev->bannerUrl()" :alt="$ev->title" class="h-28 w-full rounded-xl" />
                                @php $evLifecycle = $ev->lifecycleStatus(); @endphp
                                <div class="flex items-center justify-between gap-1.5">
                                    <div class="inline-flex items-center gap-1.5 rounded-lg bg-sky-50 border border-sky-100 px-2.5 py-1 text-[11px] font-bold text-[#0F2D59]">
                                        <svg class="h-3.5 w-3.5 text-[#1E549F]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25"/></svg>
                                        <span>{{ $ev->starts_at->timezone('Africa/Accra')->format('M d') }}</span>
                                    </div>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ $evLifecycle['badge_class'] }}">
                                        {{ $evLifecycle['label'] }}
                                    </span>
                                </div>
                                <h3 class="text-xs font-extrabold text-slate-900 leading-snug line-clamp-2">{{ $ev->title }}</h3>
                                <p class="text-[11px] text-emerald-700 font-medium flex items-center gap-1 truncate">
                                    <svg class="h-3 w-3 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z"/></svg>
                                    <span class="truncate">{{ $ev->venue }}</span>
                                </p>
                            </div>
                            <button type="button"
                                    onclick='pycOpenEventDetail(@json($evPayload))'
                                    class="inline-flex items-center gap-1 text-left text-[11px] font-bold text-[#1E549F] hover:underline cursor-pointer">
                                <x-pyc-icon name="eye" class="h-3.5 w-3.5" />
                                <span>View details</span>
                            </button>
                        </div>
                    @empty
                        <div class="sm:col-span-3 pyc-card p-6 text-center text-xs text-slate-500">
                            No upcoming events scheduled at this moment. Sign in to the CYC Portal to check past events and announcements.
                        </div>
                    @endforelse
                </div>
            </section>

            <!-- Center 4 Columns: Active Youth Ministries & Societies Showcase (Dynamic from MemberGroups) -->
            <section id="ministries" class="lg:col-span-4 space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-extrabold text-[#0B2545]">Active Youth Ministries &amp; Societies</h2>
                    @auth
                        @can('members.view')
                            <a href="{{ route('membership.index') }}" class="text-[11px] font-bold text-[#1E549F] hover:underline">Register &rarr;</a>
                        @endcan
                    @endauth
                </div>
                @if(isset($ministries) && $ministries->isNotEmpty())
                    <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-2 xl:grid-cols-4 gap-2.5">
                        @foreach($ministries as $grp)
                            @php
                                $lower = strtolower($grp->name);
                                $icon = match (true) {
                                    str_contains($lower, 'choir') || str_contains($lower, 'music') => 'music',
                                    str_contains($lower, 'knolta') || str_contains($lower, 'altar') => 'shield',
                                    str_contains($lower, 'lector') || str_contains($lower, 'reader') || str_contains($lower, 'bible') => 'book',
                                    str_contains($lower, 'media') || str_contains($lower, 'comm') => 'video',
                                    str_contains($lower, 'usher') || str_contains($lower, 'hosp') => 'badge',
                                    str_contains($lower, 'sport') || str_contains($lower, 'soccer') => 'sports',
                                    str_contains($lower, 'cyo') => 'trophy',
                                    default => 'cap',
                                };
                            @endphp
                            <div class="rounded-xl bg-[#EDF3FA] border border-slate-200/80 p-3 text-center flex flex-col items-center justify-center gap-1.5 hover:bg-white hover:shadow-xs transition">
                                <span class="h-8 w-8 rounded-xl bg-[#0F2D59] text-white flex items-center justify-center shrink-0">
                                    @switch($icon)
                                        @case('music')
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m9 9 10.5-3m0 6.553v3.75a2.25 2.25 0 0 1-1.632 2.163l-1.32.377a1.803 1.803 0 1 1-.99-3.467l2.31-.66a2.25 2.25 0 0 0 1.632-2.163Zm0 0V2.25L9 5.25v10.303"/></svg>
                                            @break
                                        @case('shield')
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z"/></svg>
                                            @break
                                        @case('book')
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25"/></svg>
                                            @break
                                        @case('video')
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m15.75 10.5 4.72-4.72a.75.75 0 0 1 1.28.53v11.38a.75.75 0 0 1-1.28.53l-4.72-4.72M4.5 18.75h9a2.25 2.25 0 0 0 2.25-2.25v-9a2.25 2.25 0 0 0-2.25-2.25h-9A2.25 2.25 0 0 0 2.25 7.5v9a2.25 2.25 0 0 0 2.25 2.25Z"/></svg>
                                            @break
                                        @case('badge')
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0"/></svg>
                                            @break
                                        @case('sports')
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9.004 9.004 0 0 0 8.716-6.747M12 21a9.004 9.004 0 0 1-8.716-6.747M12 21c2.485 0 4.5-4.03 4.5-9S14.485 3 12 3m0 18c-2.485 0-4.5-4.03-4.5-9S9.515 3 12 3m0 0a8.997 8.997 0 0 1 7.843 4.582M12 3a8.997 8.997 0 0 0-7.843 4.582"/></svg>
                                            @break
                                        @case('trophy')
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 18.75h-9m9 0a3 3 0 0 1 3 3h-15a3 3 0 0 1 3-3m9 0v-3.375c0-.621-.503-1.125-1.125-1.125h-.871M7.5 18.75v-3.375c0-.621.504-1.125 1.125-1.125h.872m5.007 0H9.497m5.007 0a7.454 7.454 0 0 1-.982-3.172"/></svg>
                                            @break
                                        @default
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4.26 10.147a60.438 60.438 0 0 0-.491 6.347A48.62 48.62 0 0 1 12 20.904a48.62 48.62 0 0 1 8.232-4.41 60.46 60.46 0 0 0-.491-6.347"/></svg>
                                    @endswitch
                                </span>
                                <p class="text-[11px] font-bold text-[#0B2545] leading-tight line-clamp-2">{{ $grp->name }}</p>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="pyc-card p-6 text-center text-xs text-slate-500">
                        Active ministries and societies are managed from the CYC Membership Register.
                    </div>
                @endif
            </section>

            <!-- Right 4 Columns: Church & Event Photo/Video Gallery -->
            <section id="gallery" class="lg:col-span-4 space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-extrabold text-[#0B2545]">Church &amp; Event Media Gallery</h2>
                    <div class="flex items-center gap-3">
                        <a href="{{ route('gallery') }}" class="text-xs font-bold text-[#1E549F] hover:underline">
                            Browse All &rarr;
                        </a>
                        @auth
                            @if(auth()->user()->canAccessMediaLibrary())
                                <a href="{{ route('admin.media.index') }}" class="text-[11px] font-bold text-slate-500 hover:text-[#0F2D59]">Manage</a>
                            @endif
                        @endauth
                    </div>
                </div>

                @if(isset($publicGalleryPhotos) && $publicGalleryPhotos->isNotEmpty())
                    @php
                        $landingSlides = $publicGalleryPhotos->map(fn ($p) => [
                            'url' => $p->url(),
                            'embedUrl' => $p->embedUrl(),
                            'thumb' => $p->thumbnailUrl(),
                            'isVideo' => $p->isVideo(),
                            'title' => $p->title ?: ($p->event?->title ?: 'St. Cecilia CYC Gallery'),
                            'caption' => $p->caption ?? '',
                        ])->values();
                    @endphp
                    <div class="grid grid-cols-2 gap-2.5">
                        @foreach($publicGalleryPhotos->take(4) as $gIdx => $photo)
                            <button type="button"
                                    onclick="pycOpenLandingSlides(@js($landingSlides), {{ $gIdx }})"
                                    class="group relative aspect-[4/3] rounded-xl overflow-hidden bg-slate-200 border border-slate-200/80 shadow-2xs cursor-pointer text-left">
                                @if($photo->isExternalVideo())
                                    @if($photo->thumbnailUrl())
                                        <img src="{{ $photo->thumbnailUrl() }}" alt="{{ $photo->title }}" class="h-full w-full object-cover group-hover:scale-105 transition duration-300">
                                    @else
                                        <div class="h-full w-full bg-gradient-to-br from-[#081F3F] to-[#1E549F] flex items-center justify-center text-[11px] font-bold text-sky-200">Video</div>
                                    @endif
                                    <span class="absolute inset-0 flex items-center justify-center bg-slate-950/25">
                                        <span class="h-9 w-9 rounded-full bg-[#F5C542] text-[#081F3F] flex items-center justify-center shadow-md">
                                            <svg class="h-4 w-4 ml-0.5" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                                        </span>
                                    </span>
                                @elseif($photo->isVideo())
                                    <video src="{{ $photo->url() }}" muted playsinline preload="metadata" class="h-full w-full object-cover group-hover:scale-105 transition duration-300"></video>
                                    <span class="absolute inset-0 flex items-center justify-center bg-slate-950/25">
                                        <span class="h-9 w-9 rounded-full bg-white/90 text-[#0F2D59] flex items-center justify-center shadow-md">
                                            <svg class="h-4 w-4 ml-0.5" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                                        </span>
                                    </span>
                                @else
                                    <img src="{{ $photo->url() }}" alt="{{ $photo->title ?? $photo->caption ?? 'CYC Gallery' }}"
                                         class="h-full w-full object-cover group-hover:scale-105 transition duration-300">
                                @endif
                                <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-slate-950/75 via-slate-950/20 to-transparent px-2.5 py-2 opacity-0 group-hover:opacity-100 transition">
                                    <p class="text-[10px] font-bold text-white truncate">{{ $photo->title ?: ($photo->event?->title ?: 'CYC Moment') }}</p>
                                </div>
                            </button>
                        @endforeach
                    </div>
                @else
                    <div class="grid grid-cols-2 gap-2.5">
                        @foreach(['Youth Fellowship', 'Liturgical Choir', 'Church Outreach', 'CYC Sports Day'] as $album)
                            <div class="aspect-[4/3] rounded-xl bg-gradient-to-br from-[#0F2D59]/10 to-[#1E549F]/20 border border-slate-200/80 flex items-center justify-center p-3 text-center">
                                <span class="text-xs font-bold text-[#0F2D59]">{{ $album }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>

        <!-- Bottom Row: Know Your Executives (KYE with Click-to-Expand Modal) + Deep Navy Footer -->
        <div id="about" class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
            <!-- Left 8 Columns: Know Your Executives (KYE) -->
            <section id="executives" class="lg:col-span-8 pyc-card p-5 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base sm:text-lg font-extrabold text-[#0B2545]">Know Your Executives (KYE)</h2>
                        <p class="text-[11px] text-slate-500">Click any executive card to view full profile &amp; portfolio.</p>
                    </div>
                    <div class="flex items-center gap-3">
                        @if(isset($executives) && $executives->count() > 5)
                            <button type="button"
                                    onclick="document.getElementById('pycAllKyeModal').classList.remove('hidden');"
                                    class="inline-flex items-center gap-1 text-xs font-bold text-[#1E549F] hover:underline cursor-pointer">
                                <x-pyc-icon name="eye" class="h-3.5 w-3.5" />
                                <span>View All ({{ $executives->count() }})</span>
                            </button>
                        @endif
                        @auth
                            @if(auth()->user()->isExecutiveOfficer())
                                <a href="{{ route('admin.executives.index') }}" class="text-xs font-bold text-slate-500 hover:text-[#0F2D59]">
                                    Manage
                                </a>
                            @endif
                        @endauth
                    </div>
                </div>

                @if(isset($executives) && $executives->isNotEmpty())
                    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 gap-3">
                        @foreach($executives->take(5) as $exec)
                            <button type="button"
                                    onclick="pycOpenKyeModal(@js($exec->full_name), @js($exec->position), @js($exec->tenure ?? '2025–2027'), @js($exec->bio ?? 'Serving the St. Cecilia Church Youth Council with faith, dedication, and servant leadership.'), @js($exec->photoUrl()), @js($exec->initials()))"
                                    class="rounded-2xl border border-slate-200/80 bg-slate-50/70 p-3.5 text-center flex flex-col items-center justify-between hover:bg-white hover:shadow-md hover:-translate-y-0.5 transition cursor-pointer group">
                                <div class="space-y-2 flex flex-col items-center">
                                    <div class="h-16 w-16 rounded-full bg-gradient-to-br from-[#081F3F] to-[#1D56A6] p-0.5 shadow-sm group-hover:ring-2 group-hover:ring-[#F5C542] transition">
                                        @if($exec->photoUrl())
                                            <img src="{{ $exec->photoUrl() }}" alt="{{ $exec->full_name }}" class="h-full w-full rounded-full object-cover">
                                        @else
                                            <div class="h-full w-full rounded-full bg-[#0F2D59] flex items-center justify-center text-sm font-extrabold text-[#F5C542]">
                                                {{ $exec->initials() }}
                                            </div>
                                        @endif
                                    </div>
                                    <p class="text-[10px] font-bold text-slate-500 leading-tight">{{ $exec->position }}</p>
                                    <h3 class="text-xs font-extrabold text-[#0B2545] leading-snug">{{ $exec->full_name }}</h3>
                                </div>
                                <p class="mt-2 text-[10px] font-semibold text-[#1E549F]">{{ $exec->tenure ?? '2025–2027' }}</p>
                            </button>
                        @endforeach
                    </div>
                @else
                    <div class="py-8 text-center text-xs text-slate-500">
                        Executive Council profiles are being updated by the Church Youth Council Secretariat.
                    </div>
                @endif
            </section>

            <!-- Right 4 Columns: Deep Navy Footer Card (Matching Reference Template) -->
            <footer id="contact" class="lg:col-span-4 rounded-2xl bg-gradient-to-br from-[#081E3F] to-[#0F2D59] text-white p-6 flex flex-col justify-between shadow-lg">
                <div class="grid grid-cols-2 gap-4 items-start">
                    <div class="space-y-3">
                        <x-pyc-logo variant="dark" subtitle="Church Youth Council" size="sm" />
                        <div class="text-xs text-sky-100/85 space-y-1">
                            <p class="font-bold text-white">{{ $pycBranding['parish_name'] ?? 'St. Cecilia Catholic Church' }}</p>
                            <p>{{ $pycBranding['address'] ?? 'Fafraha, Accra' }}</p>
                            @if(!empty($pycBranding['contact_phone']))
                                @foreach(array_filter(array_map('trim', preg_split('/[,;\r\n]+/', (string) $pycBranding['contact_phone']) ?: [])) as $cPhone)
                                    <p class="font-mono text-[11px] text-sky-100/90">
                                        <a href="tel:{{ preg_replace('/\s+/', '', $cPhone) }}" class="hover:text-[#F5C542] transition">{{ $cPhone }}</a>
                                    </p>
                                @endforeach
                            @endif
                            @if(!empty($pycBranding['contact_email']))
                                <p class="text-[11px] text-sky-100/90 truncate">{{ $pycBranding['contact_email'] }}</p>
                            @endif
                            <p class="text-[11px] text-amber-200/90 pt-1">
                                {{ $pycBranding['meeting_time'] ?: 'Sundays • 1:15 PM' }}
                            </p>
                        </div>
                    </div>

                    <div class="space-y-2 text-xs">
                        <p class="font-bold text-[#F5C542] uppercase tracking-wider text-[10px]">Quick Portal</p>
                        <ul class="space-y-1.5 text-sky-100/90 font-medium">
                            <li><a href="{{ route('login') }}" class="hover:text-[#F5C542] transition">Sign In</a></li>
                            <li><a href="#ministries" class="hover:text-[#F5C542] transition">Ministries</a></li>
                            <li><a href="#events" class="hover:text-[#F5C542] transition">Events</a></li>
                            <li><a href="{{ route('gallery') }}" class="hover:text-[#F5C542] transition">Media Gallery</a></li>
                            <li><a href="#executives" class="hover:text-[#F5C542] transition">Executives</a></li>
                        </ul>
                    </div>
                </div>

                <div class="mt-5 pt-3 border-t border-white/10 text-[11px] text-sky-200/70 flex items-center justify-between">
                    <span>&copy; {{ date('Y') }} CYC Church Youth Council</span>
                    <span>{{ $pycBranding['currency'] ?? 'GHS' }}</span>
                </div>
            </footer>
        </div>
    </main>

    <!-- Admin-Maintained Contact & Social Media Footer Bar -->
    <section class="bg-[#071933] text-sky-100 border-t border-white/10">
        <div class="mx-auto max-w-[1440px] px-4 sm:px-6 lg:px-8 py-5 flex flex-col md:flex-row items-center justify-between gap-4 text-xs">
            <div class="flex flex-wrap items-center justify-center md:justify-start gap-x-5 gap-y-2">
                @if(!empty($pycBranding['address']))
                    <span class="inline-flex items-center gap-1.5 text-sky-100/90">
                        <svg class="h-3.5 w-3.5 text-[#F5C542] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z"/></svg>
                        <span>{{ $pycBranding['address'] }}</span>
                    </span>
                @endif
                @if(!empty($pycBranding['contact_phone']))
                    @foreach(array_filter(array_map('trim', preg_split('/[,;\r\n]+/', (string) $pycBranding['contact_phone']) ?: [])) as $cPhone)
                        <a href="tel:{{ preg_replace('/\s+/', '', $cPhone) }}" class="inline-flex items-center gap-1.5 text-sky-100/90 hover:text-[#F5C542] transition">
                            <svg class="h-3.5 w-3.5 text-[#F5C542] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 0 0 2.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 0 1-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 0 0-1.091-.852H4.5A2.25 2.25 0 0 0 2.25 4.5v2.25Z"/></svg>
                            <span class="font-mono">{{ $cPhone }}</span>
                        </a>
                    @endforeach
                @endif
                @if(!empty($pycBranding['contact_email']))
                    <a href="mailto:{{ $pycBranding['contact_email'] }}" class="inline-flex items-center gap-1.5 text-sky-100/90 hover:text-[#F5C542] transition">
                        <svg class="h-3.5 w-3.5 text-[#F5C542] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75"/></svg>
                        <span>{{ $pycBranding['contact_email'] }}</span>
                    </a>
                @endif
            </div>

            @php
                $socialLinks = array_filter([
                    'Facebook' => $pycBranding['facebook_url'] ?? '',
                    'Instagram' => $pycBranding['instagram_url'] ?? '',
                    'YouTube' => $pycBranding['youtube_url'] ?? '',
                    'TikTok' => $pycBranding['tiktok_url'] ?? '',
                    'X' => $pycBranding['x_url'] ?? '',
                ], fn ($url) => !empty($url));
            @endphp

            <div class="flex flex-wrap items-center justify-center gap-2.5">
                @forelse($socialLinks as $platform => $socialUrl)
                    <a href="{{ $socialUrl }}"
                       target="_blank"
                       rel="noopener noreferrer"
                       title="{{ $platform }}"
                       aria-label="{{ $platform }}"
                       class="h-9 w-9 sm:w-auto sm:px-3.5 rounded-full bg-white/10 border border-white/15 hover:bg-[#F5C542] hover:text-[#081F3F] hover:border-[#F5C542] flex items-center justify-center gap-1.5 text-xs font-bold text-white transition-all duration-150 hover:-translate-y-0.5">
                        @switch($platform)
                            @case('Facebook')
                                <svg class="h-4 w-4 shrink-0" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M22 12c0-5.523-4.477-10-10-10S2 6.477 2 12c0 4.991 3.657 9.128 8.438 9.878v-6.987h-2.54V12h2.54V9.797c0-2.506 1.492-3.89 3.777-3.89 1.094 0 2.238.195 2.238.195v2.46h-1.26c-1.243 0-1.63.771-1.63 1.562V12h2.773l-.443 2.89h-2.33v6.988C18.343 21.128 22 16.991 22 12Z"/></svg>
                                @break
                            @case('Instagram')
                                <svg class="h-4 w-4 shrink-0" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M7.75 2h8.5A5.75 5.75 0 0 1 22 7.75v8.5A5.75 5.75 0 0 1 16.25 22h-8.5A5.75 5.75 0 0 1 2 16.25v-8.5A5.75 5.75 0 0 1 7.75 2Zm0 1.75A4 4 0 0 0 3.75 7.75v8.5a4 4 0 0 0 4 4h8.5a4 4 0 0 0 4-4v-8.5a4 4 0 0 0-4-4h-8.5Zm9.5 1.5a1.25 1.25 0 1 1 0 2.5 1.25 1.25 0 0 1 0-2.5ZM12 7a5 5 0 1 1 0 10 5 5 0 0 1 0-10Zm0 1.75a3.25 3.25 0 1 0 0 6.5 3.25 3.25 0 0 0 0-6.5Z"/></svg>
                                @break
                            @case('YouTube')
                                <svg class="h-4 w-4 shrink-0" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M21.582 7.186a2.506 2.506 0 0 0-1.768-1.768C18.254 5 12 5 12 5s-6.254 0-7.814.418A2.506 2.506 0 0 0 2.418 7.186C2 8.746 2 12 2 12s0 3.254.418 4.814a2.506 2.506 0 0 0 1.768 1.768C5.746 19 12 19 12 19s6.254 0 7.814-.418a2.506 2.506 0 0 0 1.768-1.768C22 15.254 22 12 22 12s0-3.254-.418-4.814ZM10 15.464V8.536L16 12l-6 3.464Z"/></svg>
                                @break
                            @case('TikTok')
                                <svg class="h-4 w-4 shrink-0" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M16.6 5.82s.51.5 0 0A4.278 4.278 0 0 1 15.54 3h-3.09v12.4a2.592 2.592 0 0 1-2.59 2.5c-1.42 0-2.6-1.16-2.6-2.6 0-1.72 1.66-3.01 3.37-2.48V9.66c-3.45-.46-6.47 2.22-6.47 5.64 0 3.33 2.76 5.7 5.69 5.7 3.14 0 5.69-2.55 5.69-5.7V9.01a7.35 7.35 0 0 0 4.3 1.38V7.3s-1.88.09-3.24-1.48Z"/></svg>
                                @break
                            @default
                                <svg class="h-3.5 w-3.5 shrink-0" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
                        @endswitch
                        <span class="hidden sm:inline text-[11px]">{{ $platform }}</span>
                    </a>
                @empty
                    <span class="text-[11px] text-sky-300/70">Follow {{ $pycBranding['short_name'] ?? 'SCC-CYC' }} on church channels</span>
                @endforelse
            </div>
        </div>
    </section>

    <!-- KYE Detail Modal -->
    <div id="pycKyeModal"
         onclick="if (event.target === this) this.classList.add('hidden');"
         class="hidden fixed inset-0 z-50 bg-slate-950/75 backdrop-blur-xs p-4 flex items-center justify-center">
        <div class="max-w-lg w-full bg-white rounded-3xl overflow-hidden shadow-2xl border border-slate-200">
            <div class="bg-gradient-to-r from-[#081F3F] to-[#16407B] px-6 py-5 flex items-center justify-between text-white">
                <span class="text-xs font-bold uppercase tracking-wider text-[#F5C542]">Know Your Executives (KYE)</span>
                <button type="button" onclick="document.getElementById('pycKyeModal').classList.add('hidden');"
                        class="rounded-lg p-1 text-sky-200 hover:bg-white/10 hover:text-white cursor-pointer" aria-label="Close modal">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <div class="p-6 sm:p-7 flex flex-col items-center text-center space-y-4">
                <div class="h-32 w-32 rounded-full bg-gradient-to-br from-[#081F3F] to-[#F5C542] p-1 shadow-lg">
                    <img id="pycKyeImg" src="" alt="" class="h-full w-full rounded-full object-cover hidden">
                    <div id="pycKyeInitials" class="h-full w-full rounded-full bg-[#0F2D59] flex items-center justify-center text-3xl font-extrabold text-[#F5C542]"></div>
                </div>
                <div class="space-y-1">
                    <span id="pycKyePosition" class="inline-block px-3 py-1 rounded-full bg-[#F5C542]/25 text-[#0B2545] text-xs font-extrabold"></span>
                    <h3 id="pycKyeName" class="text-xl font-extrabold text-[#0B2545] pt-1"></h3>
                    <p id="pycKyeTenure" class="text-xs font-semibold text-[#1E549F]"></p>
                </div>
                <p id="pycKyeBio" class="text-sm text-slate-600 leading-relaxed"></p>
                <button type="button" onclick="document.getElementById('pycKyeModal').classList.add('hidden');"
                        class="btn-pyc-primary px-6 py-2 text-xs">
                    Close Profile
                </button>
            </div>
        </div>
    </div>

    <!-- All Executives (KYE) Directory Modal -->
    @if(isset($executives) && $executives->count() > 5)
        <div id="pycAllKyeModal"
             onclick="if (event.target === this) this.classList.add('hidden');"
             class="hidden fixed inset-0 z-50 bg-slate-950/75 backdrop-blur-xs p-4 flex items-center justify-center">
            <div class="max-w-4xl w-full max-h-[85vh] bg-white rounded-3xl overflow-hidden shadow-2xl border border-slate-200 flex flex-col">
                <div class="bg-gradient-to-r from-[#081F3F] to-[#16407B] px-6 py-4 flex items-center justify-between text-white shrink-0">
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-[#F5C542]">Council Directory</span>
                        <h3 class="text-base font-extrabold">All Know Your Executives (KYE)</h3>
                    </div>
                    <button type="button" onclick="document.getElementById('pycAllKyeModal').classList.add('hidden');"
                            class="rounded-lg p-1 text-sky-200 hover:bg-white/10 hover:text-white cursor-pointer" aria-label="Close">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                <div class="p-6 overflow-y-auto grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-4">
                    @foreach($executives as $exec)
                        <button type="button"
                                onclick="document.getElementById('pycAllKyeModal').classList.add('hidden'); pycOpenKyeModal(@js($exec->full_name), @js($exec->position), @js($exec->tenure ?? '2025–2027'), @js($exec->bio ?? 'Serving the St. Cecilia Church Youth Council with faith, dedication, and servant leadership.'), @js($exec->photoUrl()), @js($exec->initials()))"
                                class="rounded-2xl border border-slate-200/80 bg-slate-50/70 p-4 text-center flex flex-col items-center justify-between hover:bg-white hover:shadow-md transition cursor-pointer">
                            <div class="space-y-2 flex flex-col items-center">
                                <div class="h-16 w-16 rounded-full bg-gradient-to-br from-[#081F3F] to-[#1D56A6] p-0.5 shadow-sm">
                                    @if($exec->photoUrl())
                                        <img src="{{ $exec->photoUrl() }}" alt="{{ $exec->full_name }}" class="h-full w-full rounded-full object-cover">
                                    @else
                                        <div class="h-full w-full rounded-full bg-[#0F2D59] flex items-center justify-center text-sm font-extrabold text-[#F5C542]">
                                            {{ $exec->initials() }}
                                        </div>
                                    @endif
                                </div>
                                <p class="text-[10px] font-bold text-slate-500 leading-tight">{{ $exec->position }}</p>
                                <h4 class="text-xs font-extrabold text-[#0B2545] leading-snug">{{ $exec->full_name }}</h4>
                            </div>
                            <p class="mt-2 text-[10px] font-semibold text-[#1E549F]">{{ $exec->tenure ?? '2025–2027' }}</p>
                        </button>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    <!-- Landing Event Details Modal -->
    <div id="pycLandingEventModal"
         onclick="if (event.target === this) document.getElementById('pycLandingEventModal').classList.add('hidden');"
         class="hidden fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-xs p-4 flex items-center justify-center">
        <div class="max-w-lg w-full bg-white rounded-3xl overflow-hidden shadow-2xl">
            <div id="pycEventModalBannerWrap" class="relative h-52 bg-gradient-to-br from-[#0F2D59] to-[#1E549F] overflow-hidden">
                <img id="pycEventModalBanner" src="" alt="" class="h-full w-full object-cover hidden">
                <button type="button"
                        onclick="document.getElementById('pycLandingEventModal').classList.add('hidden');"
                        aria-label="Close event details"
                        class="absolute top-3 right-3 h-9 w-9 rounded-full bg-slate-950/60 hover:bg-slate-950/85 text-white flex items-center justify-center cursor-pointer transition">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <div class="p-6 space-y-3">
                <p id="pycEventModalDate" class="text-xs font-bold text-[#1E549F] uppercase tracking-wider"></p>
                <h3 id="pycEventModalTitle" class="text-xl font-extrabold text-slate-900"></h3>
                <p id="pycEventModalVenue" class="text-xs font-semibold text-emerald-700"></p>
                <p id="pycEventModalDesc" class="text-sm text-slate-600 leading-relaxed"></p>
                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                    <button type="button"
                            onclick="document.getElementById('pycLandingEventModal').classList.add('hidden');"
                            class="px-4 py-2 rounded-full border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer">
                        Close
                    </button>
                    <a href="{{ auth()->check() ? route('member.events') : route('login') }}"
                       class="btn-pyc-primary px-5 py-2 text-xs">
                        {{ auth()->check() ? 'Register / View in Portal' : 'Sign In to Register' }} &rarr;
                    </a>
                </div>
            </div>
        </div>
    </div>
    <script>
        window.pycOpenEventDetail = function (ev) {
            const modal = document.getElementById('pycLandingEventModal');
            const img = document.getElementById('pycEventModalBanner');
            if (ev.banner) {
                img.src = ev.banner;
                img.alt = ev.title || '';
                img.classList.remove('hidden');
            } else {
                img.classList.add('hidden');
            }
            document.getElementById('pycEventModalDate').textContent = ev.date || '';
            document.getElementById('pycEventModalTitle').textContent = ev.title || '';
            document.getElementById('pycEventModalVenue').textContent = ev.venue ? `Venue: ${ev.venue}` : '';
            document.getElementById('pycEventModalDesc').textContent = ev.description || 'Sign in to the CYC Member Portal for full schedule, attendance pass, and registration details.';
            modal.classList.remove('hidden');
        };
    </script>

    <!-- Landing Navigatable Album Slide Modal -->
    <div id="pycLandingGalleryModal"
         onclick="if (event.target === this) pycCloseLandingGallery();"
         class="hidden fixed inset-0 z-50 bg-slate-950/90 backdrop-blur-xs p-3 sm:p-6 flex items-center justify-center">
        <div class="max-w-5xl w-full bg-white rounded-3xl overflow-hidden shadow-2xl">
            <div class="relative bg-slate-950 flex items-center justify-center min-h-[280px] max-h-[72vh]">
                <img id="pycLandingGalleryImg" src="" alt="" class="max-h-[72vh] w-auto object-contain hidden">
                <video id="pycLandingGalleryVideo" src="" controls class="max-h-[72vh] w-full hidden"></video>
                <iframe id="pycLandingGalleryFrame" src="" class="w-full aspect-video hidden" allowfullscreen allow="autoplay; encrypted-media"></iframe>

                <button type="button" onclick="pycStepLandingSlide(-1)" aria-label="Previous slide"
                        class="absolute left-3 top-1/2 -translate-y-1/2 h-10 w-10 rounded-full bg-white/90 hover:bg-[#F5C542] text-[#081F3F] shadow-lg flex items-center justify-center cursor-pointer transition">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5"/></svg>
                </button>
                <button type="button" onclick="pycStepLandingSlide(1)" aria-label="Next slide"
                        class="absolute right-3 top-1/2 -translate-y-1/2 h-10 w-10 rounded-full bg-white/90 hover:bg-[#F5C542] text-[#081F3F] shadow-lg flex items-center justify-center cursor-pointer transition">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
                </button>
                <span id="pycLandingGalleryCounter" class="absolute top-3 right-3 px-3 py-1 rounded-full bg-slate-950/75 text-white text-[11px] font-bold"></span>
            </div>
            <div class="px-5 py-3.5 space-y-3">
                <div class="flex items-center justify-between gap-4">
                    <div class="min-w-0">
                        <h3 id="pycLandingGalleryTitle" class="text-sm font-extrabold text-slate-900 truncate"></h3>
                        <p id="pycLandingGalleryCaption" class="text-xs text-slate-500 truncate"></p>
                    </div>
                    <button type="button" onclick="pycCloseLandingGallery();" class="btn-pyc-primary py-1.5 px-4 text-xs shrink-0">Close</button>
                </div>
                <div id="pycLandingGalleryThumbs" class="flex items-center gap-2 overflow-x-auto pb-1"></div>
            </div>
        </div>
    </div>

    <script>
        function pycOpenKyeModal(name, position, tenure, bio, photoUrl, initials) {
            document.getElementById('pycKyeName').textContent = name;
            document.getElementById('pycKyePosition').textContent = position;
            document.getElementById('pycKyeTenure').textContent = 'Tenure: ' + tenure;
            document.getElementById('pycKyeBio').textContent = bio;

            const img = document.getElementById('pycKyeImg');
            const initEl = document.getElementById('pycKyeInitials');
            if (photoUrl) {
                img.src = photoUrl;
                img.alt = name;
                img.classList.remove('hidden');
                initEl.classList.add('hidden');
            } else {
                img.classList.add('hidden');
                initEl.textContent = initials;
                initEl.classList.remove('hidden');
            }
            document.getElementById('pycKyeModal').classList.remove('hidden');
        }

        let pycLandingSlides = [];
        let pycLandingIdx = 0;

        function pycRenderLandingSlide() {
            const slide = pycLandingSlides[pycLandingIdx];
            if (!slide) return;
            const img = document.getElementById('pycLandingGalleryImg');
            const vid = document.getElementById('pycLandingGalleryVideo');
            const frame = document.getElementById('pycLandingGalleryFrame');
            document.getElementById('pycLandingGalleryTitle').textContent = slide.title || 'CYC Album';
            document.getElementById('pycLandingGalleryCaption').textContent = slide.caption || '';
            document.getElementById('pycLandingGalleryCounter').textContent = `Slide ${pycLandingIdx + 1} of ${pycLandingSlides.length}`;

            img.classList.add('hidden'); img.src = '';
            vid.pause(); vid.classList.add('hidden'); vid.src = '';
            frame.classList.add('hidden'); frame.src = '';

            if (slide.embedUrl) {
                frame.src = slide.embedUrl;
                frame.classList.remove('hidden');
            } else if (slide.isVideo) {
                vid.src = slide.url;
                vid.classList.remove('hidden');
            } else {
                img.src = slide.url;
                img.classList.remove('hidden');
            }

            const thumbs = document.getElementById('pycLandingGalleryThumbs');
            thumbs.innerHTML = pycLandingSlides.map((s, i) => `
                <button type="button" onclick="pycLandingIdx = ${i}; pycRenderLandingSlide();"
                        class="h-11 w-16 rounded-lg overflow-hidden shrink-0 border-2 ${i === pycLandingIdx ? 'border-[#F5C542] ring-2 ring-[#0F2D59]' : 'border-transparent opacity-60 hover:opacity-100'} cursor-pointer bg-slate-900">
                    ${s.thumb ? `<img src="${s.thumb}" class="h-full w-full object-cover" alt="">` : `<span class="text-[9px] font-bold text-white flex items-center justify-center h-full">VID</span>`}
                </button>
            `).join('');
        }

        function pycOpenLandingSlides(slides, startIdx) {
            pycLandingSlides = Array.isArray(slides) ? slides : [];
            pycLandingIdx = startIdx || 0;
            pycRenderLandingSlide();
            document.getElementById('pycLandingGalleryModal').classList.remove('hidden');
        }

        function pycStepLandingSlide(delta) {
            if (pycLandingSlides.length <= 1) return;
            pycLandingIdx = (pycLandingIdx + delta + pycLandingSlides.length) % pycLandingSlides.length;
            pycRenderLandingSlide();
        }

        function pycCloseLandingGallery() {
            const vid = document.getElementById('pycLandingGalleryVideo');
            const frame = document.getElementById('pycLandingGalleryFrame');
            if (vid) vid.pause();
            if (frame) frame.src = '';
            document.getElementById('pycLandingGalleryModal').classList.add('hidden');
        }

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                document.getElementById('pycKyeModal')?.classList.add('hidden');
                document.getElementById('pycAllKyeModal')?.classList.add('hidden');
                pycCloseLandingGallery();
            }
            const modal = document.getElementById('pycLandingGalleryModal');
            if (modal && !modal.classList.contains('hidden')) {
                if (e.key === 'ArrowRight') pycStepLandingSlide(1);
                if (e.key === 'ArrowLeft') pycStepLandingSlide(-1);
            }
        });
    </script>

    <!-- Floating Glassmorphic Mobile Bottom Tab Bar -->
    <nav class="md:hidden fixed bottom-2.5 inset-x-3 z-40 rounded-2xl bg-[#081F3F]/88 backdrop-blur-xl border border-white/15 shadow-[0_12px_32px_rgba(8,31,63,0.42)] px-3 py-2 flex items-center justify-around text-[11px] font-semibold text-sky-200/85">
        <a href="#home" class="flex flex-col items-center gap-0.5 text-[#F5C542]">
            <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24"><path d="M11.47 3.841a.75.75 0 0 1 1.06 0l8.69 8.69a.75.75 0 1 0 1.06-1.061l-8.689-8.69a2.25 2.25 0 0 0-3.182 0l-8.69 8.69a.75.75 0 1 0 1.061 1.06l8.69-8.689Z"/><path d="m12 5.432 8.159 8.159c.03.03.06.058.091.086v6.198c0 1.035-.84 1.875-1.875 1.875H15a.75.75 0 0 1-.75-.75v-4.5a.75.75 0 0 0-.75-.75h-3a.75.75 0 0 0-.75.75V21a.75.75 0 0 1-.75.75H5.625a1.875 1.875 0 0 1-1.875-1.875v-6.198a2.29 2.29 0 0 0 .091-.086L12 5.432Z"/></svg>
            <span>Home</span>
        </a>
        <a href="#events" class="flex flex-col items-center gap-0.5 hover:text-[#F5C542]">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25"/></svg>
            <span>Events</span>
        </a>
        <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="flex flex-col items-center gap-0.5 hover:text-[#F5C542]">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0"/></svg>
            <span>{{ auth()->check() ? 'Portal' : 'Login' }}</span>
        </a>
        <a href="#executives" class="flex flex-col items-center gap-0.5 hover:text-[#F5C542]">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719"/></svg>
            <span>Executives</span>
        </a>
    </nav>
    <x-pyc-command-palette />
    <x-pyc-rosary-loader overlay />

    @if(($birthdayCelebrants ?? collect())->isNotEmpty())
        @php
            $bdayDateKey = now('Africa/Accra')->format('Y-m-d');
        @endphp
        <canvas id="pycLandingConfetti" class="hidden fixed inset-0 z-[75] pointer-events-none"></canvas>
        <div id="pycBirthdayModal"
             role="dialog"
             aria-modal="true"
             aria-labelledby="pycBirthdayModalTitle"
             class="hidden fixed inset-0 z-[70] bg-slate-950/65 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="relative w-full max-w-xl rounded-3xl bg-white shadow-2xl border border-[#F5C542]/40 overflow-hidden">
                <div class="bg-gradient-to-r from-[#0B2545] via-[#13386B] to-[#0B2545] text-white px-6 py-5 border-b-2 border-[#F5C542] flex items-center justify-between gap-4">
                    <div>
                        <p class="text-[11px] font-extrabold uppercase tracking-widest text-[#F5C542]">St. Cecilia Church Youth Council</p>
                        <h2 id="pycBirthdayModalTitle" class="text-lg sm:text-xl font-extrabold mt-0.5">
                            Happy Birthday to Our {{ $birthdayCelebrants->count() > 1 ? 'Celebrants' : 'Celebrant' }}
                        </h2>
                    </div>
                    <button type="button"
                            onclick="window.pycDismissBirthdayModal()"
                            aria-label="Close birthday modal"
                            class="rounded-xl p-2 text-sky-100 hover:bg-white/10 hover:text-white transition cursor-pointer">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <div class="p-6 space-y-4 max-h-[65vh] overflow-y-auto">
                    <div class="grid grid-cols-1 {{ $birthdayCelebrants->count() > 1 ? 'sm:grid-cols-2' : '' }} gap-4">
                        @foreach($birthdayCelebrants as $celebrant)
                            @php
                                $celebrantPhoto = $celebrant->resolvedProfilePhotoUrl();
                                $celebrantGroups = $celebrant->groups->pluck('name')->take(2)->implode(' • ');
                            @endphp
                            <div class="flex items-center gap-4 rounded-2xl border border-slate-200/80 bg-slate-50/70 p-4">
                                @if($celebrantPhoto)
                                    <img src="{{ $celebrantPhoto }}"
                                         alt="{{ $celebrant->fullName() }}"
                                         class="h-16 w-16 rounded-2xl object-cover ring-2 ring-[#F5C542] shrink-0 shadow-sm">
                                @else
                                    <div class="h-16 w-16 rounded-2xl bg-gradient-to-br from-[#0F2D59] to-[#1E549F] ring-2 ring-[#F5C542] flex items-center justify-center shrink-0 shadow-sm">
                                        <svg class="h-8 w-8 text-[#F5C542]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8.25v-1.5m0 1.5c-1.355 0-2.697.056-4.024.166C6.845 8.51 6 9.473 6 10.608v2.513m6-4.871c1.355 0 2.697.056 4.024.166C17.155 8.51 18 9.473 18 10.608v2.513M15 8.25v-1.5m-6 1.5v-1.5m12 9.75-1.5.75a3.354 3.354 0 0 1-3 0 3.354 3.354 0 0 0-3 0 3.354 3.354 0 0 1-3 0 3.354 3.354 0 0 0-3 0 3.354 3.354 0 0 1-3 0L3 16.5m15-3.379a48.474 48.474 0 0 0-6-.371c-2.032 0-4.034.126-6 .371m12 0c.39.049.777.102 1.163.16 1.07.16 1.837 1.094 1.837 2.175v5.169c0 .621-.504 1.125-1.125 1.125H4.125A1.125 1.125 0 0 1 3 20.625v-5.17c0-1.08.768-2.014 1.837-2.174A47.78 47.78 0 0 1 6 13.12M12.265 3.11a.375.375 0 1 1-.53 0L12 2.845l.265.265Zm-3 0a.375.375 0 1 1-.53 0L9 2.845l.265.265Zm6 0a.375.375 0 1 1-.53 0L15 2.845l.265.265Z"/>
                                        </svg>
                                    </div>
                                @endif
                                <div class="min-w-0">
                                    <p class="text-sm font-extrabold text-slate-900 truncate">{{ $celebrant->fullName() }}</p>
                                    <p class="text-xs font-semibold text-[#1E549F] truncate mt-0.5">
                                        {{ $celebrantGroups ?: 'Church Youth Council Member' }}
                                    </p>
                                    <p class="text-[11px] text-slate-500 mt-1">Celebrating today, {{ now('Africa/Accra')->format('d M') }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed text-center bg-[#0F2D59]/5 rounded-2xl px-4 py-3 border border-[#0F2D59]/10">
                        May the Lord bless {{ $birthdayCelebrants->count() > 1 ? 'our celebrants' : 'you' }} with abundant grace, good health, and joyful service in His vineyard.
                    </p>
                </div>

                <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex justify-end">
                    <button type="button"
                            onclick="window.pycDismissBirthdayModal()"
                            class="px-5 py-2.5 rounded-xl bg-[#0F2D59] hover:bg-[#13386B] text-white text-xs font-bold shadow-sm transition cursor-pointer">
                        Celebrate &amp; Continue
                    </button>
                </div>
            </div>
        </div>

        <script>
            (function () {
                const storageKey = 'pyc_bday_modal_dismissed_{{ $bdayDateKey }}';
                const modal = document.getElementById('pycBirthdayModal');
                let stopConfetti = null;

                window.pycDismissBirthdayModal = function () {
                    if (modal) modal.classList.add('hidden');
                    if (typeof stopConfetti === 'function') stopConfetti();
                    try { sessionStorage.setItem(storageKey, '1'); } catch (_) {}
                };

                document.addEventListener('DOMContentLoaded', function () {
                    let dismissed = false;
                    try { dismissed = sessionStorage.getItem(storageKey) === '1'; } catch (_) {}
                    if (dismissed || !modal) return;

                    modal.classList.remove('hidden');
                    if (typeof window.pycLaunchConfetti === 'function') {
                        stopConfetti = window.pycLaunchConfetti('pycLandingConfetti', 6000);
                    }
                });

                modal?.addEventListener('click', function (e) {
                    if (e.target === modal) window.pycDismissBirthdayModal();
                });

                document.addEventListener('keydown', function (e) {
                    if (e.key === 'Escape' && modal && !modal.classList.contains('hidden')) {
                        window.pycDismissBirthdayModal();
                    }
                });
            })();
        </script>
    @endif
    <x-pyc-pwa-install />
    <x-pyc-faith-chatbot />
    <x-pyc-whats-new-modal />
    <x-pyc-secret-santa-modal />
</body>
</html>
