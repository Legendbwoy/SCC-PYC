<!-- Angelus Prayer Modal with Solemn Church Bells, Mobile Buzz & Voice Player -->
<div id="pycAngelusModal"
     class="fixed inset-0 z-[85] hidden items-center justify-center bg-slate-950/75 backdrop-blur-sm p-3 sm:p-5 overflow-y-auto"
     role="dialog"
     aria-modal="true"
     aria-labelledby="pycAngelusTitle">
    <div class="w-full max-w-xl max-h-[90vh] flex flex-col rounded-3xl bg-white border-2 border-[#F5C542] shadow-2xl overflow-hidden my-auto text-slate-900">
        <!-- Header -->
        <div style="background: linear-gradient(135deg, #081F3F 0%, #0F2D59 60%, #1E549F 100%);"
             class="shrink-0 px-5 sm:px-6 py-4 text-white border-b-4 border-[#F5C542] flex items-start justify-between gap-3">
            <div>
                <span id="pycAngelusHourBadge" class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-[#F5C542] text-[#081F3F] text-[10px] font-extrabold uppercase tracking-wider">
                    &#128276; The Angelus
                </span>
                <h2 id="pycAngelusTitle" class="mt-1.5 text-lg sm:text-xl font-extrabold tracking-tight text-white">
                    The Angelus Prayer
                </h2>
                <p class="text-[11px] text-sky-100/90 mt-0.5">6:00 AM &bull; 12:00 PM &bull; 6:00 PM Devotion</p>
            </div>
            <button type="button" onclick="window.pycCloseAngelusModal()"
                    class="rounded-xl p-1.5 text-sky-200 hover:bg-white/15 hover:text-white cursor-pointer"
                    aria-label="Close Angelus">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <!-- Voice Player Controls -->
        <div class="shrink-0 px-5 py-3 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <button type="button" id="pycAngelusPlayBtn" onclick="window.pycPlayAngelusVoice()"
                        class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-[#0F2D59] text-[#F5C542] text-xs font-extrabold hover:bg-[#1E549F] cursor-pointer">
                    <span>&#9654;</span>
                    <span id="pycAngelusPlayLabel">Play Voice</span>
                </button>
                <button type="button" onclick="window.pycStopAngelusVoice()"
                        class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white text-slate-700 text-xs font-bold hover:bg-slate-100 cursor-pointer">
                    Stop
                </button>
            </div>
            <button type="button" onclick="window.pycRingAngelusBells()"
                    class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs font-bold hover:bg-amber-100 cursor-pointer">
                <span>&#128276;</span>
                <span>Church Bells</span>
            </button>
        </div>

        <!-- Full Angelus Prayer Body -->
        <div id="pycAngelusLines" class="flex-1 min-h-0 overflow-y-auto p-5 sm:p-6 space-y-3 text-xs sm:text-sm leading-relaxed">
            <div data-angelus-line class="rounded-2xl border border-slate-200/80 bg-slate-50/70 p-3.5 space-y-1 transition">
                <p><strong class="text-[#0F2D59]">V.</strong> The Angel of the Lord declared unto Mary.</p>
                <p><strong class="text-[#1E549F]">R.</strong> And she conceived of the Holy Spirit.</p>
            </div>
            <div data-angelus-line class="rounded-2xl border border-amber-200/70 bg-amber-50/40 p-3.5 text-slate-700 italic transition">
                Hail Mary, full of grace, the Lord is with thee. Blessed art thou among women, and blessed is the fruit of thy womb, Jesus. Holy Mary, Mother of God, pray for us sinners, now and at the hour of our death. Amen.
            </div>
            <div data-angelus-line class="rounded-2xl border border-slate-200/80 bg-slate-50/70 p-3.5 space-y-1 transition">
                <p><strong class="text-[#0F2D59]">V.</strong> Behold the handmaid of the Lord.</p>
                <p><strong class="text-[#1E549F]">R.</strong> Be it done unto me according to Thy word.</p>
            </div>
            <div data-angelus-line class="rounded-2xl border border-amber-200/70 bg-amber-50/40 p-3.5 text-slate-700 italic transition">
                Hail Mary, full of grace, the Lord is with thee. Blessed art thou among women, and blessed is the fruit of thy womb, Jesus. Holy Mary, Mother of God, pray for us sinners, now and at the hour of our death. Amen.
            </div>
            <div data-angelus-line class="rounded-2xl border border-slate-200/80 bg-slate-50/70 p-3.5 space-y-1 transition">
                <p><strong class="text-[#0F2D59]">V.</strong> And the Word was made flesh.</p>
                <p><strong class="text-[#1E549F]">R.</strong> And dwelt among us.</p>
            </div>
            <div data-angelus-line class="rounded-2xl border border-amber-200/70 bg-amber-50/40 p-3.5 text-slate-700 italic transition">
                Hail Mary, full of grace, the Lord is with thee. Blessed art thou among women, and blessed is the fruit of thy womb, Jesus. Holy Mary, Mother of God, pray for us sinners, now and at the hour of our death. Amen.
            </div>
            <div data-angelus-line class="rounded-2xl border border-slate-200/80 bg-slate-50/70 p-3.5 space-y-1 transition">
                <p><strong class="text-[#0F2D59]">V.</strong> Pray for us, O Holy Mother of God.</p>
                <p><strong class="text-[#1E549F]">R.</strong> That we may be made worthy of the promises of Christ.</p>
            </div>
            <div data-angelus-line class="rounded-2xl border border-sky-200 bg-sky-50/60 p-3.5 space-y-1 transition">
                <p class="font-extrabold text-[#0F2D59]">Let us pray.</p>
                <p>Pour forth, we beseech Thee, O Lord, Thy grace into our hearts; that we, to whom the incarnation of Christ, Thy Son, was made known by the message of an angel, may by His Passion and Cross be brought to the glory of His Resurrection, through the same Christ our Lord. Amen.</p>
            </div>
            <div data-angelus-line class="rounded-2xl border border-slate-200/80 bg-slate-50/70 p-3.5 text-center font-semibold text-[#0B2545] transition">
                Glory be to the Father, and to the Son, and to the Holy Spirit. As it was in the beginning, is now, and ever shall be, world without end. Amen.
            </div>
        </div>

        <!-- Footer with Done Button -->
        <div class="shrink-0 px-5 sm:px-6 py-3.5 border-t border-slate-200 bg-slate-50 flex items-center justify-between gap-3">
            <span class="text-[11px] font-semibold text-slate-500">St. Cecilia Youth Devotion</span>
            <button type="button" onclick="window.pycCloseAngelusModal(); @auth fetch(@json(route('member.streak.checkin')), { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': @json(csrf_token()) }, body: JSON.stringify({ source: 'angelus' }) }).catch(function(){}); @endauth"
                    class="px-6 py-2 rounded-xl bg-[#0F2D59] text-[#F5C542] text-xs font-extrabold hover:bg-[#1E549F] shadow-sm cursor-pointer">
                Done
            </button>
        </div>
    </div>
</div>

<script>
    (function () {
        const ENABLED_KEY = 'pyc-angelus-enabled';
        const modal = document.getElementById('pycAngelusModal');
        let bellCtx = null;
        let activeVoiceIdx = -1;
        let voicePlaying = false;

        function clearLineHighlights() {
            document.querySelectorAll('[data-angelus-line]').forEach(function (el) {
                el.classList.remove('ring-2', 'ring-[#F5C542]', 'bg-amber-100/70');
            });
        }

        window.pycRingAngelusBells = function () {
            try {
                if (navigator.vibrate) {
                    navigator.vibrate([280, 140, 280, 140, 460]);
                }
            } catch (_) {}

            try {
                const AudioCtx = window.AudioContext || window.webkitAudioContext;
                if (!AudioCtx) return;
                if (!bellCtx) bellCtx = new AudioCtx();
                if (bellCtx.state === 'suspended') bellCtx.resume();

                const tollOffsets = [0, 1.85, 3.7];
                const partials = [
                    { freq: 220.0, gain: 0.28, decay: 2.6 },
                    { freq: 440.0, gain: 0.16, decay: 2.2 },
                    { freq: 523.25, gain: 0.10, decay: 1.9 },
                    { freq: 659.25, gain: 0.08, decay: 1.6 },
                    { freq: 880.0, gain: 0.05, decay: 1.2 },
                ];

                tollOffsets.forEach(function (offset) {
                    const start = bellCtx.currentTime + offset;
                    partials.forEach(function (p) {
                        const osc = bellCtx.createOscillator();
                        const gain = bellCtx.createGain();
                        osc.type = 'sine';
                        osc.frequency.setValueAtTime(p.freq, start);
                        gain.gain.setValueAtTime(0.0001, start);
                        gain.gain.exponentialRampToValueAtTime(p.gain, start + 0.02);
                        gain.gain.exponentialRampToValueAtTime(0.0001, start + p.decay);
                        osc.connect(gain);
                        gain.connect(bellCtx.destination);
                        osc.start(start);
                        osc.stop(start + p.decay + 0.05);
                    });
                });
            } catch (_) {}
        };

        let activeAngelusAudio = null;

        window.pycStopAngelusVoice = function () {
            voicePlaying = false;
            activeVoiceIdx = -1;
            if (activeAngelusAudio) {
                activeAngelusAudio.pause();
                activeAngelusAudio = null;
            }
            if ('speechSynthesis' in window) {
                window.speechSynthesis.cancel();
            }
            clearLineHighlights();
            const lbl = document.getElementById('pycAngelusPlayLabel');
            if (lbl) lbl.textContent = 'Play Voice';
        };

        window.pycPlayAngelusVoice = async function () {
            if (voicePlaying) {
                window.pycStopAngelusVoice();
                return;
            }

            const lines = Array.from(document.querySelectorAll('[data-angelus-line]'));
            if (!lines.length) return;

            if ('speechSynthesis' in window) window.speechSynthesis.cancel();
            voicePlaying = true;
            activeVoiceIdx = 0;
            const lbl = document.getElementById('pycAngelusPlayLabel');
            if (lbl) lbl.textContent = 'Playing...';

            let studioCfg = null;
            try {
                const res = await fetch('{{ route('rosary.voices') }}');
                if (res.ok) studioCfg = await res.json();
            } catch (_) {}

            if (!voicePlaying) return;

            const recordedFull = studioCfg?.parishRecordings?.['leader:en:angelus_full']
                || studioCfg?.parishRecordings?.['response:en:angelus_full'];
            const angelusVoice = studioCfg?.defaultAngelusVoice || 'neural:sonia';

            // 1) Play Admin-recorded full Angelus if recorded
            if (recordedFull && (angelusVoice === 'church:angelus' || !angelusVoice.startsWith('studio:'))) {
                try {
                    const audio = new Audio(recordedFull);
                    activeAngelusAudio = audio;
                    audio.onended = () => window.pycStopAngelusVoice();
                    audio.onerror = () => window.pycStopAngelusVoice();
                    await audio.play();
                    return;
                } catch (_) {
                    activeAngelusAudio = null;
                }
            }

            // 2) Play Admin-configured Human Neural / Studio HD voice line by line
            const useCloudVoice = angelusVoice && (angelusVoice.startsWith('neural:') || angelusVoice.startsWith('studio:'));
            const voices = ('speechSynthesis' in window) ? (window.speechSynthesis.getVoices() || []) : [];
            const preferredVoice = voices.find(function (v) {
                return /^en/i.test(v.lang) && /natural|google|samantha|daniel|aria|jenny/i.test(v.name);
            }) || voices.find(function (v) { return /^en/i.test(v.lang); }) || null;

            const speakNext = async function () {
                if (!voicePlaying || activeVoiceIdx >= lines.length) {
                    window.pycStopAngelusVoice();
                    return;
                }
                clearLineHighlights();
                const el = lines[activeVoiceIdx];
                el.classList.add('ring-2', 'ring-[#F5C542]', 'bg-amber-100/70');
                el.scrollIntoView({ behavior: 'smooth', block: 'nearest' });

                const text = (el.textContent || '').replace(/\bV\.\s*/g, '').replace(/\bR\.\s*/g, '').trim();

                if (useCloudVoice) {
                    try {
                        const r = await fetch('{{ route('rosary.speak') }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            },
                            body: JSON.stringify({ text, voice: angelusVoice, lang: 'en', speed: 0.94 }),
                        });
                        if (r.ok) {
                            const d = await r.json();
                            if (d.available && d.url && voicePlaying) {
                                const a = new Audio(d.url);
                                activeAngelusAudio = a;
                                a.onended = () => {
                                    activeAngelusAudio = null;
                                    activeVoiceIdx++;
                                    speakNext();
                                };
                                a.onerror = () => window.pycStopAngelusVoice();
                                await a.play();
                                return;
                            }
                        }
                    } catch (_) {}
                }

                if (!('speechSynthesis' in window) || !voicePlaying) {
                    window.pycStopAngelusVoice();
                    return;
                }
                const utter = new SpeechSynthesisUtterance(text);
                if (preferredVoice) utter.voice = preferredVoice;
                utter.rate = 0.94;
                utter.pitch = 0.98;
                utter.onend = function () {
                    activeVoiceIdx++;
                    speakNext();
                };
                utter.onerror = function () {
                    window.pycStopAngelusVoice();
                };
                window.speechSynthesis.speak(utter);
            };

            speakNext();
        };

        window.pycOpenAngelusModal = function (ringBells = true, label = 'The Angelus') {
            if (!modal) return;
            const badge = document.getElementById('pycAngelusHourBadge');
            if (badge) badge.innerHTML = '&#128276; ' + label;
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            if (ringBells) {
                window.pycRingAngelusBells();
            }
        };

        window.pycCloseAngelusModal = function () {
            window.pycStopAngelusVoice();
            if (modal) {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }
        };

        function updateAngelusUiBadges() {
            let enabled = false;
            try { enabled = localStorage.getItem(ENABLED_KEY) === '1'; } catch (_) {}
            const perm = ('Notification' in window) ? Notification.permission : 'unsupported';

            document.querySelectorAll('[data-angelus-status]').forEach(function (el) {
                if (enabled && perm === 'granted') {
                    el.textContent = 'Active (6 AM • 12 PM • 6 PM)';
                    el.className = 'px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-extrabold';
                } else if (enabled) {
                    el.textContent = 'In-App Active (Grant Device Permission)';
                    el.className = 'px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-extrabold';
                } else {
                    el.textContent = 'Not Enabled';
                    el.className = 'px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[10px] font-extrabold';
                }
            });
        }

        window.pycEnableAngelusReminders = async function () {
            try { localStorage.setItem(ENABLED_KEY, '1'); } catch (_) {}

            if ('Notification' in window && Notification.permission !== 'granted') {
                try {
                    await Notification.requestPermission();
                } catch (_) {}
            }

            updateAngelusUiBadges();
            window.pycRingAngelusBells();
            if (window.pycToast) {
                window.pycToast('success', 'Angelus reminders enabled for 6:00 AM, 12:00 PM & 6:00 PM.');
            }
        };

        window.pycDisableAngelusReminders = function () {
            try { localStorage.setItem(ENABLED_KEY, '0'); } catch (_) {}
            updateAngelusUiBadges();
            if (window.pycToast) {
                window.pycToast('info', 'Angelus reminders paused.');
            }
        };

        async function sendDeviceNotification(slotLabel) {
            if (!('Notification' in window) || Notification.permission !== 'granted') return;
            const title = `The Angelus (${slotLabel})`;
            const opts = {
                body: 'Time to pause and pray the Angelus. Tap to open the prayer & voice player.',
                icon: '/images/cyc-app-icon-192.png',
                badge: '/images/cyc-app-icon-192.png',
                vibrate: [280, 140, 280, 140, 460],
                tag: 'cyc-angelus-' + slotLabel,
            };
            try {
                if ('serviceWorker' in navigator) {
                    const reg = await navigator.serviceWorker.ready;
                    if (reg && reg.showNotification) {
                        await reg.showNotification(title, opts);
                        return;
                    }
                }
                new Notification(title, opts);
            } catch (_) {}
        }

        function checkAngelusSchedule() {
            let enabled = false;
            try { enabled = localStorage.getItem(ENABLED_KEY) === '1'; } catch (_) {}
            if (!enabled) return;

            const now = new Date();
            const h = now.getHours();
            const m = now.getMinutes();
            const slots = { 6: '6:00 AM Angelus', 12: '12:00 PM Angelus', 18: '6:00 PM Angelus' };

            if (!slots[h] || m > 4) return;
            const dateKey = now.toISOString().slice(0, 10);
            const firedKey = `pyc-angelus-fired-${dateKey}-${h}`;
            try {
                if (localStorage.getItem(firedKey) === '1') return;
                localStorage.setItem(firedKey, '1');
            } catch (_) {}

            sendDeviceNotification(slots[h]);
            window.pycOpenAngelusModal(true, slots[h]);
        }

        document.addEventListener('DOMContentLoaded', function () {
            updateAngelusUiBadges();
            checkAngelusSchedule();
        });
        setInterval(checkAngelusSchedule, 20000);
    })();
</script>
