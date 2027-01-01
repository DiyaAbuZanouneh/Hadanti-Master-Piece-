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
    // the sidebar stays folded to its icons if it was left that way
    try { if (localStorage.getItem('admin_side') === 'closed') document.documentElement.classList.add('side-closed'); } catch (e) {}
    // after the first page of a visit, the sidebar and topbar do not play their entrance again
    try { if (sessionStorage.getItem('m-shell')) document.documentElement.classList.add('m-shell-seen'); } catch (e) {}
    </script>
</head>

<body class="admin console">
    <div class="overlay" id="overlay"></div>
    <aside class="sidebar">
        <a href="/" class="sidebar__brand" aria-label="Ghiras">
            <span class="sidebar__mark" aria-hidden="true">غ</span>
            <div class="sidebar__title">
                <div class="sidebar__name" data-i18n="login.brand"></div>
                <div class="sidebar__sub" data-i18n="nav.panel"></div>
            </div>
        </a>
        <nav class="sidebar__nav">
            <a href="/admin" class="sidebar__link {{ request()->is('admin') ? 'is-active' : '' }}"
                data-i18n="nav.home">الرئيسية</a>
            <span class="sidebar__group" data-i18n="navGroup.nurseries"></span>
            <a href="/admin/nurseries" class="sidebar__link {{ request()->is('admin/nurseries*') ? 'is-active' : '' }}"
                data-i18n="nav.nurseries">الحضانات</a>
            <a href="/admin/age-groups"
                class="sidebar__link {{ request()->is('admin/age-groups*') ? 'is-active' : '' }}"
                data-i18n="nav.ageGroups">الفئات العمرية</a>
            <a href="/admin/areas" class="sidebar__link {{ request()->is('admin/areas*') ? 'is-active' : '' }}"
                data-i18n="nav.areas">المناطق</a>
            <span class="sidebar__group" data-i18n="navGroup.people"></span>
            <a href="/admin/users" class="sidebar__link {{ request()->is('admin/users*') ? 'is-active' : '' }}"
                data-i18n="nav.users">المستخدمون</a>
            <a href="/admin/tickets" class="sidebar__link {{ request()->is('admin/tickets*') ? 'is-active' : '' }}"
                data-i18n="nav.tickets">التذاكر</a>
            <a href="/admin/contact-messages"
                class="sidebar__link {{ request()->is('admin/contact-messages*') ? 'is-active' : '' }}"
                data-i18n="nav.contactMessages">رسائل التواصل</a>
            <a href="/admin/reviews" class="sidebar__link {{ request()->is('admin/reviews*') ? 'is-active' : '' }}"
                data-i18n="nav.reviews">التقييمات</a>
            <a href="/admin/faqs" class="sidebar__link {{ request()->is('admin/faqs*') ? 'is-active' : '' }}"
                data-i18n="nav.faqs">الأسئلة الشائعة</a>
            <span class="sidebar__group" data-i18n="navGroup.bookings"></span>
            <a href="/admin/bookings" class="sidebar__link {{ request()->is('admin/bookings*') ? 'is-active' : '' }}"
                data-i18n="nav.bookings">الحجوزات</a>
            <a href="/admin/cancellation-requests"
                class="sidebar__link {{ request()->is('admin/cancellation-requests*') ? 'is-active' : '' }}"
                data-i18n="nav.cancelRequests">طلبات الإلغاء</a>
            <a href="/admin/cancellation-policy"
                class="sidebar__link {{ request()->is('admin/cancellation-policy*') ? 'is-active' : '' }}"
                data-i18n="nav.cancellation">سياسة الإلغاء</a>
            <span class="sidebar__group" data-i18n="navGroup.money"></span>
            <a href="/admin/payments" class="sidebar__link {{ request()->is('admin/payments*') ? 'is-active' : '' }}"
                data-i18n="nav.payments">المدفوعات</a>
            <a href="/admin/payment-methods"
                class="sidebar__link {{ request()->is('admin/payment-methods*') ? 'is-active' : '' }}"
                data-i18n="nav.paymentMethods">طرق الدفع</a>
            <a href="/admin/commissions"
                class="sidebar__link {{ request()->is('admin/commissions*') ? 'is-active' : '' }}"
                data-i18n="nav.commissions">العمولة</a>
            <a href="/admin/profits" class="sidebar__link {{ request()->is('admin/profits*') ? 'is-active' : '' }}"
                data-i18n="nav.profits">الأرباح</a>
            <span class="sidebar__group" data-i18n="navGroup.system"></span>
            <a href="/admin/logs" class="sidebar__link {{ request()->is('admin/logs*') ? 'is-active' : '' }}"
                data-i18n="nav.logs">سجل العمليات</a>
        </nav>
    </aside>

    <div class="main">
        <header class="topbar">
            <button type="button" id="menuBtn" class="menu-btn" aria-label="Menu">
                <svg class="side-icon" viewBox="0 0 24 24" aria-hidden="true">
                    <rect x="3" y="4" width="18" height="16" rx="3" />
                    <path d="M9 4v16" />
                    <path class="side-icon__arrow" d="M16.5 9l-3 3 3 3" />
                </svg>
            </button>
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
    <script src="{{ asset('js/form-draft.js') }}"></script>
    <script src="{{ asset('js/admin/api.js') }}"></script>
    <script src="{{ asset('js/admin/helpers.js') }}"></script>
    <script>
    const body = document.body;
    // wide screens fold the sidebar to its icons and remember it; narrow ones slide it over the page
    document.getElementById('menuBtn').addEventListener('click', () => {
        if (window.matchMedia('(max-width: 1024px)').matches) {
            body.classList.toggle('menu-open');
            return;
        }
        const closed = document.documentElement.classList.toggle('side-closed');
        try { localStorage.setItem('admin_side', closed ? 'closed' : 'open'); } catch (e) {}
        // charts measure their box again once it has grown or shrunk
        setTimeout(() => window.dispatchEvent(new Event('resize')), 400);
    });
    document.getElementById('overlay').addEventListener('click', () => body.classList.remove('menu-open'));

    // folded to icons, the sidebar names the link under the pointer or the keyboard
    const sidebar = document.querySelector('.sidebar');
    const sideTip = document.createElement('div');
    sideTip.className = 'side-tip';
    sideTip.hidden = true;
    sideTip.setAttribute('aria-hidden', 'true');
    body.appendChild(sideTip);

    function showSideTip(e) {
        const link = e.target.closest('.sidebar__link');
        const folded = document.documentElement.classList.contains('side-closed') && window.matchMedia('(min-width: 1025px)').matches;
        if (!link || !folded) return;
        const box = link.getBoundingClientRect();
        sideTip.textContent = link.textContent.trim();
        sideTip.style.top = (box.top + box.height / 2) + 'px';
        // it opens on the side of the page, whichever way the language runs
        const rtl = document.documentElement.dir === 'rtl';
        sideTip.style.right = rtl ? (window.innerWidth - box.left + 14) + 'px' : 'auto';
        sideTip.style.left = rtl ? 'auto' : (box.right + 14) + 'px';
        sideTip.hidden = false;
    }

    const hideSideTip = () => { sideTip.hidden = true; };
    sidebar.addEventListener('mouseover', showSideTip);
    sidebar.addEventListener('focusin', showSideTip);
    sidebar.addEventListener('mouseout', hideSideTip);
    sidebar.addEventListener('focusout', hideSideTip);
    sidebar.addEventListener('scroll', hideSideTip);
    document.getElementById('menuBtn').addEventListener('click', hideSideTip);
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

    // a window opens as part of the page, so the page starts from its top
    document.querySelectorAll('.content > .modal').forEach((box) => {
        new MutationObserver(() => { if (!box.hidden) window.scrollTo({ top: 0, behavior: 'smooth' }); })
            .observe(box, { attributes: true, attributeFilter: ['hidden'] });
    });

    requireAdmin();
    refreshUnreadCount();
    setInterval(refreshUnreadCount, 60000);
    </script>
    <script src="{{ asset('js/motion.js') }}"></script>
    @stack('scripts')
</body>

</html>