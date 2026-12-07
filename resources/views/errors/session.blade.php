<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Konfigurasi Sesi Bermasalah &middot; {{ config('app.name') }}</title>
    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            font-family: ui-sans-serif, system-ui, -apple-system, 'Segoe UI', Roboto, Arial, sans-serif;
            background: radial-gradient(circle at 15% 15%, #fee2e2 0%, #f1f5f9 45%, #f8fafc 100%);
            color: #1e293b;
        }

        .card {
            width: 100%;
            max-width: 620px;
            background: #fff;
            border-radius: 20px;
            box-shadow: 0 1px 2px rgba(15, 23, 42, .05), 0 24px 48px -24px rgba(15, 23, 42, .28);
            overflow: hidden;
        }

        .top {
            background: linear-gradient(135deg, #b91c1c, #7f1d1d);
            padding: 26px 28px;
            color: #fff;
        }

        .top h1 {
            margin: 0;
            font-size: 20px;
            font-weight: 800;
        }

        .top p {
            margin: 6px 0 0;
            font-size: 13px;
            color: #fecaca;
        }

        .body {
            padding: 24px 28px 28px;
        }

        p {
            margin: 0 0 14px;
            font-size: 14px;
            line-height: 1.65;
            color: #475569;
        }

        ol {
            margin: 0 0 18px;
            padding-left: 20px;
            font-size: 13.5px;
            line-height: 1.9;
            color: #475569;
        }

        pre {
            background: #0f172a;
            color: #e2e8f0;
            border-radius: 12px;
            padding: 14px 16px;
            font-size: 12.5px;
            overflow-x: auto;
            margin: 0 0 18px;
            line-height: 1.7;
        }

        pre .c { color: #94a3b8; }

        .actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        a.btn {
            flex: 1 1 180px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 11px 18px;
            border-radius: 12px;
            font-size: 13.5px;
            font-weight: 700;
            text-decoration: none;
        }

        a.primary {
            background: #dc2626;
            color: #fff;
        }

        a.secondary {
            background: #fff;
            color: #334155;
            border: 1px solid #cbd5e1;
        }

        .msg {
            background: #fef2f2;
            border: 1px solid #fecaca;
            border-radius: 12px;
            padding: 12px 14px;
            font-size: 12.5px;
            color: #991b1b;
            margin-bottom: 18px;
            word-break: break-word;
        }
    </style>
</head>

<body>
    <div class="card">
        <div class="top">
            <h1>Tabel Sesi Tidak Ditemukan</h1>
            <p>Aplikasi tidak dapat menyimpan sesi, sehingga semua form berakhir dengan 419.</p>
        </div>

        <div class="body">
            <div class="msg">{{ $message ?? 'Tabel sessions/cache tidak ditemukan pada database.' }}</div>

            <p>Jalankan perintah berikut pada terminal proyek, lalu muat ulang halaman ini:</p>

            <pre><span class="c"># 1. Buat/perbarui tabel yang belum ada</span>
php artisan migrate --force

<span class="c"># 2. Pulihkan akun demo bila perlu</span>
php artisan simkeu:akun --demo

<span class="c"># 3. Periksa konfigurasi sesi &amp; CSRF</span>
php artisan simkeu:cek</pre>

            <ol>
                <li>Pastikan database pada <code>.env</code> (<code>DB_DATABASE</code>) sudah dibuat.</li>
                <li>Bila memakai <code>SESSION_DRIVER=database</code>, tabel <code>sessions</code> wajib ada.</li>
                <li>Alternatif cepat: set <code>SESSION_DRIVER=file</code> pada <code>.env</code>, lalu
                    <code>php artisan config:clear</code>.</li>
            </ol>

            <div class="actions">
                <a class="btn primary" href="{{ url()->current() }}">Muat Ulang Halaman</a>
                <a class="btn secondary" href="{{ route('login') }}">Ke Halaman Login</a>
            </div>
        </div>
    </div>
</body>

</html>
