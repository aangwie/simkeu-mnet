<?php

namespace App\Http\Controllers;

use App\Models\CashLedger;
use App\Models\User;
use App\Services\ReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function __construct(private readonly ReportService $reports) {}

    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        // Petugas hanya berhak atas rekap penagihan pribadi.
        if ($user->isPetugas()) {
            return redirect()->route('reports.collectors', ['period' => $request->input('period', now()->format('Y-m'))]);
        }

        $period = $request->input('period', now()->format('Y-m'));
        $from = $period.'-01';
        $to = date('Y-m-t', strtotime($from));

        $summary = $this->reports->summary($from, $to);
        $series = $this->reports->monthlySeries(6);
        $method = $this->reports->methodBreakdown($from, $to);
        $receivables = $this->reports->receivables();
        $cashPosition = $this->reports->cashPosition();

        $collectorRecaps = $user->isAdmin()
            ? User::query()->collectors()->orderBy('name')->get()
                ->map(fn (User $collector) => [
                    'collector' => $collector,
                    'recap' => $this->reports->collectorRecap($collector, $period),
                ])
            : collect();

        $recentLedger = CashLedger::query()
            ->with('creator')
            ->betweenDates($from, $to)
            ->latest('transaction_date')
            ->take(8)
            ->get();

        return view('reports.index', compact(
            'summary',
            'series',
            'method',
            'receivables',
            'cashPosition',
            'collectorRecaps',
            'recentLedger',
            'period',
            'from',
            'to',
        ));
    }

    public function cashflow(Request $request): View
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

        $summary = $this->reports->summary($from, $to);

        $ledgers = $query->latest('transaction_date')->latest('id')->paginate(20)->withQueryString();

        $categories = CashLedger::query()->distinct()->orderBy('category')->pluck('category');

        return view('reports.cashflow', compact('ledgers', 'summary', 'categories', 'from', 'to'));
    }

    public function audit(Request $request): View
    {
        $from = $request->input('from', now()->startOfMonth()->toDateString());
        $to = $request->input('to', now()->toDateString());

        $rows = $this->reports->depositAudit($from, $to, $request->input('q'));

        $totals = [
            'collected' => (float) $rows->sum('collected'),
            'verified_deposit' => (float) $rows->sum('verified_deposit'),
            'pending_deposit' => (float) $rows->sum('pending_deposit'),
            'cash_in_hand' => (float) $rows->sum('cash_in_hand'),
            'difference' => (float) $rows->sum('difference'),
        ];

        return view('reports.audit', compact('rows', 'totals', 'from', 'to'));
    }

    public function collectors(Request $request): View
    {
        $period = $request->input('period', now()->format('Y-m'));
        $user = $request->user();

        $rows = User::query()
            ->collectors()
            ->when($request->filled('q'), function ($query) use ($request) {
                $query->where('name', 'like', '%'.$request->string('q')->toString().'%');
            })
            ->orderBy('name')
            ->get()
            ->map(fn (User $collector) => [
                'collector' => $collector,
                'recap' => $this->reports->collectorRecap($collector, $period),
            ]);

        if ($user->isPetugas()) {
            $rows = $rows->where('collector.id', $user->id)->values();
        }

        return view('reports.collectors', compact('rows', 'period'));
    }
}
