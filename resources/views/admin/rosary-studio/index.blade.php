@component('layouts.app', [
    'title' => 'Rosary & Voice Studio',
    'heading' => 'Rosary & Voice Studio',
    'subheading' => 'Record live in-app or upload church voice recordings, or configure Studio HD voice synthesis for the Interactive Rosary.',
])
    @slot('headerActions')
        <a href="{{ route('prayers') }}#rosary" target="_blank" class="btn-pyc-primary text-xs">
            <span>Open Interactive Rosary &rarr;</span>
        </a>
    @endslot

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Left 8 Cols: Church Human Voice Recordings & Live Recorder -->
        <div class="lg:col-span-8 pyc-card p-6 space-y-5">
            <div>
                <h2 class="text-base font-extrabold text-slate-900">Church Rosary Voice Studio (Record Live or Upload)</h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Record directly with your microphone using the built-in teleprompter, or upload MP3, WAV, M4A, OGG, or WEBM audio files.
                </p>
            </div>

            <form id="pycStudioForm" method="POST" action="{{ route('admin.rosary-studio.audio.store') }}" enctype="multipart/form-data"
                  class="space-y-4 bg-slate-50 border border-slate-200/80 rounded-2xl p-4 sm:p-5">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
                    <div class="min-w-0">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Voice Role</label>
                        <select id="pycStudioProfile" name="profile" onchange="pycUpdateTeleprompter()" class="pyc-input w-full py-2.5 text-xs bg-white">
                            <option value="leader">Church Leader Voice</option>
                            <option value="response">Church Choir / Congregation Response</option>
                        </select>
                    </div>
                    <div class="min-w-0">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Language</label>
                        <select id="pycStudioLang" name="lang" onchange="pycUpdateTeleprompter()" class="pyc-input w-full py-2.5 text-xs bg-white">
                            <option value="en">English</option>
                            <option value="la">Latin</option>
                        </select>
                    </div>
                    <div class="min-w-0">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Prayer / Reading Slot</label>
                        <select id="pycStudioPrayerKey" name="prayer_key" onchange="pycUpdateTeleprompter()" class="pyc-input w-full py-2.5 text-xs bg-white">
                            @foreach(($studioPrayers ?? $rosaryCorePrayers) as $pKey => $pMeta)
                                <option value="{{ $pKey }}">{{ $pMeta['title'] }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
                    <div class="min-w-0">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Version / Take Name (Optional)</label>
                        <input type="text" name="version_label" placeholder="e.g. Fr. Joseph, Choir Take 2" class="pyc-input w-full py-2 text-xs bg-white">
                    </div>
                    <div class="min-w-0">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Voice Group / Pack (Optional)</label>
                        <input type="text" name="voice_group" list="pycVoiceGroupsList" placeholder="e.g. Parish Choir, Youth Pack" class="pyc-input w-full py-2 text-xs bg-white">
                        <datalist id="pycVoiceGroupsList">
                            @foreach($voiceGroups ?? [] as $vg)
                                <option value="{{ $vg }}"></option>
                            @endforeach
                        </datalist>
                    </div>
                    <div class="pb-1.5">
                        <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
                            <input type="checkbox" name="make_active" value="1" checked class="rounded border-slate-300 text-[#0F2D59]">
                            <span>Set as Active Version for this Prayer</span>
                        </label>
                    </div>
                </div>

                <!-- Prayer Script Teleprompter -->
                <div class="rounded-xl bg-white border border-slate-200 p-4 space-y-1.5 shadow-2xs">
                    <div class="flex items-center justify-between text-[10px] font-extrabold uppercase tracking-wider text-[#1E549F]">
                        <span>Reading Teleprompter</span>
                        <span id="pycTeleprompterTitle"></span>
                    </div>
                    <p id="pycTeleprompterText" class="text-xs sm:text-sm leading-relaxed text-slate-700"></p>
                </div>

                <!-- Modern In-App Microphone Recorder + Drag & Drop Upload -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-stretch">
                    <div class="lg:col-span-7 rounded-2xl bg-gradient-to-br from-[#071B3A] via-[#0B2545] to-[#133868] text-white p-5 space-y-3.5 flex flex-col justify-between shadow-md">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span id="pycRecStatusDot" class="h-2.5 w-2.5 rounded-full bg-slate-400"></span>
                                <span class="text-xs font-extrabold text-[#F5C542]">In-App Voice Recorder</span>
                                <span id="pycRecBadge" class="px-2 py-0.5 rounded-full bg-white/10 text-[10px] font-bold text-sky-100">Ready</span>
                            </div>
                            <span id="pycRecTimer" class="font-mono text-base font-extrabold text-white tracking-wider">00:00</span>
                        </div>

                        <!-- Microphone Input Selector -->
                        <div class="flex items-center gap-2 text-[11px]">
                            <label for="pycRecMicSelect" class="text-sky-200 font-semibold shrink-0">Mic:</label>
                            <select id="pycRecMicSelect" class="w-full rounded-lg bg-white/10 border border-white/20 text-white text-[11px] px-2.5 py-1 focus:outline-none">
                                <option value="" class="text-slate-900">Default System Microphone</option>
                            </select>
                        </div>

                        <!-- Real-Time Animated Waveform Canvas -->
                        <div class="rounded-xl bg-slate-950/50 border border-white/10 px-3 py-2">
                            <canvas id="pycRecWaveCanvas" width="420" height="56" class="w-full h-14 block"></canvas>
                        </div>

                        <!-- Transport Controls -->
                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button" id="pycRecStartBtn" onclick="pycStartRecording()"
                                    class="inline-flex items-center gap-1.5 rounded-full bg-rose-600 hover:bg-rose-500 disabled:opacity-40 text-white px-4 py-2 text-xs font-extrabold cursor-pointer transition shadow-xs">
                                <span class="h-2 w-2 rounded-full bg-white"></span>
                                <span>Record</span>
                            </button>
                            <button type="button" id="pycRecPauseBtn" onclick="pycTogglePauseRecording()" disabled
                                    class="inline-flex items-center gap-1.5 rounded-full bg-amber-500/90 hover:bg-amber-400 disabled:opacity-40 text-[#0B2545] px-3.5 py-2 text-xs font-extrabold cursor-pointer transition">
                                <span id="pycRecPauseLabel">Pause</span>
                            </button>
                            <button type="button" id="pycRecStopBtn" onclick="pycStopRecording()" disabled
                                    class="inline-flex items-center gap-1.5 rounded-full bg-white/15 hover:bg-white/25 disabled:opacity-40 text-white px-3.5 py-2 text-xs font-bold cursor-pointer transition">
                                <span>Stop</span>
                            </button>
                            <button type="button" id="pycRecDiscardBtn" onclick="pycDiscardRecording()"
                                    class="hidden ml-auto text-[11px] font-bold text-rose-300 hover:underline cursor-pointer">
                                Discard Take
                            </button>
                        </div>

                        <div id="pycRecPreviewActions" class="hidden pt-1 space-y-2 border-t border-white/10">
                            <audio id="pycRecPreview" controls class="w-full h-8"></audio>
                            <div class="flex flex-wrap items-center gap-2">
                                <button type="button" id="pycRecPlayBtn" onclick="pycTogglePreviewPlayback()"
                                        class="inline-flex items-center gap-1.5 rounded-full bg-sky-500 hover:bg-sky-400 text-[#0B2545] px-3.5 py-1.5 text-xs font-extrabold cursor-pointer transition">
                                    <span id="pycRecPlayLabel">Play Take</span>
                                </button>
                                <button type="button" id="pycRecSaveBtn" onclick="pycSaveRecordedTake()"
                                        class="inline-flex items-center gap-1.5 rounded-full bg-emerald-500 hover:bg-emerald-400 text-[#0B2545] px-4 py-1.5 text-xs font-extrabold cursor-pointer transition shadow-xs">
                                    <span>Save Recording</span>
                                </button>
                            </div>
                        </div>
                        <p id="pycRecError" class="hidden text-[11px] font-semibold text-rose-300 leading-snug"></p>
                    </div>

                    <div class="lg:col-span-5 rounded-2xl bg-white border border-slate-200 p-4 flex flex-col justify-between space-y-3">
                        <div id="pycAudioDropzone"
                             onclick="document.getElementById('pycStudioAudioFile').click()"
                             ondragover="event.preventDefault(); this.classList.add('border-[#1E549F]', 'bg-sky-50/70');"
                             ondragleave="this.classList.remove('border-[#1E549F]', 'bg-sky-50/70');"
                             ondrop="pycHandleAudioDrop(event)"
                             class="flex-1 rounded-xl border-2 border-dashed border-slate-300 hover:border-[#1E549F] hover:bg-sky-50/40 p-4 flex flex-col items-center justify-center text-center gap-1.5 cursor-pointer transition">
                            <svg class="h-7 w-7 text-[#1E549F]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M12 16.5V9.75m0 0 3 3m-3-3-3 3M6.75 19.5a4.5 4.5 0 0 1-1.41-8.775 5.25 5.25 0 0 1 10.233-2.33 3 3 0 0 1 3.758 3.848A3.752 3.752 0 0 1 18 19.5H6.75Z"/></svg>
                            <p class="text-xs font-extrabold text-[#0B2545]">Click or Drag Audio File</p>
                            <p class="text-[10px] text-slate-500">MP3, WAV, M4A, OGG, or WEBM (max 10MB)</p>
                            <input id="pycStudioAudioFile" type="file" name="audio_file" accept=".mp3,.wav,.m4a,.ogg,.webm,audio/*" required
                                   onchange="pycUpdateFileLabel()" class="sr-only">
                            <p id="pycAttachedStatus" class="text-[11px] font-semibold text-slate-500 mt-1">Record on the left or drop a file here.</p>
                        </div>
                        <button type="submit" class="btn-pyc-primary w-full py-2.5 text-xs">Save Recording to Studio</button>
                    </div>
                </div>
            </form>

            <script>
                (function () {
                    const prayers = @json($studioPrayers ?? $rosaryCorePrayers);
                    let mediaRecorder = null;
                    let audioChunks = [];
                    let recStream = null;
                    let timerInt = null;
                    let meterFrame = null;
                    let audioCtx = null;
                    let startMs = 0;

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

                    function escHtml(str) {
                        return str.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
                    }

                    window.pycUpdateTeleprompter = function () {
                        const key = document.getElementById('pycStudioPrayerKey').value;
                        const lang = document.getElementById('pycStudioLang').value;
                        const profile = document.getElementById('pycStudioProfile')?.value || 'leader';
                        const p = prayers[key];
                        if (!p) return;
                        document.getElementById('pycTeleprompterTitle').textContent = lang === 'la' ? p.latinTitle : p.title;
                        const fullText = lang === 'la' ? p.latin : p.english;
                        const parts = splitCallAndResponse(fullText, lang === 'la');
                        const el = document.getElementById('pycTeleprompterText');
                        if (parts.length > 1) {
                            if (profile === 'leader') {
                                el.innerHTML =
                                    `<span class="inline-block mb-1 px-2 py-0.5 rounded-full bg-sky-100 text-[#0F2D59] text-[10px] font-bold uppercase tracking-wider">Read Leader Part (1st Half Only)</span><br>` +
                                    `<span class="font-semibold text-slate-900">${escHtml(parts[0])}</span>` +
                                    `<span class="block mt-2 pt-2 border-t border-slate-100 text-[11px] text-slate-400 italic">Stop here — Congregation responds: "${escHtml(parts[1])}"</span>`;
                            } else {
                                el.innerHTML =
                                    `<span class="inline-block mb-1 px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold uppercase tracking-wider">Read Congregation Response (2nd Half Only)</span><br>` +
                                    `<span class="block mb-2 pb-2 border-b border-slate-100 text-[11px] text-slate-400 italic">Leader cue: "${escHtml(parts[0])}"</span>` +
                                    `<span class="font-semibold text-slate-900">${escHtml(parts[1])}</span>`;
                            }
                        } else {
                            el.textContent = fullText;
                        }
                    };

                    function fmtTime(sec) {
                        const m = Math.floor(sec / 60);
                        const s = sec % 60;
                        return `${m < 10 ? '0' + m : m}:${s < 10 ? '0' + s : s}`;
                    }

                    let elapsedBeforePauseMs = 0;

                    function setRecStatus(mode) {
                        const dot = document.getElementById('pycRecStatusDot');
                        const badge = document.getElementById('pycRecBadge');
                        if (mode === 'recording') {
                            dot.className = 'h-2.5 w-2.5 rounded-full bg-rose-500 animate-pulse';
                            badge.textContent = 'Recording';
                            badge.className = 'px-2 py-0.5 rounded-full bg-rose-500/20 text-[10px] font-bold text-rose-200';
                        } else if (mode === 'paused') {
                            dot.className = 'h-2.5 w-2.5 rounded-full bg-amber-400';
                            badge.textContent = 'Paused';
                            badge.className = 'px-2 py-0.5 rounded-full bg-amber-400/20 text-[10px] font-bold text-amber-200';
                        } else if (mode === 'recorded') {
                            dot.className = 'h-2.5 w-2.5 rounded-full bg-emerald-400';
                            badge.textContent = 'Ready to Save';
                            badge.className = 'px-2 py-0.5 rounded-full bg-emerald-400/20 text-[10px] font-bold text-emerald-200';
                        } else {
                            dot.className = 'h-2.5 w-2.5 rounded-full bg-slate-400';
                            badge.textContent = 'Ready';
                            badge.className = 'px-2 py-0.5 rounded-full bg-white/10 text-[10px] font-bold text-sky-100';
                        }
                    }

                    function clearWaveCanvas() {
                        const canvas = document.getElementById('pycRecWaveCanvas');
                        if (!canvas) return;
                        const ctx2d = canvas.getContext('2d');
                        ctx2d.clearRect(0, 0, canvas.width, canvas.height);
                        ctx2d.fillStyle = 'rgba(148, 163, 184, 0.28)';
                        const mid = canvas.height / 2;
                        for (let x = 4; x < canvas.width; x += 8) {
                            ctx2d.fillRect(x, mid - 2, 4, 4);
                        }
                    }

                    async function populateMicrophones() {
                        if (!navigator.mediaDevices?.enumerateDevices) return;
                        try {
                            const devices = await navigator.mediaDevices.enumerateDevices();
                            const mics = devices.filter(d => d.kind === 'audioinput');
                            const sel = document.getElementById('pycRecMicSelect');
                            if (!sel || mics.length === 0) return;
                            const prev = sel.value;
                            sel.innerHTML = mics.map((m, idx) =>
                                `<option value="${m.deviceId}" class="text-slate-900">${m.label || 'Microphone ' + (idx + 1)}</option>`
                            ).join('');
                            if (prev && [...sel.options].some(o => o.value === prev)) sel.value = prev;
                        } catch (_) {}
                    }

                    function stopStreams() {
                        clearInterval(timerInt);
                        cancelAnimationFrame(meterFrame);
                        if (recStream) {
                            recStream.getTracks().forEach(t => t.stop());
                            recStream = null;
                        }
                        if (audioCtx) {
                            audioCtx.close().catch(() => {});
                            audioCtx = null;
                        }
                        clearWaveCanvas();
                    }

                    window.pycUpdateFileLabel = function () {
                        const input = document.getElementById('pycStudioAudioFile');
                        const status = document.getElementById('pycAttachedStatus');
                        if (input.files && input.files.length > 0) {
                            const f = input.files[0];
                            status.textContent = `Attached: ${f.name} (${(f.size / 1024).toFixed(1)} KB)`;
                            status.className = 'text-[11px] font-bold text-emerald-700 mt-1';
                        }
                    };

                    window.pycHandleAudioDrop = function (e) {
                        e.preventDefault();
                        document.getElementById('pycAudioDropzone').classList.remove('border-[#1E549F]', 'bg-sky-50/70');
                        if (e.dataTransfer?.files?.length) {
                            document.getElementById('pycStudioAudioFile').files = e.dataTransfer.files;
                            pycUpdateFileLabel();
                        }
                    };

                    window.pycStartRecording = async function () {
                        const errEl = document.getElementById('pycRecError');
                        errEl.classList.add('hidden');
                        errEl.textContent = '';

                        if (!window.isSecureContext && !['localhost', '127.0.0.1'].includes(location.hostname)) {
                            errEl.textContent = 'Microphone recording requires HTTPS or localhost.';
                            errEl.classList.remove('hidden');
                            return;
                        }

                        if (!navigator.mediaDevices?.getUserMedia || typeof MediaRecorder === 'undefined') {
                            errEl.textContent = 'In-app audio recording is not supported in this browser. Please upload an audio file instead.';
                            errEl.classList.remove('hidden');
                            return;
                        }

                        try {
                            const micId = document.getElementById('pycRecMicSelect')?.value;
                            const audioConstraint = micId ? { deviceId: { ideal: micId } } : true;
                            recStream = await navigator.mediaDevices.getUserMedia({ audio: audioConstraint });
                            populateMicrophones();
                            audioChunks = [];
                            elapsedBeforePauseMs = 0;

                            const candidates = [
                                'audio/webm;codecs=opus',
                                'audio/webm',
                                'audio/ogg;codecs=opus',
                                'audio/mp4',
                            ];
                            const mime = candidates.find(t => {
                                try { return MediaRecorder.isTypeSupported(t); } catch (_) { return false; }
                            }) || '';

                            mediaRecorder = mime ? new MediaRecorder(recStream, { mimeType: mime }) : new MediaRecorder(recStream);

                            mediaRecorder.ondataavailable = (e) => {
                                if (e.data && e.data.size > 0) audioChunks.push(e.data);
                            };

                            mediaRecorder.onerror = (e) => {
                                stopStreams();
                                setRecStatus('ready');
                                errEl.textContent = 'Recorder error: ' + (e?.error?.message || 'Unable to capture audio.');
                                errEl.classList.remove('hidden');
                                document.getElementById('pycRecStartBtn').disabled = false;
                                document.getElementById('pycRecPauseBtn').disabled = true;
                                document.getElementById('pycRecStopBtn').disabled = true;
                            };

                            mediaRecorder.onstop = () => {
                                stopStreams();
                                if (audioChunks.length === 0) {
                                    setRecStatus('ready');
                                    errEl.textContent = 'No audio data was captured. Check that your microphone is not muted or in use by another app.';
                                    errEl.classList.remove('hidden');
                                    return;
                                }

                                const rawType = mediaRecorder.mimeType || mime || 'audio/webm';
                                const cleanType = rawType.split(';')[0] || 'audio/webm';
                                const ext = cleanType.includes('ogg') ? 'ogg' : (cleanType.includes('mp4') ? 'm4a' : 'webm');
                                const blob = new Blob(audioChunks, { type: cleanType });
                                const file = new File([blob], `rosary-recording.${ext}`, { type: cleanType });

                                const dt = new DataTransfer();
                                dt.items.add(file);
                                document.getElementById('pycStudioAudioFile').files = dt.files;

                                const preview = document.getElementById('pycRecPreview');
                                preview.src = URL.createObjectURL(blob);
                                preview.onended = () => {
                                    document.getElementById('pycRecPlayLabel').textContent = 'Play Take';
                                };
                                document.getElementById('pycRecPreviewActions').classList.remove('hidden');
                                document.getElementById('pycRecPlayLabel').textContent = 'Play Take';
                                document.getElementById('pycRecDiscardBtn').classList.remove('hidden');
                                document.getElementById('pycAttachedStatus').textContent = `Recorded audio attached (${(blob.size / 1024).toFixed(1)} KB). Click Save Recording to Studio.`;
                                document.getElementById('pycAttachedStatus').className = 'text-[11px] font-bold text-emerald-700 mt-1';
                                setRecStatus('recorded');
                            };

                            // Live Animated Waveform Canvas
                            const AudioCtx = window.AudioContext || window.webkitAudioContext;
                            if (AudioCtx) {
                                audioCtx = new AudioCtx();
                                if (audioCtx.state === 'suspended') {
                                    await audioCtx.resume().catch(() => {});
                                }
                                const src = audioCtx.createMediaStreamSource(recStream);
                                const analyser = audioCtx.createAnalyser();
                                analyser.fftSize = 128;
                                src.connect(analyser);
                                const data = new Uint8Array(analyser.frequencyBinCount);
                                const canvas = document.getElementById('pycRecWaveCanvas');
                                const ctx2d = canvas.getContext('2d');

                                const drawWave = () => {
                                    if (!mediaRecorder || mediaRecorder.state === 'inactive') return;
                                    analyser.getByteFrequencyData(data);
                                    ctx2d.clearRect(0, 0, canvas.width, canvas.height);
                                    const barCount = Math.floor(canvas.width / 8);
                                    const mid = canvas.height / 2;

                                    for (let i = 0; i < barCount; i++) {
                                        const val = mediaRecorder.state === 'paused' ? 6 : (data[i % data.length] || 0);
                                        const h = Math.max(4, Math.round((val / 255) * (canvas.height - 8)));
                                        ctx2d.fillStyle = i % 3 === 0 ? '#F5C542' : '#38BDF8';
                                        ctx2d.fillRect(i * 8 + 2, mid - h / 2, 4, h);
                                    }
                                    meterFrame = requestAnimationFrame(drawWave);
                                };
                                meterFrame = requestAnimationFrame(drawWave);
                            }

                            mediaRecorder.start(250);
                            startMs = Date.now();
                            document.getElementById('pycRecTimer').textContent = '00:00';
                            timerInt = setInterval(() => {
                                const totalSec = Math.floor((elapsedBeforePauseMs + (mediaRecorder.state === 'recording' ? (Date.now() - startMs) : 0)) / 1000);
                                document.getElementById('pycRecTimer').textContent = fmtTime(totalSec);
                            }, 250);

                            setRecStatus('recording');
                            document.getElementById('pycRecStartBtn').disabled = true;
                            document.getElementById('pycRecPauseBtn').disabled = false;
                            document.getElementById('pycRecPauseLabel').textContent = 'Pause';
                            document.getElementById('pycRecStopBtn').disabled = false;
                            document.getElementById('pycRecPreviewActions').classList.add('hidden');
                        } catch (err) {
                            stopStreams();
                            setRecStatus('ready');
                            const msg = err && err.name
                                ? `${err.name}: ${err.message || 'Microphone error.'}`
                                : 'Unable to access microphone. Please check browser/OS microphone permissions or upload a file.';
                            errEl.textContent = msg;
                            errEl.classList.remove('hidden');
                            document.getElementById('pycRecStartBtn').disabled = false;
                            document.getElementById('pycRecPauseBtn').disabled = true;
                            document.getElementById('pycRecStopBtn').disabled = true;
                        }
                    };

                    window.pycTogglePauseRecording = function () {
                        if (!mediaRecorder) return;
                        if (mediaRecorder.state === 'recording') {
                            elapsedBeforePauseMs += (Date.now() - startMs);
                            mediaRecorder.pause();
                            document.getElementById('pycRecPauseLabel').textContent = 'Resume';
                            setRecStatus('paused');
                        } else if (mediaRecorder.state === 'paused') {
                            startMs = Date.now();
                            mediaRecorder.resume();
                            document.getElementById('pycRecPauseLabel').textContent = 'Pause';
                            setRecStatus('recording');
                        }
                    };

                    window.pycStopRecording = function () {
                        if (mediaRecorder && (mediaRecorder.state === 'recording' || mediaRecorder.state === 'paused')) {
                            mediaRecorder.stop();
                        }
                        document.getElementById('pycRecStartBtn').disabled = false;
                        document.getElementById('pycRecPauseBtn').disabled = true;
                        document.getElementById('pycRecPauseLabel').textContent = 'Pause';
                        document.getElementById('pycRecStopBtn').disabled = true;
                    };

                    window.pycTogglePreviewPlayback = function () {
                        const preview = document.getElementById('pycRecPreview');
                        const lbl = document.getElementById('pycRecPlayLabel');
                        if (!preview || !preview.src) return;
                        if (preview.paused) {
                            preview.play();
                            lbl.textContent = 'Pause Take';
                        } else {
                            preview.pause();
                            lbl.textContent = 'Play Take';
                        }
                    };

                    window.pycSaveRecordedTake = function () {
                        const form = document.getElementById('pycStudioForm');
                        const input = document.getElementById('pycStudioAudioFile');
                        if (!input?.files?.length) return;
                        const btn = document.getElementById('pycRecSaveBtn');
                        if (btn) {
                            btn.disabled = true;
                            btn.textContent = 'Saving...';
                        }
                        form.submit();
                    };

                    window.pycDiscardRecording = function () {
                        const preview = document.getElementById('pycRecPreview');
                        preview.pause();
                        preview.src = '';
                        document.getElementById('pycRecPreviewActions').classList.add('hidden');
                        document.getElementById('pycRecPlayLabel').textContent = 'Play Take';
                        document.getElementById('pycRecDiscardBtn').classList.add('hidden');
                        document.getElementById('pycStudioAudioFile').value = '';
                        document.getElementById('pycRecTimer').textContent = '00:00';
                        document.getElementById('pycAttachedStatus').textContent = 'Record on the left or drop a file here.';
                        document.getElementById('pycAttachedStatus').className = 'text-[11px] font-semibold text-slate-500 mt-1';
                        setRecStatus('ready');
                    };

                    clearWaveCanvas();
                    populateMicrophones();
                    pycUpdateTeleprompter();
                })();
            </script>

            @if(!empty($voiceGroups))
                <div class="rounded-xl border border-sky-200 bg-sky-50/70 p-3.5 flex flex-wrap items-center justify-between gap-2">
                    <span class="text-xs font-extrabold text-[#0F2D59]">Activate a Voice Group / Pack (All Prayers in Group):</span>
                    <div class="flex flex-wrap items-center gap-2">
                        @foreach($voiceGroups as $vg)
                            <form method="POST" action="{{ route('admin.rosary-studio.groups.activate') }}" class="inline">
                                @csrf
                                <input type="hidden" name="voice_group" value="{{ $vg }}">
                                <button type="submit" class="px-3 py-1.5 rounded-lg bg-[#0F2D59] text-white text-[11px] font-bold hover:bg-[#1E549F] cursor-pointer">
                                    Use Group: {{ $vg }}
                                </button>
                            </form>
                        @endforeach
                    </div>
                </div>
            @endif

            @if(!empty($parishRecordings))
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                    @foreach($parishRecordings as $slotKey => $rec)
                        @php
                            $pTitle = ($studioPrayers ?? $rosaryCorePrayers)[$rec['prayer_key']]['title'] ?? $rec['prayer_key'];
                            $isRecActive = array_key_exists('is_active', $rec) ? (bool) $rec['is_active'] : true;
                        @endphp
                        <div class="rounded-xl border {{ $isRecActive ? 'border-emerald-300 bg-emerald-50/20' : 'border-slate-200 bg-white' }} p-3.5 space-y-2">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <p class="text-xs font-extrabold text-[#0B2545]">{{ $pTitle }}</p>
                                        @if($isRecActive)
                                            <span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[9px] font-extrabold uppercase">Active</span>
                                        @endif
                                    </div>
                                    <p class="text-[10px] font-semibold text-[#1E549F] uppercase mt-0.5">
                                        {{ ($rec['profile'] ?? '') === 'response' ? 'Congregation / Response' : 'Lead Voice' }}
                                        &bull; {{ strtoupper((string) ($rec['lang'] ?? 'en')) }}
                                        @if(!empty($rec['version_label'])) &bull; {{ $rec['version_label'] }} @endif
                                    </p>
                                    @if(!empty($rec['voice_group']))
                                        <span class="inline-block mt-1 px-2 py-0.5 rounded-full bg-sky-100 text-[#0F2D59] text-[10px] font-bold">
                                            Group: {{ $rec['voice_group'] }}
                                        </span>
                                    @endif
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    @if(!$isRecActive)
                                        <form method="POST" action="{{ route('admin.rosary-studio.audio.activate') }}">
                                            @csrf
                                            <input type="hidden" name="recording_key" value="{{ $slotKey }}">
                                            <button type="submit" class="px-2 py-1 rounded-lg bg-[#0F2D59] text-white text-[10px] font-bold hover:bg-[#1E549F] cursor-pointer">
                                                Use Version
                                            </button>
                                        </form>
                                    @endif
                                    <form method="POST" action="{{ route('admin.rosary-studio.audio.destroy') }}">
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="slot_key" value="{{ $slotKey }}">
                                        <button type="submit" class="text-[11px] font-bold text-rose-600 hover:underline cursor-pointer">Delete</button>
                                    </form>
                                </div>
                            </div>
                            <audio controls preload="none" src="{{ \App\Support\Shared\PublicStorage::url($rec['path']) }}" class="w-full h-8"></audio>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="rounded-xl border border-dashed border-slate-300 p-6 text-center text-xs text-slate-500">
                    No church voice recordings uploaded yet. Upload your first MP3 above to enable authentic parishioner voices on the Rosary.
                </div>
            @endif
        </div>

        <!-- Right 4 Cols: Studio HD Voice Synthesis & Coverage Checklist -->
        <div class="lg:col-span-4 space-y-6">
            <div class="pyc-card p-6 space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-base font-extrabold text-slate-900">Default Voices &amp; Studio HD</h2>
                    @if($hasRosaryOpenAiKey)
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">Studio HD Active</span>
                    @elseif(!empty($neuralEnabled))
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">Human Voices Active</span>
                    @else
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">Browser &amp; Recorded Only</span>
                    @endif
                </div>
                <p class="text-xs text-slate-500 leading-relaxed">
                    Choose the default human voices used across the Interactive Rosary, Daily Readings, and Angelus.
                    @if(empty($neuralEnabled) && !$hasRosaryOpenAiKey)
                        <span class="block mt-1 text-amber-700 font-semibold">Server-side Natural Human TTS (<code>edge-tts</code>) is not installed on this host, so Natural Human selections fall back to browser voices. Upload parish recordings or add a Studio HD API key for server-rendered audio.</span>
                    @else
                        Optionally add a Cloud Voice Synthesis API key for Studio HD voices (Onyx, Nova, Echo, Shimmer, Fable).
                    @endif
                </p>
                <form method="POST" action="{{ route('admin.rosary-studio.settings') }}" class="space-y-3">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Default Rosary Leader Voice (Human Only)</label>
                        <select name="default_leader_voice" class="pyc-input py-2 text-xs bg-white">
                            @foreach([
                                '' => 'Auto-Select Best Human Voice',
                                'church:leader' => 'Church Leader Voice (Active Recorded Set)',
                                'neural:ryan' => 'Natural Human — Fr. Ryan (Male)',
                                'neural:sonia' => 'Natural Human — Sr. Sonia (Female)',
                                'neural:guy' => 'Natural Human — Brother Guy (Calm Male)',
                                'neural:aria' => 'Natural Human — Aria (Warm Female)',
                                'studio:onyx' => 'Studio HD — Fr. Thomas / Onyx (Male)',
                                'studio:nova' => 'Studio HD — Sr. Clara / Nova (Female)',
                                'studio:echo' => 'Studio HD — Daniel / Echo (Male)',
                                'studio:shimmer' => 'Studio HD — Mary / Shimmer (Female)',
                            ] as $vKey => $vLabel)
                                <option value="{{ $vKey }}" @selected(($defaultLeaderVoice ?? '') === $vKey)>{{ $vLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Default Response Voice (2nd Half)</label>
                        <select name="default_response_voice" class="pyc-input py-2 text-xs bg-white">
                            @foreach([
                                'chorus:congregation' => 'Choir / Congregation Chorus (3-Voice Human Unison)',
                                'church:response' => 'Church Choir / Congregation (Active Recorded Set)',
                                'solo' => 'Same as Leader (Solo)',
                                'neural:sonia' => 'Natural Human — Sr. Sonia (Female)',
                                'neural:aria' => 'Natural Human — Aria (Warm Female)',
                                'neural:ryan' => 'Natural Human — Fr. Ryan (Male)',
                                'studio:alloy' => 'Studio HD — Congregation Blend (Alloy)',
                                'studio:shimmer' => 'Studio HD — Mary / Shimmer (Female)',
                            ] as $vKey => $vLabel)
                                <option value="{{ $vKey }}" @selected(($defaultResponseVoice ?? 'chorus:congregation') === $vKey)>{{ $vLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Default Bible Reader Voice (Human Only)</label>
                        <select name="default_bible_voice" class="pyc-input py-2 text-xs bg-white">
                            @foreach([
                                'church:bible' => 'Church Bible Reader (Active Recorded Set)',
                                'neural:ryan' => 'Natural Human — Fr. Ryan (Male)',
                                'neural:sonia' => 'Natural Human — Sr. Sonia (Female)',
                                'neural:guy' => 'Natural Human — Brother Guy (Calm Male)',
                                'neural:aria' => 'Natural Human — Aria (Warm Female)',
                                'studio:onyx' => 'Studio HD — Fr. Thomas / Onyx (Male)',
                                'studio:nova' => 'Studio HD — Sr. Clara / Nova (Female)',
                                'studio:echo' => 'Studio HD — Daniel / Echo (Male)',
                                'studio:shimmer' => 'Studio HD — Mary / Shimmer (Female)',
                                'studio:fable' => 'Studio HD — Cantor / Fable (Expressive)',
                            ] as $vKey => $vLabel)
                                <option value="{{ $vKey }}" @selected(($defaultBibleVoice ?? 'neural:ryan') === $vKey)>{{ $vLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Default Angelus Voice (Human Only)</label>
                        <select name="default_angelus_voice" class="pyc-input py-2 text-xs bg-white">
                            @foreach([
                                'church:angelus' => 'Church Angelus Voice (Active Recorded Set)',
                                'neural:sonia' => 'Natural Human — Sr. Sonia (Female)',
                                'neural:ryan' => 'Natural Human — Fr. Ryan (Male)',
                                'neural:aria' => 'Natural Human — Aria (Warm Female)',
                                'neural:guy' => 'Natural Human — Brother Guy (Calm Male)',
                                'studio:nova' => 'Studio HD — Sr. Clara / Nova (Female)',
                                'studio:onyx' => 'Studio HD — Fr. Thomas / Onyx (Male)',
                            ] as $vKey => $vLabel)
                                <option value="{{ $vKey }}" @selected(($defaultAngelusVoice ?? 'neural:sonia') === $vKey)>{{ $vLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <div class="flex items-center justify-between gap-2 mb-1">
                            <label class="block text-xs font-semibold text-slate-700">Voice Synthesis API Key (Optional)</label>
                            <span class="text-[10px] font-bold {{ $hasRosaryOpenAiKey ? 'text-emerald-700' : 'text-slate-400' }}">
                                {{ $hasRosaryOpenAiKey ? 'HD Key Set' : 'Optional' }}
                            </span>
                        </div>
                        <input type="password" name="rosary_openai_api_key" autocomplete="new-password"
                               placeholder="{{ $hasRosaryOpenAiKey ? '•••••••••••••••• (leave blank to keep)' : 'sk-...' }}"
                               class="pyc-input py-2 text-xs font-mono">
                    </div>
                    @if($hasRosaryOpenAiKey)
                        <label class="inline-flex items-center gap-2 text-xs text-rose-700 font-semibold cursor-pointer">
                            <input type="checkbox" name="clear_rosary_openai_api_key" value="1" class="rounded border-slate-300">
                            <span>Clear stored API key</span>
                        </label>
                    @endif
                    <button type="submit" class="btn-pyc-primary w-full py-2 text-xs">Save Studio Settings</button>
                </form>
            </div>

            <div class="pyc-card p-6 space-y-3">
                <h2 class="text-sm font-extrabold text-slate-900">Core Rosary Prayers Checklist</h2>
                <ul class="space-y-2 text-xs">
                    @foreach($rosaryCorePrayers as $pKey => $pMeta)
                        @php
                            $hasEn = collect($parishRecordings)->contains(fn ($r) => ($r['prayer_key'] ?? '') === $pKey && ($r['lang'] ?? 'en') === 'en');
                            $hasLa = collect($parishRecordings)->contains(fn ($r) => ($r['prayer_key'] ?? '') === $pKey && ($r['lang'] ?? 'en') === 'la');
                        @endphp
                        <li class="flex items-center justify-between py-1.5 border-b border-slate-100 last:border-0">
                            <span class="font-semibold text-slate-700">{{ $pMeta['title'] }}</span>
                            <div class="flex items-center gap-1 text-[10px] font-bold">
                                <span class="px-1.5 py-0.5 rounded {{ $hasEn ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-400' }}">EN</span>
                                <span class="px-1.5 py-0.5 rounded {{ $hasLa ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-400' }}">LA</span>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
@endcomponent
