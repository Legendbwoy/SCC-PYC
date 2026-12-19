import './bootstrap';
import Chart from 'chart.js/auto';
import Swal from 'sweetalert2';
import jsQR from 'jsqr';

window.Chart = Chart;
window.Swal = Swal;
window.jsQR = jsQR;

window.alert = function (message) {
    return Swal.fire({
        icon: 'info',
        title: 'Notice',
        text: String(message ?? ''),
        confirmButtonText: 'OK',
        confirmButtonColor: '#0F2D59',
        customClass: {
            popup: 'pyc-swal-popup',
            confirmButton: 'pyc-swal-confirm',
        },
    });
};

window.pycLaunchConfetti = function (canvasId, durationMs = 5500) {
    const canvas = document.getElementById(canvasId);
    if (!canvas) return () => {};
    const ctx = canvas.getContext('2d');
    if (!ctx) return () => {};

    let rafId = null;
    let running = true;
    const colors = ['#F5C542', '#0F2D59', '#38BDF8', '#10B981', '#F43F5E', '#A855F7'];

    function resize() {
        canvas.width = window.innerWidth;
        canvas.height = window.innerHeight;
    }
    resize();
    window.addEventListener('resize', resize);

    const particles = Array.from({ length: 120 }, () => ({
        x: Math.random() * canvas.width,
        y: Math.random() * -canvas.height * 0.6 - 20,
        w: 6 + Math.random() * 6,
        h: 4 + Math.random() * 5,
        vx: (Math.random() - 0.5) * 3.2,
        vy: 2.2 + Math.random() * 3.5,
        rot: Math.random() * Math.PI * 2,
        vRot: (Math.random() - 0.5) * 0.14,
        color: colors[Math.floor(Math.random() * colors.length)],
        opacity: 0.9,
    }));

    const startTime = performance.now();

    function frame(now) {
        if (!running) return;
        const elapsed = now - startTime;
        ctx.clearRect(0, 0, canvas.width, canvas.height);

        const fade = elapsed > durationMs - 1200 ? Math.max(0, (durationMs - elapsed) / 1200) : 1;

        for (const p of particles) {
            p.x += p.vx;
            p.y += p.vy;
            p.rot += p.vRot;
            if (p.y > canvas.height + 20 && elapsed < durationMs - 1200) {
                p.y = -15;
                p.x = Math.random() * canvas.width;
            }
            ctx.save();
            ctx.translate(p.x, p.y);
            ctx.rotate(p.rot);
            ctx.globalAlpha = p.opacity * fade;
            ctx.fillStyle = p.color;
            ctx.fillRect(-p.w / 2, -p.h / 2, p.w, p.h);
            ctx.restore();
        }

        if (elapsed < durationMs) {
            rafId = requestAnimationFrame(frame);
        } else {
            stop();
        }
    }

    function stop() {
        running = false;
        if (rafId) cancelAnimationFrame(rafId);
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        window.removeEventListener('resize', resize);
        canvas.classList.add('hidden');
    }

    canvas.classList.remove('hidden');
    rafId = requestAnimationFrame(frame);
    return stop;
};

const VARIANT_CONFIG = {
    approve: { icon: 'question', confirmButtonColor: '#16A34A', confirmButtonText: 'Yes, Approve' },
    reject: { icon: 'warning', confirmButtonColor: '#DC2626', confirmButtonText: 'Yes, Reject' },
    danger: { icon: 'warning', confirmButtonColor: '#DC2626', confirmButtonText: 'Yes, Proceed' },
    warning: { icon: 'warning', confirmButtonColor: '#D97706', confirmButtonText: 'Yes, Continue' },
    primary: { icon: 'question', confirmButtonColor: '#0F2D59', confirmButtonText: 'Confirm' },
};

function getDataset(submitter, form, key) {
    return submitter?.dataset?.[key] ?? form?.dataset?.[key] ?? null;
}

