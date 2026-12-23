<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0F2D59">
    <link rel="manifest" href="/manifest.webmanifest">
    <title>Daily Mass Readings — {{ $liturgical['title'] ?? 'Catholic Lectionary' }}</title>
    @if(!empty($pycBranding['favicon_url']))
        <link rel="icon" href="{{ $pycBranding['favicon_url'] }}">
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#F3F6FB] font-sans antialiased text-slate-900 overflow-x-hidden">

    <!-- Top Royal Navy Header (Sticky App Bar) -->
    <header class="sticky top-0 z-30 bg-gradient-to-r from-[#071B3A]/95 via-[#0F3060]/95 to-[#1A4B90]/95 backdrop-blur-xl text-white border-b-2 border-[#F5C542]">
        <div class="mx-auto max-w-[1200px] px-3.5 sm:px-6 lg:px-8 py-2.5 sm:py-4 flex items-center justify-between gap-2 sm:gap-4">
            <div class="flex items-center gap-2 min-w-0">
                <a href="{{ route('home') }}" class="md:hidden pyc-tap inline-flex items-center justify-center h-9 w-9 rounded-xl bg-white/10 text-sky-100 hover:bg-white/20 shrink-0" aria-label="Back to Home">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5"/></svg>
                </a>
                <a href="{{ route('home') }}" class="focus:outline-none min-w-0 shrink-0 hidden md:block">
                    <x-pyc-logo variant="dark" subtitle="Church Youth Council" size="sm" />
                </a>
                <div class="md:hidden min-w-0">
                    <p class="text-[10px] font-extrabold uppercase tracking-wider text-[#F5C542] leading-none">Liturgy of the Word</p>
                    <p class="text-sm font-extrabold text-white truncate">Daily Readings</p>
                </div>
            </div>

            <div class="flex items-center gap-2 sm:gap-5 shrink-0">
                <a href="{{ route('home') }}" class="hidden md:inline text-xs font-semibold text-sky-100 hover:text-[#F5C542] transition">&larr; Home</a>
                <a href="{{ route('prayers') }}" class="hidden md:inline text-xs font-semibold text-sky-100 hover:text-[#F5C542] transition">Prayers &amp; Rosary</a>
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

    <main class="mx-auto max-w-[1200px] px-3.5 sm:px-6 lg:px-8 pt-5 pb-24 sm:py-8 space-y-5 sm:space-y-6">
        @php
            $colorMap = [
                'violet' => 'bg-purple-100 text-purple-800 border-purple-200',
                'white' => 'bg-amber-50 text-amber-800 border-amber-200',
                'red' => 'bg-rose-100 text-rose-800 border-rose-200',
                'green' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                'rose' => 'bg-pink-100 text-pink-800 border-pink-200',
            ];
            $colorCls = $colorMap[$liturgical['color'] ?? 'green'] ?? $colorMap['green'];
        @endphp

        <!-- Date Navigation & Liturgical Header -->
        <section class="pyc-card p-4 sm:p-6 space-y-3.5 sm:space-y-4">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 sm:gap-4 border-b border-slate-100 pb-3 sm:pb-4">
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
                        <span class="px-2.5 py-0.5 rounded-full border text-[10px] sm:text-[11px] font-extrabold {{ $colorCls }}">
                            {{ $liturgical['season'] }} &bull; {{ $liturgical['colorLabel'] }}
                        </span>
                        <span class="px-2.5 py-0.5 rounded-full bg-sky-50 border border-sky-200 text-[10px] sm:text-[11px] font-bold text-[#0F2D59]">
                            {{ $liturgical['rank'] }} &bull; Yr {{ $liturgical['sundayCycle'] }}
                        </span>
                    </div>
                    <h1 class="text-lg sm:text-3xl font-extrabold text-[#0B2545]">{{ $liturgical['title'] }}</h1>
                    <p class="text-xs sm:text-sm font-semibold text-slate-500">{{ $date->format('l, F j, Y') }}</p>
                    @if(!empty($liturgical['note']))
                        <p class="hidden sm:block text-xs italic text-[#1E549F]">{{ $liturgical['note'] }}</p>
                    @endif
                </div>

                <!-- Date Navigation -->
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <a href="{{ route('readings', ['date' => $prevDate]) }}" class="btn-pyc-outline py-2 px-3 text-xs">&larr; Prev</a>
                    <a href="{{ route('readings') }}" class="btn-pyc-outline py-2 px-3 text-xs">Today</a>
                    <a href="{{ route('readings', ['date' => $nextDate]) }}" class="btn-pyc-outline py-2 px-3 text-xs">Next &rarr;</a>
                    <input type="date" value="{{ $date->format('Y-m-d') }}"
                           onchange="if (this.value) window.location.href='{{ route('readings') }}?date=' + this.value;"
                           class="pyc-input py-1.5 px-2.5 text-xs w-auto bg-white">
                </div>
            </div>

            <!-- Audio Lectionary Studio Bar -->
            <div class="rounded-2xl bg-slate-50 border border-slate-200/90 p-4 flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="flex flex-wrap items-center gap-3">
                    <button type="button" id="pycReadingsPlayAllBtn" onclick="pycTogglePlayAllReadings()"
                            class="inline-flex items-center gap-2 rounded-full bg-[#0F2D59] hover:bg-[#16407B] text-white px-5 py-2.5 text-xs font-extrabold shadow-xs transition cursor-pointer">
                        <svg id="pycReadingsPlayIcon" class="h-4 w-4 text-[#F5C542]" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                        <svg id="pycReadingsPauseIcon" class="hidden h-4 w-4 text-[#F5C542]" fill="currentColor" viewBox="0 0 24 24"><path d="M6 19h4V5H6v14zm8-14v14h4V5h-4z"/></svg>
                        <span id="pycReadingsPlayLabel">Listen to All Readings</span>
                    </button>
                    <button type="button" onclick="pycStopReadingsAudio()"
                            class="text-xs font-bold text-slate-500 hover:text-rose-700 cursor-pointer">
                        Stop
                    </button>
                    <span id="pycReadingsAudioStatus" class="text-xs font-semibold text-[#1E549F]">Ready to listen</span>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 text-xs">
                    <input type="hidden" id="pycReadingsVoice" value="">
                    <select id="pycReadingsRate" class="pyc-input py-1.5 text-xs bg-white w-auto">
                        <option value="0.85">Contemplative (0.85x)</option>
                        <option value="0.95" selected>Natural (0.95x)</option>
                        <option value="1.05">Standard (1.05x)</option>
                    </select>
                    @if(auth()->check() && auth()->user()->can('settings.manage'))
                        <a href="{{ route('admin.rosary-studio.index') }}" class="text-[11px] font-bold text-[#1E549F] hover:underline">
                            Studio Voice &rarr;
                        </a>
                    @endif
                    <a href="{{ route('prayers', ['mystery' => $liturgical['rosaryMysteryKey'] ?? 'joyful']) }}#rosary"
                       class="btn-pyc-gold py-1.5 px-4 text-xs">
                        Pray Today’s Rosary &rarr;
                    </a>
                </div>
            </div>
        </section>

        <!-- Full Scripture Readings Cards -->
        <section class="space-y-4">
            @forelse($readings as $rKey => $item)
                <article id="pycReadingCard-{{ $rKey }}" class="pyc-reading-card pyc-card p-6 space-y-3 transition-all">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-3">
                        <div>
                            <p class="text-[11px] font-extrabold uppercase tracking-wider text-[#1E549F]">{{ $item['label'] }}</p>
                            <h2 class="text-lg font-extrabold text-[#0B2545]">{{ $item['citation'] }}</h2>
                            @if(!empty($item['heading']))
                                <p class="text-xs italic text-slate-500 mt-0.5">{{ $item['heading'] }}</p>
                            @endif
                        </div>
                        <button type="button" onclick="pycPlaySingleReading('{{ $rKey }}')"
                                class="inline-flex items-center gap-1.5 rounded-full bg-sky-50 border border-sky-200 hover:bg-[#0F2D59] hover:text-white text-[#0F2D59] px-3.5 py-1.5 text-xs font-bold transition cursor-pointer">
                            <svg class="h-3.5 w-3.5" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                            <span>Listen</span>
                        </button>
                    </div>
                    <div class="text-sm sm:text-base leading-relaxed text-slate-800 whitespace-pre-line font-serif">
                        {{ $item['text'] }}
                    </div>
                </article>
            @empty
                <div class="pyc-card p-8 text-center text-sm text-slate-500">
                    No reading citations available for this date.
                </div>
            @endforelse
        </section>

        <!-- Youth Bible Study & Reflection Guide -->
        <section class="pyc-card p-6 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                <div>
                    <p class="text-[11px] font-extrabold uppercase tracking-wider text-[#1E549F]">Youth Fellowship &amp; Bible Study</p>
                    <h2 class="text-lg font-extrabold text-[#0B2545]">Reflection &amp; Discussion Questions</h2>
                </div>
                @if(session('status'))
                    <span class="px-3 py-1 rounded-full bg-emerald-100 text-emerald-800 text-xs font-bold">{{ session('status') }}</span>
                @endif
            </div>

            @if(!empty($reflectionNote))
                <div class="rounded-xl bg-amber-50/70 border border-amber-200 p-4 space-y-1">
                    <p class="text-[10px] font-extrabold uppercase tracking-wider text-amber-800">Chaplain / Youth Reflection Note</p>
                    <p class="text-xs sm:text-sm leading-relaxed text-slate-800 whitespace-pre-line">{{ $reflectionNote }}</p>
                </div>
            @endif

            <div class="space-y-2">
                <p class="text-xs font-extrabold text-[#0B2545]">Small-Group Discussion Prompts</p>
                <ol class="list-decimal pl-5 space-y-1.5 text-xs sm:text-sm text-slate-700">
                    @foreach(($studyPrompts ?? []) as $prompt)
                        <li>{{ $prompt }}</li>
                    @endforeach
                </ol>
            </div>

            @auth
                @if(auth()->user()->can('notifications.send') || auth()->user()->can('settings.manage'))
                    <details class="pt-2 border-t border-slate-100">
                        <summary class="cursor-pointer text-xs font-bold text-[#1E549F] hover:underline">
                            + Add or Edit Reflection Note for {{ $date->format('M j, Y') }}
                        </summary>
                        <form method="POST" action="{{ route('readings.reflection.save') }}" class="mt-3 space-y-3">
                            @csrf
                            <input type="hidden" name="date" value="{{ $date->format('Y-m-d') }}">
                            <textarea name="reflection_note" rows="3" placeholder="Write a youth reflection or Bible study guide for today's readings..."
                                      class="pyc-input text-xs w-full">{{ $reflectionNote }}</textarea>
                            <button type="submit" class="btn-pyc-primary py-2 px-4 text-xs">Save Reflection</button>
                        </form>
                    </details>
                @endif
            @endauth
        </section>

        @if($dayEvents->isNotEmpty())
            <section class="pyc-card p-6 space-y-3">
                <h2 class="text-base font-extrabold text-[#0B2545]">Church Activities &amp; Celebrations on {{ $date->format('M j, Y') }}</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    @foreach($dayEvents as $ev)
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 flex items-center justify-between gap-3">
                            <div>
                                <p class="text-xs font-extrabold text-[#0B2545]">{{ $ev->title }}</p>
                                <p class="text-[11px] text-slate-500">{{ $ev->starts_at->timezone('Africa/Accra')->format('g:i A') }} &bull; {{ $ev->venue }}</p>
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full bg-sky-100 text-[#1E549F] text-[10px] font-bold">{{ $ev->eventTypeLabel() }}</span>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        @auth
            <section class="pyc-card p-4 sm:p-5 flex flex-wrap items-center justify-between gap-3 border-l-4 border-l-[#F5C542]">
                <div>
                    <p class="text-xs font-extrabold text-[#0B2545]">Daily Scripture Habit</p>
                    <p id="pycReadingsStreakMsg" class="text-xs text-slate-600">Finished today&apos;s readings? Log it to extend your Daily Faith Streak!</p>
                </div>
                <button type="button"
                        id="pycReadingsStreakBtn"
                        onclick="window.pycLogReadingsStreak?.()"
                        class="pyc-tap btn-pyc-primary py-2 px-4 text-xs cursor-pointer">
                    &#128293; Mark Readings Complete
                </button>
            </section>
            <script>
                window.pycLogReadingsStreak = async function () {
                    const btn = document.getElementById('pycReadingsStreakBtn');
                    const msg = document.getElementById('pycReadingsStreakMsg');
                    if (btn) btn.disabled = true;
                    try {
                        const res = await fetch(@json(route('member.streak.checkin')), {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': @json(csrf_token()) },
                            body: JSON.stringify({ source: 'readings' }),
                        });
                        const data = await res.json();
                        if (res.ok && data.streak) {
                            if (btn) btn.textContent = `✓ Logged (${data.streak.current_streak}-Day Streak)`;
                            if (msg) msg.textContent = `Awesome! You are on a ${data.streak.current_streak}-day streak (+${data.streak.points_awarded || 0} pts today).`;
                        }
                    } catch (_) {
                        if (btn) btn.disabled = false;
                    }
                };
            </script>
        @endauth
    </main>

    <script>
        (function () {
            const readingsData = @json($readings);
            const readingKeys = Object.keys(readingsData);
            const audioCache = new Map();
            let neuralEnabled = false;
            let neuralVoices = [];
            let studioEnabled = false;
            let studioVoices = [];
            let parishRecordings = {};
            let activeAudio = null;
            let isPlaying = false;
            let playToken = 0;

            function setPlayingUI(playing, label, status) {
                isPlaying = playing;
                document.getElementById('pycReadingsPlayIcon').classList.toggle('hidden', playing);
                document.getElementById('pycReadingsPauseIcon').classList.toggle('hidden', !playing);
                document.getElementById('pycReadingsPlayLabel').textContent = label || (playing ? 'Pause Audio' : 'Listen to All Readings');
                if (status !== undefined) {
                    document.getElementById('pycReadingsAudioStatus').textContent = status;
                }
            }

            function highlightCard(activeKey) {
                document.querySelectorAll('.pyc-reading-card').forEach(el => {
                    el.classList.remove('ring-2', 'ring-[#F5C542]', 'bg-amber-50/20');
                });
                if (activeKey) {
                    const card = document.getElementById(`pycReadingCard-${activeKey}`);
                    if (card) {
                        card.classList.add('ring-2', 'ring-[#F5C542]', 'bg-amber-50/20');
                        card.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    }
                }
            }

            function populateVoiceSelect() {
                const sel = document.getElementById('pycReadingsVoice');
                if (!sel) return;
                let html = '';

                if (neuralEnabled && neuralVoices.length > 0) {
                    html += `<optgroup label="Studio Natural Voices">` +
                        neuralVoices.map(v => `<option value="${v.id}">${v.label}</option>`).join('') +
                        `</optgroup>`;
                }
                if (studioEnabled && studioVoices.length > 0) {
                    html += `<optgroup label="Studio HD Voices">` +
                        studioVoices.map(v => `<option value="${v.id}">${v.label}</option>`).join('') +
                        `</optgroup>`;
                }
                if ('speechSynthesis' in window) {
                    const sys = window.speechSynthesis.getVoices() || [];
                    if (sys.length > 0) {
                        html += `<optgroup label="Browser Voices">` +
                            sys.slice(0, 12).map(v => `<option value="${v.voiceURI}">${v.name} (${v.lang})</option>`).join('') +
                            `</optgroup>`;
                    }
                }

                sel.innerHTML = html || '<option value="">Default Browser Voice</option>';
            }

            async function initVoices() {
                try {
                    const res = await fetch('{{ route('rosary.voices') }}');
                    if (res.ok) {
                        const data = await res.json();
                        neuralEnabled = !!data.neuralEnabled;
                        neuralVoices = Array.isArray(data.neuralVoices) ? data.neuralVoices : [];
                        studioEnabled = !!data.studioEnabled;
                        studioVoices = Array.isArray(data.voices) ? data.voices : [];
                        parishRecordings = data.parishRecordings || {};
                        const voiceInput = document.getElementById('pycReadingsVoice');
                        if (voiceInput) {
                            voiceInput.value = data.defaultBibleVoice
                                || data.defaultLeaderVoice
                                || (neuralEnabled && neuralVoices[0]?.id ? neuralVoices[0].id : '')
                                || (studioEnabled && studioVoices[0]?.id ? studioVoices[0].id : '');
                        }
                    }
                } catch (_) {}
            }

            const initVoicesReady = initVoices();

            async function speakPassage(text, voiceId, rate, token, readingKey = null) {
                if (!isPlaying || token !== playToken) return false;

                if (voiceId === 'church:bible' && readingKey) {
                    const recUrl = parishRecordings[`leader:en:bible_${readingKey}`] || parishRecordings[`response:en:bible_${readingKey}`];
                    if (recUrl) {
                        return new Promise(resolve => {
                            const a = new Audio(recUrl);
                            activeAudio = a;
                            a.onended = () => { activeAudio = null; resolve(isPlaying && token === playToken); };
                            a.onerror = () => { activeAudio = null; resolve(false); };
                            a.play().catch(() => resolve(false));
                        });
                    }
                    voiceId = neuralEnabled && neuralVoices[0]?.id ? neuralVoices[0].id : '';
                }

                if (voiceId && (voiceId.startsWith('neural:') || voiceId.startsWith('studio:'))) {
                    const cacheKey = `${voiceId}|${rate}|${text}`;
                    let url = audioCache.get(cacheKey);
                    if (!url) {
                        const res = await fetch('{{ route('rosary.speak') }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            },
                            body: JSON.stringify({ text, voice: voiceId, lang: 'en', speed: rate }),
                        });
                        if (res.ok) {
                            const data = await res.json();
                            if (data.available && data.url) {
                                url = data.url;
                                audioCache.set(cacheKey, url);
                            }
                        }
                    }

                    if (url && isPlaying && token === playToken) {
                        return new Promise(resolve => {
                            const a = new Audio(url);
                            activeAudio = a;
                            a.onended = () => { activeAudio = null; resolve(isPlaying && token === playToken); };
                            a.onerror = () => { activeAudio = null; resolve(false); };
                            a.play().catch(() => resolve(false));
                        });
                    }
                }

                return new Promise(resolve => {
                    if (!isPlaying || token !== playToken || !('speechSynthesis' in window)) {
                        resolve(false);
                        return;
                    }
                    const utter = new SpeechSynthesisUtterance(text);
                    utter.rate = rate;
                    const sysVoices = window.speechSynthesis.getVoices() || [];
                    let found = sysVoices.find(v => v.voiceURI === voiceId);
                    if (!found && voiceId) {
                        const enVoices = sysVoices.filter(v => /^en/i.test(v.lang || ''));
                        const pool = enVoices.length ? enVoices : sysVoices;
                        const isMale = ['neural:ryan', 'neural:guy', 'studio:onyx', 'studio:echo'].includes(voiceId);
                        const isFemale = ['neural:sonia', 'neural:aria', 'studio:nova', 'studio:shimmer'].includes(voiceId);
                        if (isMale) {
                            found = pool.find(v => /ryan|guy|mark|david|daniel|george|male|man|james|arthur|thomas/i.test(v.name || ''));
                        } else if (isFemale) {
                            found = pool.find(v => /sonia|aria|zira|samantha|victoria|karen|libby|jenny|female|woman|clara|mary/i.test(v.name || ''));
                        }
                        if (!found) {
                            found = pool.find(v => /natural|online|google/i.test(v.name || '')) || pool[0];
                        }
                    }
                    if (found) utter.voice = found;
                    utter.onend = () => resolve(isPlaying && token === playToken);
                    utter.onerror = () => resolve(false);
                    window.speechSynthesis.speak(utter);
                });
            }

            window.pycStopReadingsAudio = function () {
                playToken++;
                if (activeAudio) {
                    activeAudio.pause();
                    activeAudio = null;
                }
                if ('speechSynthesis' in window) {
                    window.speechSynthesis.cancel();
                }
                highlightCard(null);
                setPlayingUI(false, 'Listen to All Readings', 'Ready to listen');
            };

            async function playSequence(keys, token) {
                await initVoicesReady;
                const voiceId = document.getElementById('pycReadingsVoice')?.value || '';
                const rate = parseFloat(document.getElementById('pycReadingsRate')?.value || '0.95');

                for (const key of keys) {
                    if (!isPlaying || token !== playToken) return;
                    const item = readingsData[key];
                    if (!item) continue;

                    highlightCard(key);
                    setPlayingUI(true, 'Pause Audio', `Reading: ${item.label} (${item.citation})`);
                    const spokenText = item.spokenText || `${item.label}. ${item.citation}. ${item.text}`;
                    const ok = await speakPassage(spokenText, voiceId, rate, token, key);
                    if (!ok) return;
                }

                highlightCard(null);
                setPlayingUI(false, 'Listen to All Readings', 'Finished reading');
            }

            window.pycTogglePlayAllReadings = function () {
                if (isPlaying) {
                    pycStopReadingsAudio();
                    return;
                }
                if (!readingKeys.length) return;
                const token = ++playToken;
                setPlayingUI(true, 'Pause Audio', 'Starting audio...');
                playSequence(readingKeys, token);
            };

            window.pycPlaySingleReading = function (key) {
                pycStopReadingsAudio();
                const token = ++playToken;
                setPlayingUI(true, 'Pause Audio', 'Loading reading audio...');
                playSequence([key], token);
            };
        })();
    </script>
    <x-pyc-faith-chatbot />
    <x-pyc-rosary-loader overlay />
    <x-pyc-faith-bottom-dock />
</body>
</html>
