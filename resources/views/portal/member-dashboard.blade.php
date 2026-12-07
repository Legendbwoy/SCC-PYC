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

    <!-- Top Row: Digital Membership Card + Itemized Dues Statement & Paystack Checkout -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Digital Membership Card (Matching Reference Mockup) -->
        <div class="lg:col-span-6 space-y-2.5">
            <h2 class="text-sm font-extrabold text-slate-800 tracking-tight">Digital Membership Card</h2>
            <div class="pyc-digital-card p-6 sm:p-7">
                <div class="pointer-events-none absolute -right-12 -top-12 h-48 w-48 rounded-full bg-[#F5C542]/15 blur-2xl"></div>
                <div class="pointer-events-none absolute -left-10 -bottom-14 h-44 w-44 rounded-full bg-sky-400/10 blur-2xl"></div>

                <div class="relative flex flex-col sm:flex-row items-center sm:items-stretch gap-6">
                    <!-- Portrait + Status Pill -->
                    <div class="flex flex-col items-center justify-between gap-3 shrink-0">
                        <div class="h-28 w-28 rounded-full p-1 bg-gradient-to-br from-[#F5C542] to-amber-200/70 shadow-lg">
                            @if($member?->photoUrl() || $user->avatarUrl())
                                <img src="{{ $member?->photoUrl() ?? $user->avatarUrl() }}" alt="{{ $user->name }}" class="h-full w-full rounded-full object-cover">
                            @else
                                <div class="h-full w-full rounded-full bg-[#081F3F] flex items-center justify-center text-2xl font-extrabold text-[#F5C542]">
                                    {{ $initials }}
                                </div>
                            @endif
                        </div>
                        <span class="px-3.5 py-1 rounded-full bg-[#081F3F]/80 border border-[#F5C542]/60 text-[11px] font-bold text-[#F5C542] capitalize">
                            {{ $member?->status ?? 'Active' }} Member
                        </span>
                    </div>

                    <!-- Card Details -->
                    <div class="flex-1 min-w-0 space-y-4 text-center sm:text-left">
                        <div class="flex items-center justify-center sm:justify-start gap-2.5">
                            <x-pyc-logo variant="dark" subtitle="Church Youth Council" size="sm" />
                        </div>

                        <div>
                            <p class="text-[11px] uppercase tracking-wider text-sky-200/80 font-semibold">Official Council Member Number</p>
                            <p class="text-xl sm:text-2xl font-mono font-extrabold tracking-tight text-white mt-0.5">
                                {{ $member?->member_number ?? 'Portal Member' }}
                            </p>
                        </div>

                        <div class="grid grid-cols-2 gap-3 text-xs">
                            <div>
                                <p class="text-sky-200/75 text-[11px]">Youth ID</p>
                                <p class="font-mono font-bold text-white">{{ $member?->legacy_youth_id ?? 'SCC-CYC' }}</p>
                            </div>
                            <div>
                                <p class="text-sky-200/75 text-[11px]">Joined Date</p>
                                <p class="font-bold text-white">{{ $member?->joined_at?->format('M Y') ?? ($member?->created_at?->format('M Y') ?? 'Active') }}</p>
                            </div>
                        </div>

                        <div>
                            <p class="text-[11px] text-sky-200/75 mb-1.5">Parish Ministries</p>
                            <div class="flex flex-wrap justify-center sm:justify-start gap-1.5">
                                @forelse($memberGroups->take(3) as $grp)
                                    <span class="px-2.5 py-0.5 rounded-full bg-[#081F3F]/75 border border-white/15 text-[11px] font-semibold text-white">
                                        {{ $grp->name }}
                                    </span>
                                @empty
                                    <span class="px-2.5 py-0.5 rounded-full bg-[#081F3F]/75 border border-white/15 text-[11px] font-semibold text-sky-100">
                                        General Youth Member
                                    </span>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Itemized Dues Statement & Paystack Online Checkout -->
        <div class="lg:col-span-6 space-y-2.5">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-extrabold text-slate-800 tracking-tight">Itemized Dues Statement &amp; Paystack Online Checkout</h2>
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
                            <p class="text-[11px] text-slate-500">Parish</p>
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
                        <a href="{{ route('member.payments') }}" class="btn-pyc-primary w-full py-2.5 text-xs">
                            <svg class="h-4 w-4 text-[#F5C542]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Z"/></svg>
                            <span>Pay Now with Paystack</span>
                        </a>
                        <div class="flex flex-wrap items-center justify-center gap-1.5 text-[10px] font-bold">
                            <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-900">MTN MoMo</span>
                            <span class="px-2 py-0.5 rounded bg-rose-100 text-rose-800">Telecel</span>
                            <span class="px-2 py-0.5 rounded bg-sky-100 text-[#0F2D59]">VISA</span>
                            <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700">Mastercard</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 4 Compact Status KPI Cards (Matching Reference Member Dashboard) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <!-- 1. Next Upcoming Event -->
        <div class="pyc-card p-5 flex flex-col justify-between space-y-3">
            <div>
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-bold text-slate-500">Next Upcoming Event</span>
                    <a href="{{ route('member.events') }}" class="text-[11px] font-bold text-[#1E549F] hover:underline">All &rarr;</a>
                </div>
                <p class="mt-2 text-base font-extrabold text-slate-900 truncate">
                    {{ $nextEvent?->title ?? 'Parish Youth Fellowship' }}
                </p>
                <p class="mt-1 text-xs text-slate-500">
                    Date: <strong class="text-slate-700">{{ $nextEvent ? $nextEvent->starts_at->timezone('Africa/Accra')->format('M j, Y') : 'Check Calendar' }}</strong>
                </p>
                <p class="text-xs text-slate-500 truncate">
                    Location: {{ $nextEvent?->venue ?? 'St. Cecilia Parish Hall' }}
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
                <a href="{{ route('member.payments') }}" class="text-xs font-bold text-[#1E549F] hover:underline">View All &rarr;</a>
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
                    <h2 class="text-base font-extrabold text-slate-900">Quick Self-Service Profile &amp; Alerts</h2>
                    <a href="{{ route('member.profile') }}" class="text-xs font-bold text-[#1E549F] hover:underline">Edit Profile &rarr;</a>
                </div>

                @php
                    $smsOn = (bool) ($notificationPreference->sms_enabled ?? true);
                    $emailOn = (bool) ($notificationPreference->email_enabled ?? true);
                    $inAppOn = (bool) ($notificationPreference->in_app_enabled ?? true);
                    $eventsOn = (bool) ($notificationPreference->category_preferences['events'] ?? true);
                    $announcementsOn = (bool) ($notificationPreference->category_preferences['announcements'] ?? true);
                @endphp
                <form method="POST" action="{{ route('profile.notifications.update') }}" class="grid grid-cols-3 gap-2.5 text-xs">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="redirect_back" value="1">
                    <input type="hidden" name="in_app_enabled" value="{{ $inAppOn ? '1' : '0' }}">
                    <input type="hidden" name="category_announcements" value="{{ $announcementsOn ? '1' : '0' }}">

                    <label class="p-3 rounded-xl bg-slate-50 border border-slate-200/70 hover:border-[#1E549F]/40 transition flex flex-col items-center gap-2 cursor-pointer">
                        <span class="font-bold text-slate-800">SMS</span>
                        <input type="checkbox" name="sms_enabled" value="1" @checked($smsOn) onchange="this.form.submit()" class="sr-only peer">
                        <span class="relative inline-flex h-5 w-9 shrink-0 rounded-full bg-slate-300 peer-checked:bg-[#C69E36] transition-colors after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:h-4 after:w-4 after:rounded-full after:bg-white after:shadow-xs after:transition-transform peer-checked:after:translate-x-4"></span>
                    </label>

                    <label class="p-3 rounded-xl bg-slate-50 border border-slate-200/70 hover:border-[#1E549F]/40 transition flex flex-col items-center gap-2 cursor-pointer">
                        <span class="font-bold text-slate-800">Email</span>
                        <input type="checkbox" name="email_enabled" value="1" @checked($emailOn) onchange="this.form.submit()" class="sr-only peer">
                        <span class="relative inline-flex h-5 w-9 shrink-0 rounded-full bg-slate-300 peer-checked:bg-[#C69E36] transition-colors after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:h-4 after:w-4 after:rounded-full after:bg-white after:shadow-xs after:transition-transform peer-checked:after:translate-x-4"></span>
                    </label>

                    <label class="p-3 rounded-xl bg-slate-50 border border-slate-200/70 hover:border-[#1E549F]/40 transition flex flex-col items-center gap-2 cursor-pointer">
                        <span class="font-bold text-slate-800">Events</span>
                        <input type="checkbox" name="category_events" value="1" @checked($eventsOn) onchange="this.form.submit()" class="sr-only peer">
                        <span class="relative inline-flex h-5 w-9 shrink-0 rounded-full bg-slate-300 peer-checked:bg-[#C69E36] transition-colors after:content-[''] after:top-0.5 after:left-0.5 after:h-4 after:w-4 after:rounded-full after:bg-white after:shadow-xs after:transition-transform peer-checked:after:translate-x-4"></span>
                    </label>
                </form>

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
@endcomponent
