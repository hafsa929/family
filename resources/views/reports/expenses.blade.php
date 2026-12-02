@extends('reports._paper')

@section('doc_title', 'كشف المصروفات')
@section('doc_no', 'EX-'.\App\Support\Format::now()->format('Ymd'))
@section('doc_sub', 'جميع المصروفات المسجلة من الصندوق مع الرصيد الحالي')

@section('doc')
    <div class="sum-boxes">
        <div><span>إجمالي الإيرادات</span><b class="num">@money2($fund['revenues'])</b><small>د.ل</small></div>
        <div><span>إجمالي المصروفات</span><b class="num">@money2($fund['expenses'])</b><small>د.ل · {{ $expenses->count() }} مصروف</small></div>
        <div class="hl"><span>الرصيد الحالي</span><b class="num">@money2($fund['balance'])</b><small>د.ل</small></div>
    </div>

    <h2 class="doc-h">تفاصيل المصروفات</h2>
    <table class="grid-t">
        <thead><tr><th>#</th><th>التاريخ</th><th>السبب</th><th>المستفيد</th><th>المبلغ (د.ل)</th></tr></thead>
        <tbody>
            @forelse ($expenses as $x)
                <tr>
                    <td class="num">{{ $loop->iteration }}</td>
                    <td class="num" dir="ltr" style="text-align:right;white-space:nowrap">{{ $x->date?->format('Y-m-d') }}</td>
                    <td class="wrap">{{ $x->reason }}</td>
                    <td>{{ $x->beneficiary ?: '—' }}</td>
                    <td class="num">@money2($x->amount)</td>
                </tr>
            @empty
                <tr><td colspan="5" class="empty-row">لا توجد مصروفات</td></tr>
            @endforelse
        </tbody>
        @if ($expenses->isNotEmpty())
            <tfoot><tr><td colspan="4">الإجمالي (د.ل)</td><td class="num">@money2($total)</td></tr></tfoot>
        @endif
    </table>
@endsection
