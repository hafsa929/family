@extends('layouts.app')

@php
    $total = $beads->count();
    $paidCount = $beads->where('status', 'paid')->count();
    $pct = $monthExpected > 0 ? min(100, round($monthPaid / $monthExpected * 100)) : 0;
    $late = $beads->where('status', '!=', 'paid')->values();
    $last = $recent->first();
@endphp

@section('title', 'صندوق التكافل العائلي')
@section('subtitle', \App\Support\Format::now()->translatedFormat('l j F Y'))
@section('actions')
    <span class="logo-dot">@include('partials.icon', ['name' => 'coins'])</span>
@endsection

@section('content')
<div class="stack">
    <section class="bank">
        <div class="bank-top">
            <span>رصيد الصندوق</span>
            <span>@month($month)</span>
        </div>
        <div class="bank-amount num">@money($fund['balance'])<small>د.ل</small></div>
        <div class="bank-meta">
            <div><span>الدخل</span><b class="num">@money($fund['revenues'])</b></div>
            <div><span>المصروف</span><b class="num">@money($fund['expenses'])</b></div>
            <div><span>التحصيل</span><b class="num">{{ $pct }}%</b></div>
        </div>
    </section>

    <nav class="quick" aria-label="إجراءات سريعة">
        <a href="{{ route('contributions', ['month' => $month, 'status' => 'unpaid']) }}"><span>@include('partials.icon', ['name' => 'plus'])</span>دفعة</a>
        <a href="{{ route('members', ['open' => 'memberDialog']) }}"><span>@include('partials.icon', ['name' => 'users'])</span>عضو</a>
        <a href="{{ route('finance', ['open' => 'expenseDialog']) }}"><span>@include('partials.icon', ['name' => 'wallet'])</span>مصروف</a>
        <a href="{{ route('contributions', ['open' => 'reportDialog']) }}"><span>@include('partials.icon', ['name' => 'printer'])</span>تقرير</a>
    </nav>

    @if ($album->isNotEmpty())
        @php $n = $album->count(); @endphp
        <section class="card gallery" aria-label="ألبوم العائلة">
            <div class="mosaic">
                @foreach ($album->take(9) as $i => $src)
                    <button type="button" data-gallery="{{ $i }}" class="{{ $i === 0 ? 'm-hero' : '' }} {{ $i >= 5 ? 'm-wide' : '' }}" aria-label="عرض الصورة {{ $i + 1 }}">
                        <img src="{{ $src }}" alt="" loading="{{ $i < 5 ? 'eager' : 'lazy' }}">
                        @if ($i === 0)
                            <span class="m-cap"><b>ألبوم العائلة</b><span class="m-count num">{{ $n }} صور</span></span>
                        @endif
                        @if ($i === 4 && $n > 5)<span class="m-more m-more-sm num">+{{ $n - 5 }}</span>@endif
                        @if ($i === 8 && $n > 9)<span class="m-more num">+{{ $n - 9 }}</span>@endif
                    </button>
                @endforeach
            </div>
        </section>
    @endif

    <section class="card">
        <div class="card-head">
            <h2>بانتظار السداد · @month($month)</h2>
            @if ($total > 0)
                <span class="muted small">سدّد {{ $paidCount }} من {{ $total }}</span>
            @endif
        </div>

        @if ($total === 0)
            <div class="empty">
                لم تُنشأ اشتراكات هذا الشهر بعد.<br><br>
                <a class="btn btn-primary" href="{{ route('contributions') }}">إنشاء اشتراكات هذا الشهر</a>
            </div>
        @elseif ($late->isEmpty())
            <div class="empty">الجميع سدّد هذا الشهر ✓</div>
        @else
            <ul class="list">
                @foreach ($late->take(8) as $b)
                    <li class="item">
                        <a href="{{ route('members.statement', $b->user_id) }}" class="avatar">{{ mb_substr(trim(preg_replace('/^(عبد\s*)?(ال)?/u', '', trim($b->user->name ?? ''))), 0, 1) }}</a>
                        <a href="{{ route('members.statement', $b->user_id) }}" class="body">
                            <div class="title">{{ $b->user->name ?? '—' }}</div>
                            <div class="sub"><span class="badge b-{{ $b->status }}">{{ \App\Support\Format::status($b->status) }}</span></div>
                        </a>
                        <div class="end">
                            <div class="due-amount num">@money($b->remaining)</div>
                            <div class="sub">د.ل</div>
                        </div>
                    </li>
                @endforeach
            </ul>
            @if ($late->count() > 8)
                <a class="card-head link" style="border:0;border-top:1px solid var(--line);justify-content:center" href="{{ route('contributions', ['month' => $month, 'status' => 'unpaid']) }}">
                    عرض الكل ({{ $late->count() }})
                </a>
            @endif
        @endif
    </section>

    @if ($loans->isNotEmpty())
        @php $lateLoans = $loans->filter(fn ($l) => $l->isOverdue()); @endphp
        <section class="card">
            <div class="card-head">
                <div>
                    <h2>السلف القائمة</h2>
                    <div class="muted small">عند الأعضاء <b class="num">@money($loans->sum(fn ($l) => $l->remaining()))</b> د.ل@if ($lateLoans->isNotEmpty()) · <span style="color:var(--bad)">متأخرة <b class="num">{{ $lateLoans->count() }}</b></span>@endif</div>
                </div>
                <a class="link small" href="{{ route('finance') }}">إدارة السلف</a>
            </div>
            <ul class="list">
                @foreach ($loans->sortByDesc(fn ($l) => $l->overdue())->take(5) as $l)
                    <li class="item">
                        <a href="{{ route('members.statement', $l->user_id) }}" class="avatar">{{ mb_substr(trim(preg_replace('/^(عبد\s*)?(ال)?/u', '', trim($l->user->name ?? ''))), 0, 1) }}</a>
                        <a href="{{ route('members.statement', $l->user_id) }}" class="body">
                            <div class="title">{{ $l->user->name ?? '—' }}</div>
                            <div class="sub"><span class="badge b-{{ $l->statusKey() }}">{{ $l->statusLabel() }}</span>
                                @if ($l->isOverdue()) متأخر <span class="num">@money($l->overdue())</span> د.ل @endif
                            </div>
                        </a>
                        <div class="end">
                            <div class="due-amount num">@money($l->remaining())</div>
                            <div class="sub">د.ل متبقي</div>
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <section class="card">
        <div class="card-head">
            <div>
                <h2>آخر الحركات</h2>
                <div class="muted small">إجمالي المعاملات <b class="num">{{ $totalTransactions }}</b> · اليوم <b class="num">{{ $transactionsToday }}</b></div>
            </div>
            <a href="{{ route('finance') }}" class="link">عرض الكل</a>
        </div>
        @include('finance._transactions', ['transactions' => $recent])
    </section>

</div>
@endsection

@push('dialogs')
<dialog class="lightbox" id="lightbox" data-photos="{{ json_encode($album->values()) }}">
    <img alt="">
    <button type="button" class="icon-btn lb-close" data-close aria-label="إغلاق">@include('partials.icon', ['name' => 'x'])</button>
    <div class="lb-nav">
        <button type="button" class="icon-btn" data-lb="1" aria-label="الصورة التالية" style="transform:scaleX(-1)">@include('partials.icon', ['name' => 'chevron'])</button>
        <span data-lb-count></span>
        <button type="button" class="icon-btn" data-lb="-1" aria-label="الصورة السابقة">@include('partials.icon', ['name' => 'chevron'])</button>
    </div>
</dialog>
@endpush
