<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#f4f6fa">
    <title>تسجيل الدخول · صندوق التكافل العائلي</title>
    @include('partials.head')
</head>
<body>
<div class="auth">
    <div class="auth-card">
        <div class="auth-photo">
            @if ($photo)<img src="{{ $photo }}" alt="">@endif
        </div>

        <div class="auth-panel">
            <div class="auth-logo">@include('partials.icon', ['name' => 'coins'])</div>
            <h1>صندوق التكافل العائلي</h1>
            <p class="lead">سجّل دخولك لمتابعة الاشتراكات والمصروفات</p>

            @if (session('error'))
                <div class="flash bad">{{ session('error') }}</div>
            @endif
            @if ($errors->any())
                <div class="flash bad">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('login.authenticate') }}" class="form-grid">
                @csrf
                <label class="field">
                    <span>رقم الهاتف</span>
                    <div class="input-icon">
                        @include('partials.icon', ['name' => 'phone'])
                        <input class="input num" type="tel" name="phone" value="{{ old('phone') }}" inputmode="numeric" autocomplete="username" placeholder="09xxxxxxxx" required autofocus>
                    </div>
                </label>
                <label class="field">
                    <span>كلمة المرور</span>
                    <input class="input" type="password" name="password" autocomplete="current-password" required>
                </label>
                <label class="check"><input type="checkbox" name="remember" value="1"> تذكرني على هذا الجهاز</label>
                <button class="btn btn-primary btn-block" type="submit">دخول</button>
            </form>
        </div>
    </div>
</div>
</body>
</html>
