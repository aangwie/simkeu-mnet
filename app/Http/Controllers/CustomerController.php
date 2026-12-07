<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\User;
use App\Queries\ListQueries;
use App\Services\CustomerImportService;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CustomerController extends Controller
{
    public function __construct(
        private readonly ListQueries $queries,
        private readonly CustomerImportService $imports,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        $customers = $this->queries->customers($request, $user)->paginate(12)->withQueryString();

        $areas = Customer::query()
            ->when($user->isPetugas(), fn ($q) => $q->where('assigned_collector_id', $user->id))
            ->whereNotNull('area')
            ->distinct()
            ->orderBy('area')
            ->pluck('area');

        $collectors = $user->isAdmin()
            ? User::query()->collectors()->orderBy('name')->get()
            : collect();

        return view('customers.index', compact('customers', 'areas', 'collectors'));
    }

    public function create(): View
    {
        $collectors = User::query()->collectors()->orderBy('name')->get();

        return view('customers.create', compact('collectors'));
    }

    /**
     * Unduh template Excel untuk impor pelanggan.
     */
    public function template(): BinaryFileResponse
    {
        return $this->imports->template();
    }

    /**
     * Impor pelanggan dari berkas Excel yang diunggah.
     */
    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls', 'max:5120'],
        ], [
            'file.required' => 'Pilih berkas Excel yang akan diimpor.',
            'file.mimes' => 'Berkas harus berformat .xlsx atau .xls.',
            'file.max' => 'Ukuran berkas maksimal 5 MB.',
        ]);

        $result = $this->imports->import($request->file('file'));

        $redirect = redirect()->route('customers.index');

        if ($result['imported'] > 0) {
            $message = $result['imported'].' pelanggan berhasil diimpor.';

            if ($result['skipped'] > 0) {
                $message .= ' '.$result['skipped'].' baris dilewati.';
            }

            $redirect = $redirect->with('success', $message);
        } elseif ($result['skipped'] === 0) {
            $redirect = $redirect->with('info', 'Tidak ada data pelanggan yang diimpor.');
        }

        if ($result['errors'] !== []) {
            $redirect = $redirect->with('warning', $result['errors']);
        }

        return $redirect;
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        if (empty($data['customer_code'])) {
            $data['customer_code'] = $this->generateCode();
        }

        Customer::create($data);

        return redirect()->route('customers.index')
            ->with('success', 'Pelanggan "'.$data['name'].'" berhasil ditambahkan.');
    }

    public function show(Request $request, Customer $customer): View
    {
        $this->authorizeCustomer($request, $customer);

        $customer->load(['collector', 'invoices' => fn ($q) => $q->with('payments')->latest('billing_period')]);

        $invoices = $customer->invoices()->with('payments')->latest('billing_period')->paginate(10);

        $payments = $customer->payments()->with(['collector', 'invoice'])->latest('paid_at')->take(10)->get();

        return view('customers.show', compact('customer', 'invoices', 'payments'));
    }

    public function edit(Customer $customer): View
    {
        $collectors = User::query()->collectors()->orderBy('name')->get();

        return view('customers.edit', compact('customer', 'collectors'));
    }

    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $data = $this->validated($request, $customer);
        $customer->update($data);

        return redirect()->route('customers.show', $customer)
            ->with('success', 'Data pelanggan berhasil diperbarui.');
    }

    public function destroy(Request $request, Customer $customer): RedirectResponse
    {
        $hasLockedDeposit = $customer->payments()
            ->whereHas('deposit', fn ($query) => $query->whereIn('status', ['pending', 'verified']))
            ->exists();

        if ($hasLockedDeposit) {
            return back()->withErrors([
                'customer' => 'Pelanggan ini memiliki pembayaran yang sudah masuk setoran. Selesaikan setoran terlebih dahulu sebelum menghapus pelanggan.',
            ]);
        }

        $name = $customer->name;

        foreach ($customer->invoices()->with('payments')->get() as $invoice) {
            foreach ($invoice->payments as $payment) {
                app(PaymentService::class)->delete($payment);
            }
            $invoice->delete();
        }

        $customer->delete();

        return redirect()->route('customers.index')
            ->with('success', 'Pelanggan "'.$name.'" beserta tagihannya berhasil dihapus.');
    }

    private function validated(Request $request, ?Customer $customer = null): array
    {
        return $request->validate([
            'customer_code' => [
                'nullable', 'string', 'max:50',
                Rule::unique('customers', 'customer_code')->ignore($customer?->id),
            ],
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:1000'],
            'area' => ['nullable', 'string', 'max:100'],
            'assigned_collector_id' => ['nullable', 'exists:users,id'],
            'monthly_fee' => ['required', 'numeric', 'min:0'],
            'status' => ['required', Rule::in(['active', 'isolated', 'inactive'])],
        ], [
            'name.required' => 'Nama pelanggan wajib diisi.',
            'monthly_fee.required' => 'Biaya bulanan wajib diisi.',
            'monthly_fee.numeric' => 'Biaya bulanan harus berupa angka.',
        ]);
    }

    private function generateCode(): string
    {
        $sequence = Customer::query()->count() + 1;

        do {
            $code = 'PLG-'.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
            $sequence++;
        } while (Customer::query()->where('customer_code', $code)->exists());

        return $code;
    }

    private function authorizeCustomer(Request $request, Customer $customer): void
    {
        if ($request->user()->isPetugas() && $customer->assigned_collector_id !== $request->user()->id) {
            abort(403, 'Pelanggan ini bukan wilayah tugas Anda.');
        }
    }
}
