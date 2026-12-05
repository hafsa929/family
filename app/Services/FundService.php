<?php

namespace App\Services;

use App\Models\Contribution;
use App\Models\Expense;
use App\Models\Loan;
use App\Models\LoanPayment;
use App\Models\Transaction;
use Illuminate\Support\Collection;

class FundService
{
    /**
     * مصدر واحد لحساب رصيد الصندوق في كل الصفحات.
     */
    public function summary(): array
    {
        $revenues = (float) Contribution::sum('paid_amount');
        // المصروفات فقط (السلف لها حساب منفصل لأنها تُرجع)
        $expenses = (float) Transaction::where('type', 'withdraw')
            ->where(fn ($q) => $q->whereNull('reference_type')->orWhere('reference_type', '!=', 'loan'))
            ->sum('amount');
        $loansOut = $this->loansOutstanding();

        return [
            'revenues' => $revenues,
            'expenses' => $expenses,
            'loans' => $loansOut,
            // الرصيد النقدي الموجود فعلاً = الإيرادات − المصروفات − السلف التي لم تُرجع بعد
            'balance' => round($revenues - $expenses - $loansOut, 2),
        ];
    }

    /** مجموع السلف التي ما زالت عند الأعضاء */
    public function loansOutstanding(): float
    {
        $issued = (float) Loan::sum('amount');
        $repaid = (float) LoanPayment::sum('amount');

        return max(0, round($issued - $repaid, 2));
    }

    /**
     * رصيد العضو المتاح للصرف = ما دفعه في الاشتراكات − ما صُرف من رصيده سابقاً.
     */
    public function memberBalance(int $userId): float
    {
        $paid = (float) Contribution::where('user_id', $userId)->sum('paid_amount');
        $spent = (float) Expense::where('member_id', $userId)->sum('amount');

        return round($paid - $spent, 2);
    }

    /**
     * أرصدة مجموعة أعضاء دفعة واحدة: [user_id => الرصيد].
     */
    public function memberBalances(Collection $userIds): Collection
    {
        $paid = Contribution::whereIn('user_id', $userIds)
            ->selectRaw('user_id, SUM(paid_amount) as s')->groupBy('user_id')->pluck('s', 'user_id');
        $spent = Expense::whereIn('member_id', $userIds)
            ->selectRaw('member_id, SUM(amount) as s')->groupBy('member_id')->pluck('s', 'member_id');

        return $userIds->mapWithKeys(fn ($id) => [
            $id => round((float) ($paid[$id] ?? 0) - (float) ($spent[$id] ?? 0), 2),
        ]);
    }
}
