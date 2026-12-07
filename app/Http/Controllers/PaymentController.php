<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use App\Queries\ListQueries;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function __construct(
        private readonly PaymentService $payments,
        private readonly ListQueries $queries,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $period = $request->input('period', now()->format('Y-m'));

        $query = $this->queries->payments($request, $user);

        $summary = (clone $query)->get();

        $totals = [
            'amount' => (float) $summary->sum('amount_paid'),
            'commission' => (float) $summary->sum('commission_earned'),
            'count' => $summary->count(),
            'transfer' => (float) $summary->where('payment_method', 'transfer_admin')->sum('amount_paid'),
            'cash_collector' => (float) $summary->where('payment_method', 'cash_collector')->sum('amount_paid'),
            'cash_admin' => (float) $summary->where('payment_method', 'cash_admin')->sum('amount_paid'),
        ];

        $payments = $query->paginate(15)->withQueryString();

        $collectors = $user->isAdmin()
            ? User::query()->collectors()->orderBy('name')->get()
            : collect();

        return view('payments.index', compact('payments', 'totals', 'period', 'collectors'));
    }

    public function create(Request $request): View
    {
        $user = $request->user();

        $query = Invoice::query()
            ->unpaid()
            ->with(['customer', 'payments']);

        if ($user->isPetugas()) {
            $query->whereHas('customer', fn ($q) => $q->where('assigned_collector_id', $user->id));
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

        $invoices = $query->orderBy('due_date')->take(60)->get();

        $selectedInvoice = null;
        if ($request->filled('invoice')) {
            $selectedInvoice = Invoice::query()
                ->with(['customer', 'payments'])
                ->find($request->integer('invoice'));

            if ($selectedInvoice && $user->isPetugas()
                && $selectedInvoice->customer->assigned_collector_id !== $user->id) {
                $selectedInvoice = null;
            }
        }

        return view('payments.create', compact('invoices', 'selectedInvoice'));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        // Nominal dikirim dalam format rupiah (mis. "150.000"). Ambil angkanya saja
        // agar input teks tetap valid di semua browser tanpa validasi bawaan number.
        $request->merge([
            'amount_paid' => preg_replace('/\D+/', '', (string) $request->input('amount_paid', '')),
        ]);

        $allowedMethods = $user->isAdmin()
            ? ['transfer_admin', 'cash_admin']
            : ['cash_collector'];

        $data = $request->validate([
            'invoice_id' => ['required', 'exists:invoices,id'],
            'payment_method' => ['required', Rule::in($allowedMethods)],
            'amount_paid' => ['required', 'numeric', 'min:1'],
            'paid_at' => ['nullable', 'date'],
            'proof' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'invoice_id.required' => 'Pilih tagihan yang akan dibayar.',
            'payment_method.required' => 'Pilih metode pembayaran.',
            'amount_paid.required' => 'Nominal pembayaran wajib diisi.',
            'amount_paid.min' => 'Nominal pembayaran minimal Rp 1.',
            'proof.image' => 'Bukti transfer harus berupa gambar.',
            'proof.max' => 'Ukuran bukti transfer maksimal 2 MB.',
        ]);

        // Form hanya meminta tanggal. Simpan jam pencatatan saat ini agar urutan
        // transaksi dalam satu hari tetap akurat dan tidak tampil sebagai 00:00.
        if (! empty($data['paid_at']) && ! str_contains($data['paid_at'], ':')) {
            $data['paid_at'] .= ' '.now()->format('H:i:s');
        }

        $invoice = Invoice::query()->with('customer')->findOrFail($data['invoice_id']);

        if ($user->isPetugas() && $invoice->customer->assigned_collector_id !== $user->id) {
            abort(403, 'Tagihan ini bukan wilayah tugas Anda.');
        }

        if ($data['payment_method'] !== 'cash_collector' && $user->isPetugas()) {
            abort(403, 'Petugas hanya dapat mencatat pembayaran tunai.');
        }

        $payment = $this->payments->record($invoice, $data, $user);

        return redirect()->route('invoices.show', $invoice)
            ->with('success', 'Pembayaran '.rupiah($payment->amount_paid).' untuk '.$invoice->invoice_number.' berhasil dicatat.');
    }

    public function show(Request $request, Payment $payment): View
    {
        $payment->load(['invoice.customer.collector', 'collector', 'deposit']);

        if ($request->user()->isPetugas() && $payment->collected_by !== $request->user()->id) {
            abort(403, 'Anda tidak dapat melihat pembayaran ini.');
        }

        return view('payments.show', compact('payment'));
    }

    public function destroy(Request $request, Payment $payment): RedirectResponse
    {
        if ($payment->deposit && in_array($payment->deposit->status, ['pending', 'verified'], true)) {
            return back()->withErrors([
                'payment' => 'Pembayaran ini sudah termasuk dalam setoran. Tolak/batalkan setoran terlebih dahulu melalui menu Setoran Kas.',
            ]);
        }

        $invoice = $payment->invoice;
        $amount = $payment->amount_paid;

        $this->payments->delete($payment);

        return redirect()->route('invoices.show', $invoice)
            ->with('success', 'Pembayaran sebesar '.rupiah($amount).' berhasil dibatalkan.');
    }
}
