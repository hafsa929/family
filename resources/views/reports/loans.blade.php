@extends('reports._paper')

@section('doc_title', 'كشف السلف')
@section('doc_no', 'LN-'.\App\Support\Format::now()->format('Ymd'))
@section('doc_sub', 'السلف الممنوحة من الصندوق للأعضاء: المسدد والمتبقي وحالة كل سلفة')

@section('doc')
    <div class="sum-boxes">
        <div><span>إجمالي السلف الممنوحة</span><b class="num">@money2($issued)</b><small>د.ل</small></div>
        <div><span>المُرجع منها</span><b class="num">@money2($repaid)</b><small>د.ل</small></div>
        <div class="hl"><span>المتبقي عند الأعضاء</span><b class="num">@money2($outstanding)</b><small>د.ل</small></div>
        <div><span>المتأخر حتى اليوم</span><b class="num">@money2($overdue)</b><small>د.ل</small></div>
    </div>

    <h2 class="doc-h">تفاصيل السلف</h2>
    <table class="grid-t">
        <thead><tr><th>#</th><th>العضو</th><th>تاريخ السلفة</th><th>السبب</th><th>طريقة الإرجاع</th><th>المبلغ</th><th>المسدد</th><th>المتبقي</th><th>الحالة</th></tr></thead>
        <tbody>
            @forelse ($loans as $l)
                <tr>
                    <td class="num">{{ $loop->iteration }}</td>
                    <td>{{ $l->user?->name ?? '—' }}</td>
                    <td class="num" dir="ltr" style="text-align:right;white-space:nowrap">{{ $l->issued_at?->format('Y-m-d') }}</td>
                    <td class="wrap">{{ $l->reason }}</td>
                    <td class="wrap">{{ $l->planLabel() }}</td>
                    <td class="num">@money2($l->amount)</td>
                    <td class="num">@money2($l->paid())</td>
                    <td class="num">@money2($l->remaining())</td>
                    <td><span class="st st-{{ $l->statusKey() }}">{{ $l->statusLabel() }}{{ $l->isOverdue() ? ' ('.\App\Support\Format::money($l->overdue()).')' : '' }}</span></td>
                </tr>
            @empty
                <tr><td colspan="9" class="empty-row">لا توجد سلف</td></tr>
            @endforelse
        </tbody>
        @if ($loans->isNotEmpty())
            <tfoot><tr><td colspan="5">الإجمالي (د.ل)</td><td class="num">@money2($issued)</td><td class="num">@money2($repaid)</td><td class="num">@money2($loans->sum(fn ($l) => $l->remaining()))</td><td></td></tr></tfoot>
        @endif
    </table>
@endsection
