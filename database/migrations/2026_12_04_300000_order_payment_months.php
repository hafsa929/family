<?php

use App\Support\Format;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * ترتيب الأشهر في بيان دفعات النظام القديم ترتيباً منطقياً.
 *
 * بعد إلغاء التعديلات القديمة صار شهر قديم يظهر في دفعة أحدث (مثلاً يونيو بعد أغسطس).
 * هنا تُوزَّع مبالغ الدفعات القديمة على الأشهر المدفوعة من الأقدم للأحدث، بحسب تاريخ
 * كل دفعة: أول دفعة تسدد أقدم شهر، وهكذا. المبالغ لا تتغير، يتغير البيان فقط.
 *
 * دفعات المنظومة الجديدة (من 2 ديسمبر 2026) لا تُلمس، وأشهرها تُستثنى من التوزيع.
 */
return new class extends Migration
{
    private const NEW_SYSTEM_FROM = '2026-12-02 00:00:00';

    private const AR_MONTHS = [
        'يناير' => 1, 'فبراير' => 2, 'مارس' => 3, 'أبريل' => 4, 'ابريل' => 4, 'مايو' => 5, 'يونيو' => 6,
        'يوليو' => 7, 'أغسطس' => 8, 'اغسطس' => 8, 'سبتمبر' => 9, 'أكتوبر' => 10, 'اكتوبر' => 10,
        'نوفمبر' => 11, 'ديسمبر' => 12,
    ];

    public function up(): void
    {
        if (! Schema::hasTable('transactions_description_backup')) {
            Schema::create('transactions_description_backup', function (Blueprint $table) {
                $table->unsignedBigInteger('id')->primary();
                $table->text('description')->nullable();
            });
        }

        $contribs = DB::table('contributions')->where('paid_amount', '>', 0)
            ->orderBy('month')->get(['user_id', 'month', 'paid_amount', 'expected_amount'])->groupBy('user_id');

        $txs = DB::table('transactions')->where('type', 'deposit')
            ->whereIn('reference_type', ['bulk_payment', 'legacy_fill'])
            ->orderBy('created_at')->orderBy('id')->get()->groupBy('user_id');

        foreach ($txs as $userId => $list) {
            $this->orderMember($list, $contribs[$userId] ?? collect());
        }
    }

    private function orderMember($txs, $contribs): void
    {
        // رصيد كل شهر المتاح للتوزيع
        $pool = [];
        $expected = [];
        foreach ($contribs as $c) {
            $pool[$c->month] = (float) $c->paid_amount;
            $expected[$c->month] = (float) $c->expected_amount;
        }

        $legacy = [];
        foreach ($txs as $t) {
            if ((string) $t->created_at >= self::NEW_SYSTEM_FROM) {
                // دفعة من المنظومة الجديدة: أشهرها محجوزة لها
                $left = (float) $t->amount;
                foreach ($this->monthsOf((string) $t->description) as $m) {
                    if ($left <= 0 || ! isset($pool[$m])) {
                        continue;
                    }
                    $take = min($left, $pool[$m]);
                    $pool[$m] = round($pool[$m] - $take, 2);
                    $left = round($left - $take, 2);
                }
            } else {
                $legacy[] = $t;
            }
        }

        ksort($pool);

        foreach ($legacy as $t) {
            $left = (float) $t->amount;
            $covered = [];

            foreach ($pool as $m => $avail) {
                if ($left <= 0) {
                    break;
                }
                if ($avail <= 0) {
                    continue;
                }
                $take = min($left, $avail);
                $pool[$m] = round($avail - $take, 2);
                $left = round($left - $take, 2);
                $covered[$m] = $take < ($expected[$m] ?? $take);
            }

            if ($left > 0 || ! $covered) {
                continue; // لا تكفي الأشهر المدفوعة لتوزيع هذه الدفعة: يبقى بيانها كما هو
            }

            $text = Format::paymentPhrase($covered);
            if ($text === $t->description) {
                continue;
            }

            if (! DB::table('transactions_description_backup')->where('id', $t->id)->exists()) {
                DB::table('transactions_description_backup')->insert(['id' => $t->id, 'description' => $t->description]);
            }
            DB::table('transactions')->where('id', $t->id)->update(['description' => $text]);
        }
    }

    /** الأشهر في البيان (الصيغ القديمة والجديدة) بصيغة YYYY-MM، بالترتيب */
    private function monthsOf(string $text): array
    {
        $out = [];

        if (preg_match_all('/الأشهر\s*\(([\d\s\-]+)\)\s*من\s*(?:سنة\s*)?(\d{4})/u', $text, $all, PREG_SET_ORDER)) {
            foreach ($all as $g) {
                preg_match_all('/\d{1,2}/', $g[1], $nums);
                foreach ($nums[0] as $n) {
                    $out[] = sprintf('%s-%02d', $g[2], (int) $n);
                }
            }
        } else {
            // «موزعة على: نوفمبر 2026، ديسمبر 2026» أو «سداد اشتراكات أشهر نوفمبر وديسمبر 2026»
            $names = implode('|', array_map('preg_quote', array_keys(self::AR_MONTHS)));
            preg_match_all('/('.$names.')|(\d{4})/u', $text, $tokens, PREG_SET_ORDER);
            $pending = [];
            foreach ($tokens as $tk) {
                if (! empty($tk[1])) {
                    $pending[] = self::AR_MONTHS[$tk[1]];
                } elseif (! empty($tk[2])) {
                    foreach ($pending as $mm) {
                        $out[] = sprintf('%s-%02d', $tk[2], $mm);
                    }
                    $pending = [];
                }
            }
        }

        $out = array_values(array_unique($out));
        sort($out);

        return $out;
    }

    public function down(): void
    {
        // البيان الأصلي محفوظ في transactions_description_backup ويُسترجع عند الرجوع عن ترحيل توحيد البيان
    }
};
