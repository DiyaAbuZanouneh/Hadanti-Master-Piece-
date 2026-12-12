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

<body class="admin account-area">
    <div class="main">
        <header class="topbar">
            <a href="/" class="topbar__brand" aria-label="Hadanti">
                <img src="{{ asset('images/logo-icon.png') }}" alt="">
                <span data-i18n="login.brand"></span>
            </a>
            <div class="topbar__user">
                <button type="button" id="themeBtn" class="btn btn--ghost" aria-label="Theme">🌙</button>
                <button type="button" id="langBtn" class="btn btn--ghost" data-i18n="lang.switch">EN</button>
                <div class="lp-bellwrap">
                    <button type="button" id="navBell" class="btn btn--ghost notif lp-bell" aria-label="Notifications"
                        aria-expanded="false" aria-controls="navNotif" hidden>
                        <span class="notif__count" id="navBellCount" hidden></span>
                    </button>
                    @include('partials.notif-panel')
                </div>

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
            @include('partials.account-boxes')

            @include('teacher.partials.tabs')

            @yield('content')
        </main>
    </div>

    <script src="{{ asset('js/admin/i18n.js') }}"></script>
    <script src="{{ asset('js/admin/api.js') }}"></script>
    <script src="{{ asset('js/admin/helpers.js') }}"></script>
    <script src="{{ asset('js/notif-menu.js') }}"></script>
    <script>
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
    // the list under the bell; this layout does the counting, so the menu does not poll
    initNotifMenu('teacher', localStorage.getItem('auth_token') || sessionStorage.getItem('auth_token'), { poll: false });

    let unread = null;

    async function refreshUnread() {
        const { ok, data } = await apiFetch('/teacher/notifications/unread-count');
        if (!ok) return;

        // something new arrived since the last check
        if (unread !== null && data.count > unread) flash('parent.flash.newNotification');

        unread = data.count;
        const badge = document.getElementById('navBellCount');
        badge.textContent = unread > 99 ? '99+' : unread;
        badge.hidden = !unread;
    }

    refreshUnread();
    setInterval(refreshUnread, 30000);
    </script>
    @stack('scripts')
</body>

</html>