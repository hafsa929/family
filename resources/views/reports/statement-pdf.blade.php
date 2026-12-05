@extends('reports._paper')

@php
    $remaining = $expected - $paid;
    $pct = $expected > 0 ? min(100, round($paid / $expected * 100)) : 0;
@endphp

@section('doc_title', 'كشف حساب عضو')
@section('doc_no', 'ST-'.str_pad($member->id, 4, '0', STR_PAD_LEFT).'-'.\App\Support\Format::now()->format('Ymd'))
@section('doc_sub', 'بيان تفصيلي للاشتراكات والحركة المالية للعضو '.$member->name)
@section('doc_note', 'هذا الكشف صادر من النظام ويحتوي على البيانات المالية المسجلة للعضو حتى تاريخ إصداره. — كشف حساب: '.$member->name)

@section('doc')
    <h2 class="doc-h">بيانات العضو</h2>
    <table class="kv">
        <tr><th>اسم العضو</th><td>{{ $member->name }}</td><th>رقم الهاتف</th><td class="num">{{ $member->phone ?? '-' }}</td></tr>
        <tr><th>حالة العضو</th><td>{{ $member->status === 'active' ? 'نشط' : 'متوقف' }}</td><th>اسم المصرف</th><td>{{ $member->bank_name ?: '-' }}</td></tr>
        <tr><th>رقم الحساب المصرفي</th><td class="num">{{ $member->account_number ?: '-' }}</td><th>IBAN</th><td class="num" dir="ltr" style="text-align:right">{{ $member->iban ?: '-' }}</td></tr>
    </table>

    <h2 class="doc-h">الملخص المالي</h2>
    <div class="sum-boxes">
        <div><span>إجمالي المطلوب</span><b class="num">@money2($expected)</b><small>د.ل</small></div>
        <div><span>إجمالي المدفوع</span><b class="num">@money2($paid)</b><small>د.ل</small></div>
        <div class="hl"><span>إجمالي المتبقي</span><b class="num">@money2($remaining)</b><small>د.ل</small></div>
        <div><span>الرصيد المتاح للصرف</span><b class="num">@money2($balance)</b><small>د.ل</small></div>
        <div><span>نسبة السداد</span><b class="num">{{ $pct }}%</b><small>{{ $contributions->where('status', 'paid')->count() }} من {{ $contributions->count() }} شهر</small></div>
    </div>

    <h2 class="doc-h">تفاصيل الاشتراكات</h2>
    <table class="grid-t">
        <thead><tr><th>#</th><th>الشهر</th><th>المبلغ المطلوب</th><th>المبلغ المدفوع</th><th>المتبقي</th><th>الحالة</th></tr></thead>
        <tbody>
            @forelse ($contributions as $c)
                <tr>
                    <td class="num">{{ $loop->iteration }}</td>
                    <td>@month($c->month)</td>
                    <td class="num">@money2($c->expected_amount)</td>
                    <td class="num">@money2($c->paid_amount)</td>
                    <td class="num">@money2($c->expected_amount - $c->paid_amount)</td>
                    <td><span class="st st-{{ $c->status }}">{{ \App\Support\Format::statusLong($c->status) }}</span></td>
                </tr>
            @empty
                <tr><td colspan="6" class="empty-row">لا توجد اشتراكات مسجلة لهذا العضو.</td></tr>
            @endforelse
        </tbody>
        @if ($contributions->isNotEmpty())
            <tfoot><tr><td colspan="2">الإجمالي (د.ل)</td><td class="num">@money2($expected)</td><td class="num">@money2($paid)</td><td class="num">@money2($remaining)</td><td></td></tr></tfoot>
        @endif
    </table>

    <h2 class="doc-h">الحركة المالية</h2>
    <table class="grid-t">
        <thead><tr><th>#</th><th>التاريخ</th><th>طريقة الدفع</th><th>المبلغ (د.ل)</th><th>البيان</th></tr></thead>
        <tbody>
            @forelse ($transactions as $t)
                <tr>
                    <td class="num">{{ $loop->iteration }}</td>
                    <td class="num" dir="ltr" style="text-align:right;white-space:nowrap">{{ \App\Support\Format::local($t->created_at)->format('Y-m-d H:i') }}</td>
                    <td>{{ in_array($t->reference_type, ['adjustment', 'reconcile']) ? 'تعديل' : \App\Support\Format::method($t->payment_method) }}</td>
                    <td class="num">{{ ($t->type === 'withdraw' || $t->amount < 0) ? '−' : '' }}@money2(abs($t->amount))</td>
                    <td class="wrap">{{ $t->description ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="empty-row">لا توجد عمليات مالية مسجلة.</td></tr>
            @endforelse
        </tbody>
    </table>

    @if ($loans->isNotEmpty())
        <h2 class="doc-h">السلف</h2>
        <table class="grid-t">
            <thead><tr><th>#</th><th>التاريخ</th><th>السبب</th><th>طريقة الإرجاع</th><th>المبلغ</th><th>المسدد</th><th>المتبقي</th><th>الحالة</th></tr></thead>
            <tbody>
                @foreach ($loans as $l)
                    <tr>
                        <td class="num">{{ $loop->iteration }}</td>
                        <td class="num" dir="ltr" style="text-align:right;white-space:nowrap">{{ $l->issued_at?->format('Y-m-d') }}</td>
                        <td class="wrap">{{ $l->reason }}</td>
                        <td class="wrap">{{ $l->planLabel() }}</td>
                        <td class="num">@money2($l->amount)</td>
                        <td class="num">@money2($l->paid())</td>
                        <td class="num">@money2($l->remaining())</td>
                        <td><span class="st st-{{ $l->statusKey() }}">{{ $l->statusLabel() }}</span></td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot><tr><td colspan="4">الإجمالي (د.ل)</td><td class="num">@money2($loans->sum('amount'))</td><td class="num">@money2($loans->sum(fn ($l) => $l->paid()))</td><td class="num">@money2($loans->sum(fn ($l) => $l->remaining()))</td><td></td></tr></tfoot>
        </table>
    @endif

    @if ($spent->isNotEmpty())
        <h2 class="doc-h">مصروفات من رصيد العضو</h2>
        <table class="grid-t">
            <thead><tr><th>#</th><th>التاريخ</th><th>المستفيد</th><th>السبب</th><th>المبلغ (د.ل)</th></tr></thead>
            <tbody>
                @foreach ($spent as $x)
                    <tr>
                        <td class="num">{{ $loop->iteration }}</td>
                        <td class="num" dir="ltr" style="text-align:right;white-space:nowrap">{{ $x->date?->format('Y-m-d') }}</td>
                        <td>{{ $x->beneficiary ?: '—' }}</td>
                        <td class="wrap">{{ $x->reason }}</td>
                        <td class="num">@money2($x->amount)</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot><tr><td colspan="4">الإجمالي (د.ل)</td><td class="num">@money2($spent->sum('amount'))</td></tr></tfoot>
        </table>
    @endif

    @if ($received->isNotEmpty())
        <h2 class="doc-h">مبالغ وصلته من أعضاء <small style="font-weight:600;color:#64748b">(للعلم فقط، ولا تُضاف إلى رصيده)</small></h2>
        <table class="grid-t">
            <thead><tr><th>#</th><th>التاريخ</th><th>من رصيد</th><th>السبب</th><th>المبلغ (د.ل)</th></tr></thead>
            <tbody>
                @foreach ($received as $x)
                    <tr>
                        <td class="num">{{ $loop->iteration }}</td>
                        <td class="num" dir="ltr" style="text-align:right;white-space:nowrap">{{ $x->date?->format('Y-m-d') }}</td>
                        <td>{{ $x->member?->name ?? '—' }}</td>
                        <td class="wrap">{{ $x->reason }}</td>
                        <td class="num">@money2($x->amount)</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot><tr><td colspan="4">الإجمالي (د.ل)</td><td class="num">@money2($received->sum('amount'))</td></tr></tfoot>
        </table>
    @endif
@endsection
