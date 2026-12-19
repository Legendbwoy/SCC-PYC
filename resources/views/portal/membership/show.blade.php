@component('layouts.app', [
    'title' => $member->fullName(),
    'heading' => $member->fullName() . ($member->member_number ? " ({$member->member_number})" : ' — Pending Application'),
    'subheading' => 'Membership Record, Secretary Review, Portal Activation & Audit History',
])
    @if(auth()->user()->isExecutiveOfficer())
        @include('portal.membership.partials.nav')
    @endif

    @php
        $pendingMemberChanges = $member->profileChangeRequests->where('status', 'pending');
    @endphp
    @if($pendingMemberChanges->isNotEmpty() && (auth()->user()?->can('members.approve') || auth()->user()?->can('users.manage')))
        @foreach($pendingMemberChanges as $pReq)
            <div class="rounded-2xl bg-amber-50 border-2 border-amber-300 p-5 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-extrabold text-amber-950">Pending Member-Submitted Profile Update (#{{ $pReq->id }})</h2>
                        <p class="text-xs text-amber-900">
                            Changed fields: <strong>{{ implode(', ', array_map(fn ($k) => $fieldLabels[$k] ?? $k, (array) $pReq->changed_fields)) }}</strong>
                            @if($pReq->member_note) &bull; Note: &ldquo;{{ $pReq->member_note }}&rdquo; @endif
                        </p>
                    </div>
                    <a href="{{ route('membership.change-requests') }}" class="text-xs font-bold text-[#0F2D59] underline">
                        Inspect Full Diff &rarr;
                    </a>
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    <form method="POST"
                          action="{{ route('membership.change-requests.approve', $pReq) }}"
                          data-swal-confirm="Approve and apply these profile changes to {{ $member->fullName() }}'s official record?"
                          data-swal-title="Approve Profile Update"
                          data-swal-confirm-text="Yes, Approve & Apply"
                          data-swal-variant="approve">
                        @csrf
                        <button type="submit" class="btn-pyc-green py-1.5 px-4 text-xs"><x-pyc-icon name="check" /><span>Approve &amp; Apply Changes</span></button>
                    </form>
                    <form method="POST"
                          action="{{ route('membership.change-requests.reject', $pReq) }}"
                          class="flex items-center gap-2"
                          data-swal-reject="true"
                          data-swal-title="Reject Profile Update"
                          data-swal-text="Provide a reason for rejecting this profile update request."
                          data-swal-confirm-text="Reject Request">
                        @csrf
                        <input type="text" name="reason" placeholder="Rejection reason..." class="pyc-input py-1.5 text-xs w-48 bg-white">
                        <button type="submit" class="inline-flex items-center gap-1 rounded-xl border border-rose-300 bg-white px-3 py-1.5 text-xs font-bold text-rose-700 hover:bg-rose-50 cursor-pointer"><x-pyc-icon name="x" /><span>Reject</span></button>
                    </form>
                </div>
            </div>
        @endforeach
    @endif

    @if($member->is_duplicate_flagged && $duplicateCandidates->isNotEmpty())
        <div class="rounded-2xl bg-rose-50 border border-rose-200 p-5 space-y-3">
            <h2 class="text-sm font-bold text-rose-900">Possible Duplicate Candidate(s) Detected — Human Review Required</h2>
            <p class="text-xs text-rose-800">
                This application shares a normalized phone number, email address, or full name with existing record(s). Please verify before approving or rejecting:
            </p>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                @foreach($duplicateCandidates as $candidate)
                    <div class="p-3 rounded-xl bg-white border border-rose-200 text-xs flex justify-between items-center">
                        <div>
                            <p class="font-bold text-slate-900">{{ $candidate->fullName() }} ({{ $candidate->member_number ?? strtoupper($candidate->status) }})</p>
                            <p class="text-slate-600 font-mono">{{ $candidate->phone }} &bull; {{ $candidate->email }}</p>
                        </div>
                        @can('view', $candidate)
                            <a href="{{ route('membership.show', $candidate) }}" class="font-bold text-[#1E549F] underline">Inspect</a>
                        @endcan
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Member Details -->
        <div class="lg:col-span-2 pyc-card p-6 space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
                <div class="flex items-center gap-3.5">
                    @if($member->photoUrl())
                        <img src="{{ $member->photoUrl() }}" alt="{{ $member->fullName() }}" class="h-14 w-14 rounded-2xl object-cover ring-2 ring-[#0F2D59]/15 shrink-0">
                    @else
                        <div class="h-14 w-14 rounded-2xl bg-sky-100 text-[#0F2D59] font-extrabold text-base flex items-center justify-center shrink-0">
                            {{ strtoupper(substr($member->first_name, 0, 1) . substr($member->last_name, 0, 1)) }}
                        </div>
                    @endif
                    <div>
                        <p class="text-xs text-slate-500 uppercase font-semibold">Official Member Number</p>
                        <p class="text-lg font-mono font-bold text-[#0F2D59]">
                            {{ $member->member_number ?? 'Assigned upon approval' }}
                            @if($member->legacy_youth_id && ! str_contains(strtoupper((string) $member->legacy_youth_id), 'PYC'))
                                <span class="ml-1.5 px-2 py-0.5 rounded-md bg-sky-50 text-xs font-mono text-[#1E549F]">{{ $member->legacy_youth_id }}</span>
                            @endif
                        </p>
                    </div>
                </div>
                <span class="px-3 py-1 rounded-full text-xs font-semibold capitalize {{ $member->status === 'active' ? 'bg-emerald-50 text-emerald-700' : ($member->status === 'pending' ? 'bg-amber-50 text-amber-800' : 'bg-slate-100 text-slate-700') }}">
                    Status: {{ $member->status }}
                </span>
            </div>

            <!-- Personal & Contact -->
            <div>
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-3">Personal &amp; Contact Information</h3>
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    <div>
                        <dt class="text-xs text-slate-500">Preferred Name to Be Called</dt>
                        <dd class="font-semibold text-slate-900">{{ $member->preferred_name ?? $member->first_name }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Birthday &bull; Gender &bull; Marital Status</dt>
                        <dd class="font-medium text-slate-900">
                            {{ $member->formattedBirthday() ?? '—' }}
                            &bull; {{ ucfirst($member->gender ?? '—') }}
                            @if($member->marital_status)
                                &bull; {{ ucfirst($member->marital_status) }}
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Phone / WhatsApp</dt>
                        <dd class="font-mono font-medium text-slate-900">
                            {{ $member->phone ?? '—' }}
                            @if($member->whatsapp_phone && $member->whatsapp_phone !== $member->phone)
                                <span class="text-xs text-emerald-700 block">WA: {{ $member->whatsapp_phone }}</span>
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Email Address</dt>
                        <dd class="font-medium text-slate-900 break-all">{{ $member->email ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Residential Area</dt>
                        <dd class="font-medium text-slate-900">{{ $member->address ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Joined / Registered Date</dt>
                        <dd class="font-medium text-slate-900">{{ $member->joined_at?->format('d M Y') ?? 'Pending' }}</dd>
                    </div>
                </dl>
            </div>

            <!-- Education, Occupation & Catholic Faith -->
            <div class="pt-4 border-t border-slate-100">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-3">Education, Work &amp; Catholic Sacraments</h3>
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    <div>
                        <dt class="text-xs text-slate-500">Current Status</dt>
                        <dd class="font-medium text-slate-900">{{ $member->employment_status ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">School / Institution / Workplace</dt>
                        <dd class="font-medium text-slate-900">{{ $member->institution_or_workplace ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Course / Programme / Occupation</dt>
                        <dd class="font-medium text-slate-900">{{ $member->occupation ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Tenure at St. Cecilia Church</dt>
                        <dd class="font-medium text-slate-900">{{ $member->parish_tenure ?? '—' }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-xs text-slate-500 mb-1.5">Sacraments Received</dt>
                        <dd class="flex flex-wrap gap-2 text-xs">
                            <span class="px-2.5 py-1 rounded-full font-semibold {{ $member->is_baptized ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                Baptized: {{ $member->is_baptized === null ? '—' : ($member->is_baptized ? 'Yes' : 'No') }}
                            </span>
                            <span class="px-2.5 py-1 rounded-full font-semibold {{ $member->is_first_communion ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                First Communion: {{ $member->is_first_communion === null ? '—' : ($member->is_first_communion ? 'Yes' : 'No') }}
                            </span>
                            <span class="px-2.5 py-1 rounded-full font-semibold {{ $member->is_confirmed ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                Confirmed: {{ $member->is_confirmed === null ? '—' : ($member->is_confirmed ? 'Yes' : 'No') }}
                            </span>
                        </dd>
                    </div>
                </dl>
            </div>

            <!-- Ministries, Skills & Youth Engagement -->
            <div class="pt-4 border-t border-slate-100">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-3">Ministries, Talents &amp; Engagement</h3>
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    <div class="sm:col-span-2">
                        <dt class="text-xs text-slate-500">Assigned Church Ministries / Youth Groups</dt>
                        <dd class="mt-1 flex flex-wrap gap-1.5">
                            @forelse($member->groups as $group)
                                <span class="px-2.5 py-1 rounded-full bg-sky-50 text-[#0F2D59] text-xs font-semibold">{{ $group->name }}</span>
                            @empty
                                <span class="text-xs text-slate-400">No ministry / group assigned yet.</span>
                            @endforelse
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Skills &amp; Talents</dt>
                        <dd class="font-medium text-slate-900">{{ $member->skills_talents ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Participation Frequency &bull; WhatsApp Group</dt>
                        <dd class="font-medium text-slate-900">
                            {{ ucfirst($member->participation_frequency ?? '—') }}
                            @if($member->in_whatsapp_group)
                                <span class="text-xs text-slate-500">(&bull; Official WA: {{ $member->in_whatsapp_group }})</span>
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Preferred CYC Activities</dt>
                        <dd class="font-medium text-slate-900">{{ $member->preferred_activities ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-slate-500">Preferred Announcement Channels</dt>
                        <dd class="font-medium text-slate-900">{{ $member->preferred_channels ?? '—' }}</dd>
                    </div>
                    @if($member->participation_barriers)
                        <div class="sm:col-span-2">
                            <dt class="text-xs text-slate-500">Participation Challenges / Barriers</dt>
                            <dd class="text-xs font-medium text-slate-700">{{ $member->participation_barriers }}</dd>
                        </div>
                    @endif
                    @if($member->leadership_feedback)
                        <div class="sm:col-span-2 p-3 rounded-xl bg-amber-50/60 border border-amber-200/70">
                            <dt class="text-[11px] font-bold uppercase text-amber-900">Feedback / Note to CYC Leadership</dt>
                            <dd class="mt-0.5 text-xs text-slate-800">{{ $member->leadership_feedback }}</dd>
                        </div>
                    @endif
                    @if($member->last_birthday_email_sent_at || $member->last_birthday_sms_sent_at)
                        <div class="sm:col-span-2 text-xs text-slate-500">
                            Last Birthday Wishes Dispatched:
                            @if($member->last_birthday_sms_sent_at)
                                <span class="font-semibold text-emerald-700">SMS ({{ $member->last_birthday_sms_sent_at->format('d M Y') }})</span>
                            @endif
                            @if($member->last_birthday_email_sent_at)
                                <span class="font-semibold text-[#1E549F] ml-2">Email ({{ $member->last_birthday_email_sent_at->format('d M Y') }})</span>
                            @endif
                        </div>
                    @endif
                </dl>
            </div>

            @can('update', $member)
                <form method="POST" action="{{ route('membership.photo', $member) }}" enctype="multipart/form-data" class="pt-4 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3">
                    @csrf
                    <div class="flex-1 min-w-[220px]">
                        <p class="text-xs font-bold text-slate-800 mb-1.5">Member Portrait Photo</p>
                        <x-pyc-dropzone name="photo"
                                        :required="true"
                                        label="Click or drag & drop member portrait"
                                        hint="JPG, PNG, or WEBP"
                                        :compact="true" />
                    </div>
                    <button type="submit" class="btn-pyc-primary py-2 px-4 text-xs">Upload Photo</button>
                </form>

                <details class="pt-4 border-t border-slate-100">
                    <summary class="cursor-pointer text-xs font-bold text-[#1E549F]">Edit Member Details / Assign Youth Group</summary>
                    <form method="POST" action="{{ route('membership.update', $member) }}" class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @csrf
                        @method('PATCH')
                        <div>
                            <label class="block text-xs font-semibold text-slate-700">First Name</label>
                            <input type="text" name="first_name" value="{{ $member->first_name }}" required class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700">Last Name</label>
                            <input type="text" name="last_name" value="{{ $member->last_name }}" required class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700">Preferred Name</label>
                            <input type="text" name="preferred_name" value="{{ $member->preferred_name }}" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700">WhatsApp Number</label>
                            <input type="text" name="whatsapp_phone" value="{{ $member->whatsapp_phone }}" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700">Phone</label>
                            <input type="text" name="phone" value="{{ $member->phone }}" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700">Email</label>
                            <input type="email" name="email" value="{{ $member->email }}" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700">Residential Area</label>
                            <input type="text" name="address" value="{{ $member->address }}" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700">Gender</label>
                            <select name="gender" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                                <option value="">— Select —</option>
                                <option value="male" @selected(strtolower((string) $member->gender) === 'male')>Male</option>
                                <option value="female" @selected(strtolower((string) $member->gender) === 'female')>Female</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700">Marital Status</label>
                            <select name="marital_status" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                                <option value="">— Select —</option>
                                <option value="single" @selected(strtolower((string) $member->marital_status) === 'single')>Single</option>
                                <option value="married" @selected(strtolower((string) $member->marital_status) === 'married')>Married</option>
                                <option value="religious" @selected(strtolower((string) $member->marital_status) === 'religious')>Religious</option>
                                <option value="widowed" @selected(strtolower((string) $member->marital_status) === 'widowed')>Widowed</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700">Current Status</label>
                            @php $empOpts = \App\Support\Membership\MemberFieldOptions::employmentStatuses(); @endphp
                            <select name="employment_status" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                                <option value="">— Select Status —</option>
                                @foreach($empOpts as $k => $lbl)
                                    <option value="{{ $k }}" @selected(strtolower((string) $member->employment_status) === $k || $member->employment_status === $lbl)>{{ $lbl }}</option>
                                @endforeach
                                @if(! empty($member->employment_status) && ! array_key_exists(strtolower((string) $member->employment_status), $empOpts) && ! in_array($member->employment_status, $empOpts, true))
                                    <option value="{{ $member->employment_status }}" selected>{{ $member->employment_status }}</option>
                                @endif
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700">Institution / Workplace</label>
                            <input type="text" name="institution_or_workplace" value="{{ $member->institution_or_workplace }}" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700">Occupation / Field</label>
                            @php $occOpts = \App\Support\Membership\MemberFieldOptions::occupationCategories(); @endphp
                            <select name="occupation" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                                <option value="">— Select Occupation —</option>
                                @foreach($occOpts as $opt)
                                    <option value="{{ $opt }}" @selected($member->occupation === $opt)>{{ $opt }}</option>
                                @endforeach
                                @if(! empty($member->occupation) && ! in_array($member->occupation, $occOpts, true))
                                    <option value="{{ $member->occupation }}" selected>{{ $member->occupation }}</option>
                                @endif
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700">Church Tenure</label>
                            @php $tenOpts = \App\Support\Membership\MemberFieldOptions::parishTenures(); @endphp
                            <select name="parish_tenure" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                                <option value="">— Select Tenure —</option>
                                @foreach($tenOpts as $opt)
                                    <option value="{{ $opt }}" @selected(strcasecmp((string) $member->parish_tenure, $opt) === 0)>{{ $opt }}</option>
                                @endforeach
                                @if(! empty($member->parish_tenure) && ! collect($tenOpts)->contains(fn ($o) => strcasecmp((string) $member->parish_tenure, $o) === 0))
                                    <option value="{{ $member->parish_tenure }}" selected>{{ $member->parish_tenure }}</option>
                                @endif
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700">Add to Youth Ministry / Group</label>
                            <select name="member_group_id" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                                <option value="">— No change —</option>
                                @foreach($availableGroups as $grp)
                                    <option value="{{ $grp->id }}">{{ $grp->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="sm:col-span-2">
                            <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2 text-xs font-semibold text-white cursor-pointer">Save Changes</button>
                        </div>
                    </form>
                </details>
            @endcan
        </div>

        <!-- Secretary Decision & Portal Account Card -->
        <div class="space-y-6">
            @can('approve', $member)
                @if($member->status === 'pending' || $member->status === 'rejected')
                    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-2xs space-y-4">
                        <h2 class="text-base font-bold text-slate-900">Secretary Review Decision</h2>

                        <form method="POST"
                              action="{{ route('membership.approve', $member) }}"
                              class="space-y-2.5"
                              data-swal-confirm="Approve {{ $member->fullName() }} and issue an official CYC member number?"
                              data-swal-title="Approve Membership Application"
                              data-swal-confirm-text="Yes, Approve Member"
                              data-swal-variant="approve">
                            @csrf
                            <input type="text" name="reason" placeholder="Optional approval note..."
                                   class="block w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                            <button type="submit" class="btn-pyc-primary w-full text-xs">
                                Approve, Create Portal Account &amp; Send Login Details
                            </button>
                        </form>

                        @if($member->status === 'pending')
                            <form method="POST"
                                  action="{{ route('membership.reject', $member) }}"
                                  class="pt-3 border-t border-slate-100 space-y-2.5"
                                  data-swal-reject="true"
                                  data-swal-title="Reject Membership Application"
                                  data-swal-text="Provide a clear reason for rejecting {{ $member->fullName() }}'s application."
                                  data-swal-confirm-text="Reject Application">
                                @csrf
                                <label class="block text-xs font-semibold text-rose-800">Reject Application (Reason Required)</label>
                                <textarea name="reason" rows="2" placeholder="State clear reason for rejection..."
                                          class="block w-full rounded-xl border border-slate-300 px-3 py-2 text-xs"></textarea>
                                <button type="submit" class="w-full rounded-xl border border-rose-300 bg-rose-50 px-4 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-100 cursor-pointer">
                                    Reject Application
                                </button>
                            </form>
                        @endif
                    </div>
                @endif

                @if($member->status === 'active')
                    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-2xs space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <h2 class="text-base font-bold text-slate-900">Portal User Account</h2>
                            @if($member->account?->user)
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $member->account->user->must_change_password ? 'bg-amber-50 text-amber-800' : 'bg-emerald-50 text-emerald-700' }}">
                                    {{ $member->account->user->must_change_password ? 'Temp Password (First Login Pending)' : 'Personalized & Active' }}
                                </span>
                            @endif
                        </div>

                        <p class="text-xs text-slate-600">
                            @if($member->account?->user)
                                Linked account (<span class="font-mono font-semibold">{{ $member->account->user->email }}</span>). You can issue a fresh temporary password (mandatory change on first login) and send login details via available SMS and/or Email.
                            @else
                                Provision a linked portal account with a generated temporary password and dispatch login credentials via SMS and/or Email.
                            @endif
                        </p>

                        <form method="POST"
                              action="{{ route('membership.resend-credentials', $member) }}"
                              data-swal-confirm="Send temporary portal login credentials via SMS/Email to {{ $member->fullName() }}?"
                              data-swal-title="Send Portal Credentials"
                              data-swal-confirm-text="Yes, Send Credentials"
                              data-swal-variant="primary">
                            @csrf
                            <button type="submit" class="w-full rounded-xl bg-[#0F2D59] px-4 py-2.5 text-xs font-bold text-white hover:bg-[#1E549F] cursor-pointer">
                                {{ $member->account ? 'Reset & Send Temporary Login Details (SMS / Email)' : 'Provision Account & Send Login Details' }}
                            </button>
                        </form>
                    </div>
                @endif
            @endcan

            @if($member->status === 'active')
                @can('archive', $member)
                    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-2xs space-y-3">
                        <h2 class="text-sm font-bold text-slate-900">Archive Member</h2>
                        <form method="POST"
                              action="{{ route('membership.archive', $member) }}"
                              class="space-y-2.5"
                              data-swal-reject="true"
                              data-swal-title="Archive Member Record"
                              data-swal-text="State the reason for archiving {{ $member->fullName() }} from the active register."
                              data-swal-confirm-text="Archive Member">
                            @csrf
                            <input type="text" name="reason" placeholder="Reason (e.g. relocated from church)"
                                   class="block w-full rounded-xl border border-slate-300 px-3 py-2 text-xs">
                            <button type="submit" class="w-full rounded-xl border border-slate-300 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer">
                                Archive Member Record
                            </button>
                        </form>
                    </div>
                @endcan
            @endif
        </div>
    </div>

    <!-- Traceability: Raw Source Submission & Status History -->
    @if(auth()->user()->isExecutiveOfficer())
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-2xs space-y-3">
                <h2 class="text-base font-bold text-slate-900">Membership Status History</h2>
                <div class="space-y-2">
                    @foreach($member->statusHistories as $hist)
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-100 text-xs flex justify-between gap-2">
                            <div>
                                <p class="font-semibold text-slate-900">
                                    {{ $hist->from_status ? ucfirst($hist->from_status).' → ' : '' }}{{ ucfirst($hist->to_status) }}
                                </p>
                                <p class="text-slate-600">{{ $hist->reason }}</p>
                            </div>
                            <div class="text-right text-slate-400 shrink-0">
                                <p>{{ $hist->created_at?->timezone('Africa/Accra')->format('d M Y H:i') }}</p>
                                <p>{{ $hist->actor?->name ?? 'System' }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-2xs space-y-3">
                <h2 class="text-base font-bold text-slate-900">Original Submission Payload(s)</h2>
                @forelse($member->submissions as $sub)
                    <div class="space-y-1.5 text-xs">
                        <p class="font-mono font-bold text-[#1E549F]">{{ $sub->source }} &bull; {{ $sub->external_response_id }}</p>
                        <pre class="p-3 rounded-xl bg-slate-900 text-slate-100 text-[11px] overflow-x-auto">{{ json_encode($sub->raw_payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                    </div>
                @empty
                    <p class="text-xs text-slate-400">Created directly via executive officer entry.</p>
                @endforelse
            </div>
        </div>
    @endif
@endcomponent
