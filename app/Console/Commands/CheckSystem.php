<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Throwable;

class CheckSystem extends Command
{
    protected $signature = 'simkeu:cek
                            {--bersihkan : Hapus sesi yang sudah kedaluwarsa dari tabel sessions}';

    protected $description = 'Periksa konfigurasi sesi, CSRF, cache, dan storage untuk mencegah error 419 Page Expired';

    /** @var array<int, array{0:string, 1:string, 2:string, 3:string}> */
    private array $results = [];

    public function handle(): int
    {
        $this->newLine();
        $this->line('  <fg=white;options=bold>SIMKEU — Pemeriksaan Sistem</>');
        $this->line('  <fg=gray>Mendeteksi penyebab umum "419 Page Expired"</>');
        $this->newLine();

        $this->checkAppKey();
        $this->checkSessionDriver();
        $this->checkSessionLifetime();
        $this->checkCookieSettings();
        $this->checkCacheStore();
        $this->checkStorage();
        $this->checkConfigCache();
        $this->checkCsrfRoute();
        $this->checkUploadLimits();
        $this->checkAppUrl();

        if ($this->option('bersihkan')) {
            $this->pruneSessions();
        }

        $this->renderTable();

        $critical = collect($this->results)->where('0', 'error')->count();

        if ($critical > 0) {
            $this->newLine();
            $this->error("Ditemukan {$critical} masalah kritis. Perbaiki agar pengguna tidak terkena 419.");

            return self::FAILURE;
        }

        $this->newLine();
        $this->info('Semua pemeriksaan kritis lolos — konfigurasi sesi & CSRF sehat.');

        return self::SUCCESS;
    }

    private function add(string $status, string $label, string $detail, string $fix = ''): void
    {
        $this->results[] = [$status, $label, $detail, $fix];
    }

    private function checkAppKey(): void
    {
        $key = (string) config('app.key');

        if ($key === '') {
            $this->add('error', 'APP_KEY', 'Belum diatur — sesi & cookie tidak bisa dienkripsi', 'php artisan key:generate');

            return;
        }

        $this->add('ok', 'APP_KEY', 'Tersedia ('.strlen($key).' karakter)');
    }

    private function checkSessionDriver(): void
    {
        $driver = (string) config('session.driver');

        if ($driver !== 'database') {
            $this->add('ok', 'Session driver', $driver.' (tidak memerlukan tabel)');

            return;
        }

        try {
            if (! Schema::hasTable('sessions')) {
                $this->add(
                    'error',
                    'Session driver',
                    'database — tabel "sessions" TIDAK ADA (semua form akan 419)',
                    'php artisan migrate --force',
                );

                return;
            }

            $count = DB::table('sessions')->count();
            $this->add('ok', 'Session driver', "database — tabel siap ({$count} sesi aktif)");
        } catch (Throwable $e) {
            $this->add(
                'error',
                'Session driver',
                'database tidak dapat diakses: '.$this->shorten($e->getMessage()),
                'Periksa kredensial DB pada .env, atau set SESSION_DRIVER=file',
            );
        }
    }

    private function checkSessionLifetime(): void
    {
        $lifetime = (int) config('session.lifetime');
        $minutes = $lifetime;

        if ($minutes < 60) {
            $this->add(
                'warn',
                'Session lifetime',
                "{$minutes} menit — terlalu singkat, pengguna mudah kena 419",
                'Set SESSION_LIFETIME=480 pada .env lalu php artisan config:clear',
            );

            return;
        }

        $this->add('ok', 'Session lifetime', "{$minutes} menit (".round($minutes / 60, 1).' jam)');
    }

    private function checkCookieSettings(): void
    {
        $secure = config('session.secure');
        $scheme = parse_url((string) config('app.url'), PHP_URL_SCHEME) ?: 'http';
        $sameSite = (string) config('session.same_site');

        if ($secure === true && $scheme === 'http') {
            $this->add(
                'error',
                'Cookie secure',
                'Dipaksa true padahal APP_URL memakai http — cookie tidak akan dikirim (419 terus-menerus)',
                'Set SESSION_SECURE_COOKIE=null pada .env, lalu php artisan config:clear',
            );
        } else {
            $label = $secure === null ? 'otomatis' : ($secure ? 'aktif' : 'nonaktif');
            $this->add('ok', 'Cookie secure', "{$label} (skema aplikasi: {$scheme})");
        }

        if (! in_array($sameSite, ['lax', 'strict'], true)) {
            $this->add(
                'warn',
                'Cookie SameSite',
                $sameSite.' — sebaiknya "lax" agar navigasi biasa tidak kehilangan sesi',
                'Set SESSION_SAME_SITE=lax pada .env',
            );
        } else {
            $this->add('ok', 'Cookie SameSite', $sameSite);
        }

        $domain = config('session.domain');

        if ($domain) {
            $host = parse_url((string) config('app.url'), PHP_URL_HOST);

            if ($host && ! str_ends_with((string) $host, ltrim((string) $domain, '.'))) {
                $this->add(
                    'warn',
                    'Cookie domain',
                    "{$domain} tidak cocok dengan host APP_URL ({$host})",
                    'Set SESSION_DOMAIN=null agar mengikuti host yang dipakai',
                );
            } else {
                $this->add('ok', 'Cookie domain', (string) $domain);
            }
        } else {
            $this->add('ok', 'Cookie domain', 'otomatis mengikuti host');
        }
    }

