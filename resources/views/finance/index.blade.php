@extends('layouts.app')

@section('title', 'المالية')
@section('subtitle', 'لوحة الحسابات المالية: المصروفات والمعاملات')

@section('actions')
    <button class="btn btn-primary" data-open="expenseDialog">
        @include('partials.icon', ['name' => 'plus'])<span class="hide-mobile">مصروف جديد</span>
    </button>
@endsection

@section('content')
<div class="stack">
    <div class="grid grid-2">
        <section class="hero" style="grid-column: 1 / -1">
            <div class="label">الرصيد الحالي</div>
            <div class="big num" style="margin-bottom:0">@money2($fund['balance'])<small>د.ل</small></div>
        </section>
        <div class="card stat">
            <div class="k">إجمالي الإيرادات</div>
            <div class="v num" style="color:var(--ok)">@money2($fund['revenues'])</div>
        </div>
        <div class="card stat">
            <div class="k">إجمالي المصروفات</div>
            <div class="v num" style="color:var(--bad)">@money2($fund['expenses'])</div>
        </div>
    </div>

    <div class="split">
        <section class="card">
            <div class="card-head"><h2>آخر الحركات</h2></div>
            @include('finance._transactions')
        </section>

        <section class="card">
            <div class="card-head">
                <h2>آخر المصروفات</h2>
                <div class="row" style="gap:6px">
                    <a class="icon-btn sm" href="{{ route('expenses.print', ['print' => 1]) }}" target="_blank" aria-label="طباعة كشف المصروفات" data-tip="طباعة / PDF">@include('partials.icon', ['name' => 'printer'])</a>
                    <button type="button" class="icon-btn sm" aria-label="مشاركة كشف المصروفات" data-tip="مشاركة الكشف"
                            data-share="{{ $shareExpenses }}"
                            data-text="{{ "السلام عليكم،\n\nهذا كشف مصروفات صندوق التكافل العائلي.\n\nيمكنك الاطلاع على الكشف من خلال الرابط التالي:" }}">
                        @include('partials.icon', ['name' => 'share'])
                    </button>
                </div>
            </div>
            @if ($expenses->isEmpty())
                <div class="empty">لا توجد مصروفات</div>
            @else
                <ul class="list">
                    @foreach ($expenses as $x)
                        <li class="item">
                            <div class="body">
                                <div class="title">{{ $x->reason }}</div>
                                <div class="sub">المستفيد: {{ $x->beneficiary ?: '—' }} · <span dir="ltr">{{ $x->date?->format('Y-m-d') }}</span></div>
                                @if ($x->member_id)
                                    <div class="sub"><span class="badge b-partial">من {{ $x->sourceLabel() }}</span></div>
                                @endif
                            </div>
                            <div class="amount minus num">@money2($x->amount) <small>د.ل</small></div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>

    <section class="card backup-card">
        <div class="backup-ico">@include('partials.icon', ['name' => 'down'])</div>
        <div class="body">
            <h2>نسخة احتياطية</h2>
            <p class="muted small">ملف واحد فيه كل بيانات الصندوق: الأعضاء والاشتراكات والحركات والمصروفات. حمّله مرة كل شهر واحفظه في مكان آمن (جهازك أو Google Drive). لا ترسله لأحد لأنه يحتوي بيانات الأعضاء المصرفية.</p>
        </div>
        <a class="btn btn-primary" href="{{ route('backup') }}">@include('partials.icon', ['name' => 'down']) تحميل النسخة</a>
    </section>
</div>
@endsection

@push('dialogs')
@php
    $src = old('source', 'fund');
    $to = old('to', 'other');
