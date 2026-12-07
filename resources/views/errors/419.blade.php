<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Sesi Berakhir (419) &middot; {{ config('app.name') }}</title>
    <style>
        :root {
            --brand-600: #dc2626;
            --brand-700: #b91c1c;
            --brand-900: #7f1d1d;
            --accent-400: #fb923c;
            --accent-500: #f97316;
            --emerald-500: #10b981;
        }

        * {
            box-sizing: border-box;
        }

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
            -webkit-text-size-adjust: 100%;
        }

        .card {
            width: 100%;
            max-width: 560px;
            background: #fff;
            border-radius: 20px;
            box-shadow: 0 1px 2px rgba(15, 23, 42, .05), 0 24px 48px -24px rgba(15, 23, 42, .28);
            overflow: hidden;
        }

        .top {
            background: linear-gradient(135deg, var(--brand-700), var(--brand-900));
            padding: 28px 28px 24px;
            color: #fff;
            position: relative;
            overflow: hidden;
        }

        .top::after {
            content: '';
            position: absolute;
            right: -40px;
            top: -50px;
            width: 170px;
            height: 170px;
            border-radius: 50%;
            background: rgba(249, 115, 22, .28);
            filter: blur(28px);
        }

        .badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(255, 255, 255, .14);
            border: 1px solid rgba(255, 255, 255, .22);
            padding: 5px 12px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: .08em;
            text-transform: uppercase;
        }

        h1 {
            position: relative;
            margin: 16px 0 0;
            font-size: 22px;
            line-height: 1.3;
            font-weight: 800;
            letter-spacing: -.01em;
        }

        .code {
            position: relative;
            font-size: 13px;
            color: #fecaca;
            margin-top: 6px;
            font-weight: 600;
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

        .notice {
            display: flex;
            gap: 10px;
            background: #fff7ed;
            border: 1px solid #fed7aa;
            border-radius: 12px;
            padding: 12px 14px;
            font-size: 12.5px;
            color: #9a3412;
            line-height: 1.6;
            margin-bottom: 18px;
        }

        .notice strong {
            display: block;
            margin-bottom: 2px;
        }

        .actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 4px;
        }

        a.btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            flex: 1 1 180px;
            padding: 11px 18px;
            border-radius: 12px;
            font-size: 13.5px;
            font-weight: 700;
            text-decoration: none;
            transition: background .15s ease, transform .15s ease;
        }

        a.primary {
            background: var(--brand-600);
            color: #fff;
            box-shadow: 0 8px 16px -8px rgba(220, 38, 38, .6);
        }

        a.primary:hover {
            background: var(--brand-700);
        }

        a.secondary {
            background: #fff;
            color: #334155;
            border: 1px solid #cbd5e1;
        }

        a.secondary:hover {
            background: #f8fafc;
        }

        .countdown {
            margin-top: 18px;
            font-size: 12px;
            color: #94a3b8;
            text-align: center;
        }

        .countdown b {
            color: var(--brand-700);
        }

        .foot {
            margin-top: 18px;
            padding-top: 16px;
            border-top: 1px dashed #e2e8f0;
            font-size: 11.5px;
            color: #94a3b8;
            line-height: 1.6;
        }

        code {
            background: #f1f5f9;
            padding: 1px 5px;
            border-radius: 5px;
            font-size: 11.5px;
            color: #0f172a;
        }

        @media (max-width: 480px) {
            .top,
            .body {
                padding-left: 20px;
                padding-right: 20px;
            }

            h1 {
                font-size: 19px;
            }
        }
    </style>
</head>

<body>
    <div class="card">
        <div class="top">
            <span class="badge">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"
                    stroke-linecap="round">
                    <circle cx="12" cy="12" r="9" />
                    <path d="M12 7.5v5.5M12 16.2v.2" />
                </svg>
                419 Page Expired
            </span>
            <h1>Sesi Anda Telah Berakhir</h1>
            <p class="code">Halaman ini kedaluwarsa karena tidak ada aktivitas dalam waktu cukup lama.</p>
        </div>

        <div class="body">
            <p>{{ $message ?? 'Sesi Anda telah berakhir. Silakan kirim ulang — isian Anda sudah kami simpan.' }}</p>

            <div class="notice">
                <span aria-hidden="true">💡</span>
                <span>
                    <strong>Tenang, tidak ada data yang hilang.</strong>
                    Isian formulir Anda sudah disimpan dan akan muncul kembali pada halaman sebelumnya.
                    Cukup tekan tombol di bawah lalu kirim ulang.
                </span>
            </div>

            <div class="actions">
                <a class="btn primary" href="{{ url()->previous() !== url()->current() ? url()->previous() : route('dashboard') }}">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"
                        stroke-linecap="round">
                        <path d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" />
                    </svg>
                    Kembali &amp; Kirim Ulang
                </a>
                <a class="btn secondary" href="{{ route('dashboard') }}">Ke Dashboard</a>
            </div>

            <p class="countdown">
                Mengalihkan otomatis dalam <b><span id="sisa">10</span> detik</b>...
            </p>

            <div class="foot">
                Sesi diperpanjang otomatis selama halaman masih terbuka. Bila masalah ini sering terjadi,
                jalankan <code>php artisan simkeu:cek</code> untuk memeriksa konfigurasi sesi &amp; CSRF.
            </div>
        </div>
    </div>

    <script>
        (function () {
            var target = @json(url()->previous() !== url()->current() ? url()->previous() : route('dashboard'));
            var el = document.getElementById('sisa');
            var left = 10;

            var timer = setInterval(function () {
                left -= 1;

                if (el) {
                    el.textContent = String(Math.max(left, 0));
                }

                if (left <= 0) {
                    clearInterval(timer);
                    window.location.href = target;
                }
            }, 1000);
        })();
    </script>
</body>

</html>
