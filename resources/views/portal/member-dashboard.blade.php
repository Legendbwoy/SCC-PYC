@php
    $firstName = explode(' ', trim((string) $user->name))[0] ?? $user->name;
    $hasArrears = isset($statement['arrears_due']) && $statement['arrears_due']->isPositive();
    $outstandingFormatted = isset($statement['total_outstanding']) ? $statement['total_outstanding']->format() : 'GHS 0.00';
    $totalBilledFormatted = isset($statement['total_billed']) ? $statement['total_billed']->format() : 'GHS 0.00';
    $totalPaidFormatted = isset($statement['total_paid']) ? $statement['total_paid']->format() : 'GHS 0.00';
    $arrearsFormatted = isset($statement['arrears_due']) ? $statement['arrears_due']->format() : 'GHS 0.00';
    $nameParts = preg_split('/\s+/', trim((string) $user->name)) ?: ['P'];
    $initials = strtoupper(substr($nameParts[0] ?? 'P', 0, 1) . substr($nameParts[1] ?? '', 0, 1));
    $memberGroups = $member?->groups ?? collect();
    $profileFields = [
        $member?->phone,
        $member?->email,
        $member?->address,
        $member?->emergency_contact_name,
        $member?->emergency_contact_phone,
        $member?->photo_path,
    ];
    $completedFields = collect($profileFields)->filter(fn ($v) => !empty($v))->count();
    $profileCompletion = $member ? (int) round(($completedFields / max(1, count($profileFields))) * 100) : 40;
@endphp

