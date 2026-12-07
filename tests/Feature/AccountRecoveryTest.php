<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Customer;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountRecoveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_can_be_run_twice_without_error(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(3, User::query()->count());
        $this->assertSame(24, Customer::query()->count());
        $this->assertSame(1, Company::query()->count());
    }

    public function test_seeder_restores_deactivated_accounts(): void
    {
        $this->seed(DatabaseSeeder::class);

        User::query()->update(['is_active' => false]);

        $this->seed(DatabaseSeeder::class);

        $this->assertSame(3, User::query()->where('is_active', true)->count());
    }

    public function test_seeded_credentials_are_usable(): void
    {
        $this->seed(DatabaseSeeder::class);

        foreach (['admin@simkeu.test', 'budi@simkeu.test', 'sari@simkeu.test'] as $email) {
            $this->post('/login', ['email' => $email, 'password' => 'password'])
                ->assertRedirect('/dashboard');

            $this->post('/logout');
        }
    }

    public function test_account_recovery_command_restores_demo_accounts(): void
    {
        User::query()->delete();

        $this->artisan('simkeu:akun', ['--demo' => true])
            ->assertSuccessful();

        $this->assertSame(3, User::query()->count());

        foreach (User::all() as $user) {
            $this->assertTrue($user->is_active);
            $this->assertTrue(Hash::check('password', $user->password));
        }
    }

    public function test_account_recovery_command_lists_accounts(): void
    {
        User::create([
            'name' => 'Admin Uji',
            'email' => 'admin@uji.test',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->artisan('simkeu:akun')
            ->expectsOutputToContain('admin@uji.test')
            ->assertSuccessful();
    }

    public function test_account_recovery_command_can_reset_password(): void
    {
        User::create([
            'name' => 'Admin Uji',
            'email' => 'admin@uji.test',
            'password' => Hash::make('lupa'),
            'role' => 'admin',
            'is_active' => false,
        ]);

        $this->artisan('simkeu:akun', [
            '--email' => 'admin@uji.test',
            '--password' => 'sandiBaru123',
            '--role' => 'admin',
            '--activate' => true,
        ])->assertSuccessful();

        $user = User::query()->where('email', 'admin@uji.test')->firstOrFail();

        $this->assertTrue(Hash::check('sandiBaru123', $user->password));
        $this->assertTrue($user->is_active);

        $this->post('/login', ['email' => 'admin@uji.test', 'password' => 'sandiBaru123'])
            ->assertRedirect('/dashboard');
    }

    public function test_login_shows_helpful_message_for_wrong_password(): void
    {
        User::create([
            'name' => 'Admin Uji',
            'email' => 'admin@uji.test',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->post('/login', ['email' => 'admin@uji.test', 'password' => 'salah'])
            ->assertSessionHasErrors(['email' => 'Email atau kata sandi salah.']);

        $this->assertGuest();
    }

    public function test_login_explains_when_account_is_inactive(): void
    {
        User::create([
            'name' => 'Admin Nonaktif',
            'email' => 'nonaktif@uji.test',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'is_active' => false,
        ]);

        $this->post('/login', ['email' => 'nonaktif@uji.test', 'password' => 'password'])
            ->assertSessionHasErrors([
                'email' => 'Akun Anda sedang dinonaktifkan. Hubungi admin untuk mengaktifkannya kembali.',
            ]);

        $this->assertGuest();
    }

    public function test_login_page_warns_when_no_accounts_exist(): void
    {
        User::query()->delete();

        $this->get('/login')
            ->assertOk()
            ->assertSee('Belum ada akun di database')
            ->assertSee('php artisan simkeu:akun --demo');
    }

    public function test_login_page_does_not_warn_when_accounts_exist(): void
    {
        User::create([
            'name' => 'Admin Uji',
            'email' => 'admin@uji.test',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->get('/login')
            ->assertOk()
            ->assertDontSee('Belum ada akun di database');
    }
}
