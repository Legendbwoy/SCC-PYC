@component('layouts.app', [
    'title' => 'Roles & Permissions',
    'heading' => 'Roles & Permissions Matrix',
    'subheading' => 'Create custom council roles, delete unused custom roles, and assign granular module permissions.',
])
    @slot('headerActions')
        <button type="button"
                onclick="document.getElementById('pycCreateRoleDrawer').classList.remove('hidden');"
                class="btn-pyc-primary text-xs">
            <x-pyc-icon name="plus" />
            <span>Create Custom Role</span>
        </button>
    @endslot

    <!-- Admin Governance Sub-Navigation Tabs + Live Filter -->
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 pb-3">
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.users.index') }}"
               class="px-4 py-2 rounded-xl text-xs font-bold transition bg-white text-slate-600 border border-slate-200 hover:bg-slate-50">
                Users &amp; Accounts
            </a>
            <a href="{{ route('admin.roles.index') }}"
               class="px-4 py-2 rounded-xl text-xs font-bold transition bg-[#0F2D59] text-white shadow-xs">
                Roles &amp; Permissions ({{ $roles->count() }})
            </a>
        </div>
        <input type="text"
               data-pyc-filter="#pycRolesMatrix"
               placeholder="Live filter roles or permissions..."
               class="pyc-input py-1.5 px-3 text-xs w-full sm:w-64">
    </div>

    <!-- Role Cards Grid -->
    <div id="pycRolesMatrix" class="space-y-4">
        @foreach($roles as $role)
            @php
                $isSystem = in_array($role->name, $systemRoleNames, true);
                $assignedPerms = $role->permissions->pluck('name')->all();
            @endphp
            <details data-pyc-filter-item class="pyc-card overflow-hidden group" @if(!$isSystem) open @endif>
                <summary class="pyc-card-header cursor-pointer list-none hover:bg-slate-50/70 transition select-none">
                    <div class="flex flex-wrap items-center gap-3 min-w-0">
                        <span class="h-9 w-9 rounded-xl {{ $isSystem ? 'bg-[#0F2D59] text-[#F5C542]' : 'bg-amber-100 text-amber-800' }} flex items-center justify-center text-xs font-extrabold shrink-0">
                            {{ strtoupper(substr($role->name, 0, 2)) }}
                        </span>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-sm sm:text-base font-extrabold text-slate-900">{{ $role->name }}</h2>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $isSystem ? 'bg-sky-100 text-[#0F2D59]' : 'bg-amber-100 text-amber-800' }}">
                                    {{ $isSystem ? 'System Role' : 'Custom Role' }}
                                </span>
                            </div>
                            <p class="text-xs text-slate-500">
                                {{ $role->users_count }} assigned user(s) &bull; {{ count($assignedPerms) }} permission(s) enabled
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 text-xs font-bold text-[#1E549F]">
                        <span>Configure Permissions</span>
                        <svg class="h-4 w-4 transition-transform group-open:rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/></svg>
                    </div>
                </summary>

                <div class="p-5 sm:p-6 border-t border-slate-100 bg-slate-50/40 space-y-5">
                    <form method="POST"
                          action="{{ route('admin.roles.update', $role) }}"
                          class="space-y-5"
                          data-swal-confirm="Save updated permissions for the '{{ $role->name }}' role? Active users with this role will immediately reflect the new permissions."
                          data-swal-title="Save Role Permissions"
                          data-swal-confirm-text="Yes, Save Permissions"
                          data-swal-variant="primary">
                        @csrf
                        @method('PATCH')

                        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                            @foreach($permissionsByDomain as $domain => $perms)
                                <div class="rounded-xl bg-white border border-slate-200/80 p-4 space-y-2.5">
                                    <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                                        <span class="text-xs font-extrabold uppercase tracking-wider text-[#0F2D59]">
                                            {{ str_replace('_', ' ', $domain) }}
                                        </span>
                                        <button type="button"
                                                onclick="const box = this.closest('div').parentElement; const checks = box.querySelectorAll('input[type=checkbox]:not(:disabled)'); const allChecked = Array.from(checks).every(c => c.checked); checks.forEach(c => c.checked = !allChecked);"
                                                class="text-[10px] font-bold text-[#1E549F] hover:underline cursor-pointer">
                                            Toggle All
                                        </button>
                                    </div>
                                    <div class="space-y-1.5">
                                        @foreach($perms as $perm)
                                            @php
                                                $isLocked = $role->name === 'Super Administrator' && in_array($perm->name, ['users.manage', 'audit_logs.view'], true);
                                            @endphp
                                            <label class="flex items-center gap-2 text-xs text-slate-700 cursor-pointer hover:text-slate-900">
                                                <input type="checkbox"
                                                       name="permissions[]"
                                                       value="{{ $perm->name }}"
                                                       @checked(in_array($perm->name, $assignedPerms, true))
                                                       @if($isLocked) disabled @endif
                                                       class="rounded border-slate-300 text-[#0F2D59] focus:ring-[#1E549F]/30">
                                                @if($isLocked)
                                                    <input type="hidden" name="permissions[]" value="{{ $perm->name }}">
                                                @endif
                                                <span class="font-mono text-[11px]">{{ $perm->name }}</span>
                                                @if($isLocked)
                                                    <span class="text-[10px] text-amber-700 font-semibold">(Locked)</span>
                                                @endif
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-slate-200/70">
                            <span class="text-[11px] text-slate-500">
                                @if($role->name === 'Super Administrator')
                                    Core governance permissions (`users.manage`, `audit_logs.view`) remain locked to prevent lockout.
                                @else
                                    Changes take effect immediately for all users assigned to this role.
                                @endif
                            </span>
                            <button type="submit" class="btn-pyc-primary py-2 px-5 text-xs">
                                <x-pyc-icon name="check" />
                                <span>Save Permissions</span>
                            </button>
                        </div>
                    </form>

                    @if(!$isSystem)
                        <div class="pt-3 border-t border-slate-200/80 flex items-center justify-between gap-3">
                            <p class="text-[11px] text-slate-500">
                                Custom roles can be deleted once no users are assigned to them.
                            </p>
                            <form method="POST"
                                  action="{{ route('admin.roles.destroy', $role) }}"
                                  data-swal-confirm="Permanently delete the custom role '{{ $role->name }}'?"
                                  data-swal-title="Delete Custom Role"
                                  data-swal-confirm-text="Yes, Delete Role"
                                  data-swal-variant="danger">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        @disabled($role->users_count > 0)
                                        class="inline-flex items-center gap-1.5 rounded-xl border border-rose-300 bg-rose-50 px-4 py-2 text-xs font-bold text-rose-700 hover:bg-rose-100 cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">
                                    <x-pyc-icon name="trash" />
                                    <span>Delete Role</span>
                                </button>
                            </form>
                        </div>
                    @endif
                </div>
            </details>
        @endforeach
    </div>

    <!-- Slide-Over Drawer: Create Custom Role -->
    <div id="pycCreateRoleDrawer"
         onclick="if (event.target === this) this.classList.add('hidden');"
         class="{{ $errors->has('name') ? '' : 'hidden' }} fixed inset-0 z-50 bg-slate-950/60 backdrop-blur-xs flex justify-end">
        <div class="w-full max-w-xl bg-white h-full shadow-2xl flex flex-col">
            <div class="bg-[#0B2545] text-white px-6 py-4 flex items-center justify-between border-b-2 border-[#F5C542]">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#F5C542]">Access Control</p>
                    <h2 class="text-base font-extrabold">Create Custom CYC Role</h2>
                </div>
                <button type="button"
                        onclick="document.getElementById('pycCreateRoleDrawer').classList.add('hidden');"
                        class="rounded-lg p-1.5 text-sky-200 hover:bg-white/10 hover:text-white cursor-pointer" aria-label="Close drawer">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <form method="POST" action="{{ route('admin.roles.store') }}" class="flex-1 overflow-y-auto p-6 space-y-5">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Role Name *</label>
                    <input type="text" name="name" value="{{ old('name') }}" required maxlength="80"
                           placeholder="e.g. Welfare Coordinator or Media Lead"
                           class="pyc-input">
                </div>

                <div class="space-y-3">
                    <label class="block text-xs font-semibold text-slate-700">Assign Permissions</label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @foreach($permissionsByDomain as $domain => $perms)
                            <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3 space-y-1.5">
                                <p class="text-[11px] font-extrabold uppercase tracking-wider text-[#0F2D59] border-b border-slate-200/70 pb-1">
                                    {{ str_replace('_', ' ', $domain) }}
                                </p>
                                @foreach($perms as $perm)
                                    <label class="flex items-center gap-2 text-xs text-slate-700 cursor-pointer">
                                        <input type="checkbox" name="permissions[]" value="{{ $perm->name }}"
                                               class="rounded border-slate-300 text-[#0F2D59]">
                                        <span class="font-mono text-[11px]">{{ $perm->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2.5">
                    <button type="button" onclick="document.getElementById('pycCreateRoleDrawer').classList.add('hidden');" class="btn-pyc-outline py-2 px-4 text-xs">Cancel</button>
                    <button type="submit" class="btn-pyc-primary py-2 px-5 text-xs">
                        <x-pyc-icon name="plus" />
                        <span>Create Role</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
@endcomponent
