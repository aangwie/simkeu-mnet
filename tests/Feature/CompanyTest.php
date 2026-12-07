<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CompanyTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create([
            'name' => 'Admin Perusahaan',
            'email' => 'admin@uji.test',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'is_active' => true,
        ]);
    }

    private function collector(): User
    {
        return User::create([
            'name' => 'Petugas Perusahaan',
            'email' => 'petugas@uji.test',
            'password' => Hash::make('password'),
            'role' => 'petugas',
            'is_active' => true,
        ]);
    }

    /**
     * Buat PNG berukuran besar (noise) untuk menguji batas 500 KB.
     */
    private function largeNoisyPng(int $side = 700): string
    {
        $image = imagecreatetruecolor($side, $side);

        for ($x = 0; $x < $side; $x++) {
            for ($y = 0; $y < $side; $y++) {
                imagesetpixel($image, $x, $y, imagecolorallocate($image, mt_rand(0, 255), mt_rand(0, 255), mt_rand(0, 255)));
            }
        }

        ob_start();
        imagepng($image);
        $bytes = (string) ob_get_clean();

        return $bytes;
    }

    public function test_admin_can_open_company_page(): void
    {
        $this->actingAs($this->admin())
            ->get('/perusahaan')
            ->assertOk()
            ->assertSee('Data Perusahaan')
            ->assertSee('Nama Perusahaan')
            ->assertSee('Nomor Perusahaan')
            ->assertSee('Alamat')
            ->assertSee('Logo Perusahaan');
    }

    public function test_collector_cannot_open_company_page(): void
    {
        $collector = $this->collector();

        $this->actingAs($collector)->get('/perusahaan')->assertForbidden();
        $this->actingAs($collector)->post('/perusahaan', ['name' => 'Hack'])->assertForbidden();
    }

    public function test_company_profile_can_be_saved(): void
    {
        $this->actingAs($this->admin())->post('/perusahaan', [
            'name' => 'PT Net Kita Jaya',
            'phone' => '021-5551234',
            'address' => 'Jl. Merdeka No. 1, Jakarta',
        ])->assertRedirect(route('company.index'));

        $company = Company::current();

        $this->assertSame('PT Net Kita Jaya', $company->name);
        $this->assertSame('021-5551234', $company->phone);
        $this->assertSame('Jl. Merdeka No. 1, Jakarta', $company->address);
        $this->assertSame(1, Company::query()->count());
    }

    public function test_saving_twice_does_not_duplicate_rows(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/perusahaan', ['name' => 'Nama Awal']);
        $this->actingAs($admin)->post('/perusahaan', ['name' => 'Nama Baru']);

        $this->assertSame(1, Company::query()->count());
        $this->assertSame('Nama Baru', Company::current()->name);
    }

    public function test_company_name_is_required(): void
    {
        $this->actingAs($this->admin())->post('/perusahaan', ['name' => ''])
            ->assertSessionHasErrors('name');
    }

    public function test_logo_is_stored_as_base64(): void
    {
        $this->actingAs($this->admin())->post('/perusahaan', [
            'name' => 'PT Logo Base64',
            'logo' => UploadedFile::fake()->image('logo.png', 200, 200),
        ])->assertRedirect(route('company.index'));

        $company = Company::current();

        $this->assertTrue($company->hasLogo());
        $this->assertSame('image/png', $company->logo_mime);
        $this->assertNotNull($company->logo_base64);

        // Base64 harus dapat di-decode kembali menjadi berkas PNG yang valid.
        $binary = $company->logoBinary();
        $this->assertNotNull($binary);
        $this->assertStringStartsWith("\x89PNG", $binary);
        $this->assertSame(base64_encode($binary), $company->logo_base64);
        $this->assertStringStartsWith('data:image/png;base64,', (string) $company->logoDataUri());
    }

    public function test_logo_larger_than_500kb_is_rejected(): void
    {
        $bytes = $this->largeNoisyPng();

        $this->assertGreaterThan(Company::MAX_LOGO_BYTES, strlen($bytes));

        $this->actingAs($this->admin())->post('/perusahaan', [
            'name' => 'PT Logo Besar',
            'logo' => UploadedFile::fake()->createWithContent('besar.png', $bytes),
        ])->assertSessionHasErrors('logo');

        $this->assertFalse(Company::current()->hasLogo());
    }

    public function test_non_image_logo_is_rejected(): void
    {
        $this->actingAs($this->admin())->post('/perusahaan', [
            'name' => 'PT File Salah',
            'logo' => UploadedFile::fake()->createWithContent('dokumen.txt', 'bukan gambar'),
        ])->assertSessionHasErrors('logo');

        $this->assertFalse(Company::current()->hasLogo());
    }

    public function test_logo_can_be_removed(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/perusahaan', [
            'name' => 'PT Logo Hapus',
            'logo' => UploadedFile::fake()->image('logo.png', 100, 100),
        ]);

        $this->assertTrue(Company::current()->hasLogo());

        $this->actingAs($admin)->delete('/perusahaan/logo')
            ->assertRedirect(route('company.index'));

        $company = Company::current();
        $this->assertFalse($company->hasLogo());
        $this->assertNull($company->logo_base64);
        $this->assertNull($company->logo_mime);
    }

    public function test_favicon_falls_back_to_default_svg(): void
    {
        $response = $this->get('/favicon.ico');

        $response->assertOk();
        $response->assertHeader('content-type', 'image/svg+xml');
        $this->assertStringContainsString('<svg', $response->getContent());
    }

    public function test_favicon_serves_uploaded_logo(): void
    {
        $this->actingAs($this->admin())->post('/perusahaan', [
            'name' => 'PT Favicon',
            'logo' => UploadedFile::fake()->image('logo.png', 64, 64),
        ]);

        $response = $this->get('/favicon.ico');

        $response->assertOk();
        $response->assertHeader('content-type', 'image/png');
        $this->assertStringStartsWith("\x89PNG", $response->getContent());
    }

    public function test_logo_route_serves_image(): void
    {
        $this->actingAs($this->admin())->post('/perusahaan', [
            'name' => 'PT Logo Route',
            'logo' => UploadedFile::fake()->image('logo.png', 64, 64),
        ]);

        $response = $this->get('/logo-perusahaan');

        $response->assertOk();
        $response->assertHeader('content-type', 'image/png');
    }

    public function test_logo_route_returns_404_without_logo(): void
    {
        $this->get('/logo-perusahaan')->assertNotFound();
    }

    public function test_favicon_and_logo_are_publicly_accessible(): void
    {
        $this->get('/favicon.ico')->assertOk();
        $this->get('/logo-perusahaan')->assertNotFound();
    }

    public function test_layout_includes_favicon_link(): void
    {
        $this->actingAs($this->admin())->get('/dashboard')
            ->assertOk()
            ->assertSee('rel="icon"', false)
            ->assertSee('/favicon.ico', false);
    }

    public function test_company_name_appears_in_title_and_sidebar(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/perusahaan', ['name' => 'PT Tampil Di Mana-mana']);

        $this->actingAs($admin)->get('/dashboard')
            ->assertOk()
            ->assertSee('PT Tampil Di Mana-mana')
            ->assertSee('<title>Dashboard Admin &middot; PT Tampil Di Mana-mana</title>', false);
    }

    public function test_company_name_appears_on_login_page(): void
    {
        Company::store(['name' => 'PT Halaman Login']);

        $this->get('/login')
            ->assertOk()
            ->assertSee('PT Halaman Login')
            ->assertSee('/favicon.ico', false);
    }

    public function test_menu_is_placed_after_collectors_menu(): void
    {
        $html = $this->actingAs($this->admin())->get('/dashboard')->getContent();

        $collectorsPos = strpos($html, 'Data Petugas');
        $companyPos = strpos($html, 'Data Perusahaan');

        $this->assertNotFalse($collectorsPos);
        $this->assertNotFalse($companyPos);
        $this->assertGreaterThan($collectorsPos, $companyPos);
    }

    public function test_logo_size_label_is_human_readable(): void
    {
        $company = new Company(['logo_size' => 802]);
        $this->assertSame('802 B', $company->logoSizeLabel());

        $company = new Company(['logo_size' => 51200]);
        $this->assertSame('50,0 KB', $company->logoSizeLabel());
    }
}
