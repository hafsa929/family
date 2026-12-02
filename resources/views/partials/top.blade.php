<header class="top">
    @hasSection('back')
        <a class="icon-btn" href="@yield('back')" aria-label="رجوع" style="transform:scaleX(-1)">@include('partials.icon', ['name' => 'chevron'])</a>
    @endif
    <div class="ttl">
        <h1>@yield('title')</h1>
        @hasSection('subtitle')<p>@yield('subtitle')</p>@endif
    </div>
    <div class="actions">@yield('actions')</div>
</header>
