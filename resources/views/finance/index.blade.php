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
                <a class="btn btn-ghost btn-sm" href="{{ route('expenses.print') }}" target="_blank">@include('partials.icon', ['name' => 'printer']) طباعة</a>
            </div>
            @if ($expenses->isEmpty())
                <div class="empty">لا توجد مصروفات</div>
            @else
                <ul class="list">
                    @foreach ($expenses as $x)
                        <li class="item">
                            <div class="body">
                                <div class="title">{{ $x->reason }}</div>
                                <div class="sub">المستفيد: {{ $x->beneficiary ?: '—' }} · {{ $x->date?->format('Y-m-d') }}</div>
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
<dialog class="sheet" id="expenseDialog">
    <form method="POST" action="{{ route('expenses.store') }}">
        @csrf
        <div class="grab"></div>
        <header><h3>مصروف جديد</h3><button type="button" class="icon-btn sm" data-close>@include('partials.icon', ['name' => 'x'])</button></header>
        <div class="sbody">
            <div class="note">الرصيد المتاح: <b class="num">@money($fund['balance'])</b> د.ل</div>
            <label class="field"><span>المبلغ (د.ل)</span>
                <input class="input num" type="number" name="amount" step="0.01" min="0.01" max="{{ max(0, $fund['balance']) }}" inputmode="decimal" value="{{ old('amount') }}" required>
            </label>
            <label class="field"><span>السبب</span>
                <textarea class="input" name="reason" required>{{ old('reason') }}</textarea>
            </label>
            <label class="field"><span>المستفيد</span>
                <input class="input" name="beneficiary" list="membersList" value="{{ old('beneficiary') }}" placeholder="اختر عضواً أو اكتب اسماً">
                <datalist id="membersList">
                    @foreach ($members as $name)<option value="{{ $name }}">@endforeach
                </datalist>
            </label>
        </div>
        <footer>
            <button type="button" class="btn btn-ghost" data-close>إلغاء</button>
            <button type="submit" class="btn btn-primary">حفظ المصروف</button>
        </footer>
    </form>
</dialog>
@endpush
