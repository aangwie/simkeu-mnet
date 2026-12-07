<?php

namespace App\Services;

use Illuminate\Support\Facades\Artisan;

class SystemService
{
    /**
     * Jalankan migrasi database (--force untuk lingkungan produksi).
     *
     * @return array{success: bool, title: string, command: string, output: string}
     */
    public function migrate(): array
    {
        return $this->artisan('migrate', ['--force' => true], 'php artisan migrate --force', 'Migrasi Database');
    }

    /**
     * Bersihkan seluruh cache aplikasi.
     *
     * @return array{success: bool, title: string, command: string, output: string}
     */
    public function clearCache(): array
    {
        $commands = [
            ['optimize:clear', [], 'php artisan optimize:clear'],
            ['cache:clear', [], 'php artisan cache:clear'],
            ['config:clear', [], 'php artisan config:clear'],
            ['route:clear', [], 'php artisan route:clear'],
            ['view:clear', [], 'php artisan view:clear'],
        ];

        $blocks = [];
        $success = true;

        foreach ($commands as [$command, $params, $label]) {
            $result = $this->artisan($command, $params, $label, 'Bersihkan Cache');
            $success = $success && $result['success'];
            $blocks[] = '$ '.$label."\n".$result['output'];
        }

        return [
            'success' => $success,
            'title' => 'Bersihkan Cache',
            'command' => 'php artisan optimize:clear && cache:clear && config:clear && route:clear && view:clear',
            'output' => implode("\n\n", $blocks),
        ];
    }

    /**
     * Buat symlink public/storage -> storage/app/public.
     *
     * @return array{success: bool, title: string, command: string, output: string}
     */
    public function symlink(): array
    {
        $link = public_path('storage');
        $target = storage_path('app/public');
        $lines = [];

        if (! is_dir($target)) {
            @mkdir($target, 0755, true);
            $lines[] = 'Folder tujuan dibuat: '.$this->relative($target);
        }

        if (is_link($link) && ! file_exists($link)) {
            @unlink($link);
            $lines[] = 'Symlink lama yang rusak dihapus.';
        }

        if (is_link($link) && file_exists($link)) {
            $lines[] = 'Symlink sudah ada: '.$this->relative($link).' -> '.$this->relative((string) readlink($link));
        }

        $result = $this->artisan('storage:link', ['--force' => true], 'php artisan storage:link --force', 'Buat Symlink Storage');

        $lines[] = '$ php artisan storage:link --force';
        $lines[] = $result['output'];

        $verified = is_link($link) || file_exists($link);
        $lines[] = '';
        $lines[] = $verified
            ? 'Verifikasi: OK, public/storage dapat diakses.'
            : 'Verifikasi: GAGAL, public/storage belum terbentuk. Di Windows aktifkan Developer Mode atau jalankan terminal sebagai Administrator.';

        return [
            'success' => $result['success'] && $verified,
            'title' => 'Buat Symlink Storage',
            'command' => 'php artisan storage:link --force',
            'output' => implode("\n", array_filter($lines, fn ($line) => $line !== '')),
        ];
    }

    /**
     * @return array{success: bool, title: string, command: string, output: string}
     */
    private function artisan(string $command, array $params, string $label, string $title): array
    {
        try {
            $exitCode = Artisan::call($command, $params);
            $output = trim(Artisan::output());

            return [
                'success' => $exitCode === 0,
                'title' => $title,
                'command' => $label,
                'output' => $output !== '' ? $output : 'Perintah selesai tanpa output.',
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'title' => $title,
                'command' => $label,
                'output' => 'Gagal: '.$e->getMessage(),
            ];
        }
    }

    private function relative(string $path): string
    {
        return str_replace(base_path().DIRECTORY_SEPARATOR, '', $path);
    }
}
