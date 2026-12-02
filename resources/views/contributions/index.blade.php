@extends('layouts.app')

@section('title', 'الاشتراكات')
@section('subtitle', 'متابعة التحصيل الشهري')

@section('actions')
    <button class="icon-btn" data-open="reportDialog" aria-label="التقارير">@include('partials.icon', ['name' => 'printer'])</button>
    <button class="btn btn-primary" data-open="generateDialog">
        @include('partials.icon', ['name' => 'plus'])<span class="hide-mobile">إنشاء اشتراكات</span>
    </button>
@endsection

@section('content')
@php
    $totalExpected = $contributions->sum('expected_amount');
    $totalPaid = $contributions->sum('paid_amount');
    $scope = $filters['month'] ? \App\Support\Format::month($filters['month'])
        : ($range ? 'من '.\App\Support\Format::month($filters['from_month']).' إلى '.\App\Support\Format::month($filters['to_month'])
        : ($filters['year'] ? 'سنة '.$filters['year'] : 'كل الأشهر'));
@endphp

<div class="stack">
    {{-- شرائح الأشهر --}}
    @if ($months->isNotEmpty())
        <div class="chips">
            @foreach ($months as $m)
                @php $p = $m->expected_sum > 0 ? min(100, round($m->paid_sum / $m->expected_sum * 100)) : 0; @endphp
                <a href="{{ route('contributions', ['month' => $m->month]) }}" class="chip {{ $filters['month'] === $m->month ? 'on' : '' }}">
                    <div class="t">@month($m->month)</div>
                    <div class="s num">{{ $m->paid_count }}/{{ $m->total }} سدّدوا · @money($m->amount) د.ل</div>
                    <div class="bar"><i style="width: {{ $p }}%"></i></div>
                </a>
            @endforeach
        </div>
    @endif

    {{-- الفلاتر: في الهاتف تظهر عند الضغط على «تصفية» --}}
    @php $activeFilters = collect([$filters['year'], $filters['status'], $range ? 1 : null])->filter()->count(); @endphp
    <div class="filter-wrap" id="filterWrap">
        <form method="GET" action="{{ route('contributions') }}" class="filters">
            <div class="filter-top">
                <div class="input-icon search">
                    @include('partials.icon', ['name' => 'search'])
                    <input class="input" type="search" name="search" value="{{ $filters['search'] }}" placeholder="بحث باسم العضو">
                </div>
                <button type="button" class="filter-toggle" aria-expanded="false" aria-controls="filterWrap">
                    @include('partials.icon', ['name' => 'sliders'])
                    <span>تصفية</span>
                    @if ($activeFilters)<b class="num">{{ $activeFilters }}</b>@endif
                </button>
            </div>
            <div class="filter-panel">
                <select class="input" name="month" data-autosubmit aria-label="الشهر">
                    <option value="">كل الأشهر</option>
                    @foreach ($months as $m)
                        <option value="{{ $m->month }}" @selected($filters['month'] === $m->month)>@month($m->month)</option>
                    @endforeach
                </select>
                <select class="input" name="year" data-autosubmit aria-label="السنة">
                    <option value="">كل السنوات</option>
                    @foreach ($years as $y)
                        <option value="{{ $y }}" @selected($filters['year'] === $y)>{{ $y }}</option>
                    @endforeach
                </select>
                <select class="input" name="status" data-autosubmit aria-label="الحالة">
                    <option value="">كل الحالات</option>
                    <option value="unpaid" @selected($filters['status'] === 'unpaid')>غير مدفوع</option>
                    <option value="partial" @selected($filters['status'] === 'partial')>جزئي</option>
                    <option value="paid" @selected($filters['status'] === 'paid')>مدفوع</option>
                </select>
            </div>
        </form>

        {{-- فترة: من شهر إلى شهر --}}
        <form method="GET" action="{{ route('contributions') }}" class="range-filter filter-panel">
            <input type="hidden" name="month" value="">
            <label class="field"><span>من شهر</span><input class="input" type="month" name="from_month" value="{{ $filters['from_month'] }}" required></label>
            <label class="field"><span>إلى شهر</span><input class="input" type="month" name="to_month" value="{{ $filters['to_month'] }}" required></label>
            <button class="btn btn-ghost" type="submit">عرض الفترة</button>
        </form>
        @if ($activeFilters)
            <a class="filter-clear filter-panel" href="{{ route('contributions') }}">مسح التصفية</a>
        @endif
    </div>

    {{-- المجاميع --}}
    <div class="muted small" style="margin-bottom:-8px">{{ $totalTitle }}</div>
    <div class="grid" style="grid-template-columns: repeat(3, 1fr)">
        <div class="card stat"><div class="k">المطلوب</div><div class="v num" style="font-size:18px">@money2($totalExpected)</div></div>
        <div class="card stat"><div class="k">المدفوع</div><div class="v num" style="font-size:18px;color:var(--ok)">@money2($totalPaid)</div></div>
        <div class="card stat"><div class="k">المتبقي</div><div class="v num" style="font-size:18px;color:var(--bad)">@money2(max(0, $totalExpected - $totalPaid))</div></div>
    </div>

    {{-- القائمة --}}
    <section class="card">
        <div class="card-head"><h2>{{ $scope }}</h2><span class="muted small">{{ $contributions->count() }} سجل</span></div>

        @if ($contributions->isEmpty())
            <div class="empty">لا توجد اشتراكات مطابقة</div>
        @else
            <div class="thead">
                <div>العضو</div><div>الشهر</div><div>المطلوب</div><div>المدفوع</div><div>المتبقي</div><div>الحالة</div><div></div>
            </div>
            <ul class="list">
                @foreach ($contributions as $c)
                    <li class="crow">
                        <div class="head">
                            <div>
                                <div class="name"><span class="rownum">{{ $loop->iteration }}</span> {{ $c->user->name ?? '—' }}</div>
                                <div class="m-only muted small">@month($c->month)</div>
                            </div>
                            <div class="d-only">@month($c->month)</div>
                            <span class="badge b-{{ $c->status }} m-only">{{ \App\Support\Format::status($c->status) }}</span>
                        </div>
                        <div class="figs">
                            <div><span>المطلوب</span><b>@money2($c->expected_amount)</b></div>
                            <div><span>المدفوع</span><b>@money2($c->paid_amount)</b></div>
                            <div><span>المتبقي</span><b>@money2($c->remaining)</b></div>
                        </div>
                        <div class="d-only"><span class="badge b-{{ $c->status }}">{{ \App\Support\Format::status($c->status) }}</span></div>
                        <div class="acts">
                            @php
                                $payFill = [
                                    'action' => route('contributions.pay', $c),
                                    'name' => $c->user->name ?? '',
                                    'month' => \App\Support\Format::month($c->month),
                                    'remaining' => \App\Support\Format::money($c->remaining),
                                    'due' => \App\Support\Format::money($due[$c->user_id] ?? 0),
                                    'amount' => $c->remaining,
                                    'max' => round((float) ($due[$c->user_id] ?? 0), 2),
                                    'cid' => $c->id,
                                    'open' => $openMonths[$c->user_id] ?? [],
                                ];
                                $editFill = [
                                    'action' => route('contributions.updatePayment', $c),
                                    'name' => $c->user->name ?? '',
                                    'month' => \App\Support\Format::month($c->month),
                                    'expected' => \App\Support\Format::money($c->expected_amount),
                                    'paid' => $c->paid_amount,
                                    'max' => $c->expected_amount,
                                ];
                            @endphp
                            @if ($c->status !== 'paid')
                                <button type="button" class="btn btn-primary btn-sm" data-open="payDialog" data-fill="{{ json_encode($payFill) }}">تسجيل دفعة</button>
                            @endif
                            @if ($c->status === 'paid')
                                <span class="paid-flag">✓ خالص</span>
                            @endif
                            @if ($c->paid_amount > 0)
                                <button type="button" class="btn btn-ghost btn-sm" data-open="editDialog" data-fill="{{ json_encode($editFill) }}">تعديل</button>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
            <div class="crow total">
                <div class="head"><div class="name">{{ $totalTitle }}</div><div class="d-only"></div></div>
                <div class="figs">
                    <div><span>المطلوب</span><b>@money2($totalExpected)</b></div>
                    <div><span>المدفوع</span><b>@money2($totalPaid)</b></div>
                    <div><span>المتبقي</span><b>@money2($totalExpected - $totalPaid)</b></div>
                </div>
                <div class="d-only"></div><div class="acts"></div>
            </div>
        @endif
    </section>
