<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0F2D59">
    <link rel="manifest" href="/manifest.webmanifest">
    <title>Catholic Books &amp; Liturgical Library — {{ $pycBranding['organization_name'] ?? 'St. Cecilia CYC' }}</title>
    @if(!empty($pycBranding['favicon_url']))
        <link rel="icon" href="{{ $pycBranding['favicon_url'] }}">
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#FAF8F3] font-sans antialiased text-slate-900 overflow-x-hidden">

    <!-- Top Royal Navy Header (Sticky App Bar) -->
    <header class="sticky top-0 z-30 bg-[#0B2545]/95 backdrop-blur-xl text-white border-b-2 border-[#F5C542]">
        <div class="mx-auto max-w-[1440px] px-3.5 sm:px-6 lg:px-8 py-2.5 sm:py-4 flex items-center justify-between gap-2 sm:gap-4">
            <div class="flex items-center gap-2 min-w-0">
                <a href="{{ route('home') }}" class="md:hidden pyc-tap inline-flex items-center justify-center h-9 w-9 rounded-xl bg-white/10 text-sky-100 hover:bg-white/20 shrink-0" aria-label="Back to Home">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5"/></svg>
                </a>
                <a href="{{ route('home') }}" class="focus:outline-none min-w-0 shrink-0 hidden md:block">
                    <x-pyc-logo variant="dark" subtitle="Church Youth Council" size="sm" />
                </a>
                <div class="md:hidden min-w-0">
                    <p class="text-[10px] font-extrabold uppercase tracking-wider text-[#F5C542] leading-none">Sacred Library</p>
                    <p class="text-sm font-extrabold text-white truncate">Bible &amp; Hymnal</p>
                </div>
            </div>

            <div class="flex items-center gap-2 sm:gap-5 shrink-0">
                <a href="{{ route('home') }}" class="hidden md:inline text-xs font-semibold text-sky-100 hover:text-[#F5C542] transition">&larr; Home</a>
                <a href="{{ route('readings') }}" class="hidden md:inline text-xs font-semibold text-sky-100 hover:text-[#F5C542] transition">Daily Readings</a>
                <a href="{{ route('prayers') }}" class="hidden md:inline text-xs font-semibold text-sky-100 hover:text-[#F5C542] transition">Prayers &amp; Rosary</a>
                <a href="{{ route('games.index') }}" class="hidden md:inline text-xs font-semibold text-sky-100 hover:text-[#F5C542] transition">Games &amp; Quizzes</a>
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
        @if(session('status'))
            <div class="rounded-2xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-xs font-bold text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        <!-- Header & Tabs -->
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-3 sm:gap-4">
            <div class="hidden sm:block">
                <span class="text-xs font-bold uppercase tracking-wider text-[#1E549F]">Liturgical &amp; Scriptural Reference</span>
                <h1 class="mt-1 text-2xl sm:text-3xl font-extrabold text-[#0B2545]">Catholic Books &amp; Liturgical Library</h1>
                <p class="mt-1 text-sm text-slate-600">73-Book Catholic Bible (Douay-Rheims), Order of the Roman Missal, GIRM, Liturgical Ordo, and downloadable Church PDFs.</p>
            </div>

            <div class="flex flex-nowrap lg:flex-wrap overflow-x-auto no-scrollbar rounded-2xl bg-white p-1 border border-slate-200 shadow-xs gap-1">
                <button type="button" data-book-tab="bible" onclick="pycSwitchBookTab('bible')" class="pyc-tap shrink-0 whitespace-nowrap px-3.5 py-2 rounded-xl text-xs font-extrabold cursor-pointer bg-[#0F2D59] text-white">Catholic Bible</button>
                <button type="button" data-book-tab="missal" onclick="pycSwitchBookTab('missal')" class="pyc-tap shrink-0 whitespace-nowrap px-3.5 py-2 rounded-xl text-xs font-extrabold cursor-pointer text-slate-600 hover:text-[#0F2D59]">Roman Missal</button>
                <button type="button" data-book-tab="girm" onclick="pycSwitchBookTab('girm')" class="pyc-tap shrink-0 whitespace-nowrap px-3.5 py-2 rounded-xl text-xs font-extrabold cursor-pointer text-slate-600 hover:text-[#0F2D59]">GIRM</button>
                <button type="button" data-book-tab="ordo" onclick="pycSwitchBookTab('ordo')" class="pyc-tap shrink-0 whitespace-nowrap px-3.5 py-2 rounded-xl text-xs font-extrabold cursor-pointer text-slate-600 hover:text-[#0F2D59]">Liturgical Ordo</button>
                <button type="button" data-book-tab="hymnal" onclick="pycSwitchBookTab('hymnal')" class="pyc-tap shrink-0 whitespace-nowrap px-3.5 py-2 rounded-xl text-xs font-extrabold cursor-pointer text-slate-600 hover:text-[#0F2D59]">Hymnal ({{ count($hymns ?? []) }})</button>
                <button type="button" data-book-tab="library" onclick="pycSwitchBookTab('library')" class="pyc-tap shrink-0 whitespace-nowrap px-3.5 py-2 rounded-xl text-xs font-extrabold cursor-pointer text-slate-600 hover:text-[#0F2D59]">PDFs ({{ count($uploadedBooks) }})</button>
            </div>
        </div>

        <!-- TAB 1: 73-BOOK CATHOLIC BIBLE -->
        <section id="pycBookPanel-bible" class="pyc-book-panel grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-6 items-start">
            <div class="lg:col-span-4 pyc-card p-4 sm:p-5 space-y-3 sm:space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-sm sm:text-base font-extrabold text-[#0B2545]">Bible Reader</h2>
                    <button type="button"
                            onclick="document.getElementById('pycBibleControlsWrap')?.classList.toggle('hidden')"
                            class="lg:hidden pyc-tap px-3 py-1.5 rounded-xl bg-[#0F2D59] text-white text-[11px] font-bold cursor-pointer">
                        Change Book / Version
                    </button>
                </div>
                <div id="pycBibleControlsWrap" class="hidden lg:block space-y-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Bible Version</label>
                        <select id="pycBibleVersion" onchange="pycLoadBibleChapter()" class="pyc-input py-2 text-xs bg-white w-full">
                            @foreach($bibleVersions as $code => $label)
                                <option value="{{ $code }}" @selected($code === ($initialTranslation ?? 'dra'))>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Select Book</label>
                        <select id="pycBibleBook" onchange="pycUpdateChapterRange()" class="pyc-input py-2 text-xs bg-white w-full">
                            @foreach($bibleGroups as $groupName => $books)
                                <optgroup label="{{ $groupName }}">
                                    @foreach($books as $bk)
                                        <option value="{{ $bk['name'] }}" data-chapters="{{ $bk['chapters'] }}" @selected($bk['name'] === $initialBook)>
                                            {{ $bk['name'] }} ({{ $bk['chapters'] }} ch.)
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Chapter</label>
                            <input type="number" id="pycBibleChapter" min="1" max="150" value="{{ $initialChapter }}" class="pyc-input py-2 text-xs w-full">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Verses (Optional)</label>
                            <input type="text" id="pycBibleVerses" value="{{ request('verses') }}" placeholder="e.g. 1-12 or 1,3,5-8" class="pyc-input py-2 text-xs w-full">
                        </div>
                    </div>
                    <button type="button" onclick="pycLoadBibleChapter()" class="btn-pyc-primary w-full py-2.5 text-xs">
                        Read Chapter
                    </button>
                </div>

                <div class="pt-3 border-t border-slate-100 space-y-2">
                    <p class="text-[11px] font-extrabold uppercase tracking-wider text-[#1E549F]">Deuterocanonical Quick Links</p>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach(['Wisdom', 'Sirach', 'Tobit', 'Judith', 'Baruch', '1 Maccabees', '2 Maccabees'] as $dc)
                            <button type="button" onclick="pycQuickBible('{{ $dc }}', 1)"
                                    class="px-2.5 py-1 rounded-full bg-amber-50 border border-amber-200 text-[11px] font-bold text-amber-900 hover:bg-amber-100 cursor-pointer">
                                {{ $dc }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 space-y-2">
                    <p class="text-[11px] font-extrabold uppercase tracking-wider text-emerald-700">Saved Bookmarks</p>
                    <div id="pycBibleBookmarksList" class="space-y-1.5 text-xs">
                        <p class="text-[11px] text-slate-400">No bookmarks saved yet.</p>
                    </div>
                </div>
            </div>

            <div class="lg:col-span-8 pyc-card p-6 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-3">
                    <div>
                        <p id="pycBibleVersionLabel" class="text-[11px] font-extrabold uppercase tracking-wider text-[#1E549F]">{{ $initialChapterData['translation_label'] ?? 'Douay-Rheims Catholic Bible (73 Books)' }}</p>
                        <h2 id="pycBibleTitle" class="text-xl font-extrabold text-[#0B2545]">{{ $initialChapterData['reference'] }}</h2>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <div class="inline-flex items-center rounded-full border border-slate-200 bg-slate-50 p-0.5 text-[11px] font-bold">
                            <button type="button" onclick="pycStepChapter(-1)" class="px-2.5 py-1 rounded-full text-slate-600 hover:bg-white hover:text-[#0B2545] cursor-pointer transition" title="Previous Chapter">&larr; Prev</button>
                            <button type="button" onclick="pycStepChapter(1)" class="px-2.5 py-1 rounded-full text-slate-600 hover:bg-white hover:text-[#0B2545] cursor-pointer transition" title="Next Chapter">Next &rarr;</button>
                        </div>
                        <select id="pycBibleSpeed" class="rounded-full border border-slate-200 bg-white px-2.5 py-1.5 text-[11px] font-bold text-[#0B2545] cursor-pointer" title="Reading Speed">
                            <option value="0.85">0.85x</option>
                            <option value="0.96" selected>1.0x</option>
                            <option value="1.15">1.15x</option>
                        </select>
                        <button type="button" id="pycBibleCopyBtn" onclick="pycCopyBiblePassage()"
                                class="inline-flex items-center gap-1 rounded-full border border-slate-200 bg-white hover:bg-slate-50 text-[#0B2545] px-3 py-1.5 text-xs font-bold cursor-pointer transition">
                            <span id="pycBibleCopyLabel">Copy</span>
                        </button>
                        <button type="button" onclick="pycSaveBibleBookmark()"
                                class="inline-flex items-center gap-1 rounded-full border border-amber-300 bg-amber-50 hover:bg-amber-100 text-amber-900 px-3 py-1.5 text-xs font-bold cursor-pointer transition"
                                title="Save passage to your bookmarks">
                            <span id="pycBibleBookmarkLabel">Bookmark</span>
                        </button>
                        <button type="button" id="pycBibleSpeakBtn" onclick="pycToggleBibleAudio()"
                                class="inline-flex items-center gap-1.5 rounded-full bg-[#0F2D59] hover:bg-[#16407B] text-white px-4 py-1.5 text-xs font-extrabold cursor-pointer transition">
                            <span id="pycBibleSpeakLabel">Listen to Chapter</span>
                        </button>
                    </div>
                </div>
                <div id="pycBibleText" class="text-sm sm:text-base leading-relaxed text-slate-800 font-serif max-h-[65vh] overflow-y-auto pr-1 space-y-2">
                    @if(!empty($initialChapterData['verses']))
                        @foreach($initialChapterData['verses'] as $v)
                            <p data-verse-row="{{ $v['verse'] }}" title="Click to read from verse {{ $v['verse'] }}" class="leading-relaxed rounded-lg px-2 py-0.5 -mx-2 hover:bg-slate-50 cursor-pointer transition-colors duration-200">
                                <sup class="font-sans text-[11px] font-extrabold text-[#1E549F] mr-1.5 select-none" aria-hidden="true">{{ $v['verse'] }}</sup><span class="pyc-verse-text">{{ $v['text'] }}</span>
                            </p>
                        @endforeach
                    @else
                        <p class="whitespace-pre-line">{{ $initialChapterData['text'] }}</p>
                    @endif
                </div>
            </div>
        </section>

        <!-- TAB 2: ORDER OF THE ROMAN MISSAL -->
        <section id="pycBookPanel-missal" class="pyc-book-panel hidden space-y-5">
            <div class="pyc-card p-4 flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2">
                    @foreach($missalOrder as $section)
                        <a href="#missal-{{ $section['slug'] ?? $loop->index }}"
                           class="px-3 py-1.5 rounded-full bg-sky-50 border border-sky-200 text-xs font-bold text-[#0F2D59] hover:bg-[#0F2D59] hover:text-white transition">
                            {{ $section['part'] }}
                        </a>
                    @endforeach
                </div>
                <div class="inline-flex rounded-xl bg-slate-100 p-1 text-[11px] font-bold">
                    <button type="button" data-missal-lang="both" onclick="pycSetMissalLang('both')" class="px-2.5 py-1 rounded-lg bg-white text-[#0B2545] shadow-2xs cursor-pointer">EN + LA</button>
                    <button type="button" data-missal-lang="en" onclick="pycSetMissalLang('en')" class="px-2.5 py-1 rounded-lg text-slate-600 cursor-pointer">English</button>
                    <button type="button" data-missal-lang="la" onclick="pycSetMissalLang('la')" class="px-2.5 py-1 rounded-lg text-slate-600 cursor-pointer">Latin</button>
                </div>
            </div>

            @foreach($missalOrder as $section)
                <div id="missal-{{ $section['slug'] ?? $loop->index }}" class="pyc-card p-6 space-y-4">
                    <div class="border-b border-slate-100 pb-2 flex flex-wrap items-baseline justify-between gap-2">
                        <h2 class="text-lg font-extrabold text-[#0B2545]">{{ $section['part'] }}</h2>
                        <span class="text-xs font-semibold italic text-[#1E549F]">{{ $section['latinPart'] }}</span>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        @foreach($section['items'] as $item)
                            <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 space-y-2.5">
                                <div class="flex items-center justify-between gap-2">
                                    <h3 class="text-xs font-extrabold uppercase tracking-wider text-[#0F2D59]">{{ $item['title'] }}</h3>
                                    @if(!empty($item['role']))
                                        <span class="px-2 py-0.5 rounded-full bg-white border border-slate-200 text-[10px] font-bold text-slate-500">{{ $item['role'] }}</span>
                                    @endif
                                </div>
                                <p class="pyc-missal-en text-xs leading-relaxed text-slate-800 whitespace-pre-line">{{ $item['english'] }}</p>
                                <p class="pyc-missal-la text-xs leading-relaxed italic text-amber-900 bg-amber-50/70 border border-amber-200/60 rounded-lg p-2.5 whitespace-pre-line">{{ $item['latin'] }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </section>

        <!-- TAB 3: GENERAL INSTRUCTION OF THE ROMAN MISSAL (GIRM) -->
        <section id="pycBookPanel-girm" class="pyc-book-panel hidden grid grid-cols-1 md:grid-cols-2 gap-5">
            @foreach($girmGuide as $ch)
                <div class="pyc-card p-6 space-y-3">
                    <span class="px-2.5 py-0.5 rounded-full bg-sky-50 border border-sky-200 text-[10px] font-extrabold text-[#1E549F]">{{ $ch['chapter'] }}</span>
                    <h2 class="text-base font-extrabold text-[#0B2545]">{{ $ch['title'] }}</h2>
                    <p class="text-xs text-slate-600 leading-relaxed">{{ $ch['summary'] }}</p>
                    <ul class="space-y-1.5 pt-1 text-xs text-slate-700 list-disc pl-4">
                        @foreach($ch['keyPoints'] as $kp)
                            <li>{{ $kp }}</li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </section>

        <!-- TAB 4: LITURGICAL ORDO -->
        <section id="pycBookPanel-ordo" class="pyc-book-panel hidden pyc-card overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-extrabold text-[#0B2545]">Liturgical Ordo &mdash; {{ $ordoMonthLabel }}</h2>
                    <p class="text-xs text-slate-500">Roman Rite liturgical rank, color, celebration, and direct links to daily readings.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <div class="inline-flex rounded-full bg-slate-100 p-1 text-[11px] font-bold">
                        <button type="button" data-ordo-rank="all" onclick="pycFilterOrdoRank('all')" class="px-3 py-1 rounded-full bg-[#D4A017] text-white shadow-2xs cursor-pointer">All</button>
                        <button type="button" data-ordo-rank="solemnity" onclick="pycFilterOrdoRank('solemnity')" class="px-3 py-1 rounded-full text-slate-600 hover:text-[#0B2545] cursor-pointer">Solemnities</button>
                        <button type="button" data-ordo-rank="feast" onclick="pycFilterOrdoRank('feast')" class="px-3 py-1 rounded-full text-slate-600 hover:text-[#0B2545] cursor-pointer">Feasts</button>
                        <button type="button" data-ordo-rank="sunday" onclick="pycFilterOrdoRank('sunday')" class="px-3 py-1 rounded-full text-slate-600 hover:text-[#0B2545] cursor-pointer">Sundays</button>
                    </div>
                    <form method="GET" action="{{ route('books') }}" class="flex items-center gap-2 text-xs">
                        <input type="hidden" name="tab" value="ordo">
                        <select name="month" class="pyc-input py-1.5 text-xs bg-white w-auto">
                            @for($m = 1; $m <= 12; $m++)
                                <option value="{{ $m }}" @selected($m === $ordoMonth)>{{ \Carbon\CarbonImmutable::create(2026, $m, 1)->format('F') }}</option>
                            @endfor
                        </select>
                        <input type="number" name="year" value="{{ $ordoYear }}" min="1970" max="2100" class="pyc-input py-1.5 text-xs w-20 bg-white">
                        <button type="submit" class="btn-pyc-primary py-1.5 px-3.5 text-xs">View Ordo</button>
                    </form>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="pyc-thead">
                        <tr>
                            <th class="px-5 py-3 text-left">Date</th>
                            <th class="px-5 py-3 text-left">Season &amp; Cycle</th>
                            <th class="px-5 py-3 text-left">Color</th>
                            <th class="px-5 py-3 text-left">Liturgical Day / Feast &amp; Rank</th>
                            <th class="px-5 py-3 text-right">Readings</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($ordoDays as $dStr => $dInfo)
                            @php
                                $dCarbon = \Carbon\CarbonImmutable::parse($dStr);
                                $rankLower = strtolower((string) ($dInfo['rank'] ?? ''));
                                $isSolemnity = str_contains($rankLower, 'solemnity');
                                $isFeast = str_contains($rankLower, 'feast');
                                $isSunday = str_contains($rankLower, 'sunday') || $dCarbon->isSunday();
                                $colorLower = strtolower((string) ($dInfo['colorLabel'] ?? ''));
                                $dotClass = match (true) {
                                    str_contains($colorLower, 'green') => 'bg-emerald-600',
                                    str_contains($colorLower, 'violet') || str_contains($colorLower, 'purple') => 'bg-purple-600',
                                    str_contains($colorLower, 'red') => 'bg-rose-600',
                                    str_contains($colorLower, 'rose') || str_contains($colorLower, 'pink') => 'bg-pink-400',
                                    default => 'bg-white border border-slate-300',
                                };
                                $rankBadgeCls = match (true) {
                                    $isSolemnity => 'bg-amber-100/90 text-amber-800',
                                    $isSunday || $isFeast => 'bg-sky-100/80 text-[#0F2D59]',
                                    default => 'bg-slate-100 text-slate-600',
                                };
                            @endphp
                            <tr data-ordo-row
                                data-is-solemnity="{{ $isSolemnity ? '1' : '0' }}"
                                data-is-feast="{{ $isFeast ? '1' : '0' }}"
                                data-is-sunday="{{ $isSunday ? '1' : '0' }}"
                                class="{{ $isSolemnity ? 'bg-amber-50/45 hover:bg-amber-50/80' : 'hover:bg-slate-50/80' }} transition-colors">
                                <td class="px-5 py-3 font-semibold text-[#0F2D59] whitespace-nowrap">{{ $dCarbon->format('D, M j') }}</td>
                                <td class="px-5 py-3 text-slate-600 whitespace-nowrap">{{ $dInfo['season'] }} &bull; Yr {{ $dInfo['sundayCycle'] }}</td>
                                <td class="px-5 py-3 whitespace-nowrap">
                                    <span class="inline-flex items-center gap-2 font-semibold text-slate-700">
                                        <span class="h-2.5 w-2.5 rounded-full shrink-0 {{ $dotClass }}"></span>
                                        <span>{{ $dInfo['colorLabel'] }}</span>
                                    </span>
                                </td>
                                <td class="px-5 py-3">
                                    <span class="font-bold text-[#0B2545]">{{ $dInfo['title'] }}</span>
                                    <span class="ml-2 text-[10px] font-bold px-2 py-0.5 rounded-full {{ $rankBadgeCls }}">{{ $dInfo['rank'] }}</span>
                                </td>
                                <td class="px-5 py-3 text-right whitespace-nowrap">
                                    <a href="{{ route('readings', ['date' => $dStr]) }}"
                                       class="inline-flex items-center gap-1 rounded-full border border-slate-200 bg-white px-3 py-1 text-[11px] font-bold text-[#1E549F] hover:border-[#1E549F] hover:bg-sky-50 transition">
                                        <span>Read &amp; Listen</span>
                                        <span aria-hidden="true">&rarr;</span>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <!-- TAB 5: CATHOLIC HYMNAL -->
        <section id="pycBookPanel-hymnal" class="pyc-book-panel hidden space-y-6">
            <div class="pyc-card p-5 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-extrabold uppercase tracking-wider text-[#1E549F]">Sacred Music &amp; St. Cecilia Choir</p>
                        <h2 class="text-base font-extrabold text-[#0B2545]">Catholic Hymnal ({{ count($hymns ?? []) }} Hymns)</h2>
                    </div>
                    <input type="search" id="pycHymnSearch" oninput="pycFilterHymns()" placeholder="Search hymn number, title, or lyrics..."
                           class="pyc-input py-1.5 text-xs w-full sm:w-72 bg-white">
                </div>

                <div class="flex flex-wrap gap-1.5 text-[11px] font-bold">
                    @foreach(['ALL' => 'All Hymns', 'Entrance' => 'Entrance', 'Mass Parts' => 'Mass Parts', 'Offertory' => 'Offertory', 'Communion' => 'Communion', 'Adoration & Benediction' => 'Adoration & Benediction', 'Marian' => 'Marian', 'Advent & Christmas' => 'Advent & Christmas', 'Lent & Holy Week' => 'Lent & Holy Week', 'Easter & Pentecost' => 'Easter & Pentecost', 'Recessional & Youth' => 'Recessional & Youth', 'Ghanaian Local' => 'Ghanaian Local'] as $catKey => $catLabel)
                        <button type="button" data-hymn-cat="{{ $catKey }}" onclick="pycSetHymnCategory(@js($catKey))"
                                class="px-3 py-1 rounded-full cursor-pointer {{ $catKey === 'ALL' ? 'bg-[#0F2D59] text-white' : 'bg-slate-100 text-slate-600 hover:text-[#0B2545]' }}">
                            {{ $catLabel }}
                        </button>
                    @endforeach
                </div>

                @auth
                    @if(!empty($canManageHymns))
                        <details class="pt-3 border-t border-slate-100">
                            <summary class="cursor-pointer text-xs font-extrabold text-[#1E549F] hover:underline">
                                + Add New Catholic Hymnal (NCH) / Church Hymn
                            </summary>
                            <form method="POST" action="{{ route('books.hymns.store') }}" class="mt-3 grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                                @csrf
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">Hymn / NCH Number</label>
                                    <input type="text" name="number" placeholder="e.g. NCH 142" class="pyc-input py-1.5 text-xs">
                                </div>
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">Title *</label>
                                    <input type="text" name="title" required placeholder="e.g. Here I Am, Lord" class="pyc-input py-1.5 text-xs">
                                </div>
                                <div>
                                    <label class="block font-semibold text-slate-700 mb-1">Liturgical Part *</label>
                                    <select name="category" required class="pyc-input py-1.5 text-xs bg-white">
                                        <option value="Entrance">Entrance</option>
                                        <option value="Mass Parts">Mass Parts</option>
                                        <option value="Offertory">Offertory</option>
                                        <option value="Communion">Communion</option>
                                        <option value="Adoration & Benediction">Adoration &amp; Benediction</option>
                                        <option value="Marian">Marian</option>
                                        <option value="Advent & Christmas">Advent &amp; Christmas</option>
                                        <option value="Lent & Holy Week">Lent &amp; Holy Week</option>
                                        <option value="Easter & Pentecost">Easter &amp; Pentecost</option>
                                        <option value="Recessional & Youth">Recessional &amp; Youth</option>
                                        <option value="Ghanaian Local">Ghanaian Local</option>
                                    </select>
                                </div>
                                <div class="sm:col-span-3">
                                    <label class="block font-semibold text-slate-700 mb-1">Full Lyrics *</label>
                                    <textarea name="lyrics" rows="4" required placeholder="Paste hymn verses and refrain..." class="pyc-input py-1.5 text-xs"></textarea>
                                </div>
                                <div class="sm:col-span-3 flex justify-end">
                                    <button type="submit" class="btn-pyc-primary py-1.5 px-4 text-xs">Add Hymn</button>
                                </div>
                            </form>
                        </details>
                    @endif
                @endauth
            </div>

            <div id="pycHymnsGrid" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach($hymns ?? [] as $hymn)
                    @php
                        $hymnSearch = strtolower($hymn['number'].' '.$hymn['title'].' '.$hymn['category'].' '.$hymn['lyrics']);
                    @endphp
                    <article data-hymn-card
                             data-hymn-cat="{{ $hymn['category'] }}"
                             data-hymn-search="{{ $hymnSearch }}"
                             class="pyc-card p-5 space-y-3 flex flex-col justify-between">
                        <div class="space-y-2">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="px-2.5 py-0.5 rounded-full bg-[#0F2D59] text-[#F5C542] font-mono text-[10px] font-extrabold">{{ $hymn['number'] }}</span>
                                    <span class="px-2.5 py-0.5 rounded-full bg-sky-50 border border-sky-200 text-[10px] font-bold text-[#0F2D59]">{{ $hymn['category'] }}</span>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <button type="button" onclick="pycCopyHymn(this)" data-hymn-copy="{{ $hymn['title'] . "\n\n" . $hymn['lyrics'] }}"
                                            class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-[11px] font-bold text-slate-700 cursor-pointer">
                                        Copy
                                    </button>
                                    @if(!empty($hymn['custom']) && !empty($canManageHymns))
                                        <form method="POST" action="{{ route('books.hymns.destroy', $hymn['id']) }}" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2 py-1 rounded-lg bg-rose-50 border border-rose-200 text-[11px] font-bold text-rose-700 hover:bg-rose-100 cursor-pointer">Delete</button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                            <h3 class="text-base font-extrabold text-[#0B2545]">{{ $hymn['title'] }}</h3>
                            <pre class="whitespace-pre-wrap font-serif text-xs sm:text-sm leading-relaxed text-slate-700 bg-slate-50/70 rounded-xl border border-slate-100 p-3.5">{{ $hymn['lyrics'] }}</pre>
                        </div>
                    </article>
                @endforeach
            </div>
            <script>
                (function () {
                    let activeHymnCat = 'ALL';
                    window.pycSetHymnCategory = function (cat) {
                        activeHymnCat = cat;
                        document.querySelectorAll('[data-hymn-cat]').forEach(function (btn) {
                            if (btn.tagName !== 'BUTTON') return;
                            const isSelected = btn.getAttribute('data-hymn-cat') === cat;
                            btn.className = 'px-3 py-1 rounded-full cursor-pointer ' +
                                (isSelected ? 'bg-[#0F2D59] text-white' : 'bg-slate-100 text-slate-600 hover:text-[#0B2545]');
                        });
                        pycFilterHymns();
                    };
                    window.pycFilterHymns = function () {
                        const q = (document.getElementById('pycHymnSearch')?.value || '').trim().toLowerCase();
                        document.querySelectorAll('[data-hymn-card]').forEach(function (card) {
                            const catOk = activeHymnCat === 'ALL' || card.getAttribute('data-hymn-cat') === activeHymnCat;
                            const qOk = q === '' || (card.getAttribute('data-hymn-search') || '').includes(q);
                            card.classList.toggle('hidden', !(catOk && qOk));
                        });
                    };
                    window.pycCopyHymn = async function (btn) {
                        const text = btn.getAttribute('data-hymn-copy') || '';
                        if (!text) return;
                        try {
                            await navigator.clipboard.writeText(text);
                            btn.textContent = 'Copied!';
                            setTimeout(() => { btn.textContent = 'Copy'; }, 1500);
                        } catch (_) {}
                    };
                })();
            </script>
        </section>

        <!-- TAB 6: UPLOADED CHURCH PDF BOOKS & DOCUMENTS -->
        <section id="pycBookPanel-library" class="pyc-book-panel hidden space-y-6">
            @auth
                @can('settings.manage')
                    <div class="pyc-card p-6 space-y-4">
                        <h2 class="text-base font-extrabold text-[#0B2545]">Upload Catholic Book or Liturgical Guide (PDF / EPUB)</h2>
                        <form method="POST" action="{{ route('admin.books.store') }}" enctype="multipart/form-data"
                              class="grid grid-cols-1 md:grid-cols-12 gap-3.5 items-end">
                            @csrf
                            <div class="md:col-span-4">
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Book Title *</label>
                                <input type="text" name="title" required placeholder="e.g. Roman Missal People's Edition" class="pyc-input py-2 text-xs w-full">
                            </div>
                            <div class="md:col-span-3">
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Category</label>
                                <select name="category" class="pyc-input py-2 text-xs bg-white w-full">
                                    <option value="GIRM">GIRM</option>
                                    <option value="Ordo">Ordo</option>
                                    <option value="Roman Missal">Roman Missal</option>
                                    <option value="Catholic Bible">Catholic Bible</option>
                                    <option value="Catechism">Catechism</option>
                                    <option value="Hymnal & Youth">Hymnal &amp; Youth</option>
                                </select>
                            </div>
                            <div class="md:col-span-3">
                                <label class="block text-xs font-semibold text-slate-700 mb-1">PDF / EPUB File (max 25MB)</label>
                                <input type="file" name="book_file" accept=".pdf,.epub" required class="block w-full text-xs text-slate-600">
                            </div>
                            <div class="md:col-span-2">
                                <button type="submit" class="btn-pyc-primary w-full py-2 text-xs">Add Book</button>
                            </div>
                            <div class="md:col-span-12">
                                <input type="text" name="description" placeholder="Short description (optional)" class="pyc-input py-2 text-xs w-full">
                            </div>
                        </form>
                    </div>
                @endcan
            @endauth

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                @forelse($uploadedBooks as $bk)
                    <div class="pyc-card p-5 space-y-3 flex flex-col justify-between">
                        <div class="space-y-1.5">
                            <span class="px-2.5 py-0.5 rounded-full bg-amber-50 border border-amber-200 text-[10px] font-bold text-amber-900">{{ $bk['category'] }}</span>
                            <h3 class="text-sm font-extrabold text-[#0B2545]">{{ $bk['title'] }}</h3>
                            @if(!empty($bk['description']))
                                <p class="text-xs text-slate-500">{{ $bk['description'] }}</p>
                            @endif
                        </div>
                        <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2 text-xs">
                            <a href="{{ \App\Support\Shared\PublicStorage::url($bk['path']) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 font-bold text-[#1E549F] hover:underline">
                                <x-pyc-icon name="download" class="h-3.5 w-3.5" />
                                <span>Open / Download ({{ $bk['size_kb'] ?? 0 }} KB)</span>
                            </a>
                            @auth
                                @can('settings.manage')
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button"
                                                onclick="pycOpenEditBook(@js($bk['id']), @js($bk['title']), @js($bk['category'] ?? 'Other'), @js($bk['description'] ?? ''))"
                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-sky-50 border border-sky-200 font-bold text-[#0F2D59] hover:bg-sky-100 cursor-pointer">
                                            <x-pyc-icon name="edit" class="h-3.5 w-3.5" />
                                            <span>Edit</span>
                                        </button>
                                        <form method="POST" action="{{ route('admin.books.destroy') }}">
                                            @csrf
                                            @method('DELETE')
                                            <input type="hidden" name="book_id" value="{{ $bk['id'] }}">
                                            <button type="submit" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-rose-50 border border-rose-200 font-bold text-rose-700 hover:bg-rose-100 cursor-pointer">
                                                <x-pyc-icon name="trash" class="h-3.5 w-3.5" />
                                                <span>Delete</span>
                                            </button>
                                        </form>
                                    </div>
                                @endcan
                            @endauth
                        </div>
                    </div>
                @empty
                    <div class="md:col-span-3 pyc-card p-8 text-center text-xs text-slate-500">
                        No PDF books uploaded yet. Authorized admins can upload GIRM, Ordo, Missal, or Hymnals above.
                    </div>
                @endforelse
            </div>

            @if(!empty($officialSources))
                <div class="pyc-card p-6 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                        <div>
                            <p class="text-[11px] font-extrabold uppercase tracking-wider text-[#1E549F]">Verified Catholic References</p>
                            <h2 class="text-base font-extrabold text-[#0B2545]">Official Liturgical &amp; Church Sources</h2>
                        </div>
                        <span class="text-[11px] text-slate-500">Open official texts or save as PDF to upload above</span>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        @foreach($officialSources as $src)
                            <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4 flex flex-col justify-between space-y-3">
                                <div class="space-y-1.5">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="px-2.5 py-0.5 rounded-full bg-sky-50 border border-sky-200 text-[10px] font-bold text-[#0F2D59]">{{ $src['category'] }}</span>
                                        <span class="text-[10px] font-semibold text-slate-500">{{ $src['publisher'] }}</span>
                                    </div>
                                    <h3 class="text-xs font-extrabold text-[#0B2545]">{{ $src['title'] }}</h3>
                                    <p class="text-[11px] text-slate-600 leading-relaxed">{{ $src['description'] }}</p>
                                </div>
                                <a href="{{ $src['url'] }}" target="_blank" rel="noopener noreferrer"
                                   class="inline-flex items-center gap-1.5 text-xs font-bold text-[#1E549F] hover:underline pt-2 border-t border-slate-200/70">
                                    <span>Open Official Source</span>
                                    <span aria-hidden="true">&rarr;</span>
                                </a>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </section>
    </main>

    @auth
        @can('settings.manage')
            <div id="pycEditBookModal"
                 onclick="if (event.target === this) this.classList.add('hidden');"
                 class="hidden fixed inset-0 z-50 bg-slate-950/60 backdrop-blur-xs p-4 flex items-center justify-center">
                <div class="max-w-lg w-full bg-white rounded-3xl shadow-2xl overflow-hidden">
                    <div class="bg-[#0B2545] text-white px-6 py-4 flex items-center justify-between border-b-2 border-[#F5C542]">
                        <h3 class="text-sm font-extrabold">Edit Catholic Book</h3>
                        <button type="button" onclick="document.getElementById('pycEditBookModal').classList.add('hidden');" class="text-sky-200 hover:text-white cursor-pointer">&times;</button>
                    </div>
                    <form method="POST" action="{{ route('admin.books.update') }}" enctype="multipart/form-data" class="p-6 space-y-4 text-xs">
                        @csrf
                        @method('PUT')
                        <input type="hidden" id="pycEditBookId" name="book_id" value="">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Book Title *</label>
                                <input type="text" id="pycEditBookTitle" name="title" required class="pyc-input py-2">
                            </div>
                            <div>
                                <label class="block font-semibold text-slate-700 mb-1">Category</label>
                                <select id="pycEditBookCategory" name="category" class="pyc-input py-2 bg-white">
                                    @foreach(['GIRM', 'Ordo', 'Missal', 'Bible', 'Catechism', 'Hymnal', 'Other'] as $cat)
                                        <option value="{{ $cat }}">{{ $cat }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Description</label>
                            <textarea id="pycEditBookDesc" name="description" rows="2" class="pyc-input py-2"></textarea>
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Replace File (optional PDF/TXT/EPUB)</label>
                            <input type="file" name="book_file" accept=".pdf,.txt,.epub" class="pyc-input py-1.5 bg-white">
                        </div>
                        <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                            <button type="button" onclick="document.getElementById('pycEditBookModal').classList.add('hidden');" class="px-4 py-2 rounded-xl border border-slate-200 font-semibold text-slate-600 cursor-pointer">Cancel</button>
                            <button type="submit" class="btn-pyc-primary py-2 px-5 text-xs">Save Book Changes</button>
                        </div>
                    </form>
                </div>
            </div>
            <script>
                window.pycOpenEditBook = function (id, title, category, desc) {
                    document.getElementById('pycEditBookId').value = id;
                    document.getElementById('pycEditBookTitle').value = title || '';
                    document.getElementById('pycEditBookCategory').value = category || 'Other';
                    document.getElementById('pycEditBookDesc').value = desc || '';
                    document.getElementById('pycEditBookModal').classList.remove('hidden');
                };
            </script>
        @endcan
    @endauth

    <script>
        (function () {
            let bibleAudio = null;
            let bibleSpeaking = false;

            window.pycSetMissalLang = function (lang) {
                document.querySelectorAll('[data-missal-lang]').forEach(btn => {
                    const active = btn.getAttribute('data-missal-lang') === lang;
                    btn.className = 'px-2.5 py-1 rounded-lg cursor-pointer ' + (active ? 'bg-white text-[#0B2545] shadow-2xs' : 'text-slate-600');
                });
                document.querySelectorAll('.pyc-missal-en').forEach(el => el.classList.toggle('hidden', lang === 'la'));
                document.querySelectorAll('.pyc-missal-la').forEach(el => el.classList.toggle('hidden', lang === 'en'));
            };

            window.pycSwitchBookTab = function (tab) {
                document.querySelectorAll('.pyc-book-panel').forEach(p => p.classList.add('hidden'));
                const target = document.getElementById(`pycBookPanel-${tab}`);
                if (target) target.classList.remove('hidden');

                document.querySelectorAll('[data-book-tab]').forEach(btn => {
                    const active = btn.getAttribute('data-book-tab') === tab;
                    btn.className = 'px-3.5 py-2 rounded-lg text-xs font-extrabold cursor-pointer ' +
                        (active ? 'bg-[#0F2D59] text-white' : 'text-slate-600 hover:text-[#0F2D59]');
                });
            };

            window.pycFilterOrdoRank = function (rank) {
                document.querySelectorAll('[data-ordo-rank]').forEach(btn => {
                    const active = btn.getAttribute('data-ordo-rank') === rank;
                    btn.className = 'px-3 py-1 rounded-full cursor-pointer ' +
                        (active ? 'bg-[#D4A017] text-white shadow-2xs' : 'text-slate-600 hover:text-[#0B2545]');
                });

                document.querySelectorAll('[data-ordo-row]').forEach(row => {
                    if (rank === 'all') {
                        row.classList.remove('hidden');
                        return;
                    }
                    const match = (rank === 'solemnity' && row.getAttribute('data-is-solemnity') === '1')
                        || (rank === 'feast' && row.getAttribute('data-is-feast') === '1')
                        || (rank === 'sunday' && row.getAttribute('data-is-sunday') === '1');
                    row.classList.toggle('hidden', !match);
                });
            };

            const params = new URLSearchParams(window.location.search);
            if (params.get('tab')) {
                pycSwitchBookTab(params.get('tab'));
            }

            window.pycUpdateChapterRange = function () {
                const sel = document.getElementById('pycBibleBook');
                const maxCh = parseInt(sel.selectedOptions[0]?.getAttribute('data-chapters') || '50', 10);
                const chInput = document.getElementById('pycBibleChapter');
                chInput.max = maxCh;
                if (parseInt(chInput.value, 10) > maxCh) chInput.value = 1;
            };

            window.pycQuickBible = function (book, ch) {
                document.getElementById('pycBibleBook').value = book;
                document.getElementById('pycBibleChapter').value = ch;
                document.getElementById('pycBibleVerses').value = '';
                pycLoadBibleChapter();
            };

            let bibleRunId = 0;

            window.pycClearVerseHighlights = function () {
                document.querySelectorAll('#pycBibleText [data-verse-row]').forEach(function (el) {
                    el.classList.remove('bg-amber-100/90', 'ring-1', 'ring-amber-300', 'rounded-lg', 'px-2', 'py-1', '-mx-2');
                });
            };

            window.pycHighlightVerseRow = function (row) {
                pycClearVerseHighlights();
                if (!row) return;
                row.classList.add('bg-amber-100/90', 'ring-1', 'ring-amber-300', 'rounded-lg', 'px-2', 'py-1', '-mx-2');
                row.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            };

            window.pycStopBibleAudio = function () {
                bibleRunId++;
                bibleSpeaking = false;
                if (bibleAudio) {
                    bibleAudio.pause();
                    bibleAudio = null;
                }
                if ('speechSynthesis' in window) window.speechSynthesis.cancel();
                pycClearVerseHighlights();
                const label = document.getElementById('pycBibleSpeakLabel');
                if (label) label.textContent = 'Listen to Chapter';
            };

            window.pycRenderBibleVerses = function (verses, fallbackText) {
                const container = document.getElementById('pycBibleText');
                container.innerHTML = '';

                if (Array.isArray(verses) && verses.length > 0) {
                    verses.forEach(function (v) {
                        const p = document.createElement('p');
                        p.setAttribute('data-verse-row', String(v.verse || ''));
                        p.title = `Click to read from verse ${v.verse || ''}`;
                        p.className = 'leading-relaxed rounded-lg px-2 py-0.5 -mx-2 hover:bg-slate-50 cursor-pointer transition-colors duration-200';

                        const sup = document.createElement('sup');
                        sup.className = 'font-sans text-[11px] font-extrabold text-[#1E549F] mr-1.5 select-none';
                        sup.setAttribute('aria-hidden', 'true');
                        sup.textContent = String(v.verse || '');

                        const span = document.createElement('span');
                        span.className = 'pyc-verse-text';
                        span.textContent = String(v.text || '');

                        p.appendChild(sup);
                        p.appendChild(span);
                        container.appendChild(p);
                    });
                    return;
                }

                const p = document.createElement('p');
                p.className = 'whitespace-pre-line';
                p.textContent = fallbackText || '';
                container.appendChild(p);
            };

            window.pycLoadBibleChapter = async function () {
                pycStopBibleAudio();
                const book = document.getElementById('pycBibleBook').value;
                const chapter = document.getElementById('pycBibleChapter').value || 1;
                const verses = document.getElementById('pycBibleVerses').value.trim();
                const translation = document.getElementById('pycBibleVersion')?.value || 'dra';
                document.getElementById('pycBibleText').textContent = 'Loading Bible passage...';

                try {
                    const res = await fetch(`{{ route('books.bible') }}?book=${encodeURIComponent(book)}&chapter=${encodeURIComponent(chapter)}&verses=${encodeURIComponent(verses)}&translation=${encodeURIComponent(translation)}`);
                    if (!res.ok) return;
                    const data = await res.json();
                    document.getElementById('pycBibleTitle').textContent = data.reference || `${book} ${chapter}`;
                    if (data.translation_label) {
                        document.getElementById('pycBibleVersionLabel').textContent = data.translation_label;
                    }
                    pycRenderBibleVerses(data.verses, data.text);
                } catch (_) {
                    document.getElementById('pycBibleText').textContent = 'Unable to load chapter right now.';
                }
            };

            window.pycStepChapter = function (delta) {
                const bookSel = document.getElementById('pycBibleBook');
                const chInput = document.getElementById('pycBibleChapter');
                const maxCh = parseInt(bookSel.selectedOptions[0]?.getAttribute('data-chapters') || '50', 10);
                const nextCh = Math.max(1, Math.min(maxCh, (parseInt(chInput.value || '1', 10) || 1) + delta));
                if (nextCh === parseInt(chInput.value || '1', 10)) return;
                chInput.value = String(nextCh);
                document.getElementById('pycBibleVerses').value = '';
                pycLoadBibleChapter();
            };

            window.pycCopyBiblePassage = async function () {
                const title = document.getElementById('pycBibleTitle').textContent.trim();
                const version = document.getElementById('pycBibleVersionLabel').textContent.trim();
                const rows = Array.from(document.querySelectorAll('#pycBibleText [data-verse-row]'));
                const body = rows.length > 0
                    ? rows.map(r => `${r.getAttribute('data-verse-row')} ${r.querySelector('.pyc-verse-text')?.textContent?.trim() || ''}`).join('\n')
                    : document.getElementById('pycBibleText').textContent.trim();
                if (!body) return;

                try {
                    await navigator.clipboard.writeText(`${title} (${version})\n\n${body}`);
                    const lbl = document.getElementById('pycBibleCopyLabel');
                    if (lbl) {
                        lbl.textContent = 'Copied!';
                        setTimeout(() => { lbl.textContent = 'Copy'; }, 1800);
                    }
                } catch (_) {}
            };

            function pycGetBibleSpeed() {
                return parseFloat(document.getElementById('pycBibleSpeed')?.value || '0.96') || 0.96;
            }

            function pycFetchTtsUrl(text) {
                return fetch('{{ route('rosary.speak') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    },
                    body: JSON.stringify({ text: text.slice(0, 5800), voice: @json($bibleReaderVoice ?? 'neural:ryan'), lang: 'en', speed: pycGetBibleSpeed() }),
                }).then(r => (r.ok ? r.json() : null)).catch(() => null);
            }

            function pycSpeakTextSegment(text, runId, prefetchedPromise) {
                return new Promise(async function (resolve) {
                    if (!bibleSpeaking || runId !== bibleRunId || !text) {
                        resolve();
                        return;
                    }

                    try {
                        const data = await (prefetchedPromise || pycFetchTtsUrl(text));
                        if (!bibleSpeaking || runId !== bibleRunId) {
                            resolve();
                            return;
                        }
                        if (data && data.available && data.url) {
                            bibleAudio = new Audio(data.url);
                            bibleAudio.onended = () => resolve();
                            bibleAudio.onerror = () => resolve();
                            await bibleAudio.play().catch(() => resolve());
                            return;
                        }
                    } catch (_) {}

                    if ('speechSynthesis' in window && bibleSpeaking && runId === bibleRunId) {
                        const u = new SpeechSynthesisUtterance(text);
                        u.rate = pycGetBibleSpeed();
                        u.onend = () => resolve();
                        u.onerror = () => resolve();
                        window.speechSynthesis.speak(u);
                        return;
                    }

                    resolve();
                });
            }

            window.pycToggleBibleAudio = async function (startIndex = 0) {
                if (bibleSpeaking && startIndex === 0) {
                    pycStopBibleAudio();
                    return;
                }
                if (bibleSpeaking) {
                    pycStopBibleAudio();
                }

                const rows = Array.from(document.querySelectorAll('#pycBibleText [data-verse-row]'));
                const title = document.getElementById('pycBibleTitle').textContent.trim();

                if (rows.length === 0) {
                    const fallbackText = document.getElementById('pycBibleText').textContent.trim();
                    if (!fallbackText) return;
                    const runId = ++bibleRunId;
                    bibleSpeaking = true;
                    document.getElementById('pycBibleSpeakLabel').textContent = 'Stop Audio';
                    await pycSpeakTextSegment(`${title}. ${fallbackText}`, runId, null);
                    if (runId === bibleRunId) pycStopBibleAudio();
                    return;
                }

                const runId = ++bibleRunId;
                bibleSpeaking = true;
                document.getElementById('pycBibleSpeakLabel').textContent = 'Stop Audio';

                let nextPrefetch = null;
                for (let i = Math.max(0, startIndex); i < rows.length; i++) {
                    if (!bibleSpeaking || runId !== bibleRunId) break;

                    const row = rows[i];
                    const verseText = row.querySelector('.pyc-verse-text')?.textContent?.trim() || '';
                    if (!verseText) continue;

                    pycHighlightVerseRow(row);

                    const currentPromise = nextPrefetch || pycFetchTtsUrl(verseText);
                    nextPrefetch = null;

                    if (i + 1 < rows.length) {
                        const nextText = rows[i + 1].querySelector('.pyc-verse-text')?.textContent?.trim() || '';
                        if (nextText) {
                            nextPrefetch = pycFetchTtsUrl(nextText);
                        }
                    }

                    await pycSpeakTextSegment(verseText, runId, currentPromise);
                }

                if (runId === bibleRunId) {
                    pycStopBibleAudio();
                }
            };

            document.getElementById('pycBibleText')?.addEventListener('click', function (e) {
                const row = e.target instanceof Element ? e.target.closest('[data-verse-row]') : null;
                if (!row) return;
                const rows = Array.from(document.querySelectorAll('#pycBibleText [data-verse-row]'));
                const idx = rows.indexOf(row);
                if (idx >= 0) {
                    pycToggleBibleAudio(idx);
                }
            });

            const BOOKMARK_KEY = 'pyc-bible-bookmarks-v1';
            function getBibleBookmarks() {
                try {
                    const parsed = JSON.parse(localStorage.getItem(BOOKMARK_KEY) || '[]');
                    return Array.isArray(parsed) ? parsed : [];
                } catch (_) { return []; }
            }
            function renderBibleBookmarks() {
                const wrap = document.getElementById('pycBibleBookmarksList');
                if (!wrap) return;
                const list = getBibleBookmarks();
                if (list.length === 0) {
                    wrap.innerHTML = '<p class="text-[11px] text-slate-400">No bookmarks saved yet.</p>';
                    return;
                }
                wrap.innerHTML = '';
                list.forEach((bm, idx) => {
                    const row = document.createElement('div');
                    row.className = 'flex items-center justify-between gap-1.5 rounded-xl bg-slate-50 border border-slate-200 px-2.5 py-1.5';
                    const jump = document.createElement('button');
                    jump.type = 'button';
                    jump.className = 'text-left text-[11px] font-bold text-[#0F2D59] hover:underline truncate cursor-pointer flex-1';
                    jump.textContent = `${bm.ref} (${(bm.translation || 'dra').toUpperCase()})`;
                    jump.onclick = () => {
                        document.getElementById('pycBibleBook').value = bm.book;
                        document.getElementById('pycBibleChapter').value = bm.chapter;
                        document.getElementById('pycBibleVerses').value = bm.verses || '';
                        const vSel = document.getElementById('pycBibleVersion');
                        if (vSel && bm.translation) vSel.value = bm.translation;
                        pycLoadBibleChapter();
                    };
                    const del = document.createElement('button');
                    del.type = 'button';
                    del.className = 'text-slate-400 hover:text-rose-600 text-xs font-bold px-1 cursor-pointer';
                    del.textContent = '×';
                    del.onclick = () => {
                        const next = getBibleBookmarks();
                        next.splice(idx, 1);
                        localStorage.setItem(BOOKMARK_KEY, JSON.stringify(next));
                        renderBibleBookmarks();
                    };
                    row.appendChild(jump);
                    row.appendChild(del);
                    wrap.appendChild(row);
                });
            }
            window.pycSaveBibleBookmark = function () {
                const book = document.getElementById('pycBibleBook').value;
                const chapter = parseInt(document.getElementById('pycBibleChapter').value || '1', 10) || 1;
                const verses = document.getElementById('pycBibleVerses').value.trim();
                const translation = document.getElementById('pycBibleVersion')?.value || 'dra';
                const ref = document.getElementById('pycBibleTitle').textContent.trim() || `${book} ${chapter}`;

                const list = getBibleBookmarks().filter(b => !(b.ref === ref && b.translation === translation));
                list.unshift({ book, chapter, verses, translation, ref });
                localStorage.setItem(BOOKMARK_KEY, JSON.stringify(list.slice(0, 15)));
                renderBibleBookmarks();

                const lbl = document.getElementById('pycBibleBookmarkLabel');
                if (lbl) {
                    lbl.textContent = 'Saved!';
                    setTimeout(() => { lbl.textContent = 'Bookmark'; }, 1500);
                }
            };
            renderBibleBookmarks();
        })();
    </script>
    <x-pyc-faith-chatbot />
    <x-pyc-rosary-loader overlay />
    <x-pyc-faith-bottom-dock />
</body>
</html>
