<?php

namespace App\Http\Controllers;

use App\Support\Format;
use App\Models\Expense;
use App\Models\Contribution;
use App\Models\Loan;
use App\Models\LoanPayment;
use App\Models\Transaction;
use App\Models\User;
use App\Services\FundService;
use App\Support\XlsxWriter;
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
            'loans' => Loan::with('user:id,name,phone')->withSum('payments as paid_sum', 'amount')
                ->open()->orderBy('due_date')->get(),
            'settledCount' => Loan::whereNotNull('settled_at')->count(),
            'shareLoans' => LoanController::shareLink(),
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
        $tables = ['users', 'contributions', 'transactions', 'expenses', 'loans', 'loan_payments', 'migrations'];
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

    /**
     * تصدير Excel للقراءة والمراجعة (ليس للاسترجاع: الاسترجاع يكون من نسخة SQL).
     * ورقة لكل قسم، بلا كلمات مرور.
     */
    public function exportExcel(FundService $fund)
    {
        $f = fn ($v) => round((float) $v, 2);
        $date = fn ($d) => $d ? Format::local($d)->format('Y-m-d') : '';
        $summary = $fund->summary();

        $members = User::members()->orderBy('id')->get();
        $paid = Contribution::selectRaw('user_id, SUM(expected_amount) e, SUM(paid_amount) p')->groupBy('user_id')->get()->keyBy('user_id');
        $balances = $fund->memberBalances($members->pluck('id'));
        $loans = Loan::with('user:id,name')->withSum('payments as paid_sum', 'amount')->orderBy('issued_at')->orderBy('id')->get();
        $loanLeft = $loans->groupBy('user_id')->map(fn ($l) => $l->sum(fn ($x) => $x->remaining()));
        $names = $members->pluck('name', 'id');

        $xlsx = new XlsxWriter();

        $xlsx->addSheet('ملخص', ['البند', 'القيمة'], [
            ['تاريخ التصدير', Format::now()->format('Y-m-d h:i A')],
            ['عدد الأعضاء', $members->count()],
            ['إجمالي الإيرادات (د.ل)', $f($summary['revenues'])],
            ['إجمالي المصروفات (د.ل)', $f($summary['expenses'])],
            ['سلف عند الأعضاء (د.ل)', $f($summary['loans'])],
            ['الرصيد الحالي (د.ل)', $f($summary['balance'])],
        ], [28, 22]);

        $xlsx->addSheet('الأعضاء',
            ['#', 'الاسم', 'الهاتف', 'الحالة', 'المصرف', 'رقم الحساب', 'IBAN', 'المطلوب', 'المدفوع', 'المتبقي', 'الرصيد المتاح للصرف', 'سلفة متبقية'],
            $members->values()->map(fn ($m, $i) => [
                $i + 1, $m->name, $m->phone, $m->status === 'active' ? 'نشط' : 'متوقف',
                $m->bank_name, $m->account_number, $m->iban,
                $f($paid[$m->id]->e ?? 0), $f($paid[$m->id]->p ?? 0), $f(($paid[$m->id]->e ?? 0) - ($paid[$m->id]->p ?? 0)),
                $f($balances[$m->id] ?? 0), $f($loanLeft[$m->id] ?? 0),
            ])->all(),
            [5, 26, 14, 9, 16, 18, 28, 12, 12, 12, 18, 13]);

        $xlsx->addSheet('الاشتراكات',
            ['العضو', 'الشهر', 'المطلوب', 'المدفوع', 'المتبقي', 'الحالة'],
            Contribution::orderBy('month')->orderBy('user_id')->get()->map(fn ($c) => [
                $names[$c->user_id] ?? '—', Format::month($c->month),
                $f($c->expected_amount), $f($c->paid_amount), $f($c->expected_amount - $c->paid_amount),
                Format::statusLong($c->status),
            ])->all(),
            [26, 16, 12, 12, 12, 16]);

        $types = ['loan' => 'سلفة', 'loan_payment' => 'تسديد سلفة', 'adjustment' => 'تعديل', 'expense' => 'مصروف', 'member_expense' => 'صرف من رصيد عضو'];
        $xlsx->addSheet('الحركة المالية',
            ['التاريخ', 'العضو', 'النوع', 'المبلغ', 'طريقة الدفع', 'البيان'],
            Transaction::with('user:id,name,is_admin')->orderBy('created_at')->orderBy('id')->get()->map(fn ($t) => [
                Format::local($t->created_at)->format('Y-m-d h:i A'),
                $t->user && ! $t->user->is_admin ? $t->user->name : '—',
                $types[$t->reference_type] ?? ($t->type === 'withdraw' ? 'مصروف' : 'دفع اشتراك'),
                $f($t->type === 'withdraw' ? -abs($t->amount) : $t->amount),
                $t->payment_method ? Format::method($t->payment_method) : '',
                $t->description,
            ])->all(),
            [20, 24, 16, 12, 14, 60]);

        $xlsx->addSheet('المصروفات',
            ['التاريخ', 'يُصرف من', 'المستفيد', 'السبب', 'المبلغ'],
            Expense::with('member:id,name')->orderBy('date')->orderBy('id')->get()->map(fn ($x) => [
                $x->date?->format('Y-m-d'), $x->sourceLabel(), $x->beneficiary, $x->reason, $f($x->amount),
            ])->all(),
            [13, 24, 24, 44, 12]);

        $xlsx->addSheet('السلف',
            ['العضو', 'تاريخ السلفة', 'السبب', 'طريقة الإرجاع', 'المبلغ', 'المسدد', 'المتبقي', 'المتأخر', 'الحالة'],
            $loans->map(fn ($l) => [
                $l->user?->name, $l->issued_at?->format('Y-m-d'), $l->reason, $l->planLabel(),
                $f($l->amount), $f($l->paid()), $f($l->remaining()), $f($l->overdue()), $l->statusLabel(),
            ])->all(),
            [24, 13, 34, 36, 12, 12, 12, 12, 10]);

        $xlsx->addSheet('تسديدات السلف',
            ['التاريخ', 'العضو', 'المبلغ', 'طريقة الدفع'],
            LoanPayment::with('loan.user:id,name')->orderBy('paid_at')->orderBy('id')->get()->map(fn ($p) => [
                $p->paid_at?->format('Y-m-d'), $p->loan?->user?->name, $f($p->amount),
                $p->payment_method ? Format::method($p->payment_method) : '',
            ])->all(),
            [13, 24, 12, 14]);

        $path = tempnam(sys_get_temp_dir(), 'xlsx');
        $xlsx->save($path);

        return response()->download($path, 'صندوق-التكافل-'.Format::now()->format('Y-m-d').'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend();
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