</div>
@endsection

@push('dialogs')
{{-- تسجيل دفعة: ثلاث طرق --}}
<dialog class="sheet" id="payDialog">
    <form method="POST" action="">
        @csrf
        <div class="grab"></div>
        <header><h3>تسجيل دفعة</h3><button type="button" class="icon-btn sm" data-close>@include('partials.icon', ['name' => 'x'])</button></header>
        <div class="sbody">
            <div class="info">
                <div><span>العضو</span><b data-text="name"></b></div>
                <div><span>الشهر</span><b data-text="month"></b></div>
                <div><span>متبقي هذا الشهر</span><b class="num" data-text="remaining"></b></div>
                <div><span>إجمالي المتبقي على العضو</span><b class="num" data-text="due"></b></div>
            </div>
            <div class="late-note" id="payLate" hidden></div>

            <div class="field"><span>طريقة السداد</span>
                <div class="seg" id="payMode">
                    <label><input type="radio" name="mode" value="auto" checked><span>توزيع تلقائي</span></label>
                    <label><input type="radio" name="mode" value="single"><span>هذا الشهر فقط</span></label>
                    <label><input type="radio" name="mode" value="select"><span>اختيار الأشهر</span></label>
                </div>
                <p class="muted small" id="payModeHint"></p>
            </div>

            <div class="month-picks" id="payMonths" hidden></div>

            <label class="field"><span>المبلغ المدفوع (د.ل)</span>
                <input class="input num" type="number" name="amount" step="0.01" min="0.01" inputmode="decimal" data-value="amount" data-max="max" required>
            </label>
            <div class="quick-amounts" id="payQuick"></div>
            <div class="dist" id="payPreview" aria-live="polite"></div>
            <div class="field"><span>طريقة الدفع</span>
                <div class="seg">
                    <label><input type="radio" name="payment_method" value="cash" checked><span>كاش</span></label>
                    <label><input type="radio" name="payment_method" value="bank"><span>تحويل مصرفي</span></label>
                </div>
            </div>
        </div>
        <footer>
            <button type="button" class="btn btn-ghost" data-close>إلغاء</button>
            <button type="submit" class="btn btn-primary">تأكيد الدفعة</button>
        </footer>
    </form>
