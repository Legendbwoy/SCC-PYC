@php
    $canAddFaq = auth()->check() && auth()->user()->isExecutiveOfficer();
@endphp

<!-- Floating Faith Guide Launcher -->
<button type="button"
        id="pycFaithGuideToggle"
        onclick="window.pycToggleFaithGuide()"
        class="fixed bottom-[4.75rem] right-3 lg:bottom-6 lg:right-6 z-40 inline-flex items-center gap-1.5 sm:gap-2 rounded-full bg-[#0B2545] hover:bg-[#16407B] text-white border-2 border-[#F5C542] px-3 py-2 sm:px-4 sm:py-2.5 text-[11px] sm:text-xs font-extrabold shadow-xl cursor-pointer transition hover:scale-[1.03]"
        aria-label="Open Catholic Faith & Apologetics Guide">
    <svg class="h-4 w-4 text-[#F5C542] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
        <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 9.75a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375m-13.5 3.01c0 1.6 1.123 2.994 2.707 3.227 1.087.16 2.185.283 3.293.369V21l4.184-4.183a1.14 1.14 0 0 1 .778-.332 48.294 48.294 0 0 0 5.83-.498c1.585-.233 2.708-1.626 2.708-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0 0 12 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018Z"/>
    </svg>
    <span class="hidden sm:inline">Ask Faith Guide</span>
    <span class="sm:hidden">Faith Guide</span>
</button>

<!-- Faith Guide Drawer -->
<div id="pycFaithGuideDrawer"
     class="hidden flex-col fixed bottom-16 right-3 sm:bottom-20 sm:right-6 z-50 w-[calc(100vw-1.5rem)] sm:w-[420px] max-h-[82vh] bg-white rounded-3xl shadow-2xl border border-slate-200 overflow-hidden">
    <!-- Header -->
    <div id="pycFaithGuideHeader" class="bg-[#0B2545] text-white px-5 py-3.5 border-b-2 border-[#F5C542] flex items-center justify-between gap-2 shrink-0 cursor-move select-none touch-none">
        <div>
            <p class="text-[10px] font-extrabold uppercase tracking-wider text-[#F5C542]">Catholic Apologetics &amp; Revival</p>
            <h3 class="text-sm font-extrabold">CYC Faith Guide</h3>
        </div>
        <div class="flex items-center gap-1.5">
            <button type="button" id="pycFgTabChat" onclick="window.pycSwitchFgMode('chat')"
                    class="px-2.5 py-1 rounded-lg bg-[#F5C542] text-[#0B2545] text-[10px] font-extrabold cursor-pointer">Chat</button>
            <button type="button" id="pycFgTabBrowse" onclick="window.pycSwitchFgMode('browse')"
                    class="px-2.5 py-1 rounded-lg bg-white/10 text-sky-100 text-[10px] font-extrabold cursor-pointer hover:bg-white/20">FAQs</button>
            <button type="button" onclick="window.pycToggleFaithGuide(false)"
                    class="ml-1 text-sky-200 hover:text-white text-lg leading-none px-1 cursor-pointer" aria-label="Close">&times;</button>
        </div>
    </div>

    <!-- Chat Mode -->
    <div id="pycFgModeChat" class="flex-1 flex flex-col min-h-0">
        <div id="pycFgMessages" class="flex-1 overflow-y-auto p-4 space-y-3 text-xs bg-[#FAF8F3]/60">
            <div class="rounded-2xl bg-white border border-slate-200 p-3.5 space-y-2 shadow-2xs">
                <p class="font-extrabold text-[#0B2545]">Peace be with you!</p>
                <p class="text-slate-600 leading-relaxed">
                    Ask any question about Catholic faith &amp; common criticisms (Mary, Confession, Eucharist, Saints, 73-Book Bible, Purgatory) or spiritual encouragement &amp; revival.
                </p>
            </div>
        </div>

        <!-- Quick Topic Chips -->
        <div class="px-3.5 py-2 border-t border-slate-100 bg-white flex flex-wrap gap-1.5 shrink-0">
            @foreach([
                'Do Catholics worship Mary?',
                'Why confess to a priest?',
                'Why 73 books in the Bible?',
                'Is the Eucharist really Jesus?',
                'I feel spiritually dry',
                'How to overcome temptation?',
            ] as $chip)
                <button type="button" onclick="window.pycAskFaithGuide(@js($chip))"
                        class="px-2.5 py-1 rounded-full bg-sky-50 border border-sky-200 text-[10px] font-bold text-[#0F2D59] hover:bg-sky-100 cursor-pointer transition">
                    {{ $chip }}
                </button>
            @endforeach
        </div>

        <!-- Input -->
        <form method="POST" data-no-auto-filter data-no-loading onsubmit="window.pycSubmitFaithGuide(event)" class="p-3 border-t border-slate-100 bg-white flex items-center gap-2 shrink-0">
            <input type="text" id="pycFgInput" maxlength="400" placeholder="Ask a faith or apologetics question..."
                   class="pyc-input py-2 text-xs flex-1 bg-slate-50">
            <button type="submit" class="btn-pyc-primary py-2 px-4 text-xs shrink-0">Ask</button>
        </form>
    </div>

    <!-- Browse FAQs Mode -->
    <div id="pycFgModeBrowse" class="hidden flex-1 overflow-y-auto p-4 space-y-3 text-xs bg-[#FAF8F3]/60">
        <input type="search" id="pycFgBrowseSearch" oninput="window.pycFilterFgFaqs(this.value)"
               placeholder="Filter FAQs by keyword (e.g. Mary, Pope, dry)..." class="pyc-input py-1.5 text-xs bg-white">
        <div id="pycFgFaqList" class="space-y-2"></div>

        @if($canAddFaq)
            <details class="rounded-2xl border border-slate-200 bg-white p-3 space-y-2">
                <summary class="cursor-pointer font-extrabold text-[#1E549F] hover:underline">+ Add Church / Youth Faith FAQ</summary>
                <form method="POST" data-no-auto-filter data-no-loading onsubmit="window.pycStoreFgFaq(event)" class="space-y-2 pt-2">
                    <select id="pycFgNewCat" class="pyc-input py-1.5 text-xs bg-white">
                        <option value="Catholic Apologetics">Catholic Apologetics</option>
                        <option value="Faith Revival">Faith Revival</option>
                        <option value="Church & Youth Faith">Church &amp; Youth Faith</option>
                    </select>
                    <input type="text" id="pycFgNewQ" required placeholder="Question *" class="pyc-input py-1.5 text-xs">
                    <textarea id="pycFgNewA" rows="3" required placeholder="Answer grounded in Scripture / Catechism *" class="pyc-input py-1.5 text-xs"></textarea>
                    <input type="text" id="pycFgNewScripture" placeholder="Scripture references (optional)" class="pyc-input py-1.5 text-xs">
                    <input type="text" id="pycFgNewCcc" placeholder="Catechism (e.g. CCC 1373)" class="pyc-input py-1.5 text-xs">
                    <input type="text" id="pycFgNewKeywords" placeholder="Keywords comma-separated (optional)" class="pyc-input py-1.5 text-xs">
                    <button type="submit" class="btn-pyc-primary w-full py-1.5 text-xs">Save FAQ</button>
                </form>
            </details>
        @endif
    </div>