function preserveSubmitterValue(form, submitter) {
    if (!submitter || !submitter.name) {
        return;
    }
    const existing = form.querySelector(`input[type="hidden"][data-swal-submitter="1"][name="${CSS.escape(submitter.name)}"]`);
    if (existing) {
        existing.value = submitter.value;
        return;
    }
    const hidden = document.createElement('input');
    hidden.type = 'hidden';
    hidden.name = submitter.name;
    hidden.value = submitter.value;
    hidden.dataset.swalSubmitter = '1';
    form.appendChild(hidden);
}

document.addEventListener('submit', async (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement)) {
        return;
    }

    if (form.dataset.swalConfirmed === '1') {
        delete form.dataset.swalConfirmed;
        return;
    }

    const submitter = event.submitter instanceof HTMLElement ? event.submitter : null;
    const isReject = getDataset(submitter, form, 'swalReject') !== null;
    const isDeleteMethod = form.querySelector('input[name="_method"][value="DELETE" i]') !== null && !form.hasAttribute('data-no-confirm');
    const hasConfirm = getDataset(submitter, form, 'swalConfirm') !== null
        || getDataset(submitter, form, 'swalTitle') !== null
        || getDataset(submitter, form, 'confirm') !== null
        || isDeleteMethod;

    if (!isReject && !hasConfirm) {
        if (form.method.toUpperCase() !== 'GET' && !form.hasAttribute('data-no-loading') && submitter instanceof HTMLButtonElement) {
            submitter.disabled = true;
            submitter.classList.add('opacity-75');
        }
        return;
    }

    event.preventDefault();

    const variantKey = getDataset(submitter, form, 'swalVariant') || (isReject ? 'reject' : (isDeleteMethod ? 'danger' : 'primary'));
    const variant = VARIANT_CONFIG[variantKey] || VARIANT_CONFIG.primary;

    const title = getDataset(submitter, form, 'swalTitle') || (isReject ? 'Confirm Rejection' : (isDeleteMethod ? 'Confirm Deletion' : 'Confirm Action'));
    const text = getDataset(submitter, form, 'swalText')
        || getDataset(submitter, form, 'swalConfirm')
        || getDataset(submitter, form, 'confirm')
        || (isReject ? 'Please provide a clear reason for this rejection.' : (isDeleteMethod ? 'Are you sure you want to remove this item? This action cannot be undone.' : 'Are you sure you want to proceed?'));
    const confirmButtonText = getDataset(submitter, form, 'swalConfirmText') || (isDeleteMethod && variantKey === 'danger' ? 'Yes, Remove' : variant.confirmButtonText);
    const icon = getDataset(submitter, form, 'swalIcon') || variant.icon;

    if (isReject) {
        const reasonFieldName = getDataset(submitter, form, 'swalReasonField') || 'reason';
        const existingInput = form.querySelector(`[name="${CSS.escape(reasonFieldName)}"]`);
        const initialReason = existingInput ? existingInput.value.trim() : '';

        const result = await Swal.fire({
            title,
            text,
            icon,
            input: 'textarea',
            inputValue: initialReason,
            inputPlaceholder: getDataset(submitter, form, 'swalPlaceholder') || 'Enter reason for rejection...',
            inputAttributes: {
                'aria-label': 'Rejection reason',
                rows: 3,
            },
            showCancelButton: true,
            confirmButtonText,
            cancelButtonText: 'Cancel',
            confirmButtonColor: variant.confirmButtonColor,
            cancelButtonColor: '#64748B',
            reverseButtons: true,
            focusCancel: false,
            customClass: {
                popup: 'pyc-swal-popup',
                confirmButton: 'pyc-swal-confirm',
                cancelButton: 'pyc-swal-cancel',
                input: 'pyc-swal-input',
            },
            inputValidator: (value) => {
                if (!value || !value.trim()) {
                    return 'A rejection reason is required.';
                }
                return null;
            },
        });

        if (!result.isConfirmed) {
            return;
        }

        const trimmedReason = String(result.value || '').trim();
        if (existingInput) {
            existingInput.value = trimmedReason;
        } else {
            const hiddenReason = document.createElement('input');
            hiddenReason.type = 'hidden';
            hiddenReason.name = reasonFieldName;
            hiddenReason.value = trimmedReason;
            form.appendChild(hiddenReason);
        }

        preserveSubmitterValue(form, submitter);
        form.dataset.swalConfirmed = '1';
        form.submit();
        return;
    }

    const result = await Swal.fire({
        title,
        text,
        icon,
        showCancelButton: true,
        confirmButtonText,
        cancelButtonText: 'Cancel',
        confirmButtonColor: variant.confirmButtonColor,
        cancelButtonColor: '#64748B',
        reverseButtons: true,
        customClass: {
            popup: 'pyc-swal-popup',
            confirmButton: 'pyc-swal-confirm',
            cancelButton: 'pyc-swal-cancel',
        },
    });

    if (result.isConfirmed) {
        preserveSubmitterValue(form, submitter);
        form.dataset.swalConfirmed = '1';
        form.submit();
    }
});

