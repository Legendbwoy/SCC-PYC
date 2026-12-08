@component('layouts.app', [
    'title' => 'Rosary & Voice Studio',
    'heading' => 'Rosary & Voice Studio',
    'subheading' => 'Record live in-app or upload church human voice recordings, or configure Studio HD TTS voices for the Interactive Rosary.',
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
                <div class="grid grid-cols-1 sm:grid-cols-12 gap-3.5 items-end">
                    <div class="sm:col-span-4">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Voice Role</label>
                        <select name="profile" class="pyc-input py-2 text-xs bg-white">
                            <option value="leader">Church Leader Voice</option>
                            <option value="response">Church Choir / Congregation Response</option>
                        </select>
                    </div>
                    <div class="sm:col-span-3">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Language</label>
                        <select id="pycStudioLang" name="lang" onchange="pycUpdateTeleprompter()" class="pyc-input py-2 text-xs bg-white">
                            <option value="en">English</option>
                            <option value="la">Latin</option>
                        </select>
                    </div>
                    <div class="sm:col-span-5">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Rosary Prayer</label>
                        <select id="pycStudioPrayerKey" name="prayer_key" onchange="pycUpdateTeleprompter()" class="pyc-input py-2 text-xs bg-white">
                            @foreach($rosaryCorePrayers as $pKey => $pMeta)
                                <option value="{{ $pKey }}">{{ $pMeta['title'] }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- Prayer Script Teleprompter -->
                <div class="rounded-xl bg-white border border-slate-200 p-3.5 space-y-1">
                    <div class="flex items-center justify-between text-[10px] font-extrabold uppercase tracking-wider text-[#1E549F]">
                        <span>Reading Teleprompter</span>
                        <span id="pycTeleprompterTitle"></span>
                    </div>
                    <p id="pycTeleprompterText" class="text-xs leading-relaxed text-slate-700"></p>
                </div>

                <!-- In-App Microphone Recorder + File Upload -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5 items-stretch">
                    <div class="rounded-xl bg-[#0B2545] text-white p-4 space-y-3 flex flex-col justify-between">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-extrabold text-[#F5C542]">In-App Voice Recorder</span>
                            <span id="pycRecTimer" class="font-mono text-xs font-bold text-sky-200">00:00</span>
                        </div>

                        <!-- Live Level Meter -->
                        <div class="h-2 w-full rounded-full bg-white/10 overflow-hidden">
                            <div id="pycRecMeter" class="h-full bg-[#F5C542] transition-all duration-75" style="width: 0%"></div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button" id="pycRecStartBtn" onclick="pycStartRecording()"
                                    class="inline-flex items-center gap-1.5 rounded-full bg-rose-600 hover:bg-rose-700 text-white px-3.5 py-1.5 text-xs font-extrabold cursor-pointer transition">
                                <span class="h-2 w-2 rounded-full bg-white"></span>
                                <span>Record Live</span>
                            </button>
                            <button type="button" id="pycRecStopBtn" onclick="pycStopRecording()" disabled
                                    class="inline-flex items-center gap-1.5 rounded-full bg-white/15 hover:bg-white/25 disabled:opacity-40 text-white px-3.5 py-1.5 text-xs font-bold cursor-pointer transition">
                                <span>Stop</span>
                            </button>
                            <button type="button" id="pycRecDiscardBtn" onclick="pycDiscardRecording()" class="hidden text-[11px] font-bold text-rose-300 hover:underline cursor-pointer">
                                Discard
                            </button>
                        </div>

                        <audio id="pycRecPreview" controls class="hidden w-full h-8"></audio>
                    </div>

                    <div class="rounded-xl bg-white border border-slate-200 p-4 flex flex-col justify-between space-y-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Or Choose Audio File (max 10MB)</label>
                            <input id="pycStudioAudioFile" type="file" name="audio_file" accept=".mp3,.wav,.m4a,.ogg,.webm,audio/*" required
                                   class="block w-full text-xs text-slate-600 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-[#0F2D59] file:text-white hover:file:bg-[#16407B]">
                            <p id="pycAttachedStatus" class="text-[11px] text-slate-400 mt-1.5">Record above or select a file from your device.</p>
                        </div>
                        <button type="submit" class="btn-pyc-primary w-full py-2 text-xs">Save Recording to Studio</button>
                    </div>
                </div>
            </form>

            <script>
                (function () {
                    const prayers = @json($rosaryCorePrayers);
                    let mediaRecorder = null;
                    let audioChunks = [];
                    let recStream = null;
                    let timerInt = null;
                    let meterFrame = null;
                    let audioCtx = null;
                    let startMs = 0;

                    window.pycUpdateTeleprompter = function () {
                        const key = document.getElementById('pycStudioPrayerKey').value;
                        const lang = document.getElementById('pycStudioLang').value;
                        const p = prayers[key];
                        if (!p) return;
                        document.getElementById('pycTeleprompterTitle').textContent = lang === 'la' ? p.latinTitle : p.title;
                        document.getElementById('pycTeleprompterText').textContent = lang === 'la' ? p.latin : p.english;
                    };

                    function fmtTime(sec) {
                        const m = Math.floor(sec / 60);
                        const s = sec % 60;
                        return `${m < 10 ? '0' + m : m}:${s < 10 ? '0' + s : s}`;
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
                        document.getElementById('pycRecMeter').style.width = '0%';
                    }

                    window.pycStartRecording = async function () {
                        if (!navigator.mediaDevices?.getUserMedia || typeof MediaRecorder === 'undefined') {
                            alert('In-app audio recording is not supported in this browser. Please upload an audio file instead.');
                            return;
                        }
                        try {
                            recStream = await navigator.mediaDevices.getUserMedia({ audio: true });
                            audioChunks = [];

                            const mime = MediaRecorder.isTypeSupported('audio/webm;codecs=opus')
                                ? 'audio/webm;codecs=opus'
                                : (MediaRecorder.isTypeSupported('audio/webm') ? 'audio/webm' : '');
                            mediaRecorder = mime ? new MediaRecorder(recStream, { mimeType: mime }) : new MediaRecorder(recStream);

                            mediaRecorder.ondataavailable = (e) => {
                                if (e.data && e.data.size > 0) audioChunks.push(e.data);
                            };

                            mediaRecorder.onstop = () => {
                                stopStreams();
                                const blobType = mediaRecorder.mimeType || 'audio/webm';
                                const ext = blobType.includes('ogg') ? 'ogg' : (blobType.includes('mp4') ? 'm4a' : 'webm');
                                const blob = new Blob(audioChunks, { type: blobType });
                                const file = new File([blob], `rosary-recording.${ext}`, { type: blobType });

                                const dt = new DataTransfer();
                                dt.items.add(file);
                                document.getElementById('pycStudioAudioFile').files = dt.files;

                                const preview = document.getElementById('pycRecPreview');
                                preview.src = URL.createObjectURL(blob);
                                preview.classList.remove('hidden');
                                document.getElementById('pycRecDiscardBtn').classList.remove('hidden');
                                document.getElementById('pycAttachedStatus').textContent = `Recorded audio attached (${(blob.size / 1024).toFixed(1)} KB). Click Save Recording to Studio.`;
                                document.getElementById('pycAttachedStatus').className = 'text-[11px] font-bold text-emerald-700 mt-1.5';
                            };

                            // Live level meter
                            const AudioCtx = window.AudioContext || window.webkitAudioContext;
                            if (AudioCtx) {
                                audioCtx = new AudioCtx();
                                const src = audioCtx.createMediaStreamSource(recStream);
                                const analyser = audioCtx.createAnalyser();
                                analyser.fftSize = 256;
                                src.connect(analyser);
                                const data = new Uint8Array(analyser.frequencyBinCount);
                                const updateMeter = () => {
                                    if (!mediaRecorder || mediaRecorder.state !== 'recording') return;
                                    analyser.getByteFrequencyData(data);
                                    const avg = data.reduce((a, b) => a + b, 0) / data.length;
                                    document.getElementById('pycRecMeter').style.width = `${Math.min(100, Math.round(avg * 1.8))}%`;
                                    meterFrame = requestAnimationFrame(updateMeter);
                                };
                                meterFrame = requestAnimationFrame(updateMeter);
                            }

                            mediaRecorder.start();
                            startMs = Date.now();
                            document.getElementById('pycRecTimer').textContent = '00:00';
                            timerInt = setInterval(() => {
                                document.getElementById('pycRecTimer').textContent = fmtTime(Math.floor((Date.now() - startMs) / 1000));
                            }, 500);

                            document.getElementById('pycRecStartBtn').disabled = true;
                            document.getElementById('pycRecStopBtn').disabled = false;
                            document.getElementById('pycRecPreview').classList.add('hidden');
                        } catch (_) {
                            alert('Microphone access was denied. Please allow microphone permissions or upload a file.');
                        }
                    };

                    window.pycStopRecording = function () {
                        if (mediaRecorder && mediaRecorder.state === 'recording') {
                            mediaRecorder.stop();
                        }
                        document.getElementById('pycRecStartBtn').disabled = false;
                        document.getElementById('pycRecStopBtn').disabled = true;
                    };

                    window.pycDiscardRecording = function () {
                        const preview = document.getElementById('pycRecPreview');
                        preview.pause();
                        preview.src = '';
                        preview.classList.add('hidden');
                        document.getElementById('pycRecDiscardBtn').classList.add('hidden');
                        document.getElementById('pycStudioAudioFile').value = '';
                        document.getElementById('pycRecTimer').textContent = '00:00';
                        document.getElementById('pycAttachedStatus').textContent = 'Record above or select a file from your device.';
                        document.getElementById('pycAttachedStatus').className = 'text-[11px] text-slate-400 mt-1.5';
                    };

                    pycUpdateTeleprompter();
                })();
            </script>

            @if(!empty($parishRecordings))
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                    @foreach($parishRecordings as $slotKey => $rec)
                        @php
                            $pTitle = $rosaryCorePrayers[$rec['prayer_key']]['title'] ?? $rec['prayer_key'];
                        @endphp
                        <div class="rounded-xl border border-slate-200 bg-white p-3.5 space-y-2">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <p class="text-xs font-extrabold text-[#0B2545]">{{ $pTitle }}</p>
                                    <p class="text-[10px] font-semibold text-[#1E549F] uppercase">
                                        {{ ($rec['profile'] ?? '') === 'response' ? 'Church Response' : 'Church Leader' }} &bull; {{ strtoupper((string) ($rec['lang'] ?? 'en')) }}
                                    </p>
                                </div>
                                <form method="POST" action="{{ route('admin.rosary-studio.audio.destroy') }}">
                                    @csrf
                                    @method('DELETE')
                                    <input type="hidden" name="slot_key" value="{{ $slotKey }}">
                                    <button type="submit" class="text-[11px] font-bold text-rose-600 hover:underline cursor-pointer">Delete</button>
                                </form>
                            </div>
                            <audio controls preload="none" src="{{ asset('storage/'.$rec['path']) }}" class="w-full h-8"></audio>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="rounded-xl border border-dashed border-slate-300 p-6 text-center text-xs text-slate-500">
                    No church voice recordings uploaded yet. Upload your first MP3 above to enable authentic parishioner voices on the Rosary.
                </div>
            @endif
        </div>

        <!-- Right 4 Cols: Studio HD AI TTS & Coverage Checklist -->
        <div class="lg:col-span-4 space-y-6">
            <div class="pyc-card p-6 space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-base font-extrabold text-slate-900">Studio HD Voices (AI TTS)</h2>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $hasRosaryOpenAiKey ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                        {{ $hasRosaryOpenAiKey ? 'Active' : 'Not Configured' }}
                    </span>
                </div>
                <p class="text-xs text-slate-500 leading-relaxed">
                    Optionally configure an OpenAI API key to unlock Studio HD voices (*Onyx*, *Nova*, *Echo*, *Shimmer*, *Fable*). Generated prayers are cached permanently on disk.
                </p>
                <form method="POST" action="{{ route('admin.rosary-studio.settings') }}" class="space-y-3">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">OpenAI API Key</label>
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
                            $hasEn = isset($parishRecordings["leader:en:{$pKey}"]) || isset($parishRecordings["response:en:{$pKey}"]);
                            $hasLa = isset($parishRecordings["leader:la:{$pKey}"]) || isset($parishRecordings["response:la:{$pKey}"]);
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
