<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title data-i18n="@yield('title_key')">@yield('title_key')</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('css/motion.css') }}">
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='14' fill='%23ec774b'/%3E%3Ctext x='32' y='45' text-anchor='middle' font-family='Tahoma,Arial' font-size='40' font-weight='700' fill='white'%3E%D8%BA%3C/text%3E%3C/svg%3E">
    <script src="{{ asset('js/admin/theme.js') }}"></script>
    <script>
    // after the first page of a visit, the sidebar and topbar do not play their entrance again
    try { if (sessionStorage.getItem('m-shell')) document.documentElement.classList.add('m-shell-seen'); } catch (e) {}
    </script>
</head>

<body class="admin">
    <div class="overlay" id="overlay"></div>
    <aside class="sidebar">
        <a href="/" class="sidebar__brand" aria-label="Ghiras">
            <div>
                <div class="sidebar__name" data-i18n="login.brand"></div>
                <div class="sidebar__sub" data-i18n="nav.panel"></div>
            </div>
        </a>
        <nav class="sidebar__nav">
            <a href="/admin" class="sidebar__link {{ request()->is('admin') ? 'is-active' : '' }}"
                data-i18n="nav.home">الرئيسية</a>
            <a href="/admin/nurseries" class="sidebar__link {{ request()->is('admin/nurseries*') ? 'is-active' : '' }}"
                data-i18n="nav.nurseries">الحضانات</a>
            <a href="/admin/users" class="sidebar__link {{ request()->is('admin/users*') ? 'is-active' : '' }}"
                data-i18n="nav.users">المستخدمون</a>
            <a href="/admin/tickets" class="sidebar__link {{ request()->is('admin/tickets*') ? 'is-active' : '' }}"
                data-i18n="nav.tickets">التذاكر</a>
            <a href="/admin/age-groups"
                class="sidebar__link {{ request()->is('admin/age-groups*') ? 'is-active' : '' }}"
                data-i18n="nav.ageGroups">الفئات العمرية</a>
            <a href="/admin/areas" class="sidebar__link {{ request()->is('admin/areas*') ? 'is-active' : '' }}"
                data-i18n="nav.areas">المناطق</a>
            <a href="/admin/bookings" class="sidebar__link {{ request()->is('admin/bookings*') ? 'is-active' : '' }}"
                data-i18n="nav.bookings">الحجوزات</a>
            <a href="/admin/payments" class="sidebar__link {{ request()->is('admin/payments*') ? 'is-active' : '' }}"
                data-i18n="nav.payments">المدفوعات</a>
            <a href="/admin/payment-methods"
                class="sidebar__link {{ request()->is('admin/payment-methods*') ? 'is-active' : '' }}"
                data-i18n="nav.paymentMethods">طرق الدفع</a>
            <a href="/admin/reviews" class="sidebar__link {{ request()->is('admin/reviews*') ? 'is-active' : '' }}"
                data-i18n="nav.reviews">التقييمات</a>
            <a href="/admin/commissions"
                class="sidebar__link {{ request()->is('admin/commissions*') ? 'is-active' : '' }}"
                data-i18n="nav.commissions">العمولة</a>
            <a href="/admin/cancellation-policy"
                class="sidebar__link {{ request()->is('admin/cancellation-policy*') ? 'is-active' : '' }}"
                data-i18n="nav.cancellation">سياسة الإلغاء</a>
            <a href="/admin/cancellation-requests"
                class="sidebar__link {{ request()->is('admin/cancellation-requests*') ? 'is-active' : '' }}"
                data-i18n="nav.cancelRequests">طلبات الإلغاء</a>
            <a href="/admin/profits" class="sidebar__link {{ request()->is('admin/profits*') ? 'is-active' : '' }}"
                data-i18n="nav.profits">الأرباح</a>
            <a href="/admin/faqs" class="sidebar__link {{ request()->is('admin/faqs*') ? 'is-active' : '' }}"
                data-i18n="nav.faqs">الأسئلة الشائعة</a>
            <a href="/admin/contact-messages"
                class="sidebar__link {{ request()->is('admin/contact-messages*') ? 'is-active' : '' }}"
                data-i18n="nav.contactMessages">رسائل التواصل</a>
            <a href="/admin/logs" class="sidebar__link {{ request()->is('admin/logs*') ? 'is-active' : '' }}"
                data-i18n="nav.logs">سجل العمليات</a>
        </nav>
    </aside>

    <div class="main">
        <header class="topbar">
            <button type="button" id="menuBtn" class="menu-btn" aria-label="Menu">☰</button>
            <div class="topbar__heading">
                <h1 class="topbar__title" data-i18n="@yield('title_key')"></h1>
                @unless (request()->is('admin'))
                    <div class="crumbs">
                        <a href="/admin" data-i18n="nav.home"></a>
                        <span>/</span>
                        <span data-i18n="@yield('title_key')"></span>
                    </div>
                @endunless
            </div>
            <div class="topbar__user">
                <button type="button" id="langBtn" class="btn btn--ghost" data-i18n="lang.switch">EN</button>
                <a href="/admin/notifications" class="btn btn--ghost notif" aria-label="Notifications">
                    <span class="notif__count" id="notifCount" hidden></span>
                </a>

                <div class="usermenu">
                    <button type="button" id="userBtn" class="usermenu__toggle" aria-expanded="false"
                        aria-controls="userMenu">
                        <span class="avatar" id="adminAvatar">👤</span>
                        <span class="topbar__who">
                            <span id="adminName"></span>
                            <small data-i18n="role.admin"></small>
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
                        <a href="/admin/profile" class="usermenu__item">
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

    requireAdmin();
    refreshUnreadCount();
    setInterval(refreshUnreadCount, 60000);
    </script>
    <script src="{{ asset('js/motion.js') }}"></script>
    @stack('scripts')
</body>

</html>