window.pycToast = (icon, title) => {
    Swal.fire({
        toast: true,
        position: 'top-end',
        icon,
        title,
        showConfirmButton: false,
        timer: 4200,
        timerProgressBar: true,
        customClass: {
            popup: 'pyc-swal-toast',
        },
    });
};

document.addEventListener('DOMContentLoaded', () => {
    const flash = window.__pycFlash;
    if (flash && flash.message) {
        window.pycToast(flash.icon || 'success', flash.message);
    }

    initPycDropzones();
    initPycLiveFilters();
    initPycAutoFilterForms();

    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.register('/sw.js').catch(() => {});
    }
});

window.pycToggleTheme = () => {
    const html = document.documentElement;
    const isDark = html.classList.toggle('dark');
    localStorage.setItem('pyc-theme', isDark ? 'dark' : 'light');
};

function initPycLiveFilters() {
    document.querySelectorAll('[data-pyc-filter]').forEach((input) => {
        if (!(input instanceof HTMLInputElement)) return;
        const targetSelector = input.dataset.pycFilter;
        const itemSelector = input.dataset.pycItem || '[data-pyc-filter-item]';
        if (!targetSelector) return;

        input.addEventListener('input', () => {
            const q = input.value.trim().toLowerCase();
            document.querySelectorAll(targetSelector).forEach((container) => {
                container.querySelectorAll(itemSelector).forEach((row) => {
                    if (!(row instanceof HTMLElement)) return;
                    const text = (row.textContent || '').toLowerCase();
                    row.style.display = q === '' || text.includes(q) ? '' : 'none';
                });
            });
        });
    });
}

