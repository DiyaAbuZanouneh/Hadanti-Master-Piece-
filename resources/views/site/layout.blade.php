<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title data-i18n="@yield('title_key')">@yield('title_key')</title>
    <link rel="stylesheet" href="{{ asset('css/landing.css') }}">
    <link rel="stylesheet" href="{{ asset('css/landing-motion.css') }}">
    <link rel="icon" type="image/png" href="{{ asset('images/logo-icon.png') }}">
    <script src="{{ asset('js/admin/theme.js') }}"></script>
</head>

<body class="landing">
    @include('site.partials.nav')

    <main>
        <section class="lp-pagehead">
            <div class="lp-wrap">
                <h1 data-i18n="@yield('title_key')"></h1>
                <p data-i18n="@yield('subtitle_key')"></p>
            </div>
        </section>

        @yield('content')
    </main>

    <footer class="lp-footer">
        <div class="lp-wrap">
            © {{ date('Y') }} <span data-i18n="login.footer"></span>
        </div>
    </footer>

    <script src="{{ asset('js/admin/i18n.js') }}"></script>
    <script src="{{ asset('js/site-nav.js') }}"></script>
    <script>
    // Same helpers on every public page
    const SITE_API = '/api/site';

    async function siteFetch(path, options = {}) {
        const res = await fetch(SITE_API + path, {
            ...options,
            headers: {
                'Accept': 'application/json',
                'Accept-Language': getLang(),
                ...(options.body ? { 'Content-Type': 'application/json' } : {}),
            },
        });
        const data = await res.json().catch(() => ({}));
        return { ok: res.ok, status: res.status, data };
    }

    function fill(key, values) {
        return Object.entries(values).reduce((text, [name, value]) => text.replace('{' + name + '}', value), t(key));
    }

    function money(value) {
        return Number(value).toLocaleString(getLang() === 'ar' ? 'ar-JO' : 'en-US', { maximumFractionDigits: 3 });
    }

    function mk(tag, className, text) {
        const node = document.createElement(tag);
        if (className) node.className = className;
        if (text !== undefined) node.textContent = text;
        return node;
    }

    function pictureUrl(path) {
        if (!path) return null;
        return /^https?:\/\//.test(path) ? path : '/storage/' + encodeURI(path);
    }
    </script>
    @stack('scripts')
</body>

</html>
