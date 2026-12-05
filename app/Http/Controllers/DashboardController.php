<?php

namespace App\Http\Controllers;

use App\Support\Format;
use App\Models\Contribution;
use App\Models\Expense;
use App\Models\Loan;
use App\Models\Transaction;
use App\Models\User;
use App\Services\FundService;
use App\Support\Album;

class DashboardController extends Controller
{
    public function index(FundService $fund)
    {
        $month = Format::now()->format('Y-m');

        // اشتراكات الشهر الحالي: عضو لكل خانة
        $beads = Contribution::with('user:id,name')
            ->where('month', $month)
            ->orderBy('user_id')
            ->get();

        $members = User::members()->where('status', 'active')->orderBy('id');

        return view('dashboard', [
            'fund' => $fund->summary(),
            'membersCount' => (clone $members)->count(),
            'memberNames' => (clone $members)->take(4)->pluck('name'),
            'month' => $month,
            'beads' => $beads,
            'monthExpected' => $beads->sum('expected_amount'),
            'monthPaid' => $beads->sum('paid_amount'),
            'expensesCount' => Expense::count(),
            'totalTransactions' => Transaction::count(),
            'transactionsToday' => Transaction::whereBetween('created_at', [Format::now()->startOfDay()->utc(), Format::now()->endOfDay()->utc()])->count(),
            'recent' => Transaction::with('user:id,name')->latest()->take(5)->get(),
            'album' => Album::images(),
            'loans' => Loan::with('user:id,name')->withSum('payments as paid_sum', 'amount')->open()->orderBy('due_date')->get(),
        ]);
    }
}
