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
                <div class="sidebar__sub" data-i18n="parent.panel"></div>
            </div>
        </a>
        <nav class="sidebar__nav">
            <a href="/parent/workplace" class="sidebar__link {{ request()->is('parent/workplace') ? 'is-active' : '' }}"
                data-i18n="parent.nav.workplace">موقع عملي</a>
            <a href="/parent/children" class="sidebar__link {{ request()->is('parent/children') ? 'is-active' : '' }}"
                data-i18n="parent.nav.children">أطفالي</a>
            <a href="/parent/nurseries" class="sidebar__link {{ request()->is('parent/nurseries') ? 'is-active' : '' }}"
                data-i18n="parent.nav.search">البحث عن حضانة</a>
            <a href="/parent/bookings" class="sidebar__link {{ request()->is('parent/bookings') ? 'is-active' : '' }}"
                data-i18n="parent.nav.bookings">حجوزاتي</a>
            <a href="/parent/report" class="sidebar__link {{ request()->is('parent/report') ? 'is-active' : '' }}"
                data-i18n="parent.nav.report">تقرير طفلي</a>
            <a href="/parent/notifications"
                class="sidebar__link {{ request()->is('parent/notifications') ? 'is-active' : '' }}">
                <span data-i18n="parent.nav.notifications">الإشعارات</span>
                <span class="badge badge--rejected" id="notifCount" style="display: none"></span>
            </a>
            <a href="/parent/payments" class="sidebar__link {{ request()->is('parent/payments*') ? 'is-active' : '' }}"
                data-i18n="parent.nav.payments">مدفوعاتي</a>
            <a href="/parent/tickets" class="sidebar__link {{ request()->is('parent/tickets') ? 'is-active' : '' }}"
                data-i18n="parent.nav.tickets">الشكاوى والإلغاء</a>
            <a href="/parent/profile" class="sidebar__link {{ request()->is('parent/profile') ? 'is-active' : '' }}"
                data-i18n="parent.nav.profile">ملفي</a>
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
                            <small data-i18n="role.parent"></small>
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
                        <a href="/parent/profile" class="usermenu__item">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2M12 11a4 4 0 100-8 4 4 0 000 8z" />
                            </svg>
                            <span data-i18n="profile.title"></span>
                        </a>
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

    requireRole('parent');

    const notifCount = document.getElementById('notifCount');
    let unread = null;

    async function refreshUnread() {
        const {
            ok,
            data
        } = await apiFetch('/parent/notifications/unread-count');
        if (!ok) return;

        // something new arrived since the last check
        if (unread !== null && data.count > unread) flash('parent.flash.newNotification');

        unread = data.count;
        notifCount.textContent = unread;
        notifCount.style.display = unread ? '' : 'none';
    }

    refreshUnread();
    setInterval(refreshUnread, 30000);
    </script>
    @stack('scripts')
</body>

</html>