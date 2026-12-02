<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /** is_admin غير قابل للتعبئة الجماعية عمداً */
    protected $fillable = [
        'name',
        'phone',
        'status',
        'account_number',
        'bank_name',
        'iban',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_admin' => 'boolean',
        ];
    }

    /** الأعضاء فقط (بدون حساب المدير) */
    public function scopeMembers(Builder $query): Builder
    {
        return $query->where('is_admin', false);
    }

    public function contributions()
    {
        return $this->hasMany(Contribution::class);
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }
}
