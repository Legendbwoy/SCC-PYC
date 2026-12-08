@component('layouts.app', [
    'title' => 'Rosary & Voice Studio',
    'heading' => 'Rosary & Voice Studio',
    'subheading' => 'Upload real church human voice recordings or configure Studio HD TTS voices for the Interactive Rosary.',
])
    @slot('headerActions')
        <a href="{{ route('prayers') }}#rosary" target="_blank" class="btn-pyc-primary text-xs">
            <span>Open Interactive Rosary &rarr;</span>
        </a>
    @endslot

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Left 8 Cols: Church Human Voice Recordings -->
        <div class="lg:col-span-8 pyc-card p-6 space-y-5">
            <div>
                <h2 class="text-base font-extrabold text-slate-900">Church Rosary Voice Recordings (No API Required)</h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Upload MP3, WAV, M4A, or OGG recordings from church priests, choir members, or youth leaders. Uploaded prayers play automatically on the Interactive Rosary.
                </p>
            </div>

            <form method="POST" action="{{ route('admin.rosary-studio.audio.store') }}" enctype="multipart/form-data"
                  class="grid grid-cols-1 sm:grid-cols-12 gap-3.5 items-end bg-slate-50 border border-slate-200/80 rounded-2xl p-4">
                @csrf
                <div class="sm:col-span-3">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Voice Role</label>
                    <select name="profile" class="pyc-input py-2 text-xs bg-white">
                        <option value="leader">Church Leader Voice</option>
                        <option value="response">Church Response Voice</option>
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Language</label>
                    <select name="lang" class="pyc-input py-2 text-xs bg-white">
                        <option value="en">English</option>
                        <option value="la">Latin</option>
                    </select>
                </div>
                <div class="sm:col-span-3">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Rosary Prayer</label>
                    <select name="prayer_key" class="pyc-input py-2 text-xs bg-white">
                        @foreach($rosaryCorePrayers as $pKey => $pMeta)
                            <option value="{{ $pKey }}">{{ $pMeta['title'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sm:col-span-3">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Audio File (max 10MB)</label>
                    <input type="file" name="audio_file" accept=".mp3,.wav,.m4a,.ogg,audio/*" required
                           class="block w-full text-xs text-slate-600 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-[#0F2D59] file:text-white hover:file:bg-[#16407B]">
                </div>
                <div class="sm:col-span-1">
                    <button type="submit" class="btn-pyc-primary w-full py-2 text-xs">Upload</button>
                </div>
            </form>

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
