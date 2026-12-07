/**
 * Halaman pengaturan: tombol perintah sistem + panel terminal log.
 * Setiap aksi mengirim POST ke route Laravel lalu menampilkan hasilnya
 * pada panel terminal seperti output shell.
 */
import { confirmDialog } from './alerts';

export function initSettings() {
    const terminal = document.querySelector('[data-terminal-output]');
    const statusLabel = document.querySelector('[data-terminal-status]');
    const clearButton = document.querySelector('[data-terminal-clear]');

    // Dibaca ulang setiap request agar tidak memakai token basi (penyebab 419).
    const csrfToken = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

    /* Tampilkan / sembunyikan token */
    document.querySelectorAll('[data-toggle-password]').forEach((button) => {
        button.addEventListener('click', () => {
            const input = document.getElementById(button.dataset.togglePassword);

            if (!input) {
                return;
            }

            input.type = input.type === 'password' ? 'text' : 'password';
        });
    });

    if (!terminal) {
        return;
    }

    const timestamp = () => new Date().toLocaleTimeString('id-ID', { hour12: false });

    const scrollToBottom = () => {
        terminal.scrollTop = terminal.scrollHeight;
    };

    const removeEmptyState = () => {
        terminal.querySelector('[data-terminal-empty]')?.remove();
    };

    const appendEntry = (entry) => {
        removeEmptyState();

        const wrapper = document.createElement('div');
        wrapper.className = 'border-b border-white/5 pb-3 last:border-0 last:pb-0';

        const header = document.createElement('div');
        header.className = 'flex flex-wrap items-center gap-2';

        const time = document.createElement('span');
        time.className = 'text-slate-500';
        time.textContent = `[${entry.time ?? timestamp()}]`;

        const title = document.createElement('span');
        title.className = `font-bold ${entry.success ? 'text-emerald-400' : 'text-brand-400'}`;
        title.textContent = `${entry.success ? '✓' : '✕'} ${entry.title}`;

        header.append(time, title);

        const command = document.createElement('div');
        command.className = 'mt-1 text-sky-300';
        command.textContent = `$ ${entry.command}`;

        const output = document.createElement('pre');
        output.className = 'mt-1 whitespace-pre-wrap break-words font-mono text-slate-300';
        output.textContent = entry.output;

        wrapper.append(header, command, output);
        terminal.appendChild(wrapper);
        scrollToBottom();
    };

    const appendPending = (label) => {
        removeEmptyState();

        const wrapper = document.createElement('div');
        wrapper.className = 'border-b border-white/5 pb-3 last:border-0 last:pb-0';
        wrapper.setAttribute('data-terminal-pending', '');

        const header = document.createElement('div');
        header.className = 'flex flex-wrap items-center gap-2';

        const time = document.createElement('span');
        time.className = 'text-slate-500';
        time.textContent = `[${timestamp()}]`;

        const title = document.createElement('span');
        title.className = 'inline-flex items-center gap-2 font-bold text-accent-300';
        title.innerHTML = '<span class="h-3 w-3 animate-spin rounded-full border-2 border-accent-400/40 border-t-accent-300"></span> Menjalankan...';

        header.append(time, title);

        const command = document.createElement('div');
        command.className = 'mt-1 text-sky-300';
        command.textContent = `$ ${label}`;

        wrapper.append(header, command);
        terminal.appendChild(wrapper);
        scrollToBottom();

        return wrapper;
    };

    const setStatus = (text, tone = 'slate') => {
        if (!statusLabel) {
            return;
        }

        const colors = {
            slate: 'text-slate-400',
            emerald: 'text-emerald-500',
            brand: 'text-brand-400',
            accent: 'text-accent-400',
        };

        statusLabel.textContent = text;
        statusLabel.className = `text-[11px] font-bold ${colors[tone] ?? colors.slate}`;
    };

    document.querySelectorAll('[data-system-action]').forEach((button) => {
        button.addEventListener('click', async () => {
            if (button.dataset.confirm && !(await confirmDialog(button.dataset.confirm))) {
                return;
            }

            const url = button.dataset.systemAction;
            const label = button.dataset.label ?? 'perintah';
            const originalHtml = button.innerHTML;

            button.disabled = true;
            button.classList.add('opacity-60', 'cursor-wait');
            button.innerHTML = '<span class="h-4 w-4 animate-spin rounded-full border-2 border-white/40 border-t-white"></span> Proses...';
            setStatus('Menjalankan perintah...', 'accent');

            const pending = appendPending(label);

            try {
                const response = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken(),
                        'X-Requested-With': 'XMLHttpRequest',
                        Accept: 'application/json',
                    },
                });

                const data = await response.json();
                pending?.remove();
                appendEntry({
                    success: Boolean(data.success),
                    title: data.title ?? label,
                    command: data.command ?? label,
                    output: data.output ?? 'Tidak ada output.',
                    time: data.time ?? timestamp(),
                });
                setStatus(data.success ? 'Selesai' : 'Gagal', data.success ? 'emerald' : 'brand');
            } catch (error) {
                pending?.remove();
                appendEntry({
                    success: false,
                    title: 'Gagal menjalankan perintah',
                    command: label,
                    output: error?.message ?? 'Terjadi kesalahan jaringan.',
                });
                setStatus('Gagal', 'brand');
            } finally {
                button.disabled = false;
                button.classList.remove('opacity-60', 'cursor-wait');
                button.innerHTML = originalHtml;
            }
        });
    });

    clearButton?.addEventListener('click', async () => {
        try {
            await fetch(clearButton.dataset.terminalClear, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': csrfToken(),
                    'X-Requested-With': 'XMLHttpRequest',
                    Accept: 'application/json',
                },
            });
        } catch (error) {
            // Abaikan, tetap bersihkan tampilan.
        }

        terminal.innerHTML = '<div data-terminal-empty class="py-6 text-center text-slate-500">Belum ada perintah dijalankan. Klik salah satu tombol di atas untuk memulai.</div>';
        setStatus('Siap', 'slate');
    });

    scrollToBottom();
}
