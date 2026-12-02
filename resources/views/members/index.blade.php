@extends('layouts.app')

@section('title', 'الأعضاء')
@section('subtitle', $members->count().' عضو · '.$members->where('status', 'active')->count().' نشط')

@section('actions')
    <button class="btn btn-primary" data-open="memberDialog"
            data-fill="{{ json_encode(['action' => route('members.store'), 'title' => 'عضو جديد', 'method' => 'POST', 'name' => '', 'phone' => '', 'status' => 'active', 'account_number' => '', 'bank_name' => '', 'iban' => '']) }}">
        @include('partials.icon', ['name' => 'plus'])<span class="hide-mobile">إضافة عضو</span>
    </button>
@endsection

@section('content')
<div class="stack">
    <div class="input-icon">
        @include('partials.icon', ['name' => 'search'])
        <input class="input" type="search" placeholder="ابحث بالاسم أو الهاتف" data-filter="#members">
    </div>

    <section class="card">
        @if ($members->isEmpty())
            <div class="empty">لا يوجد أعضاء بعد</div>
        @else
            <ul class="list" id="members">
                @foreach ($members as $m)
                    @php $due = max(0, ($m->expected_total ?? 0) - ($m->paid_total ?? 0)); @endphp
                    <li class="item member-item" data-search="{{ $m->name }} {{ $m->phone }}">
                        <a href="{{ route('members.statement', $m) }}" class="avatar">{{ mb_substr(trim(preg_replace('/^(عبد\s*)?(ال)?/u', '', trim($m->name))), 0, 1) }}</a>
                        <a href="{{ route('members.statement', $m) }}" class="body">
                            <div class="title">{{ $m->name }}</div>
                            <div class="sub num">
                                {{ $m->phone }} · أُضيف <span dir="ltr">{{ \App\Support\Format::local($m->created_at)?->format('Y-m-d') }}</span>
                                @if ($m->status !== 'active') · <span style="color:var(--bad)">متوقف</span>@endif
                            </div>
                            @if ($m->account_number || $m->iban)
                                <div class="sub num" dir="auto">
                                    @if ($m->account_number)حساب: {{ $m->account_number }}@endif
                                    @if ($m->account_number && $m->iban) · @endif
                                    @if ($m->iban)IBAN: <span dir="ltr">{{ $m->iban }}</span>@endif
                                </div>
                            @endif
                        </a>
                        <div class="end" style="margin-inline-end:4px">
                            @if ($due > 0)
                                <div class="amount minus num">@money($due)</div>
                                <div class="sub">متبقي</div>
                            @else
                                <span class="badge b-paid">مسدد</span>
                            @endif
                        </div>
                        <div class="row member-acts" style="gap:6px">
                            <a class="icon-btn sm" href="{{ route('members.statement', $m) }}" aria-label="كشف الحساب" data-tip="كشف الحساب">@include('partials.icon', ['name' => 'file'])</a>
                            <button type="button" class="icon-btn sm" aria-label="مشاركة الكشف" data-tip="مشاركة الكشف"
                                    data-share="{{ \App\Http\Controllers\UserController::shareLink($m) }}"
                                    data-text="{{ "السلام عليكم،\n\nهذا كشف حساب العضو: ".$m->name."\n\nيمكنك الاطلاع على الكشف من خلال الرابط التالي:" }}">
                                @include('partials.icon', ['name' => 'share'])
                            </button>
                            @php
                                $editFill = [
                                    'action' => route('members.update', $m), 'title' => 'تعديل بيانات العضو', 'method' => 'PUT',
                                    'name' => $m->name, 'phone' => $m->phone, 'status' => $m->status,
                                    'account_number' => (string) $m->account_number, 'bank_name' => (string) $m->bank_name, 'iban' => (string) $m->iban,
                                ];
                            @endphp
                            <button type="button" class="icon-btn sm" aria-label="تعديل البيانات" data-tip="تعديل البيانات" data-open="memberDialog" data-fill="{{ json_encode($editFill) }}">
                                @include('partials.icon', ['name' => 'edit'])
                            </button>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</div>
@endsection

@push('dialogs')
<dialog class="sheet" id="memberDialog">
    <form method="POST" action="{{ route('members.store') }}">
        @csrf
        <input type="hidden" name="_method" value="POST" data-value="method">
        <div class="grab"></div>
        <header><h3 data-text="title">عضو جديد</h3><button type="button" class="icon-btn sm" data-close>@include('partials.icon', ['name' => 'x'])</button></header>
        <div class="sbody form-grid two">
            <label class="field full"><span>الاسم الكامل</span>
                <input class="input" name="name" data-value="name" required maxlength="255">
            </label>
            <label class="field"><span>رقم الهاتف</span>
                <input class="input num" name="phone" data-value="phone" inputmode="numeric" pattern="\d{10}" maxlength="10" placeholder="09xxxxxxxx" required>
            </label>
            <div class="field"><span>الحالة</span>
                <select class="input" name="status" data-value="status">
                    <option value="active">نشط</option>
                    <option value="inactive">غير نشط</option>
                </select>
            </div>
            <label class="field"><span>المصرف</span>
                <input class="input" name="bank_name" data-value="bank_name">
            </label>
            <label class="field"><span>رقم الحساب</span>
                <input class="input num" name="account_number" data-value="account_number" inputmode="numeric">
            </label>
            <label class="field full"><span>IBAN</span>
                <input class="input num" name="iban" data-value="iban" dir="ltr" style="text-align:right">
            </label>
        </div>
        <footer>
            <button type="button" class="btn btn-ghost" data-close>إلغاء</button>
            <button type="submit" class="btn btn-primary">حفظ</button>
        </footer>
    </form>
</dialog>
@endpush
