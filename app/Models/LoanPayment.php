<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LoanPayment extends Model
{
    protected $fillable = ['loan_id', 'amount', 'payment_method', 'paid_at', 'created_by'];

    protected function casts(): array
    {
        return [
            'amount' => 'float',
            'paid_at' => 'date',
        ];
    }

    public function loan()
    {
        return $this->belongsTo(Loan::class);
    }
}
