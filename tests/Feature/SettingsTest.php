<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Setting;
use App\Models\User;
use App\Services\GitService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SettingsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin Pengaturan',
            'email' => 'admin@uji.test',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'is_active' => true,
        ]);
    }

    private function collector(): User
    {
        return User::create([
            'name' => 'Petugas Pengaturan',
            'email' => 'petugas@uji.test',
            'password' => Hash::make('password'),
            'role' => 'petugas',
            'is_active' => true,
        ]);
    }

    public function test_admin_can_open_settings_page(): void
    {
        $this->actingAs($this->admin())
            ->get('/pengaturan')
            ->assertOk()
            ->assertSee('Pengaturan Sistem')
            ->assertSee('Terminal Log')
            ->assertSee('Migrate --force');
    }

    public function test_collector_cannot_open_settings_page(): void
    {
        $collector = $this->collector();

        $this->actingAs($collector)->get('/pengaturan')->assertForbidden();
        $this->actingAs($collector)->post('/pengaturan/migrate')->assertForbidden();
    }

    public function test_repository_settings_can_be_saved(): void
    {
        $this->actingAs($this->admin())->post('/pengaturan', [
            'git_repo_url' => 'https://github.com/aangwie/simkeu-mnet.git',
            'git_branch' => 'main',
            'git_token' => 'github_pat_11ABCDEFG0123456789ABCDEFG',
        ])->assertRedirect(route('settings.index'));

        $this->assertSame('https://github.com/aangwie/simkeu-mnet.git', Setting::get(GitService::SETTING_REPO));
        $this->assertSame('main', Setting::get(GitService::SETTING_BRANCH));
        $this->assertSame('github_pat_11ABCDEFG0123456789ABCDEFG', Setting::get(GitService::SETTING_TOKEN));
    }

    public function test_token_is_stored_encrypted(): void
    {
        $token = 'github_pat_11ABCDEFG0123456789ABCDEFG';

        Setting::put(GitService::SETTING_TOKEN, $token, encrypted: true);

        $raw = Setting::query()->where('name', GitService::SETTING_TOKEN)->value('value');

        $this->assertNotSame($token, $raw);
        $this->assertStringNotContainsString($token, (string) $raw);
        $this->assertSame($token, Crypt::decryptString($raw));
        $this->assertSame('github_pat_••••••••••••••••••DEFG', Setting::masked(GitService::SETTING_TOKEN));
    }

    public function test_invalid_token_format_is_rejected(): void
    {
        $this->actingAs($this->admin())->post('/pengaturan', [
            'git_branch' => 'main',
            'git_token' => 'token-palsu-123',
        ])->assertSessionHasErrors('git_token');

        $this->assertFalse(Setting::has(GitService::SETTING_TOKEN));
    }

    public function test_pull_endpoint_rejects_invalid_token_format(): void
    {
        $this->actingAs($this->admin())
            ->postJson('/pengaturan/pull', ['git_token' => 'bukan-token'])
            ->assertStatus(422)
            ->assertJson(['success' => false]);
    }

    public function test_migrate_endpoint_returns_terminal_payload(): void
    {
        $response = $this->actingAs($this->admin())->postJson('/pengaturan/migrate');

        $response->assertOk()
            ->assertJsonStructure(['success', 'title', 'command', 'output', 'time'])
            ->assertJson(['title' => 'Migrasi Database', 'command' => 'php artisan migrate --force']);
    }

    public function test_clear_cache_endpoint_returns_terminal_payload(): void
    {
        $response = $this->actingAs($this->admin())->postJson('/pengaturan/clear-cache');

        $response->assertOk()
            ->assertJsonStructure(['success', 'title', 'command', 'output', 'time'])
            ->assertJson(['title' => 'Bersihkan Cache']);
    }

    public function test_symlink_endpoint_returns_terminal_payload(): void
    {
        $response = $this->actingAs($this->admin())->postJson('/pengaturan/symlink');

        $response->assertOk()
            ->assertJsonStructure(['success', 'title', 'command', 'output', 'time'])
            ->assertJson(['title' => 'Buat Symlink Storage']);
    }

    public function test_terminal_log_is_kept_in_session(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->postJson('/pengaturan/migrate')->assertOk();

        $this->actingAs($admin)
            ->get('/pengaturan')
            ->assertOk()
            ->assertSee('Migrasi Database');
    }

    public function test_terminal_log_can_be_cleared(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->postJson('/pengaturan/migrate')->assertOk();
        $this->actingAs($admin)->deleteJson('/pengaturan/log')->assertOk();

        $this->assertNull(session('terminal_log'));
    }

    public function test_token_can_be_removed(): void
    {
        Setting::put(GitService::SETTING_TOKEN, 'github_pat_11ABCDEFG0123456789ABCDEFG', encrypted: true);

        $this->actingAs($this->admin())->delete('/pengaturan/token')
            ->assertRedirect(route('settings.index'));

        $this->assertFalse(Setting::has(GitService::SETTING_TOKEN));
    }

    public function test_datatable_search_filters_customers(): void
    {
        $admin = $this->admin();

        Customer::create([
            'customer_code' => 'PLG-0001',
            'name' => 'Ahmad Fauzi',
            'area' => 'Blok A',
            'monthly_fee' => 150000,
            'status' => 'active',
        ]);

        Customer::create([
            'customer_code' => 'PLG-0002',
            'name' => 'Siti Aminah',
            'area' => 'Blok B',
            'monthly_fee' => 150000,
            'status' => 'active',
        ]);

        $this->actingAs($admin)->get('/pelanggan?q=Ahmad')
            ->assertOk()
            ->assertSee('Ahmad Fauzi')
            ->assertDontSee('Siti Aminah')
            ->assertSee('data-datatable-body', false)
            ->assertSee('data-datatable-search', false)
            ->assertSee('data-datatable-suggestions', false);
    }
}
