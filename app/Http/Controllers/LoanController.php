<?php

namespace App\Http\Controllers;

use App\Models\Loan;
use App\Models\LoanPayment;
use App\Models\Transaction;
use App\Models\User;
use App\Services\FundService;
use App\Support\Format;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * السلف: إعطاء سلفة لعضو من الصندوق وتسجيل ما يُرجعه.
 * - لا تتجاوز السلفة رصيد الصندوق.
 * - لكل عضو سلفة قائمة واحدة فقط حتى يُكمل سدادها.
 * - بلا فوائد: المبلغ المأخوذ هو المبلغ المُرجع.
 */
class LoanController extends Controller
{
    public function store(Request $request, FundService $fund)
    {
        $today = Format::now()->toDateString();

        $data = $request->validate([
            'user_id' => ['required', 'integer', Rule::exists('users', 'id')->where('is_admin', false)],
            'amount' => ['required', 'numeric', 'min:1'],
            'reason' => ['required', 'string', 'max:500'],
            'plan' => ['required', 'in:once,monthly'],
            'due_date' => ['required', 'date', 'after_or_equal:'.$today],
            'installment' => ['nullable', 'required_if:plan,monthly', 'numeric', 'min:1', 'lte:amount'],
            'payment_method' => ['nullable', 'in:cash,bank'],
        ], [
            'due_date.after_or_equal' => 'التاريخ يجب أن يكون اليوم أو بعده.',
            'installment.required_if' => 'اكتب قيمة القسط الشهري.',
            'installment.lte' => 'القسط لا يمكن أن يكون أكبر من مبلغ السلفة.',
        ]);

        $amount = round((float) $data['amount'], 2);

        DB::transaction(function () use ($data, $amount, $fund) {
            // قفل صف العضو حتى لا تُسجَّل له سلفتان في نفس اللحظة
            $member = User::lockForUpdate()->findOrFail($data['user_id']);

            if (Loan::open()->where('user_id', $member->id)->exists()) {
                throw ValidationException::withMessages(['user_id' => $member->name.' عنده سلفة قائمة، يجب سدادها قبل سلفة جديدة.']);
            }

            $balance = $fund->summary()['balance'];
            if ($amount > $balance) {
                throw ValidationException::withMessages(['amount' => 'المبلغ أكبر من رصيد الصندوق الحالي ('.Format::money2($balance).' د.ل).']);
            }

            $loan = Loan::create([
                'user_id' => $member->id,
                'amount' => $amount,
                'reason' => $data['reason'],
                'plan' => $data['plan'],
                'due_date' => $data['due_date'],
                'installment' => $data['plan'] === 'monthly' ? round((float) $data['installment'], 2) : null,
                'payment_method' => $data['payment_method'] ?? null,
                'issued_at' => Format::now()->toDateString(),
                'created_by' => auth()->id(),
            ]);

            Transaction::create([
                'user_id' => $member->id,
                'type' => 'withdraw',
                'payment_method' => $data['payment_method'] ?? null,
                'amount' => $amount,
                'reference_type' => 'loan',
                'reference_id' => $loan->id,
                'description' => 'سلفة من الصندوق: '.$data['reason'],
            ]);
        });

        return redirect()->route('finance')->with('success', 'تم تسجيل السلفة.');
    }

    public function pay(Request $request, Loan $loan)
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_method' => ['nullable', 'in:cash,bank'],
        ]);

        $amount = round((float) $data['amount'], 2);

        DB::transaction(function () use ($loan, $data, $amount) {
            $loan = Loan::lockForUpdate()->findOrFail($loan->id);
            $remaining = $loan->remaining();

            if ($remaining <= 0) {
                throw ValidationException::withMessages(['amount' => 'هذه السلفة مسددة بالكامل.']);
            }
            if ($amount > $remaining) {
                throw ValidationException::withMessages(['amount' => 'المبلغ أكبر من المتبقي من السلفة ('.Format::money2($remaining).' د.ل).']);
            }

            LoanPayment::create([
                'loan_id' => $loan->id,
                'amount' => $amount,
                'payment_method' => $data['payment_method'] ?? null,
                'paid_at' => Format::now()->toDateString(),
                'created_by' => auth()->id(),
            ]);

            $left = round($remaining - $amount, 2);

            Transaction::create([
                'user_id' => $loan->user_id,
                'type' => 'deposit',
                'payment_method' => $data['payment_method'] ?? null,
                'amount' => $amount,
                'reference_type' => 'loan_payment',
                'reference_id' => $loan->id,
                'description' => $left > 0
                    ? 'تسديد من السلفة (المتبقي '.Format::money($left).' د.ل)'
                    : 'تسديد السلفة بالكامل',
            ]);

            if ($left <= 0) {
                $loan->update(['settled_at' => Format::now()->toDateString()]);
            }
        });

        return redirect()->back()->with('success', 'تم تسجيل التسديد.');
    }

    /** كشف السلف للطباعة */
    public function print(FundService $fund)
    {
        return view('reports.loans', $this->reportData($fund) + ['autoPrint' => request()->boolean('print')]);
    }

    /** نسخة عامة للمشاركة (بدون تسجيل دخول) */
    public function shared(FundService $fund)
    {
        return view('reports.loans', $this->reportData($fund) + ['autoPrint' => false]);
    }

    public static function shareLink(): string
    {
        return URL::temporarySignedRoute('share.loans', now()->addDays(30));
    }

    private function reportData(FundService $fund): array
    {
        $loans = Loan::with('user:id,name')->withSum('payments as paid_sum', 'amount')
            ->orderByRaw('settled_at IS NULL DESC')->orderBy('issued_at')->orderBy('id')->get();

        return [
            'loans' => $loans,
            'issued' => $loans->sum('amount'),
            'repaid' => $loans->sum(fn ($l) => $l->paid()),
            'outstanding' => $fund->loansOutstanding(),
            'overdue' => $loans->sum(fn ($l) => $l->overdue()),
            'fund' => $fund->summary(),
        ];
    }
}
