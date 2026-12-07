<?php

namespace App\Queries;

use App\Models\CashLedger;
use App\Models\CollectorDeposit;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PayrollPayout;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Sumber tunggal untuk membangun query daftar (dengan filter dari request).
 * Dipakai bersama oleh halaman index dan proses ekspor PDF/Excel agar
 * hasil ekspor selalu identik dengan yang tampil di layar.
 */
class ListQueries
{
    public function customers(Request $request, User $user): Builder
    {
        $query = Customer::query()
            ->with('collector')
            ->withCount('invoices');

        if ($user->isPetugas()) {
            $query->where('assigned_collector_id', $user->id);
        } elseif ($request->filled('collector')) {
            $query->where('assigned_collector_id', $request->integer('collector'));
        }

        if ($request->filled('q')) {
            $keyword = $request->string('q')->toString();
            $query->where(function ($q) use ($keyword) {
                $q->where('name', 'like', "%{$keyword}%")
                    ->orWhere('customer_code', 'like', "%{$keyword}%")
                    ->orWhere('phone', 'like', "%{$keyword}%")
                    ->orWhere('address', 'like', "%{$keyword}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('area')) {
            $query->where('area', $request->string('area')->toString());
        }

        return $query->orderBy('name');
    }

    public function invoices(Request $request, User $user): Builder
    {
        $period = $request->input('period', now()->format('Y-m'));

        $query = Invoice::query()
            ->with(['customer.collector', 'payments'])
            ->forPeriod($period === 'all' ? null : $period);

        if ($user->isPetugas()) {
            $query->whereHas('customer', fn ($q) => $q->where('assigned_collector_id', $user->id));
        } elseif ($request->filled('collector')) {
            $query->whereHas('customer', fn ($q) => $q->where('assigned_collector_id', $request->integer('collector')));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('q')) {
            $keyword = $request->string('q')->toString();
            $query->where(function ($q) use ($keyword) {
                $q->where('invoice_number', 'like', "%{$keyword}%")
                    ->orWhereHas('customer', function ($customer) use ($keyword) {
                        $customer->where('name', 'like', "%{$keyword}%")
                            ->orWhere('customer_code', 'like', "%{$keyword}%");
                    });
            });
        }

        return $query->latest('billing_period')->latest('id');
    }

    public function payments(Request $request, User $user): Builder
    {
        $period = $request->input('period', now()->format('Y-m'));

        $query = Payment::query()
            ->with(['invoice.customer.collector', 'collector', 'deposit'])
            ->forPeriod($period === 'all' ? null : $period);

        if ($user->isPetugas()) {
            $query->where('collected_by', $user->id);
        } elseif ($request->filled('collector')) {
            $query->where('collected_by', $request->integer('collector'));
        }

        if ($request->filled('method')) {
            $query->where('payment_method', $request->string('method')->toString());
        }

        if ($request->filled('q')) {
            $keyword = $request->string('q')->toString();
            $query->where(function ($q) use ($keyword) {
                $q->whereHas('invoice', function ($invoice) use ($keyword) {
                    $invoice->where('invoice_number', 'like', "%{$keyword}%")
                        ->orWhereHas('customer', function ($customer) use ($keyword) {
                            $customer->where('name', 'like', "%{$keyword}%")
                                ->orWhere('customer_code', 'like', "%{$keyword}%");
                        });
                });
            });
        }

        return $query->latest('paid_at');
    }

    public function deposits(Request $request, User $user): Builder
    {
        $query = CollectorDeposit::query()->with('collector')->withCount('payments');

        if ($user->isPetugas()) {
            $query->where('collector_id', $user->id);
        } elseif ($request->filled('collector')) {
            $query->where('collector_id', $request->integer('collector'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('q')) {
            $keyword = $request->string('q')->toString();
            $query->where(function ($q) use ($keyword) {
                $q->where('deposit_code', 'like', "%{$keyword}%")
                    ->orWhere('notes', 'like', "%{$keyword}%")
                    ->orWhereHas('collector', fn ($collector) => $collector->where('name', 'like', "%{$keyword}%"));
            });
        }

        return $query->latest('deposited_at');
    }

    public function payrolls(Request $request, User $user): Builder
    {
        $query = PayrollPayout::query()->with('collector');

        if ($user->isPetugas()) {
            $query->where('collector_id', $user->id);
        } elseif ($request->filled('collector')) {
            $query->where('collector_id', $request->integer('collector'));
        }

        if ($request->filled('period') && $request->input('period') !== 'all') {
            $query->where('period_month', $request->input('period'));
        }

        if ($request->filled('q')) {
            $keyword = $request->string('q')->toString();
            $query->where(function ($q) use ($keyword) {
                $q->where('period_month', 'like', "%{$keyword}%")
                    ->orWhereHas('collector', fn ($collector) => $collector->where('name', 'like', "%{$keyword}%"));
            });
        }

        return $query->latest('period_month')->latest('id');
    }

    public function expenses(Request $request, User $user): Builder
    {
        $query = Expense::query()->with(['requester', 'approver']);

        if ($user->isPetugas()) {
            $query->where('requested_by', $user->id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('category')) {
            $query->where('category', $request->string('category')->toString());
        }

        if ($request->filled('q')) {
            $keyword = $request->string('q')->toString();
            $query->where(function ($q) use ($keyword) {
                $q->where('expense_code', 'like', "%{$keyword}%")
                    ->orWhere('description', 'like', "%{$keyword}%");
            });
        }

        return $query->latest('expense_date')->latest('id');
    }

    public function ledgers(Request $request): Builder
    {
        $from = $request->input('from', now()->startOfMonth()->toDateString());
        $to = $request->input('to', now()->toDateString());

        $query = CashLedger::query()->with('creator')->betweenDates($from, $to);

        if ($request->filled('type')) {
            $query->where('type', $request->string('type')->toString());
        }

        if ($request->filled('category')) {
            $query->where('category', $request->string('category')->toString());
        }

        if ($request->filled('q')) {
            $keyword = $request->string('q')->toString();
            $query->where(function ($q) use ($keyword) {
                $q->where('description', 'like', "%{$keyword}%")
                    ->orWhere('category', 'like', "%{$keyword}%")
                    ->orWhereHas('creator', fn ($creator) => $creator->where('name', 'like', "%{$keyword}%"));
            });
        }

        return $query->latest('transaction_date')->latest('id');
    }
}
