@extends('reports._paper')

@php
    $remaining = $expected - $paid;
    $members = $contributions->pluck('user_id')->unique()->count();
    $paidCount = $contributions->where('status', 'paid')->count();
    $pct = $expected > 0 ? min(100, round($paid / $expected * 100)) : 0;
@endphp

@section('doc_title', 'تقرير '.$title)
@section('doc_no', 'RP-'.str_replace('-', '', $value).'-'.\App\Support\Format::now()->format('Ymd'))
@section('doc_sub', $period === 'month' ? 'بيان اشتراكات الأعضاء لشهر واحد وحالة السداد' : 'بيان اشتراكات الأعضاء لجميع أشهر السنة وحالة السداد')

@section('doc')
    <div class="sum-boxes">
        <div><span>عدد الأعضاء</span><b class="num">{{ $members }}</b><small>عضو</small></div>
        <div><span>إجمالي المطلوب</span><b class="num">@money2($expected)</b><small>د.ل</small></div>
        <div><span>إجمالي المدفوع</span><b class="num">@money2($paid)</b><small>د.ل · {{ $pct }}%</small></div>
        <div class="hl"><span>إجمالي المتبقي</span><b class="num">@money2($remaining)</b><small>د.ل · مسدد {{ $paidCount }} من {{ $contributions->count() }}</small></div>
    </div>

    <h2 class="doc-h">تفاصيل الاشتراكات</h2>
    <table class="grid-t">
        <thead>
            <tr>
                <th>#</th><th>العضو</th>
                @if ($period === 'year')<th>الشهر</th>@endif
                <th>المطلوب</th><th>المدفوع</th><th>المتبقي</th><th>الحالة</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($contributions as $c)
                <tr>
                    <td class="num">{{ $loop->iteration }}</td>
                    <td>{{ $c->user->name ?? '—' }}</td>
                    @if ($period === 'year')<td>@month($c->month)</td>@endif
                    <td class="num">@money2($c->expected_amount)</td>
                    <td class="num">@money2($c->paid_amount)</td>
                    <td class="num">@money2($c->remaining)</td>
                    <td><span class="st st-{{ $c->status }}">{{ \App\Support\Format::status($c->status) }}</span></td>
                </tr>
            @empty
                <tr><td colspan="7" class="empty-row">لا توجد بيانات</td></tr>
            @endforelse
        </tbody>
        @if ($contributions->isNotEmpty())
            <tfoot>
                <tr>
                    <td colspan="{{ $period === 'year' ? 3 : 2 }}">الإجمالي (د.ل)</td>
                    <td class="num">@money2($expected)</td><td class="num">@money2($paid)</td><td class="num">@money2($remaining)</td><td></td>
                </tr>
            </tfoot>
        @endif
    </table>
@endsection
