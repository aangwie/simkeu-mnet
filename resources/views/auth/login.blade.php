<!DOCTYPE html>
<html lang="id" class="h-full">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="csrf-token-endpoint" content="{{ route('csrf.token') }}">
    <meta name="theme-color" content="#991b1b">
    <link rel="icon" href="{{ company_favicon_url() }}" sizes="any">
    <link rel="apple-touch-icon" href="{{ company_favicon_url() }}">
    <title>Masuk &middot; {{ company_name() }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="h-full bg-slate-100">
    @php
        $company = company();
    @endphp

    <div class="flex min-h-screen">
        {{-- Panel branding --}}
        <div class="relative hidden w-1/2 overflow-hidden bg-gradient-to-br from-brand-900 via-brand-800 to-brand-950 lg:flex lg:flex-col lg:justify-between">
            <div class="pointer-events-none absolute inset-0">
                <div class="absolute -left-24 top-10 h-72 w-72 rounded-full bg-accent-500/20 blur-3xl"></div>
                <div class="absolute -right-20 bottom-0 h-80 w-80 rounded-full bg-emerald-500/15 blur-3xl"></div>
                <div class="absolute inset-0 opacity-[0.07]"
                    style="background-image: radial-gradient(circle at 1px 1px, white 1px, transparent 0); background-size: 28px 28px;"></div>
            </div>

            <div class="relative p-10 xl:p-14">
                <div class="flex items-center gap-3">
                    @if ($company->hasLogo())
                        <img src="{{ route('company.logo') }}" alt="Logo {{ $company->name }}"
                            class="h-12 w-12 rounded-2xl bg-white object-contain p-1 ring-1 ring-white/25">
                    @else
                        <span class="grid h-12 w-12 place-items-center rounded-2xl bg-white/10 text-white ring-1 ring-white/20">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                                stroke-linecap="round" class="h-6 w-6">
                                <path d="M2.5 8.5a15 15 0 0119 0" />
                                <path d="M5.5 12a10.5 10.5 0 0113 0" />
                                <path d="M8.5 15.5a6 6 0 017 0" />
                                <circle cx="12" cy="19" r="1.2" fill="currentColor" stroke="none" />
                            </svg>
                        </span>
                    @endif
                    <div>
                        <p class="text-sm font-extrabold tracking-tight text-white">{{ $company->name }}</p>
                        <p class="text-[11px] font-medium text-brand-200">Sistem Pencatatan Keuangan</p>
                    </div>
                </div>

                <h1 class="mt-14 max-w-lg text-3xl font-extrabold leading-tight tracking-tight text-white xl:text-4xl">
                    Kelola kas RT/RW Net dengan <span class="text-accent-300">transparan</span> dan <span class="text-emerald-300">tanpa selisih</span>.
                </h1>
                <p class="mt-4 max-w-md text-sm leading-relaxed text-brand-100/80">
                    Pantau tagihan pelanggan, pembayaran transfer dan tunai, setoran petugas, honor kolektor, hingga laba bersih dalam satu dashboard.
                </p>

                <ul class="mt-10 space-y-3 text-sm text-brand-100/90">
                    @foreach ([
                        'Kas utama dan kas pegangan petugas terpisah otomatis',
                        'Honor dihitung dari nota tunai secara real-time',
                        'Audit selisih setoran per petugas',
                        'Laporan laba/rugi dan arus kas siap cetak',
                    ] as $feature)
                        <li class="flex items-start gap-2.5">
                            <span class="mt-0.5 grid h-5 w-5 shrink-0 place-items-center rounded-full bg-emerald-500/20 text-emerald-300">
                                <x-icon name="check" class="h-3.5 w-3.5" />
                            </span>
                            {{ $feature }}
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="relative p-10 text-[11px] text-brand-200/70 xl:p-14">
                &copy; {{ now()->year }} {{ $company->name }}. Dibangun untuk pengelola jaringan lingkungan.
            </div>
        </div>

        {{-- Form login --}}
        <div class="flex w-full flex-col justify-center px-5 py-10 sm:px-10 lg:w-1/2 xl:px-20">
            <div class="mx-auto w-full max-w-md">
                <div class="mb-8 flex items-center gap-3 lg:hidden">
                    @if ($company->hasLogo())
                        <img src="{{ route('company.logo') }}" alt="Logo {{ $company->name }}"
                            class="h-11 w-11 rounded-xl bg-white object-contain p-1 shadow-lg ring-1 ring-slate-200">
                    @else
                        <span class="grid h-11 w-11 place-items-center rounded-xl bg-brand-600 text-white shadow-lg shadow-brand-600/25">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                                stroke-linecap="round" class="h-6 w-6">
                                <path d="M2.5 8.5a15 15 0 0119 0" />
                                <path d="M5.5 12a10.5 10.5 0 0113 0" />
                                <path d="M8.5 15.5a6 6 0 017 0" />
                                <circle cx="12" cy="19" r="1.2" fill="currentColor" stroke="none" />
                            </svg>
                        </span>
                    @endif
                    <div>
                        <p class="text-sm font-extrabold tracking-tight text-slate-900">{{ $company->name }}</p>
                        <p class="text-[11px] text-slate-500">Sistem Pencatatan Keuangan</p>
                    </div>
                </div>

                <h2 class="text-2xl font-extrabold tracking-tight text-slate-900">Masuk ke akun Anda</h2>
                <p class="mt-1 text-sm text-slate-500">Gunakan email dan kata sandi yang diberikan admin.</p>

                <div class="mt-6">
                    <x-alerts />
                </div>

                <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-5">
                    @csrf

                    <div>
                        <label for="email" class="label">Email</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                            autocomplete="username" placeholder="nama@email.com" class="input @error('email') border-brand-400 @enderror">
                    </div>

                    <div>
                        <label for="password" class="label">Kata Sandi</label>
                        <input id="password" type="password" name="password" required autocomplete="current-password"
                            placeholder="••••••••" class="input @error('password') border-brand-400 @enderror">
                    </div>

                    <label class="flex items-center gap-2 text-sm font-medium text-slate-600">
                        <input type="checkbox" name="remember" value="1"
                            class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                        Ingat saya di perangkat ini
                    </label>

                    <button type="submit" class="btn-primary w-full">
                        <x-icon name="logout" class="h-4 w-4 -scale-x-100" />
                        Masuk
                    </button>
                </form>

                @if (empty($hasAccounts))
                    <div class="mt-6 rounded-2xl border border-brand-200 bg-brand-50 p-4 text-xs text-brand-800">
                        <p class="flex items-center gap-2 font-bold">
                            <x-icon name="warning" class="h-4 w-4" /> Belum ada akun di database
                        </p>
                        <p class="mt-1.5 leading-relaxed">
                            Jalankan perintah berikut pada terminal proyek untuk memulihkan akun demo:
                        </p>
                        <code class="mt-2 block rounded-lg bg-white px-2.5 py-2 font-mono text-[11px] text-brand-900 ring-1 ring-brand-200">php artisan simkeu:akun --demo</code>
                        <p class="mt-1.5 text-[11px] text-brand-700">
                            Bila tabel belum ada, jalankan dulu: <span class="font-mono">php artisan migrate --seed</span>
                        </p>
                    </div>
                @endif

                <div class="mt-6 rounded-2xl border border-dashed border-slate-300 bg-white/70 p-4">
                    <p class="text-[11px] font-bold uppercase tracking-wide text-slate-500">Akun demo (hasil seeder)</p>
                    <div class="mt-2 space-y-1.5 text-xs text-slate-600">
                        <p class="flex items-center justify-between gap-2"><span class="font-semibold">Admin</span><code class="rounded bg-slate-100 px-1.5 py-0.5">admin@simkeu.test / password</code></p>
                        <p class="flex items-center justify-between gap-2"><span class="font-semibold">Petugas</span><code class="rounded bg-slate-100 px-1.5 py-0.5">budi@simkeu.test / password</code></p>
                        <p class="flex items-center justify-between gap-2"><span class="font-semibold">Petugas</span><code class="rounded bg-slate-100 px-1.5 py-0.5">sari@simkeu.test / password</code></p>
                    </div>
                </div>

                <p class="mt-6 text-center text-[11px] text-slate-400">
                    &copy; {{ now()->year }} {{ $company->name }}
                </p>
            </div>
        </div>
    </div>
</body>

</html>
