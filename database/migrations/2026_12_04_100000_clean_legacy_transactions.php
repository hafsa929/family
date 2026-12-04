<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * تنظيف حركات النظام القديم من التكرار.
 *
 * زر «تعديل» في النظام القديم كان يرجّع الشهر المدفوع إلى صفر دون تسجيل ذلك،
 * ثم يُدفع الشهر من جديد بحركة أخرى، فيظهر الشهر مكرراً في كشف الحساب
 * ويصبح مجموع الحركات أكبر مما دفعه العضو فعلاً.
 *
 * المعتمد هو المدفوع في الاشتراكات (رصيد الصندوق 4,675 د.ل). لكل عضو غير متطابق:
 * - كل شهر يُنسب لآخر حركة دفعته (لأن الدفعات الأسبق له أُلغيت بالتعديل).
 * - الحركة القديمة التي لم يبقَ لها أي شهر مدفوع تُحذف.
 * - الحركة التي بقي لها جزء من أشهرها يُعدَّل مبلغها وبيانها ليطابقا الأشهر المدفوعة فعلاً.
 * - الشهر المدفوع الذي لا توجد له أي حركة تُضاف له حركة.
 *
 * قبل أي تغيير تُنسخ كل الحركات إلى جدول transactions_cleanup_backup للرجوع إليها.
 * لا تأثير على رصيد الصندوق لأنه يُحسب من الاشتراكات.
 */
