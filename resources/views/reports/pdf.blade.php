<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<style>
    body { font-family: dejavusans; font-size: 11pt; color: #1b2421; }
    h2 { text-align: center; margin: 0 0 4px; color: #1f3a5f; }
    .sub { text-align: center; color: #7d8783; font-size: 9pt; margin-bottom: 14px; }
    table { width: 100%; border-collapse: collapse; }
    th { background: #1f3a5f; color: #fff; padding: 7px; font-size: 10pt; }
    td { padding: 6px 7px; border-bottom: 1px solid #e7e3da; text-align: center; }
    tr.alt td { background: #faf8f4; }
    tfoot td { font-weight: bold; background: #e2e8f0; }
</style>
</head>
<body>
<h2>{{ $title }}</h2>
<div class="sub">صندوق التكافل العائلي · {{ \App\Support\Format::now()->format('Y/m/d') }}</div>
<table>
    <thead>
        <tr>
            <th>العضو</th>
            @if ($period === 'year')<th>الشهر</th>@endif
            <th>المطلوب</th><th>المدفوع</th><th>المتبقي</th><th>الحالة</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($contributions as $c)
            <tr class="{{ $loop->even ? 'alt' : '' }}">
                <td style="text-align:right">{{ $c->user->name ?? '—' }}</td>
                @if ($period === 'year')<td>@month($c->month)</td>@endif
                <td>@money2($c->expected_amount)</td>
                <td>@money2($c->paid_amount)</td>
                <td>@money2($c->remaining)</td>
                <td>{{ \App\Support\Format::status($c->status) }}</td>
            </tr>
        @endforeach
    </tbody>
    <tfoot>
        <tr>
            <td @if ($period === 'year') colspan="2" @endif>الإجمالي</td>
            <td>@money2($expected)</td><td>@money2($paid)</td><td>@money2(max(0, $expected - $paid))</td><td></td>
        </tr>
    </tfoot>
</table>
</body>
</html>
