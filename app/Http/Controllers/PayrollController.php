<?php

namespace App\Http\Controllers;

use App\Models\PayrollPayout;
use App\Models\User;
use App\Services\PayrollService;
use App\Services\ReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PayrollController extends Controller
{
    public function __construct(
        private readonly PayrollService $payrolls,
        private readonly ReportService $reports,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $period = $request->input('period', now()->format('Y-m'));

        if ($user->isAdmin()) {
            $collectors = User::query()
                ->collectors()
                ->orderBy('name')
                ->get()
                ->map(function (User $collector) use ($period) {
                    $recap = $this->reports->collectorRecap($collector, $period);
                    $payroll = PayrollPayout::query()
                        ->where('collector_id', $collector->id)
                        ->where('period_month', $period)
                        ->first();

                    return [
                        'collector' => $collector,
                        'recap' => $recap,
                        'payroll' => $payroll,
                        'estimate' => round($recap['commission'] + $recap['allowance'], 2),
                    ];
                });

            $history = PayrollPayout::query()
                ->with('collector')
                ->when($request->filled('period'), fn ($q) => $q->where('period_month', $period))
                ->when($request->filled('q'), function ($query) use ($request) {
                    $keyword = $request->string('q')->toString();
                    $query->where(function ($inner) use ($keyword) {
                        $inner->where('period_month', 'like', "%{$keyword}%")
                            ->orWhereHas('collector', fn ($collector) => $collector->where('name', 'like', "%{$keyword}%"));
                    });
                })
                ->latest('period_month')
                ->latest('id')
                ->paginate(10)
                ->withQueryString();

            return view('payroll.index', compact('collectors', 'history', 'period'));
        }

        $payrolls = PayrollPayout::query()
            ->where('collector_id', $user->id)
            ->latest('period_month')
            ->paginate(12);

        $recap = $this->reports->collectorRecap($user, $period);
        $current = PayrollPayout::query()
            ->where('collector_id', $user->id)
            ->where('period_month', $period)
            ->first();

        return view('payroll.collector', compact('payrolls', 'recap', 'current', 'period'));
    }

    public function build(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'collector_id' => ['required', 'exists:users,id'],
            'period_month' => ['required', 'date_format:Y-m'],
            'bonus_or_deduction' => ['nullable', 'numeric'],
        ], [
            'collector_id.required' => 'Pilih petugas.',
            'period_month.required' => 'Pilih periode honor.',
        ]);

        $collector = User::query()->findOrFail($data['collector_id']);

        $payroll = $this->payrolls->build(
            $collector,
            $data['period_month'],
            (float) ($data['bonus_or_deduction'] ?? 0),
        );

        return redirect()->route('payroll.show', $payroll)
            ->with('success', 'Rekap honor '.$collector->name.' periode '.periode_id($data['period_month'].'-01').' berhasil dihitung.');
    }

    public function show(Request $request, PayrollPayout $payroll): View
    {
        $payroll->load('collector');

        if ($request->user()->isPetugas() && $payroll->collector_id !== $request->user()->id) {
            abort(403, 'Anda tidak dapat melihat honor petugas lain.');
        }

        $payments = $payroll->collector->payments()
            ->where('payment_method', 'cash_collector')
            ->forPeriod($payroll->period_month)
            ->with('invoice.customer')
            ->latest('paid_at')
            ->get();

        return view('payroll.show', compact('payroll', 'payments'));
    }

    public function pay(Request $request, PayrollPayout $payroll): RedirectResponse
    {
        $this->payrolls->pay($payroll, $request->user());

        return redirect()->route('payroll.show', $payroll)
            ->with('success', 'Honor '.$payroll->collector->name.' sebesar '.rupiah($payroll->net_payout).' berhasil dicairkan.');
    }
}