</div>

<script>
    (function () {
        const ASK_URL = @json(route('faith-guide.ask'));
        const FAQS_URL = @json(route('faith-guide.faqs'));
        const STORE_URL = @json(route('faith-guide.store'));
        const CSRF = @json(csrf_token());
        let cachedFaqs = null;
        let suppressNextToggleClick = false;

        function makeDraggable(handleEl, targetEl, options = {}) {
            if (!handleEl || !targetEl) return;
            let dragging = false, moved = false, startX = 0, startY = 0, origLeft = 0, origTop = 0;

            handleEl.addEventListener('pointerdown', function (e) {
                if (options.ignoreSelector && e.target instanceof Element && e.target.closest(options.ignoreSelector)) {
                    return;
                }
                if (e.button !== undefined && e.button !== 0 && e.pointerType === 'mouse') return;

                const rect = targetEl.getBoundingClientRect();
                dragging = true;
                moved = false;
                startX = e.clientX;
                startY = e.clientY;
                origLeft = rect.left;
                origTop = rect.top;

                if (handleEl.setPointerCapture) {
                    try { handleEl.setPointerCapture(e.pointerId); } catch (_) {}
                }
            });

            window.addEventListener('pointermove', function (e) {
                if (!dragging) return;
                const dx = e.clientX - startX;
                const dy = e.clientY - startY;
                if (Math.abs(dx) > 4 || Math.abs(dy) > 4) {
                    moved = true;
                }
                if (!moved) return;

                const maxLeft = Math.max(8, window.innerWidth - targetEl.offsetWidth - 8);
                const maxTop = Math.max(8, window.innerHeight - targetEl.offsetHeight - 8);
                const nextLeft = Math.max(8, Math.min(maxLeft, origLeft + dx));
                const nextTop = Math.max(8, Math.min(maxTop, origTop + dy));

                targetEl.style.left = nextLeft + 'px';
                targetEl.style.top = nextTop + 'px';
                targetEl.style.right = 'auto';
                targetEl.style.bottom = 'auto';
            });

            window.addEventListener('pointerup', function () {
                if (!dragging) return;
                dragging = false;
                if (moved && options.onMoved) {
                    options.onMoved();
                }
            });
        }

        const toggleBtn = document.getElementById('pycFaithGuideToggle');
        const drawerEl = document.getElementById('pycFaithGuideDrawer');
        const headerEl = document.getElementById('pycFaithGuideHeader');

        makeDraggable(toggleBtn, toggleBtn, {
            onMoved: function () {
                suppressNextToggleClick = true;
                setTimeout(() => { suppressNextToggleClick = false; }, 120);
            },
        });

        makeDraggable(headerEl, drawerEl, {
            ignoreSelector: 'button',
        });

        function esc(str) {
            return String(str || '').replace(/[&<>"']/g, s => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[s]));
        }

        window.pycToggleFaithGuide = function (force) {
            if (suppressNextToggleClick && typeof force !== 'boolean') return;
            const drawer = document.getElementById('pycFaithGuideDrawer');
            if (!drawer) return;
            const show = typeof force === 'boolean' ? force : drawer.classList.contains('hidden');
            drawer.classList.toggle('hidden', !show);
            drawer.classList.toggle('flex', show);
            if (show) {
                document.getElementById('pycFgInput')?.focus();
            }
        };

        window.pycSwitchFgMode = function (mode) {
            const chatEl = document.getElementById('pycFgModeChat');
            const browseEl = document.getElementById('pycFgModeBrowse');
            const bChat = document.getElementById('pycFgTabChat');
            const bBrowse = document.getElementById('pycFgTabBrowse');
            if (mode === 'browse') {
                chatEl?.classList.add('hidden');
                chatEl?.classList.remove('flex');
                browseEl?.classList.remove('hidden');
                if (bChat) bChat.className = 'px-2.5 py-1 rounded-lg bg-white/10 text-sky-100 text-[10px] font-extrabold cursor-pointer';
                if (bBrowse) bBrowse.className = 'px-2.5 py-1 rounded-lg bg-[#F5C542] text-[#0B2545] text-[10px] font-extrabold cursor-pointer';
                loadFgFaqs();
            } else {
                browseEl?.classList.add('hidden');
                chatEl?.classList.remove('hidden');
                chatEl?.classList.add('flex');
                if (bChat) bChat.className = 'px-2.5 py-1 rounded-lg bg-[#F5C542] text-[#0B2545] text-[10px] font-extrabold cursor-pointer';
                if (bBrowse) bBrowse.className = 'px-2.5 py-1 rounded-lg bg-white/10 text-sky-100 text-[10px] font-extrabold cursor-pointer';
            }
        };

        async function loadFgFaqs() {
            if (cachedFaqs) {
                renderFgFaqList(cachedFaqs);
                return;
            }
            try {
                const res = await fetch(FAQS_URL);
                if (!res.ok) return;
                const data = await res.json();
                cachedFaqs = data.faqs || [];
                renderFgFaqList(cachedFaqs);
            } catch (_) {}
        }

        function renderFgFaqList(list) {
            const wrap = document.getElementById('pycFgFaqList');
            if (!wrap) return;
            wrap.innerHTML = '';
            list.forEach((item) => {
                const card = document.createElement('button');
                card.type = 'button';
                card.className = 'w-full text-left rounded-xl border border-slate-200 bg-white hover:border-[#1E549F] p-3 space-y-1 cursor-pointer transition';
                card.innerHTML = `<span class="text-[10px] font-extrabold uppercase tracking-wider text-[#1E549F]">${esc(item.category)}</span><p class="font-bold text-[#0B2545]">${esc(item.question)}</p>`;
                card.onclick = () => {
                    window.pycSwitchFgMode('chat');
                    window.pycAskFaithGuide(item.question);
                };
                wrap.appendChild(card);
            });
        }

        window.pycFilterFgFaqs = function (term) {
            if (!cachedFaqs) return;
            const q = (term || '').trim().toLowerCase();
            const filtered = q === ''
                ? cachedFaqs
                : cachedFaqs.filter(f => (f.question + ' ' + f.answer + ' ' + (f.keywords || []).join(' ')).toLowerCase().includes(q));
            renderFgFaqList(filtered);
        };

        window.pycSubmitFaithGuide = function (e) {
            if (e) {
                e.preventDefault();
                e.stopPropagation();
            }
            const input = document.getElementById('pycFgInput');
            const q = input?.value?.trim();
            if (!q) return;
            input.value = '';
            window.pycAskFaithGuide(q);
        };

        window.pycAskFaithGuide = async function (question) {
            const wrap = document.getElementById('pycFgMessages');
            if (!wrap) return;

            const userBubble = document.createElement('div');
            userBubble.className = 'ml-auto max-w-[85%] rounded-2xl bg-[#0F2D59] text-white px-3.5 py-2.5 font-semibold';
            userBubble.textContent = question;
            wrap.appendChild(userBubble);

            const thinking = document.createElement('div');
            thinking.className = 'rounded-2xl bg-white border border-slate-200 px-3.5 py-2.5 text-slate-400 italic';
            thinking.textContent = 'Searching Scripture & Catechism...';
            wrap.appendChild(thinking);
            wrap.scrollTop = wrap.scrollHeight;

            try {
                const res = await fetch(ASK_URL, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF },
                    body: JSON.stringify({ question }),
                });
                const data = await res.json();
                thinking.remove();

                const bot = document.createElement('div');
                bot.className = 'rounded-2xl bg-white border border-slate-200 p-3.5 space-y-2 shadow-2xs';
                let refsHtml = '';
                if (data.scripture) {
                    refsHtml += `<span class="inline-block px-2 py-0.5 rounded-full bg-amber-50 border border-amber-200 text-[10px] font-bold text-amber-900">Scripture: ${esc(data.scripture)}</span> `;
                }
                if (data.ccc) {
                    refsHtml += `<span class="inline-block px-2 py-0.5 rounded-full bg-sky-50 border border-sky-200 text-[10px] font-bold text-[#0F2D59]">${esc(data.ccc)}</span>`;
                }

                let relHtml = '';
                if (Array.isArray(data.related) && data.related.length > 0) {
                    relHtml = '<div class="pt-2 border-t border-slate-100 space-y-1"><p class="text-[10px] font-bold text-slate-400 uppercase">Related Topics</p><div class="flex flex-wrap gap-1">';
                    data.related.forEach((r) => {
                        relHtml += `<button type="button" onclick="window.pycAskFaithGuide(${JSON.stringify(r.question).replace(/"/g, '&quot;')})" class="text-left px-2 py-0.5 rounded-lg bg-slate-100 hover:bg-sky-100 text-[10px] font-semibold text-slate-700 cursor-pointer">${esc(r.question)}</button>`;
                    });
                    relHtml += '</div></div>';
                }

                bot.innerHTML = `<p class="text-[10px] font-extrabold uppercase tracking-wider text-[#1E549F]">${esc(data.category || 'Faith Guide')}</p><p class="font-extrabold text-[#0B2545]">${esc(data.title || '')}</p><p class="text-slate-700 leading-relaxed">${esc(data.answer || '')}</p>${refsHtml ? `<div class="pt-1 flex flex-wrap gap-1">${refsHtml}</div>` : ''}${relHtml}`;
                wrap.appendChild(bot);
            } catch (_) {
                thinking.textContent = 'Unable to reach Faith Guide right now. Please try again.';
            }
            wrap.scrollTop = wrap.scrollHeight;
        };

        window.pycStoreFgFaq = async function (e) {
            e.preventDefault();
            try {
                const res = await fetch(STORE_URL, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF },
                    body: JSON.stringify({
                        category: document.getElementById('pycFgNewCat')?.value || 'Church & Youth Faith',
                        question: document.getElementById('pycFgNewQ')?.value || '',
                        answer: document.getElementById('pycFgNewA')?.value || '',
                        scripture: document.getElementById('pycFgNewScripture')?.value || '',
                        ccc: document.getElementById('pycFgNewCcc')?.value || '',
                        keywords_csv: document.getElementById('pycFgNewKeywords')?.value || '',
                    }),
                });
                if (!res.ok) return;
                const data = await res.json();
                cachedFaqs = data.faqs || null;
                e.target.reset();
                loadFgFaqs();
                if (window.pycToast) window.pycToast('success', 'Saved new FAQ to CYC Faith Guide.');
            } catch (_) {}
        };
    })();
</script>
