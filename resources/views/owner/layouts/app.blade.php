<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title data-i18n="@yield('title_key')">@yield('title_key')</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='14' fill='%23ec774b'/%3E%3Ctext x='32' y='45' text-anchor='middle' font-family='Tahoma,Arial' font-size='40' font-weight='700' fill='white'%3E%D8%AF%3C/text%3E%3C/svg%3E">
    <script src="{{ asset('js/admin/theme.js') }}"></script>
</head>

<body class="admin">
    <div class="overlay" id="overlay"></div>
    <aside class="sidebar">
        <a href="/" class="sidebar__brand" aria-label="Dalil">
            <div>
                <div class="sidebar__name" data-i18n="login.brand"></div>
                <div class="sidebar__sub" data-i18n="owner.panel"></div>
            </div>
        </a>
        <nav class="sidebar__nav">
            <a href="/owner" class="sidebar__link {{ request()->is('owner') ? 'is-active' : '' }}"
                data-i18n="owner.nav.nursery">حضانتي</a>
            <a href="/owner/classrooms" class="sidebar__link {{ request()->is('owner/classrooms') ? 'is-active' : '' }}"
                data-i18n="owner.nav.classrooms">الصفوف</a>
            <a href="/owner/teachers" class="sidebar__link {{ request()->is('owner/teachers') ? 'is-active' : '' }}"
                data-i18n="owner.nav.teachers">المعلمات</a> <a href="/owner/bookings"
                class="sidebar__link {{ request()->is('owner/bookings') ? 'is-active' : '' }}"
                data-i18n="owner.nav.bookings">الحجوزات</a>
            <a href="/owner/reviews" class="sidebar__link {{ request()->is('owner/reviews') ? 'is-active' : '' }}"
                data-i18n="owner.nav.reviews">المراجعات</a> <a href="/owner/earnings"
                class="sidebar__link {{ request()->is('owner/earnings') ? 'is-active' : '' }}"
                data-i18n="owner.nav.earnings">الأرباح</a>
            <a href="/owner/notifications"
                class="sidebar__link {{ request()->is('owner/notifications') ? 'is-active' : '' }}">
                <span data-i18n="owner.nav.notifications">الإشعارات</span>
                <span class="badge badge--rejected" id="notifCount" style="display: none"></span>
            </a>
            <a href="/owner/support" class="sidebar__link {{ request()->is('owner/support') ? 'is-active' : '' }}"
                data-i18n="support.nav">الدعم</a>
            <a href="/owner/profile" class="sidebar__link {{ request()->is('owner/profile') ? 'is-active' : '' }}"
                data-i18n="owner.nav.profile">ملفي</a>
        </nav>
    </aside>

    <div class="main">
        <header class="topbar">
            <button type="button" id="menuBtn" class="menu-btn" aria-label="Menu">☰</button>
            <div class="topbar__heading">
                <h1 class="topbar__title" data-i18n="@yield('title_key')"></h1>
                <div class="crumbs">
                    <a href="/owner" data-i18n="owner.nav.nursery"></a>
                    <span>/</span>
                    <span data-i18n="@yield('title_key')"></span>
                </div>
            </div>
            <div class="topbar__user">
                <button type="button" id="themeBtn" class="btn btn--ghost" aria-label="Theme">🌙</button>
                <button type="button" id="langBtn" class="btn btn--ghost" data-i18n="lang.switch">EN</button>
                <a href="/owner/notifications" class="btn btn--ghost notif" aria-label="Notifications">
                    <span class="notif__count" id="notifCountTop" hidden></span>
                </a>

                <div class="usermenu">
                    <button type="button" id="userBtn" class="usermenu__toggle" aria-expanded="false"
                        aria-controls="userMenu">
                        <span class="avatar" id="adminAvatar">👤</span>
                        <span class="topbar__who">
                            <span id="adminName"></span>
                            <small data-i18n="role.owner"></small>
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
                        <a href="/owner/profile" class="usermenu__item">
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

    requireRole('owner');

    const notifCount = document.getElementById('notifCount');
    let unread = null;

    async function refreshUnread() {
        const {
            ok,
            data
        } = await apiFetch('/owner/notifications/unread-count');
        if (!ok) return;

        // something new arrived since the last check
        if (unread !== null && data.count > unread) flash('parent.flash.newNotification');

        unread = data.count;
        notifCount.textContent = unread;
        notifCount.style.display = unread ? '' : 'none';
        const topCount = document.getElementById('notifCountTop');
        topCount.textContent = unread > 99 ? '99+' : unread;
        topCount.hidden = !unread;
    }

    refreshUnread();
    setInterval(refreshUnread, 30000);
    </script>
    @stack('scripts')
</body>

</html>