    private function checkCacheStore(): void
    {
        $store = (string) config('cache.default');

        try {
            $key = 'simkeu:cek:'.uniqid();
            Cache::put($key, 'ok', 5);
            $value = Cache::get($key);
            Cache::forget($key);

            if ($value !== 'ok') {
                throw new \RuntimeException('nilai tidak kembali dari cache');
            }

            $this->add('ok', 'Cache store', $store.' — dapat dibaca & ditulis');
        } catch (Throwable $e) {
            $this->add(
                'error',
                'Cache store',
                $store.' gagal: '.$this->shorten($e->getMessage()),
                'Jalankan php artisan migrate --force atau set CACHE_STORE=file',
            );
        }
    }

    private function checkStorage(): void
    {
        $paths = [
            'storage/framework/views' => storage_path('framework/views'),
            'storage/framework/sessions' => storage_path('framework/sessions'),
            'storage/logs' => storage_path('logs'),
            'bootstrap/cache' => base_path('bootstrap/cache'),
        ];

        $failures = [];

        foreach ($paths as $label => $path) {
            if (! is_dir($path)) {
                @mkdir($path, 0755, true);
            }

            if (! is_dir($path) || ! is_writable($path)) {
                $failures[] = $label;
            }
        }

        if ($failures) {
            $this->add(
                'error',
                'Folder writable',
                'Tidak dapat ditulis: '.implode(', ', $failures),
                'Perbaiki izin folder (Linux: chmod -R 775 storage bootstrap/cache)',
            );

            return;
        }

        $this->add('ok', 'Folder writable', 'views, sessions, logs, bootstrap/cache dapat ditulis');
    }

    private function checkConfigCache(): void
    {
        $cached = app()->configurationIsCached();

        if ($cached) {
            $this->add(
                'warn',
                'Config cache',
                'Aktif — perubahan .env tidak terbaca sampai cache dibersihkan',
                'php artisan config:clear (atau php artisan config:cache setelah mengubah .env)',
            );

            return;
        }

        $this->add('ok', 'Config cache', 'Tidak aktif — .env dibaca langsung');
    }

    private function checkCsrfRoute(): void
    {
        if (! Route::has('csrf.token')) {
            $this->add(
                'error',
                'Endpoint CSRF',
                'Rute /csrf-token tidak terdaftar — mekanisme perpanjang sesi tidak berjalan',
                'Pastikan routes/web.php memuat rute csrf.token',
            );

            return;
        }

        $this->add('ok', 'Endpoint CSRF', '/csrf-token tersedia (perpanjang sesi otomatis)');
    }

    private function checkUploadLimits(): void
    {
        $post = $this->toBytes((string) ini_get('post_max_size'));
        $upload = $this->toBytes((string) ini_get('upload_max_filesize'));

        if ($post <= 0 || $upload <= 0) {
            $this->add('warn', 'Batas upload', 'post_max_size/upload_max_filesize tidak terbaca');

            return;
        }

        if ($post < 4 * 1024 * 1024) {
            $this->add(
                'warn',
                'Batas upload',
                'post_max_size '.ini_get('post_max_size').' — unggahan besar dapat menggagalkan POST (419)',
                'Naikkan post_max_size & upload_max_filesize di php.ini (minimal 8M)',
            );

            return;
        }

        $this->add(
            'ok',
            'Batas upload',
            'post_max_size '.ini_get('post_max_size').', upload_max_filesize '.ini_get('upload_max_filesize'),
        );
    }

    private function checkAppUrl(): void
    {
        $url = (string) config('app.url');
        $host = parse_url($url, PHP_URL_HOST);

        if (! $host) {
            $this->add('warn', 'APP_URL', 'Tidak valid: '.$url, 'Set APP_URL=http://localhost:8000 pada .env');

            return;
        }

        $this->add(
            'ok',
            'APP_URL',
            $url.' — pastikan aplikasi diakses lewat host yang sama agar cookie sesi konsisten',
        );
    }

    private function pruneSessions(): void
    {
        try {
            $lifetime = (int) config('session.lifetime') * 60;
            $deleted = DB::table('sessions')
                ->where('last_activity', '<', now()->getTimestamp() - $lifetime)
                ->delete();

            $this->newLine();
            $this->line("  <fg=green>✓</> {$deleted} sesi kedaluwarsa dihapus.");
        } catch (Throwable $e) {
            $this->newLine();
            $this->line('  <fg=yellow>!</> Gagal membersihkan sesi: '.$this->shorten($e->getMessage()));
        }
    }

    private function renderTable(): void
    {
        $this->table(
            ['Status', 'Pemeriksaan', 'Detail'],
            collect($this->results)->map(fn (array $row) => [
                match ($row[0]) {
                    'ok' => '<fg=green;options=bold>OK</>',
                    'warn' => '<fg=yellow;options=bold>PERHATIAN</>',
                    default => '<fg=red;options=bold>GAGAL</>',
                },
                $row[1],
                $row[2],
            ])->all(),
        );

        $fixes = collect($this->results)->filter(fn (array $row) => $row[3] !== '');

        if ($fixes->isNotEmpty()) {
            $this->newLine();
            $this->line('  <fg=white;options=bold>Langkah perbaikan:</>');

            foreach ($fixes as $row) {
                $this->line("   • [{$row[1]}] {$row[3]}");
            }
        }
    }

    private function toBytes(string $value): int
    {
        $value = trim($value);

        if ($value === '' || $value === '-1') {
            return 0;
        }

        $unit = strtolower(substr($value, -1));
        $number = (int) $value;

        return match ($unit) {
            'g' => $number * 1024 * 1024 * 1024,
            'm' => $number * 1024 * 1024,
            'k' => $number * 1024,
            default => $number,
        };
    }

    private function shorten(string $message): string
    {
        return mb_strimwidth(preg_replace('/\s+/', ' ', $message) ?? '', 0, 110, '…');
    }
}
