<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#1f3a5f">
    <title>@yield('title') · صندوق التكافل العائلي</title>
    @include('partials.head')
</head>
@php
    $nav = [
        ['dashboard', 'الرئيسية', 'home', '--c-home'],
        ['members', 'الأعضاء', 'users', '--c-members'],
        ['contributions', 'الاشتراكات', 'calendar', '--c-contrib'],
        ['finance', 'المالية', 'wallet', '--c-finance'],
    ];
    $isOn = fn ($r) => request()->routeIs($r) || request()->routeIs($r.'.*');
@endphp
<body class="s-{{ collect($nav)->first(fn ($n) => $isOn($n[0]))[0] ?? 'dashboard' }} {{ View::hasSection('band') ? 'has-band' : '' }}">

@hasSection('band')
    <header class="band"><div class="band-in">@yield('band')</div></header>
@else
    @include('partials.top')
@endif

<main class="content">
    @if (session('success'))
        <div class="flash ok">@include('partials.icon', ['name' => 'check']) {{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="flash bad">{{ session('error') }}</div>
    @endif
    @if ($errors->any())
        <div class="flash bad"><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    @yield('content')
</main>

{{-- القائمة: زر عائم تتفتح عنه الأقسام --}}
<div class="bloom" id="bloom" aria-hidden="true">
    <div class="bloom-head">
        <b>صندوق التكافل العائلي</b>
        <span>إلى أين تريد الذهاب؟</span>
    </div>
    <nav class="petals" aria-label="الأقسام">
        @foreach ($nav as $i => [$route, $label, $icon, $color])
            <a href="{{ route($route) }}" class="petal {{ $isOn($route) ? 'on' : '' }}" style="--i: {{ $i }}" @if ($isOn($route)) aria-current="page" @endif>
                <span class="medal">@include('partials.icon', ['name' => $icon])</span>
                <span class="lbl">{{ $label }}</span>
            </a>
        @endforeach
    </nav>
    <form method="POST" action="{{ route('logout') }}" class="bloom-foot">
        @csrf
        <button type="submit">@include('partials.icon', ['name' => 'logout']) تسجيل الخروج</button>
    </form>
</div>

<button class="fab" id="fab" type="button" aria-controls="bloom" aria-expanded="false" aria-label="القائمة">
    <span class="fab-icon now">@include('partials.icon', ['name' => 'grid'])</span>
    <span class="fab-icon close">@include('partials.icon', ['name' => 'x'])</span>
</button>

@stack('dialogs')
<script src="{{ asset('js/app.js') }}?v=18" defer></script>
@stack('scripts')
</body>
</html>
