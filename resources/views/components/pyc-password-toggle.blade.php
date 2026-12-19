<script>
    (function () {
        const EYE_OPEN = '<svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg>';
        const EYE_CLOSED = '<svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88"/></svg>';

        function enhancePasswordInputs(root) {
            (root || document).querySelectorAll('input[type="password"]').forEach(function (input) {
                if (input.dataset.pycPwEnhanced === '1' || input.hasAttribute('data-no-toggle') || input.classList.contains('pyc-otp-digit')) return;
                input.dataset.pycPwEnhanced = '1';

                const wrapper = document.createElement('div');
                wrapper.className = 'relative';
                if (input.classList.contains('w-52')) wrapper.classList.add('w-52');
                else wrapper.classList.add('w-full');

                if (input.classList.contains('mt-1')) {
                    wrapper.classList.add('mt-1');
                    input.classList.remove('mt-1');
                }

                input.parentNode.insertBefore(wrapper, input);
                wrapper.appendChild(input);
                input.classList.add('pr-10');

                const btn = document.createElement('button');
                btn.type = 'button';
                btn.tabIndex = -1;
                btn.setAttribute('aria-label', 'Show password');
                btn.setAttribute('title', 'Show / Hide password');
                btn.className = 'absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 hover:text-[#0F2D59] focus:outline-none cursor-pointer';
                btn.innerHTML = EYE_OPEN;

                btn.addEventListener('click', function () {
                    const show = input.type === 'password';
                    input.type = show ? 'text' : 'password';
                    btn.innerHTML = show ? EYE_CLOSED : EYE_OPEN;
                    btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
                });

                wrapper.appendChild(btn);

                const isNewPassword = (input.getAttribute('autocomplete') === 'new-password' && input.name === 'password')
                    || input.hasAttribute('data-pyc-password-checklist');

                if (isNewPassword) {
                    attachPasswordChecklist(wrapper, input);
                }

                if (input.name === 'password_confirmation') {
                    attachConfirmMatchIndicator(wrapper, input);
                }
            });
        }

        const RULES = [
            { key: 'len', label: 'At least 10 characters', test: function (v) { return v.length >= 10; } },
            { key: 'upper', label: 'Uppercase letter (A–Z)', test: function (v) { return /[A-Z]/.test(v); } },
            { key: 'lower', label: 'Lowercase letter (a–z)', test: function (v) { return /[a-z]/.test(v); } },
            { key: 'num', label: 'Number (0–9)', test: function (v) { return /\d/.test(v); } },
            { key: 'sym', label: 'Symbol (!@#$...)', test: function (v) { return /[^A-Za-z0-9\s]/.test(v); } },
        ];

        function attachPasswordChecklist(wrapper, input) {
            const box = document.createElement('div');
            box.className = 'mt-2 rounded-xl border border-slate-200 bg-slate-50/80 p-3 space-y-2 text-[11px]';

            const header = document.createElement('div');
            header.className = 'flex items-center justify-between gap-2';
            const title = document.createElement('span');
            title.className = 'font-bold text-slate-700';
            title.textContent = 'Password Security Checklist';
            const badge = document.createElement('span');
            badge.className = 'px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-200 text-slate-600';
            badge.textContent = '0 / 5 met';
            header.appendChild(title);
            header.appendChild(badge);
            box.appendChild(header);

            const barWrap = document.createElement('div');
            barWrap.className = 'grid grid-cols-5 gap-1';
            const bars = [];
            for (let i = 0; i < 5; i++) {
                const seg = document.createElement('div');
                seg.className = 'h-1 rounded-full bg-slate-200 transition-colors duration-200';
                bars.push(seg);
                barWrap.appendChild(seg);
            }
            box.appendChild(barWrap);

            const list = document.createElement('div');
            list.className = 'grid grid-cols-1 sm:grid-cols-2 gap-1.5 pt-0.5';
            const items = {};

            RULES.forEach(function (rule) {
                const row = document.createElement('div');
                row.className = 'flex items-center gap-1.5 text-slate-500 transition-colors';

                const icon = document.createElement('span');
                icon.className = 'inline-flex h-3.5 w-3.5 shrink-0 items-center justify-center rounded-full border border-slate-300 text-[9px] font-bold';
                icon.textContent = '';

                const text = document.createElement('span');
                text.textContent = rule.label;

                row.appendChild(icon);
                row.appendChild(text);
                list.appendChild(row);
                items[rule.key] = { row: row, icon: icon };
            });

            box.appendChild(list);
            wrapper.insertAdjacentElement('afterend', box);

            function update() {
                const val = input.value || '';
                let passed = 0;

                RULES.forEach(function (rule) {
                    const ok = rule.test(val);
                    if (ok) passed++;
                    const item = items[rule.key];
                    if (ok) {
                        item.row.className = 'flex items-center gap-1.5 text-emerald-700 font-semibold transition-colors';
                        item.icon.className = 'inline-flex h-3.5 w-3.5 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-white text-[9px] font-bold';
                        item.icon.textContent = '✓';
                    } else {
                        item.row.className = 'flex items-center gap-1.5 text-slate-500 transition-colors';
                        item.icon.className = 'inline-flex h-3.5 w-3.5 shrink-0 items-center justify-center rounded-full border border-slate-300 text-[9px] font-bold';
                        item.icon.textContent = '';
                    }
                });

                const barColor = passed === 5
                    ? 'bg-emerald-500'
                    : (passed >= 3 ? 'bg-amber-500' : (passed >= 1 ? 'bg-rose-500' : 'bg-slate-200'));

                bars.forEach(function (seg, idx) {
                    seg.className = 'h-1 rounded-full transition-colors duration-200 ' + (idx < passed ? barColor : 'bg-slate-200');
                });

                if (val.length === 0) {
                    badge.className = 'px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-200 text-slate-600';
                    badge.textContent = '0 / 5 met';
                } else if (passed === 5) {
                    badge.className = 'px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800';
                    badge.textContent = 'Strong (5 / 5)';
                } else if (passed >= 3) {
                    badge.className = 'px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800';
                    badge.textContent = `Fair (${passed} / 5)`;
                } else {
                    badge.className = 'px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800';
                    badge.textContent = `Weak (${passed} / 5)`;
                }
            }

            input.addEventListener('input', update);
            update();
        }

        function attachConfirmMatchIndicator(wrapper, confirmInput) {
            const form = confirmInput.closest('form');
            const primaryInput = form ? form.querySelector('input[name="password"]') : null;
            if (!primaryInput) return;

            const note = document.createElement('p');
            note.className = 'mt-1.5 text-[11px] font-semibold hidden';
            wrapper.insertAdjacentElement('afterend', note);

            function syncMatch() {
                const a = primaryInput.value || '';
                const b = confirmInput.value || '';
                if (b.length === 0) {
                    note.classList.add('hidden');
                    return;
                }
                note.classList.remove('hidden');
                if (a === b) {
                    note.className = 'mt-1.5 text-[11px] font-semibold text-emerald-700';
                    note.textContent = '✓ Passwords match';
                } else {
                    note.className = 'mt-1.5 text-[11px] font-semibold text-rose-600';
                    note.textContent = 'Passwords do not match yet';
                }
            }

            confirmInput.addEventListener('input', syncMatch);
            primaryInput.addEventListener('input', syncMatch);
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', function () { enhancePasswordInputs(document); });
        } else {
            enhancePasswordInputs(document);
        }
    })();
</script>
