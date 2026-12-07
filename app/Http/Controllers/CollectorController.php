<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CollectorController extends Controller
{
    public function index(): View
    {
        $period = now()->format('Y-m');

        $collectors = User::query()
            ->collectors()
            ->withCount('customers')
            ->orderBy('name')
            ->get()
            ->map(fn (User $collector) => [
                'collector' => $collector,
                'cash_in_hand' => $collector->cashInHand(),
                'pending_deposit' => $collector->pendingDepositAmount(),
                'commission_month' => (float) $collector->payments()
                    ->where('payment_method', 'cash_collector')
                    ->forPeriod($period)
                    ->sum('commission_earned'),
                'transactions_month' => $collector->payments()
                    ->where('payment_method', 'cash_collector')
                    ->forPeriod($period)
                    ->count(),
            ]);

        return view('collectors.index', compact('collectors'));
    }

    public function create(): View
    {
        return view('collectors.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        User::create($data + ['role' => User::ROLE_PETUGAS]);

        return redirect()->route('collectors.index')
            ->with('success', 'Akun petugas "'.$data['name'].'" berhasil dibuat.');
    }

    public function edit(User $collector): View
    {
        abort_unless($collector->isPetugas(), 404);

        return view('collectors.edit', compact('collector'));
    }

    public function update(Request $request, User $collector): RedirectResponse
    {
        abort_unless($collector->isPetugas(), 404);

        $data = $this->validated($request, $collector);

        if (empty($data['password'])) {
            unset($data['password']);
        }

        $collector->update($data);

        return redirect()->route('collectors.index')
            ->with('success', 'Data petugas "'.$collector->name.'" berhasil diperbarui.');
    }

    public function destroy(User $collector): RedirectResponse
    {
        abort_unless($collector->isPetugas(), 404);

        $hasHistory = $collector->payments()->exists()
            || $collector->deposits()->exists()
            || $collector->payrolls()->exists();

        if ($hasHistory) {
            $collector->update(['is_active' => false]);

            return redirect()->route('collectors.index')
                ->with('success', 'Petugas "'.$collector->name.'" memiliki riwayat transaksi sehingga hanya dinonaktifkan.');
        }

        $collector->delete();

        return redirect()->route('collectors.index')
            ->with('success', 'Akun petugas "'.$collector->name.'" berhasil dihapus.');
    }

    private function validated(Request $request, ?User $collector = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required', 'email', 'max:255',
                Rule::unique('users', 'email')->ignore($collector?->id),
            ],
            'password' => [$collector ? 'nullable' : 'required', 'string', 'min:6'],
            'commission_type' => ['required', Rule::in(['fixed', 'percentage'])],
            'commission_value' => ['required', 'numeric', 'min:0'],
            'fixed_allowance' => ['nullable', 'numeric', 'min:0'],
            'allowance_notes' => ['nullable', 'string', 'max:1000'],
            'can_claim_expense' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Nama petugas wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.unique' => 'Email sudah digunakan akun lain.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 6 karakter.',
            'commission_type.required' => 'Pilih tipe komisi.',
            'commission_value.required' => 'Nilai komisi wajib diisi.',
        ]) + [
            'fixed_allowance' => 0,
            'can_claim_expense' => false,
            'is_active' => false,
        ];
    }
}
