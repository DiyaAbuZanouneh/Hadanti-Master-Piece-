<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title data-i18n="notFound.title">الصفحة غير موجودة</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='14' fill='%23ec774b'/%3E%3Ctext x='32' y='45' text-anchor='middle' font-family='Tahoma,Arial' font-size='40' font-weight='700' fill='white'%3E%D8%AF%3C/text%3E%3C/svg%3E">
    <script src="{{ asset('js/admin/theme.js') }}"></script>
</head>

<body class="login">
    <header class="login__header">
        <a href="/" class="login__brand" aria-label="Dalil">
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