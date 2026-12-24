<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="bg-[#F3F6FB]">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0F2D59">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="SCC-CYC">
    <link rel="apple-touch-icon" sizes="180x180" href="/images/cyc-app-icon-180.png">
    <link rel="manifest" href="/manifest.webmanifest">
    <title>{{ $title ?? 'Portal' }} — {{ $pycBranding['short_name'] ?? 'SCC-CYC' }}</title>
    <script>
        if (localStorage.getItem('pyc-theme') === 'dark') {
            document.documentElement.classList.add('dark');
        }
    </script>
    @if(!empty($pycBranding['favicon_url']))
        <link rel="icon" href="{{ $pycBranding['favicon_url'] }}">
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    <style>
        :root {
            --pyc-primary: {{ $pycBranding['primary_color'] ?? '#0F2D59' }};
            --pyc-accent: {{ $pycBranding['accent_color'] ?? '#F5C542' }};
        }
    </style>
</head>
<body class="min-h-screen font-sans antialiased text-slate-900 bg-[#FAF8F3] pb-20 lg:pb-0">
@php
    /** @var \App\Models\User $authUser */
    $authUser = auth()->user();
    $isExecutive = $authUser->isExecutiveOfficer();
    $isPriest = $authUser->isPriest();
    $roleLabel = str_replace('PYC ', '', $authUser->primaryRoleName());
    $nameParts = preg_split('/\s+/', trim((string) $authUser->name)) ?: ['P'];
    $initials = strtoupper(substr($nameParts[0] ?? 'P', 0, 1) . substr($nameParts[1] ?? '', 0, 1));
    $navActive = 'pyc-nav-active';
    $navIdle = 'pyc-nav-idle';
    $portalLabel = $isExecutive ? "{$roleLabel} Portal" : ($isPriest ? 'Priest Portal' : 'Member Portal');
    $unreadBellCount = $authUser->unreadNotifications()->count();
    $unreadDirectChatBadge = \Illuminate\Support\Facades\Schema::hasTable('direct_messages')
        ? \App\Models\DirectMessage::query()
            ->where('sender_id', '!=', $authUser->id)
            ->whereNull('read_at')
            ->whereHas('conversation', static function ($q) use ($authUser): void {
                $q->where('user_one_id', $authUser->id)->orWhere('user_two_id', $authUser->id);
            })
            ->count()
        : 0;
    $recentBellNotifications = $authUser->notifications()->latest()->limit(4)->get();
    $pendingMembershipBadge = ($isExecutive && $authUser->can('members.view'))
        ? \App\Modules\Membership\Models\Member::query()->where('status', 'pending')->count()
            + \App\Modules\Membership\Models\MemberProfileChangeRequest::query()->where('status', 'pending')->count()
        : 0;
    $pendingPaymentsBadge = ($isExecutive && $authUser->can('payments.view'))
        ? \App\Modules\Payments\Models\Payment::query()->where('approval_status', 'awaiting_approval')->count()
        : 0;
    $pendingExpensesBadge = ($isExecutive && $authUser->can('expenses.view'))
        ? \App\Modules\Expenses\Models\Expense::query()->where('status', 'submitted')->count()
        : 0;
@endphp

