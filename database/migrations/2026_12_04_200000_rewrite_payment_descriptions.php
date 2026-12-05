<?php

use App\Support\Format;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * توحيد بيان الدفعات بصياغة واضحة بدل صيغة النظام القديم:
 *   قبل: «تم دفع مبلغ تراكمي (75) وتم تقسيمه على الأشهر (08 - 09 - 10) من 2026»
 *   بعد: «سداد اشتراكات أشهر أغسطس وسبتمبر وأكتوبر 2026»
 * المبلغ لا يتغير (موجود في عمود المبلغ). البيان القديم يُحفظ في
 * transactions_description_backup ويُسترجع عند الرجوع.
 */
return new class extends Migration
{
    private const AR_MONTHS = [
        'يناير' => 1, 'فبراير' => 2, 'مارس' => 3, 'أبريل' => 4, 'ابريل' => 4, 'مايو' => 5, 'يونيو' => 6,
        'يوليو' => 7, 'أغسطس' => 8, 'اغسطس' => 8, 'سبتمبر' => 9, 'أكتوبر' => 10, 'اكتوبر' => 10,
        'نوفمبر' => 11, 'ديسمبر' => 12,
    ];

    /**
     * أُوقف بطلب صاحب المنظومة: الحركات القديمة تبقى كما هي دون تنظيف.
     * (الرجوع down() يبقى كما هو لاستعادة البيانات إن كان قد شُغّل سابقاً)
     */
    public function up(): void
    {
        //
    }

    /** الأشهر المذكورة في البيان بصيغة YYYY-MM (صيغة النظام القديم أو أول نسخة من المنظومة الجديدة) */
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
        } elseif (str_contains($text, 'موزعة على:')) {
            $part = trim(explode('موزعة على:', $text, 2)[1]);
            foreach (preg_split('/[،,]/u', $part) as $label) {
                if (preg_match('/(\S+)\s+(\d{4})/u', trim($label), $g) && isset(self::AR_MONTHS[$g[1]])) {
                    $out[] = sprintf('%s-%02d', $g[2], self::AR_MONTHS[$g[1]]);
                }
            }
        }

        return array_values(array_unique($out));
    }

    public function down(): void
    {
        if (! Schema::hasTable('transactions_description_backup')) {
            return;
        }

        foreach (DB::table('transactions_description_backup')->get() as $b) {
            DB::table('transactions')->where('id', $b->id)->update(['description' => $b->description]);
        }

        Schema::drop('transactions_description_backup');
    }
};
