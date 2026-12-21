@component('layouts.app', [
    'title' => 'Church Youth Events',
    'heading' => 'Youth Events',
    'subheading' => 'Upcoming events & registrations.',
])
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        @forelse($events as $ev)
            @php
                $myReg = $ev->registrations->first();
                $isRegistered = $myReg && in_array($myReg->status, ['registered', 'attended'], true);
            @endphp
            <div class="pyc-card p-5 sm:p-6 space-y-4">
                <div class="flex flex-col sm:flex-row gap-5 items-start">
                    <x-pyc-event-banner :src="$ev->bannerUrl()" :alt="$ev->title" class="h-40 w-full sm:w-36" />

                    <div class="flex-1 min-w-0 space-y-2.5">
                        @php $evLifecycle = $ev->lifecycleStatus(); @endphp
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold {{ $evLifecycle['badge_class'] }}">
                                    {{ $evLifecycle['label'] }}
                                </span>
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $isRegistered ? 'bg-emerald-100 text-emerald-800' : 'bg-emerald-50 text-emerald-700' }}">
                                    {{ $isRegistered ? 'Registered (' . ucfirst($myReg->status) . ')' : ($evLifecycle['key'] === 'ended' ? 'Event Ended' : 'Open for Registration') }}
                                </span>
                            </div>
                            <span class="text-xs font-mono font-bold text-[#1E549F]">
                                {{ $ev->contributionCampaign ? $ev->contributionCampaign->amountMoney()->format() : 'Free Entry' }}
                            </span>
                        </div>

                        <h2 class="text-lg font-extrabold text-slate-900">{{ $ev->title }}</h2>

                        <div class="space-y-1 text-xs text-slate-600">
                            <p class="font-semibold text-slate-800">
                                {{ $ev->starts_at->timezone('Africa/Accra')->format('D, M j, Y • g:i A') }}
                            </p>
                            <p>{{ $ev->venue }}</p>
                        </div>

                        @if($ev->description)
                            <p class="text-xs text-slate-500 leading-relaxed">{{ $ev->description }}</p>
                        @endif

                        <div class="pt-2 flex flex-wrap items-center gap-3">
                            @if($isRegistered)
                                <span class="inline-flex items-center gap-1 text-xs font-bold text-emerald-700">&check; Seat Confirmed</span>
                                <button type="button"
                                        onclick="pycOpenEventPass(@js($ev->title), @js($ev->starts_at->timezone('Africa/Accra')->format('D, M j, Y • g:i A')), @js($ev->venue), @js($member?->fullName()), @js($member?->member_number), @js($myReg->passCode()))"
                                        class="inline-flex items-center gap-1.5 rounded-lg bg-[#0F2D59] hover:bg-[#16407B] text-white px-3 py-1.5 text-xs font-bold cursor-pointer transition">
                                    <span>View QR Pass</span>
                                </button>
                                @if($ev->allow_cancellation && $myReg->status === 'registered')
                                    <form method="POST"
                                          action="{{ route('member.events.cancel', $ev) }}"
                                          data-swal-confirm="Cancel your registration for {{ $ev->title }}?"
                                          data-swal-title="Cancel Event Registration"
                                          data-swal-confirm-text="Yes, Cancel Registration"
                                          data-swal-variant="danger">
                                        @csrf
                                        <button type="submit" class="inline-flex items-center gap-1 text-xs font-bold text-rose-600 hover:underline cursor-pointer">
                                            <x-pyc-icon name="x" />
                                            <span>Cancel Registration</span>
                                        </button>
                                    </form>
                                @endif
                            @elseif($ev->allow_registration && $member)
                                <form method="POST"
                                      action="{{ route('member.events.register', $ev) }}"
                                      data-swal-confirm="Confirm your registration for {{ $ev->title }}?"
                                      data-swal-title="Register for Event"
                                      data-swal-confirm-text="Yes, Register Now"
                                      data-swal-variant="approve">
                                    @csrf
                                    <button type="submit" class="btn-pyc-green px-6 py-2">
                                        <x-pyc-icon name="check" />
                                        <span>Register Now</span>
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>

                @if($ev->galleryPhotos->isNotEmpty())
                    <div class="pt-3 border-t border-slate-100 space-y-2">
                        <p class="text-xs font-bold text-slate-700">Event Gallery ({{ $ev->galleryPhotos->count() }})</p>
                        <div class="grid grid-cols-4 gap-2">
                            @foreach($ev->galleryPhotos->take(4) as $photo)
                                <a href="{{ $photo->url() }}" target="_blank" rel="noopener" class="aspect-[4/3] rounded-xl overflow-hidden bg-slate-100 block">
                                    <img src="{{ $photo->url() }}" alt="{{ $photo->caption ?? $ev->title }}" class="h-full w-full object-cover hover:scale-105 transition">
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        @empty
            <div class="lg:col-span-2 pyc-card p-10 text-center text-sm text-slate-400">
                No published events at this time.
            </div>
        @endforelse
    </div>

    <!-- QR Event Pass Modal -->
    <div id="pycEventPassModal"
         onclick="if (event.target === this) this.classList.add('hidden');"
         class="hidden fixed inset-0 z-50 bg-slate-950/60 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="w-full max-w-sm rounded-2xl bg-white shadow-2xl border border-slate-200 overflow-hidden">
            <div class="bg-[#0B2545] text-white px-5 py-4 flex items-center justify-between border-b-2 border-[#F5C542]">
                <div>
                    <p class="text-[10px] font-bold uppercase tracking-wider text-[#F5C542]">Official Event Pass</p>
                    <h3 id="pycPassEventTitle" class="text-sm font-extrabold"></h3>
                </div>
                <button type="button" onclick="document.getElementById('pycEventPassModal').classList.add('hidden');"
                        class="rounded-lg p-1 text-sky-200 hover:bg-white/10 hover:text-white cursor-pointer" aria-label="Close pass">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <div class="p-5 text-center space-y-3">
                <div class="mx-auto w-48 h-48 rounded-2xl border border-slate-200 bg-white p-2 flex items-center justify-center">
                    <img id="pycPassQrImg" src="" alt="Event Check-In QR Code" class="h-full w-full object-contain">
                </div>
                <div>
                    <p id="pycPassMemberName" class="text-sm font-extrabold text-[#0B2545]"></p>
                    <p id="pycPassMemberNo" class="text-xs font-mono text-[#1E549F]"></p>
                </div>
                <div class="rounded-xl bg-slate-50 border border-slate-200 px-3 py-2 text-xs">
                    <span class="block text-[10px] font-bold uppercase text-slate-400">Pass Code</span>
                    <span id="pycPassCode" class="font-mono font-extrabold text-slate-900 select-all"></span>
                </div>
                <p id="pycPassMeta" class="text-[11px] text-slate-500"></p>
            </div>
        </div>
    </div>

    <script>
        window.pycOpenEventPass = function (title, dateTime, venue, memberName, memberNo, passCode) {
            document.getElementById('pycPassEventTitle').textContent = title;
            document.getElementById('pycPassMemberName').textContent = memberName || '';
            document.getElementById('pycPassMemberNo').textContent = memberNo || '';
            document.getElementById('pycPassCode').textContent = passCode;
            document.getElementById('pycPassMeta').textContent = `${dateTime} • ${venue}`;
            document.getElementById('pycPassQrImg').src = `https://api.qrserver.com/v1/create-qr-code/?size=220x220&margin=8&data=${encodeURIComponent(passCode)}`;
            document.getElementById('pycEventPassModal').classList.remove('hidden');
        };
    </script>
@endcomponent
