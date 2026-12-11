<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title data-i18n="notFound.title">الصفحة غير موجودة</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
    <link rel="icon" type="image/png" href="{{ asset('images/logo-icon.png') }}">
    <script src="{{ asset('js/admin/theme.js') }}"></script>
</head>

<body class="login">
    <header class="login__header">
        <a href="/" class="login__brand" aria-label="Hadanti">
            <img src="{{ asset('images/logo-icon.png') }}" alt="" class="login__logo">
            <div>
                <div class="login__name" data-i18n="login.brand"></div>
                <div class="login__sub" data-i18n="login.panelName"></div>
            </div>
        </a>
        <div class="login__tools">
            <button type="button" id="themeBtn" class="btn btn--ghost" aria-label="Theme">🌙</button>
            <button type="button" id="langBtn" class="btn btn--ghost" data-i18n="lang.switch">English</button>
        </div>
    </header>

    <main class="login__main">
        <div class="login__card notfound">
            <img src="{{ asset('images/logo-icon.png') }}" alt="Hadanti" class="login__hero-logo">
            <div class="notfound__code">404</div>
            <h1 class="login__title" data-i18n="notFound.title">الصفحة غير موجودة</h1>
            <p class="login__subtitle" data-i18n="notFound.text">الرابط الذي طلبته غير موجود أو تم نقله.</p>

            <a href="{{ url(request()->is('admin*') ? '/admin' : '/') }}" class="btn btn--block notfound__back"
                data-i18n="notFound.back">العودة للرئيسية</a>
        </div>
    </main>

    <footer class="login__footer">
        © {{ date('Y') }} <span data-i18n="login.footer"></span>
    </footer>

    <script src="{{ asset('js/admin/i18n.js') }}"></script>
</body>

</html>