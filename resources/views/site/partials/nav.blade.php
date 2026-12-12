<header class="lp-nav">
    <div class="lp-wrap lp-nav__row">
        <a href="/" class="lp-brand">
            <img src="{{ asset('images/logo-icon.png') }}" alt="" class="lp-brand__logo">
            <span data-i18n="login.brand"></span>
        </a>

        <nav class="lp-nav__links" id="navLinks" aria-label="Main">
            <a href="/nurseries" class="{{ request()->is('nurseries') ? 'is-active' : '' }}" data-i18n="landing.nav.nurseries"></a>
            <a href="/pricing" class="{{ request()->is('pricing') ? 'is-active' : '' }}" data-i18n="landing.nav.pricing"></a>
            <a href="/for-nurseries" class="{{ request()->is('for-nurseries') ? 'is-active' : '' }}" data-i18n="landing.nav.forNurseries"></a>
            <a href="/contact" class="{{ request()->is('contact') ? 'is-active' : '' }}" data-i18n="landing.nav.contact"></a>
            <a href="/faq" class="{{ request()->is('faq') ? 'is-active' : '' }}" data-i18n="landing.nav.faq"></a>
        </nav>

        <div class="lp-nav__tools">
            <button type="button" id="themeBtn" class="lp-icon-btn" aria-label="Theme">🌙</button>
            <button type="button" id="langBtn" class="lp-icon-btn" data-i18n="lang.switch">English</button>
            <div id="guestBtns" class="lp-nav__guest">
                <a href="/login" class="lp-btn lp-btn--ghost" data-i18n="landing.login"></a>
                <a href="/register" class="lp-btn" data-i18n="landing.register"></a>
            </div>
            <div class="lp-bellwrap">
                <button type="button" id="navBell" class="lp-icon-btn lp-bell" aria-label="Notifications"
                    aria-expanded="false" aria-controls="navNotif" hidden>
                    <span class="lp-bell__count" id="navBellCount" hidden></span>
                </button>
                @include('partials.notif-panel')
            </div>
            <a id="userChip" href="/" class="lp-user" hidden>
                <span class="lp-user__avatar" id="userAvatar">👤</span>
                <span class="lp-user__name" id="userName"></span>
            </a>
            <button type="button" id="navToggle" class="lp-icon-btn lp-nav__toggle" aria-label="Menu"
                aria-expanded="false" aria-controls="navLinks">☰</button>
        </div>
    </div>
</header>
