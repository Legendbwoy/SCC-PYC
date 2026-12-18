@php
    $cmdItems = [
        ['group' => 'Spiritual & Public', 'title' => 'Home & Liturgical Calendar', 'keywords' => 'home calendar landing', 'url' => route('home')],
        ['group' => 'Spiritual & Public', 'title' => 'Daily Mass Readings & Audio', 'keywords' => 'readings bible gospel psalm audio', 'url' => route('readings')],
        ['group' => 'Spiritual & Public', 'title' => 'Catholic Prayers & Interactive Rosary', 'keywords' => 'prayers rosary creed pater noster ave maria', 'url' => route('prayers')],
        ['group' => 'Spiritual & Public', 'title' => 'Catholic Bible (73 Books)', 'keywords' => 'bible scripture wisdom sirach tobith', 'url' => route('books', ['tab' => 'bible'])],
        ['group' => 'Spiritual & Public', 'title' => 'Order of the Roman Missal', 'keywords' => 'missal mass order confiteor gloria sanctus', 'url' => route('books', ['tab' => 'missal'])],
        ['group' => 'Spiritual & Public', 'title' => 'GIRM (General Instruction of the Roman Missal)', 'keywords' => 'girm germ liturgy ministries colors', 'url' => route('books', ['tab' => 'girm'])],
        ['group' => 'Spiritual & Public', 'title' => 'Liturgical Ordo Calendar', 'keywords' => 'ordo calendar feasts', 'url' => route('books', ['tab' => 'ordo'])],
        ['group' => 'Spiritual & Public', 'title' => 'Media Gallery', 'keywords' => 'gallery photos videos albums', 'url' => route('gallery')],
    ];

    if (auth()->check()) {
        $u = auth()->user();
        $cmdItems[] = ['group' => 'Portal', 'title' => 'Dashboard Overview', 'keywords' => 'dashboard home overview', 'url' => route('dashboard')];
        $cmdItems[] = ['group' => 'Portal', 'title' => 'My Profile & Digital Member ID', 'keywords' => 'profile id card qr', 'url' => route('member.profile')];
        $cmdItems[] = ['group' => 'Portal', 'title' => 'My Dues Statement', 'keywords' => 'dues balance statement', 'url' => route('member.dues')];
        $cmdItems[] = ['group' => 'Portal', 'title' => 'My Payments & PDF Receipts', 'keywords' => 'payments paystack receipts pdf', 'url' => route('member.payments')];
        $cmdItems[] = ['group' => 'Portal', 'title' => 'My Events & QR Passes', 'keywords' => 'events register pass qr', 'url' => route('member.events')];
        $cmdItems[] = ['group' => 'Portal', 'title' => 'Security & 2FA Settings', 'keywords' => 'security 2fa password', 'url' => route('profile.security')];

        if ($u->can('members.view')) {
            $cmdItems[] = ['group' => 'Operations', 'title' => 'Membership Register', 'keywords' => 'members directory csv', 'url' => route('membership.index')];
        }
        if ($u->can('payments.view')) {
            $cmdItems[] = ['group' => 'Operations', 'title' => 'Payments & Cash Approvals', 'keywords' => 'payments cash approve receipt', 'url' => route('payments.index')];
        }
        if ($u->can('expenses.view')) {
            $cmdItems[] = ['group' => 'Operations', 'title' => 'Expenses & Vouchers', 'keywords' => 'expenses vouchers approve', 'url' => route('expenses.index')];
        }
        if ($u->isExecutiveOfficer()) {
            $cmdItems[] = ['group' => 'Operations', 'title' => 'Event QR Check-In Scanner', 'keywords' => 'qr scan check in attendance pass', 'url' => route('events.scanner')];
        }
        if ($u->canAccessEventsAdmin()) {
            $cmdItems[] = ['group' => 'Operations', 'title' => 'Events Management & QR Check-In', 'keywords' => 'events admin qr check in', 'url' => route('events.index')];
            $cmdItems[] = ['group' => 'Operations', 'title' => 'Liturgical Duty Roster', 'keywords' => 'roster lectors knolta choir ushers', 'url' => route('roster.index')];
        }
        if ($u->can('notifications.view')) {
            $cmdItems[] = ['group' => 'Operations', 'title' => 'Communications & Rich Text Composer', 'keywords' => 'communications campaigns sms email rich text', 'url' => route('communications.campaigns')];
            $cmdItems[] = ['group' => 'Operations', 'title' => 'Notification Templates', 'keywords' => 'templates sms email', 'url' => route('communications.templates')];
        }
        if ($u->can('settings.manage')) {
            $cmdItems[] = ['group' => 'Governance', 'title' => 'Rosary & Voice Studio', 'keywords' => 'rosary studio voice record', 'url' => route('admin.rosary-studio.index')];
            $cmdItems[] = ['group' => 'Governance', 'title' => 'Branding, Contacts & Socials', 'keywords' => 'settings branding contacts social', 'url' => route('admin.settings.index')];
        }
        if ($u->can('settings.manage') || $u->can('notifications.manage_providers')) {
            $cmdItems[] = ['group' => 'Governance', 'title' => 'API Health & Liveliness Monitor', 'keywords' => 'api health status sms smtp paystack hubtel', 'url' => route('admin.api-health.index')];
        }
        if ($u->can('users.manage')) {
            $cmdItems[] = ['group' => 'Governance', 'title' => 'Users, Roles & Permissions', 'keywords' => 'users roles permissions', 'url' => route('admin.users.index')];
        }
    }
