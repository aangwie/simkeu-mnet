<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class CsrfProtectionTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin CSRF',
            'email' => 'admin@uji.test',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'is_active' => true,
        ]);
    }

    /**
     * Daftarkan rute uji yang selalu melempar TokenMismatchException.
     * (CSRF middleware otomatis nonaktif saat unit test, sehingga perlu simulasi.)
     */
    private function registerExpiredRoute(): void
    {
        Route::middleware('web')
            ->post('/_uji/419', fn () => throw new TokenMismatchException('CSRF token mismatch.'));
    }

    public function test_csrf_token_endpoint_returns_json_token(): void
    {
        $response = $this->getJson('/csrf-token');

        $response->assertOk()
            ->assertJsonStructure(['token'])
            ->assertHeader('Cache-Control');

        $this->assertNotEmpty($response->json('token'));
    }

    public function test_csrf_token_is_stable_within_a_session(): void
    {
        $first = $this->getJson('/csrf-token')->json('token');
        $second = $this->getJson('/csrf-token')->json('token');

        $this->assertSame($first, $second);
    }

    public function test_csrf_token_endpoint_is_public(): void
    {
        // Harus bisa diakses tanpa login (halaman login pun perlu token).
        $this->getJson('/csrf-token')->assertOk();
    }

    public function test_csrf_token_endpoint_is_not_cached(): void
    {
        $response = $this->get('/csrf-token');

        $response->assertOk();
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }

    public function test_expired_form_post_redirects_back_with_preserved_input(): void
    {
        $this->registerExpiredRoute();

        $response = $this->from('/login')->post('/_uji/419', [
            'email' => 'admin@uji.test',
            'password' => 'rahasia',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHas('error');
        $response->assertSessionHasInput('email', 'admin@uji.test');

        // Kata sandi tidak boleh ikut tersimpan pada session.
        $this->assertNull(session()->getOldInput('password'));
    }

    public function test_expired_ajax_request_returns_419_json_with_fresh_token(): void
    {
        $this->registerExpiredRoute();

        $response = $this->from('/pengaturan')->postJson('/_uji/419', ['x' => 1]);

        $response->assertStatus(419)
            ->assertJsonStructure(['message', 'expired', 'token'])
            ->assertJson(['expired' => true]);

        $this->assertNotEmpty($response->json('token'));
    }

    public function test_expired_request_without_referer_renders_custom_419_page(): void
    {
        $this->registerExpiredRoute();

        // Tanpa referer & tanpa halaman GET tujuan → halaman 419 ditampilkan.
        $response = $this->call('POST', '/_uji/419', ['email' => 'x@y.z']);

        $response->assertStatus(419);
        $this->assertStringContainsString('Sesi Anda Telah Berakhir', $response->getContent());
    }

    public function test_expired_post_to_get_capable_page_redirects_instead_of_showing_419(): void
    {
        $this->registerExpiredRoute();

        // /login dapat diakses via GET → redirect, bukan halaman 419.
        $this->from('/login')->post('/_uji/419', ['email' => 'a@b.c'])->assertRedirect('/login');
    }

    public function test_419_error_view_renders_with_helpful_content(): void
    {
        $html = view('errors.419', ['message' => 'Sesi berakhir.'])->render();

        $this->assertStringContainsString('419 Page Expired', $html);
        $this->assertStringContainsString('Sesi Anda Telah Berakhir', $html);
        $this->assertStringContainsString('Kembali &amp; Kirim Ulang', $html);
        $this->assertStringContainsString('simkeu:cek', $html);
    }

    public function test_session_error_view_renders_fix_instructions(): void
    {
        $html = view('errors.session', ['message' => 'Tabel sessions tidak ditemukan'])->render();

        $this->assertStringContainsString('Tabel Sesi Tidak Ditemukan', $html);
        $this->assertStringContainsString('php artisan migrate --force', $html);
    }

    public function test_valid_token_still_works(): void
    {
        $user = $this->admin();

        $response = $this->post('/login', [
            '_token' => csrf_token(),
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_layouts_expose_csrf_endpoint_meta(): void
    {
        $this->actingAs($this->admin())->get('/dashboard')
            ->assertOk()
            ->assertSee('name="csrf-token"', false)
            ->assertSee('name="csrf-token-endpoint"', false)
            ->assertSee('/csrf-token', false);

        $this->post('/logout');

        $this->get('/login')
            ->assertOk()
            ->assertSee('name="csrf-token-endpoint"', false);
    }

    public function test_every_post_form_contains_csrf_token(): void
    {
        $views = collect([
            'auth/login.blade.php',
            'customers/form.blade.php',
            'customers/show.blade.php',
            'collectors/form.blade.php',
            'collectors/index.blade.php',
            'company/index.blade.php',
            'deposits/create.blade.php',
            'deposits/show.blade.php',
            'expenses/create.blade.php',
            'expenses/index.blade.php',
            'invoices/create.blade.php',
            'invoices/index.blade.php',
            'invoices/show.blade.php',
            'payments/create.blade.php',
            'payments/show.blade.php',
            'payroll/index.blade.php',
            'payroll/show.blade.php',
            'settings/index.blade.php',
        ]);

        foreach ($views as $view) {
            $content = file_get_contents(resource_path('views/'.$view));

            preg_match_all('/<form[^>]*>([\s\S]*?)<\/form>/', $content, $matches, PREG_SET_ORDER);

            foreach ($matches as $match) {
                $isGet = preg_match('/<form[^>]*method=["\']GET["\']/i', $match[0]) === 1;

                if ($isGet) {
                    continue;
                }

                $this->assertStringContainsString(
                    '@csrf',
                    $match[1],
                    "Form non-GET pada {$view} tidak memiliki @csrf",
                );
            }
        }
    }

    public function test_session_lifetime_is_long_enough(): void
    {
        $this->assertGreaterThanOrEqual(480, (int) config('session.lifetime'));
    }

    public function test_session_cookie_is_not_forced_secure_on_http(): void
    {
        $secure = config('session.secure');
        $scheme = parse_url((string) config('app.url'), PHP_URL_SCHEME) ?: 'http';

        if ($scheme === 'http') {
            $this->assertNotTrue($secure, 'SESSION_SECURE_COOKIE tidak boleh true saat APP_URL memakai http.');
        }

        $this->assertContains(config('session.same_site'), ['lax', 'strict', null]);
    }

    public function test_system_check_command_passes(): void
    {
        $this->artisan('simkeu:cek')->assertSuccessful();
    }

    public function test_csrf_route_is_registered(): void
    {
        $this->assertTrue(Route::has('csrf.token'));
    }
}
