<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role, array $attributes = []): User
    {
        return User::create(array_merge([
            'name' => ucfirst($role).' Uji',
            'email' => $role.'@uji.test',
            'password' => Hash::make('password'),
            'role' => $role,
            'is_active' => true,
        ], $attributes));
    }

    public function test_admin_can_open_management_pages(): void
    {
        $admin = $this->makeUser('admin');

        foreach (['/dashboard', '/pelanggan', '/tagihan', '/pembayaran', '/setoran', '/honor', '/pengeluaran', '/laporan', '/petugas', '/buku-kas'] as $uri) {
            $this->actingAs($admin)->get($uri)->assertOk();
        }
    }

    public function test_collector_cannot_open_admin_only_pages(): void
    {
        $collector = $this->makeUser('petugas');

        foreach (['/petugas', '/buku-kas', '/laporan/arus-kas', '/laporan/audit-setoran'] as $uri) {
            $this->actingAs($collector)->get($uri)->assertForbidden();
        }
    }

    public function test_collector_report_page_redirects_to_personal_recap(): void
    {
        $collector = $this->makeUser('petugas');

        $this->actingAs($collector)->get('/laporan')
            ->assertRedirect(route('reports.collectors', ['period' => now()->format('Y-m')]));
    }

    public function test_collector_can_only_see_own_customers(): void
    {
        $collector = $this->makeUser('petugas');
        $other = $this->makeUser('petugas', ['email' => 'lain@uji.test']);

        $ownCustomer = Customer::create([
            'customer_code' => 'PLG-OWN',
            'name' => 'Pelanggan Sendiri',
            'monthly_fee' => 150000,
            'status' => 'active',
            'assigned_collector_id' => $collector->id,
        ]);

        $otherCustomer = Customer::create([
            'customer_code' => 'PLG-OTHER',
            'name' => 'Pelanggan Lain',
            'monthly_fee' => 150000,
            'status' => 'active',
            'assigned_collector_id' => $other->id,
        ]);

        $this->actingAs($collector)->get('/pelanggan')
            ->assertOk()
            ->assertSee('Pelanggan Sendiri')
            ->assertDontSee('Pelanggan Lain');

        $this->actingAs($collector)->get('/pelanggan/'.$otherCustomer->id)->assertForbidden();
        $this->actingAs($collector)->get('/pelanggan/'.$ownCustomer->id)->assertOk();
    }

    public function test_collector_cannot_view_other_collectors_invoice(): void
    {
        $collector = $this->makeUser('petugas');
        $other = $this->makeUser('petugas', ['email' => 'lain@uji.test']);

        $customer = Customer::create([
            'customer_code' => 'PLG-X',
            'name' => 'Pelanggan X',
            'monthly_fee' => 150000,
            'status' => 'active',
            'assigned_collector_id' => $other->id,
        ]);

        $invoice = Invoice::create([
            'invoice_number' => 'INV-X-001',
            'customer_id' => $customer->id,
            'billing_period' => now()->startOfMonth(),
            'amount' => 150000,
            'status' => 'unpaid',
            'due_date' => now()->addDays(10),
        ]);

        $this->actingAs($collector)->get('/tagihan/'.$invoice->id)->assertForbidden();
    }
}
