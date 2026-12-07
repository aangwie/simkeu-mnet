<!DOCTYPE html>
<html lang="id" class="h-full">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="csrf-token-endpoint" content="{{ route('csrf.token') }}">
    <meta name="theme-color" content="#991b1b">
    <meta name="description" content="Sistem pencatatan keuangan RT/RW Net: tagihan, pembayaran, setoran petugas, honor, dan laporan kas.">
    <link rel="icon" href="{{ company_favicon_url() }}" sizes="any">
    <link rel="apple-touch-icon" href="{{ company_favicon_url() }}">
    <title>@yield('title', 'Dashboard') &middot; {{ company_name() }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

@php
    $user = auth()->user();
    $isAdmin = $user?->isAdmin();
    $company = company();

    $pendingDepositsCount = $isAdmin
        ? \App\Models\CollectorDeposit::query()->where('status', 'pending')->count()
        : 0;

    $groups = $isAdmin
        ? [
            'Menu Utama' => [
                ['label' => 'Dashboard', 'route' => 'dashboard', 'icon' => 'home', 'active' => 'dashboard'],
                ['label' => 'Pelanggan', 'route' => 'customers.index', 'icon' => 'users', 'active' => 'customers.*'],
                ['label' => 'Tagihan', 'route' => 'invoices.index', 'icon' => 'document', 'active' => 'invoices.*'],
                ['label' => 'Pembayaran', 'route' => 'payments.index', 'icon' => 'wallet', 'active' => 'payments.*'],
            ],
            'Keuangan' => [
                ['label' => 'Setoran Kas', 'route' => 'deposits.index', 'icon' => 'deposit', 'active' => 'deposits.*', 'badge' => $pendingDepositsCount],
                ['label' => 'Honor Petugas', 'route' => 'payroll.index', 'icon' => 'banknotes', 'active' => 'payroll.*'],
                ['label' => 'Pengeluaran', 'route' => 'expenses.index', 'icon' => 'credit-card', 'active' => 'expenses.*'],
                ['label' => 'Buku Kas', 'route' => 'ledger.index', 'icon' => 'calculator', 'active' => 'ledger.*'],
            ],
            'Laporan' => [
                ['label' => 'Laporan Keuangan', 'route' => 'reports.index', 'icon' => 'chart', 'active' => 'reports.index'],
                ['label' => 'Arus Kas', 'route' => 'reports.cashflow', 'icon' => 'arrow-down', 'active' => 'reports.cashflow'],
                ['label' => 'Audit Setoran', 'route' => 'reports.audit', 'icon' => 'shield', 'active' => 'reports.audit'],
                ['label' => 'Rekap Petugas', 'route' => 'reports.collectors', 'icon' => 'sparkles', 'active' => 'reports.collectors'],
            ],
            'Manajemen' => [
                ['label' => 'Data Petugas', 'route' => 'collectors.index', 'icon' => 'user-circle', 'active' => 'collectors.*'],
                ['label' => 'Data Perusahaan', 'route' => 'company.index', 'icon' => 'building', 'active' => 'company.*'],
                ['label' => 'Pengaturan', 'route' => 'settings.index', 'icon' => 'cog', 'active' => 'settings.*'],
            ],
        ]
        : [
            'Menu Utama' => [
                ['label' => 'Dashboard', 'route' => 'dashboard', 'icon' => 'home', 'active' => 'dashboard'],
                ['label' => 'Pelanggan Saya', 'route' => 'customers.index', 'icon' => 'users', 'active' => 'customers.*'],
                ['label' => 'Tagihan', 'route' => 'invoices.index', 'icon' => 'document', 'active' => 'invoices.*'],
                ['label' => 'Pembayaran', 'route' => 'payments.index', 'icon' => 'wallet', 'active' => 'payments.*'],
            ],
            'Keuangan' => [
                ['label' => 'Setoran Kas', 'route' => 'deposits.index', 'icon' => 'deposit', 'active' => 'deposits.*'],
                ['label' => 'Honor Saya', 'route' => 'payroll.index', 'icon' => 'banknotes', 'active' => 'payroll.*'],
                ['label' => 'Pengeluaran', 'route' => 'expenses.index', 'icon' => 'credit-card', 'active' => 'expenses.*'],
            ],
            'Laporan' => [
                ['label' => 'Rekap Penagihan', 'route' => 'reports.collectors', 'icon' => 'chart', 'active' => 'reports.collectors'],
            ],
        ];
@endphp

<body class="min-h-full">
    <script>
        // Terapkan status sidebar sebelum render agar tidak berkedip.
        try {
            if (localStorage.getItem('simkeu-sidebar') === 'collapsed') {
                document.documentElement.classList.add('sidebar-collapsed');
            }
        } catch (error) {}
    </script>

    <div class="app-shell min-h-screen">
        {{-- Overlay sidebar mobile --}}
        <div id="sidebar-overlay" class="fixed inset-0 z-40 hidden bg-slate-900/60 backdrop-blur-sm lg:hidden"></div>

        {{-- Sidebar --}}
        <aside id="app-sidebar"
            class="app-sidebar no-print fixed inset-y-0 left-0 z-50 flex -translate-x-full flex-col bg-gradient-to-b from-brand-900 via-brand-800 to-brand-950 transition-transform duration-300 ease-out lg:translate-x-0">
            <div class="pointer-events-none absolute inset-0 overflow-hidden">
                <div class="absolute -right-10 -top-16 h-48 w-48 rounded-full bg-accent-500/20 blur-2xl"></div>
                <div class="absolute -bottom-20 -left-10 h-56 w-56 rounded-full bg-emerald-500/10 blur-2xl"></div>
            </div>

            <div class="sidebar-brand relative flex items-center gap-3 px-4 py-5">
                @if ($company->hasLogo())
                    <img src="{{ route('company.logo') }}" alt="Logo {{ $company->name }}"
                        class="h-11 w-11 shrink-0 rounded-xl bg-white object-contain p-1 ring-1 ring-white/25">
                @else
                    <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-white/10 text-white ring-1 ring-white/20">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                            stroke-linecap="round" class="h-6 w-6">
                            <path d="M2.5 8.5a15 15 0 0119 0" />
                            <path d="M5.5 12a10.5 10.5 0 0113 0" />
                            <path d="M8.5 15.5a6 6 0 017 0" />
                            <circle cx="12" cy="19" r="1.2" fill="currentColor" stroke="none" />
                        </svg>
                    </span>
                @endif
                <div class="sidebar-brand-text min-w-0 flex-1">
                    <p class="truncate text-sm font-extrabold tracking-tight text-white">{{ $company->name }}</p>
                    <p class="truncate text-[11px] font-medium text-brand-200">Pencatatan Keuangan</p>
                </div>

                {{-- Minimize / maximize (desktop) --}}
                <button type="button" data-sidebar-collapse
                    class="hidden rounded-lg p-2 text-brand-200 transition hover:bg-white/10 hover:text-white lg:block"
                    aria-label="Perkecil atau perbesar sidebar" title="Perkecil / perbesar sidebar">
                    <x-icon name="minimize" class="sidebar-collapse-icon-collapse h-4.5 w-4.5" />
                    <x-icon name="maximize" class="sidebar-collapse-icon-expand h-4.5 w-4.5" />
                </button>

                <button type="button" data-sidebar-toggle class="ml-auto rounded-lg p-2 text-brand-100 hover:bg-white/10 lg:hidden" aria-label="Tutup menu">
                    <x-icon name="x" class="h-5 w-5" />
                </button>
            </div>

            <nav class="sidebar-nav relative flex-1 space-y-4 overflow-y-auto overflow-x-hidden px-3 pb-6 scrollbar-none">
                @foreach ($groups as $groupLabel => $items)
                    <div class="sidebar-group">
                        <p class="sidebar-group-label mb-1.5 px-3 text-[10px] font-bold uppercase tracking-[0.14em] text-brand-300/80">{{ $groupLabel }}</p>
                        <div class="space-y-1">
                            @foreach ($items as $item)
                                @php $isActive = request()->routeIs($item['active']); @endphp
                                <a href="{{ route($item['route']) }}" title="{{ $item['label'] }}"
                                    class="nav-link {{ $isActive ? 'nav-link-active' : '' }}">
                                    <x-icon :name="$item['icon']" class="h-5 w-5 shrink-0 {{ $isActive ? 'text-accent-300' : 'text-brand-300' }}" />
                                    <span class="sidebar-label flex-1 truncate">{{ $item['label'] }}</span>
                                    @if (! empty($item['badge']))
                                        <span class="sidebar-badge rounded-full bg-accent-500 px-1.5 py-0.5 text-[10px] font-extrabold text-white">{{ $item['badge'] }}</span>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </nav>

            <div class="relative border-t border-white/10 p-3">
                <div class="sidebar-user flex items-center gap-3 rounded-xl bg-white/5 p-3 ring-1 ring-white/10">
                    <x-avatar :name="$user->name ?? 'User'" size="sm" color="orange" />
                    <div class="sidebar-user-meta min-w-0 flex-1">
                        <p class="truncate text-xs font-bold text-white">{{ $user->name ?? '-' }}</p>
                        <p class="truncate text-[10px] text-brand-200">{{ $user->role_label ?? '' }}</p>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="rounded-lg p-2 text-brand-200 transition hover:bg-white/10 hover:text-white" title="Keluar">
                            <x-icon name="logout" class="h-4 w-4" />
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        {{-- Konten --}}
        <div class="flex min-h-screen flex-col">
            <header class="no-print sticky top-0 z-30 border-b border-slate-200/80 bg-white/85 backdrop-blur">
                <div class="flex h-16 items-center gap-3 px-4 sm:px-6 lg:px-8">
                    <button type="button" data-sidebar-toggle
                        class="rounded-xl border border-slate-200 p-2 text-slate-600 transition hover:bg-slate-50 lg:hidden"
                        aria-label="Buka menu">
                        <x-icon name="menu" class="h-5 w-5" />
                    </button>

                    <button type="button" data-sidebar-collapse
                        class="hidden rounded-xl border border-slate-200 p-2 text-slate-600 transition hover:bg-slate-50 lg:block"
                        aria-label="Perkecil atau perbesar sidebar" title="Perkecil / perbesar sidebar">
                        <x-icon name="minimize" class="sidebar-collapse-icon-collapse h-5 w-5" />
                        <x-icon name="maximize" class="sidebar-collapse-icon-expand h-5 w-5" />
                    </button>

                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-bold text-slate-800">@yield('title', 'Dashboard')</p>
                        <p class="hidden truncate text-[11px] text-slate-500 sm:block">{{ now()->translatedFormat('l, d F Y') }}</p>
                    </div>

                    <a href="{{ route('payments.create') }}" class="btn-accent btn-sm hidden sm:inline-flex">
                        <x-icon name="plus" class="h-4 w-4" />
                        Catat Pembayaran
                    </a>

                    @if ($isAdmin)
                        <a href="{{ route('deposits.index', ['status' => 'pending']) }}"
                            class="relative rounded-xl border border-slate-200 p-2 text-slate-600 transition hover:bg-slate-50"
                            title="Setoran menunggu verifikasi">
                            <x-icon name="bell" class="h-5 w-5" />
                            @if ($pendingDepositsCount > 0)
                                <span class="absolute -right-1 -top-1 grid h-5 min-w-5 place-items-center rounded-full bg-brand-600 px-1 text-[10px] font-extrabold text-white">
                                    {{ $pendingDepositsCount }}
                                </span>
                            @endif
                        </a>
                    @endif

                    <div class="relative" data-dropdown>
                        <button type="button" data-dropdown-trigger
                            class="flex items-center gap-2 rounded-xl border border-slate-200 py-1.5 pl-1.5 pr-2 transition hover:bg-slate-50">
                            <x-avatar :name="$user->name ?? 'User'" size="sm" />
                            <span class="hidden max-w-32 truncate text-xs font-bold text-slate-700 md:block">{{ $user->name ?? '-' }}</span>
                            <x-icon name="chevron-down" class="h-4 w-4 text-slate-400" />
                        </button>

                        <div data-dropdown-menu
                            class="absolute right-0 mt-2 hidden w-60 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl">
                            <div class="border-b border-slate-100 px-4 py-3">
                                <p class="truncate text-sm font-bold text-slate-800">{{ $user->name ?? '-' }}</p>
                                <p class="truncate text-xs text-slate-500">{{ $user->email ?? '' }}</p>
                                <div class="mt-2">
                                    <x-badge :color="$isAdmin ? 'red' : 'orange'" dot>{{ $user->role_label ?? '' }}</x-badge>
                                </div>
                            </div>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="flex w-full items-center gap-2 px-4 py-3 text-left text-sm font-semibold text-brand-700 transition hover:bg-brand-50">
                                    <x-icon name="logout" class="h-4 w-4" />
                                    Keluar dari sistem
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            <main class="flex-1 px-4 py-5 sm:px-6 sm:py-6 lg:px-8">
                <div class="mx-auto w-full max-w-[1500px]">
                    <x-alerts />
                    @yield('content')
                </div>
            </main>

            <footer class="no-print border-t border-slate-200/80 px-4 py-4 text-center text-[11px] text-slate-400 sm:px-6 lg:px-8">
                &copy; {{ now()->year }} {{ $company->name }} &middot; Sistem pencatatan keuangan pelanggan internet lingkungan
            </footer>
        </div>
    </div>

    @stack('scripts')
</body>

</html>
