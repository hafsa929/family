<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Contribution extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'month',
        'expected_amount',
        'paid_amount',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'expected_amount' => 'float',
            'paid_amount' => 'float',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getRemainingAttribute(): float
    {
        return max(0, round($this->expected_amount - $this->paid_amount, 2));
    }
}