function initPycDropzones() {
    document.querySelectorAll('[data-pyc-dropzone]').forEach((zone) => {
        if (zone.dataset.pycBound === '1') return;
        zone.dataset.pycBound = '1';

        const input = zone.querySelector('[data-pyc-dropzone-input]');
        const previews = zone.querySelector('[data-pyc-dropzone-previews]');
        const isMultiple = zone.dataset.multiple === '1';
        if (!(input instanceof HTMLInputElement) || !(previews instanceof HTMLElement)) return;

        let selectedFiles = [];

        const syncInputFiles = () => {
            const dt = new DataTransfer();
            selectedFiles.forEach((f) => dt.items.add(f));
            input.files = dt.files;
        };

        const renderPreviews = () => {
            previews.innerHTML = '';
            if (selectedFiles.length === 0) {
                previews.classList.add('hidden');
                return;
            }
            previews.classList.remove('hidden');

            selectedFiles.forEach((file, idx) => {
                const card = document.createElement('div');
                card.className = 'relative rounded-xl border border-slate-200 bg-white p-1.5 flex items-center gap-2 shadow-2xs text-left';
                card.addEventListener('click', (e) => e.stopPropagation());

                if (file.type.startsWith('image/')) {
                    const img = document.createElement('img');
                    img.className = 'h-9 w-9 rounded-lg object-cover shrink-0 bg-slate-100';
                    const reader = new FileReader();
                    reader.onload = (ev) => { img.src = String(ev.target?.result || ''); };
                    reader.readAsDataURL(file);
                    card.appendChild(img);
                } else {
                    const badge = document.createElement('span');
                    badge.className = 'h-9 w-9 rounded-lg bg-[#0F2D59] text-[#F5C542] text-[10px] font-extrabold flex items-center justify-center shrink-0';
                    badge.textContent = file.type.startsWith('video/') ? 'VID' : 'FILE';
                    card.appendChild(badge);
                }

                const meta = document.createElement('div');
                meta.className = 'min-w-0 flex-1';
                meta.innerHTML = `<p class="text-[11px] font-bold text-slate-800 truncate">${file.name}</p><p class="text-[10px] text-slate-400">${(file.size / 1024).toFixed(0)} KB</p>`;
                card.appendChild(meta);

                const rm = document.createElement('button');
                rm.type = 'button';
                rm.className = 'h-5 w-5 rounded-full bg-rose-50 text-rose-600 hover:bg-rose-100 text-xs font-bold flex items-center justify-center shrink-0 cursor-pointer';
                rm.textContent = '×';
                rm.title = 'Remove';
                rm.addEventListener('click', (e) => {
                    e.stopPropagation();
                    selectedFiles.splice(idx, 1);
                    syncInputFiles();
                    renderPreviews();
                });
                card.appendChild(rm);

                previews.appendChild(card);
            });
        };

        const addFiles = (fileList) => {
            const incoming = Array.from(fileList || []);
            if (incoming.length === 0) return;
            selectedFiles = isMultiple ? [...selectedFiles, ...incoming] : [incoming[0]];
            syncInputFiles();
            renderPreviews();
        };

        zone.addEventListener('click', (e) => {
            if (e.target instanceof HTMLElement && e.target.closest('button')) return;
            input.click();
        });

        input.addEventListener('change', () => addFiles(input.files));

        ['dragenter', 'dragover'].forEach((evt) => {
            zone.addEventListener(evt, (e) => {
                e.preventDefault();
                zone.classList.add('border-[#1E549F]', 'bg-sky-50/80');
            });
        });

        ['dragleave', 'drop'].forEach((evt) => {
            zone.addEventListener(evt, (e) => {
                e.preventDefault();
                zone.classList.remove('border-[#1E549F]', 'bg-sky-50/80');
            });
        });

        zone.addEventListener('drop', (e) => {
            addFiles(e.dataTransfer?.files);
        });
    });
}

