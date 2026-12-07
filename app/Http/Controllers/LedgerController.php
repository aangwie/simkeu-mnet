<?php

namespace App\Http\Controllers;

use App\Models\CashLedger;
use App\Queries\ListQueries;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LedgerController extends Controller
{
    public function __construct(private readonly ListQueries $queries) {}

    public function index(Request $request): View
    {
        $from = $request->input('from', now()->startOfMonth()->toDateString());
        $to = $request->input('to', now()->toDateString());

        $query = $this->queries->ledgers($request);

        $income = (float) (clone $query)->where('type', 'debit')->sum('amount');
        $expense = (float) (clone $query)->where('type', 'credit')->sum('amount');

        $ledgers = $query->paginate(25)->withQueryString();

        $categories = CashLedger::query()->distinct()->orderBy('category')->pluck('category');

        return view('ledger.index', compact('ledgers', 'income', 'expense', 'categories', 'from', 'to'));
    }
}