</dialog>

{{-- تعديل دفعة --}}
<dialog class="sheet" id="editDialog">
    <form method="POST" action="" data-confirm="تأكيد تعديل المبلغ" data-confirm-text="سيصبح المبلغ المدفوع {paid_amount} د.ل لهذا الشهر.">
        @csrf
        @method('PUT')
        <div class="grab"></div>
        <header><h3>تعديل المبلغ المدفوع</h3><button type="button" class="icon-btn sm" data-close>@include('partials.icon', ['name' => 'x'])</button></header>
        <div class="sbody">
            <div class="info">
                <div><span>العضو</span><b data-text="name"></b></div>
                <div><span>الشهر</span><b data-text="month"></b></div>
                <div><span>المطلوب</span><b class="num" data-text="expected"></b></div>
            </div>
            <label class="field"><span>المبلغ المدفوع الصحيح (د.ل)</span>
                <input class="input num" type="number" name="paid_amount" step="0.01" min="0" inputmode="decimal" data-value="paid" data-max="max" required>
            </label>
        </div>
        <footer>
            <button type="button" class="btn btn-ghost" data-close>إلغاء</button>
            <button type="submit" class="btn btn-primary">حفظ التعديل</button>
        </footer>
    </form>
</dialog>

{{-- إنشاء اشتراكات --}}
<dialog class="sheet" id="generateDialog">
    <form method="POST" action="{{ route('contributions.generate') }}">
        @csrf
        <div class="grab"></div>
        <header><h3>إنشاء اشتراكات</h3><button type="button" class="icon-btn sm" data-close>@include('partials.icon', ['name' => 'x'])</button></header>
        <div class="sbody form-grid two">
            <label class="field"><span>من شهر</span>
                <input class="input" type="month" name="from_month" id="genFrom" value="{{ \App\Support\Format::now()->format('Y-m') }}" required>
            </label>
            <label class="field"><span>إلى شهر (اختياري)</span>
                <input class="input" type="month" name="to_month">
            </label>
            <label class="field full"><span>قيمة الاشتراك لكل عضو (د.ل)</span>
                <input class="input num" type="number" name="amount" step="0.01" min="1" value="{{ $months->first()->amount ?? 200 }}" inputmode="decimal" required>
            </label>
            <div class="note full" id="genWarn" hidden></div>
            <p class="muted small full">يُنشأ اشتراك لكل عضو نشط. الأشهر الموجودة تُحدّث قيمتها فقط.</p>
        </div>
        <footer>
            <button type="button" class="btn btn-ghost" data-close>إلغاء</button>
            <button type="submit" class="btn btn-primary">إنشاء</button>
        </footer>
    </form>
