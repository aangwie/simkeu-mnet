import Swal from 'sweetalert2';
import 'sweetalert2/dist/sweetalert2.min.css';

export { Swal };

const BRAND_COLOR = '#dc2626';
const CANCEL_COLOR = '#64748b';

const TITLES = {
    success: 'Berhasil',
    error: 'Terjadi Kesalahan',
    warning: 'Perhatian',
    info: 'Informasi',
};

const escapeHtml = (value) => String(value)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;');

/**
 * Tampilkan satu alert SweetAlert2. Pesan berbentuk array akan ditampilkan
 * sebagai daftar (mis. kumpulan pesan validasi).
 */
export function showAlert(type, messages, options = {}) {
    const list = (Array.isArray(messages) ? messages : [messages])
        .filter((message) => message !== null && message !== undefined && String(message).trim() !== '')
        .map((message) => String(message));

    if (list.length === 0) {
        return Promise.resolve();
    }

    const autoClose = type === 'success' || type === 'info';
    const content = list.length === 1
        ? { text: list[0] }
        : {
            html: `<ul style="margin:0;padding-left:1.25rem;text-align:left;line-height:1.7">${list
                .map((message) => `<li>${escapeHtml(message)}</li>`)
                .join('')}</ul>`,
        };

    return Swal.fire({
        icon: type,
        title: options.title ?? TITLES[type] ?? TITLES.info,
        ...content,
        confirmButtonText: 'Mengerti',
        confirmButtonColor: BRAND_COLOR,
        showConfirmButton: !autoClose,
        timer: autoClose ? 4200 : undefined,
        timerProgressBar: autoClose,
        heightAuto: false,
        ...options,
    });
}

/**
 * Dialog konfirmasi pengganti window.confirm().
 */
export function confirmDialog(message, options = {}) {
    return Swal.fire({
        icon: 'warning',
        title: 'Konfirmasi',
        text: message,
        showCancelButton: true,
        confirmButtonText: 'Ya, lanjutkan',
        cancelButtonText: 'Batal',
        confirmButtonColor: BRAND_COLOR,
        cancelButtonColor: CANCEL_COLOR,
        reverseButtons: true,
        focusCancel: true,
        heightAuto: false,
        ...options,
    }).then((result) => result.isConfirmed);
}

/**
 * Baca payload flash message/validasi dari komponen <x-alerts /> lalu
 * tampilkan berurutan memakai SweetAlert2.
 */
export async function initSwalAlerts() {
    const payloadNode = document.querySelector('[data-swal-flash]');

    if (!payloadNode) {
        return;
    }

    let payload = {};

    try {
        payload = JSON.parse(payloadNode.textContent || '{}') ?? {};
    } catch (error) {
        payload = {};
    }

    payloadNode.remove();

    // Tampilkan yang paling penting lebih dulu.
    for (const type of ['error', 'warning', 'info', 'success']) {
        const messages = payload[type];

        if (Array.isArray(messages) && messages.length > 0) {
            await showAlert(type, messages);
        }
    }
}
