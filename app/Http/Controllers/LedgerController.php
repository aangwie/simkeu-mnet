<?php

namespace App\Http\Controllers;

use App\Models\CashLedger;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LedgerController extends Controller
{
    public function index(Request $request): View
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
                    ->orWhere('category', 'like', "%{$keyword}%");
            });
        }

        $income = (float) (clone $query)->where('type', 'debit')->sum('amount');
        $expense = (float) (clone $query)->where('type', 'credit')->sum('amount');

        $ledgers = $query->latest('transaction_date')->latest('id')->paginate(25)->withQueryString();

        $categories = CashLedger::query()->distinct()->orderBy('category')->pluck('category');

        return view('ledger.index', compact('ledgers', 'income', 'expense', 'categories', 'from', 'to'));
    }
}