</dialog>

{{-- التقارير --}}
<dialog class="sheet" id="reportDialog">
    <div class="grab"></div>
    <header><h3>تقرير الاشتراكات</h3><button type="button" class="icon-btn sm" data-close>@include('partials.icon', ['name' => 'x'])</button></header>
    <div class="sbody">
        <div class="seg">
            <label><input type="radio" name="rtype" value="month" checked><span>شهري</span></label>
            <label><input type="radio" name="rtype" value="year"><span>سنوي</span></label>
        </div>
        <select class="input" id="rValue"></select>
    </div>
    <footer style="flex-wrap:wrap">
        <button type="button" class="btn btn-ghost" data-report="print">@include('partials.icon', ['name' => 'printer']) طباعة</button>
        <button type="button" class="btn btn-ghost" data-report="pdf">@include('partials.icon', ['name' => 'file']) PDF</button>
        <button type="button" class="btn btn-wa" data-report="share">@include('partials.icon', ['name' => 'share']) مشاركة</button>
    </footer>
</dialog>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    // تحذير عند إعادة إنشاء شهر موجود
    const existing = {!! json_encode($months->mapWithKeys(fn ($m) => [$m->month => \App\Support\Format::money($m->amount)])) !!};
    const from = document.getElementById('genFrom'), warn = document.getElementById('genWarn');
    const check = () => {
        const v = existing[from.value];
        warn.hidden = !v;
        if (v) warn.textContent = 'هذا الشهر موجود بقيمة ' + v + ' د.ل — سيتم تحديث القيمة للأعضاء.';
    };
    from.addEventListener('change', check); check();

    // ===== نافذة الدفع: الطرق الثلاث =====
    const pay = document.getElementById('payDialog');
    const amountInput = pay.querySelector('input[name=amount]');
    const picks = document.getElementById('payMonths');
    const hint = document.getElementById('payModeHint');
    const lateNote = document.getElementById('payLate');
    const fmt = (n) => Number(n).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    let ctx = null;

    const hints = {
        auto: 'يُسدَّد المبلغ من أقدم شهر متأخر إلى الأحدث، ويمكن أن يغطي عدة أشهر.',
        single: 'تُسجَّل الدفعة على هذا الشهر فقط حتى لو عليه أشهر أقدم.',
        select: 'أشّر على الأشهر التي يسددها العضو، ويُحسب المبلغ تلقائياً.',
    };

    const selectedTotal = () => [...picks.querySelectorAll('input:checked')]
        .reduce((sum, cb) => sum + Number(cb.dataset.due), 0);

    const applyMode = () => {
        if (!ctx) return;
        const mode = pay.querySelector('input[name=mode]:checked').value;
        hint.textContent = hints[mode];
        picks.hidden = mode !== 'select';
        picks.querySelectorAll('input').forEach((cb) => (cb.disabled = mode !== 'select'));

        if (mode === 'auto') { amountInput.max = ctx.max; amountInput.value = ctx.amount; }
        if (mode === 'single') { amountInput.max = ctx.amount; amountInput.value = ctx.amount; }
        if (mode === 'select') {
            const total = Math.round(selectedTotal() * 100) / 100;
            amountInput.max = total || 0.01;
            amountInput.value = total || '';
        }
        renderQuick();
        renderPreview();
    };

    // ===== معاينة التوزيع: أين يذهب المبلغ شهراً بشهر =====
    const quick = document.getElementById('payQuick');
    const preview = document.getElementById('payPreview');

    const targetMonths = () => {
        if (!ctx) return [];
        const mode = pay.querySelector('input[name=mode]:checked').value;
        const open = ctx.open || [];
        if (mode === 'single') return open.filter((m) => m.id === ctx.cid);
        if (mode === 'select') {
            const ids = [...picks.querySelectorAll('input:checked')].map((cb) => Number(cb.value));
            return open.filter((m) => ids.includes(m.id));
        }
        return open; // مرتبة من الأقدم
    };

    const renderPreview = () => {
        const months = targetMonths();
        let left = Math.round((Number(amountInput.value) || 0) * 100) / 100;
        preview.innerHTML = '';
        if (!months.length || left <= 0) { preview.hidden = true; return; }
        preview.hidden = false;

        const head = document.createElement('div');
        head.className = 'dist-head';
        head.textContent = 'سيتم توزيع المبلغ هكذا:';
        preview.appendChild(head);

        months.forEach((m) => {
            if (left <= 0) return;
            const take = Math.min(left, m.due);
            left = Math.round((left - take) * 100) / 100;
            const full = take >= m.due - 0.001;
            const row = document.createElement('div');
            row.className = 'dist-row' + (full ? ' full' : ' part');
            row.innerHTML = '<span class="d-name"></span><span class="d-amt num"></span><span class="d-st"></span>';
            row.querySelector('.d-name').textContent = m.label;
            row.querySelector('.d-amt').textContent = fmt(take) + ' د.ل';
            row.querySelector('.d-st').textContent = full ? '✓ يُسدَّد' : 'جزئي (يبقى ' + fmt(m.due - take) + ')';
            preview.appendChild(row);
        });

        const totalDue = (ctx.open || []).reduce((s, m) => s + m.due, 0);
        const after = Math.max(0, totalDue - (Number(amountInput.value) || 0));
        const foot = document.createElement('div');
        foot.className = 'dist-foot';
        foot.textContent = 'المتبقي على العضو بعد الدفعة: ' + fmt(after) + ' د.ل';
        preview.appendChild(foot);
    };

    const renderQuick = () => {
        quick.innerHTML = '';
        const mode = pay.querySelector('input[name=mode]:checked').value;
        const open = ctx ? (ctx.open || []) : [];
        if (mode !== 'auto' || open.length < 2) { quick.hidden = true; return; }
        quick.hidden = false;
        const sumN = (n) => Math.round(open.slice(0, n).reduce((s, m) => s + m.due, 0) * 100) / 100;
        const opts = [['شهر واحد', sumN(1)]];
        if (open.length > 3) opts.push(['3 أشهر', sumN(3)]);
        if (open.length > 6) opts.push(['6 أشهر', sumN(6)]);
        opts.push(['كل المتأخر (' + open.length + ')', sumN(open.length)]);
        opts.forEach(([label, value]) => {
            const b = document.createElement('button');
            b.type = 'button';
            b.className = 'chip-btn';
            b.textContent = label + ' · ' + fmt(value);
            b.addEventListener('click', () => { amountInput.value = value; renderPreview(); });
            quick.appendChild(b);
        });
    };

    amountInput.addEventListener('input', renderPreview);

    pay.addEventListener('fill', (e) => {
        ctx = e.detail;
        const open = ctx.open || [];
        const late = open.filter((m) => m.late).length;
        lateNote.hidden = late === 0;
        lateNote.textContent = late ? ('متأخر ' + late + (late === 1 ? ' شهر' : late === 2 ? ' شهرين' : late <= 10 ? ' أشهر' : ' شهراً')) : '';

        picks.innerHTML = '';
        open.forEach((m) => {
            const row = document.createElement('label');
            row.className = 'pick' + (m.late ? ' late' : '');
            row.innerHTML = '<input type="checkbox" name="months[]">' +
                '<span class="pick-name"></span><span class="pick-due num"></span>';
            const cb = row.querySelector('input');
            cb.value = m.id; cb.dataset.due = m.due; cb.checked = m.id === ctx.cid;
            row.querySelector('.pick-name').textContent = m.label;
            row.querySelector('.pick-due').textContent = fmt(m.due) + ' د.ل';
            cb.addEventListener('change', applyMode);
            picks.appendChild(row);
        });

        pay.querySelector('input[name=mode][value=auto]').checked = true;
        applyMode();
    });
    pay.querySelectorAll('input[name=mode]').forEach((r) => r.addEventListener('change', applyMode));

    // التقارير
    const reports = {!! json_encode($reports) !!};
    const select = document.getElementById('rValue');
    const type = () => document.querySelector('input[name=rtype]:checked').value;
    const render = () => {
        select.innerHTML = '';
        reports[type()].forEach((r, i) => select.add(new Option(r.label, i)));
    };
    document.querySelectorAll('input[name=rtype]').forEach(r => r.addEventListener('change', render));
    render();

    document.querySelectorAll('[data-report]').forEach(btn => btn.addEventListener('click', () => {
        const r = reports[type()][select.value];
        if (!r) return;
        if (btn.dataset.report === 'share') window.shareLink(r.share, 'تقرير الاشتراكات — ' + r.label);
        else window.open(r[btn.dataset.report], '_blank');
    }));
});
</script>
@endpush
