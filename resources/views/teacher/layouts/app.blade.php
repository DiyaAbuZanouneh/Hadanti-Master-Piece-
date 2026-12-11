<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title data-i18n="@yield('title_key')">@yield('title_key')</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
    <link rel="icon" type="image/png" href="{{ asset('images/logo-icon.png') }}">
    <script src="{{ asset('js/admin/theme.js') }}"></script>
</head>

<body class="admin">
    <div class="overlay" id="overlay"></div>
    <aside class="sidebar">
        <a href="/" class="sidebar__brand" aria-label="Hadanti">
            <img src="{{ asset('images/logo-icon.png') }}" alt="" class="sidebar__logo">
            <div>
                <div class="sidebar__name" data-i18n="login.brand"></div>
                <div class="sidebar__sub" data-i18n="teacher.panel"></div>
            </div>
        </a>
        <nav class="sidebar__nav">
            <a href="/teacher" class="sidebar__link {{ request()->is('teacher') ? 'is-active' : '' }}"
                data-i18n="teacher.nav.today">صفي اليوم</a>
            <a href="/teacher/profile" class="sidebar__link {{ request()->is('teacher/profile') ? 'is-active' : '' }}"
                data-i18n="teacher.nav.profile">ملفي</a>
            <a href="/teacher/report" class="sidebar__link {{ request()->is('teacher/report') ? 'is-active' : '' }}"
                data-i18n="teacher.nav.report">تقرير اليوم</a>
            <a href="/teacher/activities" class="sidebar__link {{ request()->is('teacher/activities') ? 'is-active' : '' }}"
                data-i18n="teacher.nav.activities">الأنشطة</a>
            <a href="/teacher/support" class="sidebar__link {{ request()->is('teacher/support') ? 'is-active' : '' }}"
                data-i18n="support.nav">الدعم</a>
        </nav>
    </aside>

    <div class="main">
        <header class="topbar">
            <button type="button" id="menuBtn" class="menu-btn" aria-label="Menu">☰</button>
            <div class="topbar__heading">
                <h1 class="topbar__title" data-i18n="@yield('title_key')"></h1>
            </div>
            <div class="topbar__user">
                <button type="button" id="themeBtn" class="btn btn--ghost" aria-label="Theme">🌙</button>
                <button type="button" id="langBtn" class="btn btn--ghost" data-i18n="lang.switch">EN</button>

                <div class="usermenu">
                    <button type="button" id="userBtn" class="usermenu__toggle" aria-expanded="false"
                        aria-controls="userMenu">
                        <span class="avatar" id="adminAvatar">👤</span>
                        <span class="topbar__who">
                            <span id="adminName"></span>
                            <small data-i18n="role.teacher"></small>
                        </span>
                        <svg class="usermenu__chevron" viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M6 9l6 6 6-6" />
                        </svg>
                    </button>

                    <div class="usermenu__list" id="userMenu" hidden>
                        <div class="usermenu__head">
                            <strong id="adminMenuName"></strong>
                            <small id="adminEmail"></small>
                        </div>
                        <button type="button" id="logoutBtn" class="usermenu__item usermenu__item--danger">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4M16 17l5-5-5-5M21 12H9" />
                            </svg>
                            <span data-i18n="topbar.logout"></span>
                        </button>
                    </div>
                </div>
            </div>
        </header>

        <main class="content">
            @yield('content')
        </main>
    </div>

    <script src="{{ asset('js/admin/i18n.js') }}"></script>
    <script src="{{ asset('js/admin/api.js') }}"></script>
    <script src="{{ asset('js/admin/helpers.js') }}"></script>
    <script>
    const body = document.body;
    document.getElementById('menuBtn').addEventListener('click', () => body.classList.toggle('menu-open'));
    document.getElementById('overlay').addEventListener('click', () => body.classList.remove('menu-open'));
    document.getElementById('logoutBtn').addEventListener('click', logout);

    const userBtn = document.getElementById('userBtn');
    const userMenu = document.getElementById('userMenu');

    function setUserMenu(open) {
        userMenu.hidden = !open;
        userBtn.setAttribute('aria-expanded', open);
    }

    userBtn.addEventListener('click', () => setUserMenu(userMenu.hidden));

    document.addEventListener('click', (e) => {
        if (!e.target.closest('.usermenu')) setUserMenu(false);
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !userMenu.hidden) {
            setUserMenu(false);
            userBtn.focus();
        }
    });

    requireRole('teacher');
    </script>
    @stack('scripts')
</body>

</html>