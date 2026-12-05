@extends('layouts.app')

@section('title', 'المالية')
@section('subtitle', 'لوحة الحسابات المالية: المصروفات والمعاملات')

@section('actions')
    <button class="btn btn-ghost" data-open="loanDialog">
        @include('partials.icon', ['name' => 'wallet'])<span class="hide-mobile">سلفة</span>
    </button>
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
            @if ($fund['loans'] > 0)
                <div class="meta" style="margin-top:12px">
                    <div><span>سلف عند الأعضاء</span><b class="num">@money2($fund['loans']) د.ل</b></div>
                    <div><span>الإجمالي لو رجعت كل السلف</span><b class="num">@money2($fund['balance'] + $fund['loans']) د.ل</b></div>
                </div>
            @endif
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

    {{-- السلف القائمة --}}
    <section class="card">
        <div class="card-head">
            <div>
                <h2>السلف</h2>
                <div class="muted small">قائمة <b class="num">{{ $loans->count() }}</b> · مسددة <b class="num">{{ $settledCount }}</b></div>
            </div>
            <div class="row" style="gap:6px">
                <a class="icon-btn sm" href="{{ route('loans.print', ['print' => 1]) }}" target="_blank" aria-label="طباعة كشف السلف" data-tip="طباعة / PDF">@include('partials.icon', ['name' => 'printer'])</a>
                <button type="button" class="icon-btn sm" aria-label="مشاركة كشف السلف" data-tip="مشاركة الكشف"
                        data-share="{{ $shareLoans }}"
                        data-text="{{ "السلام عليكم،\n\nهذا كشف سلف صندوق التكافل العائلي.\n\nيمكنك الاطلاع على الكشف من خلال الرابط التالي:" }}">
                    @include('partials.icon', ['name' => 'share'])
                </button>
            </div>
        </div>
        @if ($loans->isEmpty())
            <div class="empty">لا توجد سلف قائمة</div>
        @else
            <ul class="list">
                @foreach ($loans as $l)
                    @php
                        $next = $l->nextDue();
                        $payFill = [
                            'action' => route('loans.pay', $l),
                            'name' => $l->user?->name,
                            'remaining' => \App\Support\Format::money2($l->remaining()),
                            'max' => $l->remaining(),
                            'suggest' => $next ? $next[1] : $l->remaining(),
                        ];
                    @endphp
                    <li class="item loan-item">
                        <a href="{{ route('members.statement', $l->user_id) }}" class="body">
                            <div class="title">{{ $l->user?->name ?? '—' }} <span class="badge b-{{ $l->statusKey() }}">{{ $l->statusLabel() }}</span></div>
                            <div class="sub">{{ $l->reason }}</div>
                            <div class="sub">
                                سدّد <b class="num">@money($l->paid())</b> من <b class="num">@money($l->amount)</b> د.ل
                                @if ($l->isOverdue())
                                    · <span style="color:var(--bad);font-weight:700">متأخر <span class="num">@money($l->overdue())</span> د.ل</span>
                                @elseif ($next)
                                    · القادم <span class="num">@money($next[1])</span> د.ل بتاريخ <span class="num" dir="ltr">{{ $next[0]->format('Y-m-d') }}</span>
                                @endif
                            </div>
                            <div class="bar" style="margin-top:6px"><i style="width: {{ $l->amount > 0 ? min(100, round($l->paid() / $l->amount * 100)) : 0 }}%"></i></div>
                        </a>
                        <div class="end">
                            <div class="due-amount num">@money($l->remaining())</div>
                            <div class="sub">د.ل متبقي</div>
                            <div class="row" style="gap:6px;margin-top:6px;justify-content:flex-end">
                                <button type="button" class="icon-btn sm" aria-label="تذكير {{ $l->user?->name }}" data-tip="تذكير واتساب"
                                        data-share="{{ \App\Http\Controllers\UserController::shareLink($l->user) }}"
                                        data-text="{{ $l->reminderText() }}">
                                    @include('partials.icon', ['name' => 'share'])
                                </button>
                                <button type="button" class="btn btn-primary btn-sm" data-open="loanPayDialog" data-fill="{{ json_encode($payFill) }}">تسديد</button>
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    <section class="card backup-card">
        <div class="backup-ico">@include('partials.icon', ['name' => 'down'])</div>
        <div class="body">
            <h2>نسخة احتياطية</h2>
            <p class="muted small"><b>تحميل النسخة</b>: ملف لاسترجاع كل بيانات الصندوق عند الحاجة، حمّله مرة كل شهر واحفظه في مكان آمن. <b>تصدير Excel</b>: نفس البيانات في جداول تفتحها وتراجعها في Excel. لا ترسل أياً منهما لأحد لأنهما يحتويان بيانات الأعضاء المصرفية.</p>
        </div>
        <div class="row" style="gap:8px;flex-wrap:wrap">
            <a class="btn btn-ghost" href="{{ route('export.excel') }}">@include('partials.icon', ['name' => 'file']) تصدير Excel</a>
            <a class="btn btn-primary" href="{{ route('backup') }}">@include('partials.icon', ['name' => 'down']) تحميل النسخة</a>
        </div>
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

@push('dialogs')
@php
    $lplan = old('plan', 'monthly');
    $busy = $loans->pluck('user_id')->all();
