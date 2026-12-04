<?php

namespace App\Support;

use Carbon\Carbon;

class Format
{
    /** توقيت العرض: نخزن في قاعدة البيانات بتوقيت غرينتش ونعرض بتوقيت ليبيا */
    public static function tz(): string
    {
        return config('app.display_timezone') ?: 'Africa/Tripoli';
    }

    /** الوقت الحالي بتوقيت ليبيا */
    public static function now(): Carbon
    {
        return Carbon::now(self::tz());
    }

    /** تحويل وقت مخزّن (غرينتش) إلى توقيت ليبيا للعرض */
    public static function local($date): ?Carbon
    {
        return $date ? Carbon::parse($date)->setTimezone(self::tz()) : null;
    }

    /** 1250 => "1,250" ، 12.5 => "12.50" */
    public static function money($value): string
    {
        $value = round((float) $value, 2);

        return fmod($value, 1) == 0.0
            ? number_format($value, 0)
            : number_format($value, 2);
    }

    /** دائماً بخانتين عشريتين: للكشوف والتقارير الرسمية */
    public static function money2($value): string
    {
        return number_format((float) $value, 2);
    }

    /** نص الحالة كما في الكشف الرسمي */
    public static function statusLong(string $status): string
    {
        return [
            'paid' => 'مدفوع بالكامل',
            'partial' => 'مدفوع جزئيًا',
            'unpaid' => 'غير مدفوع',
        ][$status] ?? $status;
    }

    /** "2026-05" => "مايو 2026" */
    public static function month(?string $month): string
    {
        if (! $month || ! preg_match('/^\d{4}-\d{2}$/', $month)) {
            return (string) $month;
        }

        return Carbon::createFromFormat('!Y-m', $month)->translatedFormat('F Y');
    }

    public static function status(string $status): string
    {
        return [
            'paid' => 'مدفوع',
            'partial' => 'جزئي',
            'unpaid' => 'غير مدفوع',
        ][$status] ?? $status;
    }

    public static function method(?string $method): string
    {
        return [
            'cash' => 'كاش',
            'bank' => 'تحويل مصرفي',
            'wallet' => 'محفظة',
        ][$method] ?? 'غير محدد';
    }

    private const MONTHS = [1 => 'يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو',
        'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'];

    /**
     * بيان الدفعة بصياغة واضحة، مثل:
     * «سداد اشتراك شهر يونيو 2026»
     * «سداد اشتراكات أشهر أغسطس وسبتمبر وأكتوبر 2026»
     * «سداد اشتراكات أشهر نوفمبر وديسمبر 2026 ويناير 2027»
     *
     * @param  array<string, bool>  $months  ['YYYY-MM' => جزئي؟]
     */
    public static function paymentPhrase(array $months): string
    {
        ksort($months);
        $byYear = [];
        foreach ($months as $ym => $partial) {
            [$y, $m] = explode('-', $ym);
            $byYear[$y][] = self::MONTHS[(int) $m].($partial ? ' (جزء منه)' : '');
        }

        $parts = [];
        foreach ($byYear as $y => $names) {
            $parts[] = implode(' و', $names).' '.$y;
        }

        $count = count($months);

        return ($count === 1 ? 'سداد اشتراك شهر ' : 'سداد اشتراكات أشهر ').implode(' و', $parts);
    }
}
