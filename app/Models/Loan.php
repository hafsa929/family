<?php

namespace App\Models;

use App\Support\Format;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * سلفة لعضو من الصندوق، تُرجع دفعة واحدة قبل تاريخ محدد أو على أقساط شهرية.
 */
class Loan extends Model
{
    protected $fillable = [
        'user_id', 'amount', 'reason', 'plan', 'due_date', 'installment',
        'payment_method', 'issued_at', 'settled_at', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'float',
            'installment' => 'float',
            'due_date' => 'date',
            'issued_at' => 'date',
            'settled_at' => 'date',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function payments()
    {
        return $this->hasMany(LoanPayment::class)->orderBy('paid_at')->orderBy('id');
    }

    /** السلف التي لم تُسدَّد بالكامل */
    public function scopeOpen($query)
    {
        return $query->whereNull('settled_at');
    }

    public function paid(): float
    {
        // withSum يضع paid_sum (فارغ إن لم توجد دفعات)، وإلا نجمع من الدفعات
        $sum = array_key_exists('paid_sum', $this->attributes)
            ? (float) $this->attributes['paid_sum']
            : (float) $this->payments->sum('amount');

        return round($sum, 2);
    }

    public function remaining(): float
    {
        return max(0, round($this->amount - $this->paid(), 2));
    }

    /** ما كان يجب أن يُسدَّد حتى اليوم حسب طريقة الإرجاع */
    public function dueByNow(?Carbon $today = null): float
    {
        $today = ($today ?? Format::now())->copy()->startOfDay();
        $first = $this->due_date->copy()->startOfDay();

        if ($this->plan === 'once') {
            return $today->gt($first) ? $this->amount : 0.0;
        }

        // القسط يُعد متأخراً من اليوم التالي لموعده
        $ref = $today->copy()->subDay();
        if ($ref->lt($first)) {
            return 0.0;
        }

        // عدد الأقساط التي فات موعدها (القسط الأول + كل شهر بعده)
        $count = 1 + (int) $first->diffInMonths($ref);

        return min($this->amount, round($count * (float) $this->installment, 2));
    }

    /** المبلغ المتأخر (صفر إن لم يكن متأخراً) */
    public function overdue(): float
    {
        if ($this->settled_at) {
            return 0.0;
        }

        return max(0, round($this->dueByNow() - $this->paid(), 2));
    }

    public function isOverdue(): bool
    {
        return $this->overdue() > 0;
    }

    /** الاستحقاق القادم: [التاريخ, المبلغ] أو null إن سُدِّدت */
    public function nextDue(): ?array
    {
        $remaining = $this->remaining();
        if ($remaining <= 0) {
            return null;
        }

        if ($this->plan === 'once') {
            return [$this->due_date, $remaining];
        }

        $inst = (float) $this->installment;
        $k = (int) floor(($this->paid() + 0.001) / $inst);   // عدد الأقساط المكتملة
        $date = $this->due_date->copy()->addMonthsNoOverflow($k);
        $amount = min($remaining, round(($k + 1) * $inst - $this->paid(), 2));

        return [$date, $amount];
    }

    public function statusKey(): string
    {
        if ($this->settled_at || $this->remaining() <= 0) {
            return 'paid';
        }

        return $this->isOverdue() ? 'unpaid' : 'partial';
    }

    public function statusLabel(): string
    {
        return match ($this->statusKey()) {
            'paid' => 'مسددة',
            'unpaid' => 'متأخرة',
            default => 'قائمة',
        };
    }

    public function planLabel(): string
    {
        return $this->plan === 'once'
            ? 'دفعة واحدة قبل '.$this->due_date->format('Y-m-d')
            : 'أقساط شهرية '.Format::money($this->installment).' د.ل من '.$this->due_date->format('Y-m-d');
    }

    /** نص تذكير للعضو عبر واتساب */
    public function reminderText(): string
    {
        $lines = [
            'السلام عليكم '.$this->user?->name.'،',
            '',
            'تذكير بسلفة صندوق التكافل العائلي:',
            'مبلغ السلفة: '.Format::money($this->amount).' د.ل',
            'المسدد: '.Format::money($this->paid()).' د.ل',
            'المتبقي: '.Format::money($this->remaining()).' د.ل',
        ];

        if ($this->isOverdue()) {
            $lines[] = 'المتأخر حتى اليوم: '.Format::money($this->overdue()).' د.ل';
        }

        if ($next = $this->nextDue()) {
            $lines[] = 'الاستحقاق القادم: '.Format::money($next[1]).' د.ل بتاريخ '.$next[0]->format('Y-m-d');
        }

        $lines[] = '';
        $lines[] = 'تفاصيل حسابك في الرابط التالي:';

        return implode("\n", $lines);
    }
}
