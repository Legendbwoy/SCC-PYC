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
                    <p class="text-[10px] font-extrabold uppercase tracking-wider text-[#F5C542] leading-none">CYC Fellowship</p>
                    <p class="text-sm font-extrabold text-white truncate">Faith Arena</p>
                </div>
            </div>

            <div class="flex items-center gap-2 sm:gap-5 shrink-0">
                <a href="{{ route('home') }}" class="hidden md:inline text-xs font-semibold text-sky-100 hover:text-[#F5C542] transition">&larr; Home</a>
                <a href="{{ route('readings') }}" class="hidden md:inline text-xs font-semibold text-sky-100 hover:text-[#F5C542] transition">Daily Readings</a>
                <a href="{{ route('prayers') }}" class="hidden md:inline text-xs font-semibold text-sky-100 hover:text-[#F5C542] transition">Prayers &amp; Rosary</a>
                <a href="{{ route('books') }}" class="hidden md:inline text-xs font-semibold text-sky-100 hover:text-[#F5C542] transition">Catholic Books</a>
                <a href="{{ route('gallery') }}" class="hidden md:inline text-xs font-semibold text-sky-100 hover:text-[#F5C542] transition">Gallery</a>
                <button type="button" id="pycSfxToggleBtn" onclick="pycToggleSfx()"
                        class="pyc-tap inline-flex items-center gap-1 rounded-full bg-white/10 hover:bg-white/20 border border-white/15 px-2.5 sm:px-3 py-1.5 text-[11px] font-bold text-sky-100 cursor-pointer transition"
                        title="Toggle Game Sound Effects">
                    <span id="pycSfxLabel">Sound: On</span>
                </button>
                @auth
                    <a href="{{ route('dashboard') }}" class="pyc-tap btn-pyc-gold px-3 sm:px-5 py-1.5 sm:py-2 text-[11px] sm:text-xs whitespace-nowrap">Portal</a>
                @else
                    <a href="{{ route('login') }}" class="pyc-tap btn-pyc-gold px-3 sm:px-5 py-1.5 sm:py-2 text-[11px] sm:text-xs whitespace-nowrap">Sign In</a>
                @endauth
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-[1440px] px-3 sm:px-6 lg:px-8 pt-3 pb-24 sm:py-8 space-y-4 sm:space-y-6">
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
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-3 sm:gap-4">
            <div class="hidden sm:block">
                <span class="text-xs font-bold uppercase tracking-wider text-[#1E549F]">Catholic Youth Fellowship &amp; Formation</span>
                <h1 class="mt-1 text-2xl sm:text-3xl font-extrabold text-[#0B2545]">Faith Games &amp; Quizzes</h1>
                <p class="mt-1 text-sm text-slate-600">
                    Test your knowledge of Scripture, Saints, the Mass, and Liturgical Colors.
                    @auth
                        Playing as <strong class="text-[#0B2545]">{{ auth()->user()->name }}</strong>@if($userSociety) ({{ $userSociety }})@endif &mdash; scores count toward the church leaderboard!
                    @else
                        Open to everyone &mdash; sign in to save points for your Youth Society!
                    @endauth
                </p>
            </div>

            <!-- Mobile View Segmented Switcher (Play vs Leaderboard) -->
            <div class="lg:hidden grid grid-cols-2 rounded-2xl bg-slate-200/80 p-1 text-xs font-extrabold">
                <button type="button" id="pycMobSegPlay" onclick="pycSwitchMobileGamesView('play')" class="pyc-tap py-2 rounded-xl bg-[#0F2D59] text-white shadow-xs cursor-pointer">
                    Play Games
                </button>
                <button type="button" id="pycMobSegBoard" onclick="pycSwitchMobileGamesView('board')" class="pyc-tap py-2 rounded-xl text-slate-600 cursor-pointer">
                    Leaderboard &amp; Badges
                </button>
            </div>

            <div id="pycGameModeTabsBar" class="flex flex-nowrap lg:flex-wrap overflow-x-auto no-scrollbar rounded-2xl bg-white p-1 border border-slate-200 shadow-xs gap-1">
                <button type="button" data-game-tab="trivia" onclick="pycSwitchGameTab('trivia')" class="pyc-tap shrink-0 whitespace-nowrap px-3.5 py-2 rounded-xl text-xs font-extrabold cursor-pointer bg-[#0F2D59] text-white">Bible Trivia</button>
                <button type="button" data-game-tab="whoami" onclick="pycSwitchGameTab('whoami')" class="pyc-tap shrink-0 whitespace-nowrap px-3.5 py-2 rounded-xl text-xs font-extrabold cursor-pointer text-slate-600 hover:text-[#0F2D59]">Who Am I?</button>
                <button type="button" data-game-tab="vestments" onclick="pycSwitchGameTab('vestments')" class="pyc-tap shrink-0 whitespace-nowrap px-3.5 py-2 rounded-xl text-xs font-extrabold cursor-pointer text-slate-600 hover:text-[#0F2D59]">Vestments</button>
                <button type="button" data-game-tab="massorder" onclick="pycSwitchGameTab('massorder')" class="pyc-tap shrink-0 whitespace-nowrap px-3.5 py-2 rounded-xl text-xs font-extrabold cursor-pointer text-slate-600 hover:text-[#0F2D59]">Order of Mass</button>
                <button type="button" data-game-tab="scramble" onclick="pycSwitchGameTab('scramble')" class="pyc-tap shrink-0 whitespace-nowrap px-3.5 py-2 rounded-xl text-xs font-extrabold cursor-pointer text-slate-600 hover:text-[#0F2D59]">Daily Verse</button>
                <button type="button" data-game-tab="multiplayer" onclick="pycSwitchGameTab('multiplayer')" class="pyc-tap shrink-0 whitespace-nowrap inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-extrabold cursor-pointer text-slate-600 hover:text-[#0F2D59]">
                    <span>Multiplayer</span>
                    <span id="pycOnlineCountPill" class="px-1.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-extrabold">0</span>
                </button>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <!-- MAIN GAME STAGE -->
            <div id="pycGamesPlayStage" class="lg:col-span-8 space-y-4 sm:space-y-6">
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

                    <div id="pycTriviaSummary" class="hidden rounded-2xl bg-gradient-to-br from-[#0B2545] to-[#16407B] text-white p-6 space-y-5 pyc-anim-pop">
                        <div class="text-center space-y-3">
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

                        <!-- Post-Quiz Answer Review -->
                        <div class="rounded-2xl bg-white/95 text-slate-800 p-4 sm:p-5 space-y-3 text-left">
                            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 pb-2.5">
                                <div>
                                    <h4 class="text-sm font-extrabold text-[#0B2545]">Quiz Answer Review</h4>
                                    <p id="pycTriviaReviewStats" class="text-[11px] text-slate-500"></p>
                                </div>
                                <div class="flex items-center gap-1.5 text-[11px] font-bold">
                                    <button type="button" data-review-filter="all" onclick="pycRenderTriviaReview('all')"
                                            class="pyc-review-filter px-3 py-1 rounded-full bg-[#0F2D59] text-white cursor-pointer">
                                        All
                                    </button>
                                    <button type="button" data-review-filter="wrong" onclick="pycRenderTriviaReview('wrong')"
                                            class="pyc-review-filter px-3 py-1 rounded-full bg-slate-100 text-slate-700 hover:bg-slate-200 cursor-pointer">
                                        Wrong Only
                                    </button>
                                </div>
                            </div>
                            <div id="pycTriviaReviewList" class="space-y-2.5 max-h-96 overflow-y-auto pr-1"></div>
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

                    <div id="pycScrambleCompletedBox" class="{{ !empty($dailyVerseCompletedToday) ? '' : 'hidden' }} rounded-2xl border border-emerald-200 bg-emerald-50/80 p-6 text-center space-y-2.5">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-100 text-emerald-800 text-[11px] font-extrabold uppercase">
                            &#10003; Completed for Today
                        </span>
                        <p class="text-sm sm:text-base font-serif font-bold text-[#0B2545] leading-relaxed">&ldquo;{{ $dailyVerse['text'] }}&rdquo;</p>
                        <p class="text-xs font-extrabold text-[#1E549F]">&mdash; {{ $dailyVerse['reference'] }}</p>
                        <p class="text-[11px] text-slate-500 pt-1">You have completed today&apos;s Daily Word. Come back tomorrow for a new Scripture challenge!</p>
                    </div>

                    <div id="pycScrambleActiveBox" class="{{ !empty($dailyVerseCompletedToday) ? 'hidden' : '' }} space-y-4">
                        <p class="text-xs text-slate-600">Tap the scrambled words below to assemble today&apos;s Bible verse in line with its meaning:</p>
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
                                <span class="text-[11px] text-slate-400">Tap + Invite anytime (auto-creates room if needed)</span>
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
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <button type="button" id="pycMpStartBtn" onclick="pycMpStartMatch()" title="Start Match" aria-label="Start Match" class="hidden btn-pyc-primary py-1.5 px-3 text-xs inline-flex items-center gap-1.5">
                                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M5.25 5.653c0-.856.917-1.398 1.667-.986l11.54 6.347a1.125 1.125 0 0 1 0 1.972l-11.54 6.347a1.125 1.125 0 0 1-1.667-.986V5.653Z"/></svg>
                                        <span>Start</span>
                                    </button>
                                    <button type="button" id="pycMpRestartBtn" onclick="pycMpRestartMatch()" title="Restart Match" aria-label="Restart Match" class="hidden btn-pyc-outline p-2 text-xs">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99"/></svg>
                                    </button>
                                    <button type="button" id="pycMpNewGameBtn" onclick="pycMpNewGame()" title="New Game (Fresh Questions)" aria-label="New Game" class="hidden btn-pyc-primary p-2 text-xs">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09ZM18.259 8.715 18 9.75l-.259-1.035a3.375 3.375 0 0 0-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 0 0 2.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 0 0 2.456 2.456L21.75 6l-1.035.259a3.375 3.375 0 0 0-2.456 2.456Z"/></svg>
                                    </button>
                                    <button type="button" id="pycMpRulesToggleBtn" onclick="pycMpToggleRulesPanel()" title="Edit Room & Rules" aria-label="Edit Room & Rules" class="hidden btn-pyc-outline p-2 text-xs">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 1 1-3 0m3 0a1.5 1.5 0 1 0-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m-9.75 0h9.75"/></svg>
                                    </button>
                                    <button type="button" id="pycMpDeleteBtn" onclick="pycMpDeleteRoom(mpRoomId, document.getElementById('pycMpActiveTitle')?.textContent || 'this room')" title="Delete Room" aria-label="Delete Room" class="hidden rounded-xl border border-rose-200 bg-rose-50 p-2 text-rose-700 hover:bg-rose-100 cursor-pointer transition">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0"/></svg>
                                    </button>
                                    <button type="button" id="pycMpHeaderChatToggle" onclick="pycMpToggleChatCollapse()" title="Toggle Room Chat" aria-label="Toggle Room Chat" class="btn-pyc-outline p-2 text-xs relative">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8.625 9.75a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375m-13.5 3.01c0 1.6 1.123 2.994 2.707 3.227 1.087.16 2.185.283 3.293.369V21l4.184-4.183a1.14 1.14 0 0 1 .778-.332 48.294 48.294 0 0 0 5.83-.498c1.585-.233 2.708-1.626 2.708-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0 0 12 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018Z"/></svg>
                                        <span id="pycMpUnreadBadge" class="hidden absolute -top-1 -right-1 px-1.5 py-0.5 rounded-full bg-rose-600 text-white text-[9px] font-extrabold leading-none">0</span>
                                    </button>
                                    <button type="button" onclick="pycMpLeaveRoom()" title="Leave Room" aria-label="Leave Room" class="btn-pyc-outline p-2 text-xs text-slate-600">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9"/></svg>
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
                            <div id="pycMpStageCol" class="xl:col-span-7 space-y-4">
                                <div id="pycMpWaitingBox" class="pyc-card p-6 space-y-4">
                                    <p class="text-xs text-slate-600">
                                        Waiting for the host to start the match. Invite online members below or share room code <strong id="pycMpShareCode" class="font-mono text-[#0F2D59]"></strong>!
                                    </p>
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

                                <!-- Always-Accessible Invite Online Members Card -->
                                <details open class="pyc-card p-4">
                                    <summary class="cursor-pointer text-[11px] font-extrabold uppercase tracking-wider text-emerald-700">
                                        Invite Online Members to This Room
                                    </summary>
                                    <div id="pycMpRoomOnlineList" class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs"></div>
                                </details>

                                <!-- Live Match Rankings -->
                                <div class="pyc-card p-5 space-y-3">
                                    <h3 class="text-sm font-extrabold text-[#0B2545]">Live Match Rankings</h3>
                                    <div id="pycMpRankings" class="space-y-2 text-xs"></div>
                                </div>
                            </div>

                            <!-- Live In-Game Chat -->
                            <div id="pycMpChatCol" class="xl:col-span-5 pyc-card p-4 flex flex-col h-[520px] relative overflow-hidden">
                                <div class="pb-3 border-b border-slate-100 flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-2">
                                        <h3 class="text-sm font-extrabold text-[#0B2545]">Room Chat</h3>
                                        <span class="text-[10px] font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-full">Live</span>
                                    </div>
                                    <div class="flex items-center gap-1.5">
                                        <button type="button" id="pycMpFullChatBtn" onclick="pycMpToggleFullChat()" class="p-1.5 rounded-lg border border-slate-200 bg-slate-50 hover:bg-sky-50 text-[#0F2D59] cursor-pointer" title="Expand to Full Page Chat" aria-label="Full Page Chat">
                                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 3.75v4.5m0-4.5h4.5m-4.5 0L9 9M3.75 20.25v-4.5m0 4.5h4.5m-4.5 0L9 15M20.25 3.75h-4.5m4.5 0v4.5m0-4.5L15 9m5.25 11.25h-4.5m4.5 0v-4.5m0 4.5L15 15"/></svg>
                                        </button>
                                        <button type="button" onclick="pycMpToggleChatCollapse(true)" class="p-1.5 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-600 cursor-pointer" title="Hide Chat" aria-label="Hide Chat">
                                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14"/></svg>
                                        </button>
                                    </div>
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
                                <div class="relative">
                                    <div id="pycMpMentionMenu" class="hidden absolute bottom-full left-0 right-0 mb-1.5 max-h-40 overflow-y-auto rounded-xl border border-slate-200 bg-white shadow-lg p-1 z-30 text-xs"></div>
                                    <form method="POST" data-no-auto-filter data-no-loading onsubmit="pycMpSendChat(event)" class="flex items-center gap-2 pt-1">
                                        <input type="text" id="pycMpChatInput" maxlength="300" placeholder="Type a message or @mention..." class="pyc-input py-1.5 text-xs flex-1" autocomplete="off">
                                        <button type="submit" class="btn-pyc-primary py-1.5 px-3.5 text-xs">Send</button>
                                    </form>
                                </div>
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
            <aside id="pycGamesBoardStage" class="hidden lg:block lg:col-span-4 space-y-5">
                <div class="pyc-card border-t-[3px] border-t-emerald-500 p-5 space-y-3">
                    <div>
                        <p class="text-[11px] font-extrabold uppercase tracking-wider text-emerald-700">Your Milestones</p>
                        <h2 class="text-base font-extrabold text-[#0B2545]">Faith Badges</h2>
                    </div>
                    <div id="pycFaithBadges" class="grid grid-cols-2 gap-2 text-[11px]"></div>
                </div>

                <div class="pyc-card border-t-[3px] border-t-[#F5C542] p-5 space-y-4">
                    <div>
                        <p class="text-[11px] font-extrabold uppercase tracking-wider text-[#1E549F]">Church Scoreboard</p>
                        <h2 class="text-base font-extrabold text-[#0B2545]">Top Players</h2>
                    </div>
                    <div id="pycLeaderboardMembers" class="space-y-2.5 text-xs">
                        @php $maxMemberPts = max(1, (int) (collect($leaderboard['members'])->max('total_points') ?? 1)); @endphp
                        @forelse($leaderboard['members'] as $idx => $row)
                            @php
                                $rank = $idx + 1;
                                $pct = min(100, max(8, (int) round(((int) $row['total_points'] / $maxMemberPts) * 100)));
                                $cardCls = match ($rank) {
                                    1 => 'border-amber-300 bg-gradient-to-r from-amber-50/90 to-white',
                                    2 => 'border-slate-300 bg-slate-50/90',
                                    3 => 'border-orange-200 bg-orange-50/40',
                                    default => 'border-slate-100 bg-slate-50/70',
                                };
                                $badgeCls = match ($rank) {
                                    1 => 'bg-gradient-to-br from-amber-300 to-amber-500 text-[#0B2545] shadow-xs',
                                    2 => 'bg-gradient-to-br from-slate-200 to-slate-400 text-slate-900',
                                    3 => 'bg-gradient-to-br from-orange-300 to-amber-700 text-white',
                                    default => 'bg-slate-200/80 text-slate-700',
                                };
                            @endphp
                            <div class="rounded-xl border {{ $cardCls }} px-3 py-2.5 space-y-1.5">
                                <div class="flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <span class="h-7 w-7 rounded-full {{ $badgeCls }} inline-flex items-center justify-center font-extrabold text-[11px] shrink-0">
                                            @if($rank === 1)
                                                <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24"><path d="M5 16L3 5l5.5 5L12 4l3.5 6L21 5l-2 11H5zm0 2h14v2H5v-2z"/></svg>
                                            @elseif($rank <= 3)
                                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 18.75h-9m9 0a3 3 0 0 1 3 3h-15a3 3 0 0 1 3-3m9 0v-3.375c0-.621-.503-1.125-1.125-1.125h-.871M7.5 18.75v-3.375c0-.621.504-1.125 1.125-1.125h.872m5.007 0H9.497m5.007 0a7.454 7.454 0 0 1-.982-3.172M9.497 14.25a7.454 7.454 0 0 0 .981-3.172M5.25 4.236c-.982.143-1.954.317-2.916.52A6.003 6.003 0 0 0 7.73 9.728M5.25 4.236V4.5c0 2.108.966 3.99 2.48 5.228M5.25 4.236V2.721C7.456 2.41 9.71 2.25 12 2.25c2.291 0 4.545.16 6.75.47v1.516M7.73 9.728a6.726 6.726 0 0 0 2.748 1.35m8.272-6.842V4.5c0 2.108-.966 3.99-2.48 5.228m2.48-5.492a46.32 46.32 0 0 1 2.916.52 6.003 6.003 0 0 1-5.395 4.972m0 0a6.726 6.726 0 0 1-2.749 1.35m0 0a6.772 6.772 0 0 1-3.044 0"/></svg>
                                            @else
                                                {{ $rank }}
                                            @endif
                                        </span>
                                        <div class="min-w-0">
                                            <p class="font-bold text-slate-900 truncate">
                                                {{ $row['player_name'] }}
                                                @if($rank === 1)
                                                    <span class="ml-1 px-1.5 py-0.5 rounded bg-amber-100 text-amber-900 text-[9px] font-extrabold uppercase">Leader</span>
                                                @endif
                                            </p>
                                            <p class="text-[10px] text-slate-500 truncate">{{ $row['society_name'] }} &bull; {{ $row['games_played'] }} game(s)</p>
                                        </div>
                                    </div>
                                    <span class="px-2.5 py-0.5 rounded-full bg-[#0F2D59] text-white font-mono font-bold shrink-0">{{ number_format($row['total_points']) }} pts</span>
                                </div>
                                <div class="h-1.5 w-full rounded-full bg-slate-200/70 overflow-hidden">
                                    <div class="h-full rounded-full {{ $rank === 1 ? 'bg-gradient-to-r from-[#0F2D59] to-[#F5C542]' : 'bg-gradient-to-r from-[#1E549F] to-sky-400' }}" style="width: {{ $pct }}%"></div>
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-slate-400">Complete a game to claim the #1 spot on the church scoreboard!</p>
                        @endforelse
                    </div>
                </div>

                <div class="pyc-card border-t-[3px] border-t-[#0F2D59] p-5 space-y-4">
                    <div>
                        <p class="text-[11px] font-extrabold uppercase tracking-wider text-[#1E549F]">Friendly Fellowship</p>
                        <h2 class="text-base font-extrabold text-[#0B2545]">Youth Society Standings</h2>
                    </div>
                    <div id="pycLeaderboardSocieties" class="space-y-2.5 text-xs">
                        @php $maxSocPts = max(1, (int) (collect($leaderboard['societies'])->max('total_points') ?? 1)); @endphp
                        @forelse($leaderboard['societies'] as $idx => $soc)
                            @php
                                $sRank = $idx + 1;
                                $sPct = min(100, max(8, (int) round(((int) $soc['total_points'] / $maxSocPts) * 100)));
                                $sBadgeCls = match ($sRank) {
                                    1 => 'bg-gradient-to-br from-amber-300 to-amber-500 text-[#0B2545]',
                                    2 => 'bg-gradient-to-br from-slate-200 to-slate-400 text-slate-900',
                                    3 => 'bg-gradient-to-br from-orange-300 to-amber-700 text-white',
                                    default => 'bg-slate-200/80 text-slate-700',
                                };
                            @endphp
                            <div class="rounded-xl border border-slate-100 bg-slate-50/70 px-3 py-2.5 space-y-1.5">
                                <div class="flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <span class="h-6 w-6 rounded-full {{ $sBadgeCls }} inline-flex items-center justify-center font-extrabold text-[10px] shrink-0">{{ $sRank }}</span>
                                        <div class="min-w-0">
                                            <p class="font-bold text-slate-900 truncate">{{ $soc['society_name'] }}</p>
                                            <p class="text-[10px] text-slate-500">{{ $soc['games_played'] }} round(s)</p>
                                        </div>
                                    </div>
                                    <span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-900 font-mono font-bold shrink-0">{{ number_format($soc['total_points']) }} pts</span>
                                </div>
                                <div class="h-1.5 w-full rounded-full bg-slate-200/70 overflow-hidden">
                                    <div class="h-full rounded-full bg-gradient-to-r from-amber-500 to-yellow-400" style="width: {{ $sPct }}%"></div>
                                </div>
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
            const DAILY_VERSE_COMPLETED = @json((bool) ($dailyVerseCompletedToday ?? false));
            const DAILY_DATE_KEY = @json($dailyDateKey ?? date('Y-m-d'));
            const CURRENT_USER_ID = @json(auth()->id());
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

            function rankBadgeMarkup(rank) {
                if (rank === 1) {
                    return {
                        cardCls: 'border-amber-300 bg-gradient-to-r from-amber-50/90 to-white',
                        badgeCls: 'bg-gradient-to-br from-amber-300 to-amber-500 text-[#0B2545] shadow-xs',
                        icon: '<svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24"><path d="M5 16L3 5l5.5 5L12 4l3.5 6L21 5l-2 11H5zm0 2h14v2H5v-2z"/></svg>',
                        pill: '<span class="ml-1 px-1.5 py-0.5 rounded bg-amber-100 text-amber-900 text-[9px] font-extrabold uppercase">Leader</span>',
                    };
                }
                if (rank === 2) {
                    return {
                        cardCls: 'border-slate-300 bg-slate-50/90',
                        badgeCls: 'bg-gradient-to-br from-slate-200 to-slate-400 text-slate-900',
                        icon: '<svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 18.75h-9m9 0a3 3 0 0 1 3 3h-15a3 3 0 0 1 3-3m9 0v-3.375c0-.621-.503-1.125-1.125-1.125h-.871M7.5 18.75v-3.375c0-.621.504-1.125 1.125-1.125h.872m5.007 0H9.497m5.007 0a7.454 7.454 0 0 1-.982-3.172M9.497 14.25a7.454 7.454 0 0 0 .981-3.172"/></svg>',
                        pill: '',
                    };
                }
                if (rank === 3) {
                    return {
                        cardCls: 'border-orange-200 bg-orange-50/40',
                        badgeCls: 'bg-gradient-to-br from-orange-300 to-amber-700 text-white',
                        icon: '<svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M16.5 18.75h-9m9 0a3 3 0 0 1 3 3h-15a3 3 0 0 1 3-3m9 0v-3.375c0-.621-.503-1.125-1.125-1.125h-.871M7.5 18.75v-3.375c0-.621.504-1.125 1.125-1.125h.872m5.007 0H9.497"/></svg>',
                        pill: '',
                    };
                }
                return {
                    cardCls: 'border-slate-100 bg-slate-50/70',
                    badgeCls: 'bg-slate-200/80 text-slate-700',
                    icon: String(rank),
                    pill: '',
                };
            }

            function renderLeaderboards(lb) {
                const mWrap = document.getElementById('pycLeaderboardMembers');
                const sWrap = document.getElementById('pycLeaderboardSocieties');
                if (mWrap && Array.isArray(lb.members) && lb.members.length > 0) {
                    mWrap.innerHTML = '';
                    const maxPts = Math.max(1, ...lb.members.map(r => Number(r.total_points || 0)));
                    lb.members.forEach((row, idx) => {
                        const rank = idx + 1;
                        const vis = rankBadgeMarkup(rank);
                        const pct = Math.min(100, Math.max(8, Math.round((Number(row.total_points || 0) / maxPts) * 100)));
                        const div = document.createElement('div');
                        div.className = `rounded-xl border ${vis.cardCls} px-3 py-2.5 space-y-1.5`;
                        div.innerHTML = `<div class="flex items-center justify-between gap-2"><div class="flex items-center gap-2.5 min-w-0"><span class="h-7 w-7 rounded-full ${vis.badgeCls} inline-flex items-center justify-center font-extrabold text-[11px] shrink-0">${vis.icon}</span><div class="min-w-0"><p class="font-bold text-slate-900 truncate">${escapeHtml(row.player_name)}${vis.pill}</p><p class="text-[10px] text-slate-500 truncate">${escapeHtml(row.society_name)} &bull; ${row.games_played} game(s)</p></div></div><span class="px-2.5 py-0.5 rounded-full bg-[#0F2D59] text-white font-mono font-bold shrink-0">${Number(row.total_points).toLocaleString()} pts</span></div><div class="h-1.5 w-full rounded-full bg-slate-200/70 overflow-hidden"><div class="h-full rounded-full ${rank === 1 ? 'bg-gradient-to-r from-[#0F2D59] to-[#F5C542]' : 'bg-gradient-to-r from-[#1E549F] to-sky-400'}" style="width:${pct}%"></div></div>`;
                        mWrap.appendChild(div);
                    });
                }
                if (sWrap && Array.isArray(lb.societies) && lb.societies.length > 0) {
                    sWrap.innerHTML = '';
                    const maxSocPts = Math.max(1, ...lb.societies.map(s => Number(s.total_points || 0)));
                    lb.societies.forEach((soc, idx) => {
                        const rank = idx + 1;
                        const vis = rankBadgeMarkup(rank);
                        const pct = Math.min(100, Math.max(8, Math.round((Number(soc.total_points || 0) / maxSocPts) * 100)));
                        const div = document.createElement('div');
                        div.className = 'rounded-xl border border-slate-100 bg-slate-50/70 px-3 py-2.5 space-y-1.5';
                        div.innerHTML = `<div class="flex items-center justify-between gap-2"><div class="flex items-center gap-2 min-w-0"><span class="h-6 w-6 rounded-full ${vis.badgeCls} inline-flex items-center justify-center font-extrabold text-[10px] shrink-0">${rank}</span><div class="min-w-0"><p class="font-bold text-slate-900 truncate">${escapeHtml(soc.society_name)}</p><p class="text-[10px] text-slate-500">${soc.games_played} round(s)</p></div></div><span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-900 font-mono font-bold shrink-0">${Number(soc.total_points).toLocaleString()} pts</span></div><div class="h-1.5 w-full rounded-full bg-slate-200/70 overflow-hidden"><div class="h-full rounded-full bg-gradient-to-r from-amber-500 to-yellow-400" style="width:${pct}%"></div></div>`;
                        sWrap.appendChild(div);
                    });
                }
            }

            window.pycSwitchMobileGamesView = function (view) {
                const playEl = document.getElementById('pycGamesPlayStage');
                const boardEl = document.getElementById('pycGamesBoardStage');
                const tabsBar = document.getElementById('pycGameModeTabsBar');
                const btnPlay = document.getElementById('pycMobSegPlay');
                const btnBoard = document.getElementById('pycMobSegBoard');
                const showBoard = view === 'board';
                if (playEl) playEl.classList.toggle('hidden', showBoard);
                if (tabsBar) tabsBar.classList.toggle('hidden', showBoard);
                if (boardEl) boardEl.classList.toggle('hidden', !showBoard);
                if (btnPlay) btnPlay.className = 'pyc-tap py-2 rounded-xl cursor-pointer ' + (!showBoard ? 'bg-[#0F2D59] text-white shadow-xs' : 'text-slate-600');
                if (btnBoard) btnBoard.className = 'pyc-tap py-2 rounded-xl cursor-pointer ' + (showBoard ? 'bg-[#0F2D59] text-white shadow-xs' : 'text-slate-600');
            };

            window.pycSwitchGameTab = function (tab) {
                pycSwitchMobileGamesView('play');
                if (tab !== 'trivia' && triviaTimer && !triviaPaused && !triviaAnswered) {
                    pycToggleTriviaPause(true);
                }
                document.querySelectorAll('.pyc-game-panel').forEach(p => p.classList.add('hidden'));
                document.getElementById(`pycGamePanel-${tab}`)?.classList.remove('hidden');
                document.querySelectorAll('[data-game-tab]').forEach(btn => {
                    const active = btn.getAttribute('data-game-tab') === tab;
                    btn.className = 'pyc-tap shrink-0 whitespace-nowrap inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-extrabold cursor-pointer ' +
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

            const SEEN_TRIVIA_KEY = 'pyc-seen-trivia-ids-v1';
            function getSeenTriviaIds() {
                try { return JSON.parse(localStorage.getItem(SEEN_TRIVIA_KEY) || '[]'); } catch (_) { return []; }
            }
            function addSeenTriviaIds(ids) {
                try {
                    const prev = getSeenTriviaIds();
                    const merged = Array.from(new Set([...prev, ...ids])).slice(-300);
                    localStorage.setItem(SEEN_TRIVIA_KEY, JSON.stringify(merged));
                } catch (_) {}
            }

            let fullBankLoaded = false;
            async function ensureFullTriviaBank() {
                if (fullBankLoaded) return;
                fullBankLoaded = true;
                try {
                    const r = await fetch('/api/games/trivia-bank');
                    if (r.ok) {
                        const d = await r.json();
                        if (d && Array.isArray(d.questions) && d.questions.length > 0) {
                            TRIVIA_BANK = d.questions;
                            syncDynamicTriviaCategories();
                        }
                    }
                } catch (_) {
                    fullBankLoaded = false;
                }
            }

            function syncDynamicTriviaCategories() {
                const cats = Array.from(new Set(TRIVIA_BANK.map(q => q.category).filter(Boolean)));
                ['pycTriviaCategory', 'pycMpRoomCategory', 'pycMpEditCategory'].forEach(id => {
                    const sel = document.getElementById(id);
                    if (!sel) return;
                    const existing = new Set([...sel.options].map(o => o.value));
                    cats.forEach(c => {
                        if (!existing.has(c)) {
                            const opt = document.createElement('option');
                            opt.value = c;
                            opt.textContent = c;
                            sel.appendChild(opt);
                        }
                    });
                });
            }
            syncDynamicTriviaCategories();

            window.pycStartTrivia = async function () {
                if (triviaTimer) clearInterval(triviaTimer);
                triviaPaused = false;
                await ensureFullTriviaBank();
                const cat = document.getElementById('pycTriviaCategory')?.value || 'ALL';
                const lvl = document.getElementById('pycTriviaLevel')?.value || 'ALL';
                const basePool = TRIVIA_BANK.filter((q) => {
                    const catOk = cat === 'ALL' || q.category === cat;
                    const lvlOk = lvl === 'ALL' || (q.level || 'Beginner') === lvl;
                    return catOk && lvlOk;
                });
                const sourcePool = basePool.length > 0 ? basePool : TRIVIA_BANK;
                const seen = new Set(getSeenTriviaIds());
                const unseen = sourcePool.filter(q => !seen.has(q.id));
                let candidatePool = unseen;
                if (unseen.length < 8) {
                    const unseenIds = new Set(unseen.map(q => q.id));
                    const rest = shuffle(sourcePool.filter(q => !unseenIds.has(q.id)));
                    candidatePool = [...shuffle(unseen), ...rest];
                    try { localStorage.removeItem(SEEN_TRIVIA_KEY); } catch (_) {}
                    fetch('/api/games/trivia-bank').then(r => r.ok ? r.json() : null).then(d => {
                        if (d && Array.isArray(d.questions) && d.questions.length > 0) TRIVIA_BANK = d.questions;
                    }).catch(() => {});
                }

                const shuffled = unseen.length >= 8 ? shuffle(candidatePool) : candidatePool;
                const picked = [];
                const usedPrefixes = new Set();
                const overflow = [];
                shuffled.forEach((q) => {
                    const pref = String(q.question || '').trim().toLowerCase().slice(0, 26);
                    if (usedPrefixes.has(pref)) {
                        overflow.push(q);
                    } else {
                        usedPrefixes.add(pref);
                        if (picked.length < 8) picked.push(q);
                    }
                });
                while (picked.length < 8 && overflow.length > 0) {
                    picked.push(overflow.shift());
                }
                triviaQueue = picked;
                addSeenTriviaIds(picked.map(q => q.id));
                triviaIdx = 0; triviaScore = 0; triviaStreak = 0; triviaCorrectCount = 0; trivia5050Used = false;
                window.pycTriviaReviewLog = [];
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

                const qObj = triviaQueue[triviaIdx] || {};
                const correctOpt = indexedOpts.find((o) => o.isCorrect);
                window.pycTriviaReviewLog = window.pycTriviaReviewLog || [];
                window.pycTriviaReviewLog.push({
                    num: triviaIdx + 1,
                    question: qObj.question || '',
                    category: qObj.category || '',
                    selected: timedOut ? 'Time expired (no answer)' : (clickedBtn?.textContent || ''),
                    correct: correctOpt ? correctOpt.label : '',
                    isCorrect: !!isCorrect,
                    note: note || '',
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
                    window.pycRenderTriviaReview('all');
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

            window.pycRenderTriviaReview = function (filterMode = 'all') {
                const log = window.pycTriviaReviewLog || [];
                const listEl = document.getElementById('pycTriviaReviewList');
                const statsEl = document.getElementById('pycTriviaReviewStats');
                if (!listEl) return;

                const wrongCount = log.filter((item) => !item.isCorrect).length;
                const rightCount = log.length - wrongCount;
                if (statsEl) {
                    statsEl.textContent = `${rightCount} Correct • ${wrongCount} Wrong`;
                }

                document.querySelectorAll('.pyc-review-filter').forEach((btn) => {
                    const active = btn.getAttribute('data-review-filter') === filterMode;
                    btn.className = 'pyc-review-filter px-3 py-1 rounded-full cursor-pointer ' + (active
                        ? 'bg-[#0F2D59] text-white'
                        : 'bg-slate-100 text-slate-700 hover:bg-slate-200');
                });

                const items = filterMode === 'wrong' ? log.filter((item) => !item.isCorrect) : log;
                if (items.length === 0) {
                    listEl.innerHTML = `<div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-center text-xs font-bold text-emerald-800">Perfect round! You didn't miss any questions.</div>`;
                    return;
                }

                listEl.innerHTML = items.map((item) => `
                    <div class="rounded-xl border p-3.5 space-y-1.5 ${item.isCorrect ? 'border-emerald-200 bg-emerald-50/50' : 'border-rose-200 bg-rose-50/60'}">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500">Q${item.num} &bull; ${escapeHtml(item.category)}</span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold ${item.isCorrect ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800'}">
                                ${item.isCorrect ? '✓ Correct' : '✕ Wrong'}
                            </span>
                        </div>
                        <p class="text-xs font-extrabold text-[#0B2545]">${escapeHtml(item.question)}</p>
                        ${item.isCorrect
                            ? `<p class="text-[11px] font-semibold text-emerald-800">Your Answer: ${escapeHtml(item.selected)}</p>`
                            : `<p class="text-[11px] font-semibold text-rose-700">Your Answer: ${escapeHtml(item.selected)}</p>
                               <p class="text-[11px] font-extrabold text-emerald-800">Correct Answer: ${escapeHtml(item.correct)}</p>`
                        }
                        ${item.note ? `<p class="text-[11px] text-slate-600 leading-relaxed">${escapeHtml(item.note)}</p>` : ''}
                    </div>
                `).join('');
            };

            // ---------------- GAME 2: WHO AM I ----------------
            let whoQueue = [], whoIdx = 0, whoClueCount = 1, whoScore = 0, whoCorrect = 0, whoDone = false;

            const SEEN_WHO_KEY = 'pyc-seen-whoami-v1';
            function getSeenWhoNames() {
                try { return JSON.parse(localStorage.getItem(SEEN_WHO_KEY) || '[]'); } catch (_) { return []; }
            }
            function addSeenWhoNames(names) {
                try {
                    const merged = Array.from(new Set([...getSeenWhoNames(), ...names])).slice(-100);
                    localStorage.setItem(SEEN_WHO_KEY, JSON.stringify(merged));
                } catch (_) {}
            }

            window.pycStartWhoAmI = function () {
                const seen = new Set(getSeenWhoNames());
                const unseen = WHO_AM_I_BANK.filter(x => !seen.has(x.name));
                let pool = shuffle(unseen);
                if (pool.length < 5) {
                    const unseenNames = new Set(unseen.map(x => x.name));
                    const rest = shuffle(WHO_AM_I_BANK.filter(x => !unseenNames.has(x.name)));
                    pool = [...pool, ...rest];
                    try { localStorage.removeItem(SEEN_WHO_KEY); } catch (_) {}
                }
                whoQueue = pool.slice(0, 5);
                addSeenWhoNames(whoQueue.map(x => x.name));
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
            let scramblePool = [], scramblePicked = [], scrambleSolved = DAILY_VERSE_COMPLETED;
            const dailyStorageKey = CURRENT_USER_ID ? `pyc-daily-verse-done-${DAILY_DATE_KEY}-${CURRENT_USER_ID}` : null;

            function closeDailyVerseForMember() {
                if (!CURRENT_USER_ID) return;
                try { if (dailyStorageKey) localStorage.setItem(dailyStorageKey, '1'); } catch (_) {}
                document.getElementById('pycScrambleActiveBox')?.classList.add('hidden');
                document.getElementById('pycScrambleCompletedBox')?.classList.remove('hidden');
            }

            if (CURRENT_USER_ID) {
                try {
                    if (DAILY_VERSE_COMPLETED || (dailyStorageKey && localStorage.getItem(dailyStorageKey) === '1')) {
                        scrambleSolved = true;
                        closeDailyVerseForMember();
                    }
                } catch (_) {}
            }

            window.pycResetScramble = function () {
                if (scrambleSolved && CURRENT_USER_ID) return;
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

            function normalizeVerseTokens(words) {
                return words
                    .map((w) => String(w || '').toLowerCase().replace(/[^a-z0-9']/g, ''))
                    .filter((w) => w.length > 0);
            }

            function isVerseMeaningAligned(pickedWords, targetWords) {
                if (pickedWords.length < targetWords.length) return false;
                const a = normalizeVerseTokens(pickedWords);
                const b = normalizeVerseTokens(targetWords);
                if (a.length === 0 || b.length === 0) return false;
                if (a.join(' ') === b.join(' ')) return true;
                if (b.length <= 3) return a.join(' ') === b.join(' ');

                // Count matching consecutive 2-word phrases (bigrams) so valid clause rearrangements pass
                const targetBigrams = new Set();
                for (let i = 0; i < b.length - 1; i++) {
                    targetBigrams.add(`${b[i]} ${b[i + 1]}`);
                }
                let bigramHits = 0;
                for (let i = 0; i < a.length - 1; i++) {
                    if (targetBigrams.has(`${a[i]} ${a[i + 1]}`)) bigramHits++;
                }
                const bigramRatio = bigramHits / Math.max(1, targetBigrams.size);

                // Also verify overall word order closeness (Kendall-style position delta)
                let closePositions = 0;
                a.forEach((tok, idx) => {
                    const targetIdx = b.indexOf(tok);
                    if (targetIdx !== -1 && Math.abs(targetIdx - idx) <= Math.max(2, Math.floor(b.length * 0.25))) {
                        closePositions++;
                    }
                });
                const orderRatio = closePositions / b.length;

                return bigramRatio >= 0.65 && orderRatio >= 0.65;
            }

            window.pycCheckScramble = function () {
                const fb = document.getElementById('pycScrambleFeedback');
                fb.classList.remove('hidden');

                if (scramblePicked.length < scrambleTargetWords.length) {
                    fb.className = 'rounded-2xl border border-amber-200 bg-amber-50 p-4 text-xs font-semibold text-amber-900 pyc-anim-pop';
                    fb.textContent = `Please place all ${scrambleTargetWords.length} words before checking.`;
                    playSfx('wrong');
                    return;
                }

                const pickedWords = scramblePicked.map(t => t.word);
                if (isVerseMeaningAligned(pickedWords, scrambleTargetWords)) {
                    scrambleSolved = true;
                    fb.className = 'rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-xs font-semibold text-emerald-900 pyc-anim-pop';
                    fb.textContent = `Amen! You solved today's verse (${DAILY_VERSE.reference})! +25 pts`;
                    unlockBadge('daily_word');
                    playSfx('fanfare');
                    if (window.pycLaunchConfetti) window.pycLaunchConfetti('pycGameConfetti', 3500);
                    submitGameScore('daily_verse', 25, 25, 100);
                    if (CURRENT_USER_ID) {
                        setTimeout(closeDailyVerseForMember, 1400);
                    }
                } else {
                    fb.className = 'rounded-2xl border border-amber-200 bg-amber-50 p-4 text-xs font-semibold text-amber-900 pyc-anim-pop';
                    fb.textContent = 'Meaning is not quite aligned with the verse yet — tap placed words to rearrange and try again!';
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

            let activeCsrfToken = CSRF_TOKEN;

            async function refreshGameCsrfToken() {
                try {
                    const r = await fetch(window.location.href, { cache: 'no-store', credentials: 'same-origin' });
                    if (!r.ok) return null;
                    const html = await r.text();
                    const m = html.match(/<meta\s+name=["']csrf-token["']\s+content=["']([^"']+)["']/i);
                    if (m && m[1]) {
                        activeCsrfToken = m[1];
                        const meta = document.querySelector('meta[name="csrf-token"]');
                        if (meta) meta.setAttribute('content', activeCsrfToken);
                        return activeCsrfToken;
                    }
                } catch (_) {}
                return null;
            }

            async function mpSend(method, url, payload, retried = false) {
                const res = await fetch(url, {
                    method,
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': activeCsrfToken,
                    },
                    body: payload !== undefined ? JSON.stringify(payload) : undefined,
                });
                if (res.status === 419 && !retried) {
                    const fresh = await refreshGameCsrfToken();
                    if (fresh) return mpSend(method, url, payload, true);
                }
                if (!res.ok) {
                    const err = await res.json().catch(() => ({}));
                    throw new Error(err.message || `Request failed (${res.status})`);
                }
                return res.json();
            }

            async function mpPost(url, payload) {
                return mpSend('POST', url, payload || {});
            }

            async function refreshPresence(explicitStatus = null) {
                try {
                    const data = await mpPost(MP_ROUTES.presence, explicitStatus ? { status: explicitStatus } : {});
                    const online = Array.isArray(data.online_members) ? data.online_members : [];
                    const pill = document.getElementById('pycOnlineCountPill');
                    if (pill) pill.textContent = String(online.length);

                    renderOnlineMembers('pycMpOnlineMembers', online, true);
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
                    const inviteBtn = canInvite
                        ? `<button type="button" onclick="pycMpInvite(${m.user_id}, '${escapeHtml(m.player_name)}')" class="px-2.5 py-1 rounded-lg bg-[#0F2D59] text-white text-[10px] font-bold hover:bg-[#16407B] cursor-pointer shrink-0">+ Invite</button>`
                        : `<span class="text-[10px] font-bold text-emerald-700">${badge}</span>`;
                    card.innerHTML = `<div class="min-w-0 flex items-center gap-2"><span class="h-2 w-2 rounded-full ${m.status === 'in_game' ? 'bg-amber-500' : 'bg-emerald-500'} shrink-0"></span><div class="min-w-0"><p class="font-bold text-slate-900 truncate">${escapeHtml(m.player_name)}</p><p class="text-[10px] text-slate-500 truncate">${escapeHtml(m.society_name || 'Member')}</p></div></div>${inviteBtn}`;
                    el.appendChild(card);
                });
            }

            function roomCategoryBadge(category) {
                const cat = String(category || 'ALL');
                const map = {
                    'Bible & Gospel': 'bg-sky-100 text-sky-900 border-sky-200',
                    'Saints & St. Cecilia': 'bg-amber-100 text-amber-900 border-amber-200',
                    'The Mass & Liturgy': 'bg-purple-100 text-purple-900 border-purple-200',
                    'Sacraments & Catechism': 'bg-emerald-100 text-emerald-900 border-emerald-200',
                };
                const cls = map[cat] || 'bg-slate-100 text-slate-700 border-slate-200';
                const label = cat === 'ALL' ? 'All Categories' : cat;
                return `<span class="px-2 py-0.5 rounded-full border text-[10px] font-bold ${cls}">${escapeHtml(label)}</span>`;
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
                    row.className = 'rounded-2xl border border-slate-200 border-l-4 border-l-amber-400 bg-white p-3 shadow-2xs hover:shadow-xs transition space-y-2';
                    const modeLabel = r.game_mode === 'turn_based' ? 'Turn-Based' : 'Live Race';
                    row.innerHTML = `
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0 space-y-1">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="px-2 py-0.5 rounded-md bg-[#0F2D59]/10 border border-[#0F2D59]/20 font-mono text-[10px] font-extrabold text-[#0F2D59]">${escapeHtml(r.code)}</span>
                                    ${roomCategoryBadge(r.category)}
                                </div>
                                <p class="font-extrabold text-xs sm:text-sm text-[#0B2545] truncate">${escapeHtml(r.title)}</p>
                            </div>
                            <button type="button" onclick="pycMpJoinCode('${escapeHtml(r.code)}')" class="px-3 py-1.5 rounded-xl bg-[#0F2D59] text-white text-[11px] font-bold hover:bg-[#16407B] cursor-pointer shrink-0">Join</button>
                        </div>
                        <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1 text-[10px] font-semibold text-slate-500">
                            <span>Host: <strong class="text-slate-700">${escapeHtml(r.host_name || 'Member')}</strong></span>
                            <span>&bull;</span>
                            <span>${modeLabel}</span>
                            <span>&bull;</span>
                            <span>${r.question_count || 8} Qs (${r.seconds_per_question || 20}s)</span>
                            <span>&bull;</span>
                            <span>${r.players_count || 1} player(s)</span>
                            ${r.created_ago ? `<span>&bull; ${escapeHtml(r.created_ago)}</span>` : ''}
                        </div>
                    `;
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
                    const borderAccent = r.status === 'active'
                        ? 'border-l-emerald-500 bg-emerald-50/20'
                        : (r.status === 'finished' ? 'border-l-slate-300 bg-slate-50/70' : 'border-l-amber-400 bg-white');
                    card.className = `rounded-2xl border border-slate-200 border-l-4 ${borderAccent} p-3.5 shadow-2xs hover:shadow-xs transition space-y-2.5`;
                    const statusBadge = r.status === 'active'
                        ? '<span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-900 text-[9px] font-extrabold uppercase">Active</span>'
                        : (r.status === 'finished'
                            ? '<span class="px-2 py-0.5 rounded-full bg-slate-200 text-slate-700 text-[9px] font-extrabold uppercase">Finished</span>'
                            : '<span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-900 text-[9px] font-extrabold uppercase">Waiting</span>');
                    const editBtn = r.can_edit
                        ? `<button type="button" onclick="pycMpEditRoomModal(${r.id})" title="Edit Room" class="p-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 text-slate-700 cursor-pointer" aria-label="Edit Room"><svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg></button>`
                        : '';
                    const delBtn = r.can_delete
                        ? `<button type="button" onclick="pycMpDeleteRoom(${r.id}, '${escapeHtml(r.title)}')" title="Delete Room" class="p-1.5 rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 cursor-pointer" aria-label="Delete Room"><svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg></button>`
                        : '';
                    const modeLabel = r.game_mode === 'turn_based' ? 'Turn-Based' : 'Live Race';
                    card.innerHTML = `
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0 space-y-1">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    ${statusBadge}
                                    <span class="px-2 py-0.5 rounded-md bg-[#0F2D59]/10 border border-[#0F2D59]/20 font-mono text-[10px] font-extrabold text-[#0F2D59]">${escapeHtml(r.code)}</span>
                                    ${roomCategoryBadge(r.category)}
                                </div>
                                <p class="font-extrabold text-xs sm:text-sm text-[#0B2545] truncate">${escapeHtml(r.title)}</p>
                            </div>
                            <div class="flex items-center gap-1 shrink-0">
                                <button type="button" onclick="pycMpJoinCode('${escapeHtml(r.code)}')" class="px-2.5 py-1.5 rounded-xl bg-[#0F2D59] text-white text-[10px] font-bold hover:bg-[#16407B] cursor-pointer">Open</button>
                                ${editBtn}${delBtn}
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1 text-[10px] font-semibold text-slate-500">
                            <span>Host: <strong class="text-slate-700">${escapeHtml(r.host_name || 'Member')}</strong></span>
                            <span>&bull;</span>
                            <span>${modeLabel}</span>
                            <span>&bull;</span>
                            <span>Rd ${r.round_number || 1} &bull; ${r.question_count || 8} Qs</span>
                            <span>&bull;</span>
                            <span>${r.players_count || 1} player(s)</span>
                            ${r.created_ago ? `<span>&bull; ${escapeHtml(r.created_ago)}</span>` : ''}
                        </div>
                    `;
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
                    row.innerHTML = `<span><strong>${escapeHtml(inv.host_name)}</strong> invited you to <strong>${escapeHtml(inv.title)}</strong> (${escapeHtml(inv.code)})</span><div class="flex items-center gap-1.5"><button type="button" onclick="pycMpJoinCode('${escapeHtml(inv.code)}')" class="btn-pyc-primary py-1 px-3 text-[11px]">Accept &amp; Join</button><button type="button" onclick="pycMpDeclineInvite(${inv.room_id})" class="rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1 text-[11px] font-bold text-rose-700 hover:bg-rose-100 cursor-pointer">Decline</button></div>`;
                    list.appendChild(row);
                });
            }

            window.pycMpDeclineInvite = async function (roomId) {
                if (!roomId) return;
                try {
                    await mpPost(`/games/rooms/${roomId}/decline`, { guest_name: mpGuestName() });
                    if (window.pycToast) window.pycToast('info', 'Invitation declined.');
                    refreshPresence();
                } catch (_) {}
            };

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

            window.pycMpInvite = async function (userId, playerName = 'member') {
                try {
                    if (!mpRoomId) {
                        const roomData = await mpPost(MP_ROUTES.create, {
                            title: document.getElementById('pycMpRoomTitle')?.value || `Quiz with ${playerName}`,
                            category: document.getElementById('pycMpRoomCategory')?.value || 'ALL',
                            level: document.getElementById('pycMpRoomLevel')?.value || 'ALL',
                            game_mode: document.getElementById('pycMpRoomMode')?.value || 'live',
                            seconds_per_question: Number(document.getElementById('pycMpRoomSeconds')?.value || 20),
                            question_count: Number(document.getElementById('pycMpRoomCount')?.value || 8),
                            guest_name: mpGuestName(),
                        });
                        enterMpRoom(roomData);
                    }
                    await mpPost(`/games/rooms/${mpRoomId}/invite`, { user_id: userId });
                    if (window.pycToast) window.pycToast('success', `Invitation sent to ${playerName}!`);
                    pollMpRoom();
                } catch (e) {
                    if (window.pycToast && e?.message) window.pycToast('error', e.message);
                }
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

            // Uses unified mpSend() with Accept: application/json & 419 CSRF retry above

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
                if (!players || players.length === 0) {
                    el.innerHTML = '<p class="text-slate-400">Waiting for players to join...</p>';
                    return;
                }

                const isHostViewer = Boolean(room?.is_host);
                const isTurnBased = room?.game_mode === 'turn_based' && room?.status === 'active';
                const maxScore = Math.max(1, ...players.map(p => Number(p.score || 0)));

                if (players.length >= 2) {
                    const podiumOrder = [players[1], players[0], players[2]].filter(Boolean);
                    const podium = document.createElement('div');
                    podium.className = 'grid grid-cols-3 gap-2 items-end pb-2 mb-1 border-b border-slate-100';
                    podiumOrder.forEach((p) => {
                        const isFirst = p.rank === 1;
                        const isSecond = p.rank === 2;
                        const boxCls = isFirst
                            ? 'bg-gradient-to-b from-amber-100 to-amber-50 border-amber-300 pt-3 pb-2.5'
                            : (isSecond ? 'bg-slate-100/80 border-slate-300 py-2' : 'bg-orange-50/70 border-orange-200 py-2');
                        const medalLabel = isFirst ? '1st' : (isSecond ? '2nd' : '3rd');
                        const vis = rankBadgeMarkup(p.rank);
                        const card = document.createElement('div');
                        card.className = `rounded-xl border px-2 text-center ${boxCls}`;
                        card.innerHTML = `<div class="mx-auto h-7 w-7 rounded-full ${vis.badgeCls} inline-flex items-center justify-center mb-1">${vis.icon}</div><p class="text-[11px] font-extrabold text-[#0B2545] truncate">${escapeHtml(p.player_name)}</p><p class="text-[10px] font-mono font-bold text-[#1E549F]">${p.score} pts</p><span class="text-[9px] font-bold uppercase text-slate-500">${medalLabel}</span>`;
                        podium.appendChild(card);
                    });
                    el.appendChild(podium);
                }

                players.forEach((p) => {
                    const vis = rankBadgeMarkup(p.rank);
                    const pct = Math.min(100, Math.max(6, Math.round((Number(p.score || 0) / maxScore) * 100)));
                    const div = document.createElement('div');
                    div.className = `rounded-xl border px-3 py-2.5 space-y-1.5 ${p.is_me ? 'border-[#1E549F] bg-sky-50/70' : vis.cardCls}`;
                    const hostBadge = p.is_host ? '<span class="ml-1 px-1.5 py-0.5 rounded bg-amber-100 text-amber-900 text-[9px] font-extrabold uppercase">Host</span>' : '';
                    const modBadge = (!p.is_host && p.is_moderator) ? '<span class="ml-1 px-1.5 py-0.5 rounded bg-indigo-100 text-indigo-900 text-[9px] font-extrabold uppercase">Mod</span>' : '';
                    const turnBadge = (isTurnBased && room?.current_turn_player_key === p.player_key) ? '<span class="ml-1 px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-900 text-[9px] font-extrabold uppercase">Turn</span>' : '';
                    const modBtn = (isHostViewer && !p.is_host)
                        ? `<button type="button" onclick="pycMpToggleModerator('${escapeHtml(p.player_key)}', ${p.is_moderator ? 'false' : 'true'})" title="${p.is_moderator ? 'Remove Moderator' : 'Make Moderator'}" class="px-2 py-0.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 text-[10px] font-bold text-slate-700 cursor-pointer shrink-0">${p.is_moderator ? 'Unmod' : '+Mod'}</button>`
                        : '';
                    div.innerHTML = `<div class="flex items-center justify-between gap-2"><div class="flex items-center gap-2.5 min-w-0"><span class="h-7 w-7 rounded-full ${vis.badgeCls} inline-flex items-center justify-center font-extrabold text-[11px] shrink-0">${vis.icon}</span><div class="min-w-0"><p class="font-bold text-slate-900 truncate">${escapeHtml(p.player_name)} ${p.is_me ? '(You)' : ''}${hostBadge}${modBadge}${turnBadge}</p><p class="text-[10px] text-slate-500">${escapeHtml(p.society_name)} &bull; ${p.is_finished ? 'Finished' : `Q${p.current_question}`} &bull; ${p.correct_count || 0} correct</p></div></div><div class="flex items-center gap-1.5 shrink-0">${modBtn}<span class="px-2.5 py-0.5 rounded-full bg-[#0F2D59] text-white font-mono font-bold">${p.score} pts</span></div></div><div class="h-1.5 w-full rounded-full bg-slate-200/70 overflow-hidden"><div class="h-full rounded-full ${p.rank === 1 ? 'bg-gradient-to-r from-[#0F2D59] to-[#F5C542]' : 'bg-gradient-to-r from-[#1E549F] to-sky-400'}" style="width:${pct}%"></div></div>`;
                    el.appendChild(div);
                });
            }

            let mpChatMessagesCache = [];
            let mpReplyTo = null;
            let mpThreadRootId = null;
            let mpActivePinnedId = null;
            let mpChatCollapsed = false;
            let mpChatFullPage = false;
            let mpUnreadWhileCollapsed = 0;
            const MP_EMOJIS = ['🙏', '❤️', '🔥', '👏', '😂', '✝️'];

            function formatChatBody(text) {
                const safe = escapeHtml(text || '');
                return safe.replace(/(^|\s)(@[A-Za-z0-9_.\-]+)/g, '$1<span class="px-1 py-0.5 rounded bg-amber-100 text-amber-900 font-bold">$2</span>');
            }

            window.pycMpToggleChatCollapse = function (forceCollapse = null) {
                mpChatCollapsed = forceCollapse !== null ? Boolean(forceCollapse) : !mpChatCollapsed;
                if (mpChatCollapsed && mpChatFullPage) {
                    pycMpToggleFullChat(false);
                }
                const chatCol = document.getElementById('pycMpChatCol');
                const stageCol = document.getElementById('pycMpStageCol');
                const badge = document.getElementById('pycMpUnreadBadge');
                if (chatCol) chatCol.classList.toggle('hidden', mpChatCollapsed);
                if (stageCol) {
                    stageCol.classList.toggle('xl:col-span-7', !mpChatCollapsed);
                    stageCol.classList.toggle('xl:col-span-12', mpChatCollapsed);
                }
                if (!mpChatCollapsed && badge) {
                    mpUnreadWhileCollapsed = 0;
                    badge.classList.add('hidden');
                }
            };

            window.pycMpToggleFullChat = function (forceFull = null) {
                mpChatFullPage = forceFull !== null ? Boolean(forceFull) : !mpChatFullPage;
                if (mpChatFullPage && mpChatCollapsed) {
                    pycMpToggleChatCollapse(false);
                }
                const chatCol = document.getElementById('pycMpChatCol');
                const btn = document.getElementById('pycMpFullChatBtn');
                if (chatCol) {
                    if (mpChatFullPage) {
                        chatCol.classList.add('fixed', 'inset-0', 'z-50', '!h-screen', '!rounded-none', 'bg-white');
                        chatCol.classList.remove('h-[520px]');
                    } else {
                        chatCol.classList.remove('fixed', 'inset-0', 'z-50', '!h-screen', '!rounded-none', 'bg-white');
                        chatCol.classList.add('h-[520px]');
                    }
                }
                if (btn) btn.title = mpChatFullPage ? 'Exit Full Page Chat' : 'Expand to Full Page Chat';
            };

            window.pycMpInsertMention = function (playerName) {
                const input = document.getElementById('pycMpChatInput');
                const menu = document.getElementById('pycMpMentionMenu');
                if (!input) return;
                const first = String(playerName || '').trim().split(/\s+/)[0] || playerName;
                input.value = input.value.replace(/@([^\s]*)$/, `@${first} `);
                if (menu) menu.classList.add('hidden');
                input.focus();
            };

            document.getElementById('pycMpChatInput')?.addEventListener('input', function () {
                const menu = document.getElementById('pycMpMentionMenu');
                if (!menu) return;
                const match = this.value.match(/(?:^|\s)@([^\s]*)$/);
                if (!match) {
                    menu.classList.add('hidden');
                    return;
                }
                const q = match[1].toLowerCase();
                const players = (mpRoomState?.players || []).filter((p) => !p.is_me && (!q || String(p.player_name).toLowerCase().includes(q)));
                if (players.length === 0) {
                    menu.classList.add('hidden');
                    return;
                }
                menu.innerHTML = players.map((p) =>
                    `<button type="button" onclick="pycMpInsertMention('${escapeHtml(p.player_name)}')" class="w-full text-left px-2.5 py-1.5 rounded-lg hover:bg-sky-50 flex items-center justify-between gap-2 cursor-pointer"><span class="font-bold text-[#0F2D59]">@${escapeHtml(p.player_name)}</span><span class="text-[10px] text-slate-400">${escapeHtml(p.society_name || '')}</span></button>`
                ).join('');
                menu.classList.remove('hidden');
            });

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
                if (mpChatCollapsed && mpChatMessagesCache.length > mpLastChatCount && mpLastChatCount > 0) {
                    mpUnreadWhileCollapsed += (mpChatMessagesCache.length - mpLastChatCount);
                    const badge = document.getElementById('pycMpUnreadBadge');
                    if (badge) {
                        badge.textContent = String(mpUnreadWhileCollapsed);
                        badge.classList.remove('hidden');
                    }
                }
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
                        const threadBadge = m.replies_count > 0 ? `<span class="text-[9px] font-extrabold">${m.replies_count}</span>` : '';
                        const pinAction = isManager
                            ? `<button type="button" onclick="pycMpPin(${m.id})" title="${m.is_pinned ? 'Unpin' : 'Pin'}" aria-label="${m.is_pinned ? 'Unpin' : 'Pin'}" class="p-1 rounded hover:bg-amber-100 text-amber-700 cursor-pointer"><svg class="h-3.5 w-3.5" fill="${m.is_pinned ? 'currentColor' : 'none'}" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17.593 3.322c1.1.128 1.907 1.077 1.907 2.185V21L12 17.25 4.5 21V5.507c0-1.108.806-2.057 1.907-2.185a48.507 48.507 0 0 1 11.186 0Z"/></svg></button>`
                            : '';
                        const delAction = (m.is_mine || isManager)
                            ? `<button type="button" onclick="pycMpDeleteChat(${m.id})" title="Delete" aria-label="Delete" class="p-1 rounded hover:bg-rose-100 text-rose-600 cursor-pointer"><svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0"/></svg></button>`
                            : '';

                        div.innerHTML = `
                            ${quoteHtml}
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-bold text-[#0F2D59]">${escapeHtml(m.sender_name)} ${m.is_pinned ? '<span class="ml-1 text-[9px] font-extrabold uppercase text-amber-700">Pinned</span>' : ''}</span>
                                <span class="text-[10px] text-slate-400">${escapeHtml(m.time)}</span>
                            </div>
                            <p class="text-slate-700 break-words">${formatChatBody(m.body)}</p>
                            ${activePills ? `<div class="flex flex-wrap gap-1 pt-0.5">${activePills}</div>` : ''}
                            <div class="flex flex-wrap items-center justify-between gap-2 pt-1 border-t border-slate-200/50">
                                <div class="flex items-center gap-1.5">${quickReact}</div>
                                <div class="flex items-center gap-1">
                                    <button type="button" onclick="pycMpStartReply(${m.id})" title="Reply" aria-label="Reply" class="p-1 rounded hover:bg-sky-100 text-[#1E549F] cursor-pointer"><svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 15 3 9m0 0 6-6M3 9h12a6 6 0 0 1 0 12h-3"/></svg></button>
                                    <button type="button" onclick="pycMpOpenThread(${m.id})" title="Thread" aria-label="Thread" class="inline-flex items-center gap-0.5 p-1 rounded hover:bg-slate-200/70 text-slate-600 cursor-pointer"><svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 8.511c.884.284 1.5 1.128 1.5 2.097v4.286c0 1.136-.847 2.1-1.98 2.193-.34.027-.68.052-1.02.072v3.091l-3-3c-1.354 0-2.694-.055-4.02-.163a2.115 2.115 0 0 1-.825-.242m9.345-8.334a2.126 2.126 0 0 0-.476-.095 48.64 48.64 0 0 0-8.048 0c-1.131.094-1.976 1.057-1.976 2.192v4.286c0 .837.46 1.58 1.155 1.951m9.345-8.334V6.637c0-1.621-1.152-3.026-2.76-3.235A48.455 48.455 0 0 0 11.25 3c-2.115 0-4.198.137-6.24.402-1.608.209-2.76 1.614-2.76 3.235v6.226c0 1.621 1.152 3.026 2.76 3.235.577.075 1.157.14 1.74.194V21l4.155-4.155"/></svg>${threadBadge}</button>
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
            const initJoin = urlParams.get('room') || urlParams.get('join');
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

    <!-- Native Mobile Bottom Dock for Games Arena -->
    <nav class="lg:hidden fixed bottom-2.5 inset-x-3 z-30 rounded-2xl bg-[#081F3F]/92 backdrop-blur-xl border border-white/15 shadow-[0_12px_32px_rgba(8,31,63,0.42)] px-3 py-2 pyc-safe-bottom flex items-center justify-around text-[11px] font-semibold text-sky-200/85">
        <button type="button" onclick="pycSwitchGameTab('trivia')" class="pyc-tap flex flex-col items-center gap-0.5 text-[#F5C542] cursor-pointer">
            <span class="text-base leading-none">🎯</span><span>Solo</span>
        </button>
        <button type="button" onclick="pycSwitchGameTab('multiplayer')" class="pyc-tap flex flex-col items-center gap-0.5 hover:text-[#F5C542] cursor-pointer">
            <span class="text-base leading-none">⚔️</span><span>Rooms</span>
        </button>
        <button type="button" onclick="pycSwitchMobileGamesView('board')" class="pyc-tap flex flex-col items-center gap-0.5 hover:text-[#F5C542] cursor-pointer">
            <span class="text-base leading-none">🏆</span><span>Ranks</span>
        </button>
        @auth
            <a href="{{ route('dashboard') }}" class="pyc-tap flex flex-col items-center gap-0.5 hover:text-[#F5C542]">
                <span class="text-base leading-none">🏠</span><span>Portal</span>
            </a>
        @else
            <a href="{{ route('home') }}" class="pyc-tap flex flex-col items-center gap-0.5 hover:text-[#F5C542]">
                <span class="text-base leading-none">🏠</span><span>Home</span>
            </a>
        @endauth
    </nav>
</body>
</html>
