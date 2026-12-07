import './bootstrap';

/**
 * Interaksi ringan tanpa framework: sidebar mobile, dropdown, konfirmasi,
 * auto-hide flash message, dan utilitas form setoran.
 */
document.addEventListener('DOMContentLoaded', () => {
    const body = document.body;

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
    /* Konfirmasi aksi berbahaya                                           */
    /* ------------------------------------------------------------------ */
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm(form.dataset.confirm)) {
                event.preventDefault();
            }
        });
    });

    /* ------------------------------------------------------------------ */
    /* Flash message auto-hide                                             */
    /* ------------------------------------------------------------------ */
    document.querySelectorAll('[data-flash]').forEach((element) => {
        setTimeout(() => {
            element.style.transition = 'opacity .4s ease, transform .4s ease';
            element.style.opacity = '0';
            element.style.transform = 'translateY(-8px)';
            setTimeout(() => element.remove(), 400);
        }, 6000);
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
            if (selectAll) selectAll.checked = selected.length === checkboxes.length && checkboxes.length > 0;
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
    /* Filter pencarian tabel di sisi klien                                */
    /* ------------------------------------------------------------------ */
    document.querySelectorAll('[data-table-filter]').forEach((input) => {
        const target = document.querySelector(input.dataset.tableFilter);

        input.addEventListener('input', () => {
            const keyword = input.value.toLowerCase().trim();

            target?.querySelectorAll('[data-filter-row]').forEach((row) => {
                row.style.display = row.textContent.toLowerCase().includes(keyword) ? '' : 'none';
            });
        });
    });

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
                window.prompt('Salin manual:', button.dataset.copy);
            }
        });
    });
});
