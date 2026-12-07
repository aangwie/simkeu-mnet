<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use App\Services\ExportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ExportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $collector;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin Ekspor',
            'email' => 'admin@uji.test',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->collector = User::create([
            'name' => 'Petugas Ekspor',
            'email' => 'petugas@uji.test',
            'password' => Hash::make('password'),
            'role' => 'petugas',
            'commission_type' => 'fixed',
            'commission_value' => 5000,
            'is_active' => true,
        ]);

        $customer = Customer::create([
            'customer_code' => 'PLG-0001',
            'name' => 'Ahmad Fauzi',
            'phone' => '081200000001',
            'area' => 'Blok A',
            'assigned_collector_id' => $this->collector->id,
            'monthly_fee' => 150000,
            'status' => 'active',
        ]);

        $invoice = Invoice::create([
            'invoice_number' => 'INV-UJI-001',
            'customer_id' => $customer->id,
            'billing_period' => now()->startOfMonth(),
            'amount' => 150000,
            'status' => 'unpaid',
            'due_date' => now()->addDays(10),
        ]);

        Payment::create([
            'invoice_id' => $invoice->id,
            'collected_by' => $this->collector->id,
            'payment_method' => 'cash_collector',
            'amount_paid' => 150000,
            'commission_earned' => 5000,
            'paid_at' => now(),
        ]);
    }

    public function test_admin_can_download_excel_export(): void
    {
        $response = $this->actingAs($this->admin)->get('/ekspor/customers/xlsx');

        $response->assertOk();
        $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertStringContainsString('.xlsx', (string) $response->headers->get('content-disposition'));
    }

    public function test_admin_can_download_pdf_export(): void
    {
        $response = $this->actingAs($this->admin)->get('/ekspor/customers/pdf');

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());
        $this->assertStringContainsString('.pdf', (string) $response->headers->get('content-disposition'));
    }

    public function test_every_admin_dataset_export_works(): void
    {
        foreach (array_keys(ExportService::DATASETS) as $dataset) {
            foreach (['pdf', 'xlsx'] as $format) {
                $this->actingAs($this->admin)
                    ->get("/ekspor/{$dataset}/{$format}")
                    ->assertOk();
            }
        }
    }

    public function test_collector_cannot_export_admin_only_datasets(): void
    {
        foreach (['ledgers', 'cashflow', 'audit', 'summary'] as $dataset) {
            $this->actingAs($this->collector)
                ->get("/ekspor/{$dataset}/pdf")
                ->assertForbidden();
        }
    }

    public function test_collector_can_export_own_collection_data(): void
    {
        foreach (['customers', 'invoices', 'payments', 'deposits', 'payrolls', 'expenses', 'collectors'] as $dataset) {
            $this->actingAs($this->collector)
                ->get("/ekspor/{$dataset}/xlsx")
                ->assertOk();
        }
    }

    public function test_unsupported_format_returns_not_found(): void
    {
        $this->actingAs($this->admin)->get('/ekspor/customers/csv')->assertNotFound();
    }

    public function test_unknown_dataset_is_forbidden(): void
    {
        $this->actingAs($this->admin)->get('/ekspor/rahasia/pdf')->assertForbidden();
    }

    public function test_guest_cannot_export(): void
    {
        $this->get('/ekspor/customers/pdf')->assertRedirect('/login');
    }

    public function test_export_definition_respects_active_filters(): void
    {
        Customer::create([
            'customer_code' => 'PLG-0002',
            'name' => 'Siti Aminah',
            'monthly_fee' => 150000,
            'status' => 'active',
        ]);

        $request = Request::create('/ekspor/customers/xlsx', 'GET', ['q' => 'Ahmad']);
        $request->setUserResolver(fn () => $this->admin);

        $definition = app(ExportService::class)->build('customers', $request, $this->admin);

        $this->assertCount(1, $definition->rows);
        $this->assertSame('Ahmad Fauzi', $definition->rows[0][1]);
        $this->assertSame(150000.0, (float) $definition->totals[6]);
    }

    public function test_export_page_contains_download_menu(): void
    {
        $this->actingAs($this->admin)->get('/pelanggan')
            ->assertOk()
            ->assertSee('/ekspor/customers/pdf', false)
            ->assertSee('/ekspor/customers/xlsx', false);
    }

    public function test_sidebar_has_minimize_and_maximize_controls(): void
    {
        $this->actingAs($this->admin)->get('/dashboard')
            ->assertOk()
            ->assertSee('data-sidebar-collapse', false)
            ->assertSee('app-sidebar', false)
            ->assertSee('app-shell', false)
            ->assertSee('sidebar-collapse-icon-collapse', false)
            ->assertSee('sidebar-collapse-icon-expand', false);
    }
}
