<?php

namespace App\Services;

use App\Models\Contribution;
use App\Models\Transaction;

class FundService
{
    /**
     * مصدر واحد لحساب رصيد الصندوق في كل الصفحات.
     */
    public function summary(): array
    {
        $revenues = (float) Contribution::sum('paid_amount');
        $expenses = (float) Transaction::where('type', 'withdraw')->sum('amount');

        return [
            'revenues' => $revenues,
            'expenses' => $expenses,
            'balance' => round($revenues - $expenses, 2),
        ];
    }
}
