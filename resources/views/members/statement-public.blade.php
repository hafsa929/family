<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex">
    <title>كشف حساب {{ $member->name }}</title>
    @include('partials.head')
</head>
<body>
<div class="public">
    <div class="row between" style="margin-bottom:16px">
        <div>
            <h1 style="font-size:20px">كشف حساب</h1>
            <div class="muted small">صندوق التكافل العائلي · {{ \App\Support\Format::now()->format('Y/m/d') }}</div>
        </div>
        <button class="btn btn-ghost btn-sm no-print" onclick="window.print()">@include('partials.icon', ['name' => 'printer']) طباعة</button>
    </div>
    @include('members._statement')
</div>
</body>
</html>