<div class="min-h-screen flex">
    <!-- Mobile Sidebar Backdrop -->
    <div id="pycSidebarBackdrop"
         onclick="document.getElementById('pycSidebar').classList.add('-translate-x-full'); this.classList.add('hidden');"
         class="fixed inset-0 z-40 bg-slate-950/50 backdrop-blur-xs hidden lg:hidden"></div>

    <!-- Left Royal Navy Sidebar -->
    <aside id="pycSidebar"
           class="fixed inset-y-0 left-0 z-50 w-64 -translate-x-full lg:translate-x-0 lg:static lg:w-64 bg-gradient-to-b from-[#081F3F] via-[#0B2750] to-[#081B38] text-white flex flex-col shrink-0 transition-transform duration-200 ease-out shadow-xl lg:shadow-none">

        <!-- CYC Crest Header -->
        <div class="px-5 py-5 border-b border-white/10 flex items-center justify-between gap-2">
            <a href="{{ route('dashboard') }}" class="focus:outline-none">
                <x-pyc-logo variant="dark" subtitle="Church Youth Council" size="sm" />
            </a>
            <button type="button"
                    onclick="document.getElementById('pycSidebar').classList.add('-translate-x-full'); document.getElementById('pycSidebarBackdrop').classList.add('hidden');"
                    class="lg:hidden rounded-lg p-1.5 text-sky-200 hover:bg-white/10"
                    aria-label="Close navigation">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <!-- Navigation Links -->
        <nav class="flex-1 px-3.5 py-5 space-y-1.5 overflow-y-auto text-sm">
            <!-- Dashboard -->
            <a href="{{ route('dashboard') }}"
               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('dashboard') ? $navActive : $navIdle }}">
                <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="m2.25 12 8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25"/></svg>
                <span>Dashboard</span>
            </a>

            @if(!$isExecutive && !$isPriest)
                <a href="{{ route('member.profile') }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('member.profile*') ? $navActive : $navIdle }}">
                    <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z"/></svg>
                    <span>My Profile</span>
                </a>

                <a href="{{ route('member.dues') }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('member.dues*') ? $navActive : $navIdle }}">
                    <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25Z"/></svg>
                    <span>My Dues</span>
                </a>

                <a href="{{ route('member.events') }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('member.events*') ? $navActive : $navIdle }}">
                    <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5"/></svg>
                    <span>Events</span>
                </a>

                <a href="{{ route('member.payments') }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('member.payments*') ? $navActive : $navIdle }}">
                    <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Z"/></svg>
                    <span>My Payments</span>
                </a>
                <a href="{{ route('feedback.index') }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('feedback.*') ? $navActive : $navIdle }}">
                    <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 0 1 1.04 0l2.125 5.111a.563.563 0 0 0 .475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 0 0-.182.557l1.285 5.385a.562.562 0 0 1-.84.61l-4.725-2.885a.562.562 0 0 0-.586 0L6.982 20.54a.562.562 0 0 1-.84-.61l1.285-5.386a.562.562 0 0 0-.182-.557l-4.204-3.602a.562.562 0 0 1 .321-.988l5.518-.442a.563.563 0 0 0 .475-.345L11.48 3.5Z"/></svg>
                    <span>Rate &amp; Review App</span>
                </a>
            @else
                @can('members.view')
                    <a href="{{ route('membership.index') }}"
                       class="flex items-center justify-between gap-2 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('membership.*') ? $navActive : $navIdle }}">
                        <span class="flex items-center gap-3 min-w-0">
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z"/></svg>
                            <span class="truncate">Membership</span>
                        </span>
                        @if($pendingMembershipBadge > 0)
                            <span class="px-1.5 py-0.5 rounded-full bg-[#F5C542] text-[#081F3F] text-[10px] font-extrabold leading-none shrink-0">{{ $pendingMembershipBadge }}</span>
                        @endif
                    </a>
                @elseif($authUser->can('google_sync.view'))
                    <a href="{{ route('membership.google-sync') }}"
                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('membership.google-sync*') ? $navActive : $navIdle }}">
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99"/></svg>
                        <span>Google Forms Sync</span>
                    </a>
                @endcan

                @if($authUser->canAccessEventsAdmin())
                    <a href="{{ route('events.index') }}"
                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('events.*') && ! request()->routeIs('events.scanner*') ? $navActive : $navIdle }}">
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5"/></svg>
                        <span>Events</span>
                    </a>
                @endif

                <a href="{{ route('events.scanner') }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('events.scanner*') ? $navActive : $navIdle }}">
                    <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0 1 3.75 9.375v-4.5ZM3.75 14.625c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5a1.125 1.125 0 0 1-1.125-1.125v-4.5ZM13.5 4.875c0-.621.504-1.125 1.125-1.125h4.5c.621 0 1.125.504 1.125 1.125v4.5c0 .621-.504 1.125-1.125 1.125h-4.5A1.125 1.125 0 0 1 13.5 9.375v-4.5Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 6.75h.75v.75h-.75v-.75ZM6.75 16.5h.75v.75h-.75v-.75ZM16.5 6.75h.75v.75h-.75v-.75ZM13.5 13.5h.75v.75h-.75v-.75ZM13.5 19.5h.75v.75h-.75v-.75ZM19.5 13.5h.75v.75h-.75v-.75ZM19.5 19.5h.75v.75h-.75v-.75ZM16.5 16.5h.75v.75h-.75v-.75Z"/></svg>
                    <span>QR Check-In</span>
                </a>

                @if($authUser->canAccessMediaLibrary())
                    <a href="{{ route('admin.media.index') }}"
                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('admin.media.*') ? $navActive : $navIdle }}">
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 0 0 1.5-1.5V6a1.5 1.5 0 0 0-1.5-1.5H3.75A1.5 1.5 0 0 0 2.25 6v12a1.5 1.5 0 0 0 1.5 1.5Zm10.5-11.25h.008v.008h-.008V8.25Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z"/></svg>
                        <span>Media &amp; Gallery</span>
                    </a>
                @endif

                @if($authUser->canAccessExecutivesKye())
                    <a href="{{ route('admin.executives.index') }}"
                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('admin.executives.*') ? $navActive : $navIdle }}">
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M15 9h3.75M15 12h3.75M15 15h3.75M4.5 19.5h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Zm6-10.125a1.875 1.875 0 1 1-3.75 0 1.875 1.875 0 0 1 3.75 0Zm1.294 6.336a6.721 6.721 0 0 1-3.17.789 6.721 6.721 0 0 1-3.168-.789 3.376 3.376 0 0 1 6.338 0Z"/></svg>
                        <span>Executives (KYE)</span>
                    </a>
                @endif

                @can('payments.view')
                    <a href="{{ route('payments.index') }}"
                       class="flex items-center justify-between gap-2 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('payments.*') ? $navActive : $navIdle }}">
                        <span class="flex items-center gap-3 min-w-0">
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Z"/></svg>
                            <span class="truncate">Payments</span>
                        </span>
                        @if($pendingPaymentsBadge > 0)
                            <span class="px-1.5 py-0.5 rounded-full bg-amber-400 text-[#081F3F] text-[10px] font-extrabold leading-none shrink-0">{{ $pendingPaymentsBadge }}</span>
                        @endif
                    </a>
                @endcan

                @can('dues.view')
                    <a href="{{ route('contributions.index') }}"
                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('contributions.*') ? $navActive : $navIdle }}">
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 6.375c0 2.278-3.694 4.125-8.25 4.125S3.75 8.653 3.75 6.375m16.5 0c0-2.278-3.694-4.125-8.25-4.125S3.75 4.097 3.75 6.375m16.5 0v11.25c0 2.278-3.694 4.125-8.25 4.125s-8.25-1.847-8.25-4.125V6.375m16.5 0v3.75m-16.5-3.75v3.75m16.5 0v3.75C20.25 16.153 16.556 18 12 18s-8.25-1.847-8.25-4.125v-3.75m16.5 0c0 2.278-3.694 4.125-8.25 4.125s-8.25-1.847-8.25-4.125"/></svg>
                        <span>Dues &amp; Campaigns</span>
                    </a>
                @endcan

                @can('accounting.view')
                    <a href="{{ route('accounting.index') }}"
                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('accounting.*') ? $navActive : $navIdle }}">
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25"/></svg>
                        <span>Accounting Ledger</span>
                    </a>
                @endcan

                @can('expenses.view')
                    <a href="{{ route('expenses.index') }}"
                       class="flex items-center justify-between gap-2 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('expenses.*') ? $navActive : $navIdle }}">
                        <span class="flex items-center gap-3 min-w-0">
                            <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M9 14.25l6-6m4.5-3.493V21.75l-3.75-1.5-3.75 1.5-3.75-1.5-3.75 1.5V4.757c0-1.108.806-2.057 1.907-2.185a48.507 48.507 0 0 1 11.186 0c1.1.128 1.907 1.077 1.907 2.185Z"/></svg>
                            <span class="truncate">Expenses</span>
                        </span>
                        @if($pendingExpensesBadge > 0)
                            <span class="px-1.5 py-0.5 rounded-full bg-rose-400 text-slate-950 text-[10px] font-extrabold leading-none shrink-0">{{ $pendingExpensesBadge }}</span>
                        @endif
                    </a>
                @endcan

                @can('reports.view')
                    <a href="{{ route('reports.index') }}"
                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('reports.*') ? $navActive : $navIdle }}">
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z"/></svg>
                        <span>Reports</span>
                    </a>
                @endcan

                @can('notifications.view')
                    <a href="{{ route('communications.index') }}"
                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('communications.*') ? $navActive : $navIdle }}">
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M10.34 15.84c-.688-.06-1.386-.09-2.09-.09H7.5a4.5 4.5 0 1 1 0-9h.75c.704 0 1.402-.03 2.09-.09m0 9.18c.253.962.584 1.892.985 2.783.247.55.06 1.21-.463 1.511l-.657.38c-.551.318-1.26.117-1.527-.461a20.845 20.845 0 0 1-1.44-4.282m3.102.069a18.03 18.03 0 0 1-.59-4.59c0-1.586.205-3.124.59-4.59m0 9.18a23.848 23.848 0 0 1 8.835 2.535M10.34 6.66a23.847 23.847 0 0 0 8.835-2.535m0 0A23.74 23.74 0 0 0 18.795 3m.38 1.125a23.91 23.91 0 0 1 1.014 5.395m-1.014 8.855c-.118.38-.245.754-.38 1.125m.38-1.125a23.91 23.91 0 0 0 1.014-5.395m0-3.46c.495.413.811 1.035.811 1.73 0 .695-.316 1.317-.811 1.73m0-3.46a24.347 24.347 0 0 1 0 3.46"/></svg>
                        <span>{{ $authUser->can('notifications.manage_providers') ? 'Comms & Gateways' : 'Announcements' }}</span>
                    </a>
                @endcan

                <!-- Secret Santa Results (Officers & Admin) -->
                <a href="{{ route('secret-santa.results') }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('secret-santa.results') ? $navActive : $navIdle }}">
                    <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M21 11.25v8.25a1.5 1.5 0 0 1-1.5 1.5H5.25a1.5 1.5 0 0 1-1.5-1.5v-8.25M12 4.875A2.625 2.625 0 1 0 9.375 7.5H12m0-2.625V7.5m0-2.625A2.625 2.625 0 1 1 14.625 7.5H12m0 0V21m-8.625-9.75h18c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125h-18c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125Z"/></svg>
                    <span>Secret Santa Results</span>
                </a>
            @endif

            @if(!$isExecutive && !$isPriest)
                <!-- Liturgical Duty & Ministry Roster -->
                <a href="{{ route('roster.index') }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('roster.*') ? $navActive : $navIdle }}">
                    <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5"/></svg>
                    <span>Liturgical Roster</span>
                </a>

                <!-- Faith Games & Quizzes -->
                <a href="{{ route('games.index') }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('games.*') ? $navActive : $navIdle }}">
                    <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M14.25 6.087c0-.355.186-.676.401-.959.221-.29.349-.634.349-1.003 0-1.036-1.007-1.875-2.25-1.875s-2.25.84-2.25 1.875c0 .369.128.713.349 1.003.215.283.401.604.401.959v0a.64.64 0 0 1-.657.643 48.39 48.39 0 0 1-4.163-.3c.186 1.613.293 3.25.315 4.907a.656.656 0 0 1-.658.663v0c-.355 0-.676-.186-.959-.401a1.647 1.647 0 0 0-1.003-.349c-1.036 0-1.875 1.007-1.875 2.25s.84 2.25 1.875 2.25c.369 0 .713-.128 1.003-.349.283-.215.604-.401.959-.401v0c.31 0 .555.26.532.57a48.039 48.039 0 0 1-.642 5.056c1.518.19 3.058.309 4.616.354a.64.64 0 0 0 .657-.643v0c0-.355-.186-.676-.401-.959a1.647 1.647 0 0 1-.349-1.003c0-1.035 1.008-1.875 2.25-1.875 1.243 0 2.25.84 2.25 1.875 0 .369-.128.713-.349 1.003-.215.283-.4.604-.4.959v0c0 .333.277.599.61.58a48.1 48.1 0 0 0 5.427-.63 48.05 48.05 0 0 0 .582-4.717.532.532 0 0 0-.533-.57v0c-.355 0-.676.186-.959.401-.29.221-.634.349-1.003.349-1.035 0-1.875-1.007-1.875-2.25s.84-2.25 1.875-2.25c.37 0 .713.128 1.003.349.283.215.604.401.96.401v0a.656.656 0 0 0 .658-.663 48.422 48.422 0 0 0-.37-5.36c-1.886.342-3.81.574-5.766.689a.578.578 0 0 1-.61-.58v0Z"/></svg>
                    <span>Games &amp; Quizzes</span>
                </a>
            @elseif($isExecutive && ($authUser->can('members.update') || $authUser->can('settings.manage')))
                <!-- Liturgical Duty & Ministry Roster (Roster Coordinators & Admin) -->
                <a href="{{ route('roster.index') }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('roster.*') ? $navActive : $navIdle }}">
                    <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5"/></svg>
                    <span>Liturgical Roster</span>
                </a>
            @endif

            <!-- Secretariat: Minutes & Official Letters -->
            <a href="{{ route('secretariat.index') }}"
               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('secretariat.*') ? $navActive : $navIdle }}">
                <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z"/></svg>
                <span>Minutes &amp; Letters</span>
            </a>

            @if(!$isExecutive)
                <!-- Youth Prayer Wall -->
                <a href="{{ route('prayer-wall.index') }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('prayer-wall.*') ? $navActive : $navIdle }}">
                    <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z"/></svg>
                    <span>Prayer Wall</span>
                </a>

                <!-- Fellowship & Priest Chat -->
                <a href="{{ route('chat.index') }}"
                   class="flex items-center justify-between gap-2 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('chat.*') ? $navActive : $navIdle }}">
                    <span class="flex items-center gap-3 min-w-0">
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a5.969 5.969 0 0 1-.474-.065 4.48 4.48 0 0 0 .978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z"/></svg>
                        <span class="truncate">Priest &amp; Youth Chat</span>
                    </span>
                    @if($unreadDirectChatBadge > 0)
                        <span class="px-1.5 py-0.5 rounded-full bg-amber-400 text-[#081F3F] text-[10px] font-extrabold leading-none shrink-0">{{ $unreadDirectChatBadge }}</span>
                    @endif
                </a>
            @endif

            @if(!$isExecutive && !$isPriest)
                <!-- CYC Youth Talent Directory -->
                <a href="{{ route('talent-directory.index') }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('talent-directory.*') ? $navActive : $navIdle }}">
                    <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09ZM18.259 8.715 18 9.75l-.259-1.035a3.375 3.375 0 0 0-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 0 0 2.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 0 0 2.456 2.456L21.75 6l-1.035.259a3.375 3.375 0 0 0-2.456 2.456Z"/></svg>
                    <span>Talent Directory</span>
                </a>
            @endif

            <!-- Notifications & Preferences -->
            <a href="{{ route('profile.notifications') }}"
               class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('profile.notifications*') ? $navActive : $navIdle }}">
                <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0"/></svg>
                <span>Notifications</span>
            </a>

            <!-- Settings / Security -->
            <a href="{{ route('profile.security') }}"
               class="flex items-center justify-between gap-3 px-3.5 py-2.5 rounded-xl transition {{ request()->routeIs('profile.security') ? $navActive : $navIdle }}">
                <span class="flex items-center gap-3">
                    <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.325.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 0 1 1.37.49l1.296 2.247a1.125 1.125 0 0 1-.26 1.431l-1.003.827c-.293.241-.438.613-.43.992a7.723 7.723 0 0 1 0 .255c-.008.378.137.75.43.991l1.004.827c.424.35.534.955.26 1.43l-1.298 2.247a1.125 1.125 0 0 1-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.47 6.47 0 0 1-.22.128c-.331.183-.581.495-.644.869l-.213 1.281c-.09.543-.56.94-1.11.94h-2.594c-.55 0-1.019-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 0 1-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 0 1-1.369-.49l-1.297-2.247a1.125 1.125 0 0 1 .26-1.431l1.004-.827c.292-.24.437-.613.43-.991a6.932 6.932 0 0 1 0-.255c.007-.38-.138-.751-.43-.992l-1.004-.827a1.125 1.125 0 0 1-.26-1.43l1.297-2.247a1.125 1.125 0 0 1 1.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.086.22-.128.332-.183.582-.495.644-.869l.214-1.28Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg>
                    <span>Settings</span>
                </span>
                @if($authUser->hasConfirmedTwoFactorAuthentication())
                    <span class="text-[10px] px-1.5 py-0.5 rounded-md bg-emerald-400/20 text-emerald-300 font-bold">2FA</span>
                @elseif($authUser->requiresTwoFactor())
                    <span class="text-[10px] px-1.5 py-0.5 rounded-md bg-amber-400/20 text-amber-200 font-bold">SETUP</span>
                @endif
            </a>

            @if($isExecutive && ($authUser->can('users.manage') || $authUser->can('settings.manage') || $authUser->can('audit_logs.view') || $authUser->can('notifications.manage_providers')))
                <div class="pt-4 mt-4 border-t border-white/10 space-y-1">
                    <p class="px-3.5 pb-1 text-[10px] font-bold uppercase tracking-wider text-sky-300/60">Governance</p>
                    @can('users.manage')
                        <a href="{{ route('admin.users.index') }}"
                           class="flex items-center gap-3 px-3.5 py-2 rounded-xl transition {{ request()->routeIs('admin.users.*', 'admin.roles.*') ? $navActive : $navIdle }}">
                            <svg class="h-4.5 w-4.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 0 0 3.741-.479 3 3 0 0 0-4.682-2.72m.94 3.198.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0 1 12 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 0 1 6 18.719m12 0a5.971 5.971 0 0 0-.941-3.197m0 0A5.995 5.995 0 0 0 12 12.75a5.995 5.995 0 0 0-5.058 2.772m0 0a3 3 0 0 0-4.681 2.72 8.986 8.986 0 0 0 3.74.477m.94-3.197a5.971 5.971 0 0 0-.94 3.197M15 6.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg>
                            <span>Users &amp; Roles</span>
                        </a>
                    @endcan
                    @can('settings.manage')
                        <a href="{{ route('admin.settings.index') }}"
                           class="flex items-center gap-3 px-3.5 py-2 rounded-xl transition {{ request()->routeIs('admin.settings.*') ? $navActive : $navIdle }}">
                            <svg class="h-4.5 w-4.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21v-8.25M15.75 21v-8.25M8.25 21v-8.25M3 9l9-6 9 6m-1.5 12V10.332A48.36 48.36 0 0 0 12 9.75c-2.551 0-5.056.2-7.5.582V21M3 21h18M12 6.75h.008v.008H12V6.75Z"/></svg>
                            <span>Branding, Contacts &amp; Socials</span>
                        </a>
                        <a href="{{ route('feedback.index') }}"
                           class="flex items-center gap-3 px-3.5 py-2 rounded-xl transition {{ request()->routeIs('feedback.*') ? $navActive : $navIdle }}">
                            <svg class="h-4.5 w-4.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 0 1 1.04 0l2.125 5.111a.563.563 0 0 0 .475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 0 0-.182.557l1.285 5.385a.562.562 0 0 1-.84.61l-4.725-2.885a.562.562 0 0 0-.586 0L6.982 20.54a.562.562 0 0 1-.84-.61l1.285-5.386a.562.562 0 0 0-.182-.557l-4.204-3.602a.562.562 0 0 1 .321-.988l5.518-.442a.563.563 0 0 0 .475-.345L11.48 3.5Z"/></svg>
                            <span>Ratings &amp; Concerns</span>
                        </a>
                        <a href="{{ route('admin.rosary-studio.index') }}"
                           class="flex items-center gap-3 px-3.5 py-2 rounded-xl transition {{ request()->routeIs('admin.rosary-studio.*') ? $navActive : $navIdle }}">
                            <svg class="h-4.5 w-4.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M12 18.75a6 6 0 0 0 6-6v-1.5m-6 7.5a6 6 0 0 1-6-6v-1.5m6 7.5v3.75m-3.75 0h7.5M12 15.75a3 3 0 0 1-3-3V4.5a3 3 0 1 1 6 0v8.25a3 3 0 0 1-3 3Z"/></svg>
                            <span>Rosary &amp; Voice Studio</span>
                        </a>
                        <a href="{{ route('books') }}" target="_blank"
                           class="flex items-center gap-3 px-3.5 py-2 rounded-xl transition {{ $navIdle }}">
                            <svg class="h-4.5 w-4.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25"/></svg>
                            <span>Catholic Books &amp; Ordo</span>
                        </a>
                    @endcan
                    @can('audit_logs.view')
                        <a href="{{ route('admin.audit-logs.index') }}"
                           class="flex items-center gap-3 px-3.5 py-2 rounded-xl transition {{ request()->routeIs('admin.audit-logs.*') ? $navActive : $navIdle }}">
                            <svg class="h-4.5 w-4.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z"/></svg>
                            <span>Audit Logs</span>
                        </a>
                    @endcan
                    @if($authUser->can('settings.manage') || $authUser->can('notifications.manage_providers'))
                        <a href="{{ route('admin.api-health.index') }}"
                           class="flex items-center gap-3 px-3.5 py-2 rounded-xl transition {{ request()->routeIs('admin.api-health.*') ? $navActive : $navIdle }}">
                            <svg class="h-4.5 w-4.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75Z"/></svg>
                            <span>API Health &amp; Status</span>
                        </a>
                    @endif
                </div>
            @endif
        </nav>

        <!-- Bottom Profile Card & Logout (Matching Reference Mockups) -->
        <div class="mt-auto border-t border-white/10 bg-[#071933]/70">
            <div class="px-4 pt-3.5 pb-2 flex items-center gap-3">
                @if($authUser->avatarUrl())
                    <img src="{{ $authUser->avatarUrl() }}" alt="{{ $authUser->name }}" class="h-9 w-9 rounded-full object-cover ring-2 ring-[#F5C542]/50 shrink-0">
                @else
                    <div class="h-9 w-9 rounded-full bg-gradient-to-br from-[#F5C542] to-[#E2AF24] text-[#081F3F] font-extrabold text-xs flex items-center justify-center shrink-0">
                        {{ $initials }}
                    </div>
                @endif
                <div class="min-w-0 flex-1 leading-tight">
                    <p class="text-xs font-bold text-white truncate">{{ $authUser->name }}</p>
                    <p class="text-[11px] text-sky-200/80 truncate">{{ $roleLabel }}</p>
                    @if($authUser->hasConfirmedTwoFactorAuthentication())
                        <span class="inline-flex items-center gap-1 text-[10px] font-bold text-emerald-300 mt-0.5">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span>
                            2FA Active
                        </span>
                    @endif
                </div>
            </div>
            <div class="px-4 pb-3.5 pt-1">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                            class="w-full flex items-center gap-3 px-3.5 py-2 rounded-xl text-sm font-semibold text-rose-400 hover:bg-rose-500/15 hover:text-rose-300 transition cursor-pointer">
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9"/>
                        </svg>
                        <span>Logout</span>
                    </button>
                </form>
                <button type="button" id="pycPwaInstallBtn" class="hidden mt-1.5 w-full flex items-center justify-center gap-2 px-3 py-2 rounded-xl bg-[#F5C542]/15 border border-[#F5C542]/40 text-xs font-bold text-[#F5C542] hover:bg-[#F5C542]/25 transition cursor-pointer">
                    <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
                    <span>Install CYC App</span>
                </button>
            </div>
        </div>
    </aside>

    <!-- Main Right Workspace -->
    <div class="flex-1 flex flex-col min-w-0">
        <!-- Top Bar (Executive Navy Header with Gold Border OR Clean Member Breadcrumb Header) -->
        @if($isExecutive)
            <header class="fixed top-0 left-0 lg:left-64 right-0 z-30 bg-[#0B2545]/92 backdrop-blur-xl text-white border-b-2 border-[#F5C542] px-3 sm:px-8 py-2.5 sm:py-3 flex items-center justify-between gap-2 sm:gap-4 shadow-sm">
                <div class="flex items-center gap-2 sm:gap-3 min-w-0 flex-1 overflow-hidden">
                    <button type="button"
                            onclick="document.getElementById('pycSidebar').classList.remove('-translate-x-full'); document.getElementById('pycSidebarBackdrop').classList.remove('hidden');"
                            class="lg:hidden shrink-0 rounded-xl border border-white/20 p-1.5 sm:p-2 text-sky-100 hover:bg-white/10 cursor-pointer"
                            aria-label="Open menu">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/></svg>
                    </button>
                    <div class="flex items-center gap-1.5 sm:gap-2 text-xs sm:text-sm font-bold min-w-0 flex-1 overflow-hidden">
                        <span class="text-white truncate">{{ $authUser->name }}</span>
                        <span class="hidden sm:inline text-sky-300/70 shrink-0">&mdash;</span>
                        <span class="hidden sm:inline text-[#F5C542] shrink-0">{{ $roleLabel }}</span>
                        @if($authUser->hasConfirmedTwoFactorAuthentication())
                            <span class="hidden md:inline-flex items-center gap-1 ml-1 text-xs font-semibold text-emerald-300 shrink-0">
                                &bull; 2FA Active
                            </span>
                        @endif
                    </div>
                </div>

                <div class="flex items-center gap-1.5 sm:gap-3 shrink-0">
                    @can('members.view')
                        <form method="GET" action="{{ route('membership.index') }}" class="hidden md:flex items-center">
                            <div class="relative">
                                <svg class="h-4 w-4 text-sky-200/70 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/></svg>
                                <input type="text" name="q" value="{{ request('q') }}" placeholder="Search members..."
                                       class="w-48 lg:w-64 rounded-xl bg-white/10 border border-white/15 pl-9 pr-3 py-1.5 text-xs text-white placeholder:text-sky-200/60 focus:bg-white/15 focus:outline-none focus:ring-2 focus:ring-[#F5C542]/50">
                            </div>
                        </form>
                    @endcan
                    <button type="button"
                            onclick="window.pycOpenCommandPalette()"
                            class="hidden sm:inline-flex items-center gap-2 rounded-xl bg-white/10 hover:bg-white/20 border border-white/15 px-3 py-1.5 text-xs text-sky-100 transition cursor-pointer"
                            title="Quick Command Search (Ctrl+K)">
                        <span>Quick Jump</span>
                        <kbd class="px-1.5 py-0.5 rounded bg-white/15 text-[10px] font-mono font-bold text-[#F5C542]">Ctrl+K</kbd>
                    </button>
                    <a href="{{ route('home', ['landing' => 1]) }}"
                       class="pyc-tap inline-flex items-center gap-1.5 rounded-xl bg-white/10 hover:bg-white/20 border border-white/15 px-2.5 sm:px-3 py-1.5 text-xs font-semibold text-sky-100 transition"
                       title="Public Landing Page"
                       aria-label="Public Landing Page">
                        <svg class="h-4 w-4 text-[#F5C542]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m2.25 12 8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25"/></svg>
                        <span class="hidden md:inline">Landing Page</span>
                    </a>
                    <button type="button"
                            onclick="window.pycToggleTheme()"
                            class="rounded-xl p-2 text-sky-200 hover:bg-white/10 hover:text-[#F5C542] transition cursor-pointer"
                            title="Toggle Light / Dark Mode"
                            aria-label="Toggle Light / Dark Mode">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.72 9.72 0 0 1 18 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 0 0 3 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 0 0 9.002-5.998Z"/></svg>
                    </button>

                    <details class="relative" id="pycOnlineUsersMenu">
                        <summary class="list-none inline-flex items-center gap-1.5 rounded-xl bg-emerald-500/15 hover:bg-emerald-500/25 border border-emerald-400/30 px-2.5 py-1.5 text-xs font-bold text-emerald-200 transition cursor-pointer"
                                 title="Members & Officers Currently Online">
                            <span class="h-2 w-2 rounded-full bg-emerald-400 animate-pulse"></span>
                            <span class="hidden sm:inline">Online</span>
                            <span id="pycTopOnlineCount" class="px-1.5 py-0.5 rounded-full bg-emerald-400 text-[#081F3F] text-[10px] font-extrabold leading-none">0</span>
                        </summary>
                        <div class="absolute right-0 mt-2 w-[calc(100vw-1.5rem)] sm:w-80 rounded-2xl bg-white py-2 shadow-xl ring-1 ring-slate-200 z-50 text-xs text-slate-900">
                            <div class="px-4 py-2 border-b border-slate-100 flex items-center justify-between gap-2">
                                <span class="font-extrabold text-[#0B2545]">Currently Online</span>
                                <span id="pycTopOnlineBreakdown" class="text-[10px] font-bold text-emerald-700">0 active</span>
                            </div>
                            <div id="pycTopOnlineList" class="max-h-72 overflow-y-auto divide-y divide-slate-100">
                                <p class="px-4 py-4 text-center text-slate-400">Loading online users...</p>
                            </div>
                        </div>
                    </details>

                    <details class="relative" data-pyc-dropdown>
                        <summary class="list-none relative rounded-xl p-2 text-sky-200 hover:bg-white/10 hover:text-white transition cursor-pointer"
                                 title="Notifications & Preferences">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0"/>
                            </svg>
                            @if($unreadBellCount > 0)
                                <span class="absolute -top-0.5 -right-0.5 h-4 min-w-[16px] px-1 rounded-full bg-[#F5C542] text-[#081F3F] text-[10px] font-extrabold flex items-center justify-center">
                                    {{ $unreadBellCount > 9 ? '9+' : $unreadBellCount }}
                                </span>
                            @endif
                        </summary>
                        <div class="fixed inset-x-3 top-16 sm:absolute sm:inset-x-auto sm:right-0 sm:top-auto sm:mt-2 sm:w-80 rounded-2xl bg-white py-2 shadow-xl ring-1 ring-slate-200 z-50 text-xs text-slate-900">
                            <div class="px-4 py-2 border-b border-slate-100 flex items-center justify-between">
                                <span class="font-extrabold text-[#0F2D59]">Notifications ({{ $unreadBellCount }} unread)</span>
                                @if($unreadBellCount > 0)
                                    <form method="POST" action="{{ route('profile.notifications.mark-all-read') }}">
                                        @csrf
                                        <button type="submit" class="text-[11px] font-bold text-[#1E549F] hover:underline cursor-pointer">Mark all read</button>
                                    </form>
                                @endif
                            </div>
                            <div class="divide-y divide-slate-100 max-h-64 overflow-y-auto">
                                @forelse($recentBellNotifications as $bellNote)
                                    @php
                                        $bellType = data_get($bellNote->data, 'type');
                                        $bellRoomId = data_get($bellNote->data, 'room_id');
                                        $bellActionUrl = data_get($bellNote->data, 'action_url');
                                        $bellOpenUrl = route('profile.notifications.open', $bellNote->id);
                                    @endphp
                                    <div class="px-4 py-2.5 transition {{ $bellNote->read_at === null ? 'bg-sky-50/70 hover:bg-sky-100/70' : 'hover:bg-slate-50' }}">
                                        <a href="{{ $bellOpenUrl }}" class="block group">
                                            <div class="flex items-start justify-between gap-2">
                                                <p class="font-bold text-slate-800 group-hover:text-[#1E549F] transition">{{ data_get($bellNote->data, 'title', 'CYC Notification') }}</p>
                                                @if($bellNote->read_at === null)
                                                    <span class="mt-1 h-2 w-2 rounded-full bg-[#1E549F] shrink-0" title="Unread"></span>
                                                @endif
                                            </div>
                                            <p class="text-[11px] text-slate-500 line-clamp-2">{{ data_get($bellNote->data, 'body', data_get($bellNote->data, 'message', '')) }}</p>
                                        </a>
                                        @if($bellType === 'game_invite' && $bellRoomId && $bellActionUrl)
                                            <div class="mt-1.5 flex items-center gap-2">
                                                <a href="{{ $bellOpenUrl }}" class="px-2.5 py-1 rounded-lg bg-[#0F2D59] text-white text-[10px] font-bold hover:bg-[#16407B]">Accept &amp; Join</a>
                                                @if($bellNote->read_at === null)
                                                    <button type="button" onclick="window.pycDeclineGameInvite({{ (int) $bellRoomId }}, this)" class="px-2.5 py-1 rounded-lg border border-rose-200 bg-rose-50 text-rose-700 text-[10px] font-bold hover:bg-rose-100 cursor-pointer">Decline</button>
                                                @endif
                                            </div>
                                        @elseif($bellType === 'game_turn' && $bellActionUrl)
                                            <div class="mt-1.5">
                                                <a href="{{ $bellOpenUrl }}" class="inline-block px-2.5 py-1 rounded-lg bg-emerald-600 text-white text-[10px] font-bold hover:bg-emerald-700">Play Your Turn &rarr;</a>
                                            </div>
                                        @endif
                                        @php
                                            $bellDt = $bellNote->created_at?->timezone('Africa/Accra');
                                            $bellDateLabel = $bellDt ? ($bellDt->isToday() ? 'Today, '.$bellDt->format('g:i A') : $bellDt->format('d M Y, g:i A')) : '';
                                        @endphp
                                        <div class="mt-1 flex items-center justify-between gap-2">
                                            <p class="text-[10px] text-slate-400">{{ $bellDateLabel }}</p>
                                            <div class="flex items-center gap-2">
                                                @if($bellNote->read_at === null)
                                                    <form method="POST" action="{{ route('profile.notifications.read', $bellNote->id) }}">
                                                        @csrf
                                                        <button type="submit" class="text-[10px] font-bold text-[#1E549F] hover:underline cursor-pointer">Mark read</button>
                                                    </form>
                                                @endif
                                                <a href="{{ $bellOpenUrl }}" class="text-[10px] font-bold text-slate-500 hover:text-[#1E549F]">Open &rarr;</a>
                                            </div>
                                        </div>
                                    </div>
                                @empty
                                    <p class="px-4 py-6 text-center text-slate-400">No notifications yet.</p>
                                @endforelse
                            </div>
                            <a href="{{ route('profile.notifications') }}" class="block px-4 py-2 border-t border-slate-100 text-center font-bold text-[#1E549F] hover:bg-slate-50">
                                All Notifications &rarr;
                            </a>
                        </div>
                    </details>

                    <details class="relative group" data-pyc-dropdown>
                        <summary class="list-none flex items-center gap-2.5 rounded-2xl px-2.5 py-1 hover:bg-white/10 transition cursor-pointer select-none">
                            @if($authUser->avatarUrl())
                                <img src="{{ $authUser->avatarUrl() }}" alt="{{ $authUser->name }}" class="h-8 w-8 rounded-full object-cover ring-2 ring-[#F5C542]/60 shrink-0">
                            @else
                                <div class="h-8 w-8 rounded-full bg-[#F5C542] text-[#081F3F] font-extrabold text-xs flex items-center justify-center shrink-0">
                                    {{ $initials }}
                                </div>
                            @endif
                            <span class="hidden sm:inline text-xs font-bold text-white">{{ $authUser->name }}</span>
                            <svg class="h-3.5 w-3.5 text-sky-200" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/></svg>
                        </summary>

                        <div class="absolute right-0 mt-2 w-56 rounded-2xl bg-white py-2 shadow-xl ring-1 ring-slate-200 z-50 text-xs text-slate-900">
                            <div class="px-4 py-2 border-b border-slate-100">
                                <p class="font-bold text-slate-900 truncate">{{ $authUser->name }}</p>
                                <p class="text-slate-500">{{ $roleLabel }}</p>
                            </div>
                            @if($authUser->hasRole('super_admin') || $authUser->can('notifications.manage_providers'))
                                <a href="{{ route('profile.notifications') }}" class="block px-4 py-2 font-medium text-slate-700 hover:bg-slate-50">Notification Preferences</a>
                            @else
                                <a href="{{ route('profile.notifications') }}" class="block px-4 py-2 font-medium text-slate-700 hover:bg-slate-50">My Notifications</a>
                            @endif
                            <a href="{{ route('profile.security') }}" class="block px-4 py-2 font-medium text-slate-700 hover:bg-slate-50">Security &amp; 2FA</a>
                            <a href="{{ route('home') }}" class="block px-4 py-2 font-medium text-slate-700 hover:bg-slate-50">Public CYC Website</a>
                            <div class="my-1 border-t border-slate-100"></div>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="w-full text-left px-4 py-2 font-semibold text-rose-600 hover:bg-rose-50 cursor-pointer">
                                    Sign Out
                                </button>
                            </form>
                        </div>
                    </details>
                </div>
            </header>
        @else
            <header class="pyc-member-header fixed top-0 left-0 lg:left-64 right-0 z-30 bg-white/85 backdrop-blur-xl border-b border-white/60 ring-1 ring-slate-900/[0.04] px-3 sm:px-8 py-2.5 sm:py-3.5 flex items-center justify-between gap-2 sm:gap-4">
                <div class="flex items-center gap-2 sm:gap-3 min-w-0 flex-1 overflow-hidden">
                    <button type="button"
                            onclick="document.getElementById('pycSidebar').classList.remove('-translate-x-full'); document.getElementById('pycSidebarBackdrop').classList.remove('hidden');"
                            class="pyc-header-icon-btn lg:hidden shrink-0 rounded-xl border border-slate-200 p-1.5 sm:p-2 text-slate-600 hover:bg-slate-50 cursor-pointer"
                            aria-label="Open menu">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/></svg>
                    </button>
                    <div class="flex items-center gap-1.5 sm:gap-2 text-xs sm:text-sm font-semibold text-slate-500 min-w-0 flex-1 overflow-hidden">
                        <a href="{{ route('dashboard') }}" class="pyc-member-breadcrumb-link hidden sm:inline text-[#0F2D59] hover:underline shrink-0">{{ $portalLabel }}</a>
                        <span class="hidden sm:inline text-slate-400 shrink-0">&rsaquo;</span>
                        <span class="text-slate-800 font-bold truncate block min-w-0">{{ $title ?? 'Dashboard' }}</span>
                    </div>
                </div>

                <!-- Right User Profile & Quick Actions -->
                <div class="flex items-center gap-1 sm:gap-3 shrink-0">
                    <span class="hidden md:inline text-sm font-extrabold text-slate-900">
                        Welcome back, {{ explode(' ', trim((string) $authUser->name))[0] ?? $authUser->name }}!
                    </span>
                    <button type="button"
                            onclick="window.pycOpenCommandPalette()"
                            class="pyc-quick-jump-btn hidden sm:inline-flex items-center gap-2 rounded-xl bg-slate-100 hover:bg-slate-200 border border-slate-200 px-3 py-1.5 text-xs font-medium text-slate-700 transition cursor-pointer"
                            title="Quick Command Search (Ctrl+K)">
                        <span>Quick Jump</span>
                        <kbd class="px-1.5 py-0.5 rounded bg-white border border-slate-200 text-[10px] font-mono font-bold text-[#0F2D59]">Ctrl+K</kbd>
                    </button>
                    <a href="{{ route('home', ['landing' => 1]) }}"
                       class="pyc-header-icon-btn pyc-tap inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white/80 hover:bg-slate-100 px-2.5 sm:px-3 py-1.5 text-xs font-bold text-[#0F2D59] transition"
                       title="Public Landing Page"
                       aria-label="Public Landing Page">
                        <svg class="h-4 w-4 text-[#1E549F]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m2.25 12 8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25"/></svg>
                        <span class="hidden md:inline">Landing Page</span>
                    </a>
                    <button type="button"
                            onclick="window.pycToggleTheme()"
                            class="pyc-header-icon-btn rounded-xl p-2 text-slate-500 hover:bg-slate-100 hover:text-[#0F2D59] transition cursor-pointer"
                            title="Toggle Light / Dark Mode"
                            aria-label="Toggle Light / Dark Mode">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.72 9.72 0 0 1 18 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 0 0 3 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 0 0 9.002-5.998Z"/></svg>
                    </button>

                    <details class="relative" data-pyc-dropdown>
                        <summary class="pyc-header-icon-btn list-none relative rounded-xl p-2 text-slate-500 hover:bg-slate-100 hover:text-[#0F2D59] transition cursor-pointer"
                                 title="Notifications & Preferences">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0"/>
                            </svg>
                            @if($unreadBellCount > 0)
                                <span class="absolute -top-0.5 -right-0.5 h-4 min-w-[16px] px-1 rounded-full bg-[#0F2D59] text-[#F5C542] text-[10px] font-extrabold flex items-center justify-center">
                                    {{ $unreadBellCount > 9 ? '9+' : $unreadBellCount }}
                                </span>
                            @endif
                        </summary>
                        <div class="fixed inset-x-3 top-16 sm:absolute sm:inset-x-auto sm:right-0 sm:top-auto sm:mt-2 sm:w-80 rounded-2xl bg-white py-2 shadow-xl ring-1 ring-slate-200 z-50 text-xs text-slate-900">
                            <div class="px-4 py-2 border-b border-slate-100 flex items-center justify-between">
                                <span class="font-extrabold text-[#0F2D59]">Notifications ({{ $unreadBellCount }} unread)</span>
                                @if($unreadBellCount > 0)
                                    <form method="POST" action="{{ route('profile.notifications.mark-all-read') }}">
                                        @csrf
                                        <button type="submit" class="text-[11px] font-bold text-[#1E549F] hover:underline cursor-pointer">Mark all read</button>
                                    </form>
                                @endif
                            </div>
                            <div class="divide-y divide-slate-100 max-h-64 overflow-y-auto">
                                @forelse($recentBellNotifications as $bellNote)
                                    @php
                                        $bellType = data_get($bellNote->data, 'type');
                                        $bellRoomId = data_get($bellNote->data, 'room_id');
                                        $bellActionUrl = data_get($bellNote->data, 'action_url');
                                        $bellOpenUrl = route('profile.notifications.open', $bellNote->id);
                                    @endphp
                                    <div class="px-4 py-2.5 transition {{ $bellNote->read_at === null ? 'bg-sky-50/70 hover:bg-sky-100/70' : 'hover:bg-slate-50' }}">
                                        <a href="{{ $bellOpenUrl }}" class="block group">
                                            <div class="flex items-start justify-between gap-2">
                                                <p class="font-bold text-slate-800 group-hover:text-[#1E549F] transition">{{ data_get($bellNote->data, 'title', 'CYC Notification') }}</p>
                                                @if($bellNote->read_at === null)
                                                    <span class="mt-1 h-2 w-2 rounded-full bg-[#1E549F] shrink-0" title="Unread"></span>
                                                @endif
                                            </div>
                                            <p class="text-[11px] text-slate-500 line-clamp-2">{{ data_get($bellNote->data, 'body', data_get($bellNote->data, 'message', '')) }}</p>
                                        </a>
                                        @if($bellType === 'game_invite' && $bellRoomId && $bellActionUrl)
                                            <div class="mt-1.5 flex items-center gap-2">
                                                <a href="{{ $bellOpenUrl }}" class="px-2.5 py-1 rounded-lg bg-[#0F2D59] text-white text-[10px] font-bold hover:bg-[#16407B]">Accept &amp; Join</a>
                                                @if($bellNote->read_at === null)
                                                    <button type="button" onclick="window.pycDeclineGameInvite({{ (int) $bellRoomId }}, this)" class="px-2.5 py-1 rounded-lg border border-rose-200 bg-rose-50 text-rose-700 text-[10px] font-bold hover:bg-rose-100 cursor-pointer">Decline</button>
                                                @endif
                                            </div>
                                        @elseif($bellType === 'game_turn' && $bellActionUrl)
                                            <div class="mt-1.5">
                                                <a href="{{ $bellOpenUrl }}" class="inline-block px-2.5 py-1 rounded-lg bg-emerald-600 text-white text-[10px] font-bold hover:bg-emerald-700">Play Your Turn &rarr;</a>
                                            </div>
                                        @endif
                                        @php
                                            $bellDt = $bellNote->created_at?->timezone('Africa/Accra');
                                            $bellDateLabel = $bellDt ? ($bellDt->isToday() ? 'Today, '.$bellDt->format('g:i A') : $bellDt->format('d M Y, g:i A')) : '';
                                        @endphp
                                        <div class="mt-1 flex items-center justify-between gap-2">
                                            <p class="text-[10px] text-slate-400">{{ $bellDateLabel }}</p>
                                            <div class="flex items-center gap-2">
                                                @if($bellNote->read_at === null)
                                                    <form method="POST" action="{{ route('profile.notifications.read', $bellNote->id) }}">
                                                        @csrf
                                                        <button type="submit" class="text-[10px] font-bold text-[#1E549F] hover:underline cursor-pointer">Mark read</button>
                                                    </form>
                                                @endif
                                                <a href="{{ $bellOpenUrl }}" class="text-[10px] font-bold text-slate-500 hover:text-[#1E549F]">Open &rarr;</a>
                                            </div>
                                        </div>
                                    </div>
                                @empty
                                    <p class="px-4 py-6 text-center text-slate-400">No notifications yet.</p>
                                @endforelse
                            </div>
                            <a href="{{ route('profile.notifications') }}" class="block px-4 py-2 border-t border-slate-100 text-center font-bold text-[#1E549F] hover:bg-slate-50">
                                All Notifications &rarr;
                            </a>
                        </div>
                    </details>

                    <details class="relative group" data-pyc-dropdown>
                        <summary class="list-none flex items-center gap-2.5 rounded-2xl px-2 py-1 hover:bg-slate-100/80 transition cursor-pointer select-none">
                            @if($authUser->avatarUrl())
                                <img src="{{ $authUser->avatarUrl() }}" alt="{{ $authUser->name }}" class="h-9 w-9 rounded-full object-cover ring-2 ring-[#0F2D59]/15 shrink-0">
                            @else
                                <div class="h-9 w-9 rounded-full bg-gradient-to-br from-[#0F2D59] to-[#1E549F] text-white font-bold text-xs flex items-center justify-center shadow-xs shrink-0">
                                    {{ $initials }}
                                </div>
                            @endif
                            <svg class="h-3.5 w-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/></svg>
                        </summary>

                        <div class="absolute right-0 mt-2 w-56 rounded-2xl bg-white py-2 shadow-xl ring-1 ring-slate-200 z-50 text-xs">
                            <div class="px-4 py-2 border-b border-slate-100">
                                <p class="font-bold text-slate-900 truncate">{{ $authUser->name }}</p>
                                <p class="text-slate-500">{{ $roleLabel }}</p>
                            </div>
                            <a href="{{ route('member.profile') }}" class="block px-4 py-2 font-medium text-slate-700 hover:bg-slate-50">My Member Profile</a>
                            @if($authUser->hasRole('super_admin') || $authUser->can('notifications.manage_providers'))
                                <a href="{{ route('profile.notifications') }}" class="block px-4 py-2 font-medium text-slate-700 hover:bg-slate-50">Notification Preferences</a>
                            @else
                                <a href="{{ route('profile.notifications') }}" class="block px-4 py-2 font-medium text-slate-700 hover:bg-slate-50">My Notifications</a>
                            @endif
                            <a href="{{ route('profile.security') }}" class="block px-4 py-2 font-medium text-slate-700 hover:bg-slate-50">Security &amp; 2FA</a>
                            <a href="{{ route('home') }}" class="block px-4 py-2 font-medium text-slate-700 hover:bg-slate-50">Public CYC Website</a>
                            <div class="my-1 border-t border-slate-100"></div>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="w-full text-left px-4 py-2 font-semibold text-rose-600 hover:bg-rose-50 cursor-pointer">
                                    Sign Out
                                </button>
                            </form>
                        </div>
                    </details>
                </div>
            </header>
        @endif

        <!-- Page Workspace Canvas -->
        <main class="{{ !empty($fullScreenApp) ? 'flex-1 min-w-0 pt-16 sm:pt-18 px-2 pb-2 sm:px-4 sm:pb-4 lg:px-5 lg:pb-5 w-full mx-auto flex flex-col' : 'flex-1 min-w-0 px-3.5 sm:px-6 lg:px-8 pt-18 sm:pt-22 pb-24 lg:pb-8 max-w-7xl w-full mx-auto space-y-4 sm:space-y-6' }}">
            @if(empty($fullScreenApp))
                <!-- Prominent Page Title & Subtitle (Matching Reference Mockups) -->
                <div class="flex flex-wrap items-center justify-between gap-3 sm:gap-4">
                    <div class="min-w-0">
                        <h1 class="text-xl sm:text-[1.75rem] font-extrabold tracking-tight text-slate-900 leading-tight">
                            {{ $heading ?? ($title ?? 'Dashboard') }}
                        </h1>
                        @if(!empty($subheading))
                            <p class="text-sm text-slate-500 mt-1">{{ $subheading }}</p>
                        @endif
                    </div>
                    @if(!empty($headerActions))
                        <div>{{ $headerActions }}</div>
                    @endif
                </div>
            @endif

            @if (session('status'))
                <div class="rounded-2xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm font-medium text-emerald-800 flex items-center gap-2.5">
                    <span class="h-5 w-5 rounded-full bg-emerald-500 text-white flex items-center justify-center text-xs font-bold shrink-0">&check;</span>
                    <span>
                        @if (session('status') === 'two-factor-authentication-enabled')
                            Two-factor authentication secret generated. Scan the QR code below and enter a 6-digit code to confirm activation.
                        @elseif (session('status') === 'two-factor-authentication-confirmed')
                            Two-factor authentication is now confirmed and active on your account.
                        @elseif (session('status') === 'two-factor-authentication-disabled')
                            Two-factor authentication has been disabled.
                        @elseif (session('status') === 'recovery-codes-generated')
                            New emergency recovery codes have been generated. Store them safely offline.
                        @elseif (session('status') === 'password-updated')
                            Your password has been updated.
                        @elseif (session('status') === 'profile-information-updated')
                            Your profile details have been updated.
                        @else
                            {{ session('status') }}
                        @endif
                    </span>
                </div>
            @endif

            @if (session('warning'))
                <div class="rounded-2xl bg-amber-50 border border-amber-200 px-4 py-3 text-sm text-amber-900 font-medium">
                    {{ session('warning') }}
                </div>
            @endif

            @if ($errors->any() || $errors->updatePassword->any())
                <div class="rounded-2xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-800">
                    <ul class="list-disc pl-5 space-y-1">
                        @foreach ($errors->any() ? $errors->all() : $errors->updatePassword->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @php
                $portalCelebrant = $authUser->memberAccount()->with('member.groups')->first()?->member;
                $isPortalBirthday = (bool) config('pyc.events.birthday_celebration_enabled', true) && $portalCelebrant !== null && $portalCelebrant->isBirthdayToday();
                $portalBdayKey = now('Africa/Accra')->format('Y-m-d');
            @endphp

            @if($isPortalBirthday)
                @php
                    $portalCelebrantPhoto = $portalCelebrant->resolvedProfilePhotoUrl();
                @endphp
                <canvas id="pycPortalConfetti" class="hidden fixed inset-0 z-[75] pointer-events-none"></canvas>
                <div id="pycPortalBirthdayBanner"
                     class="hidden rounded-2xl bg-gradient-to-r from-[#0B2545] via-[#13386B] to-[#1E549F] text-white border-2 border-[#F5C542] p-4 sm:p-5 shadow-lg flex flex-wrap items-center justify-between gap-4">
                    <div class="flex items-center gap-4 min-w-0">
                        @if($portalCelebrantPhoto)
                            <img src="{{ $portalCelebrantPhoto }}"
                                 alt="{{ $portalCelebrant->fullName() }}"
                                 class="h-14 w-14 rounded-2xl object-cover ring-2 ring-[#F5C542] shrink-0">
                        @else
                            <div class="h-14 w-14 rounded-2xl bg-white/10 ring-2 ring-[#F5C542] flex items-center justify-center shrink-0">
                                <svg class="h-7 w-7 text-[#F5C542]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8.25v-1.5m0 1.5c-1.355 0-2.697.056-4.024.166C6.845 8.51 6 9.473 6 10.608v2.513m6-4.871c1.355 0 2.697.056 4.024.166C17.155 8.51 18 9.473 18 10.608v2.513M15 8.25v-1.5m-6 1.5v-1.5m12 9.75-1.5.75a3.354 3.354 0 0 1-3 0 3.354 3.354 0 0 0-3 0 3.354 3.354 0 0 1-3 0 3.354 3.354 0 0 0-3 0 3.354 3.354 0 0 1-3 0L3 16.5m15-3.379a48.474 48.474 0 0 0-6-.371c-2.032 0-4.034.126-6 .371m12 0c.39.049.777.102 1.163.16 1.07.16 1.837 1.094 1.837 2.175v5.169c0 .621-.504 1.125-1.125 1.125H4.125A1.125 1.125 0 0 1 3 20.625v-5.17c0-1.08.768-2.014 1.837-2.174A47.78 47.78 0 0 1 6 13.12M12.265 3.11a.375.375 0 1 1-.53 0L12 2.845l.265.265Zm-3 0a.375.375 0 1 1-.53 0L9 2.845l.265.265Zm6 0a.375.375 0 1 1-.53 0L15 2.845l.265.265Z"/>
                                </svg>
                            </div>
                        @endif
                        <div class="min-w-0">
                            <p class="text-[11px] font-extrabold uppercase tracking-wider text-[#F5C542]">Birthday Blessings</p>
                            <h2 class="text-base sm:text-lg font-extrabold truncate">
                                Happy Birthday, {{ $portalCelebrant->displayName() }}!
                            </h2>
                            <p class="text-xs text-sky-100 mt-0.5">
                                Warmest wishes and prayers from St. Cecilia Church Youth Council on your special day.
                            </p>
                        </div>
                    </div>
                    <button type="button"
                            onclick="window.pycDismissPortalBirthdayBanner()"
                            class="rounded-xl bg-white/10 hover:bg-white/20 border border-white/20 px-3 py-1.5 text-xs font-bold text-white transition cursor-pointer shrink-0">
                        Dismiss
                    </button>
                </div>
                <script>
                    (function () {
                        const key = 'pyc_portal_bday_banner_dismissed_{{ $portalBdayKey }}_{{ $authUser->id }}';
                        const confettiKey = 'pyc_portal_bday_confetti_{{ $portalBdayKey }}_{{ $authUser->id }}';
                        const banner = document.getElementById('pycPortalBirthdayBanner');
                        let stopConfetti = null;

                        window.pycDismissPortalBirthdayBanner = function () {
                            if (banner) banner.classList.add('hidden');
                            if (typeof stopConfetti === 'function') stopConfetti();
                            try { sessionStorage.setItem(key, '1'); } catch (_) {}
                        };

                        document.addEventListener('DOMContentLoaded', function () {
                            let dismissed = false;
                            let confettiPlayed = false;
                            try {
                                dismissed = sessionStorage.getItem(key) === '1';
                                confettiPlayed = sessionStorage.getItem(confettiKey) === '1';
                            } catch (_) {}

                            if (!dismissed && banner) {
                                banner.classList.remove('hidden');
                                if (!confettiPlayed && typeof window.pycLaunchConfetti === 'function') {
                                    stopConfetti = window.pycLaunchConfetti('pycPortalConfetti', 5000);
                                    try { sessionStorage.setItem(confettiKey, '1'); } catch (_) {}
                                }
                            }
                        });
                    })();
                </script>
            @endif

            {{ $slot }}
        </main>
    </div>
</div>

<!-- Floating Glassmorphic Mobile Bottom Navigation Dock -->
<nav class="lg:hidden fixed bottom-2.5 inset-x-3 z-30 rounded-2xl bg-[#081F3F]/92 backdrop-blur-xl border border-white/15 shadow-[0_12px_32px_rgba(8,31,63,0.42)] px-2 py-2 pyc-safe-bottom flex items-center justify-around text-[11px] font-semibold text-sky-200/85">
    <a href="{{ route('dashboard') }}" class="pyc-tap flex flex-col items-center gap-0.5 {{ request()->routeIs('dashboard') ? 'text-[#F5C542]' : '' }}">
        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m2.25 12 8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25"/></svg>
        <span>Home</span>
    </a>
    @if($isPriest)
        <a href="{{ route('prayer-wall.index') }}" class="flex flex-col items-center gap-0.5 {{ request()->routeIs('prayer-wall.*') ? 'text-[#F5C542]' : '' }}">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z"/></svg>
            <span>Intentions</span>
        </a>
        <a href="{{ route('chat.index') }}" class="relative flex flex-col items-center gap-0.5 {{ request()->routeIs('chat.*') ? 'text-[#F5C542]' : '' }}">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a5.969 5.969 0 0 1-.474-.065 4.48 4.48 0 0 0 .978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z"/></svg>
            <span>Chat</span>
            @if($unreadDirectChatBadge > 0)
                <span class="absolute -top-1 right-0 px-1 min-w-[16px] h-4 rounded-full bg-amber-400 text-[#081F3F] text-[9px] font-extrabold flex items-center justify-center">{{ $unreadDirectChatBadge }}</span>
            @endif
        </a>
        <a href="{{ route('profile.security') }}" class="flex flex-col items-center gap-0.5 {{ request()->routeIs('profile.security') ? 'text-[#F5C542]' : '' }}">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.325.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 0 1 1.37.49l1.296 2.247a1.125 1.125 0 0 1-.26 1.431l-1.003.827c-.293.241-.438.613-.43.992a7.723 7.723 0 0 1 0 .255c-.008.378.137.75.43.991l1.004.827c.424.35.534.955.26 1.43l-1.298 2.247a1.125 1.125 0 0 1-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.47 6.47 0 0 1-.22.128c-.331.183-.581.495-.644.869l-.213 1.281c-.09.543-.56.94-1.11.94h-2.594c-.55 0-1.019-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 0 1-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 0 1-1.369-.49l-1.297-2.247a1.125 1.125 0 0 1 .26-1.431l1.004-.827c.292-.24.437-.613.43-.991a6.932 6.932 0 0 1 0-.255c.007-.38-.138-.751-.43-.992l-1.004-.827a1.125 1.125 0 0 1-.26-1.43l1.297-2.247a1.125 1.125 0 0 1 1.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.086.22-.128.332-.183.582-.495.644-.869l.214-1.28Z"/></svg>
            <span>Settings</span>
        </a>
    @elseif(!$isExecutive)
        <a href="{{ route('member.events') }}" class="flex flex-col items-center gap-0.5 {{ request()->routeIs('member.events*') ? 'text-[#F5C542]' : '' }}">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25"/></svg>
            <span>Events</span>
        </a>
        <a href="{{ route('member.payments') }}" class="flex flex-col items-center gap-0.5 {{ request()->routeIs('member.payments*') || request()->routeIs('member.dues*') ? 'text-[#F5C542]' : '' }}">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6"/></svg>
            <span>Payments</span>
        </a>
        <a href="{{ route('roster.index') }}" class="flex flex-col items-center gap-0.5 {{ request()->routeIs('roster.*') ? 'text-[#F5C542]' : '' }}">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 6.75h12M8.25 12h12m-12 5.25h12M3.75 6.75h.007v.008H3.75V6.75Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0ZM3.75 12h.007v.008H3.75V12Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm-.375 5.25h.007v.008H3.75v-.008Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z"/></svg>
            <span>Roster</span>
        </a>
        <a href="{{ route('member.profile') }}" class="flex flex-col items-center gap-0.5 {{ request()->routeIs('member.profile*') ? 'text-[#F5C542]' : '' }}">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0"/></svg>
            <span>Profile</span>
        </a>
    @else
        @if($authUser->can('payments.view'))
            <a href="{{ route('payments.index') }}" class="relative flex flex-col items-center gap-0.5 {{ request()->routeIs('payments.*') ? 'text-[#F5C542]' : '' }}">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6"/></svg>
                <span>Verifications</span>
                @if($pendingPaymentsBadge > 0)
                    <span class="absolute -top-1 right-0 px-1 min-w-[16px] h-4 rounded-full bg-amber-400 text-[#081F3F] text-[9px] font-extrabold flex items-center justify-center">{{ $pendingPaymentsBadge }}</span>
                @endif
            </a>
        @elseif($authUser->can('members.view'))
            <a href="{{ route('membership.index') }}" class="relative flex flex-col items-center gap-0.5 {{ request()->routeIs('membership.*') ? 'text-[#F5C542]' : '' }}">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372M12 6.375a3.375 3.375 0 1 1-6.75 0"/></svg>
                <span>Members</span>
                @if($pendingMembershipBadge > 0)
                    <span class="absolute -top-1 right-0 px-1 min-w-[16px] h-4 rounded-full bg-[#F5C542] text-[#081F3F] text-[9px] font-extrabold flex items-center justify-center">{{ $pendingMembershipBadge }}</span>
                @endif
            </a>
        @elseif($authUser->can('users.manage'))
            <a href="{{ route('admin.users.index') }}" class="flex flex-col items-center gap-0.5 {{ request()->routeIs('admin.users.*') ? 'text-[#F5C542]' : '' }}">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 6.75a3 3 0 1 1-6 0"/></svg>
                <span>Users</span>
            </a>
        @endif

        @if($authUser->can('dues.view'))
            <a href="{{ route('contributions.index') }}" class="flex flex-col items-center gap-0.5 {{ request()->routeIs('contributions.*') ? 'text-[#F5C542]' : '' }}">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 6.375c0 2.278-3.694 4.125-8.25 4.125S3.75 8.653 3.75 6.375"/></svg>
                <span>Dues</span>
            </a>
        @endif

        @if($authUser->can('reports.view'))
            <a href="{{ route('reports.index') }}" class="flex flex-col items-center gap-0.5 {{ request()->routeIs('reports.*') ? 'text-[#F5C542]' : '' }}">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25"/></svg>
                <span>Reports</span>
            </a>
        @elseif($authUser->can('audit_logs.view'))
            <a href="{{ route('admin.audit-logs.index') }}" class="flex flex-col items-center gap-0.5 {{ request()->routeIs('admin.audit-logs.*') ? 'text-[#F5C542]' : '' }}">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75"/></svg>
                <span>Audit</span>
            </a>
        @endif

        <a href="{{ route('profile.security') }}" class="pyc-tap flex flex-col items-center gap-0.5 {{ request()->routeIs('profile.*') ? 'text-[#F5C542]' : '' }}">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0"/></svg>
            <span>Settings</span>
        </a>
    @endif
    <button type="button" onclick="window.pycToggleMobileAppSheet?.(true)" class="pyc-tap flex flex-col items-center gap-0.5 text-sky-200/90 hover:text-[#F5C542] cursor-pointer">
        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z"/></svg>
        <span>More</span>
    </button>
</nav>

<!-- Native Mobile App Launcher Bottom Sheet -->
<div id="pycMobileAppSheet" class="lg:hidden fixed inset-0 z-[70] hidden items-end justify-center bg-slate-950/60 backdrop-blur-xs" onclick="if (event.target === this) window.pycToggleMobileAppSheet?.(false)">
    <div class="w-full rounded-t-3xl bg-[#0B2545]/95 backdrop-blur-2xl text-white border-t border-white/20 p-5 pb-8 shadow-2xl space-y-4">
        <div class="mx-auto h-1.5 w-12 rounded-full bg-white/25"></div>
        <div class="flex items-center justify-between">
            <p class="text-sm font-extrabold text-[#F5C542]">Quick App Launcher</p>
            <button type="button" onclick="window.pycToggleMobileAppSheet?.(false)" class="rounded-full p-1.5 text-sky-200 hover:bg-white/10 text-base leading-none cursor-pointer">&times;</button>
        </div>
        <div class="grid grid-cols-3 gap-3 text-center text-[11px] font-bold">
            @if(!$isExecutive && !$isPriest)
                <a href="{{ route('games.index') }}" class="pyc-tap rounded-2xl bg-white/10 border border-white/10 p-3 flex flex-col items-center gap-1.5">
                    <span class="text-lg">🎮</span><span>Games</span>
                </a>
                <a href="{{ route('chat.index') }}" class="pyc-tap rounded-2xl bg-white/10 border border-white/10 p-3 flex flex-col items-center gap-1.5">
                    <span class="text-lg">💬</span><span>Chat</span>
                </a>
                <a href="{{ route('prayer-wall.index') }}" class="pyc-tap rounded-2xl bg-white/10 border border-white/10 p-3 flex flex-col items-center gap-1.5">
                    <span class="text-lg">🙏</span><span>Prayers</span>
                </a>
                <a href="{{ route('talent-directory.index') }}" class="pyc-tap rounded-2xl bg-white/10 border border-white/10 p-3 flex flex-col items-center gap-1.5">
                    <span class="text-lg">🌟</span><span>Talents</span>
                </a>
            @endif
            <a href="{{ route('prayers') }}" class="pyc-tap rounded-2xl bg-white/10 border border-white/10 p-3 flex flex-col items-center gap-1.5">
                <span class="text-lg">📿</span><span>Rosary</span>
            </a>
            <a href="{{ route('readings') }}" class="pyc-tap rounded-2xl bg-white/10 border border-white/10 p-3 flex flex-col items-center gap-1.5">
                <span class="text-lg">📖</span><span>Readings</span>
            </a>
            <a href="{{ route('books') }}" class="pyc-tap rounded-2xl bg-white/10 border border-white/10 p-3 flex flex-col items-center gap-1.5">
                <span class="text-lg">🎵</span><span>Hymnal</span>
            </a>
            <a href="{{ route('profile.security') }}" class="pyc-tap rounded-2xl bg-white/10 border border-white/10 p-3 flex flex-col items-center gap-1.5">
                <span class="text-lg">🔐</span><span>Security</span>
            </a>
            <a href="{{ route('home', ['landing' => 1]) }}" class="pyc-tap rounded-2xl bg-white/10 border border-white/10 p-3 flex flex-col items-center gap-1.5">
                <span class="text-lg">🌐</span><span>Landing Page</span>
            </a>
            <a href="{{ route('feedback.index') }}" class="pyc-tap rounded-2xl bg-white/10 border border-white/10 p-3 flex flex-col items-center gap-1.5">
                <span class="text-lg">⭐</span><span>Rate App</span>
            </a>
            <button type="button" onclick="window.pycToggleMobileAppSheet?.(false); window.pycToggleSidebar?.(true);" class="pyc-tap rounded-2xl bg-white/10 border border-white/10 p-3 flex flex-col items-center gap-1.5 cursor-pointer">
                <span class="text-lg">☰</span><span>All Menu</span>
            </button>
        </div>
    </div>
</div>
<script>
    window.pycToggleMobileAppSheet = function (open) {
        const sheet = document.getElementById('pycMobileAppSheet');
        if (!sheet) return;
        sheet.classList.toggle('hidden', !open);
        sheet.classList.toggle('flex', !!open);
    };
</script>

@livewireScripts
@if (session('status'))
    @php
        $pycFlashMessage = match (session('status')) {
            'two-factor-authentication-enabled' => 'Two-factor authentication secret generated.',
            'two-factor-authentication-confirmed' => 'Two-factor authentication is now active.',
            'two-factor-authentication-disabled' => 'Two-factor authentication has been disabled.',
            'recovery-codes-generated' => 'New emergency recovery codes generated.',
            'password-updated' => 'Your password has been updated.',
            'profile-information-updated' => 'Your profile details have been updated.',
            default => session('status'),
        };
    @endphp
    <script>
        window.__pycFlash = {
            icon: 'success',
            message: @json($pycFlashMessage)
        };
    </script>
@elseif (session('warning'))
    <script>
        window.__pycFlash = { icon: 'warning', message: @json(session('warning')) };
    </script>
@elseif ($errors->any())
    <script>
        window.__pycFlash = { icon: 'error', message: @json($errors->first()) };
    </script>
@endif
    <x-pyc-command-palette />
    <x-pyc-rosary-loader overlay />
    <x-pyc-password-toggle />
    @if(empty($fullScreenApp))
        <x-pyc-faith-chatbot />
    @endif
    @if($isExecutive)
        <x-pyc-idle-timeout-modal />
    @endif
    @auth
        @if(!$isExecutive && !$isPriest)
            <div id="pycPortalQuizInvite" class="hidden fixed bottom-20 left-4 lg:bottom-6 lg:left-6 z-40 max-w-sm rounded-2xl bg-[#0B2545] text-white border-2 border-[#F5C542] p-4 shadow-2xl space-y-2 text-xs">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <p class="text-[10px] font-extrabold uppercase tracking-wider text-[#F5C542]">Multiplayer Quiz Invite</p>
                    <p id="pycPortalQuizInviteText" class="font-bold mt-0.5"></p>
                </div>
                <button type="button" onclick="document.getElementById('pycPortalQuizInvite').classList.add('hidden')" class="text-sky-200 hover:text-white cursor-pointer">&times;</button>
            </div>
            <div class="flex justify-end">
                <a id="pycPortalQuizInviteLink" href="{{ route('games.index', ['tab' => 'multiplayer']) }}" class="btn-pyc-gold py-1.5 px-4 text-[11px]">Join Match &rarr;</a>
            </div>
        </div>
        <script>
            (function () {
                const csrf = @json(csrf_token());
                let dismissedInviteCode = null;
                async function pingPresence() {
                    try {
                        const res = await fetch(@json(route('games.presence')), {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
                            body: JSON.stringify({}),
                        });
                        if (!res.ok) return;
                        const data = await res.json();
                        const invites = Array.isArray(data.invites) ? data.invites : [];
                        const box = document.getElementById('pycPortalQuizInvite');
                        if (invites.length > 0 && box) {
                            const inv = invites[0];
                            if (inv.code !== dismissedInviteCode) {
                                document.getElementById('pycPortalQuizInviteText').textContent = `${inv.host_name} invited you to "${inv.title}" (${inv.code})`;
                                document.getElementById('pycPortalQuizInviteLink').href = `{{ route('games.index') }}?tab=multiplayer&join=${encodeURIComponent(inv.code)}`;
                                box.classList.remove('hidden');
                            }
                        } else if (box) {
                            box.classList.add('hidden');
                        }
                    } catch (_) {}
                }
                pingPresence();
                setInterval(pingPresence, 30000);

                @if($isExecutive)
                function esc(s) {
                    return String(s || '').replace(/[&<>"']/g, function (c) {
                        return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
                    });
                }
                async function refreshOnlineUsers() {
                    try {
                        const res = await fetch(@json(route('portal.online-users')));
                        if (!res.ok) return;
                        const data = await res.json();
                        const countEl = document.getElementById('pycTopOnlineCount');
                        const breakEl = document.getElementById('pycTopOnlineBreakdown');
                        const listEl = document.getElementById('pycTopOnlineList');
                        if (countEl) countEl.textContent = String(data.count || 0);
                        if (breakEl) breakEl.textContent = `${data.officers_count || 0} Officer(s) • ${data.members_count || 0} Member(s)`;
                        if (listEl) {
                            const users = Array.isArray(data.users) ? data.users : [];
                            if (users.length === 0) {
                                listEl.innerHTML = '<p class="px-4 py-4 text-center text-slate-400">No active users right now.</p>';
                            } else {
                                listEl.innerHTML = users.map(function (u) {
                                    const statusBadge = u.status === 'in_game'
                                        ? '<span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-bold">In Quiz</span>'
                                        : '<span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[10px] font-bold">Online</span>';
                                    const sub = u.society_name ? `${esc(u.role)} • ${esc(u.society_name)}` : esc(u.role);
                                    return `<div class="px-4 py-2.5 flex items-center justify-between gap-2 hover:bg-slate-50">` +
                                        `<div class="min-w-0"><p class="font-bold text-slate-900 truncate">${esc(u.name)}</p><p class="text-[10px] text-slate-500 truncate">${sub}</p></div>` +
                                        `<div class="flex flex-col items-end gap-0.5 shrink-0">${statusBadge}<span class="text-[9px] text-slate-400">${esc(u.last_seen_ago)}</span></div>` +
                                        `</div>`;
                                }).join('');
                            }
                        }
                    } catch (_) {}
                }
                refreshOnlineUsers();
                setInterval(refreshOnlineUsers, 25000);
                @endif
            })();
        </script>
        @endif
    @endauth
    <script>
        (function () {
            function initSearchableSelects() {
                document.querySelectorAll('select[data-searchable]').forEach(function (sel) {
                    if (sel.dataset.pycSearchInit === '1') return;
                    sel.dataset.pycSearchInit = '1';

                    const opts = Array.from(sel.options).map(o => ({
                        value: o.value,
                        text: o.text,
                        selected: o.selected,
                    }));

                    const search = document.createElement('input');
                    search.type = 'search';
                    search.placeholder = sel.getAttribute('data-search-placeholder') || 'Type to filter list...';
                    search.className = 'pyc-input py-1.5 text-xs mb-1.5 bg-white';
                    sel.parentNode.insertBefore(search, sel);

                    search.addEventListener('input', function () {
                        const q = search.value.trim().toLowerCase();
                        const currentVal = sel.value;
                        sel.innerHTML = '';
                        opts.forEach(function (item) {
                            if (item.value === '' || !q || item.text.toLowerCase().includes(q)) {
                                const opt = document.createElement('option');
                                opt.value = item.value;
                                opt.text = item.text;
                                if (item.value === currentVal) opt.selected = true;
                                sel.appendChild(opt);
                            }
                        });
                    });
                });
            }
            if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initSearchableSelects);
            else initSearchableSelects();
        })();
    </script>

    <!-- Mobile App Tap-to-View Row Detail Sheet (Glassmorphic) -->
    <div id="pycMobileDetailSheet" class="fixed inset-0 z-50 hidden items-end sm:items-center justify-center bg-slate-950/55 backdrop-blur-sm">
        <div class="pyc-mobile-sheet-card w-full sm:max-w-lg bg-white/88 backdrop-blur-xl rounded-t-3xl sm:rounded-3xl shadow-2xl border border-white/70 ring-1 ring-slate-900/[0.06] max-h-[86vh] flex flex-col overflow-hidden">
            <div class="sm:hidden pt-2.5 pb-0.5 flex justify-center">
                <span class="h-1 w-10 rounded-full bg-slate-300/80"></span>
            </div>
            <div class="px-5 py-3.5 border-b border-slate-200/60 flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-[10px] font-extrabold uppercase tracking-wider text-[#1E549F]">Record Details</p>
                    <h3 id="pycMobileDetailTitle" class="text-sm font-extrabold text-[#0B2545] truncate">Details</h3>
                </div>
                <button type="button" onclick="window.pycCloseMobileDetail()" class="rounded-xl p-1.5 text-slate-500 hover:bg-slate-100 cursor-pointer" aria-label="Close details">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <div id="pycMobileDetailBody" class="p-5 overflow-y-auto space-y-3 text-xs"></div>
            <div class="px-5 py-3 border-t border-slate-100 bg-slate-50/70 flex justify-end">
                <button type="button" onclick="window.pycCloseMobileDetail()" class="btn-pyc-outline py-1.5 px-4 text-xs">Close</button>
            </div>
        </div>
    </div>

    <script>
        (function () {
            let activeRestorers = [];

            window.pycCloseMobileDetail = function () {
                const sheet = document.getElementById('pycMobileDetailSheet');
                const body = document.getElementById('pycMobileDetailBody');
                if (activeRestorers.length > 0) {
                    activeRestorers.forEach(fn => fn());
                    activeRestorers = [];
                }
                if (body) body.innerHTML = '';
                if (sheet) {
                    sheet.classList.add('hidden');
                    sheet.classList.remove('flex');
                }
            };

            function openRowDetail(titleText, headers, cells) {
                window.pycCloseMobileDetail();
                const sheet = document.getElementById('pycMobileDetailSheet');
                const titleEl = document.getElementById('pycMobileDetailTitle');
                const bodyEl = document.getElementById('pycMobileDetailBody');
                if (!sheet || !bodyEl) return;

                if (titleEl) titleEl.textContent = titleText || 'Record Details';
                bodyEl.innerHTML = '';

                cells.forEach((td, idx) => {
                    const label = headers[idx] || `Field ${idx + 1}`;
                    const rowDiv = document.createElement('div');
                    rowDiv.className = 'rounded-xl border border-slate-100 bg-slate-50/60 px-3.5 py-2.5 space-y-1';

                    const lbl = document.createElement('p');
                    lbl.className = 'text-[10px] font-extrabold uppercase tracking-wider text-slate-400';
                    lbl.textContent = label;
                    rowDiv.appendChild(lbl);

                    const valWrap = document.createElement('div');
                    valWrap.className = 'text-xs font-semibold text-slate-800 break-words flex flex-wrap items-center gap-2';

                    const placeholder = document.createComment('pyc-mobile-cell');
                    td.parentNode.insertBefore(placeholder, td);
                    const movedNodes = Array.from(td.childNodes);
                    movedNodes.forEach(n => valWrap.appendChild(n));

                    activeRestorers.push(() => {
                        movedNodes.forEach(n => td.appendChild(n));
                        if (placeholder.parentNode) placeholder.parentNode.removeChild(placeholder);
                    });

                    rowDiv.appendChild(valWrap);
                    bodyEl.appendChild(rowDiv);
                });

                sheet.classList.remove('hidden');
                sheet.classList.add('flex');
            }

            function extractConciseText(td) {
                if (!td) return '';
                const clone = td.cloneNode(true);
                clone.querySelectorAll('button, form, select, input, svg').forEach(el => el.remove());
                return (clone.textContent || '').replace(/\s+/g, ' ').trim();
            }

            function extractBadgeText(cells) {
                for (let i = cells.length - 1; i >= 0; i--) {
                    const txt = extractConciseText(cells[i]);
                    if (!txt) continue;
                    if (txt.includes('GHS') || /^(Active|Pending|Approved|Rejected|Paid|Unpaid|Queued|Sent|Failed|Confirmed|Present|Absent)/i.test(txt)) {
                        return txt.length > 26 ? txt.slice(0, 24) + '…' : txt;
                    }
                    const badge = cells[i].querySelector('[class*="rounded-full"], [class*="badge"]');
                    if (badge) {
                        const bTxt = (badge.textContent || '').replace(/\s+/g, ' ').trim();
                        if (bTxt) return bTxt.length > 26 ? bTxt.slice(0, 24) + '…' : bTxt;
                    }
                }
                return '';
            }

            function buildMobileCards() {
                document.querySelectorAll('.overflow-x-auto').forEach((wrap) => {
                    const table = wrap.querySelector(':scope > table');
                    if (!table || table.hasAttribute('data-no-mobile-cards') || wrap.dataset.pycMobileInit === '1') return;
                    wrap.dataset.pycMobileInit = '1';

                    const headers = Array.from(table.querySelectorAll('thead th')).map(th => (th.textContent || '').replace(/\s+/g, ' ').trim());
                    const rows = Array.from(table.querySelectorAll('tbody tr'));
                    if (rows.length === 0) return;

                    wrap.classList.add('hidden', 'md:block');

                    const list = document.createElement('div');
                    list.className = 'pyc-mobile-cards md:hidden divide-y divide-slate-100';

                    rows.forEach((tr) => {
                        const cells = Array.from(tr.children).filter(el => el.tagName === 'TD');
                        if (cells.length === 0) return;

                        if (cells.length === 1 && cells[0].hasAttribute('colspan')) {
                            const emptyCard = document.createElement('div');
                            emptyCard.className = 'px-4 py-6 text-center text-xs text-slate-400';
                            emptyCard.textContent = (cells[0].textContent || '').replace(/\s+/g, ' ').trim();
                            list.appendChild(emptyCard);
                            return;
                        }

                        const primary = extractConciseText(cells[0]) || extractConciseText(cells[1]) || 'Record';
                        const secondary = cells.length > 1 ? extractConciseText(cells[1]) : '';
                        const badgeText = extractBadgeText(cells);

                        const card = document.createElement('button');
                        card.type = 'button';
                        card.className = 'w-full text-left px-4 py-3.5 flex items-center justify-between gap-3 hover:bg-slate-50/80 active:bg-slate-100/80 transition cursor-pointer';

                        const left = document.createElement('div');
                        left.className = 'min-w-0 flex-1';
                        const p1 = document.createElement('p');
                        p1.className = 'text-xs font-extrabold text-[#0B2545] truncate';
                        p1.textContent = primary;
                        left.appendChild(p1);

                        if (secondary && secondary !== primary) {
                            const p2 = document.createElement('p');
                            p2.className = 'text-[11px] text-slate-500 truncate mt-0.5';
                            p2.textContent = secondary;
                            left.appendChild(p2);
                        }

                        const right = document.createElement('div');
                        right.className = 'flex items-center gap-2 shrink-0';
                        if (badgeText) {
                            const b = document.createElement('span');
                            b.className = 'px-2 py-0.5 rounded-full bg-sky-50 border border-sky-200/80 text-[10px] font-bold text-[#0F2D59] max-w-[110px] truncate';
                            b.textContent = badgeText;
                            right.appendChild(b);
                        }
                        const chev = document.createElement('span');
                        chev.className = 'text-[11px] font-bold text-[#1E549F] inline-flex items-center gap-0.5';
                        chev.innerHTML = 'View <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>';
                        right.appendChild(chev);

                        card.appendChild(left);
                        card.appendChild(right);
                        card.addEventListener('click', () => openRowDetail(primary, headers, cells));
                        list.appendChild(card);
                    });

                    wrap.parentNode.insertBefore(list, wrap);
                });
            }

            if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', buildMobileCards);
            else buildMobileCards();

            // Close notification & profile dropdowns when tapping/clicking outside or pressing Escape
            document.addEventListener('click', function (e) {
                document.querySelectorAll('details[data-pyc-dropdown][open]').forEach(function (el) {
                    if (!el.contains(e.target)) {
                        el.removeAttribute('open');
                    }
                });
            }, true);

            document.querySelectorAll('details[data-pyc-dropdown]').forEach(function (el) {
                el.addEventListener('toggle', function () {
                    if (!el.open) return;
                    document.querySelectorAll('details[data-pyc-dropdown][open]').forEach(function (other) {
                        if (other !== el) other.removeAttribute('open');
                    });
                });
            });

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') {
                    document.querySelectorAll('details[data-pyc-dropdown][open]').forEach(function (el) {
                        el.removeAttribute('open');
                    });
                }
            });

            window.pycDeclineGameInvite = async function (roomId, btnEl) {
                if (!roomId) return;
                try {
                    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                    const res = await fetch(`/games/rooms/${roomId}/decline`, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
                        body: JSON.stringify({}),
                    });
                    if (res.ok) {
                        if (btnEl) {
                            const row = btnEl.closest('[data-game-invite-card]') || btnEl.parentElement;
                            if (row) btnEl.replaceWith(Object.assign(document.createElement('span'), {
                                className: 'text-[10px] font-bold text-slate-400',
                                textContent: 'Declined',
                            }));
                        }
                        if (window.pycToast) window.pycToast('info', 'Game invitation declined.');
                    }
                } catch (_) {}
            };
        })();
    </script>
    <x-pyc-pwa-install />
    <x-pyc-whats-new-modal />
    <x-pyc-angelus-reminder />
    @if(empty($fullScreenApp))
        <x-pyc-secret-santa-modal />
    @endif
</body>
</html>