@endphp
<dialog class="sheet" id="expenseDialog">
    <form method="POST" action="{{ route('expenses.store') }}" id="expenseForm">
        @csrf
        <div class="grab"></div>
        <header><h3>مصروف جديد</h3><button type="button" class="icon-btn sm" data-close>@include('partials.icon', ['name' => 'x'])</button></header>
        <div class="sbody">
            <div class="field"><span>يُصرف من</span>
                <div class="seg">
                    <label><input type="radio" name="source" value="fund" @checked($src === 'fund')><span>رصيد الصندوق</span></label>
                    <label><input type="radio" name="source" value="member" @checked($src === 'member')><span>رصيد عضو</span></label>
                </div>
            </div>

            <label class="field" data-when="source=member"><span>العضو صاحب الرصيد</span>
                <select class="input" name="member_id" id="expMember">
                    <option value="">اختر العضو</option>
                    @foreach ($members as $m)
                        <option value="{{ $m['id'] }}" data-balance="{{ $m['balance'] }}" @selected((string) old('member_id') === (string) $m['id'])>{{ $m['name'] }} ({{ \App\Support\Format::money($m['balance']) }} د.ل)</option>
                    @endforeach
                </select>
            </label>

            <div class="note" id="expAvail" data-fund="{{ max(0, $fund['balance']) }}">
                الرصيد المتاح: <b class="num" id="expAvailVal">@money(max(0, $fund['balance']))</b> د.ل
            </div>

            <div class="field"><span>المستفيد</span>
                <div class="seg">
                    <label><input type="radio" name="to" value="member" @checked($to === 'member')><span>عضو</span></label>
                    <label><input type="radio" name="to" value="other" @checked($to === 'other')><span>شخص آخر</span></label>
                </div>
            </div>

            <label class="field" data-when="to=member"><span>العضو المستفيد</span>
                <select class="input" name="beneficiary_user_id">
                    <option value="">اختر العضو</option>
                    @foreach ($members as $m)
                        <option value="{{ $m['id'] }}" @selected((string) old('beneficiary_user_id') === (string) $m['id'])>{{ $m['name'] }}</option>
                    @endforeach
                </select>
            </label>

            <label class="field" data-when="to=other"><span>اسم المستفيد</span>
                <input class="input" name="beneficiary" value="{{ old('beneficiary') }}" placeholder="اكتب اسم المستفيد">
            </label>

            <label class="field"><span>القيمة (د.ل)</span>
                <input class="input num" type="number" name="amount" id="expAmount" step="0.01" min="0.01" inputmode="decimal" value="{{ old('amount') }}" required>
            </label>
            <label class="field"><span>السبب</span>
                <textarea class="input" name="reason" required>{{ old('reason') }}</textarea>
            </label>
        </div>
        <footer>
            <button type="button" class="btn btn-ghost" data-close>إلغاء</button>
            <button type="submit" class="btn btn-primary">حفظ المصروف</button>
        </footer>
    </form>
</dialog>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('expenseForm');
    if (!form) return;
    const member = document.getElementById('expMember');
    const amount = document.getElementById('expAmount');
    const avail = document.getElementById('expAvailVal');
    const fundBal = parseFloat(document.getElementById('expAvail').dataset.fund) || 0;
    const fmt = (n) => (Math.round(n * 100) / 100).toLocaleString('en-US', { maximumFractionDigits: 2 });

    // إظهار/إخفاء الخانات حسب الاختيار، وجعل الظاهر منها إجبارياً
    const sync = () => {
        const val = (name) => (form.querySelector(`input[name="${name}"]:checked`) || {}).value;
        form.querySelectorAll('[data-when]').forEach((el) => {
            const [name, want] = el.dataset.when.split('=');
            const on = val(name) === want;
            el.hidden = !on;
            el.querySelectorAll('select, input').forEach((f) => { f.required = on; f.disabled = !on; });
        });

        // الحد الأعلى: رصيد الصندوق، أو الأقل بين رصيد الصندوق ورصيد العضو
        let max = fundBal;
        if (val('source') === 'member') {
            const opt = member.selectedOptions[0];
            max = opt && opt.value ? Math.min(fundBal, parseFloat(opt.dataset.balance) || 0) : 0;
        }
        max = Math.max(0, max);
        avail.textContent = fmt(max);
        amount.max = max;
    };

    form.addEventListener('change', sync);
    form.addEventListener('fill', sync);
    sync();

    // عند وجود أخطاء بعد الحفظ: إعادة فتح النافذة بالقيم السابقة
    @if ($errors->any() && old('reason') !== null)
        document.getElementById('expenseDialog').showModal();
    @endif
});
</script>
@endpush
