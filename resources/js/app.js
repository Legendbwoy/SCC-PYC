import './bootstrap';
import Chart from 'chart.js/auto';
import Swal from 'sweetalert2';

window.Chart = Chart;
window.Swal = Swal;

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
    const hasConfirm = getDataset(submitter, form, 'swalConfirm') !== null || getDataset(submitter, form, 'swalTitle') !== null;

    if (!isReject && !hasConfirm) {
        if (form.method.toUpperCase() !== 'GET' && !form.hasAttribute('data-no-loading') && submitter instanceof HTMLButtonElement) {
            submitter.disabled = true;
            submitter.classList.add('opacity-75');
        }
        return;
    }

    event.preventDefault();

    const variantKey = getDataset(submitter, form, 'swalVariant') || (isReject ? 'reject' : 'primary');
    const variant = VARIANT_CONFIG[variantKey] || VARIANT_CONFIG.primary;

    const title = getDataset(submitter, form, 'swalTitle') || (isReject ? 'Confirm Rejection' : 'Confirm Action');
    const text = getDataset(submitter, form, 'swalText') || getDataset(submitter, form, 'swalConfirm') || (isReject ? 'Please provide a clear reason for this rejection.' : 'Are you sure you want to proceed?');
    const confirmButtonText = getDataset(submitter, form, 'swalConfirmText') || variant.confirmButtonText;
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
});
