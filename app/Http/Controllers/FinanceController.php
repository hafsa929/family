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
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class FinanceController extends Controller
{
    public function index(FundService $fund)
    {
        $members = User::members()->orderBy('id')->get(['id', 'name', 'status']);
        $balances = $fund->memberBalances($members->pluck('id'));

        return view('finance.index', [
            'fund' => $fund->summary(),
            'transactions' => Transaction::with('user:id,name')->latest()->take(20)->get(),
            'expenses' => Expense::with('member:id,name')->latest('date')->latest()->take(10)->get(),
            // للقوائم في نافذة المصروف: الاسم والرصيد المتاح لكل عضو
            'members' => $members->map(fn ($m) => ['id' => $m->id, 'name' => $m->name, 'balance' => $balances[$m->id] ?? 0]),
            'shareExpenses' => self::expensesShareLink(),
        ]);
    }

    /** رابط عام موقّع لكشف المصروفات (صالح 30 يوماً) */
    public static function expensesShareLink(): string
    {
        return URL::temporarySignedRoute('share.expenses', now()->addDays(30));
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
        return view('reports.expenses', $this->expensesData($fund) + ['autoPrint' => request()->boolean('print')]);
    }

    /** نسخة عامة للمشاركة (بدون تسجيل دخول) */
    public function sharedExpenses(FundService $fund)
    {
        return view('reports.expenses', $this->expensesData($fund) + ['autoPrint' => false]);
    }

    private function expensesData(FundService $fund): array
    {
        $expenses = Expense::with('member:id,name')->orderBy('date')->orderBy('id')->get();

        return [
            'expenses' => $expenses,
            'total' => $expenses->sum('amount'),
            'fromFund' => $expenses->whereNull('member_id')->sum('amount'),
            'fromMembers' => $expenses->whereNotNull('member_id')->sum('amount'),
            'fund' => $fund->summary(),
        ];
    }

    /**
     * تسجيل مصروف من أحد مصدرين:
     * - من الصندوق العام (كما كان)
     * - من رصيد عضو: لا يتجاوز رصيده المتاح، ويظهر في كشف حسابه
     * والمستفيد إما عضو من القائمة أو شخص آخر يُكتب اسمه.
     */
    public function store(Request $request, FundService $fund)
    {
        $member = Rule::exists('users', 'id')->where('is_admin', false);

        $data = $request->validate([
            'source' => ['required', 'in:fund,member'],
            'member_id' => ['nullable', 'required_if:source,member', 'integer', $member],
            'to' => ['required', 'in:member,other'],
            'beneficiary_user_id' => ['nullable', 'required_if:to,member', 'integer', $member],
            'beneficiary' => ['nullable', 'required_if:to,other', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'reason' => ['required', 'string', 'max:500'],
        ], [
            'member_id.required_if' => 'اختر العضو الذي سيُصرف من رصيده.',
            'beneficiary_user_id.required_if' => 'اختر العضو المستفيد.',
            'beneficiary.required_if' => 'اكتب اسم المستفيد.',
        ]);

        $fromMember = $data['source'] === 'member' ? (int) $data['member_id'] : null;
        $toMember = $data['to'] === 'member' ? (int) $data['beneficiary_user_id'] : null;
        $amount = round((float) $data['amount'], 2);

        if ($fromMember && $fromMember === $toMember) {
            throw ValidationException::withMessages(['beneficiary_user_id' => 'لا يمكن أن يكون المستفيد هو نفس العضو صاحب الرصيد.']);
        }

        DB::transaction(function () use ($data, $fromMember, $toMember, $amount, $fund) {
            // قفل صف العضو حتى لا يُصرف من رصيده مرتين في نفس اللحظة
            $donor = $fromMember ? User::lockForUpdate()->findOrFail($fromMember) : null;

            $balance = $fund->summary()['balance'];
            if ($amount > $balance) {
                throw ValidationException::withMessages(['amount' => 'المبلغ أكبر من رصيد الصندوق الحالي ('.Format::money2($balance).' د.ل).']);
            }

            if ($donor) {
                $available = $fund->memberBalance($donor->id);
                if ($amount > $available) {
                    throw ValidationException::withMessages(['amount' => 'المبلغ أكبر من رصيد '.$donor->name.' المتاح ('.Format::money2($available).' د.ل).']);
                }
            }

            $beneficiary = $toMember ? User::find($toMember)->name : trim($data['beneficiary']);

            $expense = Expense::create([
                'amount' => $amount,
                'member_id' => $donor?->id,
                'reason' => $data['reason'],
                'beneficiary' => $beneficiary,
                'beneficiary_user_id' => $toMember,
                'created_by' => auth()->id(),
                'date' => Format::now()->toDateString(),
            ]);

            Transaction::create([
                // صرف من رصيد عضو يُسجَّل باسمه حتى يظهر في كشف حسابه
                'user_id' => $donor?->id ?? auth()->id(),
                'type' => 'withdraw',
                'amount' => $amount,
                'reference_type' => $donor ? 'member_expense' : 'expense',
                'reference_id' => $expense->id,
                'description' => $donor
                    ? 'صرف من رصيد '.$donor->name.' لصالح '.$beneficiary.': '.$data['reason']
                    : $data['reason'],
            ]);
        });

        return redirect()->route('finance')->with('success', $fromMember ? 'تم الصرف من رصيد العضو.' : 'تم تسجيل المصروف.');
    }
}
