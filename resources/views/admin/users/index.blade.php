@component('layouts.app', [
    'title' => 'Users & Roles',
    'heading' => 'User & Officer Role Administration',
    'subheading' => 'Provision council officers and manage role assignments. Financial maker-checker rules remain strictly enforced.',
])
    @php
        $pendingMemberUpdatesCount = \App\Modules\Membership\Models\MemberProfileChangeRequest::query()->where('status', 'pending')->count();
    @endphp
    <div class="pyc-card p-4 flex flex-wrap items-center justify-between gap-3 bg-sky-50/70 border-sky-200">
        <div class="text-xs text-slate-700">
            <strong class="text-[#0F2D59]">Member Onboarding Profile Update Requests:</strong>
            {{ $pendingMemberUpdatesCount }} member-submitted update(s) awaiting Admin / Secretary approval.
        </div>
        <a href="{{ route('membership.change-requests') }}" class="btn-pyc-primary py-1.5 px-4 text-xs">
            Review Profile Update Requests ({{ $pendingMemberUpdatesCount }}) &rarr;
        </a>
    </div>

    @if(session('temp_password_flash'))
        @php $tp = session('temp_password_flash'); @endphp
        <div class="pyc-card p-4 bg-amber-50 border-amber-300 flex flex-wrap items-center justify-between gap-3">
            <div class="text-xs text-amber-950 space-y-0.5">
                <p class="font-extrabold">One-Time Temporary Password for {{ $tp['name'] }} ({{ $tp['email'] }})</p>
                <p class="text-amber-800">Share this directly (e.g. WhatsApp / in-person) when SMS/Email gateways are offline. They must change it upon login.</p>
            </div>
            <div class="flex items-center gap-2">
                <code id="pycTempPwValue" class="px-3 py-1.5 rounded-xl bg-white border border-amber-300 font-mono text-sm font-extrabold text-[#0F2D59] select-all">{{ $tp['password'] }}</code>
                <button type="button"
                        onclick="navigator.clipboard?.writeText(document.getElementById('pycTempPwValue').textContent); this.textContent='Copied!';"
                        class="rounded-xl bg-[#0F2D59] text-white px-3 py-1.5 text-xs font-bold cursor-pointer hover:bg-[#1E549F]">
                    Copy
                </button>
            </div>
        </div>
    @endif

    <!-- Admin Governance Sub-Navigation Tabs -->
    <div class="flex flex-wrap items-center gap-2 border-b border-slate-200 pb-3">
        <a href="{{ route('admin.users.index') }}"
           class="px-4 py-2 rounded-xl text-xs font-bold transition bg-[#0F2D59] text-white shadow-xs">
            Users &amp; Accounts
        </a>
        <a href="{{ route('admin.roles.index') }}"
           class="px-4 py-2 rounded-xl text-xs font-bold transition bg-white text-slate-600 border border-slate-200 hover:bg-slate-50">
            Roles &amp; Permissions ({{ $roles->count() }})
        </a>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        <!-- Create Officer / User Form -->
        <div class="pyc-card p-6 h-fit">
            <h2 class="text-base font-extrabold text-slate-900 mb-1">Provision Council Account</h2>
            <p class="text-xs text-slate-500 mb-4">Officers must enable 2FA upon first sign-in.</p>

            <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Full Name</label>
                    <input type="text" name="name" value="{{ old('name') }}" required
                           class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Email Address</label>
                    <input type="email" name="email" value="{{ old('email') }}" required
                           class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Phone Number (+233...)</label>
                    <input type="text" name="phone" value="{{ old('phone') }}" placeholder="+233240000000"
                           class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Assigned CYC Role</label>
                    <select name="role" required class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                        @foreach($roles as $role)
                            <option value="{{ $role->name }}" @selected(old('role') === $role->name)>
                                {{ $role->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Initial Temporary Password</label>
                    <input type="password" name="password" required autocomplete="new-password"
                           class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Confirm Password</label>
                    <input type="password" name="password_confirmation" required autocomplete="new-password"
                           class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <button type="submit" class="btn-pyc-primary w-full">
                    Create Account
                </button>
            </form>
        </div>

        <!-- Existing Accounts Table -->
        <div class="xl:col-span-2 pyc-card overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-base font-extrabold text-slate-900">Registered Portal Accounts ({{ $users->total() }})</h2>
                    @if(($filters['q'] ?? '') !== '' || ($filters['role'] ?? '') !== '' || ($filters['status'] ?? '') !== '' || ($filters['password_status'] ?? '') !== '')
                        <a href="{{ route('admin.users.index') }}" class="text-xs font-semibold text-slate-500 hover:text-slate-800">Reset Filters</a>
                    @endif
                </div>
                <form method="GET" action="{{ route('admin.users.index') }}" class="flex flex-wrap items-center gap-2.5 text-xs">
                    <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search name, email, or phone..."
                           class="pyc-input flex-1 min-w-[180px] py-1.5 text-xs">
                    <select name="role" class="pyc-input w-auto py-1.5 text-xs bg-white">
                        <option value="">All Roles</option>
                        @foreach($roles as $r)
                            <option value="{{ $r->name }}" @selected(($filters['role'] ?? '') === $r->name)>{{ $r->name }}</option>
                        @endforeach
                    </select>
                    <select name="status" class="pyc-input w-auto py-1.5 text-xs bg-white">
                        <option value="">All Statuses</option>
                        <option value="active" @selected(($filters['status'] ?? '') === 'active')>Active</option>
                        <option value="suspended" @selected(($filters['status'] ?? '') === 'suspended')>Suspended</option>
                    </select>
                    <select name="password_status" class="pyc-input w-auto py-1.5 text-xs bg-white">
                        <option value="">All Passwords</option>
                        <option value="temp" @selected(($filters['password_status'] ?? '') === 'temp')>Temp Password Pending</option>
                        <option value="personalized" @selected(($filters['password_status'] ?? '') === 'personalized')>Personalized</option>
                    </select>
                    <button type="submit" class="btn-pyc-primary py-1.5 px-3.5 text-xs">
                        <x-pyc-icon name="funnel" />
                        <span>Filter</span>
                    </button>
                </form>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-5 py-3 text-left font-semibold">User</th>
                            <th class="px-5 py-3 text-left font-semibold">2FA</th>
                            <th class="px-5 py-3 text-left font-semibold">Role &amp; Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($users as $managedUser)
                            <tr>
                                <td class="px-5 py-3.5">
                                    <p class="font-semibold text-slate-900">{{ $managedUser->name }}</p>
                                    <p class="text-xs text-slate-500">{{ $managedUser->email }}</p>
                                    @if($managedUser->phone)
                                        <p class="text-xs text-slate-400">{{ $managedUser->phone }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 whitespace-nowrap">
                                    @if($managedUser->hasConfirmedTwoFactorAuthentication())
                                        <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700">Confirmed</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-600">Unconfirmed</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5">
                                    <form method="POST" action="{{ route('admin.users.update', $managedUser) }}" class="flex flex-wrap items-center gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <select name="role" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                                            @foreach($roles as $role)
                                                <option value="{{ $role->name }}" @selected($managedUser->hasRole($role->name))>
                                                    {{ $role->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <select name="status" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                                            <option value="active" @selected($managedUser->status === 'active')>Active</option>
                                            <option value="suspended" @selected($managedUser->status === 'suspended')>Suspended</option>
                                        </select>
                                        <button type="submit" class="inline-flex items-center gap-1 rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-800 cursor-pointer">
                                            <x-pyc-icon name="check" class="h-3.5 w-3.5" />
                                            <span>Save</span>
                                        </button>
                                    </form>
                                    <details class="mt-2">
                                        <summary class="inline-flex items-center gap-1 text-[11px] font-bold text-[#1E549F] hover:underline cursor-pointer">
                                            <x-pyc-icon name="lock" class="h-3 w-3" />
                                            <span>Reset Password (Offline / Temp)</span>
                                        </summary>
                                        <form method="POST" action="{{ route('admin.users.reset-password', $managedUser) }}" class="mt-2 flex flex-wrap items-center gap-2">
                                            @csrf
                                            <input type="text" name="new_password" autocomplete="off"
                                                   placeholder="Leave blank to auto-generate"
                                                   class="rounded-lg border border-slate-300 px-2.5 py-1 text-xs w-52">
                                            <button type="submit" class="inline-flex items-center gap-1 rounded-lg bg-amber-600 px-3 py-1 text-xs font-semibold text-white hover:bg-amber-700 cursor-pointer">
                                                <x-pyc-icon name="lock" class="h-3 w-3" />
                                                <span>Set Temp Password</span>
                                            </button>
                                        </form>
                                    </details>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="px-6 py-3 border-t border-slate-100">
                {{ $users->links() }}
            </div>
        </div>
    </div>
@endcomponent
