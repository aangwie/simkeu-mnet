<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\User;
use App\Services\DepositService;
use App\Services\ExpenseService;
use App\Services\PaymentService;
use App\Services\PayrollService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $admin = $this->createUsers();
            $this->createCompany();

            // Seeder aman dijalankan berulang: data contoh hanya dibuat sekali.
            if (Customer::query()->exists()) {
                $this->command?->warn('Data pelanggan sudah ada — seeding data contoh dilewati.');
                $this->command?->info('Akun login dipastikan aktif: admin@simkeu.test / budi@simkeu.test / sari@simkeu.test (password: password).');

                return;
            }

            $collectors = User::query()->collectors()->get();
            $customers = $this->createCustomers($collectors);

            $paymentService = app(PaymentService::class);
            $depositService = app(DepositService::class);
            $expenseService = app(ExpenseService::class);
            $payrollService = app(PayrollService::class);

            $months = [
                now()->startOfMonth()->subMonths(2),
                now()->startOfMonth()->subMonths(1),
                now()->startOfMonth(),
            ];

            foreach ($months as $index => $month) {
                $this->createInvoices($customers, $month);

                $paymentRatio = match ($index) {
                    0, 1 => 0.85,
                    default => 0.55,
                };

                $this->createPayments($customers, $collectors, $admin, $month, $paymentRatio, $paymentService);
            }

            // Setoran: dua bulan lalu lunas disetor, bulan lalu sebagian diverifikasi + satu pending.
            $this->createDeposits($collectors, $months[0], $admin, $depositService, 'verified');
            $this->createDeposits($collectors, $months[1], $admin, $depositService, 'mixed');

            // Honor: periode dua bulan lalu sudah dicairkan, bulan lalu masih draft.
            foreach ($collectors as $collector) {
                $paidPayroll = $payrollService->build($collector, $months[0]->format('Y-m'), 0);
                $payrollService->pay($paidPayroll, $admin);

                $payrollService->build($collector, $months[1]->format('Y-m'), 0);
            }

            $this->createExpenses($admin, $collectors, $expenseService);
        });
    }

    private function createCompany(): void
    {
        Company::store([
            'name' => 'RT/RW Net Melati Digital',
            'phone' => '021-5551234',
            'address' => 'Jl. Melati Raya No. 10, RT 01 / RW 02, Kelurahan Sukamaju, Kecamatan Cilodong, Depok 16415',
        ]);
    }

    private function createUsers(): User
    {
        // updateOrCreate membuat seeder idempoten: dijalankan ulang tidak error
        // dan akun yang sebelumnya nonaktif otomatis diaktifkan kembali.
        $admin = User::updateOrCreate(
            ['email' => 'admin@simkeu.test'],
            [
                'name' => 'Admin Bendahara',
                'password' => Hash::make('password'),
                'role' => User::ROLE_ADMIN,
                'is_active' => true,
            ],
        );

        User::updateOrCreate(
            ['email' => 'budi@simkeu.test'],
            [
                'name' => 'Budi Santoso',
                'password' => Hash::make('password'),
                'role' => User::ROLE_PETUGAS,
                'commission_type' => 'fixed',
                'commission_value' => 5000,
                'fixed_allowance' => 200000,
                'allowance_notes' => 'BBM Rp 150.000, Kuota internet Rp 50.000',
                'can_claim_expense' => true,
                'is_active' => true,
            ],
        );

        User::updateOrCreate(
            ['email' => 'sari@simkeu.test'],
            [
                'name' => 'Sari Wulandari',
                'password' => Hash::make('password'),
                'role' => User::ROLE_PETUGAS,
                'commission_type' => 'percentage',
                'commission_value' => 5,
                'fixed_allowance' => 150000,
                'allowance_notes' => 'BBM Rp 100.000, Pulsa Rp 50.000',
                'can_claim_expense' => false,
                'is_active' => true,
            ],
        );

        return $admin;
    }

    /**
     * @param  Collection<int, User>  $collectors
     * @return Collection<int, Customer>
     */
    private function createCustomers($collectors)
    {
        $names = [
            'Ahmad Fauzi', 'Siti Aminah', 'Rudi Hartono', 'Dewi Lestari', 'Joko Susilo',
            'Rina Marlina', 'Agus Setiawan', 'Nur Aisyah', 'Hendra Gunawan', 'Maya Sari',
            'Bambang Wijaya', 'Fitri Handayani', 'Doni Prasetyo', 'Lina Kusuma', 'Eko Saputra',
            'Wulan Purnama', 'Yudi Hermawan', 'Ratna Dewi', 'Slamet Riyadi', 'Indah Permata',
            'Fajar Nugroho', 'Anisa Putri', 'Teguh Prakoso', 'Melati Sari',
        ];

        $areas = ['Blok A - RW 01', 'Blok B - RW 01', 'Blok C - RW 02', 'Blok D - RW 02'];
        $fees = [150000, 150000, 175000, 200000];

        return collect($names)->map(function (string $name, int $index) use ($collectors, $areas, $fees) {
            return Customer::create([
                'customer_code' => 'PLG-'.str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT),
                'name' => $name,
                'phone' => '08'.str_pad((string) (1200000000 + $index * 13579), 10, '0', STR_PAD_LEFT),
                'address' => 'Jl. Melati No. '.($index + 1).', RT '.str_pad((string) (($index % 8) + 1), 2, '0', STR_PAD_LEFT).' / RW 0'.(($index % 2) + 1),
                'area' => $areas[$index % count($areas)],
                'assigned_collector_id' => $collectors[$index % $collectors->count()]->id,
                'monthly_fee' => $fees[$index % count($fees)],
                'status' => $index === 22 ? 'isolated' : ($index === 23 ? 'inactive' : 'active'),
            ]);
        });
    }

    /**
     * @param  Collection<int, Customer>  $customers
     */
    private function createInvoices($customers, Carbon $month): void
    {
        foreach ($customers as $customer) {
            if ($customer->status === 'inactive') {
                continue;
            }

            Invoice::create([
                'invoice_number' => 'INV-'.$month->format('Ym').'-'.$customer->customer_code,
                'customer_id' => $customer->id,
                'billing_period' => $month->copy()->startOfMonth(),
                'amount' => $customer->monthly_fee,
                'status' => 'unpaid',
                'due_date' => $month->copy()->day(10),
            ]);
        }
    }

    /**
     * @param  Collection<int, Customer>  $customers
     * @param  Collection<int, User>  $collectors
     */
    private function createPayments($customers, $collectors, User $admin, Carbon $month, float $ratio, PaymentService $service): void
    {
        $invoices = Invoice::query()
            ->whereBetween('billing_period', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()])
            ->with('customer')
            ->orderBy('id')
            ->get();

        $limit = (int) floor($invoices->count() * $ratio);

        foreach ($invoices->take($limit) as $index => $invoice) {
            $collector = $invoice->customer->assigned_collector_id
                ? $collectors->firstWhere('id', $invoice->customer->assigned_collector_id)
                : $collectors->first();

            // 40% transfer ke admin, 60% tunai lewat petugas.
            $isTransfer = $index % 5 < 2;
            $actor = $isTransfer ? $admin : $collector;

            $paidAt = $month->copy()
                ->addDays(min(27, 2 + ($index % 24)))
                ->setTime(9 + ($index % 8), ($index * 7) % 60);

            $service->record($invoice, [
                'payment_method' => $isTransfer ? 'transfer_admin' : 'cash_collector',
                'amount_paid' => (float) $invoice->amount,
                'paid_at' => $paidAt->toDateTimeString(),
            ], $actor);
        }
    }

    /**
     * @param  Collection<int, User>  $collectors
     */
    private function createDeposits($collectors, Carbon $month, User $admin, DepositService $service, string $mode): void
    {
        foreach ($collectors as $collectorIndex => $collector) {
            $paymentIds = $collector->payments()
                ->where('payment_method', 'cash_collector')
                ->whereNull('deposit_id')
                ->whereBetween('paid_at', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()])
                ->pluck('id')
                ->all();

            if (empty($paymentIds)) {
                continue;
            }

            if ($mode === 'mixed' && $collectorIndex === 1) {
                // Sisakan satu petugas dengan setoran pending agar dashboard hidup.
                $paymentIds = array_slice($paymentIds, 0, max(1, (int) ceil(count($paymentIds) / 2)));
            }

            $deposit = $service->create(
                $collector,
                $paymentIds,
                'Setoran tunai periode '.periode_id($month),
                $month->copy()->endOfMonth()->setTime(16, 0)->toDateTimeString(),
            );

            if ($mode === 'verified' || ($mode === 'mixed' && $collectorIndex === 0)) {
                $service->verify($deposit, $admin);
            }
        }
    }

    /**
     * @param  Collection<int, User>  $collectors
     */
    private function createExpenses(User $admin, $collectors, ExpenseService $service): void
    {
        $expenses = [
            ['Bandwidth', 1800000, 'Langganan bandwidth upstream bulan ini'],
            ['Listrik', 450000, 'Token listrik panel distribusi'],
            ['Alat Jaringan', 850000, 'Pembelian 2 unit ONT dan kabel drop core'],
            ['Transport', 120000, 'Bensin operasional survey pelanggan baru'],
        ];

        foreach ($expenses as $index => [$category, $amount, $description]) {
            $service->create([
                'expense_date' => now()->startOfMonth()->addDays($index * 3)->toDateString(),
                'category' => $category,
                'amount' => $amount,
                'description' => $description,
            ], $admin);
        }

        // Klaim lapangan dari petugas yang masih menunggu persetujuan.
        $service->create([
            'expense_date' => now()->toDateString(),
            'category' => 'Transport',
            'amount' => 75000,
            'description' => 'Bensin penagihan keliling Blok C',
        ], $collectors->first());
    }
}
