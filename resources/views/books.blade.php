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
<body class="min-h-screen bg-[#F3F6FB] font-sans antialiased text-slate-900 overflow-x-hidden">

    <!-- Top Royal Navy Header -->
    <header class="bg-gradient-to-r from-[#071B3A] via-[#0F3060] to-[#1A4B90] text-white border-b-2 border-[#F5C542]">
        <div class="mx-auto max-w-[1440px] px-4 sm:px-6 lg:px-8 py-4 flex flex-wrap items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="focus:outline-none">
                <x-pyc-logo variant="dark" subtitle="Church Youth Council" size="sm" />
            </a>

            <div class="flex flex-wrap items-center gap-3 sm:gap-5">
                <a href="{{ route('home') }}" class="text-xs font-semibold text-sky-100 hover:text-[#F5C542] transition">&larr; Home</a>
                <a href="{{ route('readings') }}" class="text-xs font-semibold text-sky-100 hover:text-[#F5C542] transition">Daily Readings</a>
                <a href="{{ route('prayers') }}" class="text-xs font-semibold text-sky-100 hover:text-[#F5C542] transition">Prayers &amp; Rosary</a>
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
        @if(session('status'))
            <div class="rounded-2xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-xs font-bold text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        <!-- Header & Tabs -->
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-[#1E549F]">Liturgical &amp; Scriptural Reference</span>
                <h1 class="mt-1 text-2xl sm:text-3xl font-extrabold text-[#0B2545]">Catholic Books &amp; Liturgical Library</h1>
                <p class="mt-1 text-sm text-slate-600">73-Book Catholic Bible (Douay-Rheims), Order of the Roman Missal, GIRM, Liturgical Ordo, and downloadable Church PDFs.</p>
            </div>

            <div class="inline-flex flex-wrap rounded-xl bg-white p-1 border border-slate-200 shadow-xs gap-1">
                <button type="button" data-book-tab="bible" onclick="pycSwitchBookTab('bible')" class="px-3.5 py-2 rounded-lg text-xs font-extrabold cursor-pointer bg-[#0F2D59] text-white">Catholic Bible</button>
                <button type="button" data-book-tab="missal" onclick="pycSwitchBookTab('missal')" class="px-3.5 py-2 rounded-lg text-xs font-extrabold cursor-pointer text-slate-600 hover:text-[#0F2D59]">Roman Missal</button>
                <button type="button" data-book-tab="girm" onclick="pycSwitchBookTab('girm')" class="px-3.5 py-2 rounded-lg text-xs font-extrabold cursor-pointer text-slate-600 hover:text-[#0F2D59]">GIRM</button>
                <button type="button" data-book-tab="ordo" onclick="pycSwitchBookTab('ordo')" class="px-3.5 py-2 rounded-lg text-xs font-extrabold cursor-pointer text-slate-600 hover:text-[#0F2D59]">Liturgical Ordo</button>
                <button type="button" data-book-tab="library" onclick="pycSwitchBookTab('library')" class="px-3.5 py-2 rounded-lg text-xs font-extrabold cursor-pointer text-slate-600 hover:text-[#0F2D59]">Church PDFs ({{ count($uploadedBooks) }})</button>
            </div>
        </div>

        <!-- TAB 1: 73-BOOK CATHOLIC BIBLE -->
        <section id="pycBookPanel-bible" class="pyc-book-panel grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <div class="lg:col-span-4 pyc-card p-5 space-y-4">
                <h2 class="text-base font-extrabold text-[#0B2545]">Catholic Bible (73 Books)</h2>
                <div class="space-y-3">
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
            </div>

            <div class="lg:col-span-8 pyc-card p-6 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-3">
                    <div>
                        <p class="text-[11px] font-extrabold uppercase tracking-wider text-[#1E549F]">Douay-Rheims Catholic Bible</p>
                        <h2 id="pycBibleTitle" class="text-xl font-extrabold text-[#0B2545]">{{ $initialChapterData['reference'] }}</h2>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" id="pycBibleSpeakBtn" onclick="pycToggleBibleAudio()"
                                class="inline-flex items-center gap-1.5 rounded-full bg-[#0F2D59] hover:bg-[#16407B] text-white px-4 py-2 text-xs font-extrabold cursor-pointer transition">
                            <span id="pycBibleSpeakLabel">Listen to Chapter</span>
                        </button>
                    </div>
                </div>
                <div id="pycBibleText" class="text-sm sm:text-base leading-relaxed text-slate-800 font-serif max-h-[65vh] overflow-y-auto pr-1 space-y-2">
                    @if(!empty($initialChapterData['verses']))
                        @foreach($initialChapterData['verses'] as $v)
                            <p class="leading-relaxed">
                                <sup class="font-sans text-[11px] font-extrabold text-[#1E549F] mr-1.5 select-none">{{ $v['verse'] }}</sup>{{ ' '.$v['text'] }}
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
                    <h2 class="text-base font-extrabold text-[#0B2545]">Liturgical Ordo — {{ $ordoMonthLabel }}</h2>
                    <p class="text-xs text-slate-500">Roman Rite liturgical rank, color, celebration, and direct links to daily readings.</p>
                </div>
                <form method="GET" action="{{ route('books') }}" class="flex items-center gap-2 text-xs">
                    <input type="hidden" name="tab" value="ordo">
                    <select name="month" class="pyc-input py-1.5 text-xs bg-white w-auto">
                        @for($m = 1; $m <= 12; $m++)
                            <option value="{{ $m }}" @selected($m === $ordoMonth)>{{ \Carbon\CarbonImmutable::create(2026, $m, 1)->format('F') }}</option>
                        @endfor
                    </select>
                    <input type="number" name="year" value="{{ $ordoYear }}" min="1970" max="2100" class="pyc-input py-1.5 text-xs w-20">
                    <button type="submit" class="btn-pyc-primary py-1.5 px-3 text-xs">View Ordo</button>
                </form>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="pyc-thead">
                        <tr>
                            <th class="px-4 py-2.5 text-left">Date</th>
                            <th class="px-4 py-2.5 text-left">Season &amp; Cycle</th>
                            <th class="px-4 py-2.5 text-left">Color</th>
                            <th class="px-4 py-2.5 text-left">Liturgical Day / Feast</th>
                            <th class="px-4 py-2.5 text-right">Readings</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($ordoDays as $dStr => $dInfo)
                            <tr class="hover:bg-slate-50/80">
                                <td class="px-4 py-2.5 font-mono font-bold text-[#0F2D59] whitespace-nowrap">{{ $dStr }}</td>
                                <td class="px-4 py-2.5 text-slate-600 whitespace-nowrap">{{ $dInfo['season'] }} (Yr {{ $dInfo['sundayCycle'] }})</td>
                                <td class="px-4 py-2.5 font-bold">{{ $dInfo['colorLabel'] }}</td>
                                <td class="px-4 py-2.5">
                                    <span class="font-bold text-[#0B2545]">{{ $dInfo['title'] }}</span>
                                    <span class="ml-1.5 text-[10px] px-1.5 py-0.5 rounded bg-slate-100 text-slate-600">{{ $dInfo['rank'] }}</span>
                                </td>
                                <td class="px-4 py-2.5 text-right whitespace-nowrap">
                                    <a href="{{ route('readings', ['date' => $dStr]) }}" class="font-bold text-[#1E549F] hover:underline">Read &amp; Listen &rarr;</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <!-- TAB 5: UPLOADED CHURCH PDF BOOKS & DOCUMENTS -->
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

            window.pycRenderBibleVerses = function (verses, fallbackText) {
                const container = document.getElementById('pycBibleText');
                container.innerHTML = '';

                if (Array.isArray(verses) && verses.length > 0) {
                    verses.forEach(function (v) {
                        const p = document.createElement('p');
                        p.className = 'leading-relaxed';

                        const sup = document.createElement('sup');
                        sup.className = 'font-sans text-[11px] font-extrabold text-[#1E549F] mr-1.5 select-none';
                        sup.textContent = String(v.verse || '');

                        p.appendChild(sup);
                        p.appendChild(document.createTextNode(' ' + String(v.text || '')));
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
                const book = document.getElementById('pycBibleBook').value;
                const chapter = document.getElementById('pycBibleChapter').value || 1;
                const verses = document.getElementById('pycBibleVerses').value.trim();
                document.getElementById('pycBibleText').textContent = 'Loading Catholic Bible passage...';

                try {
                    const res = await fetch(`{{ route('books.bible') }}?book=${encodeURIComponent(book)}&chapter=${encodeURIComponent(chapter)}&verses=${encodeURIComponent(verses)}`);
                    if (!res.ok) return;
                    const data = await res.json();
                    document.getElementById('pycBibleTitle').textContent = data.reference || `${book} ${chapter}`;
                    pycRenderBibleVerses(data.verses, data.text);
                } catch (_) {
                    document.getElementById('pycBibleText').textContent = 'Unable to load chapter right now.';
                }
            };

            window.pycToggleBibleAudio = async function () {
                if (bibleSpeaking) {
                    bibleSpeaking = false;
                    if (bibleAudio) { bibleAudio.pause(); bibleAudio = null; }
                    if ('speechSynthesis' in window) window.speechSynthesis.cancel();
                    document.getElementById('pycBibleSpeakLabel').textContent = 'Listen to Chapter';
                    return;
                }

                const title = document.getElementById('pycBibleTitle').textContent;
                const text = document.getElementById('pycBibleText').textContent.trim();
                if (!text) return;

                bibleSpeaking = true;
                document.getElementById('pycBibleSpeakLabel').textContent = 'Stop Audio';
                const spoken = `${title}. ${text}`.slice(0, 5800);

                try {
                    const res = await fetch('{{ route('rosary.speak') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        },
                        body: JSON.stringify({ text: spoken, voice: 'neural:ryan', lang: 'en', speed: 0.95 }),
                    });
                    if (res.ok) {
                        const data = await res.json();
                        if (data.available && data.url && bibleSpeaking) {
                            bibleAudio = new Audio(data.url);
                            bibleAudio.onended = () => {
                                bibleSpeaking = false;
                                document.getElementById('pycBibleSpeakLabel').textContent = 'Listen to Chapter';
                            };
                            bibleAudio.play();
                            return;
                        }
                    }
                } catch (_) {}

                if ('speechSynthesis' in window && bibleSpeaking) {
                    const u = new SpeechSynthesisUtterance(spoken);
                    u.onend = () => {
                        bibleSpeaking = false;
                        document.getElementById('pycBibleSpeakLabel').textContent = 'Listen to Chapter';
                    };
                    window.speechSynthesis.speak(u);
                }
            };
        })();
    </script>
    <x-pyc-rosary-loader overlay />
</body>
</html>
