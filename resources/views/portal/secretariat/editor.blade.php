@component('layouts.app', [
    'title' => ($document ? 'Edit ' . $document->reference : 'New ' . ($docType === 'letter' ? 'Official Letter' : 'Meeting Minutes')),
    'heading' => $document ? "Edit {$document->reference}" : ($docType === 'letter' ? 'Draft Official Letter' : 'Record Meeting Minutes'),
    'subheading' => 'Compose using the official Admin-maintained CYC letterhead, save as draft, or publish to notify your target audience.',
])
    <form id="pycSecretariatForm"
          method="POST"
          action="{{ $document ? route('secretariat.update', $document) : route('secretariat.store') }}"
          class="space-y-6">
        @csrf
        @if($document)
            @method('PUT')
        @endif

        <div class="pyc-card p-5 sm:p-6 space-y-4 text-xs">
            <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Document Type</label>
                    <select name="doc_type" id="pycDocTypeSelect" onchange="pycToggleDocTypeFields()" class="pyc-input py-2 bg-white w-full font-bold">
                        <option value="minutes" @selected(old('doc_type', $docType) === 'minutes')>Meeting Minutes</option>
                        <option value="letter" @selected(old('doc_type', $docType) === 'letter')>Official Letter</option>
                    </select>
                </div>
                <div class="sm:col-span-2">
                    <label class="block font-semibold text-slate-700 mb-1">Document Title / Subject *</label>
                    <input type="text" name="title" required value="{{ old('title', $document?->title ?? '') }}" placeholder="e.g. Q4 Executive Council Meeting Minutes" class="pyc-input py-2 w-full">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Date</label>
                    <input type="date" name="document_date" value="{{ old('document_date', $document?->document_date?->toDateString() ?? now('Africa/Accra')->toDateString()) }}" class="pyc-input py-2 w-full">
                </div>
            </div>

            <div id="pycMinutesMeta" class="grid grid-cols-1 sm:grid-cols-2 gap-4 {{ old('doc_type', $docType) === 'letter' ? 'hidden' : '' }}">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Meeting Venue</label>
                    <input type="text" name="venue" value="{{ old('venue', $document?->venue ?? 'St. Cecilia Parish Hall') }}" class="pyc-input py-2 w-full">
                </div>
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Attendees / Quorum Summary</label>
                    <input type="text" name="attendees_summary" value="{{ old('attendees_summary', $document?->attendees_summary ?? '') }}" placeholder="e.g. President, Treasurer, Fin. Sec., 18 members present" class="pyc-input py-2 w-full">
                </div>
            </div>

            <div id="pycLetterMeta" class="{{ old('doc_type', $docType) === 'letter' ? '' : 'hidden' }}">
                <label class="block font-semibold text-slate-700 mb-1">Addressed To (Recipient)</label>
                <input type="text" name="recipient_label" value="{{ old('recipient_label', $document?->recipient_label ?? '') }}" placeholder="e.g. Very Rev. Fr. Parish Priest / All CYC Society Presidents" class="pyc-input py-2 w-full">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-slate-100">
                <div>
                    <label class="block font-semibold text-slate-700 mb-1">Target Audience (Notified on Publish)</label>
                    <select name="target_audience" id="pycAudienceSelect" onchange="pycToggleAudienceGroup()" class="pyc-input py-2 bg-white w-full font-semibold">
                        <option value="all_members" @selected(old('target_audience', $document?->target_audience ?? 'all_members') === 'all_members')>All Active CYC Members</option>
                        <option value="executives" @selected(old('target_audience', $document?->target_audience ?? '') === 'executives')>Executive Officers Only</option>
                        <option value="priests" @selected(old('target_audience', $document?->target_audience ?? '') === 'priests')>Parish Priests / Chaplaincy</option>
                        <option value="society" @selected(old('target_audience', $document?->target_audience ?? '') === 'society')>Specific Youth Society / Group</option>
                    </select>
                </div>
                <div id="pycSocietyWrap" class="{{ old('target_audience', $document?->target_audience ?? '') === 'society' ? '' : 'hidden' }}">
                    <label class="block font-semibold text-slate-700 mb-1">Select Society / Group</label>
                    <select name="target_group_id" class="pyc-input py-2 bg-white w-full">
                        <option value="">— Select Society —</option>
                        @foreach($groups as $grp)
                            <option value="{{ $grp->id }}" @selected((int) old('target_group_id', $document?->target_group_id ?? 0) === (int) $grp->id)>{{ $grp->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <!-- Official Letterhead + Rich Text Editor -->
        <div class="pyc-card overflow-hidden border border-slate-200">
            <!-- Official Letterhead Banner (Admin-Maintained) -->
            @if(!empty($letterhead['header_image_data_uri']))
                <img src="{{ $letterhead['header_image_data_uri'] }}" alt="Official Letterhead" class="w-full h-auto block">
            @else
                <div class="bg-white px-6 pt-5 pb-3 flex items-center gap-4">
                    @if(!empty($letterhead['logo_data_uri']))
                        <img src="{{ $letterhead['logo_data_uri'] }}" alt="CYC Crest" class="h-16 w-16 rounded-full object-contain shrink-0">
                    @endif
                    <div class="flex-1 text-center">
                        <h2 class="text-base sm:text-xl font-extrabold tracking-wide text-[#0F2D59]">{{ $letterhead['header_line1'] }}</h2>
                        <p class="text-base sm:text-xl font-extrabold tracking-wide text-[#0F2D59]">{{ $letterhead['header_line2'] }}</p>
                        <p class="text-xs sm:text-sm font-extrabold tracking-widest text-[#D99B16] mt-0.5">{{ $letterhead['location_tag'] }}</p>
                    </div>
                </div>
                <div class="h-1.5 bg-[#0F2D59]"></div>
                <div class="h-1 bg-[#D99B16] mt-0.5"></div>
            @endif

            <!-- Rich Text Toolbar -->
            <div class="bg-slate-50 border-b border-slate-200 px-4 py-2.5 flex flex-wrap items-center gap-1.5 text-xs">
                <button type="button" onclick="pycExec('bold')" class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white font-extrabold hover:bg-slate-100 cursor-pointer" title="Bold">B</button>
                <button type="button" onclick="pycExec('italic')" class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white italic font-serif hover:bg-slate-100 cursor-pointer" title="Italic">I</button>
                <button type="button" onclick="pycExec('underline')" class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white underline hover:bg-slate-100 cursor-pointer" title="Underline">U</button>
                <span class="h-5 w-px bg-slate-300 mx-1"></span>
                <button type="button" onclick="pycExec('formatBlock', 'H2')" class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white font-bold hover:bg-slate-100 cursor-pointer">H2</button>
                <button type="button" onclick="pycExec('formatBlock', 'H3')" class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white font-bold hover:bg-slate-100 cursor-pointer">H3</button>
                <button type="button" onclick="pycExec('formatBlock', 'P')" class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 cursor-pointer">Normal</button>
                <span class="h-5 w-px bg-slate-300 mx-1"></span>
                <button type="button" onclick="pycExec('insertUnorderedList')" class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 cursor-pointer">&bull; List</button>
                <button type="button" onclick="pycExec('insertOrderedList')" class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 cursor-pointer">1. List</button>
                <button type="button" onclick="pycExec('formatBlock', 'BLOCKQUOTE')" class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 cursor-pointer">&ldquo;Quote&rdquo;</button>
                <button type="button" onclick="pycExec('insertHorizontalRule')" class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 cursor-pointer">Divider</button>
                <span class="h-5 w-px bg-slate-300 mx-1"></span>
                <button type="button" onclick="pycInsertMinutesTemplate()" class="px-2.5 py-1 rounded-lg border border-sky-200 bg-sky-50 text-[#0F2D59] font-bold hover:bg-sky-100 cursor-pointer">Insert Minutes Outline</button>
            </div>

            <div class="p-6 bg-white">
                <div id="pycRichEditor"
                     contenteditable="true"
                     class="min-h-[340px] rounded-2xl border border-slate-200 p-5 text-sm text-slate-800 leading-relaxed focus:outline-none focus:ring-2 focus:ring-[#1E549F] prose max-w-none">{!! old('body_html', $document?->body_html ?? '<p>Begin typing your official minutes or letter here...</p>') !!}</div>
                <textarea id="pycBodyHtmlInput" name="body_html" class="hidden">{{ old('body_html', $document?->body_html ?? '') }}</textarea>
            </div>

            @if(!empty($letterhead['footer_image_data_uri']))
                <img src="{{ $letterhead['footer_image_data_uri'] }}" alt="Letterhead Footer" class="w-full h-auto block">
            @else
                <div class="px-6 py-4 bg-white border-t-2 border-[#D99B16] text-center text-xs space-y-0.5">
                    <p class="font-extrabold text-[#D99B16]">{{ $letterhead['motto'] }}</p>
                    @if(!empty($letterhead['email']))
                        <p class="font-semibold text-[#0F2D59]">Email: <span class="underline">{{ $letterhead['email'] }}</span></p>
                    @endif
                    @if(!empty($letterhead['location']))
                        <p class="font-semibold text-slate-800">Location: {{ $letterhead['location'] }}</p>
                    @endif
                </div>
            @endif
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('secretariat.index') }}" class="px-4 py-2.5 rounded-xl border border-slate-200 bg-white text-xs font-bold text-slate-700 hover:bg-slate-50">
                &larr; Back to Secretariat
            </a>
            <div class="flex flex-wrap items-center gap-2.5">
                @if($document)
                    <a href="{{ route('secretariat.pdf', ['document' => $document, 'inline' => 1]) }}" target="_blank" class="px-4 py-2.5 rounded-xl border border-slate-300 bg-white text-xs font-bold text-[#0F2D59] hover:bg-slate-50">
                        Preview PDF
                    </a>
                @endif
                <button type="submit" name="submit_action" value="draft" onclick="pycSyncEditor()" class="px-5 py-2.5 rounded-xl border border-[#0F2D59] bg-white text-xs font-extrabold text-[#0F2D59] hover:bg-sky-50 cursor-pointer">
                    Save Draft
                </button>
                <button type="submit" name="submit_action" value="publish" onclick="pycSyncEditor()" class="btn-pyc-primary px-5 py-2.5 text-xs">
                    <x-pyc-icon name="send" />
                    <span>Publish &amp; Notify (In-App + Email)</span>
                </button>
            </div>
        </div>
    </form>

    <script>
        window.pycExec = function (cmd, val) {
            const ed = document.getElementById('pycRichEditor');
            if (ed) ed.focus();
            document.execCommand(cmd, false, val || null);
            window.pycSyncEditor();
        };

        window.pycSyncEditor = function () {
            const ed = document.getElementById('pycRichEditor');
            const ta = document.getElementById('pycBodyHtmlInput');
            if (ed && ta) {
                ta.value = ed.innerHTML.trim();
            }
        };

        window.pycToggleDocTypeFields = function () {
            const t = document.getElementById('pycDocTypeSelect')?.value || 'minutes';
            document.getElementById('pycMinutesMeta')?.classList.toggle('hidden', t !== 'minutes');
            document.getElementById('pycLetterMeta')?.classList.toggle('hidden', t !== 'letter');
        };

        window.pycToggleAudienceGroup = function () {
            const a = document.getElementById('pycAudienceSelect')?.value || 'all_members';
            document.getElementById('pycSocietyWrap')?.classList.toggle('hidden', a !== 'society');
        };

        window.pycInsertMinutesTemplate = function () {
            const ed = document.getElementById('pycRichEditor');
            if (!ed) return;
            ed.innerHTML = '<h3>1. Opening Prayer &amp; Welcome</h3><p>The meeting was called to order with an opening prayer led by...</p>'
                + '<h3>2. Reading &amp; Adoption of Previous Minutes</h3><p>Minutes of the previous sitting were read and adopted...</p>'
                + '<h3>3. Matters Arising &amp; Agenda Items</h3><ul><li>Item 1: ...</li><li>Item 2: ...</li></ul>'
                + '<h3>4. Financial &amp; Committee Updates</h3><p>Summary of reports presented...</p>'
                + '<h3>5. Action Items &amp; Closing</h3><p>Closing prayer and adjournment at...</p>';
            window.pycSyncEditor();
        };

        document.getElementById('pycSecretariatForm')?.addEventListener('submit', window.pycSyncEditor);
    </script>
@endcomponent
