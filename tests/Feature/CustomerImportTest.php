<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class CustomerImportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $collector;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin Impor',
            'email' => 'admin@impor.test',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->collector = User::create([
            'name' => 'Petugas Impor',
            'email' => 'petugas@impor.test',
            'password' => Hash::make('password'),
            'role' => 'petugas',
            'commission_type' => 'fixed',
            'commission_value' => 5000,
            'is_active' => true,
        ]);
    }

    public function test_admin_can_download_import_template(): void
    {
        $this->actingAs($this->admin)
            ->get(route('customers.import.template'))
            ->assertOk()
            ->assertDownload('template-impor-pelanggan.xlsx');
    }

    public function test_admin_can_import_customers_from_excel(): void
    {
        $file = $this->xlsx([
            ['Nama Pelanggan', 'Kode Pelanggan', 'No. Telepon', 'Alamat', 'Wilayah', 'Biaya Bulanan', 'Status', 'Email Petugas'],
            ['Budi Santoso', 'PLG-9001', '081200000001', 'Jl. Melati 1', 'Blok A', 150000, 'Aktif', 'petugas@impor.test'],
            ['Siti Aminah', '', '081200000002', 'Jl. Melati 2', 'Blok B', 175000, 'Isolir', ''],
            ['Tanpa Kode', '', '', '', '', '', '', ''],
        ]);

        $this->actingAs($this->admin)
            ->post(route('customers.import'), ['file' => $file])
            ->assertRedirect(route('customers.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('customers', [
            'customer_code' => 'PLG-9001',
            'name' => 'Budi Santoso',
            'monthly_fee' => 150000,
            'status' => 'active',
            'assigned_collector_id' => $this->collector->id,
        ]);

        $generated = Customer::query()->where('name', 'Siti Aminah')->firstOrFail();

        $this->assertSame('isolated', $generated->status);
        $this->assertSame('175000.00', $generated->monthly_fee);
        $this->assertStringStartsWith('PLG-', $generated->customer_code);
        $this->assertNotSame('', $generated->customer_code);

        $this->assertDatabaseHas('customers', [
            'name' => 'Tanpa Kode',
            'status' => 'active',
        ]);

        $this->assertSame(3, Customer::query()->count());
    }

    public function test_duplicate_customer_code_is_skipped_with_warning(): void
    {
        Customer::create([
            'customer_code' => 'PLG-0001',
            'name' => 'Pelanggan Lama',
            'monthly_fee' => 100000,
            'status' => 'active',
        ]);

        $file = $this->xlsx([
            ['Nama Pelanggan', 'Kode Pelanggan', 'Biaya Bulanan', 'Status'],
            ['Pelanggan Baru', 'PLG-0001', 100000, 'Aktif'],
            ['Pelanggan Lain', 'PLG-0002', 120000, 'Nonaktif'],
        ]);

        $this->actingAs($this->admin)
            ->post(route('customers.import'), ['file' => $file])
            ->assertRedirect(route('customers.index'))
            ->assertSessionHas('warning');

        $this->assertSame(2, Customer::query()->count());
        $this->assertDatabaseHas('customers', [
            'customer_code' => 'PLG-0002',
            'name' => 'Pelanggan Lain',
            'status' => 'inactive',
        ]);
        $this->assertDatabaseMissing('customers', ['name' => 'Pelanggan Baru']);
    }

    public function test_unknown_collector_email_skips_the_row(): void
    {
        $file = $this->xlsx([
            ['Nama Pelanggan', 'Biaya Bulanan', 'Email Petugas'],
            ['Pelanggan Asing', 100000, 'tidak-ada@impor.test'],
        ]);

        $this->actingAs($this->admin)
            ->post(route('customers.import'), ['file' => $file])
            ->assertRedirect(route('customers.index'))
            ->assertSessionHas('warning');

        $this->assertSame(0, Customer::query()->count());
    }

    public function test_collector_cannot_import_customers(): void
    {
        $file = $this->xlsx([
            ['Nama Pelanggan', 'Biaya Bulanan'],
            ['Tidak Boleh', 100000],
        ]);

        $this->actingAs($this->collector)
            ->post(route('customers.import'), ['file' => $file])
            ->assertForbidden();

        $this->assertSame(0, Customer::query()->count());
    }

    public function test_non_excel_file_is_rejected(): void
    {
        $file = UploadedFile::fake()->createWithContent('pelanggan.txt', 'bukan excel');

        $this->actingAs($this->admin)
            ->post(route('customers.import'), ['file' => $file])
            ->assertSessionHasErrors('file');

        $this->assertSame(0, Customer::query()->count());
    }

    public function test_import_recognizes_template_with_title_rows(): void
    {
        $file = $this->xlsx([
            ['TEMPLATE IMPOR DATA PELANGGAN'],
            ['Isi data mulai baris 4. Jangan mengubah judul kolom.'],
            [],
            ['Nama Pelanggan', 'Kode Pelanggan', 'No. Telepon', 'Alamat', 'Wilayah', 'Biaya Bulanan', 'Status', 'Email Petugas'],
            ['Dewi Lestari', 'PLG-9100', '', '', 'Blok C', 200000, 'Aktif', ''],
        ]);

        $this->actingAs($this->admin)
            ->post(route('customers.import'), ['file' => $file])
            ->assertRedirect(route('customers.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('customers', [
            'customer_code' => 'PLG-9100',
            'name' => 'Dewi Lestari',
            'area' => 'Blok C',
            'monthly_fee' => 200000,
        ]);
    }

    /**
     * Tulis baris data menjadi berkas .xlsx untuk diunggah pada pengujian.
     *
     * @param  array<int, array<int, mixed>>  $rows
     */
    private function xlsx(array $rows): UploadedFile
    {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getActiveSheet()->fromArray($rows, null, 'A1');

        $path = tempnam(sys_get_temp_dir(), 'impor-pelanggan').'.xlsx';
        (new Xlsx($spreadsheet))->save($path);
        $spreadsheet->disconnectWorksheets();

        return new UploadedFile(
            $path,
            'pelanggan.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true,
        );
    }
}
