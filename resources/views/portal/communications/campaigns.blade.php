@component('layouts.app', [
    'title' => 'Bulk Campaigns & Communique Studio',
    'heading' => 'Communique & Campaign Studio',
    'subheading' => 'Admin-controlled multi-channel drafting with rich text email formatting, template loading, and live recipient preview.',
])
    @include('portal.communications.partials.nav')

    @can('notifications.send_bulk')
        @php
            $tplPayload = ($templates ?? collect())->map(fn ($t) => [
                'id' => $t->id,
                'code' => $t->code,
                'label' => "[{$t->channel}] {$t->name}",
                'channel' => $t->channel,
                'subject' => $t->currentVersion?->subject ?? '',
                'body' => $t->currentVersion?->body ?? '',
            ])->values();
        @endphp

        <div class="rounded-3xl border border-slate-200/90 bg-white shadow-lg overflow-hidden">
            <!-- Composer Header -->
            <div class="bg-gradient-to-r from-[#071B3A] via-[#0F2D59] to-[#1A4B90] text-white px-6 py-4 flex flex-wrap items-center justify-between gap-4 border-b-2 border-[#F5C542]">
                <div>
                    <p class="text-[10px] font-extrabold uppercase tracking-widest text-[#F5C542]">Admin Communique Dispatch</p>
                    <h2 class="text-base sm:text-lg font-extrabold">Rich-Text Notification Composer</h2>
                </div>
                <div class="flex flex-wrap items-center gap-2.5">
                    @if($tplPayload->isNotEmpty())
                        <select id="pycDraftTemplatePicker" onchange="pycLoadDraftTemplate(this.value)"
                                class="rounded-xl bg-white/10 border border-white/25 text-white text-xs px-3 py-1.5 focus:outline-none">
                            <option value="" class="text-slate-900">Quick-Load Saved Template...</option>
                            @foreach($tplPayload as $tp)
                                <option value="{{ $tp['id'] }}" class="text-slate-900">{{ $tp['label'] }}</option>
                            @endforeach
                        </select>
                    @endif
                    <span class="px-2.5 py-1 rounded-full bg-white/10 border border-white/20 text-[10px] font-bold text-sky-100">
                        Queue: <code class="text-[#F5C542]">bulk_notifications</code>
                    </span>
                </div>
            </div>

            <form id="pycCampaignForm" method="POST" action="{{ route('communications.campaigns.store') }}" class="p-6 space-y-6">
                @csrf

                <!-- Row 1: Title, Category, Subject & Admin Channel Mode -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-end">
                    <div class="lg:col-span-4">
                        <label class="block text-xs font-bold text-slate-700 mb-1">Campaign Title *</label>
                        <input type="text" id="pycDraftTitle" name="title" required placeholder="Youth General Meeting Reminder"
                               oninput="pycSyncLivePreview()" class="pyc-input text-sm">
                    </div>
                    <div class="lg:col-span-4">
                        <label class="block text-xs font-bold text-slate-700 mb-1">Email Subject Line</label>
                        <input type="text" id="pycDraftSubject" name="subject" placeholder="Official CYC Notice"
                               oninput="pycSyncLivePreview()" class="pyc-input text-sm">
                    </div>
                    <div class="lg:col-span-4">
                        <label class="block text-xs font-bold text-slate-700 mb-1">Purpose Category</label>
                        <select name="category" class="pyc-input text-sm bg-white">
                            <option value="announcements">General Announcements</option>
                            <option value="events">Church Youth Events</option>
                        </select>
                    </div>
                </div>

                <!-- Admin Communique Mode Selector (SMS / Email / Both) -->
                <div class="space-y-2.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-xs font-extrabold uppercase tracking-wider text-slate-500">1. Mode(s) of Communique</p>
                        <div class="inline-flex rounded-xl bg-slate-100 p-1 text-[11px] font-bold">
                            <button type="button" onclick="pycSetChannelPreset('sms')" id="pycModeBtnSms" class="px-3 py-1 rounded-lg text-slate-600 hover:text-slate-900 cursor-pointer transition">SMS Only</button>
                            <button type="button" onclick="pycSetChannelPreset('email')" id="pycModeBtnEmail" class="px-3 py-1 rounded-lg text-slate-600 hover:text-slate-900 cursor-pointer transition">Email Only</button>
                            <button type="button" onclick="pycSetChannelPreset('both')" id="pycModeBtnBoth" class="px-3 py-1 rounded-lg bg-[#0F2D59] text-white cursor-pointer transition">Both (SMS + Email)</button>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <label class="rounded-2xl border border-slate-200 bg-slate-50/70 hover:border-[#1E549F]/50 p-3.5 flex items-center justify-between gap-3 cursor-pointer transition">
                            <div class="flex items-center gap-3">
                                <span class="h-9 w-9 rounded-xl bg-sky-100 text-[#0F2D59] flex items-center justify-center shrink-0">
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 1.5H8.25A2.25 2.25 0 0 0 6 3.75v16.5a2.25 2.25 0 0 0 2.25 2.25h7.5A2.25 2.25 0 0 0 18 20.25V3.75a2.25 2.25 0 0 0-2.25-2.25H13.5m-3 0V3h3V1.5m-3 0h3m-3 18.75h3"/></svg>
                                </span>
                                <div>
                                    <p class="text-xs font-extrabold text-slate-900">SMS Broadcast</p>
                                    <p class="text-[11px] text-slate-500">Concise instant text to member phones</p>
                                </div>
                            </div>
                            <input type="checkbox" id="pycChanSms" name="channels[]" value="sms" checked onchange="pycSyncChannelButtons()" class="h-4.5 w-4.5 rounded border-slate-300 text-[#0F2D59]">
                        </label>

                        <label class="rounded-2xl border border-slate-200 bg-slate-50/70 hover:border-[#1E549F]/50 p-3.5 flex items-center justify-between gap-3 cursor-pointer transition">
                            <div class="flex items-center gap-3">
                                <span class="h-9 w-9 rounded-xl bg-amber-100 text-amber-800 flex items-center justify-center shrink-0">
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75"/></svg>
                                </span>
                                <div>
                                    <p class="text-xs font-extrabold text-slate-900">Rich Email Communique</p>
                                    <p class="text-[11px] text-slate-500">Formatted HTML notice with church header</p>
                                </div>
                            </div>
                            <input type="checkbox" id="pycChanEmail" name="channels[]" value="email" checked onchange="pycSyncChannelButtons()" class="h-4.5 w-4.5 rounded border-slate-300 text-[#0F2D59]">
                        </label>
                    </div>
                </div>

                <!-- Target Scope & Recipient Filtering (Single vs Filtered Bulk) -->
                <div class="rounded-2xl border border-slate-200 bg-slate-50/60 p-4 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <p class="text-xs font-extrabold uppercase tracking-wider text-slate-600">2. Target Recipients (Single or Filtered Bulk)</p>
                            <p class="text-[11px] text-slate-500">Send to a single member or filter by gender, society/ministry, role, marital, or employment status.</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <span id="pycAudienceBadge" class="px-3 py-1 rounded-full bg-emerald-100 text-emerald-800 text-xs font-extrabold">
                                Matching: {{ ($membersList ?? collect())->count() }} active
                            </span>
                            <div class="inline-flex rounded-xl bg-white border border-slate-200 p-1 text-[11px] font-bold">
                                <label class="cursor-pointer">
                                    <input type="radio" name="target_mode" value="bulk" checked onchange="pycToggleTargetMode('bulk')" class="sr-only peer">
                                    <span class="px-3 py-1 rounded-lg inline-block peer-checked:bg-[#0F2D59] peer-checked:text-white text-slate-600">Bulk / Filtered</span>
                                </label>
                                <label class="cursor-pointer">
                                    <input type="radio" name="target_mode" value="single" onchange="pycToggleTargetMode('single')" class="sr-only peer">
                                    <span class="px-3 py-1 rounded-lg inline-block peer-checked:bg-[#0F2D59] peer-checked:text-white text-slate-600">Single Recipient</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- Single Recipient Selector -->
                    <div id="pycSingleTargetWrap" class="hidden">
                        <label class="block text-xs font-bold text-slate-700 mb-1">Select Member / Recipient *</label>
                        <select id="pycTargetUserId" name="target_user_id" data-searchable data-search-placeholder="Search member by name, email, or phone..." onchange="pycRefreshAudienceCount()" class="pyc-input text-sm bg-white">
                            <option value="">Choose a member...</option>
                            @foreach($membersList ?? collect() as $mUser)
                                <option value="{{ $mUser->id }}">{{ $mUser->name }} ({{ $mUser->email ?: ($mUser->phone ?: 'No contact') }})</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Bulk Audience Filters -->
                    <div id="pycBulkFiltersWrap" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-3 text-xs">
                        <div>
                            <label class="block font-semibold text-slate-600 mb-1">Gender</label>
                            <select id="pycFilterGender" name="filter_gender" onchange="pycRefreshAudienceCount()" class="pyc-input py-2 text-xs bg-white">
                                <option value="">All Genders</option>
                                <option value="male">Male</option>
                                <option value="female">Female</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-600 mb-1">Society / Ministry</label>
                            <select id="pycFilterSociety" name="filter_society_id" onchange="pycRefreshAudienceCount()" class="pyc-input py-2 text-xs bg-white">
                                <option value="">All Societies</option>
                                @foreach($societies ?? collect() as $soc)
                                    <option value="{{ $soc->id }}">{{ $soc->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-600 mb-1">Portal Role</label>
                            <select id="pycFilterRole" name="filter_role" onchange="pycRefreshAudienceCount()" class="pyc-input py-2 text-xs bg-white">
                                <option value="">All Roles</option>
                                @foreach($roles ?? collect() as $r)
                                    <option value="{{ $r->name }}">{{ $r->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-600 mb-1">Marital Status</label>
                            <select id="pycFilterMarital" name="filter_marital_status" onchange="pycRefreshAudienceCount()" class="pyc-input py-2 text-xs bg-white">
                                <option value="">All</option>
                                <option value="single">Single</option>
                                <option value="married">Married</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-600 mb-1">Employment</label>
                            <select id="pycFilterEmployment" name="filter_employment_status" onchange="pycRefreshAudienceCount()" class="pyc-input py-2 text-xs bg-white">
                                <option value="">All</option>
                                <option value="student">Student</option>
                                <option value="employed">Employed</option>
                                <option value="self_employed">Self-Employed</option>
                                <option value="unemployed">Unemployed</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-600 mb-1">Member Status</label>
                            <select id="pycFilterMemberStatus" name="filter_membership_status" onchange="pycRefreshAudienceCount()" class="pyc-input py-2 text-xs bg-white">
                                <option value="">All</option>
                                <option value="active">Active</option>
                                <option value="pending">Pending</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Split-Screen: Rich Editor Left + Live Preview Right -->
                <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">
                    <!-- Left 7 Cols: Rich Email Editor + SMS Composer -->
                    <div class="xl:col-span-7 space-y-4">
                        <!-- Rich Text Email Studio -->
                        <div class="rounded-2xl border border-slate-200 overflow-hidden bg-white">
                            <div class="px-3.5 py-2.5 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
                                <span class="text-xs font-extrabold text-[#0B2545]">Email Body (Rich Text)</span>
                                <div class="flex flex-wrap items-center gap-1 text-xs">
                                    <button type="button" onclick="pycRteCmd('bold')" class="px-2 py-1 rounded-lg bg-white border border-slate-200 hover:bg-sky-50 font-bold cursor-pointer" title="Bold">B</button>
                                    <button type="button" onclick="pycRteCmd('italic')" class="px-2 py-1 rounded-lg bg-white border border-slate-200 hover:bg-sky-50 italic cursor-pointer" title="Italic">I</button>
                                    <button type="button" onclick="pycRteCmd('underline')" class="px-2 py-1 rounded-lg bg-white border border-slate-200 hover:bg-sky-50 underline cursor-pointer" title="Underline">U</button>
                                    <button type="button" onclick="pycRteCmd('formatBlock', 'h3')" class="px-2 py-1 rounded-lg bg-white border border-slate-200 hover:bg-sky-50 font-bold cursor-pointer" title="Heading">H3</button>
                                    <button type="button" onclick="pycRteCmd('insertUnorderedList')" class="px-2 py-1 rounded-lg bg-white border border-slate-200 hover:bg-sky-50 cursor-pointer" title="Bullet List">&bull; List</button>
                                    <button type="button" onclick="pycRteCmd('insertOrderedList')" class="px-2 py-1 rounded-lg bg-white border border-slate-200 hover:bg-sky-50 cursor-pointer" title="Numbered List">1. List</button>
                                    <button type="button" onclick="pycRteCmd('formatBlock', 'blockquote')" class="px-2 py-1 rounded-lg bg-white border border-slate-200 hover:bg-sky-50 cursor-pointer" title="Quote">&ldquo;Quote&rdquo;</button>
                                    <button type="button" onclick="pycRteLink()" class="px-2 py-1 rounded-lg bg-white border border-slate-200 hover:bg-sky-50 cursor-pointer" title="Insert Link">Link</button>
                                    <button type="button" onclick="pycRteCmd('removeFormat')" class="px-2 py-1 rounded-lg bg-white border border-slate-200 hover:bg-rose-50 text-rose-700 cursor-pointer" title="Clear">Clear</button>
                                </div>
                            </div>

                            <!-- Dynamic Variable Chips -->
                            <div class="px-3.5 py-2 bg-sky-50/60 border-b border-slate-100 flex flex-wrap items-center gap-1.5 text-[10px]">
                                <span class="font-bold text-slate-500 uppercase mr-1">Insert Variable:</span>
                                @foreach(['member_name', 'church_name', 'event_title', 'period', 'amount'] as $varChip)
                                    <button type="button" onclick="pycInsertRteVar('&#123;&#123;{{ $varChip }}&#125;&#125;')"
                                            class="px-2 py-0.5 rounded-full bg-white border border-sky-200 font-mono font-bold text-[#0F2D59] hover:bg-[#0F2D59] hover:text-white transition cursor-pointer">
                                        &#123;&#123;{{ $varChip }}&#125;&#125;
                                    </button>
                                @endforeach
                            </div>

                            <div id="pycRichEmailEditor" contenteditable="true"
                                 oninput="pycSyncRichEditor()"
                                 class="min-h-[170px] max-h-[320px] overflow-y-auto p-4 text-sm text-slate-800 focus:outline-none prose prose-sm max-w-none"
                                 data-placeholder="Dear CYC Member, write your formatted church announcement here..."></div>
                            <textarea id="pycEmailBodyHidden" name="email_body" class="hidden"></textarea>
                        </div>

                        <!-- SMS Body with Live Segment Counter -->
                        <div class="rounded-2xl border border-slate-200 p-4 space-y-2 bg-slate-50/50">
                            <div class="flex items-center justify-between gap-2">
                                <label class="text-xs font-extrabold text-[#0B2545]">SMS Body (Concise Plain Text)</label>
                                <span id="pycSmsCounter" class="font-mono text-[11px] font-bold text-[#1E549F]">0 chars &bull; 0 segment(s)</span>
                            </div>
                            <textarea id="pycSmsBody" name="sms_body" rows="3"
                                      oninput="pycSyncLivePreview()"
                                      placeholder="SCC-CYC Notice: General meeting this Sunday after 9am Mass..."
                                      class="pyc-input text-sm bg-white"></textarea>
                        </div>
                    </div>

                    <!-- Right 5 Cols: Live Recipient Preview -->
                    <div class="xl:col-span-5 rounded-2xl border border-slate-200 bg-slate-900 text-white p-4 space-y-3 shadow-inner">
                        <div class="flex items-center justify-between">
                            <span class="text-[11px] font-extrabold uppercase tracking-wider text-[#F5C542]">Live Recipient Preview</span>
                            <div class="inline-flex rounded-lg bg-white/10 p-0.5 text-[10px] font-bold">
                                <button type="button" id="pycPrevBtnEmail" onclick="pycSwitchPreview('email')" class="px-2.5 py-1 rounded-md bg-[#F5C542] text-[#0B2545] cursor-pointer">Email</button>
                                <button type="button" id="pycPrevBtnSms" onclick="pycSwitchPreview('sms')" class="px-2.5 py-1 rounded-md text-sky-100 cursor-pointer">SMS</button>
                            </div>
                        </div>

                        <div id="pycPreviewEmailCard" class="rounded-xl bg-white text-slate-800 overflow-hidden shadow-md">
                            <div class="bg-[#0B2545] text-white px-4 py-3 border-b-2 border-[#F5C542]">
                                <p class="text-[9px] font-bold uppercase tracking-wider text-[#F5C542]">St. Cecilia CYC Communique</p>
                                <p id="pycPrevSubjectText" class="text-xs font-extrabold truncate">Official CYC Notice</p>
                            </div>
                            <div id="pycPrevEmailBody" class="p-4 text-xs leading-relaxed text-slate-700 min-h-[140px]">
                                <span class="text-slate-400 italic">Start typing in the Rich Text editor to preview your formatted email...</span>
                            </div>
                        </div>

                        <div id="pycPreviewSmsCard" class="hidden rounded-2xl bg-slate-800 border border-slate-700 p-4 space-y-2">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-sky-300">Mobile SMS Preview</p>
                            <div class="rounded-2xl rounded-tl-xs bg-[#1E549F] text-white p-3.5 text-xs leading-relaxed shadow-sm" id="pycPrevSmsText">
                                <span class="text-sky-200/70 italic">SMS message preview will appear here...</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Schedule & Dispatch Row -->
                <div class="pt-4 border-t border-slate-100 flex flex-wrap items-end justify-between gap-4">
                    @can('notifications.schedule')
                        <div>
                            <label class="block text-xs font-semibold text-slate-700">Optional Schedule Time (leave blank to send immediately)</label>
                            <input type="datetime-local" name="scheduled_at" class="pyc-input mt-1 text-sm">
                        </div>
                    @endcan

                    <button type="submit" class="btn-pyc-primary py-2.5 px-6 text-xs">
                        Authorize &amp; Dispatch Communique
                    </button>
                </div>
            </form>
        </div>

        <script>
            (function () {
                const templates = @json($tplPayload);
                const editor = document.getElementById('pycRichEmailEditor');
                const hiddenInput = document.getElementById('pycEmailBodyHidden');

                window.pycRteCmd = function (cmd, val = null) {
                    editor.focus();
                    document.execCommand(cmd, false, val);
                    pycSyncRichEditor();
                };

                window.pycRteLink = async function () {
                    const result = await window.Swal.fire({
                        title: 'Insert Link',
                        input: 'url',
                        inputLabel: 'Enter URL (https://...)',
                        inputValue: 'https://',
                        inputPlaceholder: 'https://example.org',
                        showCancelButton: true,
                        confirmButtonText: 'Insert Link',
                        cancelButtonText: 'Cancel',
                        confirmButtonColor: '#0F2D59',
                    });
                    if (result.isConfirmed && result.value) {
                        pycRteCmd('createLink', result.value);
                    }
                };

                window.pycInsertRteVar = function (token) {
                    editor.focus();
                    document.execCommand('insertText', false, token);
                    pycSyncRichEditor();
                };

                window.pycSyncRichEditor = function () {
                    hiddenInput.value = editor.innerHTML;
                    pycSyncLivePreview();
                };

                window.pycSyncLivePreview = function () {
                    const subj = (document.getElementById('pycDraftSubject').value || document.getElementById('pycDraftTitle').value || 'Official CYC Notice').trim();
                    document.getElementById('pycPrevSubjectText').textContent = subj;

                    const html = editor.innerHTML.trim();
                    document.getElementById('pycPrevEmailBody').innerHTML = html || '<span class="text-slate-400 italic">Start typing in the Rich Text editor to preview your formatted email...</span>';

                    const sms = document.getElementById('pycSmsBody').value || '';
                    const segs = sms.length === 0 ? 0 : Math.ceil(sms.length / 160);
                    document.getElementById('pycSmsCounter').textContent = `${sms.length} chars • ${segs} segment(s)`;
                    document.getElementById('pycPrevSmsText').textContent = sms || 'SMS message preview will appear here...';
                };

                window.pycSwitchPreview = function (mode) {
                    const isEmail = mode === 'email';
                    document.getElementById('pycPreviewEmailCard').classList.toggle('hidden', !isEmail);
                    document.getElementById('pycPreviewSmsCard').classList.toggle('hidden', isEmail);
                    document.getElementById('pycPrevBtnEmail').className = 'px-2.5 py-1 rounded-md cursor-pointer ' + (isEmail ? 'bg-[#F5C542] text-[#0B2545]' : 'text-sky-100');
                    document.getElementById('pycPrevBtnSms').className = 'px-2.5 py-1 rounded-md cursor-pointer ' + (!isEmail ? 'bg-[#F5C542] text-[#0B2545]' : 'text-sky-100');
                };

                window.pycSetChannelPreset = function (mode) {
                    const smsCb = document.getElementById('pycChanSms');
                    const emailCb = document.getElementById('pycChanEmail');
                    if (mode === 'sms') { smsCb.checked = true; emailCb.checked = false; pycSwitchPreview('sms'); }
                    else if (mode === 'email') { smsCb.checked = false; emailCb.checked = true; pycSwitchPreview('email'); }
                    else { smsCb.checked = true; emailCb.checked = true; }
                    pycSyncChannelButtons();
                };

                window.pycSyncChannelButtons = function () {
                    const s = document.getElementById('pycChanSms').checked;
                    const e = document.getElementById('pycChanEmail').checked;
                    const active = 'px-3 py-1 rounded-lg bg-[#0F2D59] text-white cursor-pointer transition';
                    const idle = 'px-3 py-1 rounded-lg text-slate-600 hover:text-slate-900 cursor-pointer transition';
                    document.getElementById('pycModeBtnSms').className = (s && !e) ? active : idle;
                    document.getElementById('pycModeBtnEmail').className = (!s && e) ? active : idle;
                    document.getElementById('pycModeBtnBoth').className = (s && e) ? active : idle;
                };

                window.pycToggleTargetMode = function (mode) {
                    const isSingle = mode === 'single';
                    document.getElementById('pycSingleTargetWrap').classList.toggle('hidden', !isSingle);
                    document.getElementById('pycBulkFiltersWrap').classList.toggle('hidden', isSingle);
                    pycRefreshAudienceCount();
                };

                window.pycRefreshAudienceCount = async function () {
                    const badge = document.getElementById('pycAudienceBadge');
                    const mode = document.querySelector('input[name="target_mode"]:checked')?.value || 'bulk';
                    const params = new URLSearchParams({ target_mode: mode });
                    if (mode === 'single') {
                        const uid = document.getElementById('pycTargetUserId')?.value || '';
                        if (!uid) {
                            badge.textContent = 'Select 1 recipient';
                            return;
                        }
                        params.set('target_user_id', uid);
                    } else {
                        const g = document.getElementById('pycFilterGender')?.value || '';
                        const s = document.getElementById('pycFilterSociety')?.value || '';
                        const r = document.getElementById('pycFilterRole')?.value || '';
                        const m = document.getElementById('pycFilterMarital')?.value || '';
                        const emp = document.getElementById('pycFilterEmployment')?.value || '';
                        const ms = document.getElementById('pycFilterMemberStatus')?.value || '';
                        if (g) params.set('gender', g);
                        if (s) params.set('society_id', s);
                        if (r) params.set('role', r);
                        if (m) params.set('marital_status', m);
                        if (emp) params.set('employment_status', emp);
                        if (ms) params.set('membership_status', ms);
                    }
                    try {
                        const res = await fetch(`{{ route('communications.campaigns.preview-audience') }}?${params.toString()}`);
                        if (!res.ok) return;
                        const data = await res.json();
                        badge.textContent = `Matching: ${data.count} recipient(s)`;
                    } catch (_) {}
                };

                window.pycLoadDraftTemplate = function (id) {
                    const found = templates.find(t => String(t.id) === String(id));
                    if (!found) return;
                    const siblings = templates.filter(t => t.code === found.code);
                    const smsTpl = siblings.find(t => t.channel === 'sms');
                    const emailTpl = siblings.find(t => t.channel === 'email');

                    if (emailTpl) {
                        if (emailTpl.subject) document.getElementById('pycDraftSubject').value = emailTpl.subject;
                        editor.innerHTML = emailTpl.body.replace(/\n/g, '<br>');
                        pycSyncRichEditor();
                    }
                    if (smsTpl) {
                        document.getElementById('pycSmsBody').value = smsTpl.body;
                    }
                    if (!smsTpl && !emailTpl && found.body) {
                        editor.innerHTML = found.body.replace(/\n/g, '<br>');
                        pycSyncRichEditor();
                    }
                    if (smsTpl && emailTpl) pycSetChannelPreset('both');
                    else if (smsTpl) pycSetChannelPreset('sms');
                    else if (emailTpl) pycSetChannelPreset('email');

                    pycSyncLivePreview();
                };

                const preselectedId = @json($preselectedTemplateId ?? null);
                if (preselectedId) {
                    const picker = document.getElementById('pycDraftTemplatePicker');
                    if (picker) picker.value = String(preselectedId);
                    pycLoadDraftTemplate(preselectedId);
                }

                document.getElementById('pycCampaignForm').addEventListener('submit', function () {
                    hiddenInput.value = editor.innerHTML;
                });
            })();
        </script>
    @endcan

    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200">
            <h2 class="text-base font-bold text-slate-900">Campaign Audit History</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3 text-left font-semibold">Reference</th>
                        <th class="px-5 py-3 text-left font-semibold">Title &amp; Channels</th>
                        <th class="px-5 py-3 text-left font-semibold">Status</th>
                        <th class="px-5 py-3 text-left font-semibold">Recipients</th>
                        <th class="px-5 py-3 text-left font-semibold">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($campaigns as $camp)
                        <tr>
                            <td class="px-5 py-3.5 font-mono text-xs font-bold text-[#1E549F]">{{ $camp->reference }}</td>
                            <td class="px-5 py-3.5 text-xs">
                                <p class="font-semibold text-slate-900">{{ $camp->title }}</p>
                                <p class="text-slate-500 uppercase text-[10px]">{{ implode(', ', (array) $camp->channels) }} &bull; by {{ $camp->creator?->name }}</p>
                            </td>
                            <td class="px-5 py-3.5 text-xs capitalize font-medium">
                                <span>{{ $camp->status }}</span>
                                @if($camp->status === 'scheduled' && $camp->scheduled_at)
                                    <p class="text-[10px] {{ $camp->scheduled_at->isPast() ? 'text-amber-700 font-bold' : 'text-slate-500' }}">
                                        {{ $camp->scheduled_at->timezone('Africa/Accra')->format('d M Y, g:i A') }}
                                        @if($camp->scheduled_at->isPast()) (Due) @endif
                                    </p>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-xs">{{ number_format($camp->total_recipients) }}</td>
                            <td class="px-5 py-3.5 text-xs">
                                <div class="flex flex-wrap items-center gap-3">
                                    @if(in_array($camp->status, ['draft', 'scheduled']) && auth()->user()->can('notifications.send_bulk'))
                                        <form method="POST"
                                              action="{{ route('communications.campaigns.dispatch-now', $camp) }}"
                                              data-swal-confirm="Send this scheduled campaign right now?"
                                              data-swal-title="Send Campaign Now"
                                              data-swal-confirm-text="Yes, Send Now"
                                              data-swal-variant="primary">
                                            @csrf
                                            <button type="submit" class="inline-flex items-center gap-1 text-xs font-bold text-[#1E549F] hover:underline cursor-pointer">
                                                <x-pyc-icon name="send" class="h-3 w-3" /><span>Send Now</span>
                                            </button>
                                        </form>
                                    @endif
                                    @if(in_array($camp->status, ['draft', 'scheduled']) && auth()->user()->can('notifications.cancel'))
                                        <form method="POST"
                                              action="{{ route('communications.campaigns.cancel', $camp) }}"
                                              data-swal-confirm="Cancel this scheduled broadcast campaign?"
                                              data-swal-title="Cancel Campaign"
                                              data-swal-confirm-text="Yes, Cancel Campaign"
                                              data-swal-variant="danger">
                                            @csrf
                                            <button type="submit" class="inline-flex items-center gap-1 text-xs font-semibold text-rose-700 hover:text-rose-800 cursor-pointer"><x-pyc-icon name="x" class="h-3 w-3" /><span>Cancel</span></button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-sm text-slate-400">No bulk campaigns created yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endcomponent
