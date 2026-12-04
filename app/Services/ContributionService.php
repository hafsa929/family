<?php

namespace App\Services;

use App\Models\Contribution;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Format;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ContributionService
{
    public static function statusFor(float $paid, float $expected): string
    {
        if ($paid <= 0) {
            return 'unpaid';
        }

        return round($paid, 2) >= round($expected, 2) ? 'paid' : 'partial';
    }

    /**
     * إنشاء/تحديث اشتراكات فترة لكل الأعضاء النشطين.
     * لا يمس الأشهر التي دفع فيها العضو أكثر من القيمة الجديدة.
     */
    public function generate(string $from, ?string $to, float $amount): array
    {
        $start = Carbon::createFromFormat('!Y-m', $from);
        $end = $to ? Carbon::createFromFormat('!Y-m', $to) : $start->copy();

        $memberIds = User::members()->where('status', 'active')->pluck('id');
        $result = ['created' => 0, 'updated' => 0, 'skipped' => 0];

        DB::transaction(function () use ($start, $end, $memberIds, $amount, &$result) {
            for ($m = $start->copy(); $m->lte($end); $m->addMonth()) {
                $month = $m->format('Y-m');

                $existing = Contribution::where('month', $month)
                    ->whereIn('user_id', $memberIds)
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('user_id');

                foreach ($memberIds as $userId) {
                    $contribution = $existing->get($userId);

                    if (! $contribution) {
                        Contribution::create([
                            'user_id' => $userId,
                            'month' => $month,
                            'expected_amount' => $amount,
                            'paid_amount' => 0,
                            'status' => 'unpaid',
                        ]);
                        $result['created']++;

                        continue;
                    }

                    $paid = (float) $contribution->paid_amount;

                    if ($paid > $amount) {
                        $result['skipped']++;

                        continue;
                    }

                    $contribution->expected_amount = $amount;
                    $contribution->status = self::statusFor($paid, $amount);
                    $contribution->save();
                    $result['updated']++;
                }
            }
        });

        return $result;
    }

    /**
     * توزيع دفعة على أشهر العضو غير المسددة من الأقدم للأحدث.
     *
     * @param  array<int>|null  $onlyIds  null = كل الأشهر غير المسددة (توزيع تلقائي)،
     *                                    أو أشهر محددة فقط (هذا الشهر / اختيار الأشهر)
     */
    public function pay(int $userId, float $amount, ?string $method, ?array $onlyIds = null): float
    {
        return DB::transaction(function () use ($userId, $amount, $method, $onlyIds) {
            $open = Contribution::where('user_id', $userId)
                ->whereIn('status', ['unpaid', 'partial'])
                ->when($onlyIds !== null, fn ($q) => $q->whereIn('id', $onlyIds))
                ->orderBy('month')
                ->lockForUpdate()
                ->get();

            if ($open->isEmpty()) {
                throw ValidationException::withMessages(['amount' => 'لا توجد أشهر غير مسددة ضمن اختيارك.']);
            }

            $totalDue = round($open->sum(fn ($c) => max(0, $c->expected_amount - $c->paid_amount)), 2);

            if ($amount > $totalDue) {
                throw ValidationException::withMessages([
                    'amount' => ($onlyIds === null ? 'المبلغ أكبر من المتبقي على العضو' : 'المبلغ أكبر من المتبقي في الأشهر المختارة')
                        .' ('.Format::money2($totalDue).' د.ل).',
                ]);
            }

            $left = $amount;
            $covered = [];

            foreach ($open as $contribution) {
                if ($left <= 0) {
                    break;
                }

                $expected = (float) $contribution->expected_amount;
                $due = round($expected - (float) $contribution->paid_amount, 2);

                if ($due <= 0) {
                    continue;
                }

                $now = min($left, $due);
                $contribution->paid_amount = round($contribution->paid_amount + $now, 2);
                $contribution->status = self::statusFor((float) $contribution->paid_amount, $expected);
                $contribution->save();

                $left = round($left - $now, 2);
                $covered[$contribution->month] = (float) $contribution->paid_amount < $expected;
            }

            $paid = round($amount - $left, 2);

            if ($paid > 0) {
                Transaction::create([
                    'user_id' => $userId,
                    'type' => 'deposit',
                    'amount' => $paid,
                    'payment_method' => $method,
                    'reference_type' => 'bulk_payment',
                    'reference_id' => $open->first()->id,
                    'description' => Format::paymentPhrase($covered),
                ]);
            }

            return $paid;
        });
    }

    /**
     * تعديل المبلغ المدفوع لاشتراك.
     * يُسجَّل الفرق في الحركة المالية (موجب أو سالب) حتى يبقى مجموع حركات العضو
     * مطابقاً لما دفعه فعلاً، ولا تظهر الأشهر مكررة في كشف الحساب بلا تفسير.
     */
    public function adjust(Contribution $contribution, float $newPaid): void
    {
        DB::transaction(function () use ($contribution, $newPaid) {
            $contribution = Contribution::lockForUpdate()->findOrFail($contribution->id);
            $old = (float) $contribution->paid_amount;
            $diff = round($newPaid - $old, 2);

            $contribution->paid_amount = $newPaid;
            $contribution->status = self::statusFor($newPaid, (float) $contribution->expected_amount);
            $contribution->save();

            if ($diff != 0.0) {
                Transaction::create([
                    'user_id' => $contribution->user_id,
                    'type' => 'deposit',
                    'payment_method' => null,
                    'amount' => $diff,
                    'reference_type' => 'adjustment',
                    'reference_id' => $contribution->id,
                    'description' => 'تعديل اشتراك شهر '.Format::month($contribution->month)
                        .' من '.Format::money($old).' إلى '.Format::money($newPaid).' د.ل',
                ]);
            }
        });
    }
}
