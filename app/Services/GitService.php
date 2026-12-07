<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Process;

class GitService
{
    public const SETTING_REPO = 'git_repo_url';

    public const SETTING_BRANCH = 'git_branch';

    public const SETTING_TOKEN = 'git_token';

    /**
     * Pola token GitHub yang diterima (fine-grained PAT, classic, OAuth).
     */
    public const TOKEN_PATTERN = '/^(github_pat_[A-Za-z0-9_]{20,}|ghp_[A-Za-z0-9]{20,}|gho_[A-Za-z0-9]{20,}|github_pat_[A-Za-z0-9_]+)$/';

    public function isRepository(): bool
    {
        return is_dir(base_path('.git'));
    }

    /**
     * Informasi repositori saat ini untuk ditampilkan di halaman pengaturan.
     *
     * @return array<string, string|null>
     */
    public function info(): array
    {
        if (! $this->isRepository()) {
            return [
                'is_repository' => false,
                'branch' => null,
                'commit' => null,
                'message' => null,
                'remote' => null,
                'dirty' => null,
                'author' => null,
                'date' => null,
            ];
        }

        return [
            'is_repository' => true,
            'branch' => $this->run(['git', 'rev-parse', '--abbrev-ref', 'HEAD']),
            'commit' => $this->run(['git', 'rev-parse', '--short', 'HEAD']),
            'message' => $this->run(['git', 'log', '-1', '--pretty=%s']),
            'remote' => $this->run(['git', 'config', '--get', 'remote.origin.url']),
            'dirty' => $this->run(['git', 'status', '--porcelain']) !== '',
            'author' => $this->run(['git', 'log', '-1', '--pretty=%an']),
            'date' => $this->run(['git', 'log', '-1', '--pretty=%ad', '--date=format:%d %b %Y %H:%M']),
        ];
    }

    /**
     * Jalankan git pull dari repositori GitHub memakai personal access token.
     *
     * @return array{success: bool, title: string, command: string, output: string}
     */
    public function pull(?string $token = null, ?string $branch = null): array
    {
        $title = 'Git Pull dari GitHub';
        $branch = $branch ?: (Setting::get(self::SETTING_BRANCH) ?: 'main');
        $token = $token ?: Setting::get(self::SETTING_TOKEN);
        $repo = Setting::get(self::SETTING_REPO);

        $info = $this->info();
        $remote = $repo ?: ($info['remote'] ?? '');

        if (! $this->isRepository()) {
            return $this->result(false, $title, 'git pull', 'Folder proyek ini bukan repositori git (tidak ada folder .git).');
        }

        if (! $remote) {
            return $this->result(false, $title, 'git pull', 'URL repositori belum diatur. Isi kolom repositori terlebih dahulu.');
        }

        if ($token && ! preg_match(self::TOKEN_PATTERN, $token)) {
            return $this->result(false, $title, 'git pull', 'Format token tidak valid. Gunakan token GitHub dengan awalan "github_pat_...".');
        }

        $authUrl = $this->authenticatedUrl($remote, $token);
        $command = sprintf('git pull %s %s --ff-only --no-edit', $this->maskUrl($remote), $branch);

        // Simpan perubahan lokal agar terlihat di log sebelum pull.
        $dirty = trim($this->run(['git', 'status', '--porcelain']));

        $process = Process::path(base_path())
            ->timeout(180)
            ->run(['git', 'pull', $authUrl, $branch, '--ff-only', '--no-edit']);

        $output = trim($process->output()."\n".$process->errorOutput());
        $output = $this->maskSecret($output, $token, $authUrl);

        $lines = [];

        if ($dirty !== '') {
            $lines[] = 'Perhatian: ada perubahan lokal yang belum di-commit:';
            $lines[] = $dirty;
            $lines[] = '';
        }

        $lines[] = $output !== '' ? $output : 'Perintah selesai tanpa output.';

        if (! $process->successful()) {
            $lines[] = '';
            $lines[] = 'Exit code: '.$process->exitCode();

            $lines[] = match (true) {
                str_contains($output, 'Could not resolve host') => 'Server tidak dapat menjangkau github.com (DNS/jaringan). Periksa koneksi internet server.',
                str_contains($output, 'Authentication failed'),
                str_contains($output, 'could not read Username'),
                str_contains($output, 'Permission denied') => 'Autentikasi gagal. Periksa kembali token GitHub (butuh izin Contents: Read).',
                str_contains($output, 'Not possible to fast-forward') => 'Riwayat lokal berbeda dari remote. Lakukan commit atau reset manual sebelum pull.',
                default => 'Jika gagal karena konflik, selesaikan manual atau commit perubahan lokal terlebih dahulu.',
            };
        }

        return $this->result($process->successful(), $title, $command, implode("\n", $lines));
    }

    /**
     * Ubah URL repo menjadi URL dengan kredensial token (tidak disimpan permanen).
     */
    private function authenticatedUrl(string $url, ?string $token): string
    {
        if (! $token || ! str_starts_with($url, 'http')) {
            return $url;
        }

        $parts = parse_url($url);
        $host = $parts['host'] ?? 'github.com';
        $path = $parts['path'] ?? '';

        return "https://x-access-token:{$token}@{$host}{$path}";
    }

    private function maskUrl(string $url): string
    {
        return preg_replace('#//[^@/]+@#', '//***@', $url) ?? $url;
    }

    private function maskSecret(string $output, ?string $token, string $authUrl): string
    {
        $output = str_replace($authUrl, $this->maskUrl($authUrl), $output);

        if ($token) {
            $output = str_replace($token, 'github_pat_••••••••', $output);
        }

        return $output;
    }

    private function run(array $command): string
    {
        try {
            $process = Process::path(base_path())->timeout(30)->run($command);

            return trim($process->output());
        } catch (\Throwable) {
            return '';
        }
    }

    /**
     * @return array{success: bool, title: string, command: string, output: string}
     */
    private function result(bool $success, string $title, string $command, string $output): array
    {
        return compact('success', 'title', 'command', 'output');
    }
}