@endphp
<dialog class="sheet" id="loanDialog">
    <form method="POST" action="{{ route('loans.store') }}" id="loanForm">
        @csrf
        <div class="grab"></div>
        <header><h3>سلفة جديدة</h3><button type="button" class="icon-btn sm" data-close>@include('partials.icon', ['name' => 'x'])</button></header>
        <div class="sbody">
            <label class="field"><span>العضو</span>
                <select class="input" name="user_id" required>
                    <option value="">اختر العضو</option>
                    @foreach ($members as $m)
                        <option value="{{ $m['id'] }}" @selected((string) old('user_id') === (string) $m['id']) @disabled(in_array($m['id'], $busy))>
                            {{ $m['name'] }}{{ in_array($m['id'], $busy) ? ' (عنده سلفة قائمة)' : '' }}
                        </option>
                    @endforeach
                </select>
            </label>

            <label class="field"><span>مبلغ السلفة (د.ل)</span>
                <input class="input num" type="number" name="amount" id="loanAmount" step="0.01" min="1" max="{{ max(0, $fund['balance']) }}" inputmode="decimal" value="{{ old('amount') }}" required>
            </label>
            <div class="note">رصيد الصندوق المتاح: <b class="num">@money(max(0, $fund['balance']))</b> د.ل</div>

            <label class="field"><span>السبب</span>
                <textarea class="input" name="reason" required>{{ old('reason') }}</textarea>
            </label>

            <div class="field"><span>طريقة الإرجاع</span>
                <div class="seg">
                    <label><input type="radio" name="plan" value="monthly" @checked($lplan === 'monthly')><span>أقساط شهرية</span></label>
                    <label><input type="radio" name="plan" value="once" @checked($lplan === 'once')><span>دفعة واحدة</span></label>
                </div>
            </div>

            <label class="field" data-lwhen="monthly"><span>قيمة القسط الشهري (د.ل)</span>
                <input class="input num" type="number" name="installment" id="loanInst" step="0.01" min="1" inputmode="decimal" value="{{ old('installment') }}">
            </label>

            <label class="field"><span id="loanDateLabel">موعد أول قسط</span>
                <input class="input num" type="date" name="due_date" min="{{ \App\Support\Format::now()->toDateString() }}" value="{{ old('due_date') }}" required>
            </label>
            <div class="note" id="loanHint" hidden></div>

            <div class="field"><span>طريقة التسليم</span>
                <div class="seg">
                    <label><input type="radio" name="payment_method" value="cash" @checked(old('payment_method', 'cash') === 'cash')><span>كاش</span></label>
                    <label><input type="radio" name="payment_method" value="bank" @checked(old('payment_method') === 'bank')><span>تحويل مصرفي</span></label>
                </div>
            </div>
        </div>
        <footer>
            <button type="button" class="btn btn-ghost" data-close>إلغاء</button>
            <button type="submit" class="btn btn-primary">حفظ السلفة</button>
        </footer>
    </form>
</dialog>

<dialog class="sheet" id="loanPayDialog">
    <form method="POST" action="">
        @csrf
        <div class="grab"></div>
        <header><h3>تسديد سلفة</h3><button type="button" class="icon-btn sm" data-close>@include('partials.icon', ['name' => 'x'])</button></header>
        <div class="sbody">
            <div class="info">
                <div><span>العضو</span><b data-text="name"></b></div>
                <div><span>المتبقي من السلفة</span><b class="num"><span data-text="remaining"></span> د.ل</b></div>
            </div>
            <label class="field"><span>المبلغ المُرجع (د.ل)</span>
                <input class="input num" type="number" name="amount" step="0.01" min="0.01" inputmode="decimal" data-value="suggest" data-max="max" required>
            </label>
            <div class="field"><span>طريقة الدفع</span>
                <div class="seg">
                    <label><input type="radio" name="payment_method" value="cash" checked><span>كاش</span></label>
                    <label><input type="radio" name="payment_method" value="bank"><span>تحويل مصرفي</span></label>
                </div>
            </div>
        </div>
        <footer>
            <button type="button" class="btn btn-ghost" data-close>إلغاء</button>
            <button type="submit" class="btn btn-primary">تسجيل التسديد</button>
        </footer>
    </form>
</dialog>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('loanForm');
    if (!form) return;
    const amount = document.getElementById('loanAmount');
    const inst = document.getElementById('loanInst');
    const label = document.getElementById('loanDateLabel');
    const hint = document.getElementById('loanHint');

    // إظهار خانة القسط حسب طريقة الإرجاع، وحساب عدد الأقساط
    const sync = () => {
        const monthly = form.querySelector('input[name="plan"]:checked')?.value === 'monthly';
        form.querySelectorAll('[data-lwhen]').forEach((el) => {
            el.hidden = !monthly;
            el.querySelectorAll('input').forEach((f) => { f.required = monthly; f.disabled = !monthly; });
        });
        label.textContent = monthly ? 'موعد أول قسط' : 'آخر موعد للإرجاع';
        inst.max = amount.value || '';

        const a = parseFloat(amount.value), i = parseFloat(inst.value);
        if (monthly && a > 0 && i > 0) {
            const n = Math.ceil(a / i - 0.0001);
            hint.textContent = `تُرجع على ${n} ${n === 1 ? 'قسط' : (n <= 10 ? 'أقساط' : 'قسطاً')} شهرية` + (a % i ? ` (آخرها ${(a - (n - 1) * i).toFixed(2)} د.ل)` : '');
            hint.hidden = false;
        } else {
            hint.hidden = true;
        }
    };
    form.addEventListener('input', sync);
    form.addEventListener('change', sync);
    sync();

    @if ($errors->any() && old('plan') !== null)
        document.getElementById('loanDialog').showModal();
    @endif
});
</script>
@endpush
