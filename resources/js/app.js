import './bootstrap';
import { initSwalAlerts, confirmDialog, Swal } from './alerts';
import { initCsrfGuard } from './csrf';
import { initDataTables } from './datatable';
import { initSettings } from './settings';

/**
 * Interaksi ringan tanpa framework: sidebar mobile, dropdown, konfirmasi,
 * auto-hide flash message, dan utilitas form setoran.
 */
document.addEventListener('DOMContentLoaded', () => {
    const body = document.body;

    /* ------------------------------------------------------------------ */
    /* Alert & konfirmasi SweetAlert2                                      */
    /* ------------------------------------------------------------------ */
    initSwalAlerts();

    /* ------------------------------------------------------------------ */
    /* Penjaga sesi & token CSRF (cegah 419 Page Expired)                  */
    /* ------------------------------------------------------------------ */
    initCsrfGuard();

    /* ------------------------------------------------------------------ */
    /* Sidebar mobile                                                      */
    /* ------------------------------------------------------------------ */
    const sidebar = document.getElementById('app-sidebar');
    const overlay = document.getElementById('sidebar-overlay');

    const openSidebar = () => {
        if (!sidebar) return;
        sidebar.classList.remove('-translate-x-full');
        overlay?.classList.remove('hidden');
        body.classList.add('overflow-hidden', 'lg:overflow-auto');
    };

    const closeSidebar = () => {
        if (!sidebar) return;
        sidebar.classList.add('-translate-x-full');
        overlay?.classList.add('hidden');
        body.classList.remove('overflow-hidden', 'lg:overflow-auto');
    };

    document.querySelectorAll('[data-sidebar-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            if (sidebar?.classList.contains('-translate-x-full')) {
                openSidebar();
            } else {
                closeSidebar();
            }
        });
    });

    overlay?.addEventListener('click', closeSidebar);

    /* ------------------------------------------------------------------ */
    /* Sidebar minimize / maximize (desktop, tersimpan di localStorage)    */
    /* ------------------------------------------------------------------ */
    const COLLAPSE_KEY = 'simkeu-sidebar';

    const applyCollapsed = (collapsed) => {
        document.documentElement.classList.toggle('sidebar-collapsed', collapsed);

        document.querySelectorAll('[data-sidebar-collapse]').forEach((button) => {
            button.setAttribute('aria-pressed', collapsed ? 'true' : 'false');
            button.title = collapsed ? 'Perbesar sidebar' : 'Perkecil sidebar';
        });

        try {
            localStorage.setItem(COLLAPSE_KEY, collapsed ? 'collapsed' : 'expanded');
        } catch (error) {
            /* localStorage tidak tersedia (mode privat), abaikan. */
        }
    };

    document.querySelectorAll('[data-sidebar-collapse]').forEach((button) => {
        button.addEventListener('click', () => {
            applyCollapsed(!document.documentElement.classList.contains('sidebar-collapsed'));
        });
    });

    // Sinkronkan atribut aksesibilitas dengan status awal dari localStorage.
    applyCollapsed(document.documentElement.classList.contains('sidebar-collapsed'));

    // Pintasan: Ctrl/Cmd + B untuk minimize/maximize sidebar.
    document.addEventListener('keydown', (event) => {
        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'b') {
            event.preventDefault();
            applyCollapsed(!document.documentElement.classList.contains('sidebar-collapsed'));
        }
    });

    window.addEventListener('resize', () => {
        if (window.innerWidth >= 1024) {
            overlay?.classList.add('hidden');
            body.classList.remove('overflow-hidden', 'lg:overflow-auto');
        }
    });

    /* ------------------------------------------------------------------ */
    /* Dropdown user                                                       */
    /* ------------------------------------------------------------------ */
    document.querySelectorAll('[data-dropdown]').forEach((root) => {
        const trigger = root.querySelector('[data-dropdown-trigger]');
        const menu = root.querySelector('[data-dropdown-menu]');

        trigger?.addEventListener('click', (event) => {
            event.stopPropagation();
            document.querySelectorAll('[data-dropdown-menu]').forEach((other) => {
                if (other !== menu) other.classList.add('hidden');
            });
            menu?.classList.toggle('hidden');
        });
    });

    document.addEventListener('click', (event) => {
        if (!event.target.closest('[data-dropdown]')) {
            document.querySelectorAll('[data-dropdown-menu]').forEach((menu) => menu.classList.add('hidden'));
        }
    });

    /* ------------------------------------------------------------------ */
    /* Panel impor pelanggan                                               */
    /* ------------------------------------------------------------------ */
    document.querySelectorAll('[data-import-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const panel = document.getElementById(button.dataset.importToggle);

            if (!panel) {
                return;
            }

            panel.classList.toggle('hidden');

            if (!panel.classList.contains('hidden')) {
                panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                panel.querySelector('input[type="file"]')?.focus({ preventScroll: true });
            }
        });
    });

    /* ------------------------------------------------------------------ */
    /* Konfirmasi aksi berbahaya (SweetAlert2)                             */
    /* ------------------------------------------------------------------ */
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', async (event) => {
            // Izinkan pengiriman setelah pengguna menyetujui dialog.
            if (form.dataset.swalConfirmed === 'true') {
                return;
            }

            event.preventDefault();

            const submitter = event.submitter;
            const confirmed = await confirmDialog(form.dataset.confirm);

            if (!confirmed) {
                return;
            }

            form.dataset.swalConfirmed = 'true';
            form.requestSubmit(submitter ?? undefined);
        });
    });

    /* ------------------------------------------------------------------ */
    /* Pilih semua transaksi setoran + total berjalan                      */
    /* ------------------------------------------------------------------ */
    const depositForm = document.querySelector('[data-deposit-form]');

    if (depositForm) {
        const checkboxes = Array.from(depositForm.querySelectorAll('input[name="payment_ids[]"]'));
        const selectAll = depositForm.querySelector('[data-select-all]');
        const totalLabel = depositForm.querySelector('[data-deposit-total]');
        const countLabel = depositForm.querySelector('[data-deposit-count]');
        const submitButton = depositForm.querySelector('[data-deposit-submit]');

        const refresh = () => {
            const selected = checkboxes.filter((checkbox) => checkbox.checked);
            const total = selected.reduce((sum, checkbox) => sum + Number(checkbox.dataset.amount || 0), 0);

            if (totalLabel) totalLabel.textContent = 'Rp ' + total.toLocaleString('id-ID');
            if (countLabel) countLabel.textContent = selected.length + ' transaksi dipilih';
            if (submitButton) submitButton.disabled = selected.length === 0;
            if (selectAll) {
                selectAll.checked = selected.length === checkboxes.length && checkboxes.length > 0;
                selectAll.indeterminate = selected.length > 0 && selected.length < checkboxes.length;
            }
        };

        selectAll?.addEventListener('change', () => {
            checkboxes.forEach((checkbox) => {
                checkbox.checked = selectAll.checked;
            });
            refresh();
        });

        checkboxes.forEach((checkbox) => checkbox.addEventListener('change', refresh));
        refresh();
    }

    /* ------------------------------------------------------------------ */
    /* Input nominal rupiah: pemisah ribuan otomatis                       */
    /* ------------------------------------------------------------------ */
    document.querySelectorAll('[data-rupiah]').forEach((input) => {
        const digitCount = (value, position) =>
            String(value).slice(0, position).replace(/\D+/g, '').length;

        const format = (value) => {
            const digits = String(value ?? '')
                .replace(/\D+/g, '')
                .replace(/^0+(?=\d)/, '');

            return digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        };

        const caretFromDigitCount = (value, count) => {
            if (count <= 0) return 0;

            let seen = 0;
            for (let index = 0; index < value.length; index += 1) {
                if (/\d/.test(value[index])) {
                    seen += 1;
                    if (seen === count) return index + 1;
                }
            }

            return value.length;
        };

        const apply = (keepCaret = false) => {
            const raw = input.value;
            const selection = input.selectionStart ?? raw.length;
            const count = keepCaret ? digitCount(raw, selection) : raw.replace(/\D+/g, '').length;

            input.value = format(raw);

            if (keepCaret) {
                const caret = caretFromDigitCount(input.value, count);
                try {
                    input.setSelectionRange(caret, caret);
                } catch (error) {
                    /* Beberapa browser lama tidak mendukung setSelectionRange. */
                }
            }
        };

        apply();
        input.addEventListener('input', () => apply(true));
        input.addEventListener('blur', () => apply());

        // Kirim angka murni ke server (tanpa titik pemisah ribuan).
        input.form?.addEventListener('submit', () => {
            input.value = input.value.replace(/\D+/g, '');
        });
    });

    /* ------------------------------------------------------------------ */
    /* DataTable (pencarian instan + autocomplete) & pengaturan sistem      */
    /* ------------------------------------------------------------------ */
    initDataTables();
    initSettings();

    /* ------------------------------------------------------------------ */
    /* Salin teks (misal nomor invoice)                                    */
    /* ------------------------------------------------------------------ */
    document.querySelectorAll('[data-copy]').forEach((button) => {
        button.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(button.dataset.copy);
                const original = button.textContent;
                button.textContent = 'Tersalin!';
                setTimeout(() => {
                    button.textContent = original;
                }, 1500);
            } catch (error) {
                await Swal.fire({
                    icon: 'info',
                    title: 'Salin manual',
                    input: 'text',
                    inputValue: button.dataset.copy,
                    confirmButtonText: 'Tutup',
                    confirmButtonColor: '#dc2626',
                    didOpen: () => Swal.getInput()?.select(),
                });
            }
        });
    });
});
