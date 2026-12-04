<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title data-i18n="notFound.title">الصفحة غير موجودة</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
    <script src="{{ asset('js/admin/theme.js') }}"></script>
</head>

<body class="error-page">
    <main class="card error-page__box">
        <img src="{{ asset('images/logo.jpg') }}" alt="Hadanti" class="error-page__logo">
        <div class="error-page__code">404</div>
        <h1 data-i18n="notFound.title">الصفحة غير موجودة</h1>
        <p class="muted" data-i18n="notFound.text">الرابط الذي طلبته غير موجود أو تم نقله.</p>

        <div class="error-page__actions">
            <a href="{{ url(request()->is('admin*') ? '/admin' : '/') }}" class="btn" data-i18n="notFound.back">العودة
                للرئيسية</a>
            <button type="button" id="themeBtn" class="btn btn--ghost" aria-label="Theme">🌙</button>
            <button type="button" id="langBtn" class="btn btn--ghost" data-i18n="lang.switch">English</button>
        </div>
    </main>

    <script src="{{ asset('js/admin/i18n.js') }}"></script>
</body>

</html>