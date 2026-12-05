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
            <div><span>الرصيد المتاح للصرف</span><b class="num">@money2($balance) د.ل</b></div>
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
                            <td>{{ in_array($t->reference_type, ['adjustment', 'reconcile']) ? 'تعديل' : \App\Support\Format::method($t->payment_method) }}</td>
                            <td class="num" style="white-space:nowrap">{{ ($t->type === 'withdraw' || $t->amount < 0) ? '−' : '' }}@money2(abs($t->amount)) <small>د.ل</small></td>
                            <td style="min-width:180px">{{ $t->description ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="empty">لا توجد عمليات مالية مسجلة.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- السلف --}}
    @if ($loans->isNotEmpty())
        <section class="card">
            <div class="card-head"><h2>السلف</h2><span class="muted small">متبقي <b class="num">@money2($loans->sum(fn ($l) => $l->remaining()))</b> د.ل</span></div>
            <div class="table-wrap">
                <table class="doc-table">
                    <thead><tr><th>التاريخ</th><th>السبب</th><th>طريقة الإرجاع</th><th>المبلغ</th><th>المسدد</th><th>المتبقي</th><th>الحالة</th></tr></thead>
                    <tbody>
                        @foreach ($loans as $l)
                            <tr>
                                <td class="num" style="white-space:nowrap">{{ $l->issued_at?->format('Y-m-d') }}</td>
                                <td style="min-width:140px">{{ $l->reason }}</td>
                                <td style="min-width:150px">{{ $l->planLabel() }}</td>
                                <td class="num" style="white-space:nowrap">@money2($l->amount)</td>
                                <td class="num" style="white-space:nowrap">@money2($l->paid())</td>
                                <td class="num" style="white-space:nowrap">@money2($l->remaining())</td>
                                <td><span class="badge b-{{ $l->statusKey() }}">{{ $l->statusLabel() }}</span></td>
                            </tr>
                            @foreach ($l->payments as $p)
                                <tr class="sub-row">
                                    <td class="num" style="white-space:nowrap">{{ $p->paid_at?->format('Y-m-d') }}</td>
                                    <td colspan="2">↳ تسديد {{ \App\Support\Format::method($p->payment_method) }}</td>
                                    <td></td>
                                    <td class="num" style="white-space:nowrap">@money2($p->amount)</td>
                                    <td colspan="2"></td>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    {{-- مصروفات من رصيد العضو --}}
    @if ($spent->isNotEmpty())
        <section class="card">
            <div class="card-head"><h2>مصروفات من رصيد العضو</h2><span class="muted small">{{ $spent->count() }} عملية · @money2($spent->sum('amount')) د.ل</span></div>
            <div class="table-wrap">
                <table class="doc-table">
                    <thead><tr><th>التاريخ</th><th>المستفيد</th><th>السبب</th><th>المبلغ</th></tr></thead>
                    <tbody>
                        @foreach ($spent as $x)
                            <tr>
                                <td class="num" style="white-space:nowrap">{{ $x->date?->format('Y-m-d') }}</td>
                                <td>{{ $x->beneficiary ?: '—' }}</td>
                                <td style="min-width:160px">{{ $x->reason }}</td>
                                <td class="num" style="white-space:nowrap">@money2($x->amount) <small>د.ل</small></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    {{-- مبالغ وصلت العضو من أرصدة أعضاء آخرين --}}
    @if ($received->isNotEmpty())
        <section class="card">
            <div class="card-head"><div><h2>مبالغ وصلته من أعضاء</h2><div class="muted small">للعلم فقط، ولا تُضاف إلى رصيده</div></div><span class="muted small">{{ $received->count() }} عملية · @money2($received->sum('amount')) د.ل</span></div>
            <div class="table-wrap">
                <table class="doc-table">
                    <thead><tr><th>التاريخ</th><th>من رصيد</th><th>السبب</th><th>المبلغ</th></tr></thead>
                    <tbody>
                        @foreach ($received as $x)
                            <tr>
                                <td class="num" style="white-space:nowrap">{{ $x->date?->format('Y-m-d') }}</td>
                                <td>{{ $x->member?->name ?? '—' }}</td>
                                <td style="min-width:160px">{{ $x->reason }}</td>
                                <td class="num" style="white-space:nowrap">@money2($x->amount) <small>د.ل</small></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    <p class="doc-foot">هذا الكشف صادر من النظام ويحتوي على البيانات المالية المسجلة للعضو.<br>كشف حساب — {{ $member->name }}</p>
</div>