return new class extends Migration
{
    private const AR_MONTHS = [
        'يناير' => 1, 'فبراير' => 2, 'مارس' => 3, 'أبريل' => 4, 'ابريل' => 4, 'مايو' => 5, 'يونيو' => 6,
        'يوليو' => 7, 'أغسطس' => 8, 'اغسطس' => 8, 'سبتمبر' => 9, 'أكتوبر' => 10, 'اكتوبر' => 10,
        'نوفمبر' => 11, 'ديسمبر' => 12,
    ];

    private const LEGACY = '/الأشهر\s*\(([\d\s\-]+)\)\s*من\s*(?:سنة\s*)?(\d{4})/u';

    public function up(): void
    {
        $this->backup();

        // سطور التسوية من النسخة السابقة لهذا الإصلاح (إن وُجدت) لم تعد مطلوبة
        DB::table('transactions')->where('reference_type', 'reconcile')->delete();

        $paid = [];
        foreach (DB::table('contributions')->get(['user_id', 'month', 'paid_amount', 'updated_at']) as $c) {
            $paid[$c->user_id][$c->month] = $c;
        }

        $deposits = DB::table('transactions')->where('type', 'deposit')
            ->orderBy('created_at')->orderBy('id')->get()->groupBy('user_id');

        foreach ($paid + array_fill_keys($deposits->keys()->all(), []) as $userId => $_) {
            $this->cleanMember((int) $userId, $paid[$userId] ?? [], $deposits[$userId] ?? collect());
        }
    }

    private function cleanMember(int $userId, array $months, $txs): void
    {
        $paidTotal = round(array_sum(array_map(fn ($c) => (float) $c->paid_amount, $months)), 2);
        if (round((float) $txs->sum('amount'), 2) === $paidTotal) {
            return; // متطابق: لا شيء يُغيَّر
        }

        // كل شهر يُنسب لآخر حركة ذكرته
        $owner = [];
        $legacy = [];
        foreach ($txs as $t) {
            if ($t->reference_type === 'adjustment') {
                continue;
            }
            $list = $this->monthsOf((string) $t->description, $isLegacy);
            if ($isLegacy) {
                $legacy[(int) $t->id] = $t;
            }
            foreach ($list as $m) {
                $owner[$m] = (int) $t->id;
            }
        }

        // إعادة بناء الحركات القديمة فقط (حركات المنظومة الجديدة لا تُلمس)
        foreach ($legacy as $id => $t) {
            $keep = [];
            foreach ($owner as $m => $tid) {
                if ($tid === $id && isset($months[$m]) && (float) $months[$m]->paid_amount > 0) {
                    $keep[] = $m;
                }
            }
            sort($keep);
            $amount = round(array_sum(array_map(fn ($m) => (float) $months[$m]->paid_amount, $keep)), 2);

            if ($amount <= 0) {
                DB::table('transactions')->where('id', $id)->delete();
            } elseif ($amount !== round((float) $t->amount, 2) || $keep !== $this->monthsOf((string) $t->description)) {
                DB::table('transactions')->where('id', $id)->update([
                    'amount' => $amount,
                    'description' => $this->legacyText($amount, $keep),
                ]);
            }
        }

        // أشهر مدفوعة بلا أي حركة (دُفعت عبر التعديل في النظام القديم)
        foreach ($months as $m => $c) {
            if ((float) $c->paid_amount > 0 && ! isset($owner[$m])) {
                DB::table('transactions')->insert([
                    'user_id' => $userId,
                    'type' => 'deposit',
                    'payment_method' => null,
                    'amount' => (float) $c->paid_amount,
                    'reference_type' => 'legacy_fill',
                    'reference_id' => 0,
                    'description' => $this->legacyText((float) $c->paid_amount, [$m]),
                    'created_at' => $c->updated_at ?? now(),
                    'updated_at' => $c->updated_at ?? now(),
                ]);
            }
        }

        // تحقق أخير: إن بقي فرق (حالة نادرة) نسجّله بسطر تسوية حتى يبقى المجموع صحيحاً
        $after = round((float) DB::table('transactions')->where('user_id', $userId)->where('type', 'deposit')->sum('amount'), 2);
        $diff = round($paidTotal - $after, 2);
        if ($diff != 0.0) {
            Log::warning("clean_legacy_transactions: user {$userId} still differs by {$diff}");
            DB::table('transactions')->insert([
                'user_id' => $userId,
                'type' => 'deposit',
                'payment_method' => null,
                'amount' => $diff,
                'reference_type' => 'reconcile',
                'reference_id' => 0,
                'description' => 'تسوية حركات النظام القديم',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    /** الأشهر المذكورة في بيان الحركة بصيغة YYYY-MM */
    private function monthsOf(string $text, ?bool &$isLegacy = null): array
    {
        $out = [];
        $isLegacy = false;

        if (preg_match_all(self::LEGACY, $text, $all, PREG_SET_ORDER)) {
            $isLegacy = true;
            foreach ($all as $g) {
                preg_match_all('/\d{1,2}/', $g[1], $nums);
                foreach ($nums[0] as $n) {
                    $out[] = sprintf('%s-%02d', $g[2], (int) $n);
                }
            }
        } elseif (str_contains($text, 'موزعة على:')) {
            $part = trim(explode('موزعة على:', $text, 2)[1]);
            foreach (preg_split('/[،,]/u', $part) as $label) {
                if (preg_match('/(\S+)\s+(\d{4})/u', trim($label), $g) && isset(self::AR_MONTHS[$g[1]])) {
                    $out[] = sprintf('%s-%02d', $g[2], self::AR_MONTHS[$g[1]]);
                }
            }
        }

        $out = array_values(array_unique($out));
        sort($out);

        return $out;
    }

    /** بيان بنفس صيغة النظام القديم: تم دفع مبلغ تراكمي (50.00) وتم تقسيمه على الأشهر (08 - 09) من سنة 2026 */
    private function legacyText(float $amount, array $months): string
    {
        $byYear = [];
        foreach ($months as $m) {
            [$y, $mm] = explode('-', $m);
            $byYear[$y][] = $mm;
        }
        $parts = [];
        foreach ($byYear as $y => $list) {
            $parts[] = '('.implode(' - ', $list).') من سنة '.$y;
        }

        return 'تم دفع مبلغ تراكمي ('.number_format($amount, 2, '.', '').') وتم تقسيمه على الأشهر '.implode(' و', $parts);
    }

    /** نسخة كاملة من جدول الحركات قبل التنظيف */
    private function backup(): void
    {
        if (Schema::hasTable('transactions_cleanup_backup')) {
            return;
        }

        Schema::create('transactions_cleanup_backup', function (Blueprint $table) {
            $table->unsignedBigInteger('id')->primary();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('type', 20);
            $table->string('payment_method')->nullable();
            $table->decimal('amount', 10, 2);
            $table->string('reference_type');
            $table->unsignedBigInteger('reference_id');
            $table->text('description')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });

        $cols = ['id', 'user_id', 'type', 'payment_method', 'amount', 'reference_type', 'reference_id', 'description', 'created_at', 'updated_at'];
        DB::table('transactions_cleanup_backup')->insertUsing($cols, DB::table('transactions')->select($cols));
    }

    /** الرجوع: استعادة الحركات كما كانت قبل التنظيف */
    public function down(): void
    {
        if (! Schema::hasTable('transactions_cleanup_backup')) {
            return;
        }

        DB::transaction(function () {
            $ids = DB::table('transactions_cleanup_backup')->pluck('id');
            DB::table('transactions')->whereIn('id', $ids)->delete();
            DB::table('transactions')->whereIn('reference_type', ['legacy_fill', 'reconcile'])->delete();

            $cols = ['id', 'user_id', 'type', 'payment_method', 'amount', 'reference_type', 'reference_id', 'description', 'created_at', 'updated_at'];
            DB::table('transactions')->insertUsing($cols, DB::table('transactions_cleanup_backup')->select($cols));
        });

        Schema::drop('transactions_cleanup_backup');
    }
};
