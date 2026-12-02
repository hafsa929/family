{{-- قالب المستند الرسمي (A4) للطباعة والحفظ PDF --}}
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('doc_title') · صندوق التكافل العائلي</title>
    @include('partials.head')
</head>
<body class="paper-body">

<div class="paper-bar no-print">
    @auth
        <a class="btn btn-ghost btn-sm" href="javascript:history.length > 1 ? history.back() : window.close()">رجوع</a>
    @endauth
    <span class="paper-hint">للحفظ PDF: اضغط «طباعة» ثم اختر «حفظ كـ PDF»</span>
    <button class="btn btn-primary btn-sm" type="button" onclick="window.print()">@include('partials.icon', ['name' => 'printer']) طباعة / PDF</button>
</div>

<main class="paper">
    <header class="letterhead">
        <div class="lh-brand">
            <span class="lh-logo">@include('partials.icon', ['name' => 'coins'])</span>
            <div>
                <b>صندوق التكافل العائلي</b>
                <span>نظام إدارة الاشتراكات والمصروفات</span>
            </div>
        </div>
        <dl class="lh-meta">
            <div><dt>رقم المستند</dt><dd class="num" dir="ltr">@yield('doc_no')</dd></div>
            <div><dt>تاريخ الإصدار</dt><dd class="num" dir="ltr">{{ \App\Support\Format::now()->format('Y-m-d') }}</dd></div>
        </dl>
    </header>

    <div class="doc-title-row">
        <h1>@yield('doc_title')</h1>
        <span class="doc-badge">مستند مالي رسمي</span>
    </div>
    @hasSection('doc_sub')<p class="doc-sub">@yield('doc_sub')</p>@endif

    @yield('doc')

    <section class="signs">
        <div><span>توقيع أمين الصندوق</span><i></i></div>
        <div><span>الختم</span><i class="stamp"></i></div>
    </section>

    <footer class="doc-legal">
        @yield('doc_note', 'هذا المستند صادر من نظام صندوق التكافل العائلي ويحتوي على البيانات المالية المسجلة حتى تاريخ إصداره.')
    </footer>
</main>

@if (! empty($autoPrint))
    <script>window.addEventListener('load', () => setTimeout(() => window.print(), 400));</script>
@endif
</body>
</html>
