<?php

namespace App\Http\Controllers;

use App\Models\CollectorDeposit;
use App\Models\User;
use App\Services\DepositService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DepositController extends Controller
{
    public function __construct(private readonly DepositService $deposits) {}

    public function index(Request $request): View
    {
        $user = $request->user();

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

        $totals = [
            'pending' => (float) (clone $query)->where('status', 'pending')->sum('total_cash_amount'),
            'verified' => (float) (clone $query)->where('status', 'verified')->sum('total_cash_amount'),
            'count' => (clone $query)->count(),
        ];

        $deposits = $query->latest('deposited_at')->paginate(12)->withQueryString();

        $collectors = $user->isAdmin()
            ? User::query()->collectors()->orderBy('name')->get()
            : collect();

        $cashInHand = $user->isPetugas() ? $user->cashInHand() : null;
        $pendingAmount = $user->isPetugas() ? $user->pendingDepositAmount() : null;

        return view('deposits.index', compact('deposits', 'totals', 'collectors', 'cashInHand', 'pendingAmount'));
    }

    public function create(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if (! $user->isPetugas()) {
            return redirect()->route('deposits.index')
                ->withErrors(['deposit' => 'Hanya petugas yang dapat mengajukan setoran.']);
        }

        $payments = $user->payments()
            ->where('payment_method', 'cash_collector')
            ->where(function ($query) {
                $query->whereNull('deposit_id')
                    ->orWhereHas('deposit', fn ($q) => $q->where('status', 'rejected'));
            })
            ->with(['invoice.customer'])
            ->latest('paid_at')
            ->get();

        return view('deposits.create', compact('payments'));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'payment_ids' => ['required', 'array', 'min:1'],
            'payment_ids.*' => ['integer', 'exists:payments,id'],
            'deposited_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'payment_ids.required' => 'Pilih minimal satu transaksi tunai untuk disetorkan.',
            'payment_ids.min' => 'Pilih minimal satu transaksi tunai untuk disetorkan.',
        ]);

        $deposit = $this->deposits->create(
            $user,
            $data['payment_ids'],
            $data['notes'] ?? null,
            $data['deposited_at'] ?? null,
        );

        return redirect()->route('deposits.show', $deposit)
            ->with('success', 'Setoran '.$deposit->deposit_code.' sebesar '.rupiah($deposit->total_cash_amount).' berhasil diajukan. Menunggu verifikasi admin.');
    }

    public function show(Request $request, CollectorDeposit $deposit): View
    {
        $deposit->load(['collector', 'verifier', 'payments.invoice.customer']);

        if ($request->user()->isPetugas() && $deposit->collector_id !== $request->user()->id) {
            abort(403, 'Anda tidak dapat melihat setoran ini.');
        }

        return view('deposits.show', compact('deposit'));
    }

    public function verify(Request $request, CollectorDeposit $deposit): RedirectResponse
    {
        $this->deposits->verify($deposit, $request->user());

        return redirect()->route('deposits.show', $deposit)
            ->with('success', 'Setoran '.$deposit->deposit_code.' berhasil diverifikasi dan saldo masuk ke kas utama.');
    }

    public function reject(Request $request, CollectorDeposit $deposit): RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $this->deposits->reject($deposit, $request->user(), $data['reason'] ?? null);

        return redirect()->route('deposits.show', $deposit)
            ->with('success', 'Setoran '.$deposit->deposit_code.' ditolak. Dana dikembalikan ke kas pegangan petugas.');
    }

    public function cancel(Request $request, CollectorDeposit $deposit): RedirectResponse
    {
        $this->deposits->cancel($deposit, $request->user());

        return redirect()->route('deposits.index')
            ->with('success', 'Pengajuan setoran berhasil dibatalkan.');
    }
}
