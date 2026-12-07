<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Services\ExpenseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    public function __construct(private readonly ExpenseService $expenses) {}

    public function index(Request $request): View
    {
        $user = $request->user();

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

        $totals = [
            'approved' => (float) (clone $query)->where('status', 'approved')->sum('amount'),
            'pending' => (float) (clone $query)->where('status', 'pending')->sum('amount'),
            'count' => (clone $query)->count(),
        ];

        $expenses = $query->latest('expense_date')->latest('id')->paginate(15)->withQueryString();

        $categories = Expense::query()
            ->when($user->isPetugas(), fn ($q) => $q->where('requested_by', $user->id))
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        return view('expenses.index', compact('expenses', 'totals', 'categories'));
    }

    public function create(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->isPetugas() && ! $user->can_claim_expense) {
            return redirect()->route('expenses.index')
                ->withErrors(['expense' => 'Anda belum diizinkan mengajukan klaim pengeluaran. Hubungi admin.']);
        }

        $categories = [
            'Bandwidth' => 'Bandwidth / Internet Upstream',
            'Listrik' => 'Listrik & Daya',
            'Alat Jaringan' => 'Alat & Perangkat Jaringan',
            'Transport' => 'Transport / Bensin',
            'Konsumsi' => 'Konsumsi',
            'Pemeliharaan' => 'Pemeliharaan & Perbaikan',
            'Lain-lain' => 'Lain-lain',
        ];

        return view('expenses.create', compact('categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->isPetugas() && ! $user->can_claim_expense) {
            abort(403, 'Anda belum diizinkan mengajukan klaim pengeluaran.');
        }

        $data = $request->validate([
            'expense_date' => ['required', 'date'],
            'category' => ['required', 'string', 'max:100'],
            'amount' => ['required', 'numeric', 'min:1'],
            'description' => ['nullable', 'string', 'max:1000'],
        ], [
            'expense_date.required' => 'Tanggal pengeluaran wajib diisi.',
            'category.required' => 'Kategori pengeluaran wajib dipilih.',
            'amount.required' => 'Nominal pengeluaran wajib diisi.',
        ]);

        $expense = $this->expenses->create($data, $user);

        return redirect()->route('expenses.index')
            ->with('success', $user->isAdmin()
                ? 'Pengeluaran '.$expense->expense_code.' berhasil dicatat dan kas utama berkurang '.rupiah($expense->amount).'.'
                : 'Klaim '.$expense->expense_code.' berhasil diajukan, menunggu persetujuan admin.');
    }

    public function approve(Request $request, Expense $expense): RedirectResponse
    {
        $this->expenses->approve($expense, $request->user());

        return redirect()->route('expenses.index')
            ->with('success', 'Klaim '.$expense->expense_code.' disetujui dan dicatat sebagai pengeluaran kas utama.');
    }

    public function reject(Request $request, Expense $expense): RedirectResponse
    {
        $this->expenses->reject($expense, $request->user());

        return redirect()->route('expenses.index')
            ->with('success', 'Klaim '.$expense->expense_code.' ditolak.');
    }
}
