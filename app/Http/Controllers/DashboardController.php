<?php

namespace App\Http\Controllers;

use App\Models\CollectorDeposit;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PayrollPayout;
use App\Models\User;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly ReportService $reports) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        return $user->isAdmin()
            ? $this->adminDashboard($user)
            : $this->collectorDashboard($user);
    }

    private function adminDashboard(User $user): View
    {
        $stats = $this->reports->dashboardStats();
        $series = $this->reports->monthlySeries(6);
        $cashPosition = $stats['cash_position'];

        $collectorRows = User::query()
            ->collectors()
            ->withCount('customers')
            ->get()
            ->map(fn (User $collector) => [
                'collector' => $collector,
                'customers' => $collector->customers_count,
                'cash_in_hand' => $collector->cashInHand(),
                'pending_deposit' => $collector->pendingDepositAmount(),
                'commission' => (float) $collector->payments()
                    ->where('payment_method', 'cash_collector')
                    ->forPeriod(now()->format('Y-m'))
                    ->sum('commission_earned'),
            ]);

        $pendingDeposits = CollectorDeposit::query()
            ->where('status', 'pending')
            ->with('collector')
            ->latest('deposited_at')
            ->take(5)
            ->get();

        $recentPayments = Payment::query()
            ->with(['invoice.customer', 'collector'])
            ->latest('paid_at')
            ->take(6)
            ->get();

        $pendingExpenses = Expense::query()
            ->where('status', 'pending')
            ->with('requester')
            ->latest()
            ->take(4)
            ->get();

        $overdueInvoices = Invoice::query()
            ->unpaid()
            ->with('customer.collector')
            ->orderBy('due_date')
            ->take(6)
            ->get();

        return view('dashboard.admin', compact(
            'user',
            'stats',
            'series',
            'cashPosition',
            'collectorRows',
            'pendingDeposits',
            'recentPayments',
            'pendingExpenses',
            'overdueInvoices',
        ));
    }

    private function collectorDashboard(User $user): View
    {
        $period = now()->format('Y-m');
        $recap = $this->reports->collectorRecap($user, $period);

        $cashInHand = $user->cashInHand();
        $pendingDeposit = $user->pendingDepositAmount();

        $recentPayments = $user->payments()
            ->with(['invoice.customer'])
            ->latest('paid_at')
            ->take(6)
            ->get();

        $unpaidCustomers = Customer::query()
            ->where('assigned_collector_id', $user->id)
            ->whereHas('invoices', fn ($query) => $query->unpaid()->forPeriod($period))
            ->with(['invoices' => fn ($query) => $query->unpaid()->forPeriod($period)])
            ->take(8)
            ->get();

        $deposits = $user->deposits()
            ->latest('deposited_at')
            ->take(5)
            ->get();

        $payroll = PayrollPayout::query()
            ->where('collector_id', $user->id)
            ->latest('period_month')
            ->take(3)
            ->get();

        $series = collect(range(5, 0))->map(function ($i) use ($user) {
            $month = now()->startOfMonth()->subMonths($i);

            return [
                'label' => $month->translatedFormat('M'),
                'period' => $month->format('Y-m'),
                'income' => (float) $user->payments()
                    ->where('payment_method', 'cash_collector')
                    ->forPeriod($month->format('Y-m'))
                    ->sum('amount_paid'),
                'expense' => 0.0,
            ];
        })->all();

        return view('dashboard.collector', compact(
            'user',
            'period',
            'recap',
            'cashInHand',
            'pendingDeposit',
            'recentPayments',
            'unpaidCustomers',
            'deposits',
            'payroll',
            'series',
        ));
    }
}
