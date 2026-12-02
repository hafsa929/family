{{-- كشف حساب العضو: نفس معلومات الكشف القديم بالتصميم الجديد --}}
@php
    $remaining = $expected - $paid;
    $pct = $expected > 0 ? min(100, round($paid / $expected * 100)) : 0;
@endphp

<div class="stack">
    {{-- رأس الكشف --}}
    <section class="doc-head">
        <div>
            <h2>كشف حساب العضو</h2>
            <p>بيان تفصيلي للاشتراكات والحركة المالية</p>
        </div>
        <div class="doc-stamp">
            <span>تاريخ إصدار الكشف</span>
            <b class="num">{{ \App\Support\Format::now()->format('Y-m-d') }}</b>
            <em>كشف مالي رسمي</em>
        </div>
    </section>

    {{-- بيانات العضو --}}
    <section class="card">
        <div class="card-head"><h2>بيانات العضو</h2></div>
        <dl class="info-grid">
            <div><dt>اسم العضو</dt><dd>{{ $member->name }}</dd></div>
            <div><dt>رقم الهاتف</dt><dd class="num">{{ $member->phone ?? '-' }}</dd></div>
            <div><dt>حالة العضو</dt><dd><span class="badge b-{{ $member->status }}">{{ $member->status === 'active' ? 'نشط' : 'متوقف' }}</span></dd></div>
            <div><dt>رقم الحساب المصرفي</dt><dd class="num">{{ $member->account_number ?: '-' }}</dd></div>
            <div><dt>اسم المصرف</dt><dd>{{ $member->bank_name ?: '-' }}</dd></div>
            <div><dt>IBAN</dt><dd class="num" dir="ltr">{{ $member->iban ?: '-' }}</dd></div>
        </dl>
    </section>

    {{-- الملخص المالي --}}
    <section class="hero">
        <div class="label">الملخص المالي</div>
        <div class="big num">@money2($remaining)<small>د.ل متبقي</small></div>
        <div class="bar" style="margin-bottom:14px"><i style="width: {{ $pct }}%"></i></div>
        <div class="meta">
            <div><span>إجمالي المطلوب</span><b class="num">@money2($expected) د.ل</b></div>
            <div><span>إجمالي المدفوع</span><b class="num">@money2($paid) د.ل</b></div>
            <div><span>إجمالي المتبقي</span><b class="num">@money2($remaining) د.ل</b></div>
        </div>
    </section>

    {{-- تفاصيل الاشتراكات --}}
    <section class="card">
        <div class="card-head"><h2>تفاصيل الاشتراكات</h2><span class="muted small">{{ $contributions->count() }} شهر</span></div>
        <div class="table-wrap">
            <table class="doc-table">
                <thead>
                    <tr><th>الشهر</th><th>المبلغ المطلوب</th><th>المبلغ المدفوع</th><th>المتبقي</th><th>الحالة</th></tr>
                </thead>
                <tbody>
                    @forelse ($contributions as $c)
                        <tr>
                            <td>@month($c->month)</td>
                            <td class="num">@money2($c->expected_amount) <small>د.ل</small></td>
                            <td class="num">@money2($c->paid_amount) <small>د.ل</small></td>
                            <td class="num">@money2($c->expected_amount - $c->paid_amount) <small>د.ل</small></td>
                            <td><span class="badge b-{{ $c->status }}">{{ \App\Support\Format::statusLong($c->status) }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="empty">لا توجد اشتراكات مسجلة لهذا العضو.</td></tr>
                    @endforelse
                </tbody>
                @if ($contributions->isNotEmpty())
                    <tfoot>
                        <tr>
                            <td>الإجمالي</td>
                            <td class="num">@money2($expected) <small>د.ل</small></td>
                            <td class="num">@money2($paid) <small>د.ل</small></td>
                            <td class="num">@money2($remaining) <small>د.ل</small></td>
                            <td></td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </section>

    {{-- الحركة المالية --}}
    <section class="card">
        <div class="card-head"><h2>الحركة المالية</h2><span class="muted small">{{ $transactions->count() }} عملية</span></div>
        <div class="table-wrap">
            <table class="doc-table">
                <thead>
                    <tr><th>التاريخ</th><th>طريقة الدفع</th><th>المبلغ</th><th>البيان</th></tr>
                </thead>
                <tbody>
                    @forelse ($transactions as $t)
                        <tr>
                            <td class="num" style="white-space:nowrap">{{ \App\Support\Format::local($t->created_at)->format('Y-m-d H:i') }}</td>
                            <td>{{ \App\Support\Format::method($t->payment_method) }}</td>
                            <td class="num" style="white-space:nowrap">@money2($t->amount) <small>د.ل</small></td>
                            <td style="min-width:180px">{{ $t->description ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="empty">لا توجد عمليات مالية مسجلة.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <p class="doc-foot">هذا الكشف صادر من النظام ويحتوي على البيانات المالية المسجلة للعضو.<br>كشف حساب — {{ $member->name }}</p>
</div>
