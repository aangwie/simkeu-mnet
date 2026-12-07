<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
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

        $summary = (clone $query)->get();

        $invoices = $query->latest('billing_period')->latest('id')->paginate(15)->withQueryString();

        $totals = [
            'amount' => (float) $summary->sum('amount'),
            'paid' => (float) $summary->sum(fn (Invoice $invoice) => $invoice->paid_amount),
            'unpaid' => (float) $summary->sum(fn (Invoice $invoice) => $invoice->remaining_amount),
            'count' => $summary->count(),
            'paid_count' => $summary->where('status', 'paid')->count(),
        ];

        $collectors = $user->isAdmin()
            ? User::query()->collectors()->orderBy('name')->get()
            : collect();

        return view('invoices.index', compact('invoices', 'totals', 'period', 'collectors'));
    }

    public function create(Request $request): View
    {
        $customers = Customer::query()
            ->where('status', '!=', 'inactive')
            ->orderBy('name')
            ->get();

        $selected = $request->integer('customer');
        $period = $request->input('period', now()->format('Y-m'));

        return view('invoices.create', compact('customers', 'selected', 'period'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'billing_period' => ['required', 'date_format:Y-m'],
            'amount' => ['required', 'numeric', 'min:1'],
            'due_date' => ['required', 'date'],
        ], [
            'customer_id.required' => 'Pilih pelanggan terlebih dahulu.',
            'billing_period.required' => 'Periode tagihan wajib dipilih.',
            'amount.required' => 'Nominal tagihan wajib diisi.',
        ]);

        $customer = Customer::findOrFail($data['customer_id']);
        $billingPeriod = $data['billing_period'].'-01';

        $exists = Invoice::query()
            ->where('customer_id', $customer->id)
            ->whereDate('billing_period', $billingPeriod)
            ->exists();

        if ($exists) {
            return back()->withInput()->withErrors([
                'billing_period' => 'Tagihan untuk pelanggan ini pada periode tersebut sudah ada.',
            ]);
        }

        $invoice = Invoice::create([
            'invoice_number' => $this->generateNumber($customer, $data['billing_period']),
            'customer_id' => $customer->id,
            'billing_period' => $billingPeriod,
            'amount' => $data['amount'],
            'status' => 'unpaid',
            'due_date' => $data['due_date'],
        ]);

        return redirect()->route('invoices.show', $invoice)
            ->with('success', 'Tagihan '.$invoice->invoice_number.' berhasil dibuat.');
    }

    /**
     * Buat tagihan massal untuk semua pelanggan aktif pada satu periode.
     */
    public function generate(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'period' => ['required', 'date_format:Y-m'],
            'due_date' => ['required', 'date'],
        ], [
            'period.required' => 'Periode tagihan wajib dipilih.',
            'due_date.required' => 'Jatuh tempo wajib diisi.',
        ]);

        $period = $data['period'];
        $billingPeriod = $period.'-01';

        $created = 0;
        $skipped = 0;

        DB::transaction(function () use ($period, $billingPeriod, $data, &$created, &$skipped) {
            Customer::query()
                ->where('status', 'active')
                ->where('monthly_fee', '>', 0)
                ->orderBy('name')
                ->each(function (Customer $customer) use ($period, $billingPeriod, $data, &$created, &$skipped) {
                    $exists = Invoice::query()
                        ->where('customer_id', $customer->id)
                        ->whereDate('billing_period', $billingPeriod)
                        ->exists();

                    if ($exists) {
                        $skipped++;

                        return;
                    }

                    Invoice::create([
                        'invoice_number' => $this->generateNumber($customer, $period),
                        'customer_id' => $customer->id,
                        'billing_period' => $billingPeriod,
                        'amount' => $customer->monthly_fee,
                        'status' => 'unpaid',
                        'due_date' => $data['due_date'],
                    ]);

                    $created++;
                });
        });

        return redirect()->route('invoices.index', ['period' => $period])
            ->with('success', "Tagihan massal selesai: {$created} tagihan dibuat, {$skipped} dilewati karena sudah ada.");
    }

    public function show(Request $request, Invoice $invoice): View
    {
        $invoice->load(['customer.collector', 'payments.collector', 'payments.deposit']);

        if ($request->user()->isPetugas()
            && $invoice->customer->assigned_collector_id !== $request->user()->id) {
            abort(403, 'Tagihan ini bukan wilayah tugas Anda.');
        }

        return view('invoices.show', compact('invoice'));
    }

    public function destroy(Request $request, Invoice $invoice): RedirectResponse
    {
        if ($invoice->payments()->exists()) {
            return back()->withErrors([
                'invoice' => 'Tagihan yang sudah memiliki pembayaran tidak dapat dihapus. Hapus pembayarannya terlebih dahulu.',
            ]);
        }

        $number = $invoice->invoice_number;
        $invoice->delete();

        return redirect()->route('invoices.index')
            ->with('success', 'Tagihan '.$number.' berhasil dihapus.');
    }

    private function generateNumber(Customer $customer, string $period): string
    {
        $base = 'INV-'.str_replace('-', '', $period).'-'.$customer->customer_code;
        $number = $base;
        $sequence = 2;

        while (Invoice::query()->where('invoice_number', $number)->exists()) {
            $number = $base.'-'.$sequence;
            $sequence++;
        }

        return $number;
    }
}