@endphp

<div id="pycCommandPalette"
     onclick="if (event.target === this) pycCloseCommandPalette();"
     class="hidden fixed inset-0 z-[70] bg-slate-950/65 backdrop-blur-xs flex items-start justify-center pt-[12vh] px-4">
    <div class="w-full max-w-xl rounded-2xl bg-white shadow-2xl border border-slate-200 overflow-hidden">
        <div class="flex items-center gap-3 px-4 py-3 border-b border-slate-100 bg-slate-50/70">
            <svg class="h-4.5 w-4.5 text-[#1E549F] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/></svg>
            <input type="text" id="pycCmdInput" oninput="pycFilterCommands()"
                   placeholder="Jump to any page, Bible book, Rosary, Roster, or tool..."
                   class="w-full bg-transparent text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none">
            <kbd class="px-2 py-0.5 rounded bg-white border border-slate-200 text-[10px] font-bold text-slate-500">ESC</kbd>
        </div>
        <div id="pycCmdResults" class="max-h-80 overflow-y-auto divide-y divide-slate-100 p-2"></div>
    </div>
</div>

<script>
    (function () {
        const items = @json($cmdItems);

        function renderCommands(q) {
            const list = document.getElementById('pycCmdResults');
            const needle = (q || '').trim().toLowerCase();
            const matches = items.filter(it =>
                !needle ||
                it.title.toLowerCase().includes(needle) ||
                it.group.toLowerCase().includes(needle) ||
                it.keywords.toLowerCase().includes(needle)
            );

            if (matches.length === 0) {
                list.innerHTML = '<p class="p-6 text-center text-xs text-slate-400">No matching commands or pages found.</p>';
                return;
            }

            list.innerHTML = matches.slice(0, 12).map(it => `
                <a href="${it.url}" class="flex items-center justify-between gap-3 px-3.5 py-2.5 rounded-xl hover:bg-sky-50 transition text-xs">
                    <span class="font-bold text-[#0B2545]">${it.title}</span>
                    <span class="px-2 py-0.5 rounded-full bg-slate-100 text-[10px] font-bold text-slate-500 shrink-0">${it.group}</span>
                </a>
            `).join('');
        }

        window.pycOpenCommandPalette = function () {
            const el = document.getElementById('pycCommandPalette');
            el.classList.remove('hidden');
            const input = document.getElementById('pycCmdInput');
            input.value = '';
            renderCommands('');
            setTimeout(() => input.focus(), 20);
        };

        window.pycCloseCommandPalette = function () {
            document.getElementById('pycCommandPalette').classList.add('hidden');
        };

        window.pycFilterCommands = function () {
            renderCommands(document.getElementById('pycCmdInput').value);
        };

        document.addEventListener('keydown', function (e) {
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
                e.preventDefault();
                const el = document.getElementById('pycCommandPalette');
                if (el.classList.contains('hidden')) pycOpenCommandPalette();
                else pycCloseCommandPalette();
            } else if (e.key === 'Escape') {
                pycCloseCommandPalette();
            }
        });
    })();
</script>
