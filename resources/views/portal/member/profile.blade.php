@component('layouts.app', [
    'title' => 'My Profile',
    'heading' => 'My Profile',
    'subheading' => 'Personal details & onboarding info.',
])
    @if($member === null)
        <div class="pyc-card p-8 text-center text-sm text-slate-500">
            No CYC membership record is currently linked to your portal account. Please contact the General Secretary.
        </div>
    @else
        @php
            $proposed = is_array($pendingChangeRequest?->proposed_payload ?? null) ? $pendingChangeRequest->proposed_payload : [];
            $val = static fn (string $key, mixed $fallback = null) => old($key, array_key_exists($key, $proposed) ? $proposed[$key] : $fallback);
            $currentGroupIds = $member->groups->pluck('id')->map(fn ($id) => (int) $id)->all();
            $selectedGroupIds = array_map('intval', (array) old('group_ids', $proposed['group_ids'] ?? $currentGroupIds));
        @endphp

        @if($pendingChangeRequest)
            <div class="rounded-2xl bg-amber-50 border-2 border-amber-300 p-5 flex flex-wrap items-center justify-between gap-4">
                <div class="space-y-1">
                    <div class="flex items-center gap-2">
                        <span class="px-2.5 py-0.5 rounded-full bg-amber-200 text-amber-950 text-[11px] font-extrabold uppercase">
                            Pending Admin / Secretary Approval
                        </span>
                        <span class="text-xs text-slate-500">Submitted {{ $pendingChangeRequest->created_at?->timezone('Africa/Accra')->format('d M Y, H:i') }}</span>
                    </div>
                    <p class="text-xs sm:text-sm font-semibold text-amber-950">
                        Requested updates ({{ count((array) $pendingChangeRequest->changed_fields) }}):
                        <span class="font-normal text-slate-800">
                            {{ implode(', ', array_map(fn ($k) => $fieldLabels[$k] ?? $k, (array) $pendingChangeRequest->changed_fields)) }}
                        </span>
                    </p>
                    <p class="text-xs text-slate-600">Your current official record remains active until an authorized officer approves this request.</p>
                </div>

                <form method="POST"
                      action="{{ route('member.profile.change-requests.cancel', $pendingChangeRequest) }}"
                      data-swal-confirm="Withdraw your pending profile update request?"
                      data-swal-title="Withdraw Update Request"
                      data-swal-confirm-text="Yes, Withdraw"
                      data-swal-variant="warning">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="rounded-xl border border-amber-400 bg-white px-4 py-2 text-xs font-bold text-amber-900 hover:bg-amber-100 cursor-pointer">
                        Withdraw Request
                    </button>
                </form>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Left Column: Official Active Membership Card + Recent Review History -->
            <div class="space-y-6">
                <div class="rounded-2xl bg-gradient-to-br from-[#081F3F] via-[#0F2D59] to-[#1A4B8C] text-white p-6 shadow-md space-y-5 h-fit">
                    <div class="flex items-center justify-between">
                        <x-pyc-logo variant="dark" size="sm" subtitle="Official Member Card" />
                        <span class="px-2.5 py-1 rounded-full bg-emerald-400/20 text-emerald-200 text-[11px] font-bold capitalize">
                            {{ $member->status }}
                        </span>
                    </div>

                    <div class="pt-1 flex items-center gap-3.5">
                        @if($member->photoUrl())
                            <img src="{{ $member->photoUrl() }}" alt="{{ $member->fullName() }}" class="h-14 w-14 rounded-2xl object-cover ring-2 ring-white/30 shrink-0">
                        @endif
                        <div>
                            <p class="text-[11px] uppercase tracking-wider text-sky-200/80 font-semibold">Official Member Number</p>
                            <p class="mt-0.5 text-2xl font-mono font-extrabold tracking-wide text-[#F5C542]">{{ $member->member_number }}</p>
                        </div>
                    </div>

                    <div class="rounded-xl bg-white p-3 flex items-center gap-3.5 text-slate-900">
                        <img src="https://api.qrserver.com/v1/create-qr-code/?size=140x140&margin=4&data={{ urlencode($member->member_number) }}"
                             alt="Member QR ID"
                             class="h-20 w-20 rounded-lg border border-slate-200 shrink-0">
                        <div class="text-[11px] space-y-0.5">
                            <p class="font-extrabold text-[#0B2545]">Digital CYC Check-In QR</p>
                            <p class="text-slate-500 leading-snug">Present this QR code at CYC events or general meetings for instant attendance check-in.</p>
                        </div>
                    </div>

                    <dl class="space-y-2 text-xs border-t border-white/15 pt-4">
                        <div class="flex justify-between gap-2">
                            <dt class="text-sky-200/80">Official Name</dt>
                            <dd class="font-bold text-white text-right">{{ $member->fullName() }}</dd>
                        </div>
                        @if($member->preferred_name)
                            <div class="flex justify-between gap-2">
                                <dt class="text-sky-200/80">Preferred Name</dt>
                                <dd class="font-semibold text-white">{{ $member->preferred_name }}</dd>
                            </div>
                        @endif
                        @if($member->legacy_youth_id && ! str_contains(strtoupper((string) $member->legacy_youth_id), 'PYC'))
                            <div class="flex justify-between gap-2">
                                <dt class="text-sky-200/80">CYC Youth ID</dt>
                                <dd class="font-mono font-semibold text-[#F5C542]">{{ $member->legacy_youth_id }}</dd>
                            </div>
                        @endif
                        <div class="flex justify-between gap-2">
                            <dt class="text-sky-200/80">Phone</dt>
                            <dd class="font-mono text-white">{{ $member->phone ?? '—' }}</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-sky-200/80">Joined Date</dt>
                            <dd class="font-semibold text-white">{{ $member->joined_at?->format('d M Y') ?? '—' }}</dd>
                        </div>
                    </dl>

                    <div class="pt-3 border-t border-white/15">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-sky-200/80 mb-2">Active Youth Ministries</p>
                        <div class="flex flex-wrap gap-1.5">
                            @forelse($member->groups as $group)
                                <span class="px-2.5 py-1 rounded-full bg-white/15 text-white text-xs font-semibold">{{ $group->name }}</span>
                            @empty
                                <span class="text-xs text-sky-200/70">General Church Youth Council</span>
                            @endforelse
                        </div>
                    </div>
                </div>

                @if($recentChangeRequests->isNotEmpty())
                    <div class="pyc-card p-5 space-y-3">
                        <h3 class="text-sm font-extrabold text-slate-900">Recent Update Requests</h3>
                        <div class="divide-y divide-slate-100 text-xs">
                            @foreach($recentChangeRequests as $req)
                                <div class="py-2.5 space-y-1">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-semibold text-slate-800">#{{ $req->id }} ({{ count((array) $req->changed_fields) }} field(s))</span>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $req->status === 'approved' ? 'bg-emerald-50 text-emerald-700' : ($req->status === 'rejected' ? 'bg-rose-50 text-rose-700' : ($req->status === 'pending' ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-600')) }}">
                                            {{ $req->status }}
                                        </span>
                                    </div>
                                    @if($req->review_notes)
                                        <p class="text-[11px] text-slate-600">{{ $req->review_notes }}</p>
                                    @endif
                                    <p class="text-[10px] text-slate-400">{{ $req->created_at?->timezone('Africa/Accra')->format('d M Y H:i') }}</p>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            <!-- Right 2 Columns: Collapsible Profile Details with Edit Toggle -->
            <div class="lg:col-span-2 pyc-card p-5 sm:p-7">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base sm:text-lg font-extrabold text-slate-900">Membership Profile &amp; Details</h2>
                        <p class="hidden sm:block text-xs text-slate-500 mt-0.5">
                            View your personal, sacramental, educational, ministry, or contact details. Click Edit Details to make updates.
                        </p>
                    </div>
                    <button type="button"
                            id="pycProfileEditToggleBtn"
                            onclick="window.pycToggleProfileEdit(true)"
                            class="pyc-tap btn-pyc-primary py-2 px-4 text-xs cursor-pointer shrink-0">
                        Edit Details
                    </button>
                </div>

                <form id="pycMemberProfileForm" method="POST" action="{{ route('member.profile.update') }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    @method('PATCH')
                    <fieldset id="pycProfileFieldset" disabled class="space-y-4 disabled:opacity-90">

                    <!-- 1. Personal & Identity -->
                    <details open class="rounded-2xl border border-slate-200/80 bg-slate-50/40 p-4 space-y-3">
                        <summary class="text-xs font-extrabold uppercase tracking-wider text-[#1E549F] cursor-pointer select-none">
                            1. Personal &amp; Identity Details
                        </summary>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5 pt-2">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">First Name *</label>
                                <input type="text" name="first_name" required value="{{ $val('first_name', $member->first_name) }}" class="pyc-input">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Middle Name</label>
                                <input type="text" name="middle_name" value="{{ $val('middle_name', $member->middle_name) }}" class="pyc-input">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Last Name *</label>
                                <input type="text" name="last_name" required value="{{ $val('last_name', $member->last_name) }}" class="pyc-input">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Preferred Name to Be Called</label>
                                <input type="text" name="preferred_name" value="{{ $val('preferred_name', $member->preferred_name) }}" class="pyc-input">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Date of Birth</label>
                                <input type="date" name="date_of_birth" value="{{ $val('date_of_birth', $member->date_of_birth?->format('Y-m-d')) }}" class="pyc-input">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Gender</label>
                                @php $gVal = strtolower((string) $val('gender', $member->gender)); @endphp
                                <select name="gender" class="pyc-input bg-white">
                                    <option value="">— Select —</option>
                                    <option value="male" @selected($gVal === 'male')>Male</option>
                                    <option value="female" @selected($gVal === 'female')>Female</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Marital Status</label>
                                @php $mVal = strtolower((string) $val('marital_status', $member->marital_status)); @endphp
                                <select name="marital_status" class="pyc-input bg-white">
                                    <option value="">— Select —</option>
                                    @foreach(['single' => 'Single', 'married' => 'Married', 'widowed' => 'Widowed'] as $msKey => $msLabel)
                                        <option value="{{ $msKey }}" @selected($mVal === $msKey)>{{ $msLabel }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Member Portrait Photo (JPG, PNG, WEBP)</label>
                                <x-pyc-dropzone name="photo"
                                                label="Click or drag & drop portrait"
                                                hint="JPG, PNG, or WEBP"
                                                :compact="true" />
                            </div>
                        </div>
                    </details>

                    <!-- 2. Contact, Residence & Emergency -->
                    <details class="rounded-2xl border border-slate-200/80 bg-slate-50/40 p-4 space-y-3">
                        <summary class="text-xs font-extrabold uppercase tracking-wider text-[#1E549F] cursor-pointer select-none">
                            2. Contact, Residence &amp; Emergency Details
                        </summary>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 pt-2">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Phone Number</label>
                                <input type="text" name="phone" value="{{ $val('phone', $member->phone) }}" class="pyc-input font-mono">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">WhatsApp Number</label>
                                <input type="text" name="whatsapp_phone" value="{{ $val('whatsapp_phone', $member->whatsapp_phone) }}" class="pyc-input font-mono">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Email Address</label>
                                <input type="email" name="email" value="{{ $val('email', $member->email) }}" class="pyc-input">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Residential Area / Address</label>
                                <input type="text" name="address" value="{{ $val('address', $member->address) }}" class="pyc-input">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Emergency Contact Name</label>
                                <input type="text" name="emergency_contact_name" value="{{ $val('emergency_contact_name', $member->emergency_contact_name) }}" class="pyc-input">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Emergency Contact Phone</label>
                                <input type="text" name="emergency_contact_phone" value="{{ $val('emergency_contact_phone', $member->emergency_contact_phone) }}" class="pyc-input font-mono">
                            </div>
                        </div>
                    </div>

                    <!-- 3. Education, Occupation & Catholic Sacraments -->
                    <div class="space-y-3">
                        <h3 class="text-xs font-extrabold uppercase tracking-wider text-[#1E549F] border-b border-slate-100 pb-1.5">
                            3. Education, Work &amp; Catholic Sacraments
                        </h3>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Current Status</label>
                                @php
                                    $empVal = (string) $val('employment_status', $member->employment_status);
                                    $empOpts = \App\Support\Membership\MemberFieldOptions::employmentStatuses();
                                @endphp
                                <select name="employment_status" class="pyc-input bg-white">
                                    <option value="">— Select Status —</option>
                                    @foreach($empOpts as $k => $lbl)
                                        <option value="{{ $k }}" @selected(strtolower($empVal) === $k || $empVal === $lbl)>{{ $lbl }}</option>
                                    @endforeach
                                    @if($empVal !== '' && ! array_key_exists(strtolower($empVal), $empOpts) && ! in_array($empVal, $empOpts, true))
                                        <option value="{{ $empVal }}" selected>{{ $empVal }}</option>
                                    @endif
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">School / Institution / Workplace</label>
                                <input type="text" name="institution_or_workplace" value="{{ $val('institution_or_workplace', $member->institution_or_workplace) }}" class="pyc-input">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Occupation / Field</label>
                                @php
                                    $occVal = (string) $val('occupation', $member->occupation);
                                    $occOpts = \App\Support\Membership\MemberFieldOptions::occupationCategories();
                                @endphp
                                <select name="occupation" class="pyc-input bg-white">
                                    <option value="">— Select Occupation / Field —</option>
                                    @foreach($occOpts as $opt)
                                        <option value="{{ $opt }}" @selected($occVal === $opt)>{{ $opt }}</option>
                                    @endforeach
                                    @if($occVal !== '' && ! in_array($occVal, $occOpts, true))
                                        <option value="{{ $occVal }}" selected>{{ $occVal }}</option>
                                    @endif
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">How Long at St. Cecilia Church?</label>
                                @php
                                    $tenVal = (string) $val('parish_tenure', $member->parish_tenure);
                                    $tenOpts = \App\Support\Membership\MemberFieldOptions::parishTenures();
                                @endphp
                                <select name="parish_tenure" class="pyc-input bg-white">
                                    <option value="">— Select Tenure —</option>
                                    @foreach($tenOpts as $opt)
                                        <option value="{{ $opt }}" @selected(strcasecmp($tenVal, $opt) === 0)>{{ $opt }}</option>
                                    @endforeach
                                    @if($tenVal !== '' && ! collect($tenOpts)->contains(fn ($o) => strcasecmp($tenVal, $o) === 0))
                                        <option value="{{ $tenVal }}" selected>{{ $tenVal }}</option>
                                    @endif
                                </select>
                            </div>
                            <div class="sm:col-span-2 grid grid-cols-1 sm:grid-cols-3 gap-3 pt-1">
                                @foreach(['is_baptized' => 'Baptized?', 'is_first_communion' => 'Received First Communion?', 'is_confirmed' => 'Confirmed?'] as $sacKey => $sacLabel)
                                    @php
                                        $sacRaw = $val($sacKey, $member->{$sacKey});
                                        $sacStr = $sacRaw === null || $sacRaw === '' ? '' : ((bool) $sacRaw ? '1' : '0');
                                    @endphp
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 mb-1">{{ $sacLabel }}</label>
                                        <select name="{{ $sacKey }}" class="pyc-input bg-white py-2 text-xs">
                                            <option value="" @selected($sacStr === '')>— Not Specified —</option>
                                            <option value="1" @selected($sacStr === '1')>Yes</option>
                                            <option value="0" @selected($sacStr === '0')>No</option>
                                        </select>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <!-- 4. Ministries, Skills & Engagement -->
                    <div class="space-y-3">
                        <h3 class="text-xs font-extrabold uppercase tracking-wider text-[#1E549F] border-b border-slate-100 pb-1.5">
                            4. Church Ministries, Skills &amp; Youth Engagement
                        </h3>
                        <input type="hidden" name="groups_submitted" value="1">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-2">Church Ministries / Youth Societies You Serve In</label>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                @foreach($availableGroups as $grp)
                                    <label class="inline-flex items-center gap-2 p-2.5 rounded-xl border border-slate-200 bg-slate-50/70 text-xs font-medium text-slate-800 cursor-pointer hover:bg-sky-50/60">
                                        <input type="checkbox" name="group_ids[]" value="{{ $grp->id }}"
                                               @checked(in_array((int) $grp->id, $selectedGroupIds, true))
                                               class="rounded border-slate-300 text-[#0F2D59]">
                                        <span>{{ $grp->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 pt-1">
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Skills &amp; Talents (Select all that apply)</label>
                                <input type="hidden" name="skills_talents" value="">
                                @php
                                    $selectedSkills = \App\Support\Membership\MemberFieldOptions::parseMulti($val('skills_talents', $member->skills_talents));
                                    $skillOpts = array_values(array_unique(array_merge(\App\Support\Membership\MemberFieldOptions::skillsTalents(), $selectedSkills)));
                                @endphp
                                <div class="flex flex-wrap gap-2">
                                    @foreach($skillOpts as $opt)
                                        <label class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl border border-slate-200 bg-slate-50/70 text-[11px] font-semibold text-slate-700 cursor-pointer hover:bg-sky-50">
                                            <input type="checkbox" name="skills_talents[]" value="{{ $opt }}" @checked(in_array($opt, $selectedSkills, true)) class="rounded border-slate-300 text-[#0F2D59]">
                                            <span>{{ $opt }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Participation Frequency</label>
                                @php
                                    $freqVal = (string) $val('participation_frequency', $member->participation_frequency);
                                    $freqOpts = \App\Support\Membership\MemberFieldOptions::participationFrequencies();
                                @endphp
                                <select name="participation_frequency" class="pyc-input bg-white">
                                    <option value="">— Select Frequency —</option>
                                    @foreach($freqOpts as $opt)
                                        <option value="{{ $opt }}" @selected(strcasecmp($freqVal, $opt) === 0)>{{ $opt }}</option>
                                    @endforeach
                                    @if($freqVal !== '' && ! collect($freqOpts)->contains(fn ($o) => strcasecmp($freqVal, $o) === 0))
                                        <option value="{{ $freqVal }}" selected>{{ $freqVal }}</option>
                                    @endif
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Participation Challenges / Barriers</label>
                                @php
                                    $barVal = (string) $val('participation_barriers', $member->participation_barriers);
                                    $barOpts = \App\Support\Membership\MemberFieldOptions::participationBarriers();
                                @endphp
                                <select name="participation_barriers" class="pyc-input bg-white">
                                    <option value="">— Select Barrier (if any) —</option>
                                    @foreach($barOpts as $opt)
                                        <option value="{{ $opt }}" @selected(strcasecmp($barVal, $opt) === 0)>{{ $opt }}</option>
                                    @endforeach
                                    @if($barVal !== '' && ! collect($barOpts)->contains(fn ($o) => strcasecmp($barVal, $o) === 0))
                                        <option value="{{ $barVal }}" selected>{{ $barVal }}</option>
                                    @endif
                                </select>
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Preferred CYC Activities (Select all that apply)</label>
                                <input type="hidden" name="preferred_activities" value="">
                                @php
                                    $selectedActs = \App\Support\Membership\MemberFieldOptions::parseMulti($val('preferred_activities', $member->preferred_activities));
                                    $actOpts = array_values(array_unique(array_merge(\App\Support\Membership\MemberFieldOptions::preferredActivities(), $selectedActs)));
                                @endphp
                                <div class="flex flex-wrap gap-2">
                                    @foreach($actOpts as $opt)
                                        <label class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl border border-slate-200 bg-slate-50/70 text-[11px] font-semibold text-slate-700 cursor-pointer hover:bg-sky-50">
                                            <input type="checkbox" name="preferred_activities[]" value="{{ $opt }}" @checked(in_array($opt, $selectedActs, true)) class="rounded border-slate-300 text-[#0F2D59]">
                                            <span>{{ $opt }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Preferred Announcement Channels</label>
                                <input type="hidden" name="preferred_channels" value="">
                                @php
                                    $selectedChans = \App\Support\Membership\MemberFieldOptions::parseMulti($val('preferred_channels', $member->preferred_channels));
                                    $chanOpts = array_values(array_unique(array_merge(\App\Support\Membership\MemberFieldOptions::preferredChannels(), $selectedChans)));
                                @endphp
                                <div class="flex flex-wrap gap-2">
                                    @foreach($chanOpts as $opt)
                                        <label class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl border border-slate-200 bg-slate-50/70 text-[11px] font-semibold text-slate-700 cursor-pointer hover:bg-sky-50">
                                            <input type="checkbox" name="preferred_channels[]" value="{{ $opt }}" @checked(in_array($opt, $selectedChans, true)) class="rounded border-slate-300 text-[#0F2D59]">
                                            <span>{{ $opt }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">In Official Youth WhatsApp Group?</label>
                                @php $waVal = strtolower((string) $val('in_whatsapp_group', $member->in_whatsapp_group)); @endphp
                                <select name="in_whatsapp_group" class="pyc-input bg-white">
                                    <option value="">— Select —</option>
                                    <option value="Yes" @selected($waVal === 'yes')>Yes</option>
                                    <option value="No" @selected($waVal === 'no')>No</option>
                                    <option value="Not sure" @selected($waVal === 'not sure')>Not sure</option>
                                </select>
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Feedback / Suggestions to Youth Leadership</label>
                                <textarea name="leadership_feedback" rows="2" class="pyc-input">{{ $val('leadership_feedback', $member->leadership_feedback) }}</textarea>
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Optional Note for Reviewer (Why are you updating your record?)</label>
                                <input type="text" name="member_note" value="{{ old('member_note', $pendingChangeRequest?->member_note) }}" placeholder="e.g. Graduated university and updated new phone number & Confirmation status" class="pyc-input">
                            </div>
                        </div>
                    </details>

                    </fieldset>

                    <div id="pycProfileSubmitBar" class="hidden pt-3 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100">
                        <p class="text-[11px] text-slate-500">
                            Personal details apply immediately; critical record changes are reviewed by Admin / Secretary.
                        </p>
                        <div class="flex items-center gap-2">
                            <button type="button" onclick="window.pycToggleProfileEdit(false)" class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-xs font-bold text-slate-700 cursor-pointer">
                                Cancel
                            </button>
                            <button type="submit" class="btn-pyc-primary px-6 py-2 text-xs">
                                Save Profile Changes
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        <script>
            window.pycToggleProfileEdit = function (editing) {
                const fs = document.getElementById('pycProfileFieldset');
                const bar = document.getElementById('pycProfileSubmitBar');
                const btn = document.getElementById('pycProfileEditToggleBtn');
                if (fs) fs.disabled = !editing;
                if (bar) bar.classList.toggle('hidden', !editing);
                if (btn) btn.classList.toggle('hidden', !!editing);
            };
        </script>
    @endif
@endcomponent
