<?php

namespace Tests\Feature;

use App\Models\CashLedger;
use App\Models\CollectorDeposit;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use App\Services\DepositService;
use App\Services\LedgerService;
use App\Services\PaymentService;
use App\Services\PayrollService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CashFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $collector;

    private Customer $customer;

    private Invoice $invoice;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin Kas',
            'email' => 'admin@uji.test',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->collector = User::create([
            'name' => 'Petugas Kas',
            'email' => 'petugas@uji.test',
            'password' => Hash::make('password'),
            'role' => 'petugas',
            'commission_type' => 'fixed',
            'commission_value' => 5000,
            'fixed_allowance' => 200000,
            'is_active' => true,
        ]);

        $this->customer = Customer::create([
            'customer_code' => 'PLG-0001',
            'name' => 'Pelanggan Uji',
            'phone' => '08123456789',
            'area' => 'Blok A',
            'assigned_collector_id' => $this->collector->id,
            'monthly_fee' => 150000,
            'status' => 'active',
        ]);

        $this->invoice = Invoice::create([
            'invoice_number' => 'INV-UJI-0001',
            'customer_id' => $this->customer->id,
            'billing_period' => now()->startOfMonth(),
            'amount' => 150000,
            'status' => 'unpaid',
            'due_date' => now()->addDays(10),
        ]);
    }

    public function test_transfer_payment_goes_straight_to_main_cash(): void
    {
        $payment = app(PaymentService::class)->record($this->invoice, [
            'payment_method' => 'transfer_admin',
            'amount_paid' => 150000,
        ], $this->admin);

        $this->assertSame(0.0, (float) $payment->commission_earned);
        $this->assertSame('paid', $this->invoice->fresh()->status);
        $this->assertSame(150000.0, app(LedgerService::class)->balance());
        $this->assertDatabaseHas('cash_ledger', [
            'type' => 'debit',
            'category' => 'Tagihan Transfer',
            'amount' => 150000,
        ]);
    }

    public function test_cash_payment_stays_in_collector_hand_and_earns_commission(): void
    {
        app(PaymentService::class)->record($this->invoice, [
            'payment_method' => 'cash_collector',
            'amount_paid' => 150000,
        ], $this->collector);

        $this->assertSame(0.0, app(LedgerService::class)->balance());
        $this->assertSame(150000.0, $this->collector->cashInHand());
        $this->assertDatabaseHas('payments', [
            'collected_by' => $this->collector->id,
            'commission_earned' => 5000,
            'deposit_id' => null,
        ]);
    }

    public function test_deposit_verification_moves_cash_to_main_ledger(): void
    {
        $payment = app(PaymentService::class)->record($this->invoice, [
            'payment_method' => 'cash_collector',
            'amount_paid' => 150000,
        ], $this->collector);

        $deposit = app(DepositService::class)->create($this->collector, [$payment->id], 'Setoran uji');
        $this->assertSame('pending', $deposit->status);
        $this->assertSame($deposit->id, $payment->fresh()->deposit_id);

        app(DepositService::class)->verify($deposit, $this->admin);

        $this->assertSame('verified', $deposit->fresh()->status);
        $this->assertSame(0.0, $this->collector->cashInHand());
        $this->assertSame(150000.0, app(LedgerService::class)->balance());
        $this->assertDatabaseHas('cash_ledger', [
            'category' => 'Setoran Petugas',
            'reference_id' => $deposit->id,
            'amount' => 150000,
        ]);
    }

    public function test_rejected_deposit_returns_cash_to_collector(): void
    {
        $payment = app(PaymentService::class)->record($this->invoice, [
            'payment_method' => 'cash_collector',
            'amount_paid' => 150000,
        ], $this->collector);

        $deposit = app(DepositService::class)->create($this->collector, [$payment->id]);
        app(DepositService::class)->reject($deposit, $this->admin, 'Uang kurang');

        $this->assertSame('rejected', $deposit->fresh()->status);
        $this->assertNull($payment->fresh()->deposit_id);
        $this->assertSame(150000.0, $this->collector->cashInHand());
        $this->assertSame(0.0, app(LedgerService::class)->balance());
    }

    public function test_payroll_uses_commission_and_allowance_then_creates_expense(): void
    {
        app(PaymentService::class)->record($this->invoice, [
            'payment_method' => 'cash_collector',
            'amount_paid' => 150000,
        ], $this->collector);

        $payroll = app(PayrollService::class)->build($this->collector, now()->format('Y-m'));

        $this->assertSame(1, $payroll->total_transactions);
        $this->assertSame(5000.0, (float) $payroll->total_commission);
        $this->assertSame(200000.0, (float) $payroll->allowance_amount);
        $this->assertSame(205000.0, (float) $payroll->net_payout);

        app(PayrollService::class)->pay($payroll, $this->admin);

        $this->assertSame('paid', $payroll->fresh()->status);
        $this->assertDatabaseHas('cash_ledger', [
            'type' => 'credit',
            'category' => 'Honor Petugas',
            'amount' => 205000,
        ]);
        $this->assertSame(-205000.0, app(LedgerService::class)->balance());
    }

    public function test_payment_cannot_exceed_remaining_invoice_amount(): void
    {
        $this->expectException(ValidationException::class);

        app(PaymentService::class)->record($this->invoice, [
            'payment_method' => 'transfer_admin',
            'amount_paid' => 200000,
        ], $this->admin);
    }

    public function test_admin_payment_page_rejects_cash_collector_method(): void
    {
        $this->actingAs($this->admin)->post('/pembayaran', [
            'invoice_id' => $this->invoice->id,
            'payment_method' => 'cash_collector',
            'amount_paid' => 150000,
        ])->assertSessionHasErrors('payment_method');

        $this->assertSame(0, Payment::count());
        $this->assertSame(0, CashLedger::count());
        $this->assertSame(0, CollectorDeposit::count());
    }

    public function test_payment_amount_accepts_thousand_separator_format(): void
    {
        $this->actingAs($this->admin)->post('/pembayaran', [
            'invoice_id' => $this->invoice->id,
            'payment_method' => 'transfer_admin',
            'amount_paid' => '150.000',
        ])->assertRedirect(route('invoices.show', $this->invoice));

        $this->assertDatabaseHas('payments', [
            'invoice_id' => $this->invoice->id,
            'amount_paid' => 150000,
        ]);
        $this->assertSame('paid', $this->invoice->fresh()->status);
    }

    public function test_payment_can_be_recorded_with_date_only(): void
    {
        $this->actingAs($this->admin)->post('/pembayaran', [
            'invoice_id' => $this->invoice->id,
            'payment_method' => 'transfer_admin',
            'amount_paid' => 150000,
            'paid_at' => '2026-12-01',
        ])->assertRedirect(route('invoices.show', $this->invoice));

        $payment = Payment::query()->firstOrFail();

        $this->assertSame('2026-12-01', $payment->paid_at->format('Y-m-d'));
    }

    public function test_collector_deposit_page_lists_unsubmitted_cash_in_a_datatable(): void
    {
        app(PaymentService::class)->record($this->invoice, [
            'payment_method' => 'cash_collector',
            'amount_paid' => 150000,
        ], $this->collector);

        $this->actingAs($this->collector)->get('/setoran/baru')
            ->assertOk()
            ->assertSee('Transaksi Tunai Belum Disetor')
            ->assertSee('data-datatable-page-size="10"', false)
            ->assertSee('data-datatable-search', false)
            ->assertSee('Pilih semua')
            ->assertSee('INV-UJI-0001');
    }

    public function test_cashflow_report_uses_datatable_with_selectable_page_size(): void
    {
        app(PaymentService::class)->record($this->invoice, [
            'payment_method' => 'transfer_admin',
            'amount_paid' => 150000,
        ], $this->admin);

        $this->actingAs($this->admin)->get('/laporan/arus-kas')
            ->assertOk()
            ->assertSee('Mutasi Arus Kas')
            ->assertSee('data-datatable-page-size="20"', false)
            ->assertSee('data-datatable-live="false"', false)
            ->assertSee('data-datatable-page-size', false)
            ->assertSee('>100</option>', false)
            ->assertSee('Tagihan Transfer');
    }
}
