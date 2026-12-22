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
                #pycRichEditor b, #pycRichEditor strong { font-weight: 800 !important; }
                #pycRichEditor i, #pycRichEditor em { font-style: italic !important; }
                #pycRichEditor u { text-decoration: underline !important; }
                #pycRichEditor s, #pycRichEditor strike { text-decoration: line-through !important; }
                #pycRichEditor ul { list-style-type: disc; padding-left: 1.5rem; margin: 0.5rem 0; }
                #pycRichEditor ol { list-style-type: decimal; padding-left: 1.5rem; margin: 0.5rem 0; }
                #pycRichEditor li { margin: 0.2rem 0; }
                #pycRichEditor blockquote { border-left: 4px solid #D99B16; padding-left: 0.9rem; margin: 0.6rem 0; color: #475569; font-style: italic; background: #fffbeb; padding-top: 0.35rem; padding-bottom: 0.35rem; border-radius: 0 0.5rem 0.5rem 0; }
                #pycRichEditor hr { border: 0; border-top: 1px solid #cbd5e1; margin: 0.85rem 0; }
                #pycRichEditor table { width: 100%; border-collapse: collapse; margin: 0.75rem 0; font-size: 0.85rem; }
                #pycRichEditor th, #pycRichEditor td { border: 1px solid #cbd5e1; padding: 0.45rem 0.65rem; text-align: left; }
                #pycRichEditor th { background: #f1f5f9; font-weight: 700; color: #0F2D59; }
                .pyc-rt-btn { display: inline-flex; align-items: center; justify-content: center; gap: 0.25rem; height: 28px; min-width: 28px; padding: 0 0.45rem; border-radius: 0.5rem; border: 1px solid #e2e8f0; background: #ffffff; color: #334155; cursor: pointer; transition: all .12s; }
                .pyc-rt-btn:hover { background: #f1f5f9; color: #0F2D59; }
                .pyc-rt-btn.is-active { background: #0F2D59; color: #F5C542; border-color: #0F2D59; }
            </style>

            <!-- Rich Text Toolbar (mousedown preventDefault preserves editor selection) -->
            <div id="pycRichToolbar" class="bg-slate-50 border-b border-slate-200 px-3.5 py-2.5 flex flex-wrap items-center gap-1 text-xs">
                <button type="button" onmousedown="event.preventDefault()" onclick="pycExec('undo')" class="pyc-rt-btn" title="Undo (Ctrl+Z)">
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 15 3 9m0 0 6-6M3 9h12a6 6 0 0 1 0 12h-3"/></svg>
                </button>
                <button type="button" onmousedown="event.preventDefault()" onclick="pycExec('redo')" class="pyc-rt-btn" title="Redo (Ctrl+Y)">
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m15 15 6-6m0 0-6-6m6 6H9a6 6 0 0 0 0 12h3"/></svg>
                </button>
                <span class="h-5 w-px bg-slate-300 mx-0.5"></span>

                <button type="button" data-cmd="bold" onmousedown="event.preventDefault()" onclick="pycExec('bold')" class="pyc-rt-btn font-extrabold" title="Bold (Ctrl+B)">B</button>
                <button type="button" data-cmd="italic" onmousedown="event.preventDefault()" onclick="pycExec('italic')" class="pyc-rt-btn italic font-serif" title="Italic (Ctrl+I)">I</button>
                <button type="button" data-cmd="underline" onmousedown="event.preventDefault()" onclick="pycExec('underline')" class="pyc-rt-btn underline" title="Underline (Ctrl+U)">U</button>
                <button type="button" data-cmd="strikeThrough" onmousedown="event.preventDefault()" onclick="pycExec('strikeThrough')" class="pyc-rt-btn line-through" title="Strikethrough">S</button>
                <span class="h-5 w-px bg-slate-300 mx-0.5"></span>

                <select onmousedown="pycSaveSelection()" onchange="pycApplyBlock(this)" class="h-7 rounded-lg border border-slate-200 bg-white px-2 text-xs font-semibold text-slate-700 cursor-pointer" title="Text Style">
                    <option value="">Format...</option>
                    <option value="P">Normal Text</option>
                    <option value="H1">Title (H1)</option>
                    <option value="H2">Section (H2)</option>
                    <option value="H3">Sub-section (H3)</option>
                    <option value="BLOCKQUOTE">Quote / Resolution</option>
                </select>

                <select onmousedown="pycSaveSelection()" onchange="pycApplyFontSize(this)" class="h-7 rounded-lg border border-slate-200 bg-white px-2 text-xs font-semibold text-slate-700 cursor-pointer" title="Font Size">
                    <option value="">Size...</option>
                    <option value="2">Small</option>
                    <option value="3">Normal</option>
                    <option value="4">Medium</option>
                    <option value="5">Large</option>
                </select>

                <select onmousedown="pycSaveSelection()" onchange="pycApplyColor(this)" class="h-7 rounded-lg border border-slate-200 bg-white px-2 text-xs font-semibold text-slate-700 cursor-pointer" title="Text Color">
                    <option value="">Color...</option>
                    <option value="#0f172a">Black / Slate</option>
                    <option value="#0F2D59">CYC Navy</option>
                    <option value="#B45309">CYC Gold</option>
                    <option value="#047857">Emerald</option>
                    <option value="#BE123C">Crimson</option>
                </select>
                <span class="h-5 w-px bg-slate-300 mx-0.5"></span>

                <button type="button" data-cmd="justifyLeft" onmousedown="event.preventDefault()" onclick="pycExec('justifyLeft')" class="pyc-rt-btn" title="Align Left">
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" d="M3.75 6.75h16.5M3.75 12h10.5m-10.5 5.25h16.5"/></svg>
                </button>
                <button type="button" data-cmd="justifyCenter" onmousedown="event.preventDefault()" onclick="pycExec('justifyCenter')" class="pyc-rt-btn" title="Align Center">
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" d="M3.75 6.75h16.5M6.75 12h10.5M3.75 17.25h16.5"/></svg>
                </button>
                <button type="button" data-cmd="justifyRight" onmousedown="event.preventDefault()" onclick="pycExec('justifyRight')" class="pyc-rt-btn" title="Align Right">
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" d="M3.75 6.75h16.5M9.75 12h10.5M3.75 17.25h16.5"/></svg>
                </button>
                <button type="button" data-cmd="justifyFull" onmousedown="event.preventDefault()" onclick="pycExec('justifyFull')" class="pyc-rt-btn" title="Justify">
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" d="M3.75 6.75h16.5M3.75 12h16.5M3.75 17.25h16.5"/></svg>
                </button>
                <span class="h-5 w-px bg-slate-300 mx-0.5"></span>

                <button type="button" data-cmd="insertUnorderedList" onmousedown="event.preventDefault()" onclick="pycExec('insertUnorderedList')" class="pyc-rt-btn" title="Bullet List">
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" d="M8.25 6.75h12M8.25 12h12m-12 5.25h12M3.75 6.75h.007v.008H3.75V6.75Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0ZM3.75 12h.007v.008H3.75V12Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm-.375 5.25h.007v.008H3.75v-.008Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z"/></svg>
                </button>
                <button type="button" data-cmd="insertOrderedList" onmousedown="event.preventDefault()" onclick="pycExec('insertOrderedList')" class="pyc-rt-btn font-mono text-[11px] font-bold" title="Numbered List">1.</button>
                <button type="button" onmousedown="event.preventDefault()" onclick="pycExec('indent')" class="pyc-rt-btn" title="Increase Indent">&rarr;&#8677;</button>
                <button type="button" onmousedown="event.preventDefault()" onclick="pycExec('outdent')" class="pyc-rt-btn" title="Decrease Indent">&#8676;&larr;</button>
                <span class="h-5 w-px bg-slate-300 mx-0.5"></span>

                <button type="button" onmousedown="event.preventDefault()" onclick="pycInsertTable()" class="pyc-rt-btn font-semibold" title="Insert 3x3 Table">
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3.375 19.5h17.25m-17.25 0a1.125 1.125 0 0 1-1.125-1.125M3.375 19.5h7.5c.621 0 1.125-.504 1.125-1.125m-9.75 0V5.625m0 12.75v-1.5c0-.621.504-1.125 1.125-1.125m18.375 2.625V5.625m0 12.75c0 .621-.504 1.125-1.125 1.125m1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125m0 3.75h-7.5A1.125 1.125 0 0 1 12 18.375m9.75-12.75c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125m19.5 0v1.5c0 .621-.504 1.125-1.125 1.125M2.25 5.625v1.5c0 .621.504 1.125 1.125 1.125m0 0h17.25"/></svg>
                    <span>Table</span>
                </button>
                <button type="button" onmousedown="event.preventDefault()" onclick="pycTableAddRow()" class="pyc-rt-btn text-[11px] font-bold" title="Add Row Below">+Row</button>
                <button type="button" onmousedown="event.preventDefault()" onclick="pycTableRemoveRow()" class="pyc-rt-btn text-[11px] font-bold" title="Remove Current Row">-Row</button>
                <button type="button" onmousedown="event.preventDefault()" onclick="pycTableAddCol()" class="pyc-rt-btn text-[11px] font-bold" title="Add Column">+Col</button>
                <button type="button" onmousedown="event.preventDefault()" onclick="pycTableRemoveCol()" class="pyc-rt-btn text-[11px] font-bold" title="Remove Current Column">-Col</button>
                <button type="button" onmousedown="event.preventDefault()" onclick="pycExec('insertHorizontalRule')" class="pyc-rt-btn text-[11px] font-bold" title="Horizontal Divider">&mdash;</button>
                <button type="button" onmousedown="event.preventDefault()" onclick="pycExec('removeFormat')" class="pyc-rt-btn text-rose-700 border-rose-200 bg-rose-50 hover:bg-rose-100 text-[11px] font-bold" title="Clear Formatting">Tx</button>
                <span class="h-5 w-px bg-slate-300 mx-0.5"></span>

                <button type="button" onmousedown="event.preventDefault()" onclick="pycInsertMinutesTemplate()" class="pyc-rt-btn border-sky-200 bg-sky-50 text-[#0F2D59] font-bold text-[11px]">Minutes Outline</button>
                <button type="button" onmousedown="event.preventDefault()" onclick="pycInsertLetterTemplate()" class="pyc-rt-btn border-amber-200 bg-amber-50 text-amber-900 font-bold text-[11px]">Letter Outline</button>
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

        window.pycFindActiveTableCell = function () {
            window.pycRestoreSelection();
            const sel = window.getSelection();
            const ed = document.getElementById('pycRichEditor');
            if (!ed) return { table: null, row: null, cell: null };

            let node = sel && sel.rangeCount > 0 ? sel.getRangeAt(0).startContainer : null;
            let cell = null;
            let row = null;
            let table = null;

            while (node && node !== ed) {
                if (!cell && (node.nodeName === 'TD' || node.nodeName === 'TH')) cell = node;
                if (!row && node.nodeName === 'TR') row = node;
                if (!table && node.nodeName === 'TABLE') {
                    table = node;
                    break;
                }
                node = node.parentNode;
            }

            if (!table) {
                const tables = ed.querySelectorAll('table');
                table = tables.length ? tables[tables.length - 1] : null;
            }

            return { table, row, cell };
        };

        window.pycTableAddRow = function () {
            const { table, row } = window.pycFindActiveTableCell();
            if (!table) return;
            const refRow = row || table.rows[table.rows.length - 1];
            if (!refRow) return;
            const colCount = Math.max(1, refRow.cells.length);
            const newRow = document.createElement('tr');
            for (let i = 0; i < colCount; i++) {
                const td = document.createElement('td');
                td.innerHTML = '&nbsp;';
                newRow.appendChild(td);
            }
            if (row && row.parentNode && row.parentNode.nodeName !== 'THEAD') {
                row.parentNode.insertBefore(newRow, row.nextSibling);
            } else {
                const tbody = table.querySelector('tbody') || table;
                tbody.appendChild(newRow);
            }
            window.pycSyncEditor();
        };

        window.pycTableRemoveRow = function () {
            const { table, row } = window.pycFindActiveTableCell();
            if (!table || table.rows.length <= 1) return;
            const targetRow = (row && row.parentNode?.nodeName !== 'THEAD')
                ? row
                : table.rows[table.rows.length - 1];
            if (targetRow && table.rows.length > 1) {
                targetRow.remove();
                window.pycSyncEditor();
            }
        };

        window.pycTableAddCol = function () {
            const { table, cell } = window.pycFindActiveTableCell();
            if (!table) return;
            const insertIdx = cell ? cell.cellIndex + 1 : -1;
            Array.from(table.rows).forEach((r) => {
                const isHeader = r.parentNode && r.parentNode.nodeName === 'THEAD';
                const el = document.createElement(isHeader ? 'th' : 'td');
                el.innerHTML = isHeader ? 'Column' : '&nbsp;';
                if (insertIdx >= 0 && insertIdx < r.cells.length) {
                    r.insertBefore(el, r.cells[insertIdx]);
                } else {
                    r.appendChild(el);
                }
            });
            window.pycSyncEditor();
        };

        window.pycTableRemoveCol = function () {
            const { table, cell } = window.pycFindActiveTableCell();
            if (!table || !table.rows.length || table.rows[0].cells.length <= 1) return;
            const colIdx = cell ? cell.cellIndex : table.rows[0].cells.length - 1;
            Array.from(table.rows).forEach((r) => {
                if (r.cells.length > 1 && r.cells[colIdx]) {
                    r.cells[colIdx].remove();
                }
            });
            window.pycSyncEditor();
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

        window.pycUpdateToolbarState = function () {
            document.querySelectorAll('#pycRichToolbar [data-cmd]').forEach((btn) => {
                const cmd = btn.getAttribute('data-cmd');
                try {
                    btn.classList.toggle('is-active', document.queryCommandState(cmd));
                } catch (e) {}
            });
        };

        document.addEventListener('DOMContentLoaded', function () {
            const ed = document.getElementById('pycRichEditor');
            if (ed) {
                ['keyup', 'mouseup', 'input', 'blur', 'focus'].forEach(evt => {
                    ed.addEventListener(evt, function () {
                        window.pycSaveSelection();
                        window.pycSyncEditor();
                        window.pycUpdateToolbarState();
                    });
                });
                ed.addEventListener('keydown', function (e) {
                    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') {
                        e.preventDefault();
                        window.pycSyncEditor();
                        const draftBtn = document.querySelector('#pycSecretariatForm button[value="draft"]');
                        if (draftBtn) draftBtn.click();
                    }
                });
                window.pycSyncEditor();
            }
            document.getElementById('pycSecretariatForm')?.addEventListener('submit', window.pycSyncEditor);
        });
    </script>
@endcomponent