@component('layouts.app', [
    'title' => 'Dashboard',
    'heading' => "Welcome back, {$firstName}!",
    'subheading' => 'St. Cecilia Church Youth Council · Personal Member Portal',
])
    @slot('headerActions')
        <div class="pyc-card px-4 py-2.5 flex items-center gap-3">
            @if($member?->photoUrl() || $user->avatarUrl())
                <img src="{{ $member?->photoUrl() ?? $user->avatarUrl() }}" alt="{{ $user->name }}" class="h-9 w-9 rounded-full object-cover ring-2 ring-emerald-500/20 shrink-0">
            @else
                <div class="h-9 w-9 rounded-full bg-gradient-to-br from-[#0F2D59] to-[#1E549F] text-white font-bold text-xs flex items-center justify-center shrink-0">
                    {{ $initials }}
                </div>
            @endif
            <div class="leading-tight">
                <div class="flex items-center gap-2">
                    <span class="text-sm font-extrabold text-slate-900">{{ $user->name }}</span>
                    <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 text-[10px] font-bold capitalize">
                        {{ $member?->status ?? 'Active' }}
                    </span>
                </div>
                <p class="text-[11px] text-slate-500 font-mono">
                    Council ID: <strong class="text-[#0F2D59]">{{ $member?->member_number ?? 'Pending Assignment' }}</strong>
                </p>
            </div>
        </div>
    @endslot

    <!-- Secret Santa Assignment Banner -->
    @if(\App\Models\SecretSantaEntry::isEnabled())
    <div class="rounded-2xl bg-gradient-to-r from-[#7F1D1D] via-[#B91C1C] to-[#14532D] text-white border-2 border-[#F5C542] p-4 sm:p-5 shadow-md flex flex-wrap items-center justify-between gap-3">
        @if(!empty($secretSantaEntry) && $secretSantaEntry->assignedEntry)
            <div class="flex items-center gap-3 min-w-0">
                <div class="h-11 w-11 rounded-2xl bg-[#F5C542] text-[#081F3F] text-xl flex items-center justify-center shrink-0">&#127873;</div>
                <div class="min-w-0">
                    <p class="text-[10px] font-extrabold uppercase tracking-wider text-[#F5C542]">CYC Secret Santa &bull; Your Number #{{ $secretSantaEntry->chosen_number }}</p>
                    <p class="text-sm sm:text-base font-extrabold text-white truncate">
                        You are gifting: <span class="text-[#F5C542]">{{ $secretSantaEntry->assignedEntry->full_name }}</span> (#{{ $secretSantaEntry->assignedEntry->chosen_number }})
                    </p>
                </div>
            </div>
            <span class="px-3 py-1 rounded-full bg-white/15 border border-white/25 text-[11px] font-bold text-amber-100">
                Drawn {{ $secretSantaEntry->drawn_at?->diffForHumans() ?? 'recently' }}
            </span>
        @elseif(!empty($secretSantaEntry))
            <div class="flex items-center gap-3 min-w-0">
                <div class="h-11 w-11 rounded-2xl bg-[#F5C542] text-[#081F3F] text-xl flex items-center justify-center shrink-0">&#127876;</div>
                <div class="min-w-0">
                    <p class="text-[10px] font-extrabold uppercase tracking-wider text-[#F5C542]">CYC Secret Santa &bull; Your Number #{{ $secretSantaEntry->chosen_number }}</p>
                    <p class="text-xs sm:text-sm font-bold text-white">Your number is locked in! Tap below to draw your Secret Santa card.</p>
                </div>
            </div>
            <button type="button" onclick="window.pycOpenSecretSanta && window.pycOpenSecretSanta()"
                    class="px-4 py-2 rounded-xl bg-[#F5C542] text-[#081F3F] text-xs font-extrabold hover:bg-[#eab626] cursor-pointer shrink-0">
                Draw Card &rarr;
            </button>
        @else
            <div class="flex items-center gap-3 min-w-0">
                <div class="h-11 w-11 rounded-2xl bg-[#F5C542] text-[#081F3F] text-xl flex items-center justify-center shrink-0">&#127877;</div>
                <div class="min-w-0">
                    <p class="text-[10px] font-extrabold uppercase tracking-wider text-[#F5C542]">CYC Christmas Fellowship</p>
                    <p class="text-xs sm:text-sm font-bold text-white">Join the CYC Secret Santa draw and discover who you&apos;re gifting!</p>
                </div>
            </div>
            <button type="button" onclick="window.pycOpenSecretSanta && window.pycOpenSecretSanta()"
                    class="px-4 py-2 rounded-xl bg-[#F5C542] text-[#081F3F] text-xs font-extrabold hover:bg-[#eab626] cursor-pointer shrink-0">
                Join Secret Santa &rarr;
            </button>
        @endif
    </div>
    @endif

    @if(!empty($streakSummary))
        @php
            $todaySources = $streakSummary['today_sources'] ?? [];
            $streakAliveToday = ! empty($streakSummary['checked_in_today']);
        @endphp
        <div class="pyc-card p-4 sm:p-5 border-l-4 border-l-[#F5C542] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-3.5 min-w-0">
                <div class="h-12 w-12 rounded-2xl bg-gradient-to-br from-amber-400 to-orange-500 text-white text-2xl flex items-center justify-center shadow-sm shrink-0">
                    &#128293;
                </div>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <p class="text-sm sm:text-base font-extrabold text-slate-900">
                            {{ (int) ($streakSummary['current_streak'] ?? 0) }}-Day Faith Streak
                        </p>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ $streakAliveToday ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                            {{ $streakAliveToday ? 'Active Today' : 'Check in Today (+' . ($streakSummary['next_bonus_points'] ?? 10) . ' pts)' }}
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Best: <strong class="text-slate-800">{{ (int) ($streakSummary['longest_streak'] ?? 0) }}d</strong> &bull;
                        Streak Pts: <strong class="text-[#0F2D59]">{{ number_format((int) ($streakSummary['total_streak_points'] ?? 0)) }}</strong> &bull;
                        Shields: <strong class="text-emerald-700">{{ (int) ($streakSummary['streak_freezes_left'] ?? 0) }}</strong>
                    </p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-1.5 text-[11px] font-bold">
                <a href="{{ route('games.index') }}" class="pyc-tap px-2.5 py-1.5 rounded-xl border {{ in_array('game', $todaySources, true) ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-slate-50 border-slate-200 text-slate-700 hover:bg-sky-50' }}">
                    {{ in_array('game', $todaySources, true) ? '✓' : '○' }} Games
                </a>
                <a href="{{ route('readings') }}" class="pyc-tap px-2.5 py-1.5 rounded-xl border {{ in_array('readings', $todaySources, true) ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-slate-50 border-slate-200 text-slate-700 hover:bg-sky-50' }}">
                    {{ in_array('readings', $todaySources, true) ? '✓' : '○' }} Readings
                </a>
                <a href="{{ route('prayers') }}" class="pyc-tap px-2.5 py-1.5 rounded-xl border {{ in_array('rosary', $todaySources, true) ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-slate-50 border-slate-200 text-slate-700 hover:bg-sky-50' }}">
                    {{ in_array('rosary', $todaySources, true) ? '✓' : '○' }} Rosary
                </a>
                <a href="{{ route('prayer-wall.index') }}" class="pyc-tap px-2.5 py-1.5 rounded-xl border {{ in_array('prayer_wall', $todaySources, true) ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-slate-50 border-slate-200 text-slate-700 hover:bg-sky-50' }}">
                    {{ in_array('prayer_wall', $todaySources, true) ? '✓' : '○' }} Prayer Wall
                </a>
            </div>
        </div>
    @endif

    @if(! $user->hasConfirmedTwoFactorAuthentication())
        <div class="rounded-2xl bg-sky-50 border border-sky-200 px-5 py-3.5 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <span class="h-8 w-8 rounded-xl bg-[#0F2D59] text-[#F5C542] flex items-center justify-center shrink-0">
                    <x-pyc-icon name="lock" class="h-4 w-4" />
                </span>
                <div class="text-xs">
                    <p class="font-extrabold text-[#0F2D59]">Secure Your Account with Login OTP (2FA)</p>
                    <p class="text-slate-600">Enable Two-Factor Authentication to require a 6-digit authenticator OTP when signing in.</p>
                </div>
            </div>
            <a href="{{ route('profile.security') }}" class="btn-pyc-primary py-2 px-4 text-xs shrink-0">
                Enable 2FA / OTP
            </a>
        </div>
    @endif

    <!-- Top Row: Digital Membership Card + Itemized Dues Statement & Paystack Checkout -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Digital Membership Card (Matching Reference Mockup) -->
        <div class="lg:col-span-6 space-y-2.5">
            <h2 class="text-sm font-extrabold text-slate-800 tracking-tight">Digital Membership Card</h2>
            <div class="pyc-digital-card p-6 sm:p-7">
                <div class="relative flex flex-col sm:flex-row items-center sm:items-stretch gap-6">
                    <!-- Portrait + Status Pill -->
                    <div class="flex flex-col items-center justify-between gap-3 shrink-0">
                        <div class="h-28 w-28 rounded-full p-1 bg-gradient-to-br from-[#F5C542] to-amber-500/80 shadow-lg">
                            @if($member?->photoUrl() || $user->avatarUrl())
                                <img src="{{ $member?->photoUrl() ?? $user->avatarUrl() }}" alt="{{ $user->name }}" class="h-full w-full rounded-full object-cover">
                            @else
                                <div class="h-full w-full rounded-full bg-[#081F3F] flex items-center justify-center text-2xl font-extrabold text-[#F5C542]">
                                    {{ $initials }}
                                </div>
                            @endif
                        </div>
                        <span class="px-3.5 py-1 rounded-full bg-[#081F3F] border border-[#F5C542]/70 text-[11px] font-bold text-[#F5C542] capitalize shadow-xs">
                            {{ $member?->status ?? 'Active' }} Member
                        </span>
                    </div>

                    <!-- Card Details -->
                    <div class="flex-1 min-w-0 space-y-3 text-center sm:text-left">
                        <div class="flex items-center justify-center sm:justify-start gap-2.5">
                            <x-pyc-logo variant="light" subtitle="Church Youth Council" size="sm" />
                        </div>

                        <div>
                            <p class="text-[11px] uppercase tracking-wider text-[#1E549F] font-extrabold">Official Member ID</p>
                            <p class="text-xl sm:text-2xl font-mono font-extrabold tracking-tight text-[#0B2545] mt-0.5">
                                {{ $member?->member_number ?? 'Portal Member' }}
                            </p>
                            <p class="text-xs font-bold text-slate-700 mt-1 truncate">
                                {{ $member?->fullName() ?? $user->name }}
                                <span class="text-slate-500 font-semibold">&bull; Joined {{ $member?->joined_at?->format('M Y') ?? ($member?->created_at?->format('M Y') ?? 'Active') }}</span>
                            </p>
                        </div>

                        <div class="flex flex-wrap justify-center sm:justify-start items-center gap-1.5 pt-0.5">
                            @forelse($memberGroups->take(2) as $grp)
                                <span class="px-2.5 py-0.5 rounded-full bg-[#0B2545]/90 border border-[#F5C542]/40 text-[11px] font-semibold text-white">
                                    {{ $grp->name }}
                                </span>
                            @empty
                                <span class="px-2.5 py-0.5 rounded-full bg-[#0B2545]/90 border border-[#F5C542]/40 text-[11px] font-semibold text-white">
                                    General Youth Member
                                </span>
                            @endforelse
                            @if($member?->member_number)
                                <button type="button" onclick="pycOpenMemberQrPass()"
                                        class="px-2.5 py-0.5 rounded-full bg-[#F5C542] text-[#0B2545] text-[11px] font-extrabold hover:bg-amber-300 transition cursor-pointer inline-flex items-center gap-1 shadow-xs">
                                    <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0 1 3.75 9.375v-4.5ZM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 0 1-1.125-1.125v-4.5ZM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0 1 13.5 9.375v-4.5Z"/></svg>
                                    <span>My QR Pass</span>
                                </button>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @if($member?->member_number)
            <script>
                window.pycOpenMemberQrPass = function () {
                    const code = @json($member->member_number);
                    const name = @json($member->fullName());
                    const qrUrl = `https://api.qrserver.com/v1/create-qr-code/?size=220x220&margin=8&data=${encodeURIComponent(code)}`;
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            title: 'CYC Digital QR Pass',
                            html: `
                                <div class="space-y-3 text-center">
                                    <div class="mx-auto w-52 h-52 rounded-2xl border border-slate-200 bg-white p-2 flex items-center justify-center">
                                        <img src="${qrUrl}" alt="CYC Member QR" class="w-full h-full object-contain">
                                    </div>
                                    <p class="font-extrabold text-[#0B2545] text-sm">${name}</p>
                                    <p class="font-mono font-bold text-[#1E549F] text-xs">${code}</p>
                                    <p class="text-[11px] text-slate-500">Show this QR code at CYC meetings, fellowships, or events for quick check-in.</p>
                                </div>
                            `,
                            confirmButtonText: 'Close',
                            confirmButtonColor: '#0F2D59',
                        });
                    }
                };
            </script>
        @endif

        <!-- Itemized Dues Statement & Online Checkout -->
        @php
            $gwConfigured = (bool) ($onlineGateway['configured'] ?? false);
            $gwLabel = (string) ($onlineGateway['gateway_label'] ?? 'Online Payment');
        @endphp
        <div class="lg:col-span-6 space-y-2.5">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-extrabold text-slate-800 tracking-tight">
                    {{ $gwConfigured ? "Itemized Dues Statement & {$gwLabel} Checkout" : 'Itemized Dues Statement & Payments' }}
                </h2>
                <a href="{{ route('member.dues') }}" class="text-xs font-bold text-[#1E549F] hover:underline">Full Statement &rarr;</a>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-12 gap-3.5">
                <div class="sm:col-span-4 pyc-card p-4 flex flex-col justify-between space-y-3 text-xs">
                    <div class="space-y-2">
                        <div>
                            <p class="text-[11px] text-slate-500">Statement Period</p>
                            <p class="font-bold text-slate-900">{{ now()->startOfYear()->format('M') }} – {{ now()->format('M Y') }}</p>
                        </div>
                        <div>
                            <p class="text-[11px] text-slate-500">Church</p>
                            <p class="font-semibold text-slate-800">{{ $pycBranding['parish_name'] ?? 'St. Cecilia Catholic Church' }}</p>
                        </div>
                        <div>
                            <p class="text-[11px] text-slate-500">Status</p>
                            <span class="inline-block mt-0.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $hasArrears ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-700' }}">
                                {{ $hasArrears ? 'Balance Due' : 'Good Standing' }}
                            </span>
                        </div>
                    </div>
                </div>

                <div class="sm:col-span-8 pyc-card p-5 space-y-3.5">
                    <div class="divide-y divide-slate-100 text-xs">
                        <div class="pb-2 flex items-center justify-between">
                            <span class="text-slate-600">Monthly Dues Rate</span>
                            <span class="font-mono font-bold text-slate-900">{{ $monthlyDues->format() }} / mo</span>
                        </div>
                        <div class="py-1.5 flex items-center justify-between">
                            <span class="text-slate-600">Arrears Due</span>
                            <span class="font-mono font-bold {{ $hasArrears ? 'text-amber-700' : 'text-slate-900' }}">{{ $arrearsFormatted }}</span>
                        </div>
                        <div class="py-1.5 flex items-center justify-between">
                            <span class="text-slate-600">Total Billed</span>
                            <span class="font-mono font-bold text-slate-900">{{ $totalBilledFormatted }}</span>
                        </div>
                        <div class="py-1.5 flex items-center justify-between">
                            <span class="text-slate-600">Payments Made</span>
                            <span class="font-mono font-bold text-emerald-700">{{ $totalPaidFormatted }}</span>
                        </div>
                        <div class="pt-2 flex items-center justify-between text-sm">
                            <span class="font-extrabold text-slate-900">Net Balance</span>
                            <span class="font-mono font-extrabold {{ $hasArrears ? 'text-rose-700' : 'text-emerald-700' }}">
                                {{ $outstandingFormatted }} {{ $hasArrears ? '(Due)' : '(Paid)' }}
                            </span>
                        </div>
                    </div>

                    <div class="space-y-2 pt-1">
                        @if($gwConfigured)
                            <a href="{{ route('member.payments') }}" class="btn-pyc-primary w-full py-2.5 text-xs">
                                <svg class="h-4 w-4 text-[#F5C542]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Z"/></svg>
                                <span>Pay Now with {{ $gwLabel }}</span>
                            </a>
                            <div class="flex flex-wrap items-center justify-center gap-1.5 text-[10px] font-bold">
                                <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-900">MTN MoMo</span>
                                <span class="px-2 py-0.5 rounded bg-rose-100 text-rose-800">Telecel</span>
                                <span class="px-2 py-0.5 rounded bg-sky-100 text-[#0F2D59]">VISA</span>
                                <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700">Mastercard</span>
                            </div>
                        @else
                            <div class="rounded-xl border border-amber-200 bg-amber-50/80 px-3.5 py-2.5 text-[11px] text-amber-950">
                                <p class="font-extrabold">Online Payment: Coming Soon...</p>
                                <p class="text-amber-800 mt-0.5">Please use <strong>Cash Payments</strong> via the Financial Secretary or Treasurer.</p>
                            </div>
                            <a href="{{ route('member.payments') }}" class="btn-pyc-outline w-full py-2 text-xs">
                                View Payments &amp; Receipts &rarr;
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 4 Compact Status KPI Cards (Horizontal Snap Carousel on Mobile) -->
    <div class="pyc-snap-grid grid-cols-1 sm:grid sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <!-- 1. Next Upcoming Event -->
        <div class="pyc-card p-5 flex flex-col justify-between space-y-3">
            <div>
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-bold text-slate-500">Next Upcoming Event</span>
                    <a href="{{ route('member.events') }}" class="text-[11px] font-bold text-[#1E549F] hover:underline">All &rarr;</a>
                </div>
                <p class="mt-2 text-base font-extrabold text-slate-900 truncate">
                    {{ $nextEvent?->title ?? 'Church Youth Fellowship' }}
                </p>
                <p class="mt-1 text-xs text-slate-500">
                    Date: <strong class="text-slate-700">{{ $nextEvent ? $nextEvent->starts_at->timezone('Africa/Accra')->format('M j, Y') : 'Check Calendar' }}</strong>
                </p>
                <p class="text-xs text-slate-500 truncate">
                    Location: {{ $nextEvent?->venue ?? 'St. Cecilia Church Hall' }}
                </p>
            </div>
            @if($nextEvent)
                @php
                    $myReg = $nextEvent->registrations->first();
                    $isRegistered = $myReg && in_array($myReg->status, ['registered', 'attended'], true);
                @endphp
                @if($isRegistered)
                    <span class="inline-flex w-fit items-center gap-1 rounded-full bg-emerald-100 px-3 py-1 text-[11px] font-bold text-emerald-800">
                        &check; Registered
                    </span>
                @elseif($nextEvent->allow_registration && $member)
                    <form method="POST"
                          action="{{ route('member.events.register', $nextEvent) }}"
                          data-swal-confirm="Register for {{ $nextEvent->title }}?"
                          data-swal-title="Confirm Event Registration"
                          data-swal-confirm-text="Yes, Register Me"
                          data-swal-variant="approve">
                        @csrf
                        <button type="submit" class="btn-pyc-green py-1.5 px-4 text-[11px]">
                            <x-pyc-icon name="check" />
                            <span>Register Now</span>
                        </button>
                    </form>
                @endif
            @endif
        </div>

        <!-- 2. Current Dues Standing -->
        <a href="{{ route('member.dues') }}" class="pyc-card p-5 flex flex-col justify-between space-y-2 hover:-translate-y-0.5 transition">
            <div>
                <p class="text-xs font-bold text-slate-500">Current Dues Standing</p>
                <p class="mt-2 text-xl font-extrabold {{ $hasArrears ? 'text-amber-700' : 'text-emerald-700' }}">
                    {{ $hasArrears ? 'Balance Due' : 'Up to Date' }}
                </p>
                <p class="mt-1 text-xs text-slate-500">
                    Monthly Rate: <strong class="font-mono text-slate-800">{{ $monthlyDues->format() }}/mo</strong>
                </p>
            </div>
            <span class="inline-flex w-fit items-center rounded-full px-3 py-1 text-[11px] font-bold {{ $hasArrears ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }}">
                {{ $hasArrears ? $outstandingFormatted . ' Outstanding' : 'Good Standing' }}
            </span>
        </a>

        <!-- 3. Unread Notifications -->
        <a href="{{ route('profile.notifications') }}" class="pyc-card p-5 flex flex-col justify-between space-y-2 hover:-translate-y-0.5 transition">
            <div>
                <div class="flex items-center justify-between">
                    <p class="text-xs font-bold text-slate-500">Unread Notifications</p>
                    <span class="h-6 min-w-[24px] px-1.5 rounded-full bg-[#0F2D59] text-white text-[11px] font-bold flex items-center justify-center">
                        {{ number_format($unreadNotificationsCount) }}
                    </span>
                </div>
                <p class="mt-2 text-lg font-extrabold text-slate-900">
                    {{ number_format($unreadNotificationsCount) }} New {{ $unreadNotificationsCount === 1 ? 'Notification' : 'Notifications' }}
                </p>
                <p class="mt-1 text-xs text-slate-500">SMS, Email &amp; Event Alerts</p>
            </div>
            <span class="text-xs font-bold text-[#1E549F]">Manage Alert Preferences &rarr;</span>
        </a>

        <!-- 4. Recent Activity -->
        <div class="pyc-card p-5 space-y-2">
            <p class="text-xs font-bold text-slate-500">Recent Activity</p>
            <ul class="space-y-2 text-xs text-slate-600 pt-1">
                @if($recentPayments->isNotEmpty())
                    @php $latestPay = $recentPayments->first(); @endphp
                    <li class="flex items-start gap-2">
                        <span class="mt-1 h-1.5 w-1.5 rounded-full bg-emerald-500 shrink-0"></span>
                        <span>Payment of <strong>{{ $latestPay->amountMoney()->format() }}</strong> ({{ $latestPay->created_at?->timezone('Africa/Accra')->format('M j') }})</span>
                    </li>
                @endif
                @if($recentRegistrations->isNotEmpty())
                    @php $latestReg = $recentRegistrations->first(); @endphp
                    <li class="flex items-start gap-2">
                        <span class="mt-1 h-1.5 w-1.5 rounded-full bg-[#1E549F] shrink-0"></span>
                        <span class="truncate">Registered: <strong>{{ $latestReg->event?->title ?? 'CYC Event' }}</strong></span>
                    </li>
                @endif
                @if($member)
                    <li class="flex items-start gap-2">
                        <span class="mt-1 h-1.5 w-1.5 rounded-full bg-[#F5C542] shrink-0"></span>
                        <span>Council ID <strong>{{ $member->member_number }}</strong> active</span>
                    </li>
                @endif
            </ul>
        </div>
    </div>

    <!-- Bottom Row: Instant Official Receipts + Quick Self-Service Profile & Comms -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Instant Official Receipts Table -->
        <div class="lg:col-span-7 pyc-card overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <h2 class="text-base font-extrabold text-slate-900">Instant Official Receipts</h2>
                <a href="{{ route('member.payments') }}" class="inline-flex items-center gap-1 text-xs font-bold text-[#1E549F] hover:underline"><x-pyc-icon name="eye" class="h-3.5 w-3.5" /><span>View All</span></a>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-xs">
                    <thead class="bg-slate-50/80 text-slate-500 uppercase">
                        <tr>
                            <th class="px-5 py-3 text-left font-semibold">Receipt No</th>
                            <th class="px-5 py-3 text-left font-semibold">Date</th>
                            <th class="px-5 py-3 text-right font-semibold">Amount</th>
                            <th class="px-5 py-3 text-right font-semibold">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($recentPayments as $pay)
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-5 py-3 font-mono font-bold text-[#0F2D59]">
                                    {{ $pay->receipt?->receipt_number ?? $pay->reference }}
                                </td>
                                <td class="px-5 py-3 text-slate-600">
                                    {{ ($pay->posted_at ?? $pay->created_at)?->timezone('Africa/Accra')->format('M j, Y') }}
                                </td>
                                <td class="px-5 py-3 text-right font-mono font-bold text-slate-900">
                                    {{ $pay->amountMoney()->format() }}
                                </td>
                                <td class="px-5 py-3 text-right">
                                    @if($pay->receipt)
                                        <div class="inline-flex items-center gap-1.5">
                                            <a href="{{ route('payments.receipt.show', $pay) }}" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-sky-50 text-[#0F2D59] font-bold hover:bg-sky-100 transition">
                                                <x-pyc-icon name="eye" />
                                                <span>Preview</span>
                                            </a>
                                            <a href="{{ route('payments.receipt.pdf', $pay) }}" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-[#0F2D59] text-white font-bold hover:bg-[#16407B] transition">
                                                <x-pyc-icon name="download" />
                                                <span>PDF</span>
                                            </a>
                                        </div>
                                    @else
                                        <span class="text-slate-400 capitalize">{{ str_replace('_', ' ', $pay->payment_status) }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-5 py-8 text-center text-slate-400">No official receipts issued yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Quick Self-Service Profile & Communication Toggles -->
        <div class="lg:col-span-5 pyc-card p-6 flex flex-col justify-between space-y-5">
            <div class="space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-base font-extrabold text-slate-900">Quick Self-Service Profile</h2>
                    <a href="{{ route('member.profile') }}" class="text-xs font-bold text-[#1E549F] hover:underline">Edit Profile &rarr;</a>
                </div>

                <div class="space-y-2 text-xs">
                    <div class="flex items-center justify-between py-1.5 border-b border-slate-100">
                        <span class="text-slate-500">Emergency Contact</span>
                        <span class="font-mono font-semibold text-slate-800">{{ $member?->emergency_contact_phone ?? 'Not set' }}</span>
                    </div>
                    <div class="flex items-center justify-between py-1.5 border-b border-slate-100">
                        <span class="text-slate-500">Residential Area</span>
                        <span class="font-semibold text-slate-800 truncate max-w-[180px]">{{ $member?->address ?? 'Not set' }}</span>
                    </div>
                </div>
            </div>

            <div class="space-y-2">
                <div class="flex items-center justify-between text-xs">
                    <span class="font-bold text-slate-700">Profile Completion Progress</span>
                    <span class="font-mono font-extrabold text-[#0F2D59]">{{ $profileCompletion }}%</span>
                </div>
                <div class="h-2.5 w-full rounded-full bg-slate-100 overflow-hidden">
                    <div class="h-full rounded-full bg-gradient-to-r from-[#0F2D59] to-[#F5C542]" style="width: {{ $profileCompletion }}%"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Youth Engagement Row: Faith Activity & Monthly Society Cup -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-6 pyc-card p-6 space-y-4">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <p class="text-[11px] font-extrabold uppercase tracking-wider text-[#1E549F]">Spiritual &amp; Fellowship Pulse</p>
                    <h2 class="text-base font-extrabold text-slate-900">My Monthly Faith Activity</h2>
                </div>
                <a href="{{ route('prayer-wall.index') }}" class="text-xs font-bold text-[#1E549F] hover:underline">Prayer Wall &rarr;</a>
            </div>
            <div class="grid grid-cols-3 gap-3 text-center">
                <div class="rounded-2xl bg-sky-50/70 border border-sky-100 p-3">
                    <p class="text-2xl font-extrabold text-[#0F2D59]">{{ $myQuizRounds ?? 0 }}</p>
                    <p class="text-[11px] font-semibold text-slate-600 mt-0.5">Quiz Rounds</p>
                </div>
                <div class="rounded-2xl bg-emerald-50/70 border border-emerald-100 p-3">
                    <p class="text-2xl font-extrabold text-emerald-700">{{ $myEventsAttended ?? 0 }}</p>
                    <p class="text-[11px] font-semibold text-slate-600 mt-0.5">Events Checked In</p>
                </div>
                <div class="rounded-2xl bg-amber-50/70 border border-amber-100 p-3">
                    <p class="text-2xl font-extrabold text-amber-800">{{ $myPrayersOffered ?? 0 }}</p>
                    <p class="text-[11px] font-semibold text-slate-600 mt-0.5">Prayers Offered</p>
                </div>
            </div>
            <div class="flex flex-wrap gap-2 pt-1">
                <a href="{{ route('prayer-wall.index') }}" class="btn-pyc-outline py-1.5 px-3 text-xs">Pray for Someone</a>
                <a href="{{ route('games.index') }}" class="btn-pyc-primary py-1.5 px-3 text-xs">Play Faith Quiz</a>
                <a href="{{ route('books') }}" class="btn-pyc-outline py-1.5 px-3 text-xs">Hymnal &amp; Bible</a>
            </div>
        </div>

        <div class="lg:col-span-6 pyc-card p-6 space-y-4">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <p class="text-[11px] font-extrabold uppercase tracking-wider text-amber-700">{{ now()->format('F Y') }} Standings</p>
                    <h2 class="text-base font-extrabold text-slate-900">Monthly Society Cup</h2>
                </div>
                <a href="{{ route('games.index') }}" class="text-xs font-bold text-[#1E549F] hover:underline">Full Board &rarr;</a>
            </div>
            @php $cupMax = max(1, (int) ($societyCup?->max('total_points') ?? 1)); @endphp
            <div class="space-y-2.5 text-xs">
                @forelse($societyCup ?? [] as $idx => $soc)
                    @php
                        $pct = min(100, max(8, (int) round(((int) $soc->total_points / $cupMax) * 100)));
                    @endphp
                    <div class="rounded-xl border border-slate-100 bg-slate-50/70 px-3 py-2 space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold text-slate-900 truncate">#{{ $idx + 1 }} {{ $soc->society_name }}</span>
                            <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-900 font-mono font-bold shrink-0">{{ number_format((int) $soc->total_points) }} pts</span>
                        </div>
                        <div class="h-1.5 w-full rounded-full bg-slate-200/70 overflow-hidden">
                            <div class="h-full rounded-full bg-gradient-to-r from-[#0F2D59] to-[#F5C542]" style="width: {{ $pct }}%"></div>
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-slate-400 py-4 text-center">Play Faith Games &amp; Quizzes this month to earn points for your society!</p>
                @endforelse
            </div>
        </div>
    </div>
@endcomponent
