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

            <style>
                #pycRichEditor { outline: none; }
                #pycRichEditor h1 { font-size: 1.5rem; font-weight: 800; color: #0F2D59; margin: 0.75rem 0 0.4rem; }
                #pycRichEditor h2 { font-size: 1.25rem; font-weight: 800; color: #0F2D59; margin: 0.7rem 0 0.35rem; }
                #pycRichEditor h3 { font-size: 1.05rem; font-weight: 700; color: #1E549F; margin: 0.6rem 0 0.3rem; }
                #pycRichEditor p { margin: 0.4rem 0; }
                #pycRichEditor ul { list-style-type: disc; padding-left: 1.5rem; margin: 0.5rem 0; }
                #pycRichEditor ol { list-style-type: decimal; padding-left: 1.5rem; margin: 0.5rem 0; }
                #pycRichEditor li { margin: 0.2rem 0; }
                #pycRichEditor blockquote { border-left: 4px solid #D99B16; padding-left: 0.9rem; margin: 0.6rem 0; color: #475569; font-style: italic; background: #fffbeb; padding-top: 0.35rem; padding-bottom: 0.35rem; border-radius: 0 0.5rem 0.5rem 0; }
                #pycRichEditor hr { border: 0; border-top: 1px solid #cbd5e1; margin: 0.85rem 0; }
                #pycRichEditor table { width: 100%; border-collapse: collapse; margin: 0.75rem 0; font-size: 0.85rem; }
                #pycRichEditor th, #pycRichEditor td { border: 1px solid #cbd5e1; padding: 0.45rem 0.65rem; text-align: left; }
                #pycRichEditor th { background: #f1f5f9; font-weight: 700; color: #0F2D59; }
            </style>

            <!-- Rich Text Toolbar (mousedown preventDefault preserves editor selection) -->
            <div class="bg-slate-50 border-b border-slate-200 px-4 py-2.5 flex flex-wrap items-center gap-1.5 text-xs">
                <button type="button" onmousedown="event.preventDefault()" onclick="pycExec('undo')" class="px-2 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 cursor-pointer" title="Undo">&#8630;</button>
                <button type="button" onmousedown="event.preventDefault()" onclick="pycExec('redo')" class="px-2 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 cursor-pointer" title="Redo">&#8631;</button>
                <span class="h-5 w-px bg-slate-300 mx-0.5"></span>

                <button type="button" onmousedown="event.preventDefault()" onclick="pycExec('bold')" class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white font-extrabold hover:bg-slate-100 cursor-pointer" title="Bold (Ctrl+B)">B</button>
                <button type="button" onmousedown="event.preventDefault()" onclick="pycExec('italic')" class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white italic font-serif hover:bg-slate-100 cursor-pointer" title="Italic (Ctrl+I)">I</button>
                <button type="button" onmousedown="event.preventDefault()" onclick="pycExec('underline')" class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white underline hover:bg-slate-100 cursor-pointer" title="Underline (Ctrl+U)">U</button>
                <button type="button" onmousedown="event.preventDefault()" onclick="pycExec('strikeThrough')" class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white line-through hover:bg-slate-100 cursor-pointer" title="Strikethrough">S</button>
                <span class="h-5 w-px bg-slate-300 mx-0.5"></span>

                <select onmousedown="pycSaveSelection()" onchange="pycApplyBlock(this)" class="rounded-lg border border-slate-200 bg-white px-2 py-1 text-xs font-semibold text-slate-700 cursor-pointer" title="Text Style">
                    <option value="">Format...</option>
                    <option value="P">Normal Text</option>
                    <option value="H1">Title (H1)</option>
                    <option value="H2">Section (H2)</option>
                    <option value="H3">Sub-section (H3)</option>
                    <option value="BLOCKQUOTE">Quote / Resolution</option>
                </select>

                <select onmousedown="pycSaveSelection()" onchange="pycApplyFontSize(this)" class="rounded-lg border border-slate-200 bg-white px-2 py-1 text-xs font-semibold text-slate-700 cursor-pointer" title="Font Size">
                    <option value="">Size...</option>
                    <option value="2">Small</option>
                    <option value="3">Normal</option>
                    <option value="4">Medium</option>
                    <option value="5">Large</option>
                </select>

                <select onmousedown="pycSaveSelection()" onchange="pycApplyColor(this)" class="rounded-lg border border-slate-200 bg-white px-2 py-1 text-xs font-semibold text-slate-700 cursor-pointer" title="Text Color">
                    <option value="">Color...</option>
                    <option value="#0f172a">Black / Slate</option>
                    <option value="#0F2D59">CYC Navy</option>
                    <option value="#B45309">CYC Gold</option>
                    <option value="#047857">Emerald</option>
                    <option value="#BE123C">Crimson</option>
                </select>
                <span class="h-5 w-px bg-slate-300 mx-0.5"></span>

                <button type="button" onmousedown="event.preventDefault()" onclick="pycExec('justifyLeft')" class="px-2 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 cursor-pointer" title="Align Left">Left</button>
                <button type="button" onmousedown="event.preventDefault()" onclick="pycExec('justifyCenter')" class="px-2 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 cursor-pointer" title="Align Center">Center</button>
                <button type="button" onmousedown="event.preventDefault()" onclick="pycExec('justifyRight')" class="px-2 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 cursor-pointer" title="Align Right">Right</button>
                <button type="button" onmousedown="event.preventDefault()" onclick="pycExec('justifyFull')" class="px-2 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 cursor-pointer" title="Justify">Justify</button>
                <span class="h-5 w-px bg-slate-300 mx-0.5"></span>

                <button type="button" onmousedown="event.preventDefault()" onclick="pycExec('insertUnorderedList')" class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 cursor-pointer" title="Bullet List">&bull; List</button>
                <button type="button" onmousedown="event.preventDefault()" onclick="pycExec('insertOrderedList')" class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 cursor-pointer" title="Numbered List">1. List</button>
                <button type="button" onmousedown="event.preventDefault()" onclick="pycExec('indent')" class="px-2 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 cursor-pointer" title="Indent">&rarr;I</button>
                <button type="button" onmousedown="event.preventDefault()" onclick="pycExec('outdent')" class="px-2 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 cursor-pointer" title="Outdent">&larr;I</button>
                <span class="h-5 w-px bg-slate-300 mx-0.5"></span>

                <button type="button" onmousedown="event.preventDefault()" onclick="pycInsertTable()" class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 cursor-pointer" title="Insert 3x3 Table">Table</button>
                <button type="button" onmousedown="event.preventDefault()" onclick="pycExec('insertHorizontalRule')" class="px-2.5 py-1 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 cursor-pointer" title="Horizontal Divider">Divider</button>
                <button type="button" onmousedown="event.preventDefault()" onclick="pycExec('removeFormat')" class="px-2.5 py-1 rounded-lg border border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100 cursor-pointer" title="Clear Formatting">Clear</button>
                <span class="h-5 w-px bg-slate-300 mx-0.5"></span>

                <button type="button" onmousedown="event.preventDefault()" onclick="pycInsertMinutesTemplate()" class="px-2.5 py-1 rounded-lg border border-sky-200 bg-sky-50 text-[#0F2D59] font-bold hover:bg-sky-100 cursor-pointer">Minutes Outline</button>
                <button type="button" onmousedown="event.preventDefault()" onclick="pycInsertLetterTemplate()" class="px-2.5 py-1 rounded-lg border border-amber-200 bg-amber-50 text-amber-900 font-bold hover:bg-amber-100 cursor-pointer">Letter Outline</button>
            </div>

            <div class="p-6 bg-white">
                <div id="pycRichEditor"
                     contenteditable="true"
                     class="min-h-[360px] rounded-2xl border border-slate-200 p-5 text-sm text-slate-800 leading-relaxed focus:outline-none focus:ring-2 focus:ring-[#1E549F]">{!! old('body_html', $document?->body_html ?? '<p>Begin typing your official minutes or letter here...</p>') !!}</div>
                <div class="mt-2 flex items-center justify-between text-[11px] text-slate-400">
                    <span>Tip: Select text first to apply bold, headings, colors, or lists.</span>
                    <span id="pycWordCount">0 words &bull; 0 chars</span>
                </div>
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
        let pycSavedRange = null;

        window.pycSaveSelection = function () {
            const sel = window.getSelection();
            const ed = document.getElementById('pycRichEditor');
            if (sel && sel.rangeCount > 0 && ed && ed.contains(sel.anchorNode)) {
                pycSavedRange = sel.getRangeAt(0).cloneRange();
            }
        };

        window.pycRestoreSelection = function () {
            const ed = document.getElementById('pycRichEditor');
            if (ed) ed.focus();
            if (pycSavedRange) {
                const sel = window.getSelection();
                if (sel) {
                    sel.removeAllRanges();
                    sel.addRange(pycSavedRange);
                }
            }
        };

        window.pycExec = function (cmd, val) {
            window.pycRestoreSelection();
            try {
                document.execCommand('styleWithCSS', false, false);
            } catch (e) {}
            document.execCommand(cmd, false, val ?? null);
            window.pycSaveSelection();
            window.pycSyncEditor();
        };

        window.pycApplyBlock = function (selectEl) {
            const tag = selectEl.value;
            if (!tag) return;
            window.pycExec('formatBlock', '<' + tag + '>');
            selectEl.value = '';
        };

        window.pycApplyFontSize = function (selectEl) {
            const size = selectEl.value;
            if (!size) return;
            window.pycExec('fontSize', size);
            selectEl.value = '';
        };

        window.pycApplyColor = function (selectEl) {
            const color = selectEl.value;
            if (!color) return;
            window.pycExec('foreColor', color);
            selectEl.value = '';
        };

        window.pycInsertTable = function () {
            const html = '<table><thead><tr><th>Item / Agenda</th><th>Person Responsible</th><th>Status / Action</th></tr></thead>'
                + '<tbody><tr><td>&nbsp;</td><td>&nbsp;</td><td>&nbsp;</td></tr>'
                + '<tr><td>&nbsp;</td><td>&nbsp;</td><td>&nbsp;</td></tr></tbody></table><p><br></p>';
            window.pycExec('insertHTML', html);
        };

        window.pycSyncEditor = function () {
            const ed = document.getElementById('pycRichEditor');
            const ta = document.getElementById('pycBodyHtmlInput');
            const wc = document.getElementById('pycWordCount');
            if (ed && ta) {
                ta.value = ed.innerHTML.trim();
            }
            if (ed && wc) {
                const text = (ed.innerText || '').trim();
                const words = text ? text.split(/\s+/).length : 0;
                wc.textContent = words + ' word' + (words === 1 ? '' : 's') + ' • ' + text.length + ' chars';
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
                + '<h3>4. Action Tracker</h3><table><thead><tr><th>Action Item</th><th>Owner</th><th>Due Date</th></tr></thead><tbody><tr><td>&nbsp;</td><td>&nbsp;</td><td>&nbsp;</td></tr></tbody></table>'
                + '<h3>5. Closing Prayer &amp; Adjournment</h3><p>Closing prayer and adjournment at...</p>';
            window.pycSyncEditor();
        };

        window.pycInsertLetterTemplate = function () {
            const ed = document.getElementById('pycRichEditor');
            if (!ed) return;
            ed.innerHTML = '<p>Dear Rev. Father / Brothers and Sisters in Christ,</p>'
                + '<h3>RE: OFFICIAL COMMUNICATION FROM ST. CECILIA CYC</h3>'
                + '<p>Greetings in the name of our Lord Jesus Christ...</p>'
                + '<p>We write to formally inform you that...</p>'
                + '<ul><li>Key Point 1</li><li>Key Point 2</li></ul>'
                + '<p>Thank you for your continued support and prayers.</p>'
                + '<p>Yours in Christ,</p>';
            window.pycSyncEditor();
        };

        document.addEventListener('DOMContentLoaded', function () {
            const ed = document.getElementById('pycRichEditor');
            if (ed) {
                ['keyup', 'mouseup', 'input', 'blur'].forEach(evt => {
                    ed.addEventListener(evt, function () {
                        window.pycSaveSelection();
                        window.pycSyncEditor();
                    });
                });
                window.pycSyncEditor();
            }
            document.getElementById('pycSecretariatForm')?.addEventListener('submit', window.pycSyncEditor);
        });
    </script>
@endcomponent
