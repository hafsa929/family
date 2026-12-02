<?php

namespace App\Http\Controllers;

use App\Support\Format;
use App\Models\Expense;
use App\Models\Transaction;
use App\Models\User;
use App\Services\FundService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class FinanceController extends Controller
{
    public function index(FundService $fund)
    {
        return view('finance.index', [
            'fund' => $fund->summary(),
            'transactions' => Transaction::with('user:id,name')->latest()->take(20)->get(),
            'expenses' => Expense::latest('date')->latest()->take(10)->get(),
            'members' => User::members()->orderBy('id')->pluck('name'),
        ]);
    }

    /**
     * تنزيل نسخة احتياطية كاملة بصيغة SQL (تُستورد في أي قاعدة MySQL / TiDB).
     */
    public function backup()
    {
        $tables = ['users', 'contributions', 'transactions', 'expenses', 'migrations'];
        $filename = 'family-backup-'.Format::now()->format('Y-m-d').'.sql';

        return response()->streamDownload(function () use ($tables) {
            $pdo = DB::connection()->getPdo();
            $isMysql = DB::connection()->getDriverName() === 'mysql';

            echo "-- Backup: family fund\n-- ".Format::now()->format('Y-m-d H:i')."\n";
            echo "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n";

            foreach ($tables as $table) {
                if (! Schema::hasTable($table)) {
                    continue;
                }

                if ($isMysql) {
                    $create = array_values((array) DB::selectOne("SHOW CREATE TABLE `$table`"))[1];
                    echo "DROP TABLE IF EXISTS `$table`;\n$create;\n\n";
                }

                foreach (DB::table($table)->orderBy('id')->cursor() as $row) {
                    $row = (array) $row;
                    $cols = '`'.implode('`,`', array_keys($row)).'`';
                    $vals = array_map(fn ($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), array_values($row));
                    echo "INSERT INTO `$table` ($cols) VALUES (".implode(',', $vals).");\n";
                }

                echo "\n";
            }

            echo "SET FOREIGN_KEY_CHECKS=1;\n";
        }, $filename, ['Content-Type' => 'application/sql; charset=UTF-8']);
    }

    public function printExpenses(FundService $fund)
    {
        $expenses = Expense::orderBy('date')->orderBy('id')->get();

        return view('reports.expenses', [
            'expenses' => $expenses,
            'total' => $expenses->sum('amount'),
            'fund' => $fund->summary(),
        ]);
    }

    public function store(Request $request, FundService $fund)
    {
        $balance = $fund->summary()['balance'];

        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01', 'max:'.max(0, $balance)],
            'reason' => ['required', 'string', 'max:500'],
            'beneficiary' => ['nullable', 'string', 'max:255'],
        ], [
            'amount.max' => 'المبلغ أكبر من رصيد الصندوق الحالي.',
        ]);

        DB::transaction(function () use ($data) {
            $expense = Expense::create([
                ...$data,
                'created_by' => auth()->id(),
                'date' => Format::now()->toDateString(),
            ]);

            Transaction::create([
                'user_id' => auth()->id(),
                'type' => 'withdraw',
                'amount' => $data['amount'],
                'reference_type' => 'expense',
                'reference_id' => $expense->id,
                'description' => $data['reason'],
            ]);
        });

        return redirect()->route('finance')->with('success', 'تم تسجيل المصروف.');
    }
}
