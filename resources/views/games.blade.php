<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0F2D59">
    <link rel="manifest" href="/manifest.webmanifest">
    <title>Faith Games &amp; Quizzes &mdash; {{ $pycBranding['organization_name'] ?? 'St. Cecilia CYC' }}</title>
    @if(!empty($pycBranding['favicon_url']))
        <link rel="icon" href="{{ $pycBranding['favicon_url'] }}">
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        @keyframes pycPopIn {
            0% { opacity: 0; transform: translateY(8px) scale(0.985); }
            100% { opacity: 1; transform: translateY(0) scale(1); }
        }
        .pyc-anim-pop { animation: pycPopIn 0.28s cubic-bezier(0.16, 1, 0.3, 1); }
        @keyframes pycScoreBump {
            0% { transform: scale(1); }
            50% { transform: scale(1.16); }
            100% { transform: scale(1); }
        }
        .pyc-score-bump { animation: pycScoreBump 0.35s ease; }
    </style>
</head>
<body class="min-h-screen bg-[#FAF8F3] font-sans antialiased text-slate-900 overflow-x-hidden">
    <canvas id="pycGameConfetti" class="hidden fixed inset-0 z-[100] pointer-events-none"></canvas>

    <!-- Top Royal Navy Header -->
    <header class="bg-[#0B2545] text-white border-b-2 border-[#F5C542]">
        <div class="mx-auto max-w-[1440px] px-3.5 sm:px-6 lg:px-8 py-3 sm:py-4 flex items-center justify-between gap-2 sm:gap-4">
            <a href="{{ route('home') }}" class="focus:outline-none min-w-0 shrink-0">
                <x-pyc-logo variant="dark" subtitle="Church Youth Council" size="sm" />
            </a>

            <div class="flex items-center gap-2 sm:gap-5 shrink-0">
                <a href="{{ route('home') }}" class="hidden md:inline text-xs font-semibold text-sky-100 hover:text-[#F5C542] transition">&larr; Home</a>
                <a href="{{ route('readings') }}" class="hidden md:inline text-xs font-semibold text-sky-100 hover:text-[#F5C542] transition">Daily Readings</a>
                <a href="{{ route('prayers') }}" class="hidden md:inline text-xs font-semibold text-sky-100 hover:text-[#F5C542] transition">Prayers &amp; Rosary</a>
                <a href="{{ route('books') }}" class="hidden md:inline text-xs font-semibold text-sky-100 hover:text-[#F5C542] transition">Catholic Books</a>
                <a href="{{ route('gallery') }}" class="hidden md:inline text-xs font-semibold text-sky-100 hover:text-[#F5C542] transition">Gallery</a>
                <button type="button" id="pycSfxToggleBtn" onclick="pycToggleSfx()"
                        class="inline-flex items-center gap-1 rounded-full bg-white/10 hover:bg-white/20 border border-white/15 px-2.5 sm:px-3 py-1.5 text-[11px] font-bold text-sky-100 cursor-pointer transition"
                        title="Toggle Game Sound Effects">
                    <span id="pycSfxLabel">Sound: On</span>
                </button>
                @auth
                    <a href="{{ route('dashboard') }}" class="btn-pyc-gold px-3.5 sm:px-5 py-1.5 sm:py-2 text-[11px] sm:text-xs whitespace-nowrap">Portal</a>
                @else
                    <a href="{{ route('login') }}" class="btn-pyc-gold px-3.5 sm:px-5 py-1.5 sm:py-2 text-[11px] sm:text-xs whitespace-nowrap">Sign In</a>
                @endauth
            </div>
        </div>
        <div class="md:hidden flex items-center gap-2 overflow-x-auto px-3.5 pb-2.5 pt-1.5 border-t border-white/10 text-[11px] font-semibold">
            <a href="{{ route('home') }}" class="px-2.5 py-1 rounded-full bg-white/10 text-sky-100 whitespace-nowrap">&larr; Home</a>
            <a href="{{ route('readings') }}" class="px-2.5 py-1 rounded-full bg-white/10 text-sky-100 whitespace-nowrap">Readings</a>
            <a href="{{ route('prayers') }}" class="px-2.5 py-1 rounded-full bg-white/10 text-sky-100 whitespace-nowrap">Prayers &amp; Rosary</a>
            <a href="{{ route('books') }}" class="px-2.5 py-1 rounded-full bg-white/10 text-sky-100 whitespace-nowrap">Catholic Books</a>
            <a href="{{ route('gallery') }}" class="px-2.5 py-1 rounded-full bg-white/10 text-sky-100 whitespace-nowrap">Gallery</a>
        </div>
    </header>

    <main class="mx-auto max-w-[1440px] px-3.5 sm:px-6 lg:px-8 pt-5 pb-24 sm:py-8 space-y-5 sm:space-y-6">
        @if(session('status'))
            <div class="rounded-2xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-xs font-bold text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        <div id="pycOfflineBanner" class="hidden rounded-2xl bg-amber-50 border border-amber-300 px-4 py-3 flex flex-wrap items-center justify-between gap-2 text-xs text-amber-950">
            <div>
                <strong>Offline Mode:</strong> Solo games (Trivia, Who Am I, Vestments, Order of Mass, Daily Verse) work offline. Scores will sync automatically when you reconnect.
                <span id="pycOfflineQueueCount" class="font-bold"></span>
            </div>
        </div>

        <!-- Page Heading & Game Mode Tabs -->
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-[#1E549F]">Catholic Youth Fellowship &amp; Formation</span>
                <h1 class="mt-1 text-2xl sm:text-3xl font-extrabold text-[#0B2545]">Faith Games &amp; Quizzes</h1>
                <p class="mt-1 text-sm text-slate-600">
                    Test your knowledge of Scripture, Saints, the Mass, and Liturgical Colors.
                    @auth
                        Playing as <strong class="text-[#0B2545]">{{ auth()->user()->name }}</strong>@if($userSociety) ({{ $userSociety }})@endif &mdash; scores count toward the parish leaderboard!
                    @else
                        Open to everyone &mdash; sign in to save points for your Youth Society!
                    @endauth
                </p>
            </div>

            <div class="inline-flex flex-wrap rounded-xl bg-white p-1 border border-slate-200 shadow-xs gap-1">
                <button type="button" data-game-tab="trivia" onclick="pycSwitchGameTab('trivia')" class="px-3.5 py-2 rounded-lg text-xs font-extrabold cursor-pointer bg-[#0F2D59] text-white">Bible &amp; Catholic Trivia</button>
                <button type="button" data-game-tab="whoami" onclick="pycSwitchGameTab('whoami')" class="px-3.5 py-2 rounded-lg text-xs font-extrabold cursor-pointer text-slate-600 hover:text-[#0F2D59]">Who Am I?</button>
                <button type="button" data-game-tab="vestments" onclick="pycSwitchGameTab('vestments')" class="px-3.5 py-2 rounded-lg text-xs font-extrabold cursor-pointer text-slate-600 hover:text-[#0F2D59]">Vestment Match</button>
                <button type="button" data-game-tab="massorder" onclick="pycSwitchGameTab('massorder')" class="px-3.5 py-2 rounded-lg text-xs font-extrabold cursor-pointer text-slate-600 hover:text-[#0F2D59]">Order of Mass</button>
                <button type="button" data-game-tab="scramble" onclick="pycSwitchGameTab('scramble')" class="px-3.5 py-2 rounded-lg text-xs font-extrabold cursor-pointer text-slate-600 hover:text-[#0F2D59]">Daily Verse</button>
                <button type="button" data-game-tab="multiplayer" onclick="pycSwitchGameTab('multiplayer')" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-extrabold cursor-pointer text-slate-600 hover:text-[#0F2D59]">
                    <span>Multiplayer &amp; Chat</span>
                    <span id="pycOnlineCountPill" class="px-1.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-extrabold">0</span>
                </button>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <!-- MAIN GAME STAGE -->
            <div class="lg:col-span-8 space-y-6">
                @guest
                    <div class="pyc-card px-5 py-3.5 flex flex-wrap items-center justify-between gap-3">
                        <div class="text-xs text-slate-600">
                            <strong class="text-[#0B2545]">Optional Guest Name:</strong> Enter a nickname to appear on today's public scoreboard.
                        </div>
                        <input type="text" id="pycGameGuestName" maxlength="40" placeholder="e.g. Kofi (Visitor)"
                               class="pyc-input py-1.5 text-xs w-full sm:w-56 bg-white">
                    </div>
                @endguest

                <!-- GAME 1: CATHOLIC & BIBLE TRIVIA -->
                <section id="pycGamePanel-trivia" class="pyc-game-panel pyc-card p-6 space-y-5">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
                        <div>
                            <p class="text-[11px] font-extrabold uppercase tracking-wider text-[#1E549F]">Timed 8-Question Round &bull; {{ number_format($triviaBankTotal ?? count($triviaQuestions)) }} Questions</p>
                            <h2 class="text-lg font-extrabold text-[#0B2545]">Catholic &amp; Scripture Trivia</h2>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <select id="pycTriviaCategory" onchange="pycResetTriviaToReady()" class="pyc-input py-1.5 text-xs bg-white w-auto">
                                <option value="ALL">All Categories</option>
                                <option value="Bible & Gospel">Bible &amp; Gospel</option>
                                <option value="Saints & St. Cecilia">Saints &amp; St. Cecilia</option>
                                <option value="The Mass & Liturgy">The Mass &amp; Liturgy</option>
                                <option value="Sacraments & Catechism">Sacraments &amp; Catechism</option>
                            </select>
                            <select id="pycTriviaLevel" onchange="pycResetTriviaToReady()" class="pyc-input py-1.5 text-xs bg-white w-auto">
                                <option value="ALL">All Levels</option>
                                <option value="Beginner">Beginner</option>
                                <option value="Intermediate">Intermediate (+5)</option>
                                <option value="Scholar">Scholar (+10)</option>
                            </select>
                            <button type="button" id="pycTrivia5050Btn" onclick="pycUseTrivia5050()"
                                    class="hidden rounded-xl border border-amber-300 bg-amber-50 hover:bg-amber-100 px-3 py-1.5 text-xs font-extrabold text-amber-900 cursor-pointer transition">
                                50/50 Lifeline
                            </button>
                            <button type="button" id="pycTriviaPauseBtn" onclick="pycToggleTriviaPause()"
                                    class="hidden rounded-xl border border-slate-200 bg-white hover:bg-slate-50 px-3 py-1.5 text-xs font-extrabold text-[#0B2545] cursor-pointer transition">
                                Pause
                            </button>
                            <button type="button" onclick="pycLoadFreshTriviaSet()"
                                    class="rounded-xl border border-slate-200 bg-white hover:bg-slate-50 px-3 py-1.5 text-xs font-bold text-[#0F2D59] cursor-pointer transition"
                                    title="Load a fresh batch from the {{ number_format($triviaBankTotal ?? 4000) }}+ question bank">
                                Fresh Set
                            </button>
                            <button type="button" id="pycTriviaStartBtn" onclick="pycStartTrivia()" class="btn-pyc-primary py-1.5 px-4 text-xs">
                                Start Quiz
                            </button>
                        </div>
                    </div>

                    <div id="pycTriviaReady" class="rounded-2xl bg-slate-50/80 border border-slate-200 p-6 text-center space-y-3 pyc-anim-pop">
                        <p class="text-xs font-extrabold uppercase tracking-wider text-[#1E549F]">8 Questions &bull; 20s Per Question</p>
                        <h3 class="text-lg font-extrabold text-[#0B2545]">Ready to Test Your Catholic &amp; Bible Knowledge?</h3>
                        <p class="text-xs text-slate-600 max-w-md mx-auto">
                            Choose your Category and Level above, then click <strong>Start Quiz</strong> when you are ready. You can pause and continue anytime.
                        </p>
                        <button type="button" onclick="pycStartTrivia()" class="btn-pyc-primary px-6 py-2.5 text-xs">
                            Start Quiz Now
                        </button>
                    </div>

                    <div id="pycTriviaStatus" class="hidden space-y-2 text-xs">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <span id="pycTriviaProgress" class="font-bold text-slate-600">Question 1 of 8</span>
                            <div class="flex items-center gap-2.5">
                                <span id="pycTriviaStreak" class="px-2.5 py-0.5 rounded-full bg-amber-50 border border-amber-200 font-bold text-amber-800">Streak: 0</span>
                                <span id="pycTriviaScoreBadge" class="px-2.5 py-0.5 rounded-full bg-sky-50 border border-sky-200 font-bold text-[#0F2D59]">Score: 0</span>
                                <span id="pycTriviaTimer" class="px-2.5 py-0.5 rounded-full bg-slate-100 font-mono font-bold text-slate-700">20s</span>
                            </div>
                        </div>
                        <div class="w-full h-1.5 rounded-full bg-slate-100 overflow-hidden">
                            <div id="pycTriviaTimerBar" class="h-full bg-[#0F2D59] transition-all duration-1000 ease-linear" style="width: 100%;"></div>
                        </div>
                    </div>

                    <div id="pycTriviaPausedOverlay" class="hidden rounded-2xl bg-slate-50 border border-slate-200 p-8 text-center space-y-3 pyc-anim-pop">
                        <p class="text-xs font-extrabold uppercase tracking-wider text-amber-700">Game Paused</p>
                        <h3 class="text-lg font-extrabold text-[#0B2545]">Take a breather &mdash; your timer and streak are saved.</h3>
                        <div class="flex flex-wrap items-center justify-center gap-2 pt-1">
                            <button type="button" onclick="pycToggleTriviaPause()" class="btn-pyc-primary px-6 py-2 text-xs">
                                Continue Quiz
                            </button>
                            <button type="button" onclick="pycStartTrivia()" class="btn-pyc-outline px-4 py-2 text-xs">
                                Restart Round
                            </button>
                        </div>
                    </div>

                    <div id="pycTriviaStage" class="hidden space-y-4">
                        <div id="pycTriviaQuestionCard" class="rounded-2xl bg-slate-50/80 border border-slate-200 p-5 pyc-anim-pop">
                            <div class="flex flex-wrap items-center gap-2 mb-2">
                                <span id="pycTriviaCatBadge" class="inline-block px-2.5 py-0.5 rounded-full bg-sky-100 text-[#0F2D59] text-[10px] font-extrabold uppercase tracking-wider"></span>
                                <span id="pycTriviaLevelBadge" class="inline-block px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-900 text-[10px] font-extrabold uppercase tracking-wider"></span>
                            </div>
                            <h3 id="pycTriviaQuestion" class="text-base sm:text-lg font-extrabold text-[#0B2545] leading-snug"></h3>
                        </div>
                        <div id="pycTriviaOptions" class="grid grid-cols-1 sm:grid-cols-2 gap-3"></div>
                        <div id="pycTriviaFeedback" class="hidden rounded-2xl border p-4 text-xs space-y-2 pyc-anim-pop"></div>
                        <div class="flex justify-end">
                            <button type="button" id="pycTriviaNextBtn" onclick="pycNextTriviaQuestion()" class="hidden btn-pyc-primary py-2 px-5 text-xs">
                                Next Question &rarr;
                            </button>
                        </div>
                    </div>

                    <div id="pycTriviaSummary" class="hidden rounded-2xl bg-gradient-to-br from-[#0B2545] to-[#16407B] text-white p-6 text-center space-y-3 pyc-anim-pop">
                        <p class="text-xs font-extrabold uppercase tracking-wider text-[#F5C542]">Round Complete</p>
                        <h3 id="pycTriviaFinalScore" class="text-3xl font-extrabold"></h3>
                        <p id="pycTriviaFinalNote" class="text-xs text-sky-100"></p>
                        <div class="flex flex-wrap items-center justify-center gap-2 pt-1">
                            <button type="button" onclick="pycShareScore('Bible & Catholic Trivia', document.getElementById('pycTriviaFinalScore').textContent)"
                                    class="rounded-full bg-white/15 hover:bg-white/25 border border-white/25 px-5 py-2 text-xs font-bold text-white cursor-pointer transition">
                                Share Score
                            </button>
                            <button type="button" onclick="pycStartTrivia()" class="btn-pyc-gold px-6 py-2 text-xs">Play Another Round</button>
                        </div>
                    </div>
                </section>

                <!-- GAME 2: WHO AM I? -->
                <section id="pycGamePanel-whoami" class="pyc-game-panel hidden pyc-card p-6 space-y-5">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
                        <div>
                            <p class="text-[11px] font-extrabold uppercase tracking-wider text-[#1E549F]">3 Progressive Clues</p>
                            <h2 class="text-lg font-extrabold text-[#0B2545]">Who Am I? &mdash; Saints &amp; Bible Heroes</h2>
                        </div>
                        <div class="flex items-center gap-2 text-xs">
                            <span id="pycWhoScoreBadge" class="px-2.5 py-1 rounded-full bg-sky-50 border border-sky-200 font-bold text-[#0F2D59]">Score: 0</span>
                            <button type="button" onclick="pycStartWhoAmI()" class="btn-pyc-primary py-1.5 px-4 text-xs">New Round</button>
                        </div>
                    </div>

                    <div id="pycWhoStage" class="space-y-4">
                        <div class="flex items-center justify-between text-xs text-slate-500">
                            <span id="pycWhoProgress" class="font-bold">Round 1 of 5</span>
                            <span id="pycWhoPointsHint" class="font-bold text-amber-700">Worth 30 pts</span>
                        </div>
                        <div id="pycWhoClues" class="space-y-2"></div>
                        <div>
                            <button type="button" id="pycWhoClueBtn" onclick="pycRevealNextClue()" class="btn-pyc-outline py-1.5 px-4 text-xs">
                                Reveal Next Clue (-10 pts)
                            </button>
                        </div>
                        <div id="pycWhoOptions" class="grid grid-cols-1 sm:grid-cols-2 gap-3"></div>
                        <div id="pycWhoFeedback" class="hidden rounded-2xl border p-4 text-xs pyc-anim-pop"></div>
                        <div class="flex justify-end">
                            <button type="button" id="pycWhoNextBtn" onclick="pycNextWhoRound()" class="hidden btn-pyc-primary py-2 px-5 text-xs">
                                Next Mystery &rarr;
                            </button>
                        </div>
                    </div>

                    <div id="pycWhoSummary" class="hidden rounded-2xl bg-gradient-to-br from-[#0B2545] to-[#16407B] text-white p-6 text-center space-y-3 pyc-anim-pop">
                        <p class="text-xs font-extrabold uppercase tracking-wider text-[#F5C542]">Mystery Challenge Complete</p>
                        <h3 id="pycWhoFinalScore" class="text-3xl font-extrabold"></h3>
                        <div class="flex flex-wrap items-center justify-center gap-2 pt-1">
                            <button type="button" onclick="pycShareScore('Who Am I? Saints Challenge', document.getElementById('pycWhoFinalScore').textContent)"
                                    class="rounded-full bg-white/15 hover:bg-white/25 border border-white/25 px-5 py-2 text-xs font-bold text-white cursor-pointer transition">
                                Share Score
                            </button>
                            <button type="button" onclick="pycStartWhoAmI()" class="btn-pyc-gold px-6 py-2 text-xs">Play Again</button>
                        </div>
                    </div>
                </section>

                <!-- GAME 3: LITURGICAL VESTMENT MATCH -->
                <section id="pycGamePanel-vestments" class="pyc-game-panel hidden pyc-card p-6 space-y-5">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
                        <div>
                            <p class="text-[11px] font-extrabold uppercase tracking-wider text-[#1E549F]">For KNOLTA, Lectors &amp; All Youth</p>
                            <h2 class="text-lg font-extrabold text-[#0B2545]">Liturgical Vestment Color Match</h2>
                        </div>
                        <div class="flex items-center gap-2 text-xs">
                            <span id="pycVestScoreBadge" class="px-2.5 py-1 rounded-full bg-sky-50 border border-sky-200 font-bold text-[#0F2D59]">Score: 0</span>
                            <button type="button" onclick="pycStartVestments()" class="btn-pyc-primary py-1.5 px-4 text-xs">Restart</button>
                        </div>
                    </div>

                    <div id="pycVestStage" class="space-y-4">
                        <p id="pycVestProgress" class="text-xs font-bold text-slate-500">Season / Feast 1 of 8</p>
                        <div class="rounded-2xl bg-slate-50/80 border border-slate-200 p-5 pyc-anim-pop">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1">Which vestment color is worn for:</p>
                            <h3 id="pycVestPrompt" class="text-lg font-extrabold text-[#0B2545]"></h3>
                        </div>
                        <div id="pycVestOptions" class="grid grid-cols-2 sm:grid-cols-3 gap-3"></div>
                        <div id="pycVestFeedback" class="hidden rounded-2xl border p-4 text-xs pyc-anim-pop"></div>
                        <div class="flex justify-end">
                            <button type="button" id="pycVestNextBtn" onclick="pycNextVestment()" class="hidden btn-pyc-primary py-2 px-5 text-xs">Next &rarr;</button>
                        </div>
                    </div>

                    <div id="pycVestSummary" class="hidden rounded-2xl bg-gradient-to-br from-[#0B2545] to-[#16407B] text-white p-6 text-center space-y-3 pyc-anim-pop">
                        <p class="text-xs font-extrabold uppercase tracking-wider text-[#F5C542]">Liturgical Match Complete</p>
                        <h3 id="pycVestFinalScore" class="text-3xl font-extrabold"></h3>
                        <div class="flex flex-wrap items-center justify-center gap-2 pt-1">
                            <button type="button" onclick="pycShareScore('Liturgical Vestment Match', document.getElementById('pycVestFinalScore').textContent)"
                                    class="rounded-full bg-white/15 hover:bg-white/25 border border-white/25 px-5 py-2 text-xs font-bold text-white cursor-pointer transition">
                                Share Score
                            </button>
                            <button type="button" onclick="pycStartVestments()" class="btn-pyc-gold px-6 py-2 text-xs">Play Again</button>
                        </div>
                    </div>
                </section>

                <!-- GAME 4: ORDER OF MASS & KNOLTA SEQUENCE -->
                <section id="pycGamePanel-massorder" class="pyc-game-panel hidden pyc-card p-6 space-y-5">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
                        <div>
                            <p class="text-[11px] font-extrabold uppercase tracking-wider text-[#1E549F]">Liturgical Sequence Challenge</p>
                            <h2 id="pycMassSeqTitle" class="text-lg font-extrabold text-[#0B2545]">Order of Holy Mass</h2>
                        </div>
                        <div class="flex items-center gap-2">
                            <select id="pycMassSeqSelect" onchange="pycStartMassOrder()" class="pyc-input py-1.5 text-xs bg-white w-auto">
                                @foreach($massSequences as $seq)
                                    <option value="{{ $seq['id'] }}">{{ $seq['title'] }}</option>
                                @endforeach
                            </select>
                            <button type="button" onclick="pycStartMassOrder()" class="btn-pyc-outline py-1.5 px-3.5 text-xs">Shuffle</button>
                        </div>
                    </div>

                    <div class="space-y-4">
                        <p id="pycMassSeqSubtitle" class="text-xs text-slate-600"></p>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="space-y-2">
                                <p class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500">Available Steps (Tap to Add)</p>
                                <div id="pycMassPool" class="space-y-2"></div>
                            </div>
                            <div class="space-y-2">
                                <p class="text-[11px] font-extrabold uppercase tracking-wider text-[#1E549F]">Your Sequence (Tap to Remove)</p>
                                <div id="pycMassPicked" class="min-h-[160px] rounded-2xl border-2 border-dashed border-slate-300 bg-slate-50/70 p-3 space-y-2"></div>
                            </div>
                        </div>
                        <div id="pycMassFeedback" class="hidden rounded-2xl border p-4 text-xs pyc-anim-pop"></div>
                        <div class="flex justify-end">
                            <button type="button" onclick="pycCheckMassOrder()" class="btn-pyc-primary py-2 px-5 text-xs">Check Sequence</button>
                        </div>
                    </div>
                </section>

                <!-- GAME 5: DAILY SCRIPTURE VERSE SCRAMBLE -->
                <section id="pycGamePanel-scramble" class="pyc-game-panel hidden pyc-card p-6 space-y-5">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
                        <div>
                            <p class="text-[11px] font-extrabold uppercase tracking-wider text-[#1E549F]">Daily Challenge &bull; {{ $dailyDateLabel }}</p>
                            <h2 class="text-lg font-extrabold text-[#0B2545]">Daily Scripture Verse Scramble</h2>
                        </div>
                        <span class="px-3 py-1 rounded-full bg-amber-50 border border-amber-200 text-xs font-extrabold text-amber-900">
                            Hint: {{ $dailyVerse['reference'] }}
                        </span>
                    </div>

                    <div class="space-y-4">
                        <p class="text-xs text-slate-600">Tap the scrambled words below in the correct order to rebuild today's Bible verse:</p>
                        <div id="pycScrambleAnswer" class="min-h-[72px] rounded-2xl border-2 border-dashed border-slate-300 bg-slate-50/70 p-4 flex flex-wrap gap-2 items-center"></div>
                        <div id="pycScramblePool" class="flex flex-wrap gap-2"></div>
                        <div id="pycScrambleFeedback" class="hidden rounded-2xl border p-4 text-xs font-semibold pyc-anim-pop"></div>
                        <div class="flex flex-wrap items-center justify-between gap-2 pt-2">
                            <button type="button" onclick="pycResetScramble()" class="btn-pyc-outline py-1.5 px-4 text-xs">Clear &amp; Shuffle</button>
                            <button type="button" onclick="pycCheckScramble()" class="btn-pyc-primary py-2 px-5 text-xs">Check Verse</button>
                        </div>
                    </div>
                </section>

                <!-- GAME 6: MULTIPLAYER QUIZ ROOMS, LIVE RANKINGS & IN-GAME CHAT -->
                <section id="pycGamePanel-multiplayer" class="pyc-game-panel hidden space-y-5">
                    <!-- Lobby View -->
                    <div id="pycMpLobby" class="space-y-5">
                        <div class="pyc-card p-6 space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
                                <div>
                                    <p class="text-[11px] font-extrabold uppercase tracking-wider text-[#1E549F]">Play Together in Real Time</p>
                                    <h2 class="text-lg font-extrabold text-[#0B2545]">Multiplayer Quiz Lobby</h2>
                                </div>
                                @auth
                                    <div class="inline-flex items-center gap-2">
                                        <span class="text-xs font-semibold text-slate-500">My Status:</span>
                                        <button type="button" id="pycMpStatusToggle" onclick="pycToggleOnlineStatus()"
                                                class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 border border-emerald-200 px-3 py-1 text-xs font-extrabold text-emerald-800 cursor-pointer transition">
                                            <span id="pycMpStatusDot" class="h-2 w-2 rounded-full bg-emerald-500"></span>
                                            <span id="pycMpStatusText">Online</span>
                                        </button>
                                    </div>
                                @endauth
                            </div>

                            <!-- Incoming Invites -->
                            <div id="pycMpInvitesBox" class="hidden rounded-2xl border border-amber-300 bg-amber-50 p-4 space-y-2">
                                <p class="text-xs font-extrabold text-amber-900">Room Invitations</p>
                                <div id="pycMpInvitesList" class="space-y-2"></div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <!-- Create Room -->
                                <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4 space-y-3">
                                    <h3 class="text-sm font-extrabold text-[#0B2545]">Create a Quiz Room</h3>
                                    <input type="text" id="pycMpRoomTitle" maxlength="80" placeholder="Room Title (e.g. KNOLTA Bible Battle)" class="pyc-input py-2 text-xs bg-white">
                                    <select id="pycMpRoomCategory" class="pyc-input py-2 text-xs bg-white">
                                        <option value="ALL">All Categories</option>
                                        <option value="Bible & Gospel">Bible &amp; Gospel</option>
                                        <option value="Saints & St. Cecilia">Saints &amp; St. Cecilia</option>
                                        <option value="The Mass & Liturgy">The Mass &amp; Liturgy</option>
                                        <option value="Sacraments & Catechism">Sacraments &amp; Catechism</option>
                                    </select>
                                    <select id="pycMpRoomLevel" class="pyc-input py-2 text-xs bg-white">
                                        <option value="ALL">All Levels</option>
                                        <option value="Beginner">Beginner</option>
                                        <option value="Intermediate">Intermediate</option>
                                        <option value="Scholar">Scholar</option>
                                    </select>
                                    <div class="grid grid-cols-3 gap-2">
                                        <select id="pycMpRoomMode" class="pyc-input py-2 text-[11px] bg-white" title="Game Mode">
                                            <option value="live">Live Race</option>
                                            <option value="turn_based">Turn-Based</option>
                                        </select>
                                        <select id="pycMpRoomSeconds" class="pyc-input py-2 text-[11px] bg-white" title="Seconds per question">
                                            <option value="15">15s / Q</option>
                                            <option value="20" selected>20s / Q</option>
                                            <option value="30">30s / Q</option>
                                            <option value="45">45s / Q</option>
                                        </select>
                                        <select id="pycMpRoomCount" class="pyc-input py-2 text-[11px] bg-white" title="Question count">
                                            <option value="5">5 Qs</option>
                                            <option value="8" selected>8 Qs</option>
                                            <option value="10">10 Qs</option>
                                            <option value="15">15 Qs</option>
                                            <option value="20">20 Qs</option>
                                        </select>
                                    </div>
                                    <button type="button" onclick="pycMpCreateRoom()" class="btn-pyc-primary w-full py-2 text-xs">
                                        Create &amp; Enter Room
                                    </button>
                                </div>

                                <!-- Join Room -->
                                <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4 space-y-3">
                                    <h3 class="text-sm font-extrabold text-[#0B2545]">Join by Room Code</h3>
                                    <input type="text" id="pycMpJoinCode" maxlength="16" placeholder="e.g. CYC-A1B2" class="pyc-input py-2 text-xs bg-white uppercase font-mono">
                                    <button type="button" onclick="pycMpJoinByCode()" class="btn-pyc-outline w-full py-2 text-xs">
                                        Join Room
                                    </button>
                                    <div class="pt-2 border-t border-slate-200/70 space-y-1.5">
                                        <p class="text-[11px] font-bold text-slate-500">Open Waiting Rooms</p>
                                        <div id="pycMpOpenRooms" class="space-y-1.5 text-xs">
                                            <p class="text-slate-400">No waiting rooms right now.</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Manage Rooms (CRUD) -->
                        <div class="pyc-card p-5 space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <div>
                                    <p class="text-[11px] font-extrabold uppercase tracking-wider text-[#1E549F]">Room Management</p>
                                    <h3 class="text-sm font-extrabold text-[#0B2545]">My &amp; Active Rooms</h3>
                                </div>
                                <button type="button" onclick="refreshPresence()" class="btn-pyc-outline py-1 px-2.5 text-[11px]">Refresh</button>
                            </div>
                            <div id="pycMpManageRooms" class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs">
                                <p class="text-slate-400">No rooms created or joined in the last 24 hours.</p>
                            </div>
                        </div>

                        <!-- Online Members List -->
                        <div class="pyc-card p-5 space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <div>
                                    <p class="text-[11px] font-extrabold uppercase tracking-wider text-emerald-700">Live Presence</p>
                                    <h3 class="text-sm font-extrabold text-[#0B2545]">Online Youth Members</h3>
                                </div>
                                <span class="text-[11px] text-slate-400">Create a room to invite online members</span>
                            </div>
                            <div id="pycMpOnlineMembers" class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                                <p class="text-slate-400">Checking online members...</p>
                            </div>
                        </div>
                    </div>

                    <!-- Active Room View -->
                    <div id="pycMpRoomView" class="hidden space-y-5">
                        <div class="pyc-card p-5 space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span id="pycMpActiveCode" class="px-2.5 py-0.5 rounded-full bg-[#0F2D59] text-[#F5C542] font-mono text-xs font-extrabold"></span>
                                        <span id="pycMpActiveStatusBadge" class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-900 text-[10px] font-extrabold uppercase">Waiting</span>
                                        <span id="pycMpActiveRuleBadge" class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700 text-[10px] font-bold">Live Race &bull; 20s/Q</span>
                                        <span id="pycMpRoleBadge" class="hidden px-2.5 py-0.5 rounded-full bg-indigo-100 text-indigo-900 text-[10px] font-extrabold uppercase"></span>
                                    </div>
                                    <h2 id="pycMpActiveTitle" class="mt-1 text-base font-extrabold text-[#0B2545]"></h2>
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <button type="button" id="pycMpStartBtn" onclick="pycMpStartMatch()" class="hidden btn-pyc-primary py-1.5 px-4 text-xs">
                                        Start Match
                                    </button>
                                    <button type="button" id="pycMpRestartBtn" onclick="pycMpRestartMatch()" class="hidden btn-pyc-outline py-1.5 px-3 text-xs">
                                        Restart Match
                                    </button>
                                    <button type="button" id="pycMpNewGameBtn" onclick="pycMpNewGame()" class="hidden btn-pyc-primary py-1.5 px-3 text-xs">
                                        New Game
                                    </button>
                                    <button type="button" id="pycMpRulesToggleBtn" onclick="pycMpToggleRulesPanel()" class="hidden btn-pyc-outline py-1.5 px-3 text-xs">
                                        Edit / Rules
                                    </button>
                                    <button type="button" id="pycMpDeleteBtn" onclick="pycMpDeleteRoom(mpRoomId, document.getElementById('pycMpActiveTitle')?.textContent || 'this room')" class="hidden rounded-xl border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-bold text-rose-700 hover:bg-rose-100 cursor-pointer transition">
                                        Delete Room
                                    </button>
                                    <button type="button" onclick="pycMpLeaveRoom()" class="btn-pyc-outline py-1.5 px-3.5 text-xs">
                                        Leave Room
                                    </button>
                                </div>
                            </div>

                            <!-- Manager Game Rules Panel -->
                            <div id="pycMpRulesPanel" class="hidden rounded-2xl border border-slate-200 bg-slate-50/80 p-4 space-y-3">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="text-xs font-extrabold text-[#0B2545]">Edit Room &amp; Match Rules (Creator / Moderator)</p>
                                    <button type="button" onclick="pycMpToggleRulesPanel(false)" class="text-[11px] font-bold text-slate-500 hover:text-slate-800 cursor-pointer">Close</button>
                                </div>
                                <input type="text" id="pycMpEditTitle" maxlength="100" placeholder="Room Title" class="pyc-input py-1.5 text-xs bg-white">
                                <div class="grid grid-cols-2 sm:grid-cols-5 gap-2">
                                    <select id="pycMpEditCategory" class="pyc-input py-1.5 text-xs bg-white">
                                        <option value="ALL">All Categories</option>
                                        <option value="Bible & Gospel">Bible &amp; Gospel</option>
                                        <option value="Saints & St. Cecilia">Saints &amp; St. Cecilia</option>
                                        <option value="The Mass & Liturgy">The Mass &amp; Liturgy</option>
                                        <option value="Sacraments & Catechism">Sacraments &amp; Catechism</option>
                                    </select>
                                    <select id="pycMpEditLevel" class="pyc-input py-1.5 text-xs bg-white">
                                        <option value="ALL">All Levels</option>
                                        <option value="Beginner">Beginner</option>
                                        <option value="Intermediate">Intermediate</option>
                                        <option value="Scholar">Scholar</option>
                                    </select>
                                    <select id="pycMpEditMode" class="pyc-input py-1.5 text-xs bg-white">
                                        <option value="live">Live Race</option>
                                        <option value="turn_based">Turn-Based</option>
                                    </select>
                                    <select id="pycMpEditSeconds" class="pyc-input py-1.5 text-xs bg-white">
                                        <option value="15">15s / Q</option>
                                        <option value="20">20s / Q</option>
                                        <option value="30">30s / Q</option>
                                        <option value="45">45s / Q</option>
                                    </select>
                                    <select id="pycMpEditCount" class="pyc-input py-1.5 text-xs bg-white">
                                        <option value="5">5 Questions</option>
                                        <option value="8">8 Questions</option>
                                        <option value="10">10 Questions</option>
                                        <option value="15">15 Questions</option>
                                        <option value="20">20 Questions</option>
                                    </select>
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <button type="button" onclick="pycMpSaveRoom()" class="btn-pyc-outline py-1.5 px-3.5 text-xs">
                                        Save Room Details
                                    </button>
                                    <button type="button" id="pycMpSaveRulesBtn" onclick="pycMpSaveRules()" class="hidden">
                                        Save Rules
                                    </button>
                                    <button type="button" onclick="pycMpNewGame(true)" class="btn-pyc-primary py-1.5 px-3.5 text-xs">
                                        Launch New Game with These Rules
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">
                            <!-- Room Quiz Stage + Invite Online Players -->
                            <div class="xl:col-span-7 space-y-4">
                                <div id="pycMpWaitingBox" class="pyc-card p-6 space-y-4">
                                    <p class="text-xs text-slate-600">
                                        Waiting for the host to start the match. Invite online members below or share room code <strong id="pycMpShareCode" class="font-mono text-[#0F2D59]"></strong>!
                                    </p>
                                    <div class="space-y-2">
                                        <p class="text-[11px] font-extrabold uppercase tracking-wider text-emerald-700">Invite Online Members to This Room</p>
                                        <div id="pycMpRoomOnlineList" class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs"></div>
                                    </div>
                                </div>

                                <div id="pycMpQuizBox" class="hidden pyc-card p-6 space-y-4">
                                    <div id="pycMpTurnBanner" class="hidden rounded-xl border px-3.5 py-2 text-xs font-extrabold"></div>
                                    <div class="flex items-center justify-between text-xs">
                                        <span id="pycMpQProgress" class="font-bold text-slate-600">Question 1 of 8</span>
                                        <span id="pycMpMyScore" class="px-2.5 py-0.5 rounded-full bg-sky-50 border border-sky-200 font-bold text-[#0F2D59]">My Score: 0</span>
                                    </div>
                                    <div class="rounded-2xl bg-slate-50 border border-slate-200 p-4">
                                        <h3 id="pycMpQuestionText" class="text-base font-extrabold text-[#0B2545]"></h3>
                                    </div>
                                    <div id="pycMpOptions" class="grid grid-cols-1 sm:grid-cols-2 gap-2.5"></div>
                                    <div id="pycMpQFeedback" class="hidden rounded-xl border p-3 text-xs"></div>
                                </div>

                                <div id="pycMpFinishedBox" class="hidden pyc-card bg-gradient-to-br from-[#0B2545] to-[#16407B] text-white p-6 text-center space-y-2">
                                    <p class="text-xs font-extrabold uppercase tracking-wider text-[#F5C542]">Match Finished</p>
                                    <h3 id="pycMpFinalRankText" class="text-2xl font-extrabold"></h3>
                                    <p class="text-xs text-sky-100">Check the live match rankings and chat with your fellow youth!</p>
                                </div>

                                <!-- Live Match Rankings -->
                                <div class="pyc-card p-5 space-y-3">
                                    <h3 class="text-sm font-extrabold text-[#0B2545]">Live Match Rankings</h3>
                                    <div id="pycMpRankings" class="space-y-2 text-xs"></div>
                                </div>
                            </div>

                            <!-- Live In-Game Chat -->
                            <div class="xl:col-span-5 pyc-card p-4 flex flex-col h-[520px] relative overflow-hidden">
                                <div class="pb-3 border-b border-slate-100 flex items-center justify-between gap-2">
                                    <h3 class="text-sm font-extrabold text-[#0B2545]">Room Chat</h3>
                                    <span class="text-[10px] font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-full">Live &bull; Threads</span>
                                </div>
                                <div id="pycMpPinnedBanner" class="hidden mt-2 rounded-xl border border-amber-200 bg-amber-50/90 px-3 py-2 text-[11px] text-amber-950 flex items-center justify-between gap-2">
                                    <div class="min-w-0 truncate">
                                        <span class="font-extrabold">Pinned:</span>
                                        <span id="pycMpPinnedText"></span>
                                    </div>
                                    <button type="button" id="pycMpUnpinBtn" onclick="pycMpUnpinActive()" class="hidden text-[10px] font-bold text-amber-800 hover:underline shrink-0 cursor-pointer">Unpin</button>
                                </div>
                                <div id="pycMpChatMessages" class="flex-1 overflow-y-auto py-3 space-y-2.5 text-xs pr-1"></div>

                                <!-- Thread Panel Overlay -->
                                <div id="pycMpThreadPanel" class="hidden absolute inset-0 z-20 bg-white flex flex-col p-4">
                                    <div class="pb-2.5 border-b border-slate-100 flex items-center justify-between gap-2">
                                        <button type="button" onclick="pycMpCloseThread()" class="text-xs font-extrabold text-[#1E549F] hover:underline cursor-pointer">&larr; Back to Chat</button>
                                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Message Thread</span>
                                    </div>
                                    <div id="pycMpThreadParent" class="mt-2.5 rounded-xl border border-sky-200 bg-sky-50/60 p-3 text-xs"></div>
                                    <div id="pycMpThreadReplies" class="flex-1 overflow-y-auto py-2.5 space-y-2 text-xs pr-1"></div>
                                    <form method="POST" data-no-auto-filter data-no-loading onsubmit="pycMpSendThreadReply(event)" class="flex items-center gap-2 pt-2 border-t border-slate-100">
                                        <input type="text" id="pycMpThreadInput" maxlength="300" placeholder="Reply in thread..." class="pyc-input py-1.5 text-xs flex-1">
                                        <button type="submit" class="btn-pyc-primary py-1.5 px-3.5 text-xs">Reply</button>
                                    </form>
                                </div>

                                <div class="flex flex-wrap gap-1.5 py-2 border-t border-slate-100">
                                    @foreach(['Amen!', 'Good luck!', 'Nice one!', 'Go KNOLTA!'] as $quickMsg)
                                        <button type="button" onclick="pycMpSendQuickChat(@js($quickMsg))"
                                                class="px-2 py-1 rounded-full bg-slate-100 hover:bg-sky-100 text-[10px] font-bold text-slate-700 cursor-pointer">
                                            {{ $quickMsg }}
                                        </button>
                                    @endforeach
                                </div>
                                <div id="pycMpReplyBar" class="hidden mb-1.5 rounded-xl bg-sky-50 border border-sky-200 px-3 py-1.5 text-[11px] text-[#0F2D59] flex items-center justify-between gap-2">
                                    <span id="pycMpReplyBarText" class="truncate font-semibold"></span>
                                    <button type="button" onclick="pycMpCancelReply()" class="font-extrabold text-slate-500 hover:text-rose-600 cursor-pointer shrink-0">&times;</button>
                                </div>
                                <form method="POST" data-no-auto-filter data-no-loading onsubmit="pycMpSendChat(event)" class="flex items-center gap-2 pt-1">
                                    <input type="text" id="pycMpChatInput" maxlength="300" placeholder="Type a message..." class="pyc-input py-1.5 text-xs flex-1">
                                    <button type="submit" class="btn-pyc-primary py-1.5 px-3.5 text-xs">Send</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </section>

                @auth
                    @if($canManageQuestions)
                        <details class="pyc-card p-5">
                            <summary class="cursor-pointer text-xs font-extrabold text-[#1E549F] hover:underline">
                                Admin / Officer Game Bank Manager ({{ count($customTriviaQuestions ?? []) }} custom trivia, {{ count($customWhoAmIChallenges ?? []) }} custom Who Am I)
                            </summary>
                            <div class="mt-4 space-y-6">
                                <form method="POST" action="{{ route('games.questions.store') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                                    @csrf
                                    <div>
                                        <label class="block font-semibold text-slate-700 mb-1">Category *</label>
                                        <select name="category" required class="pyc-input py-1.5 text-xs bg-white">
                                            <option value="Bible & Gospel">Bible &amp; Gospel</option>
                                            <option value="Saints & St. Cecilia">Saints &amp; St. Cecilia</option>
                                            <option value="The Mass & Liturgy">The Mass &amp; Liturgy</option>
                                            <option value="Sacraments & Catechism">Sacraments &amp; Catechism</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block font-semibold text-slate-700 mb-1">Level *</label>
                                        <select name="level" required class="pyc-input py-1.5 text-xs bg-white">
                                            <option value="Beginner">Beginner</option>
                                            <option value="Intermediate">Intermediate</option>
                                            <option value="Scholar">Scholar</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block font-semibold text-slate-700 mb-1">Correct Option *</label>
                                        <select name="correct_index" required class="pyc-input py-1.5 text-xs bg-white">
                                            <option value="0">Option A</option>
                                            <option value="1">Option B</option>
                                            <option value="2">Option C</option>
                                            <option value="3">Option D</option>
                                        </select>
                                    </div>
                                    <div class="sm:col-span-3">
                                        <label class="block font-semibold text-slate-700 mb-1">Question *</label>
                                        <input type="text" name="question" required placeholder="e.g. In what year was St. Cecilia CYC founded?" class="pyc-input py-1.5 text-xs">
                                    </div>
                                    <input type="text" name="option_a" required placeholder="Option A *" class="pyc-input py-1.5 text-xs">
                                    <input type="text" name="option_b" required placeholder="Option B *" class="pyc-input py-1.5 text-xs">
                                    <input type="text" name="option_c" required placeholder="Option C *" class="pyc-input py-1.5 text-xs">
                                    <input type="text" name="option_d" required placeholder="Option D *" class="pyc-input py-1.5 text-xs">
                                    <div class="sm:col-span-2">
                                        <input type="text" name="note" placeholder="Teaching note shown after answer (optional)" class="pyc-input py-1.5 text-xs">
                                    </div>
                                    <div class="sm:col-span-3 flex justify-end">
                                        <button type="submit" class="btn-pyc-primary py-1.5 px-4 text-xs">Add Trivia Question</button>
                                    </div>
                                </form>

                                @if(!empty($customTriviaQuestions))
                                    <div class="space-y-2 pt-3 border-t border-slate-100 text-xs">
                                        @foreach($customTriviaQuestions as $cq)
                                            <div class="flex items-center justify-between gap-2 rounded-xl bg-slate-50 border border-slate-200 px-3 py-2">
                                                <div class="min-w-0">
                                                    <span class="text-[10px] font-bold text-[#1E549F]">{{ $cq['category'] }} &bull; {{ $cq['level'] ?? 'Beginner' }}</span>
                                                    <p class="font-semibold text-slate-800 truncate">{{ $cq['question'] }}</p>
                                                </div>
                                                <form method="POST" action="{{ route('games.questions.destroy', $cq['id']) }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 font-bold hover:bg-rose-100 cursor-pointer">Delete</button>
                                                </form>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif

                                <!-- Add Custom Who Am I Challenge -->
                                <form method="POST" action="{{ route('games.who-am-i.store') }}" class="pt-4 border-t border-slate-100 grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                                    @csrf
                                    <div class="sm:col-span-2">
                                        <p class="font-extrabold text-[#0B2545]">Add Custom &ldquo;Who Am I?&rdquo; Saint / Bible Hero</p>
                                    </div>
                                    <input type="text" name="name" required placeholder="Saint or Bible Figure Name *" class="pyc-input py-1.5 text-xs">
                                    <input type="text" name="bio" placeholder="Short bio shown after guess (optional)" class="pyc-input py-1.5 text-xs">
                                    <input type="text" name="clue_1" required placeholder="Clue 1 (Hardest — 30 pts) *" class="pyc-input py-1.5 text-xs sm:col-span-2">
                                    <input type="text" name="clue_2" required placeholder="Clue 2 (Medium — 20 pts) *" class="pyc-input py-1.5 text-xs sm:col-span-2">
                                    <input type="text" name="clue_3" required placeholder="Clue 3 (Easiest — 10 pts) *" class="pyc-input py-1.5 text-xs sm:col-span-2">
                                    <div class="sm:col-span-2 flex justify-end">
                                        <button type="submit" class="btn-pyc-primary py-1.5 px-4 text-xs">Add Who Am I Challenge</button>
                                    </div>
                                </form>

                                @if(!empty($customWhoAmIChallenges))
                                    <div class="space-y-2 pt-3 border-t border-slate-100 text-xs">
                                        @foreach($customWhoAmIChallenges as $cw)
                                            <div class="flex items-center justify-between gap-2 rounded-xl bg-slate-50 border border-slate-200 px-3 py-2">
                                                <div class="min-w-0">
                                                    <span class="text-[10px] font-bold text-amber-700">Who Am I?</span>
                                                    <p class="font-semibold text-slate-800 truncate">{{ $cw['name'] }}</p>
                                                </div>
                                                <form method="POST" action="{{ route('games.who-am-i.destroy', $cw['id']) }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 font-bold hover:bg-rose-100 cursor-pointer">Delete</button>
                                                </form>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </details>
                    @endif
                @endauth
            </div>

            <!-- RIGHT SIDEBAR: BADGES & LEADERBOARD -->
            <aside class="lg:col-span-4 space-y-5">
                <div class="pyc-card border-t-[3px] border-t-emerald-500 p-5 space-y-3">
                    <div>
                        <p class="text-[11px] font-extrabold uppercase tracking-wider text-emerald-700">Your Milestones</p>
                        <h2 class="text-base font-extrabold text-[#0B2545]">Faith Badges</h2>
                    </div>
                    <div id="pycFaithBadges" class="grid grid-cols-2 gap-2 text-[11px]"></div>
                </div>

                <div class="pyc-card border-t-[3px] border-t-[#F5C542] p-5 space-y-4">
                    <div>
                        <p class="text-[11px] font-extrabold uppercase tracking-wider text-[#1E549F]">Parish Scoreboard</p>
                        <h2 class="text-base font-extrabold text-[#0B2545]">Top Players</h2>
                    </div>
                    <div id="pycLeaderboardMembers" class="space-y-2 text-xs">
                        @forelse($leaderboard['members'] as $idx => $row)
                            <div class="flex items-center justify-between gap-2 rounded-xl border border-slate-100 bg-slate-50/70 px-3 py-2">
                                <div class="min-w-0">
                                    <p class="font-bold text-slate-900 truncate">#{{ $idx + 1 }} {{ $row['player_name'] }}</p>
                                    <p class="text-[10px] text-slate-500 truncate">{{ $row['society_name'] }} &bull; {{ $row['games_played'] }} game(s)</p>
                                </div>
                                <span class="px-2.5 py-0.5 rounded-full bg-[#0F2D59] text-white font-mono font-bold shrink-0">{{ number_format($row['total_points']) }} pts</span>
                            </div>
                        @empty
                            <p class="text-xs text-slate-400">Complete a game to claim the #1 spot on the parish scoreboard!</p>
                        @endforelse
                    </div>
                </div>

                <div class="pyc-card border-t-[3px] border-t-[#0F2D59] p-5 space-y-4">
                    <div>
                        <p class="text-[11px] font-extrabold uppercase tracking-wider text-[#1E549F]">Friendly Fellowship</p>
                        <h2 class="text-base font-extrabold text-[#0B2545]">Youth Society Standings</h2>
                    </div>
                    <div id="pycLeaderboardSocieties" class="space-y-2 text-xs">
                        @forelse($leaderboard['societies'] as $idx => $soc)
                            <div class="flex items-center justify-between gap-2 rounded-xl border border-slate-100 bg-slate-50/70 px-3 py-2">
                                <div class="min-w-0">
                                    <p class="font-bold text-slate-900 truncate">{{ $idx + 1 }}. {{ $soc['society_name'] }}</p>
                                    <p class="text-[10px] text-slate-500">{{ $soc['games_played'] }} round(s)</p>
                                </div>
                                <span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-900 font-mono font-bold shrink-0">{{ number_format($soc['total_points']) }} pts</span>
                            </div>
                        @empty
                            <p class="text-xs text-slate-400">Signed-in members earn points for their society (KNOLTA, Choir, Lectors, Ushers).</p>
                        @endforelse
                    </div>
                </div>
            </aside>
        </div>
    </main>

    <script>
        (function () {
            let TRIVIA_BANK = @json($triviaQuestions);
            const WHO_AM_I_BANK = @json($whoAmIChallenges);
            const VESTMENT_BANK = @json($liturgicalMatches);
            const MASS_SEQUENCES = @json($massSequences);
            const DAILY_VERSE = @json($dailyVerse);
            const SCORE_ENDPOINT = @json(route('games.score'));
            const CSRF_TOKEN = @json(csrf_token());

            const OFFLINE_BANK_KEY = 'pyc-games-bank-v1';
            const OFFLINE_SCORES_KEY = 'pyc-offline-game-scores-v1';

            try {
                localStorage.setItem(OFFLINE_BANK_KEY, JSON.stringify({
                    trivia: TRIVIA_BANK,
                    whoAmI: WHO_AM_I_BANK,
                    vestments: VESTMENT_BANK,
                    massSequences: MASS_SEQUENCES,
                    dailyVerse: DAILY_VERSE,
                    cachedAt: Date.now(),
                }));
            } catch (_) {}

            function getOfflineQueue() {
                try {
                    const parsed = JSON.parse(localStorage.getItem(OFFLINE_SCORES_KEY) || '[]');
                    return Array.isArray(parsed) ? parsed : [];
                } catch (_) {
                    return [];
                }
            }

            function setOfflineQueue(list) {
                try {
                    localStorage.setItem(OFFLINE_SCORES_KEY, JSON.stringify(list));
                } catch (_) {}
                updateOfflineBanner();
            }

            function updateOfflineBanner() {
                const banner = document.getElementById('pycOfflineBanner');
                const countEl = document.getElementById('pycOfflineQueueCount');
                const queue = getOfflineQueue();
                const isOffline = !navigator.onLine;
                if (banner) banner.classList.toggle('hidden', !isOffline && queue.length === 0);
                if (countEl) {
                    countEl.textContent = queue.length > 0 ? ` (${queue.length} queued score${queue.length === 1 ? '' : 's'} waiting to sync)` : '';
                }
                document.querySelectorAll('#pycMpLobby button').forEach((btn) => {
                    if (btn.id === 'pycMpStatusToggle') return;
                    btn.disabled = isOffline;
                    btn.classList.toggle('opacity-50', isOffline);
                });
            }

            async function flushOfflineScores() {
                if (!navigator.onLine) return;
                const queue = getOfflineQueue();
                if (queue.length === 0) return;

                const remaining = [];
                let synced = 0;
                for (const item of queue) {
                    try {
                        const res = await fetch(SCORE_ENDPOINT, {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
                            body: JSON.stringify(item),
                        });
                        if (res.ok) {
                            synced++;
                            const data = await res.json();
                            if (data && data.leaderboard) renderLeaderboards(data.leaderboard);
                        } else {
                            remaining.push(item);
                        }
                    } catch (_) {
                        remaining.push(item);
                    }
                }
                setOfflineQueue(remaining);
                if (synced > 0 && window.pycToast) {
                    window.pycToast('success', `Synced ${synced} offline game score(s) to the leaderboard!`);
                }
            }

            window.addEventListener('online', () => {
                updateOfflineBanner();
                flushOfflineScores();
            });
            window.addEventListener('offline', updateOfflineBanner);
            updateOfflineBanner();
            flushOfflineScores();

            // ---------------- WEB AUDIO SFX (MUTEABLE) ----------------
            let sfxEnabled = localStorage.getItem('pyc-games-sfx') !== 'off';
            let audioCtx = null;

            function syncSfxBtn() {
                const lbl = document.getElementById('pycSfxLabel');
                if (lbl) lbl.textContent = sfxEnabled ? 'Sound: On' : 'Sound: Muted';
            }
            window.pycToggleSfx = function () {
                sfxEnabled = !sfxEnabled;
                localStorage.setItem('pyc-games-sfx', sfxEnabled ? 'on' : 'off');
                syncSfxBtn();
            };
            syncSfxBtn();

            function playSfx(type) {
                if (!sfxEnabled) return;
                const Ctx = window.AudioContext || window.webkitAudioContext;
                if (!Ctx) return;
                if (!audioCtx) audioCtx = new Ctx();
                if (audioCtx.state === 'suspended') audioCtx.resume().catch(() => {});

                const now = audioCtx.currentTime;
                const notes = type === 'correct'
                    ? [523.25, 659.25]
                    : (type === 'fanfare' ? [523.25, 659.25, 783.99, 1046.5] : (type === 'tap' ? [440] : [220, 185]));

                notes.forEach((freq, i) => {
                    const osc = audioCtx.createOscillator();
                    const gain = audioCtx.createGain();
                    osc.type = type === 'wrong' ? 'triangle' : 'sine';
                    osc.frequency.setValueAtTime(freq, now + i * 0.08);
                    gain.gain.setValueAtTime(0.08, now + i * 0.08);
                    gain.gain.exponentialRampToValueAtTime(0.001, now + i * 0.08 + 0.18);
                    osc.connect(gain);
                    gain.connect(audioCtx.destination);
                    osc.start(now + i * 0.08);
                    osc.stop(now + i * 0.08 + 0.2);
                });
            }

            // ---------------- FAITH BADGES ----------------
            const BADGE_DEFS = [
                { key: 'trivia_scholar', label: 'Scripture Scholar', desc: '70%+ in Trivia' },
                { key: 'saint_detective', label: 'Saint Detective', desc: '60%+ in Who Am I' },
                { key: 'liturgical_server', label: 'Liturgical Server', desc: 'Mastered Vestments/Mass' },
                { key: 'daily_word', label: 'Daily Word', desc: 'Solved Daily Verse' },
            ];

            function renderBadges() {
                const wrap = document.getElementById('pycFaithBadges');
                if (!wrap) return;
                let unlocked = {};
                try { unlocked = JSON.parse(localStorage.getItem('pyc-faith-badges') || '{}') || {}; } catch (_) {}
                wrap.innerHTML = '';
                BADGE_DEFS.forEach((b) => {
                    const isOpen = Boolean(unlocked[b.key]);
                    const div = document.createElement('div');
                    div.className = isOpen
                        ? 'rounded-xl border border-emerald-200 bg-emerald-50/80 p-2.5'
                        : 'rounded-xl border border-slate-200 bg-slate-50/70 p-2.5 opacity-60';
                    div.innerHTML = `<p class="font-extrabold ${isOpen ? 'text-emerald-800' : 'text-slate-600'}">${isOpen ? '★ ' : '○ '}${escapeHtml(b.label)}</p><p class="text-[10px] text-slate-500 mt-0.5">${escapeHtml(b.desc)}</p>`;
                    wrap.appendChild(div);
                });
            }
            function unlockBadge(key) {
                let unlocked = {};
                try { unlocked = JSON.parse(localStorage.getItem('pyc-faith-badges') || '{}') || {}; } catch (_) {}
                if (!unlocked[key]) {
                    unlocked[key] = true;
                    localStorage.setItem('pyc-faith-badges', JSON.stringify(unlocked));
                    renderBadges();
                }
            }
            renderBadges();

            window.pycShareScore = async function (gameTitle, scoreText) {
                const msg = `I scored ${scoreText} on ${gameTitle} at St. Cecilia CYC Faith Games! Test your Catholic & Bible knowledge: ${window.location.href}`;
                try {
                    await navigator.clipboard.writeText(msg);
                    if (window.pycToast) window.pycToast('success', 'Score copied! Ready to paste in WhatsApp.');
                } catch (_) {}
            };

            function shuffle(arr) {
                const copy = arr.slice();
                for (let i = copy.length - 1; i > 0; i--) {
                    const j = Math.floor(Math.random() * (i + 1));
                    [copy[i], copy[j]] = [copy[j], copy[i]];
                }
                return copy;
            }

            function escapeHtml(str) {
                return String(str || '').replace(/[&<>"']/g, s => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[s]));
            }

            async function submitGameScore(gameType, score, maxScore, accuracy) {
                const guestInput = document.getElementById('pycGameGuestName');
                const payload = {
                    game_type: gameType,
                    score: Math.round(score),
                    max_score: Math.round(maxScore),
                    accuracy: Math.max(0, Math.min(100, Math.round(accuracy))),
                    guest_name: guestInput ? guestInput.value.trim() : null,
                };

                if (!navigator.onLine) {
                    const queue = getOfflineQueue();
                    queue.push(payload);
                    setOfflineQueue(queue);
                    return;
                }

                try {
                    const res = await fetch(SCORE_ENDPOINT, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
                        body: JSON.stringify(payload),
                    });
                    if (!res.ok) {
                        const queue = getOfflineQueue();
                        queue.push(payload);
                        setOfflineQueue(queue);
                        return;
                    }
                    const data = await res.json();
                    if (data && data.leaderboard) renderLeaderboards(data.leaderboard);
                } catch (_) {
                    const queue = getOfflineQueue();
                    queue.push(payload);
                    setOfflineQueue(queue);
                }
            }

            function renderLeaderboards(lb) {
                const mWrap = document.getElementById('pycLeaderboardMembers');
                const sWrap = document.getElementById('pycLeaderboardSocieties');
                if (mWrap && Array.isArray(lb.members) && lb.members.length > 0) {
                    mWrap.innerHTML = '';
                    lb.members.forEach((row, idx) => {
                        const div = document.createElement('div');
                        div.className = 'flex items-center justify-between gap-2 rounded-xl border border-slate-100 bg-slate-50/70 px-3 py-2';
                        div.innerHTML = `<div class="min-w-0"><p class="font-bold text-slate-900 truncate">#${idx + 1} ${escapeHtml(row.player_name)}</p><p class="text-[10px] text-slate-500 truncate">${escapeHtml(row.society_name)} &bull; ${row.games_played} game(s)</p></div><span class="px-2.5 py-0.5 rounded-full bg-[#0F2D59] text-white font-mono font-bold shrink-0">${Number(row.total_points).toLocaleString()} pts</span>`;
                        mWrap.appendChild(div);
                    });
                }
                if (sWrap && Array.isArray(lb.societies) && lb.societies.length > 0) {
                    sWrap.innerHTML = '';
                    lb.societies.forEach((soc, idx) => {
                        const div = document.createElement('div');
                        div.className = 'flex items-center justify-between gap-2 rounded-xl border border-slate-100 bg-slate-50/70 px-3 py-2';
                        div.innerHTML = `<div class="min-w-0"><p class="font-bold text-slate-900 truncate">${idx + 1}. ${escapeHtml(soc.society_name)}</p><p class="text-[10px] text-slate-500">${soc.games_played} round(s)</p></div><span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-900 font-mono font-bold shrink-0">${Number(soc.total_points).toLocaleString()} pts</span>`;
                        sWrap.appendChild(div);
                    });
                }
            }

            window.pycSwitchGameTab = function (tab) {
                if (tab !== 'trivia' && triviaTimer && !triviaPaused && !triviaAnswered) {
                    pycToggleTriviaPause(true);
                }
                document.querySelectorAll('.pyc-game-panel').forEach(p => p.classList.add('hidden'));
                document.getElementById(`pycGamePanel-${tab}`)?.classList.remove('hidden');
                document.querySelectorAll('[data-game-tab]').forEach(btn => {
                    const active = btn.getAttribute('data-game-tab') === tab;
                    btn.className = 'px-3.5 py-2 rounded-lg text-xs font-extrabold cursor-pointer ' +
                        (active ? 'bg-[#0F2D59] text-white' : 'text-slate-600 hover:text-[#0F2D59]');
                });
            };

            // ---------------- GAME 1: TRIVIA ----------------
            let triviaQueue = [], triviaIdx = 0, triviaScore = 0, triviaStreak = 0, triviaCorrectCount = 0;
            let triviaTimer = null, triviaSec = 20, triviaAnswered = false, trivia5050Used = false, triviaPaused = false;
            let currentIndexedOpts = [];

            window.pycResetTriviaToReady = function () {
                if (triviaTimer) clearInterval(triviaTimer);
                triviaTimer = null;
                triviaPaused = false;
                document.getElementById('pycTriviaReady')?.classList.remove('hidden');
                document.getElementById('pycTriviaStage')?.classList.add('hidden');
                document.getElementById('pycTriviaStatus')?.classList.add('hidden');
                document.getElementById('pycTriviaSummary')?.classList.add('hidden');
                document.getElementById('pycTriviaPausedOverlay')?.classList.add('hidden');
                document.getElementById('pycTrivia5050Btn')?.classList.add('hidden');
                document.getElementById('pycTriviaPauseBtn')?.classList.add('hidden');
                const startBtn = document.getElementById('pycTriviaStartBtn');
                if (startBtn) startBtn.textContent = 'Start Quiz';
            };

            function startTriviaCountdown() {
                if (triviaTimer) clearInterval(triviaTimer);
                triviaTimer = setInterval(() => {
                    if (triviaPaused || triviaAnswered) return;
                    triviaSec--;
                    document.getElementById('pycTriviaTimer').textContent = `${triviaSec}s`;
                    updateTriviaTimerBar();
                    if (triviaSec <= 0) {
                        clearInterval(triviaTimer);
                        if (!triviaAnswered) handleTriviaAnswer(null, false, triviaQueue[triviaIdx]?.note || '', currentIndexedOpts, document.getElementById('pycTriviaOptions'), true);
                    }
                }, 1000);
            }

            window.pycToggleTriviaPause = function (forcePause = null) {
                const stage = document.getElementById('pycTriviaStage');
                const overlay = document.getElementById('pycTriviaPausedOverlay');
                const pauseBtn = document.getElementById('pycTriviaPauseBtn');
                if (!triviaQueue.length || document.getElementById('pycTriviaStatus')?.classList.contains('hidden')) return;

                triviaPaused = typeof forcePause === 'boolean' ? forcePause : !triviaPaused;
                if (triviaPaused) {
                    if (triviaTimer) clearInterval(triviaTimer);
                    stage?.classList.add('hidden');
                    overlay?.classList.remove('hidden');
                    if (pauseBtn) pauseBtn.textContent = 'Continue';
                } else {
                    overlay?.classList.add('hidden');
                    stage?.classList.remove('hidden');
                    if (pauseBtn) pauseBtn.textContent = 'Pause';
                    if (!triviaAnswered) startTriviaCountdown();
                }
            };

            window.pycLoadFreshTriviaSet = async function () {
                const cat = document.getElementById('pycTriviaCategory')?.value || 'ALL';
                const lvl = document.getElementById('pycTriviaLevel')?.value || 'ALL';
                try {
                    const res = await fetch(`{{ route('games.trivia-bank') }}?category=${encodeURIComponent(cat)}&level=${encodeURIComponent(lvl)}`);
                    if (res.ok) {
                        const data = await res.json();
                        if (Array.isArray(data.questions) && data.questions.length > 0) {
                            TRIVIA_BANK = data.questions;
                            if (window.pycToast) window.pycToast('success', 'Loaded a fresh question set from the 4,000+ bank!');
                        }
                    }
                } catch (_) {}
                pycStartTrivia();
            };

            window.pycStartTrivia = function () {
                if (triviaTimer) clearInterval(triviaTimer);
                triviaPaused = false;
                const cat = document.getElementById('pycTriviaCategory')?.value || 'ALL';
                const lvl = document.getElementById('pycTriviaLevel')?.value || 'ALL';
                const pool = TRIVIA_BANK.filter((q) => {
                    const catOk = cat === 'ALL' || q.category === cat;
                    const lvlOk = lvl === 'ALL' || (q.level || 'Beginner') === lvl;
                    return catOk && lvlOk;
                });
                triviaQueue = shuffle(pool.length > 0 ? pool : TRIVIA_BANK).slice(0, 8);
                triviaIdx = 0; triviaScore = 0; triviaStreak = 0; triviaCorrectCount = 0; trivia5050Used = false;
                const b50 = document.getElementById('pycTrivia5050Btn');
                if (b50) { b50.disabled = false; b50.classList.remove('opacity-40', 'hidden'); b50.textContent = '50/50 Lifeline'; }
                const pBtn = document.getElementById('pycTriviaPauseBtn');
                if (pBtn) { pBtn.classList.remove('hidden'); pBtn.textContent = 'Pause'; }
                const startBtn = document.getElementById('pycTriviaStartBtn');
                if (startBtn) startBtn.textContent = 'Restart';
                document.getElementById('pycTriviaReady')?.classList.add('hidden');
                document.getElementById('pycTriviaPausedOverlay')?.classList.add('hidden');
                document.getElementById('pycTriviaStage').classList.remove('hidden');
                document.getElementById('pycTriviaStatus').classList.remove('hidden');
                document.getElementById('pycTriviaSummary').classList.add('hidden');
                renderTriviaQuestion();
            };

            window.pycUseTrivia5050 = function () {
                if (trivia5050Used || triviaAnswered) return;
                trivia5050Used = true;
                const b50 = document.getElementById('pycTrivia5050Btn');
                if (b50) { b50.disabled = true; b50.classList.add('opacity-40'); b50.textContent = '50/50 Used'; }
                const optsEl = document.getElementById('pycTriviaOptions');
                const wrongIndices = currentIndexedOpts.map((o, idx) => (!o.isCorrect ? idx : -1)).filter(i => i >= 0);
                shuffle(wrongIndices).slice(0, 2).forEach((idx) => {
                    const btn = optsEl.children[idx];
                    if (btn) {
                        btn.disabled = true;
                        btn.classList.add('opacity-30', 'line-through');
                    }
                });
                playSfx('tap');
            };

            function updateTriviaTimerBar() {
                const bar = document.getElementById('pycTriviaTimerBar');
                if (!bar) return;
                bar.style.width = `${Math.max(0, Math.round((triviaSec / 20) * 100))}%`;
                bar.className = 'h-full transition-all duration-1000 ease-linear ' +
                    (triviaSec <= 5 ? 'bg-rose-500' : (triviaSec <= 10 ? 'bg-amber-500' : 'bg-[#0F2D59]'));
            }

            function renderTriviaQuestion() {
                if (triviaTimer) clearInterval(triviaTimer);
                triviaAnswered = false;
                const q = triviaQueue[triviaIdx];
                if (!q) return;

                const qCard = document.getElementById('pycTriviaQuestionCard');
                if (qCard) { qCard.classList.remove('pyc-anim-pop'); void qCard.offsetWidth; qCard.classList.add('pyc-anim-pop'); }

                document.getElementById('pycTriviaProgress').textContent = `Question ${triviaIdx + 1} of ${triviaQueue.length}`;
                document.getElementById('pycTriviaStreak').textContent = `Streak: ${triviaStreak}`;
                document.getElementById('pycTriviaScoreBadge').textContent = `Score: ${triviaScore}`;
                document.getElementById('pycTriviaCatBadge').textContent = q.category;
                const lvlBadge = document.getElementById('pycTriviaLevelBadge');
                if (lvlBadge) lvlBadge.textContent = q.level || 'Beginner';
                document.getElementById('pycTriviaQuestion').textContent = q.question;
                document.getElementById('pycTriviaFeedback').classList.add('hidden');
                document.getElementById('pycTriviaNextBtn').classList.add('hidden');

                currentIndexedOpts = shuffle(q.options.map((label, origIdx) => ({ label, isCorrect: origIdx === q.answer })));
                const optsEl = document.getElementById('pycTriviaOptions');
                optsEl.innerHTML = '';

                currentIndexedOpts.forEach((opt) => {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'text-left rounded-xl border border-slate-200 bg-white hover:border-[#1E549F] hover:bg-sky-50/60 px-4 py-3 text-xs sm:text-sm font-semibold text-slate-800 cursor-pointer transition';
                    btn.textContent = opt.label;
                    btn.onclick = () => handleTriviaAnswer(btn, opt.isCorrect, q.note, currentIndexedOpts, optsEl);
                    optsEl.appendChild(btn);
                });

                triviaSec = 20;
                document.getElementById('pycTriviaTimer').textContent = `${triviaSec}s`;
                updateTriviaTimerBar();
                startTriviaCountdown();
            }

            function handleTriviaAnswer(clickedBtn, isCorrect, note, indexedOpts, optsEl, timedOut = false) {
                if (triviaAnswered) return;
                triviaAnswered = true;
                if (triviaTimer) clearInterval(triviaTimer);

                Array.from(optsEl.children).forEach((btn, idx) => {
                    btn.disabled = true;
                    btn.classList.remove('cursor-pointer', 'hover:border-[#1E549F]', 'hover:bg-sky-50/60');
                    if (indexedOpts[idx].isCorrect) btn.classList.add('border-emerald-500', 'bg-emerald-50', 'text-emerald-900');
                    else if (btn === clickedBtn) btn.classList.add('border-rose-400', 'bg-rose-50', 'text-rose-900');
                });

                const fb = document.getElementById('pycTriviaFeedback');
                fb.classList.remove('hidden');
                if (isCorrect) {
                    triviaStreak++;
                    triviaCorrectCount++;
                    const lvl = triviaQueue[triviaIdx]?.level || 'Beginner';
                    const levelBonus = lvl === 'Scholar' ? 10 : (lvl === 'Intermediate' ? 5 : 0);
                    const earned = 10 + levelBonus + Math.min(10, (triviaStreak - 1) * 2) + Math.floor(triviaSec / 4);
                    triviaScore += earned;
                    playSfx('correct');
                    fb.className = 'rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-xs text-emerald-900 space-y-1 pyc-anim-pop';
                    fb.innerHTML = `<p class="font-extrabold">Correct! +${earned} pts</p><p>${escapeHtml(note)}</p>`;
                } else {
                    triviaStreak = 0;
                    playSfx('wrong');
                    fb.className = 'rounded-2xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-950 space-y-1 pyc-anim-pop';
                    fb.innerHTML = `<p class="font-extrabold">${timedOut ? 'Time is up!' : 'Not quite!'}</p><p>${escapeHtml(note)}</p>`;
                }

                const scoreBadge = document.getElementById('pycTriviaScoreBadge');
                scoreBadge.textContent = `Score: ${triviaScore}`;
                scoreBadge.classList.remove('pyc-score-bump'); void scoreBadge.offsetWidth; scoreBadge.classList.add('pyc-score-bump');
                document.getElementById('pycTriviaStreak').textContent = `Streak: ${triviaStreak}`;

                const nextBtn = document.getElementById('pycTriviaNextBtn');
                nextBtn.textContent = triviaIdx + 1 >= triviaQueue.length ? 'Finish & View Score' : 'Next Question →';
                nextBtn.classList.remove('hidden');
            }

            window.pycNextTriviaQuestion = function () {
                triviaIdx++;
                if (triviaIdx >= triviaQueue.length) {
                    document.getElementById('pycTriviaStage').classList.add('hidden');
                    document.getElementById('pycTriviaStatus').classList.add('hidden');
                    document.getElementById('pycTriviaPauseBtn')?.classList.add('hidden');
                    document.getElementById('pycTrivia5050Btn')?.classList.add('hidden');
                    document.getElementById('pycTriviaSummary').classList.remove('hidden');
                    const acc = Math.round((triviaCorrectCount / triviaQueue.length) * 100);
                    document.getElementById('pycTriviaFinalScore').textContent = `${triviaScore} Points (${acc}%)`;
                    document.getElementById('pycTriviaFinalNote').textContent = `You answered ${triviaCorrectCount} of ${triviaQueue.length} questions correctly.`;
                    if (acc >= 70) {
                        unlockBadge('trivia_scholar');
                        playSfx('fanfare');
                        if (window.pycLaunchConfetti) window.pycLaunchConfetti('pycGameConfetti', 3800);
                    }
                    submitGameScore('trivia', triviaScore, triviaQueue.length * 25, acc);
                    return;
                }
                renderTriviaQuestion();
            };

            // ---------------- GAME 2: WHO AM I ----------------
            let whoQueue = [], whoIdx = 0, whoClueCount = 1, whoScore = 0, whoCorrect = 0, whoDone = false;

            window.pycStartWhoAmI = function () {
                whoQueue = shuffle(WHO_AM_I_BANK).slice(0, 5);
                whoIdx = 0; whoScore = 0; whoCorrect = 0;
                document.getElementById('pycWhoStage').classList.remove('hidden');
                document.getElementById('pycWhoSummary').classList.add('hidden');
                renderWhoRound();
            };

            function renderWhoRound() {
                whoDone = false; whoClueCount = 1;
                const item = whoQueue[whoIdx];
                document.getElementById('pycWhoScoreBadge').textContent = `Score: ${whoScore}`;
                document.getElementById('pycWhoProgress').textContent = `Round ${whoIdx + 1} of ${whoQueue.length}`;
                document.getElementById('pycWhoFeedback').classList.add('hidden');
                document.getElementById('pycWhoNextBtn').classList.add('hidden');
                document.getElementById('pycWhoClueBtn').classList.remove('hidden');
                renderWhoClues();

                const distractors = shuffle(WHO_AM_I_BANK.filter(x => x.name !== item.name)).slice(0, 3).map(x => x.name);
                const choices = shuffle([item.name, ...distractors]);
                const optsEl = document.getElementById('pycWhoOptions');
                optsEl.innerHTML = '';

                choices.forEach((name) => {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'text-left rounded-xl border border-slate-200 bg-white hover:border-[#1E549F] hover:bg-sky-50/60 px-4 py-3 text-xs sm:text-sm font-bold text-[#0B2545] cursor-pointer transition';
                    btn.textContent = name;
                    btn.onclick = () => {
                        if (whoDone) return;
                        whoDone = true;
                        document.getElementById('pycWhoClueBtn').classList.add('hidden');
                        const ok = name === item.name;
                        const pts = ok ? Math.max(10, 40 - whoClueCount * 10) : 0;
                        if (ok) { whoScore += pts; whoCorrect++; playSfx('correct'); } else { playSfx('wrong'); }
                        const fb = document.getElementById('pycWhoFeedback');
                        fb.classList.remove('hidden');
                        fb.className = ok
                            ? 'rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-xs text-emerald-900 pyc-anim-pop'
                            : 'rounded-2xl border border-rose-200 bg-rose-50 p-4 text-xs text-rose-900 pyc-anim-pop';
                        fb.innerHTML = `<strong>${ok ? `Yes! +${pts} pts` : `It was ${escapeHtml(item.name)}`}</strong> &mdash; ${escapeHtml(item.bio)}`;
                        document.getElementById('pycWhoScoreBadge').textContent = `Score: ${whoScore}`;
                        document.getElementById('pycWhoNextBtn').classList.remove('hidden');
                    };
                    optsEl.appendChild(btn);
                });
            }

            function renderWhoClues() {
                const item = whoQueue[whoIdx];
                const wrap = document.getElementById('pycWhoClues');
                wrap.innerHTML = '';
                for (let i = 0; i < whoClueCount; i++) {
                    const div = document.createElement('div');
                    div.className = 'rounded-xl bg-amber-50/70 border border-amber-200 px-4 py-2.5 text-xs text-slate-800 pyc-anim-pop';
                    div.innerHTML = `<strong class="text-amber-800">Clue ${i + 1}:</strong> ${escapeHtml(item.clues[i])}`;
                    wrap.appendChild(div);
                }
                const pts = Math.max(10, 40 - whoClueCount * 10);
                document.getElementById('pycWhoPointsHint').textContent = `Worth ${pts} pts`;
                if (whoClueCount >= 3) document.getElementById('pycWhoClueBtn').classList.add('hidden');
            }

            window.pycRevealNextClue = function () {
                if (whoDone || whoClueCount >= 3) return;
                whoClueCount++;
                playSfx('tap');
                renderWhoClues();
            };

            window.pycNextWhoRound = function () {
                whoIdx++;
                if (whoIdx >= whoQueue.length) {
                    document.getElementById('pycWhoStage').classList.add('hidden');
                    document.getElementById('pycWhoSummary').classList.remove('hidden');
                    const acc = Math.round((whoCorrect / whoQueue.length) * 100);
                    document.getElementById('pycWhoFinalScore').textContent = `${whoScore} Points (${acc}%)`;
                    if (acc >= 60) {
                        unlockBadge('saint_detective');
                        playSfx('fanfare');
                        if (window.pycLaunchConfetti) window.pycLaunchConfetti('pycGameConfetti', 3500);
                    }
                    submitGameScore('who_am_i', whoScore, whoQueue.length * 30, acc);
                    return;
                }
                renderWhoRound();
            };

            // ---------------- GAME 3: VESTMENTS ----------------
            const VEST_COLORS = [
                { color: 'White / Gold', cls: 'bg-amber-50 border-amber-300 text-amber-900' },
                { color: 'Green', cls: 'bg-emerald-600 border-emerald-700 text-white' },
                { color: 'Violet', cls: 'bg-purple-700 border-purple-800 text-white' },
                { color: 'Red', cls: 'bg-rose-600 border-rose-700 text-white' },
                { color: 'Rose', cls: 'bg-pink-400 border-pink-500 text-white' },
            ];
            let vestQueue = [], vestIdx = 0, vestScore = 0, vestCorrect = 0, vestAnswered = false;

            window.pycStartVestments = function () {
                vestQueue = shuffle(VESTMENT_BANK);
                vestIdx = 0; vestScore = 0; vestCorrect = 0;
                document.getElementById('pycVestStage').classList.remove('hidden');
                document.getElementById('pycVestSummary').classList.add('hidden');
                renderVestment();
            };

            function renderVestment() {
                vestAnswered = false;
                const item = vestQueue[vestIdx];
                document.getElementById('pycVestScoreBadge').textContent = `Score: ${vestScore}`;
                document.getElementById('pycVestProgress').textContent = `Season / Feast ${vestIdx + 1} of ${vestQueue.length}`;
                document.getElementById('pycVestPrompt').textContent = item.prompt;
                document.getElementById('pycVestFeedback').classList.add('hidden');
                document.getElementById('pycVestNextBtn').classList.add('hidden');

                const wrap = document.getElementById('pycVestOptions');
                wrap.innerHTML = '';
                VEST_COLORS.forEach((vc) => {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = `rounded-xl border px-4 py-3 text-xs sm:text-sm font-extrabold cursor-pointer shadow-2xs transition hover:scale-[1.02] ${vc.cls}`;
                    btn.textContent = vc.color;
                    btn.onclick = () => {
                        if (vestAnswered) return;
                        vestAnswered = true;
                        const ok = vc.color === item.color;
                        if (ok) { vestScore += 15; vestCorrect++; playSfx('correct'); } else { playSfx('wrong'); }
                        const fb = document.getElementById('pycVestFeedback');
                        fb.classList.remove('hidden');
                        fb.className = ok
                            ? 'rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-xs text-emerald-900 pyc-anim-pop'
                            : 'rounded-2xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-950 pyc-anim-pop';
                        fb.innerHTML = `<strong>${ok ? 'Correct! +15 pts' : `Answer: ${escapeHtml(item.color)}`}</strong> &mdash; ${escapeHtml(item.note)}`;
                        document.getElementById('pycVestScoreBadge').textContent = `Score: ${vestScore}`;
                        document.getElementById('pycVestNextBtn').classList.remove('hidden');
                    };
                    wrap.appendChild(btn);
                });
            }

            window.pycNextVestment = function () {
                vestIdx++;
                if (vestIdx >= vestQueue.length) {
                    document.getElementById('pycVestStage').classList.add('hidden');
                    document.getElementById('pycVestSummary').classList.remove('hidden');
                    const acc = Math.round((vestCorrect / vestQueue.length) * 100);
                    document.getElementById('pycVestFinalScore').textContent = `${vestScore} Points (${acc}%)`;
                    if (acc >= 70) {
                        unlockBadge('liturgical_server');
                        playSfx('fanfare');
                        if (window.pycLaunchConfetti) window.pycLaunchConfetti('pycGameConfetti', 3500);
                    }
                    submitGameScore('liturgical_match', vestScore, vestQueue.length * 15, acc);
                    return;
                }
                renderVestment();
            };

            // ---------------- GAME 4: ORDER OF MASS / KNOLTA SEQUENCE ----------------
            let massSeqCurrent = null, massPool = [], massPicked = [], massSolved = false;

            window.pycStartMassOrder = function () {
                const selectedId = document.getElementById('pycMassSeqSelect')?.value;
                massSeqCurrent = MASS_SEQUENCES.find(s => s.id === selectedId) || MASS_SEQUENCES[0];
                if (!massSeqCurrent) return;

                massSolved = false;
                massPicked = [];
                massPool = shuffle(massSeqCurrent.steps.map((label, idx) => ({ idx, label })));
                document.getElementById('pycMassSeqTitle').textContent = massSeqCurrent.title;
                document.getElementById('pycMassSeqSubtitle').textContent = massSeqCurrent.subtitle;
                document.getElementById('pycMassFeedback').classList.add('hidden');
                renderMassOrder();
            };

            function renderMassOrder() {
                const poolEl = document.getElementById('pycMassPool');
                const pickedEl = document.getElementById('pycMassPicked');
                poolEl.innerHTML = '';
                pickedEl.innerHTML = '';

                if (massPicked.length === 0) {
                    pickedEl.innerHTML = '<p class="text-xs text-slate-400 p-2">Tap steps on the left in chronological order...</p>';
                } else {
                    massPicked.forEach((item, pos) => {
                        const btn = document.createElement('button');
                        btn.type = 'button';
                        btn.className = 'w-full text-left rounded-xl bg-[#0F2D59] text-white px-3.5 py-2 text-xs font-bold cursor-pointer hover:bg-[#16407B] transition';
                        btn.textContent = `${pos + 1}. ${item.label}`;
                        btn.onclick = () => {
                            if (massSolved) return;
                            massPicked.splice(pos, 1);
                            massPool.push(item);
                            playSfx('tap');
                            renderMassOrder();
                        };
                        pickedEl.appendChild(btn);
                    });
                }

                massPool.forEach((item, pos) => {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'w-full text-left rounded-xl border border-slate-200 bg-white text-slate-800 px-3.5 py-2 text-xs font-semibold cursor-pointer hover:border-[#1E549F] hover:bg-sky-50 transition';
                    btn.textContent = item.label;
                    btn.onclick = () => {
                        if (massSolved) return;
                        massPool.splice(pos, 1);
                        massPicked.push(item);
                        playSfx('tap');
                        renderMassOrder();
                    };
                    poolEl.appendChild(btn);
                });
            }

            window.pycCheckMassOrder = function () {
                if (!massSeqCurrent) return;
                const fb = document.getElementById('pycMassFeedback');
                fb.classList.remove('hidden');

                if (massPicked.length !== massSeqCurrent.steps.length) {
                    fb.className = 'rounded-2xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-900 font-semibold pyc-anim-pop';
                    fb.textContent = `Please place all ${massSeqCurrent.steps.length} steps before checking.`;
                    playSfx('wrong');
                    return;
                }

                let correctPositions = 0;
                massPicked.forEach((item, pos) => { if (item.idx === pos) correctPositions++; });
                const acc = Math.round((correctPositions / massSeqCurrent.steps.length) * 100);

                if (correctPositions === massSeqCurrent.steps.length) {
                    massSolved = true;
                    fb.className = 'rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-xs text-emerald-900 pyc-anim-pop';
                    fb.innerHTML = `<p class="font-extrabold">Perfect Order! +40 pts</p><p class="mt-1">${escapeHtml(massSeqCurrent.note)}</p>`;
                    unlockBadge('liturgical_server');
                    playSfx('fanfare');
                    if (window.pycLaunchConfetti) window.pycLaunchConfetti('pycGameConfetti', 3500);
                    submitGameScore('mass_order', 40, 40, 100);
                } else {
                    fb.className = 'rounded-2xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-950 font-semibold pyc-anim-pop';
                    fb.textContent = `${correctPositions} of ${massSeqCurrent.steps.length} steps are in the exact right position (${acc}%). Tap steps to reorder and try again!`;
                    playSfx('wrong');
                }
            };

            // ---------------- GAME 5: DAILY SCRIPTURE SCRAMBLE ----------------
            const scrambleTargetWords = String(DAILY_VERSE.text || '').trim().split(/\s+/);
            let scramblePool = [], scramblePicked = [], scrambleSolved = false;

            window.pycResetScramble = function () {
                scrambleSolved = false;
                scramblePicked = [];
                scramblePool = shuffle(scrambleTargetWords.map((word, id) => ({ id, word })));
                document.getElementById('pycScrambleFeedback').classList.add('hidden');
                renderScramble();
            };

            function renderScramble() {
                const ansEl = document.getElementById('pycScrambleAnswer');
                const poolEl = document.getElementById('pycScramblePool');
                ansEl.innerHTML = ''; poolEl.innerHTML = '';

                if (scramblePicked.length === 0) {
                    ansEl.innerHTML = '<span class="text-xs text-slate-400">Tap words below to assemble the verse...</span>';
                } else {
                    scramblePicked.forEach((tile, idx) => {
                        const btn = document.createElement('button');
                        btn.type = 'button';
                        btn.className = 'px-3 py-1.5 rounded-lg bg-[#0F2D59] text-white text-xs font-bold cursor-pointer hover:bg-[#16407B]';
                        btn.textContent = tile.word;
                        btn.onclick = () => {
                            if (scrambleSolved) return;
                            scramblePicked.splice(idx, 1);
                            scramblePool.push(tile);
                            playSfx('tap');
                            renderScramble();
                        };
                        ansEl.appendChild(btn);
                    });
                }

                scramblePool.forEach((tile, idx) => {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-slate-800 text-xs font-bold cursor-pointer hover:border-[#1E549F] hover:bg-sky-50';
                    btn.textContent = tile.word;
                    btn.onclick = () => {
                        if (scrambleSolved) return;
                        scramblePool.splice(idx, 1);
                        scramblePicked.push(tile);
                        playSfx('tap');
                        renderScramble();
                    };
                    poolEl.appendChild(btn);
                });
            }

            window.pycCheckScramble = function () {
                const fb = document.getElementById('pycScrambleFeedback');
                fb.classList.remove('hidden');
                const attempt = scramblePicked.map(t => t.word).join(' ').toLowerCase();
                const expected = scrambleTargetWords.join(' ').toLowerCase();

                if (attempt === expected) {
                    scrambleSolved = true;
                    fb.className = 'rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-xs font-semibold text-emerald-900 pyc-anim-pop';
                    fb.textContent = `Amen! You solved today's verse (${DAILY_VERSE.reference})! +25 pts`;
                    unlockBadge('daily_word');
                    playSfx('fanfare');
                    if (window.pycLaunchConfetti) window.pycLaunchConfetti('pycGameConfetti', 3500);
                    submitGameScore('daily_verse', 25, 25, 100);
                } else {
                    fb.className = 'rounded-2xl border border-amber-200 bg-amber-50 p-4 text-xs font-semibold text-amber-900 pyc-anim-pop';
                    fb.textContent = 'Not quite in order yet — tap placed words to return them and try again!';
                    playSfx('wrong');
                }
            };

            pycResetTriviaToReady();
            pycStartWhoAmI();
            pycStartVestments();
            pycStartMassOrder();
            pycResetScramble();

            // ---------------- MULTIPLAYER, PRESENCE & LIVE CHAT ----------------
            const MP_ROUTES = {
                presence: @json(route('games.presence')),
                create: @json(route('games.rooms.create')),
                join: @json(route('games.rooms.join')),
            };

            let mpMyStatus = 'online';
            let mpRoomId = null;
            let mpRoomState = null;
            let mpRoundNumber = 1;
            let mpRoomQuestions = [];
            let mpQIdx = 0;
            let mpScore = 0;
            let mpCorrect = 0;
            let mpFinished = false;
            let mpQAnswered = false;
            let mpRoomPollTimer = null;
            let mpLastChatCount = 0;

            function mpGuestName() {
                return document.getElementById('pycGameGuestName')?.value?.trim() || null;
            }

            async function mpPost(url, payload) {
                const res = await fetch(url, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
                    body: JSON.stringify(payload || {}),
                });
                if (!res.ok) {
                    const err = await res.json().catch(() => ({}));
                    throw new Error(err.message || 'Request failed');
                }
                return res.json();
            }

            async function refreshPresence(explicitStatus = null) {
                try {
                    const data = await mpPost(MP_ROUTES.presence, explicitStatus ? { status: explicitStatus } : {});
                    const online = Array.isArray(data.online_members) ? data.online_members : [];
                    const pill = document.getElementById('pycOnlineCountPill');
                    if (pill) pill.textContent = String(online.length);

                    renderOnlineMembers('pycMpOnlineMembers', online, false);
                    renderOnlineMembers('pycMpRoomOnlineList', online, true);
                    renderOpenRooms(Array.isArray(data.open_rooms) ? data.open_rooms : []);
                    renderManageRooms(Array.isArray(data.manage_rooms) ? data.manage_rooms : []);
                    renderInvites(Array.isArray(data.invites) ? data.invites : []);
                } catch (_) {}
            }

            function renderOnlineMembers(containerId, list, canInvite) {
                const el = document.getElementById(containerId);
                if (!el) return;
                if (list.length === 0) {
                    el.innerHTML = '<p class="text-slate-400">No other members online right now.</p>';
                    return;
                }
                el.innerHTML = '';
                list.forEach((m) => {
                    const card = document.createElement('div');
                    card.className = 'flex items-center justify-between gap-2 rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2';
                    const badge = m.status === 'in_game' ? 'In Quiz' : 'Online';
                    const inviteBtn = (canInvite && mpRoomId)
                        ? `<button type="button" onclick="pycMpInvite(${m.user_id})" class="px-2.5 py-1 rounded-lg bg-[#0F2D59] text-white text-[10px] font-bold hover:bg-[#16407B] cursor-pointer shrink-0">+ Invite</button>`
                        : `<span class="text-[10px] font-bold text-emerald-700">${badge}</span>`;
                    card.innerHTML = `<div class="min-w-0 flex items-center gap-2"><span class="h-2 w-2 rounded-full ${m.status === 'in_game' ? 'bg-amber-500' : 'bg-emerald-500'} shrink-0"></span><div class="min-w-0"><p class="font-bold text-slate-900 truncate">${escapeHtml(m.player_name)}</p><p class="text-[10px] text-slate-500 truncate">${escapeHtml(m.society_name || 'Member')}</p></div></div>${inviteBtn}`;
                    el.appendChild(card);
                });
            }

            function renderOpenRooms(rooms) {
                const el = document.getElementById('pycMpOpenRooms');
                if (!el) return;
                if (rooms.length === 0) {
                    el.innerHTML = '<p class="text-slate-400">No waiting rooms right now.</p>';
                    return;
                }
                el.innerHTML = '';
                rooms.forEach((r) => {
                    const row = document.createElement('div');
                    row.className = 'flex items-center justify-between gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2';
                    row.innerHTML = `<div class="min-w-0"><p class="font-bold text-slate-800 truncate">${escapeHtml(r.title)}</p><p class="text-[10px] text-slate-500">${escapeHtml(r.code)} &bull; ${r.game_mode === 'turn_based' ? 'Turn-Based' : 'Live Race'} &bull; ${r.players_count || 1} player(s)</p></div><button type="button" onclick="pycMpJoinCode('${escapeHtml(r.code)}')" class="px-2.5 py-1 rounded-lg bg-sky-50 border border-sky-200 text-[#0F2D59] font-bold hover:bg-sky-100 cursor-pointer shrink-0">Join</button>`;
                    el.appendChild(row);
                });
            }

            let mpManagedRoomsCache = {};
            function renderManageRooms(rooms) {
                const el = document.getElementById('pycMpManageRooms');
                if (!el) return;
                mpManagedRoomsCache = {};
                if (rooms.length === 0) {
                    el.innerHTML = '<p class="text-slate-400 col-span-full">No rooms created or joined in the last 24 hours.</p>';
                    return;
                }
                el.innerHTML = '';
                rooms.forEach((r) => {
                    mpManagedRoomsCache[r.id] = r;
                    const card = document.createElement('div');
                    card.className = 'flex items-center justify-between gap-2 rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2.5';
                    const statusBadge = r.status === 'active'
                        ? '<span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-900 text-[9px] font-extrabold uppercase">Active</span>'
                        : (r.status === 'finished'
                            ? '<span class="px-1.5 py-0.5 rounded bg-slate-200 text-slate-700 text-[9px] font-extrabold uppercase">Finished</span>'
                            : '<span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-900 text-[9px] font-extrabold uppercase">Waiting</span>');
                    const editBtn = r.can_edit
                        ? `<button type="button" onclick="pycMpEditRoomModal(${r.id})" title="Edit Room" class="p-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 text-slate-700 cursor-pointer" aria-label="Edit Room"><svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg></button>`
                        : '';
                    const delBtn = r.can_delete
                        ? `<button type="button" onclick="pycMpDeleteRoom(${r.id}, '${escapeHtml(r.title)}')" title="Delete Room" class="p-1.5 rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 cursor-pointer" aria-label="Delete Room"><svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg></button>`
                        : '';
                    card.innerHTML = `<div class="min-w-0"><div class="flex items-center gap-1.5">${statusBadge}<p class="font-bold text-slate-900 truncate">${escapeHtml(r.title)}</p></div><p class="text-[10px] text-slate-500 mt-0.5">${escapeHtml(r.code)} &bull; ${r.game_mode === 'turn_based' ? 'Turn-Based' : 'Live'} &bull; ${r.players_count || 1} player(s)</p></div><div class="flex items-center gap-1 shrink-0"><button type="button" onclick="pycMpJoinCode('${escapeHtml(r.code)}')" class="px-2.5 py-1 rounded-lg bg-[#0F2D59] text-white text-[10px] font-bold hover:bg-[#16407B] cursor-pointer">Open</button>${editBtn}${delBtn}</div>`;
                    el.appendChild(card);
                });
            }

            function renderInvites(invites) {
                const box = document.getElementById('pycMpInvitesBox');
                const list = document.getElementById('pycMpInvitesList');
                if (!box || !list) return;
                if (invites.length === 0) {
                    box.classList.add('hidden');
                    return;
                }
                box.classList.remove('hidden');
                list.innerHTML = '';
                invites.forEach((inv) => {
                    const row = document.createElement('div');
                    row.className = 'flex flex-wrap items-center justify-between gap-2 rounded-xl bg-white border border-amber-200 px-3 py-2 text-xs';
                    row.innerHTML = `<span><strong>${escapeHtml(inv.host_name)}</strong> invited you to <strong>${escapeHtml(inv.title)}</strong> (${escapeHtml(inv.code)})</span><button type="button" onclick="pycMpJoinCode('${escapeHtml(inv.code)}')" class="btn-pyc-primary py-1 px-3 text-[11px]">Accept &amp; Join</button>`;
                    list.appendChild(row);
                });
            }

            window.pycToggleOnlineStatus = function () {
                mpMyStatus = mpMyStatus === 'offline' ? 'online' : 'offline';
                const dot = document.getElementById('pycMpStatusDot');
                const txt = document.getElementById('pycMpStatusText');
                const btn = document.getElementById('pycMpStatusToggle');
                if (mpMyStatus === 'offline') {
                    if (dot) dot.className = 'h-2 w-2 rounded-full bg-slate-400';
                    if (txt) txt.textContent = 'Offline';
                    if (btn) btn.className = 'inline-flex items-center gap-1.5 rounded-full bg-slate-100 border border-slate-200 px-3 py-1 text-xs font-extrabold text-slate-600 cursor-pointer transition';
                } else {
                    if (dot) dot.className = 'h-2 w-2 rounded-full bg-emerald-500';
                    if (txt) txt.textContent = 'Online';
                    if (btn) btn.className = 'inline-flex items-center gap-1.5 rounded-full bg-emerald-50 border border-emerald-200 px-3 py-1 text-xs font-extrabold text-emerald-800 cursor-pointer transition';
                }
                refreshPresence(mpMyStatus);
            };

            window.pycMpCreateRoom = async function () {
                try {
                    const data = await mpPost(MP_ROUTES.create, {
                        title: document.getElementById('pycMpRoomTitle')?.value || '',
                        category: document.getElementById('pycMpRoomCategory')?.value || 'ALL',
                        level: document.getElementById('pycMpRoomLevel')?.value || 'ALL',
                        game_mode: document.getElementById('pycMpRoomMode')?.value || 'live',
                        seconds_per_question: Number(document.getElementById('pycMpRoomSeconds')?.value || 20),
                        question_count: Number(document.getElementById('pycMpRoomCount')?.value || 8),
                        guest_name: mpGuestName(),
                    });
                    enterMpRoom(data);
                } catch (e) {
                    if (window.pycToast) window.pycToast('error', e.message);
                }
            };

            window.pycMpJoinByCode = function () {
                const code = document.getElementById('pycMpJoinCode')?.value?.trim();
                if (!code) return;
                pycMpJoinCode(code);
            };

            window.pycMpJoinCode = async function (code) {
                try {
                    const data = await mpPost(MP_ROUTES.join, { code, guest_name: mpGuestName() });
                    enterMpRoom(data);
                } catch (e) {
                    if (window.pycToast) window.pycToast('error', e.message);
                }
            };

            window.pycMpInvite = async function (userId) {
                if (!mpRoomId) return;
                try {
                    await mpPost(`/games/rooms/${mpRoomId}/invite`, { user_id: userId });
                    if (window.pycToast) window.pycToast('success', 'Invitation sent!');
                    pollMpRoom();
                } catch (_) {}
            };

            function enterMpRoom(data) {
                mpRoomId = data.room.id;
                mpRoomState = data;
                mpRoundNumber = Number(data.room.round_number || 1);
                mpRoomQuestions = [];
                mpQIdx = 0; mpScore = 0; mpCorrect = 0; mpFinished = false; mpQAnswered = false; mpLastChatCount = 0;
                document.getElementById('pycMpLobby').classList.add('hidden');
                document.getElementById('pycMpRoomView').classList.remove('hidden');
                document.getElementById('pycMpQuizBox').classList.add('hidden');
                document.getElementById('pycMpFinishedBox').classList.add('hidden');
                document.getElementById('pycMpWaitingBox').classList.remove('hidden');
                document.getElementById('pycMpRulesPanel')?.classList.add('hidden');
                applyMpRoomState(data);
                refreshPresence('in_game');
                if (mpRoomPollTimer) clearInterval(mpRoomPollTimer);
                mpRoomPollTimer = setInterval(pollMpRoom, 2500);
            }

            window.pycMpLeaveRoom = function () {
                mpRoomId = null;
                mpRoomState = null;
                if (mpRoomPollTimer) clearInterval(mpRoomPollTimer);
                document.getElementById('pycMpRoomView').classList.add('hidden');
                document.getElementById('pycMpLobby').classList.remove('hidden');
                refreshPresence(mpMyStatus === 'offline' ? 'offline' : 'online');
            };

            async function pollMpRoom() {
                if (!mpRoomId) return;
                try {
                    const res = await fetch(`/games/rooms/${mpRoomId}/state`);
                    if (res.status === 404) {
                        pycMpLeaveRoom();
                        if (window.pycToast) window.pycToast('info', 'This room was closed or deleted.');
                        refreshPresence();
                        return;
                    }
                    if (!res.ok) return;
                    const data = await res.json();
                    applyMpRoomState(data);
                } catch (_) {}
            }

            function syncRuleEditorValues(r) {
                const panel = document.getElementById('pycMpRulesPanel');
                if (!panel || !panel.classList.contains('hidden')) return;
                const setVal = (id, val) => { const el = document.getElementById(id); if (el) el.value = String(val); };
                setVal('pycMpEditTitle', r.title || '');
                setVal('pycMpEditCategory', r.category || 'ALL');
                setVal('pycMpEditLevel', r.level || 'ALL');
                setVal('pycMpEditMode', r.game_mode || 'live');
                setVal('pycMpEditSeconds', r.seconds_per_question || 20);
                setVal('pycMpEditCount', r.configured_question_count || r.question_count || 8);
            }

            function applyMpRoomState(data) {
                mpRoomState = data;
                const r = data.room;
                const players = data.players || [];
                const isTurnBased = r.game_mode === 'turn_based';
                const modeLabel = isTurnBased ? 'Turn-Based' : 'Live Race';

                document.getElementById('pycMpActiveCode').textContent = r.code;
                document.getElementById('pycMpShareCode').textContent = r.code;
                document.getElementById('pycMpActiveTitle').textContent = r.title;
                document.getElementById('pycMpActiveStatusBadge').textContent = r.status.toUpperCase();

                const ruleBadge = document.getElementById('pycMpActiveRuleBadge');
                if (ruleBadge) {
                    ruleBadge.textContent = `${modeLabel} • ${r.seconds_per_question || 20}s/Q • ${r.question_count || 8} Qs • Round ${r.round_number || 1}`;
                }

                const roleBadge = document.getElementById('pycMpRoleBadge');
                if (roleBadge) {
                    if (r.is_host) {
                        roleBadge.textContent = 'Creator / Host';
                        roleBadge.classList.remove('hidden');
                    } else if (r.is_moderator) {
                        roleBadge.textContent = 'Moderator';
                        roleBadge.classList.remove('hidden');
                    } else {
                        roleBadge.classList.add('hidden');
                    }
                }

                const startBtn = document.getElementById('pycMpStartBtn');
                if (startBtn) startBtn.classList.toggle('hidden', !(r.is_manager && r.status === 'waiting'));
                const restartBtn = document.getElementById('pycMpRestartBtn');
                if (restartBtn) restartBtn.classList.toggle('hidden', !(r.is_manager && r.status !== 'waiting'));
                const newGameBtn = document.getElementById('pycMpNewGameBtn');
                if (newGameBtn) newGameBtn.classList.toggle('hidden', !(r.is_manager && r.status !== 'waiting'));
                const rulesBtn = document.getElementById('pycMpRulesToggleBtn');
                if (rulesBtn) rulesBtn.classList.toggle('hidden', !r.is_manager);
                const deleteBtn = document.getElementById('pycMpDeleteBtn');
                if (deleteBtn) deleteBtn.classList.toggle('hidden', !r.can_delete);
                const saveRulesBtn = document.getElementById('pycMpSaveRulesBtn');
                if (saveRulesBtn) saveRulesBtn.classList.toggle('hidden', true);

                syncRuleEditorValues(r);

                const incomingRound = Number(r.round_number || 1);
                if (incomingRound !== mpRoundNumber) {
                    mpRoundNumber = incomingRound;
                    mpRoomQuestions = Array.isArray(r.questions) ? r.questions : [];
                    mpQIdx = 0;
                    mpScore = 0;
                    mpCorrect = 0;
                    mpFinished = false;
                    mpQAnswered = false;
                    document.getElementById('pycMpFinishedBox').classList.add('hidden');
                    if (r.status === 'active' && mpRoomQuestions.length > 0) {
                        document.getElementById('pycMpWaitingBox').classList.add('hidden');
                        document.getElementById('pycMpQuizBox').classList.remove('hidden');
                        renderMpQuestion();
                    }
                } else if ((r.status === 'active' || r.status === 'finished') && mpRoomQuestions.length === 0 && Array.isArray(r.questions) && r.questions.length > 0) {
                    mpRoomQuestions = r.questions;
                    document.getElementById('pycMpWaitingBox').classList.add('hidden');
                    if (!mpFinished) {
                        document.getElementById('pycMpQuizBox').classList.remove('hidden');
                        renderMpQuestion();
                    }
                }

                if (isTurnBased && r.status === 'active' && mpRoomQuestions.length > 0 && !mpFinished) {
                    const serverIdx = Number(r.current_question_index || 0);
                    if (serverIdx !== mpQIdx) {
                        mpQIdx = serverIdx;
                        renderMpQuestion();
                    } else {
                        updateMpTurnBanner(r, players);
                    }
                } else if (isTurnBased && r.status === 'finished' && !mpFinished) {
                    mpQIdx = mpRoomQuestions.length;
                    renderMpQuestion();
                }

                renderMpRankings(players, r);
                renderMpChat(data.messages || []);
            }

            function updateMpTurnBanner(r, players) {
                const banner = document.getElementById('pycMpTurnBanner');
                if (!banner) return;
                if (r.game_mode !== 'turn_based' || r.status !== 'active') {
                    banner.classList.add('hidden');
                    return;
                }
                const me = players.find((p) => p.is_me);
                const active = players.find((p) => p.player_key === r.current_turn_player_key);
                const isMyTurn = Boolean(me && active && me.player_key === active.player_key);

                banner.classList.remove('hidden');
                if (isMyTurn) {
                    banner.className = 'rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2 text-xs font-extrabold text-emerald-900';
                    banner.textContent = 'Your Turn! Select your answer below.';
                } else {
                    banner.className = 'rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-2 text-xs font-extrabold text-amber-900';
                    banner.textContent = `Turn-Based Mode: Waiting for ${active ? active.player_name : 'next player'} to answer...`;
                }

                const opts = document.querySelectorAll('#pycMpOptions button');
                opts.forEach((btn) => {
                    btn.disabled = !isMyTurn || mpQAnswered;
                    btn.classList.toggle('opacity-50', !isMyTurn);
                    btn.classList.toggle('cursor-not-allowed', !isMyTurn);
                });
            }

            window.pycMpStartMatch = async function () {
                if (!mpRoomId) return;
                try {
                    const data = await mpPost(`/games/rooms/${mpRoomId}/start`, { guest_name: mpGuestName() });
                    applyMpRoomState(data);
                } catch (e) {
                    if (window.pycToast) window.pycToast('error', e.message);
                }
            };

            window.pycMpRestartMatch = async function () {
                if (!mpRoomId) return;
                try {
                    const data = await mpPost(`/games/rooms/${mpRoomId}/restart`, { guest_name: mpGuestName() });
                    applyMpRoomState(data);
                    if (window.pycToast) window.pycToast('success', 'Match restarted!');
                } catch (e) {
                    if (window.pycToast) window.pycToast('error', e.message);
                }
            };

            window.pycMpNewGame = async function (fromRulesPanel = false) {
                if (!mpRoomId) return;
                const payload = { guest_name: mpGuestName() };
                if (fromRulesPanel) {
                    payload.category = document.getElementById('pycMpEditCategory')?.value || 'ALL';
                    payload.level = document.getElementById('pycMpEditLevel')?.value || 'ALL';
                    payload.game_mode = document.getElementById('pycMpEditMode')?.value || 'live';
                    payload.seconds_per_question = Number(document.getElementById('pycMpEditSeconds')?.value || 20);
                    payload.question_count = Number(document.getElementById('pycMpEditCount')?.value || 8);
                }
                try {
                    const data = await mpPost(`/games/rooms/${mpRoomId}/new-game`, payload);
                    document.getElementById('pycMpRulesPanel')?.classList.add('hidden');
                    applyMpRoomState(data);
                    if (window.pycToast) window.pycToast('success', 'New game launched with fresh questions!');
                } catch (e) {
                    if (window.pycToast) window.pycToast('error', e.message);
                }
            };

            window.pycMpToggleRulesPanel = function (force = null) {
                const panel = document.getElementById('pycMpRulesPanel');
                if (!panel) return;
                if (force === false) {
                    panel.classList.add('hidden');
                    return;
                }
                panel.classList.toggle('hidden');
            };

            async function mpSend(method, url, payload) {
                const res = await fetch(url, {
                    method,
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
                    body: payload ? JSON.stringify(payload) : undefined,
                });
                if (!res.ok) {
                    const err = await res.json().catch(() => ({}));
                    throw new Error(err.message || 'Request failed');
                }
                return res.json();
            }

            window.pycMpSaveRoom = async function () {
                if (!mpRoomId) return;
                const title = document.getElementById('pycMpEditTitle')?.value?.trim();
                if (!title) {
                    if (window.pycToast) window.pycToast('error', 'Room title is required.');
                    return;
                }
                const r = mpRoomState?.room || {};
                const payload = { title, guest_name: mpGuestName() };
                if (r.status !== 'active') {
                    payload.category = document.getElementById('pycMpEditCategory')?.value || 'ALL';
                    payload.level = document.getElementById('pycMpEditLevel')?.value || 'ALL';
                    payload.game_mode = document.getElementById('pycMpEditMode')?.value || 'live';
                    payload.seconds_per_question = Number(document.getElementById('pycMpEditSeconds')?.value || 20);
                    payload.question_count = Number(document.getElementById('pycMpEditCount')?.value || 8);
                }
                try {
                    const data = await mpSend('PUT', `/games/rooms/${mpRoomId}`, payload);
                    document.getElementById('pycMpRulesPanel')?.classList.add('hidden');
                    applyMpRoomState(data);
                    if (window.pycToast) window.pycToast('success', 'Room updated!');
                } catch (e) {
                    if (window.pycToast) window.pycToast('error', e.message);
                }
            };

            window.pycMpEditRoomModal = async function (roomId) {
                const r = mpManagedRoomsCache[roomId];
                if (!r) return;
                if (typeof Swal === 'undefined') {
                    pycMpJoinCode(r.code);
                    return;
                }
                const isWaitingOrFinished = r.status !== 'active';
                const { value: formValues } = await Swal.fire({
                    title: 'Edit Quiz Room',
                    html: `
                        <div class="text-left space-y-2.5 text-xs">
                            <label class="block font-bold text-slate-700">Room Title
                                <input id="swalRoomTitle" class="swal2-input !m-0 !mt-1 !w-full !text-xs" value="${escapeHtml(r.title)}" maxlength="100">
                            </label>
                            ${isWaitingOrFinished ? `
                            <div class="grid grid-cols-2 gap-2">
                                <label class="block font-bold text-slate-700">Mode
                                    <select id="swalRoomMode" class="swal2-select !m-0 !mt-1 !w-full !text-xs">
                                        <option value="live" ${r.game_mode === 'live' ? 'selected' : ''}>Live Race</option>
                                        <option value="turn_based" ${r.game_mode === 'turn_based' ? 'selected' : ''}>Turn-Based</option>
                                    </select>
                                </label>
                                <label class="block font-bold text-slate-700">Seconds / Q
                                    <select id="swalRoomSec" class="swal2-select !m-0 !mt-1 !w-full !text-xs">
                                        <option value="15" ${Number(r.seconds_per_question) === 15 ? 'selected' : ''}>15s</option>
                                        <option value="20" ${Number(r.seconds_per_question) === 20 ? 'selected' : ''}>20s</option>
                                        <option value="30" ${Number(r.seconds_per_question) === 30 ? 'selected' : ''}>30s</option>
                                        <option value="45" ${Number(r.seconds_per_question) === 45 ? 'selected' : ''}>45s</option>
                                    </select>
                                </label>
                            </div>` : '<p class="text-[11px] text-amber-700">Match is currently active — only the room title can be changed right now.</p>'}
                        </div>
                    `,
                    focusConfirm: false,
                    showCancelButton: true,
                    confirmButtonText: 'Save Changes',
                    confirmButtonColor: '#0F2D59',
                    preConfirm: () => {
                        const title = document.getElementById('swalRoomTitle')?.value?.trim();
                        if (!title) {
                            Swal.showValidationMessage('Room title cannot be empty');
                            return false;
                        }
                        const out = { title, guest_name: mpGuestName() };
                        if (isWaitingOrFinished) {
                            out.game_mode = document.getElementById('swalRoomMode')?.value || r.game_mode;
                            out.seconds_per_question = Number(document.getElementById('swalRoomSec')?.value || r.seconds_per_question);
                        }
                        return out;
                    },
                });
                if (!formValues) return;
                try {
                    await mpSend('PUT', `/games/rooms/${roomId}`, formValues);
                    if (window.pycToast) window.pycToast('success', 'Room updated!');
                    refreshPresence();
                } catch (e) {
                    if (window.pycToast) window.pycToast('error', e.message);
                }
            };

            window.pycMpDeleteRoom = async function (roomId, roomTitle = 'this room') {
                if (!roomId) return;
                let confirmed = false;
                if (typeof Swal !== 'undefined') {
                    const res = await Swal.fire({
                        icon: 'warning',
                        title: 'Delete Quiz Room?',
                        text: `Are you sure you want to permanently delete "${roomTitle}"? All players will be disconnected.`,
                        showCancelButton: true,
                        confirmButtonText: 'Yes, Delete Room',
                        confirmButtonColor: '#be123c',
                    });
                    confirmed = res.isConfirmed;
                }
                if (!confirmed) return;
                try {
                    await mpSend('DELETE', `/games/rooms/${roomId}`, { guest_name: mpGuestName() });
                    if (mpRoomId === roomId) {
                        pycMpLeaveRoom();
                    }
                    if (window.pycToast) window.pycToast('success', 'Quiz room deleted.');
                    refreshPresence();
                } catch (e) {
                    if (window.pycToast) window.pycToast('error', e.message);
                }
            };

            window.pycMpSaveRules = async function () {
                if (!mpRoomId) return;
                try {
                    const data = await mpPost(`/games/rooms/${mpRoomId}/rules`, {
                        category: document.getElementById('pycMpEditCategory')?.value || 'ALL',
                        level: document.getElementById('pycMpEditLevel')?.value || 'ALL',
                        game_mode: document.getElementById('pycMpEditMode')?.value || 'live',
                        seconds_per_question: Number(document.getElementById('pycMpEditSeconds')?.value || 20),
                        question_count: Number(document.getElementById('pycMpEditCount')?.value || 8),
                        guest_name: mpGuestName(),
                    });
                    document.getElementById('pycMpRulesPanel')?.classList.add('hidden');
                    applyMpRoomState(data);
                    if (window.pycToast) window.pycToast('success', 'Room rules updated!');
                } catch (e) {
                    if (window.pycToast) window.pycToast('error', e.message);
                }
            };

            window.pycMpToggleModerator = async function (playerKey, makeMod) {
                if (!mpRoomId) return;
                try {
                    const data = await mpPost(`/games/rooms/${mpRoomId}/moderator`, {
                        player_key: playerKey,
                        is_moderator: Boolean(makeMod),
                        guest_name: mpGuestName(),
                    });
                    applyMpRoomState(data);
                    if (window.pycToast) window.pycToast('success', makeMod ? 'Moderator assigned!' : 'Moderator removed.');
                } catch (e) {
                    if (window.pycToast) window.pycToast('error', e.message);
                }
            };

            function renderMpQuestion() {
                if (mpQIdx >= mpRoomQuestions.length) {
                    mpFinished = true;
                    document.getElementById('pycMpQuizBox').classList.add('hidden');
                    document.getElementById('pycMpFinishedBox').classList.remove('hidden');
                    const acc = Math.round((mpCorrect / mpRoomQuestions.length) * 100);
                    document.getElementById('pycMpFinalRankText').textContent = `You scored ${mpScore} pts (${acc}%)`;
                    playSfx('fanfare');
                    if (window.pycLaunchConfetti) window.pycLaunchConfetti('pycGameConfetti', 3500);
                    submitGameScore('trivia', mpScore, mpRoomQuestions.length * 15, acc);
                    mpPost(`/games/rooms/${mpRoomId}/progress`, {
                        score: mpScore, current_question: mpRoomQuestions.length, correct_count: mpCorrect, is_finished: true, guest_name: mpGuestName()
                    }).then(applyMpRoomState).catch(() => {});
                    return;
                }

                mpQAnswered = false;
                const q = mpRoomQuestions[mpQIdx];
                document.getElementById('pycMpQProgress').textContent = `Question ${mpQIdx + 1} of ${mpRoomQuestions.length}`;
                document.getElementById('pycMpMyScore').textContent = `My Score: ${mpScore}`;
                document.getElementById('pycMpQuestionText').textContent = q.question;
                document.getElementById('pycMpQFeedback').classList.add('hidden');

                const optsEl = document.getElementById('pycMpOptions');
                optsEl.innerHTML = '';
                q.options.forEach((optLabel, idx) => {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'text-left rounded-xl border border-slate-200 bg-white hover:border-[#1E549F] hover:bg-sky-50 px-3.5 py-2.5 text-xs font-bold text-slate-800 cursor-pointer transition';
                    btn.textContent = optLabel;
                    btn.onclick = () => {
                        if (mpQAnswered) return;
                        mpQAnswered = true;
                        const ok = idx === q.answer;
                        if (ok) { mpScore += 15; mpCorrect++; playSfx('correct'); } else { playSfx('wrong'); }
                        const fb = document.getElementById('pycMpQFeedback');
                        fb.classList.remove('hidden');
                        fb.className = ok
                            ? 'rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-xs text-emerald-900 font-semibold'
                            : 'rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs text-rose-900 font-semibold';
                        fb.textContent = ok ? 'Correct! +15 pts' : `Answer: ${q.options[q.answer]}`;

                        mpQIdx++;
                        mpPost(`/games/rooms/${mpRoomId}/progress`, {
                            score: mpScore, current_question: mpQIdx, correct_count: mpCorrect, is_finished: false, guest_name: mpGuestName()
                        }).then(applyMpRoomState).catch((err) => {
                            if (window.pycToast && err?.message) window.pycToast('error', err.message);
                        });

                        if (mpRoomState?.room?.game_mode !== 'turn_based') {
                            setTimeout(renderMpQuestion, 1100);
                        }
                    };
                    optsEl.appendChild(btn);
                });

                if (mpRoomState?.room) {
                    updateMpTurnBanner(mpRoomState.room, mpRoomState.players || []);
                }
            }

            function renderMpRankings(players, room = null) {
                const el = document.getElementById('pycMpRankings');
                if (!el) return;
                el.innerHTML = '';
                const isHostViewer = Boolean(room?.is_host);
                const isTurnBased = room?.game_mode === 'turn_based' && room?.status === 'active';
                players.forEach((p) => {
                    const div = document.createElement('div');
                    div.className = `flex items-center justify-between gap-2 rounded-xl border px-3 py-2 ${p.is_me ? 'border-[#1E549F] bg-sky-50/70' : 'border-slate-100 bg-slate-50/70'}`;
                    const hostBadge = p.is_host ? '<span class="ml-1 px-1.5 py-0.5 rounded bg-amber-100 text-amber-900 text-[9px] font-extrabold uppercase">Host</span>' : '';
                    const modBadge = (!p.is_host && p.is_moderator) ? '<span class="ml-1 px-1.5 py-0.5 rounded bg-indigo-100 text-indigo-900 text-[9px] font-extrabold uppercase">Mod</span>' : '';
                    const turnBadge = (isTurnBased && room?.current_turn_player_key === p.player_key) ? '<span class="ml-1 px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-900 text-[9px] font-extrabold uppercase">Turn</span>' : '';
                    const modBtn = (isHostViewer && !p.is_host)
                        ? `<button type="button" onclick="pycMpToggleModerator('${escapeHtml(p.player_key)}', ${p.is_moderator ? 'false' : 'true'})" class="px-2 py-0.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 text-[10px] font-bold text-slate-700 cursor-pointer shrink-0">${p.is_moderator ? 'Remove Mod' : 'Make Mod'}</button>`
                        : '';
                    div.innerHTML = `<div class="min-w-0"><p class="font-bold text-slate-900 truncate">#${p.rank} ${escapeHtml(p.player_name)} ${p.is_me ? '(You)' : ''}${hostBadge}${modBadge}${turnBadge}</p><p class="text-[10px] text-slate-500">${escapeHtml(p.society_name)} &bull; ${p.is_finished ? 'Finished' : `Q${p.current_question}`}</p></div><div class="flex items-center gap-1.5 shrink-0">${modBtn}<span class="px-2.5 py-0.5 rounded-full bg-[#0F2D59] text-white font-mono font-bold">${p.score} pts</span></div>`;
                    el.appendChild(div);
                });
            }

            let mpChatMessagesCache = [];
            let mpReplyTo = null;
            let mpThreadRootId = null;
            let mpActivePinnedId = null;
            const MP_EMOJIS = ['🙏', '❤️', '🔥', '👏', '😂', '✝️'];

            function renderMpMessageReactions(m) {
                const existing = m.reactions || {};
                const activePills = Object.entries(existing).map(([emoji, info]) => {
                    const cls = info.reacted
                        ? 'border-[#1E549F] bg-sky-100 text-[#0F2D59]'
                        : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-100';
                    return `<button type="button" onclick="pycMpReact(${m.id}, '${emoji}')" class="inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-[10px] font-bold cursor-pointer transition ${cls}"><span>${emoji}</span><span>${info.count}</span></button>`;
                }).join('');

                const quickReact = MP_EMOJIS.map((emoji) =>
                    `<button type="button" onclick="pycMpReact(${m.id}, '${emoji}')" title="React ${emoji}" class="opacity-60 hover:opacity-100 hover:scale-110 transition cursor-pointer text-xs">${emoji}</button>`
                ).join('');

                return { activePills, quickReact };
            }

            function renderMpChat(messages) {
                mpChatMessagesCache = messages || [];
                const el = document.getElementById('pycMpChatMessages');
                if (!el) return;
                const isManager = Boolean(mpRoomState?.room?.is_manager);

                const pinned = mpChatMessagesCache.find((m) => m.is_pinned);
                const pinnedBanner = document.getElementById('pycMpPinnedBanner');
                const pinnedText = document.getElementById('pycMpPinnedText');
                const unpinBtn = document.getElementById('pycMpUnpinBtn');
                if (pinnedBanner && pinnedText) {
                    if (pinned) {
                        mpActivePinnedId = pinned.id;
                        pinnedText.textContent = `${pinned.sender_name}: ${pinned.body}`;
                        pinnedBanner.classList.remove('hidden');
                        if (unpinBtn) unpinBtn.classList.toggle('hidden', !isManager);
                    } else {
                        mpActivePinnedId = null;
                        pinnedBanner.classList.add('hidden');
                    }
                }

                const shouldScroll = mpChatMessagesCache.length !== mpLastChatCount;
                mpLastChatCount = mpChatMessagesCache.length;
                el.innerHTML = '';
                mpChatMessagesCache.forEach((m) => {
                    const div = document.createElement('div');
                    if (m.is_system) {
                        div.className = 'text-center text-[10px] font-semibold text-slate-400 py-0.5';
                        div.textContent = m.body;
                    } else {
                        div.className = `rounded-xl border px-3 py-2 space-y-1.5 ${m.is_pinned ? 'border-amber-300 bg-amber-50/40' : (m.is_mine ? 'border-sky-200 bg-sky-50/50' : 'border-slate-100 bg-slate-50')}`;
                        const quoteHtml = m.reply_to
                            ? `<div class="rounded-lg border-l-2 border-[#1E549F] bg-white/80 px-2 py-1 text-[10px] text-slate-500 truncate"><span class="font-bold text-[#0F2D59]">${escapeHtml(m.reply_to.sender_name)}:</span> ${escapeHtml(m.reply_to.body)}</div>`
                            : '';
                        const { activePills, quickReact } = renderMpMessageReactions(m);
                        const threadLabel = m.replies_count > 0 ? `Thread (${m.replies_count})` : 'Thread';
                        const pinAction = isManager
                            ? `<button type="button" onclick="pycMpPin(${m.id})" class="text-[10px] font-bold text-amber-700 hover:underline cursor-pointer">${m.is_pinned ? 'Unpin' : 'Pin'}</button>`
                            : '';
                        const delAction = (m.is_mine || isManager)
                            ? `<button type="button" onclick="pycMpDeleteChat(${m.id})" class="text-[10px] font-bold text-rose-600 hover:underline cursor-pointer">Delete</button>`
                            : '';

                        div.innerHTML = `
                            ${quoteHtml}
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-bold text-[#0F2D59]">${escapeHtml(m.sender_name)} ${m.is_pinned ? '<span class="ml-1 text-[9px] font-extrabold uppercase text-amber-700">Pinned</span>' : ''}</span>
                                <span class="text-[10px] text-slate-400">${escapeHtml(m.time)}</span>
                            </div>
                            <p class="text-slate-700 break-words">${escapeHtml(m.body)}</p>
                            ${activePills ? `<div class="flex flex-wrap gap-1 pt-0.5">${activePills}</div>` : ''}
                            <div class="flex flex-wrap items-center justify-between gap-2 pt-1 border-t border-slate-200/50">
                                <div class="flex items-center gap-1.5">${quickReact}</div>
                                <div class="flex items-center gap-2.5">
                                    <button type="button" onclick="pycMpStartReply(${m.id})" class="text-[10px] font-bold text-[#1E549F] hover:underline cursor-pointer">Reply</button>
                                    <button type="button" onclick="pycMpOpenThread(${m.id})" class="text-[10px] font-bold text-slate-600 hover:text-[#0F2D59] hover:underline cursor-pointer">${threadLabel}</button>
                                    ${pinAction}
                                    ${delAction}
                                </div>
                            </div>
                        `;
                    }
                    el.appendChild(div);
                });
                if (shouldScroll) el.scrollTop = el.scrollHeight;

                if (mpThreadRootId) {
                    renderMpThreadView(mpThreadRootId);
                }
            }

            window.pycMpStartReply = function (msgId) {
                const m = mpChatMessagesCache.find((x) => x.id === msgId);
                if (!m) return;
                mpReplyTo = m;
                const bar = document.getElementById('pycMpReplyBar');
                const txt = document.getElementById('pycMpReplyBarText');
                if (bar && txt) {
                    txt.textContent = `Replying to ${m.sender_name}: ${m.body}`;
                    bar.classList.remove('hidden');
                }
                document.getElementById('pycMpChatInput')?.focus();
            };

            window.pycMpCancelReply = function () {
                mpReplyTo = null;
                document.getElementById('pycMpReplyBar')?.classList.add('hidden');
            };

            window.pycMpOpenThread = function (rootId) {
                mpThreadRootId = rootId;
                document.getElementById('pycMpThreadPanel')?.classList.remove('hidden');
                renderMpThreadView(rootId);
            };

            window.pycMpCloseThread = function () {
                mpThreadRootId = null;
                document.getElementById('pycMpThreadPanel')?.classList.add('hidden');
            };

            function renderMpThreadView(rootId) {
                const parent = mpChatMessagesCache.find((x) => x.id === rootId);
                const parentEl = document.getElementById('pycMpThreadParent');
                const repliesEl = document.getElementById('pycMpThreadReplies');
                if (!parent || !parentEl || !repliesEl) return;

                parentEl.innerHTML = `<div class="flex items-center justify-between"><span class="font-bold text-[#0F2D59]">${escapeHtml(parent.sender_name)}</span><span class="text-[10px] text-slate-400">${escapeHtml(parent.time)}</span></div><p class="mt-1 text-slate-800">${escapeHtml(parent.body)}</p>`;

                const replies = mpChatMessagesCache.filter((x) => x.parent_id === rootId);
                if (replies.length === 0) {
                    repliesEl.innerHTML = '<p class="text-center text-slate-400 py-4">No replies in this thread yet. Start the discussion below!</p>';
                    return;
                }
                repliesEl.innerHTML = '';
                replies.forEach((r) => {
                    const item = document.createElement('div');
                    item.className = 'rounded-xl border border-slate-100 bg-slate-50 px-3 py-2 space-y-1';
                    const { activePills } = renderMpMessageReactions(r);
                    item.innerHTML = `<div class="flex items-center justify-between"><span class="font-bold text-[#0F2D59]">${escapeHtml(r.sender_name)}</span><span class="text-[10px] text-slate-400">${escapeHtml(r.time)}</span></div><p class="text-slate-700">${escapeHtml(r.body)}</p>${activePills ? `<div class="flex flex-wrap gap-1">${activePills}</div>` : ''}`;
                    repliesEl.appendChild(item);
                });
                repliesEl.scrollTop = repliesEl.scrollHeight;
            }

            window.pycMpSendThreadReply = async function (e) {
                e.preventDefault();
                if (!mpRoomId || !mpThreadRootId) return;
                const input = document.getElementById('pycMpThreadInput');
                const body = input?.value?.trim();
                if (!body) return;
                input.value = '';
                try {
                    const data = await mpPost(`/games/rooms/${mpRoomId}/chat`, {
                        body,
                        parent_id: mpThreadRootId,
                        guest_name: mpGuestName(),
                    });
                    applyMpRoomState(data);
                } catch (err) {
                    if (window.pycToast && err?.message) window.pycToast('error', err.message);
                }
            };

            window.pycMpReact = async function (msgId, emoji) {
                if (!mpRoomId) return;
                try {
                    const data = await mpPost(`/games/rooms/${mpRoomId}/chat/${msgId}/react`, {
                        emoji,
                        guest_name: mpGuestName(),
                    });
                    applyMpRoomState(data);
                } catch (_) {}
            };

            window.pycMpPin = async function (msgId) {
                if (!mpRoomId) return;
                try {
                    const data = await mpPost(`/games/rooms/${mpRoomId}/chat/${msgId}/pin`, {
                        guest_name: mpGuestName(),
                    });
                    applyMpRoomState(data);
                } catch (err) {
                    if (window.pycToast && err?.message) window.pycToast('error', err.message);
                }
            };

            window.pycMpUnpinActive = function () {
                if (mpActivePinnedId) pycMpPin(mpActivePinnedId);
            };

            window.pycMpDeleteChat = async function (msgId) {
                if (!mpRoomId) return;
                try {
                    const data = await mpSend('DELETE', `/games/rooms/${mpRoomId}/chat/${msgId}`, {
                        guest_name: mpGuestName(),
                    });
                    if (mpThreadRootId === msgId) pycMpCloseThread();
                    applyMpRoomState(data);
                } catch (err) {
                    if (window.pycToast && err?.message) window.pycToast('error', err.message);
                }
            };

            window.pycMpSendChat = async function (e) {
                e.preventDefault();
                if (!mpRoomId) return;
                const input = document.getElementById('pycMpChatInput');
                const body = input?.value?.trim();
                if (!body) return;
                input.value = '';
                const payload = { body, guest_name: mpGuestName() };
                if (mpReplyTo?.id) payload.parent_id = mpReplyTo.id;
                pycMpCancelReply();
                try {
                    const data = await mpPost(`/games/rooms/${mpRoomId}/chat`, payload);
                    applyMpRoomState(data);
                } catch (err) {
                    if (window.pycToast && err?.message) window.pycToast('error', err.message);
                }
            };

            window.pycMpSendQuickChat = async function (text) {
                if (!mpRoomId) return;
                try {
                    const data = await mpPost(`/games/rooms/${mpRoomId}/chat`, { body: text, guest_name: mpGuestName() });
                    applyMpRoomState(data);
                } catch (_) {}
            };

            refreshPresence();
            setInterval(() => refreshPresence(), 12000);

            const urlParams = new URLSearchParams(window.location.search);
            const initTab = urlParams.get('tab');
            const initJoin = urlParams.get('join');
            if (initTab) {
                pycSwitchGameTab(initTab);
            }
            if (initJoin) {
                pycSwitchGameTab('multiplayer');
                pycMpJoinCode(initJoin);
            }
        })();
    </script>
    <x-pyc-faith-chatbot />
    <x-pyc-rosary-loader overlay />
</body>
</html>