function initPycAutoFilterForms() {
    document.querySelectorAll('form').forEach((form) => {
        if (!(form instanceof HTMLFormElement)) return;
        const method = (form.getAttribute('method') || 'GET').toUpperCase();
        if (method !== 'GET') return;
        if (form.hasAttribute('data-no-auto-filter') || form.hasAttribute('onsubmit')) return;
        if ((form.getAttribute('target') || '') === '_blank') return;

        const actionStr = form.getAttribute('action') || '';
        if (/export|download|pdf|csv/i.test(actionStr)) return;

        const controls = form.querySelectorAll('select, input[type="text"], input[type="search"], input[type="date"], input[type="month"], input[type="checkbox"], input[type="radio"]');
        if (controls.length === 0) return;

        let debounceTimer = null;
        let activeController = null;

        const runFilter = async () => {
            const url = new URL(form.action || window.location.href, window.location.origin);
            url.search = '';
            const fd = new FormData(form);
            for (const [k, v] of fd.entries()) {
                const str = String(v).trim();
                if (str !== '') {
                    url.searchParams.append(k, str);
                }
            }

            const hostCard = form.closest('.pyc-card');
            const allCards = Array.from(document.querySelectorAll('.pyc-card'));
            const hostCardIdx = hostCard ? allCards.indexOf(hostCard) : -1;

            const hasOwnTable = hostCard ? Boolean(hostCard.querySelector('table')) : false;
            const nextCard = hostCard?.nextElementSibling?.classList.contains('pyc-card')
                ? hostCard.nextElementSibling
                : null;
            const hasSiblingTable = nextCard ? Boolean(nextCard.querySelector('table')) : false;

            if (!hasOwnTable && !hasSiblingTable) {
                window.location.assign(url.toString());
                return;
            }

            if (activeController) activeController.abort();
            activeController = new AbortController();

            try {
                if (hostCard) hostCard.style.opacity = '0.72';
                const res = await fetch(url.toString(), {
                    signal: activeController.signal,
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                });
                if (!res.ok) {
                    window.location.assign(url.toString());
                    return;
                }

                const html = await res.text();
                const doc = new DOMParser().parseFromString(html, 'text/html');
                const remoteCards = Array.from(doc.querySelectorAll('.pyc-card'));
                const remoteHost = hostCardIdx >= 0 ? remoteCards[hostCardIdx] : null;

                if (hasOwnTable && hostCard && remoteHost) {
                    const curTableWrap = hostCard.querySelector('.overflow-x-auto');
                    const newTableWrap = remoteHost.querySelector('.overflow-x-auto');
                    if (curTableWrap && newTableWrap) {
                        curTableWrap.innerHTML = newTableWrap.innerHTML;
                    }

                    const curHeading = hostCard.querySelector('h2');
                    const newHeading = remoteHost.querySelector('h2');
                    if (curHeading && newHeading) {
                        curHeading.textContent = newHeading.textContent;
                    }

                    // Sync pagination footer if present
                    const curFooter = curTableWrap?.nextElementSibling;
                    const newFooter = newTableWrap?.nextElementSibling;
                    if (curFooter && newFooter) {
                        curFooter.innerHTML = newFooter.innerHTML;
                    } else if (curFooter && !newFooter) {
                        curFooter.remove();
                    } else if (!curFooter && newFooter && curTableWrap) {
                        curTableWrap.insertAdjacentElement('afterend', newFooter.cloneNode(true));
                    }
                } else if (hasSiblingTable && nextCard) {
                    const nextIdx = allCards.indexOf(nextCard);
                    const remoteNext = nextIdx >= 0 ? remoteCards[nextIdx] : null;
                    if (remoteNext) {
                        nextCard.innerHTML = remoteNext.innerHTML;
                    }
                }

                window.history.replaceState({}, '', url.toString());
            } catch (err) {
                if (err?.name !== 'AbortError') {
                    window.location.assign(url.toString());
                }
            } finally {
                if (hostCard) hostCard.style.opacity = '';
            }
        };

        controls.forEach((ctrl) => {
            if (ctrl instanceof HTMLInputElement && (ctrl.type === 'text' || ctrl.type === 'search')) {
                const parent = ctrl.parentElement;
                let clearBtn = null;
                if (parent) {
                    if (getComputedStyle(parent).position === 'static') {
                        parent.style.position = 'relative';
                    }
                    ctrl.style.paddingRight = '1.75rem';
                    clearBtn = document.createElement('button');
                    clearBtn.type = 'button';
                    clearBtn.setAttribute('aria-label', 'Clear search');
                    clearBtn.className = 'absolute right-2 top-1/2 -translate-y-1/2 h-4 w-4 rounded-full bg-slate-200/80 hover:bg-slate-300 text-slate-600 text-[10px] font-bold flex items-center justify-center cursor-pointer transition';
                    clearBtn.textContent = '×';
                    clearBtn.classList.toggle('hidden', ctrl.value.trim() === '');
                    clearBtn.addEventListener('click', () => {
                        ctrl.value = '';
                        clearBtn.classList.add('hidden');
                        if (debounceTimer) clearTimeout(debounceTimer);
                        ctrl.focus();
                        runFilter();
                    });
                    parent.appendChild(clearBtn);
                }

                ctrl.addEventListener('input', () => {
                    if (clearBtn) clearBtn.classList.toggle('hidden', ctrl.value.trim() === '');
                    if (debounceTimer) clearTimeout(debounceTimer);
                    debounceTimer = setTimeout(runFilter, 300);
                });
            } else {
                ctrl.addEventListener('change', () => {
                    if (debounceTimer) clearTimeout(debounceTimer);
                    runFilter();
                });
            }
        });
    });
}
