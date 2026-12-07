<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Services\GitService;
use App\Services\SystemService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function __construct(
        private readonly GitService $git,
        private readonly SystemService $system,
    ) {}

    public function index(): View
    {
        $info = $this->git->info();

        $config = [
            'repo' => Setting::get(GitService::SETTING_REPO) ?: ($info['remote'] ?? ''),
            'branch' => Setting::get(GitService::SETTING_BRANCH) ?: 'main',
            'token' => Setting::masked(GitService::SETTING_TOKEN),
            'has_token' => Setting::has(GitService::SETTING_TOKEN),
        ];

        $logs = session('terminal_log', []);

        return view('settings.index', compact('info', 'config', 'logs'));
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'git_repo_url' => ['nullable', 'string', 'max:255', 'regex:/^(https:\/\/|git@)/'],
            'git_branch' => ['nullable', 'string', 'max:100', 'regex:/^[A-Za-z0-9._\/-]+$/'],
            'git_token' => ['nullable', 'string', 'max:255'],
        ], [
            'git_repo_url.regex' => 'URL repositori harus diawali https:// atau git@.',
            'git_branch.regex' => 'Nama branch hanya boleh berisi huruf, angka, titik, garis miring, dan tanda hubung.',
        ]);

        if (! empty($data['git_repo_url'])) {
            Setting::put(GitService::SETTING_REPO, rtrim($data['git_repo_url'], '/'));
        }

        Setting::put(GitService::SETTING_BRANCH, ($data['git_branch'] ?? null) ?: 'main');

        if (! empty($data['git_token'])) {
            if (! preg_match(GitService::TOKEN_PATTERN, $data['git_token'])) {
                return back()->withInput()->withErrors([
                    'git_token' => 'Format token tidak valid. Contoh: github_pat_xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx',
                ]);
            }

            Setting::put(GitService::SETTING_TOKEN, $data['git_token'], encrypted: true);
        }

        return redirect()->route('settings.index')
            ->with('success', 'Pengaturan repositori berhasil disimpan.');
    }

    public function forgetToken(): RedirectResponse
    {
        Setting::query()->where('name', GitService::SETTING_TOKEN)->delete();

        return redirect()->route('settings.index')
            ->with('success', 'Token GitHub berhasil dihapus dari database.');
    }

    public function pull(Request $request): JsonResponse
    {
        $data = $request->validate([
            'git_token' => ['nullable', 'string', 'max:255'],
        ]);

        // Token dari form dipakai sekali pakai (tidak disimpan) bila diisi.
        $token = $data['git_token'] ?? null;

        if ($token && ! preg_match(GitService::TOKEN_PATTERN, $token)) {
            return response()->json([
                'success' => false,
                'title' => 'Git Pull dari GitHub',
                'command' => 'git pull',
                'output' => 'Format token tidak valid. Gunakan token dengan awalan "github_pat_...".',
                'time' => now()->format('H:i:s'),
            ], 422);
        }

        $result = $this->git->pull($token);

        return $this->json($result);
    }

    public function migrate(): JsonResponse
    {
        return $this->json($this->system->migrate());
    }

    public function clearCache(): JsonResponse
    {
        return $this->json($this->system->clearCache());
    }

    public function symlink(): JsonResponse
    {
        return $this->json($this->system->symlink());
    }

    public function clearLog(): JsonResponse
    {
        session()->forget('terminal_log');

        return response()->json(['success' => true]);
    }

    /**
     * @param  array{success: bool, title: string, command: string, output: string}  $result
     */
    private function json(array $result): JsonResponse
    {
        $entry = [
            'success' => $result['success'],
            'title' => $result['title'],
            'command' => $result['command'],
            'output' => $result['output'],
            'time' => now()->format('H:i:s'),
        ];

        $logs = session('terminal_log', []);
        $logs[] = $entry;
        session(['terminal_log' => array_slice($logs, -25)]);

        return response()->json($entry);
    }
}
