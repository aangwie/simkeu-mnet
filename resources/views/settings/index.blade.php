@extends('layouts.app')

@section('title', 'Pengaturan Sistem')

@section('content')
    <x-page-header title="Pengaturan Sistem" subtitle="Pull repositori, migrasi database, bersihkan cache, dan kelola symlink" icon="cog">
        <x-slot:actions>
            <span class="inline-flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs font-bold text-emerald-700">
                <x-icon name="shield" class="h-4 w-4" /> Khusus Admin
            </span>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-4 lg:grid-cols-3">
        {{-- Konfigurasi GitHub --}}
        <div class="card lg:col-span-2">
            <div class="card-header">
                <div>
                    <p class="card-title">Repositori GitHub</p>
                    <p class="mt-0.5 text-xs text-slate-500">Token dipakai hanya saat menarik kode dan tidak ditulis ke dalam konfigurasi git.</p>
                </div>
                <x-badge :color="$info['is_repository'] ? 'emerald' : 'red'" dot>
                    {{ $info['is_repository'] ? 'Repositori aktif' : 'Bukan repositori' }}
                </x-badge>
            </div>

            <form method="POST" action="{{ route('settings.update') }}" class="card-body space-y-4">
                @csrf

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="label" for="git_repo_url">URL Repositori</label>
                        <input id="git_repo_url" name="git_repo_url" value="{{ old('git_repo_url', $config['repo']) }}"
                            class="input" placeholder="https://github.com/username/simkeu-mnet.git">
                        <p class="mt-1 text-[11px] text-slate-500">Kosongkan untuk memakai remote origin yang sudah terpasang.</p>
                    </div>

                    <div>
                        <label class="label" for="git_branch">Branch</label>
                        <input id="git_branch" name="git_branch" value="{{ old('git_branch', $config['branch']) }}" class="input" placeholder="main">
                    </div>

                    <div>
                        <label class="label" for="git_token">Personal Access Token</label>
                        <div class="relative">
                            <input id="git_token" name="git_token" type="password" value="{{ old('git_token') }}"
                                class="input pr-11 font-mono text-xs" autocomplete="off" spellcheck="false"
                                placeholder="github_pat_xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx">
                            <button type="button" data-toggle-password="git_token"
                                class="absolute inset-y-0 right-0 grid w-10 place-items-center text-slate-400 transition hover:text-slate-600"
                                title="Tampilkan / sembunyikan token">
                                <x-icon name="eye" class="h-4 w-4" />
                            </button>
                        </div>
                        <p class="mt-1 text-[11px] text-slate-500">
                            @if ($config['has_token'])
                                Token tersimpan: <span class="font-mono font-bold text-slate-700">{{ $config['token'] }}</span>. Isi kolom untuk mengganti.
                            @else
                                Format wajib: <span class="font-mono">github_pat_</span> diikuti minimal 20 karakter.
                            @endif
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 border-t border-slate-100 pt-4">
                    <button type="submit" class="btn-primary btn-sm">
                        <x-icon name="check" class="h-4 w-4" /> Simpan Pengaturan
                    </button>

                    @if ($config['has_token'])
                        <button type="submit" form="forget-token-form" class="btn-danger btn-sm"
                            data-confirm="Hapus token GitHub yang tersimpan?">
                            <x-icon name="trash" class="h-4 w-4" /> Hapus Token
                        </button>
                    @endif

                    <span class="ml-auto text-[11px] text-slate-400">Token disimpan terenkripsi di tabel settings.</span>
                </div>
            </form>

            <form id="forget-token-form" method="POST" action="{{ route('settings.token.destroy') }}" class="hidden">
                @csrf
                @method('DELETE')
            </form>
        </div>

        {{-- Info repo --}}
        <div class="card">
            <div class="card-header">
                <p class="card-title">Status Repositori</p>
                @if ($info['dirty'])
                    <x-badge color="orange" dot>Ada perubahan lokal</x-badge>
                @elseif ($info['is_repository'])
                    <x-badge color="emerald" dot>Bersih</x-badge>
                @endif
            </div>
            <div class="card-body space-y-3 text-xs">
                <div class="flex items-start justify-between gap-3">
                    <span class="font-bold uppercase tracking-wide text-slate-500">Branch</span>
                    <span class="text-right font-mono font-bold text-slate-800">{{ $info['branch'] ?: '-' }}</span>
                </div>
                <div class="flex items-start justify-between gap-3">
                    <span class="font-bold uppercase tracking-wide text-slate-500">Commit</span>
                    <span class="text-right font-mono font-bold text-slate-800">{{ $info['commit'] ?: '-' }}</span>
                </div>
                <div class="flex items-start justify-between gap-3">
                    <span class="font-bold uppercase tracking-wide text-slate-500">Penulis</span>
                    <span class="text-right font-semibold text-slate-700">{{ $info['author'] ?: '-' }}</span>
                </div>
                <div class="flex items-start justify-between gap-3">
                    <span class="font-bold uppercase tracking-wide text-slate-500">Tanggal</span>
                    <span class="text-right font-semibold text-slate-700">{{ $info['date'] ?: '-' }}</span>
                </div>
                <div class="rounded-xl bg-slate-50 p-3">
                    <p class="font-bold uppercase tracking-wide text-slate-500">Commit terakhir</p>
                    <p class="mt-1 break-words text-slate-700">{{ $info['message'] ?: 'Belum ada commit.' }}</p>
                </div>
                <div class="rounded-xl bg-slate-50 p-3">
                    <p class="font-bold uppercase tracking-wide text-slate-500">Remote origin</p>
                    <p class="mt-1 break-all font-mono text-[11px] text-slate-600">{{ $info['remote'] ?: 'Belum diatur' }}</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Tombol perintah sistem --}}
    <div class="card mt-4">
        <div class="card-header">
            <div>
                <p class="card-title">Perintah Sistem</p>
                <p class="mt-0.5 text-xs text-slate-500">Semua hasil perintah ditampilkan pada panel terminal di bawah.</p>
            </div>
            <span class="inline-flex items-center gap-1.5 text-[11px] font-bold text-slate-400">
                <span class="h-2 w-2 rounded-full bg-emerald-500"></span> Siap dijalankan
            </span>
        </div>

        <div class="grid gap-3 p-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="rounded-xl border border-slate-200 p-4">
                <span class="grid h-10 w-10 place-items-center rounded-xl bg-brand-50 text-brand-600 ring-1 ring-brand-100">
                    <x-icon name="refresh" class="h-5 w-5" />
                </span>
                <p class="mt-3 text-sm font-bold text-slate-800">Git Pull</p>
                <p class="mt-0.5 text-[11px] leading-relaxed text-slate-500">Tarik pembaruan kode dari repositori GitHub.</p>
                <button type="button" data-system-action="{{ route('settings.pull') }}" data-label="git pull origin"
                    class="btn-primary btn-sm mt-3 w-full">
                    <x-icon name="arrow-down" class="h-4 w-4" /> Pull Sekarang
                </button>
            </div>

            <div class="rounded-xl border border-slate-200 p-4">
                <span class="grid h-10 w-10 place-items-center rounded-xl bg-accent-50 text-accent-600 ring-1 ring-accent-100">
                    <x-icon name="folder" class="h-5 w-5" />
                </span>
                <p class="mt-3 text-sm font-bold text-slate-800">Migrasi Database</p>
                <p class="mt-0.5 text-[11px] leading-relaxed text-slate-500">Jalankan migrasi tertunda dengan mode paksa.</p>
                <button type="button" data-system-action="{{ route('settings.migrate') }}" data-label="php artisan migrate --force"
                    data-confirm="Jalankan migrasi database sekarang?" class="btn-accent btn-sm mt-3 w-full">
                    <x-icon name="calculator" class="h-4 w-4" /> Migrate --force
                </button>
            </div>

            <div class="rounded-xl border border-slate-200 p-4">
                <span class="grid h-10 w-10 place-items-center rounded-xl bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100">
                    <x-icon name="sparkles" class="h-5 w-5" />
                </span>
                <p class="mt-3 text-sm font-bold text-slate-800">Bersihkan Cache</p>
                <p class="mt-0.5 text-[11px] leading-relaxed text-slate-500">Config, route, view, dan cache aplikasi.</p>
                <button type="button" data-system-action="{{ route('settings.clear-cache') }}" data-label="php artisan optimize:clear"
                    class="btn-emerald btn-sm mt-3 w-full">
                    <x-icon name="refresh" class="h-4 w-4" /> Clear Cache
                </button>
            </div>

            <div class="rounded-xl border border-slate-200 p-4">
                <span class="grid h-10 w-10 place-items-center rounded-xl bg-sky-50 text-sky-600 ring-1 ring-sky-100">
                    <x-icon name="document" class="h-5 w-5" />
                </span>
                <p class="mt-3 text-sm font-bold text-slate-800">Symlink Storage</p>
                <p class="mt-0.5 text-[11px] leading-relaxed text-slate-500">Hubungkan public/storage ke storage/app/public.</p>
                <button type="button" data-system-action="{{ route('settings.symlink') }}" data-label="php artisan storage:link --force"
                    class="btn-outline btn-sm mt-3 w-full">
                    <x-icon name="deposit" class="h-4 w-4" /> Buat Symlink
                </button>
            </div>
        </div>
    </div>

    {{-- Terminal --}}
    <div class="card mt-4 overflow-hidden">
        <div class="card-header">
            <div class="flex items-center gap-2">
                <span class="flex gap-1.5">
                    <span class="h-3 w-3 rounded-full bg-brand-500"></span>
                    <span class="h-3 w-3 rounded-full bg-accent-400"></span>
                    <span class="h-3 w-3 rounded-full bg-emerald-500"></span>
                </span>
                <p class="card-title ml-1">Terminal Log</p>
            </div>
            <div class="flex items-center gap-2">
                <span data-terminal-status class="text-[11px] font-bold text-slate-400">Siap</span>
                <button type="button" data-terminal-clear="{{ route('settings.log.destroy') }}" class="btn-ghost btn-sm">
                    <x-icon name="trash" class="h-3.5 w-3.5" /> Bersihkan Log
                </button>
            </div>
        </div>

        <div class="bg-slate-950 px-4 py-3 font-mono text-[11.5px] leading-relaxed text-slate-300 sm:px-5 sm:text-xs">
            <div data-terminal-output class="max-h-[26rem] space-y-3 overflow-y-auto pr-1">
                @forelse ($logs as $log)
                    <div class="border-b border-white/5 pb-3 last:border-0 last:pb-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-slate-500">[{{ $log['time'] }}]</span>
                            <span class="font-bold {{ $log['success'] ? 'text-emerald-400' : 'text-brand-400' }}">
                                {{ $log['success'] ? '✓' : '✕' }} {{ $log['title'] }}
                            </span>
                        </div>
                        <div class="mt-1 text-sky-300">$ {{ $log['command'] }}</div>
                        <pre class="mt-1 whitespace-pre-wrap break-words font-mono text-slate-300">{{ $log['output'] }}</pre>
                    </div>
                @empty
                    <div data-terminal-empty class="py-6 text-center text-slate-500">
                        Belum ada perintah dijalankan. Klik salah satu tombol di atas untuk memulai.
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    <div class="mt-4 rounded-2xl border border-accent-200 bg-accent-50 p-4 text-xs text-accent-800">
        <p class="flex items-center gap-2 font-bold"><x-icon name="warning" class="h-4 w-4" /> Catatan keamanan</p>
        <ul class="mt-2 list-inside list-disc space-y-1">
            <li>Gunakan token <span class="font-mono">fine-grained</span> dengan hak minimum (<span class="font-semibold">Contents: Read</span>) untuk pull.</li>
            <li>Token tidak pernah ditampilkan penuh dan otomatis disamarkan pada log terminal.</li>
            <li>Tombol migrate memakai <span class="font-mono">--force</span>, pastikan backup database sebelum menjalankannya di produksi.</li>
        </ul>
    </div>
@endsection
