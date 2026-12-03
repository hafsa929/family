<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    use HasFactory;

    protected $fillable = [
        'amount',
        'member_id',
        'reason',
        'beneficiary',
        'beneficiary_user_id',
        'created_by',
        'date',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'float',
            'date' => 'date',
        ];
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** العضو الذي صُرف المبلغ من رصيده (فارغ = من الصندوق العام) */
    public function member()
    {
        return $this->belongsTo(User::class, 'member_id');
    }

    /** العضو المستفيد إن كان من الأعضاء */
    public function beneficiaryUser()
    {
        return $this->belongsTo(User::class, 'beneficiary_user_id');
    }

    /** "الصندوق" أو "رصيد فلان" */
    public function sourceLabel(): string
    {
        return $this->member_id ? 'رصيد '.($this->member?->name ?? 'عضو') : 'الصندوق';
    }
}
