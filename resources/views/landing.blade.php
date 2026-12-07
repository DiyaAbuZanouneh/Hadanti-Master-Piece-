<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title data-i18n="landing.title">حضانتي</title>
    <link rel="stylesheet" href="{{ asset('css/landing.css') }}">
    <link rel="icon" type="image/png" href="{{ asset('images/logo-icon.png') }}">
    <script src="{{ asset('js/admin/theme.js') }}"></script>
</head>

<body class="landing">
    <header class="lp-nav">
        <div class="lp-wrap lp-nav__row">
            <a href="/" class="lp-brand">
                <img src="{{ asset('images/logo-icon.png') }}" alt="" class="lp-brand__logo">
                <span data-i18n="login.brand"></span>
            </a>

            <nav class="lp-nav__links" aria-label="Main">
                <a href="#top" class="is-active" data-i18n="landing.nav.home"></a>
                <a href="#search" data-i18n="landing.nav.search"></a>
                <a href="#how" data-i18n="landing.nav.how"></a>
                <a href="#features" data-i18n="landing.nav.features"></a>
            </nav>

            <div class="lp-nav__tools">
                <button type="button" id="themeBtn" class="lp-icon-btn" aria-label="Theme">🌙</button>
                <button type="button" id="langBtn" class="lp-icon-btn" data-i18n="lang.switch">English</button>
                <a href="/login" class="lp-btn lp-btn--ghost" data-i18n="landing.login"></a>
                <a href="/register" class="lp-btn" data-i18n="landing.register"></a>
            </div>
        </div>
    </header>

    <main id="top">
        <section class="lp-hero">
            <div class="lp-wrap lp-hero__grid">
                <div class="lp-hero__text">
                    <h1 data-i18n="landing.hero.title"></h1>
                    <p class="lp-hero__sub" data-i18n="landing.hero.subtitle"></p>

                    <form class="lp-search" id="searchForm" aria-labelledby="searchTitle">
                        <h2 id="search" class="lp-search__title" data-i18n="landing.search.title"></h2>
                        <div class="lp-search__row">
                            <div class="lp-search__field">
                                <label for="age" data-i18n="landing.search.age"></label>
                                <select id="age">
                                    <option data-i18n="landing.age.0"></option>
                                    <option data-i18n="landing.age.1"></option>
                                    <option data-i18n="landing.age.2"></option>
                                    <option data-i18n="landing.age.3"></option>
                                </select>
                            </div>
                            <div class="lp-search__field">
                                <label for="region" data-i18n="landing.search.region"></label>
                                <select id="region">
                                    <option data-i18n="landing.region.amman"></option>
                                    <option data-i18n="landing.region.irbid"></option>
                                    <option data-i18n="landing.region.zarqa"></option>
                                    <option data-i18n="landing.region.aqaba"></option>
                                    <option data-i18n="landing.region.other"></option>
                                </select>
                            </div>
                            <div class="lp-search__field">
                                <label for="hours" data-i18n="landing.search.hours"></label>
                                <select id="hours">
                                    <option data-i18n="landing.hours.morning"></option>
                                    <option data-i18n="landing.hours.evening"></option>
                                    <option data-i18n="landing.hours.full"></option>
                                </select>
                            </div>
                            <button type="submit" class="lp-btn lp-search__btn">
                                <svg viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M11 19a8 8 0 100-16 8 8 0 000 16zM21 21l-4.3-4.3" />
                                </svg>
                                <span data-i18n="landing.search.btn"></span>
                            </button>
                        </div>
                    </form>

                    <ul class="lp-chips">
                        <li class="lp-chip lp-chip--amber">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M4 5h16v16H4zM4 10h16M9 3v4M15 3v4" />
                            </svg>
                            <span data-i18n="landing.chip.booking"></span>
                        </li>
                        <li class="lp-chip lp-chip--red">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M6 3h9l4 4v14H6zM9 12h7M9 16h7" />
                            </svg>
                            <span data-i18n="landing.chip.reports"></span>
                        </li>
                        <li class="lp-chip lp-chip--green">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M2 6h20v12H2zM2 10h20" />
                            </svg>
                            <span data-i18n="landing.chip.pay"></span>
                        </li>
                    </ul>
                </div>

                <div class="lp-hero__art" aria-hidden="true">
                    <svg viewBox="0 0 480 360" xmlns="http://www.w3.org/2000/svg">
                        <rect width="480" height="360" rx="24" fill="#fdecd8" />
                        <circle cx="410" cy="60" r="44" fill="#ff8a7a" />
                        <circle cx="70" cy="80" r="26" fill="#ffd166" opacity=".9" />
                        <path d="M70 150q22-34 54-18 26-24 56 0 30-2 32 24H70z" fill="#fff" opacity=".85" />
                        <path d="M190 74l30-44 30 44z" fill="#2fbf9b" />
                        <rect x="290" y="34" width="38" height="38" rx="6" fill="#6aa7ff" />
                        <circle cx="350" cy="54" r="19" fill="#ff6b6b" />
                        <rect x="0" y="272" width="480" height="88" fill="#f6d9b8" />
                        <ellipse cx="240" cy="300" rx="190" ry="30" fill="#f8c9a0" />
                        <!-- house -->
                        <rect x="330" y="150" width="110" height="100" rx="8" fill="#fff" />
                        <path d="M322 156l63-52 63 52z" fill="#ff6b6b" />
                        <rect x="372" y="196" width="26" height="54" rx="4" fill="#ffd166" />
                        <rect x="342" y="172" width="22" height="22" rx="4" fill="#cfe4ff" />
                        <rect x="406" y="172" width="22" height="22" rx="4" fill="#cfe4ff" />
                        <!-- adult -->
                        <circle cx="130" cy="176" r="24" fill="#f2b48a" />
                        <path d="M106 170q24-34 48 0q-10-14-24-14t-24 14z" fill="#5b3a29" />
                        <rect x="102" y="200" width="56" height="78" rx="22" fill="#2fbf9b" />
                        <!-- child 1 -->
                        <circle cx="222" cy="224" r="19" fill="#f2b48a" />
                        <path d="M204 220q18-24 36 0q-8-9-18-9t-18 9z" fill="#c07a3b" />
                        <rect x="202" y="244" width="40" height="46" rx="16" fill="#ffd166" />
                        <!-- child 2 -->
                        <circle cx="282" cy="232" r="17" fill="#f2b48a" />
                        <path d="M266 228q16-22 32 0q-7-8-16-8t-16 8z" fill="#3b2a22" />
                        <rect x="264" y="250" width="36" height="42" rx="14" fill="#ff8a7a" />
                        <!-- blocks -->
                        <rect x="160" y="278" width="30" height="30" rx="5" fill="#6aa7ff" />
                        <rect x="316" y="276" width="30" height="30" rx="5" fill="#ffd166" />
                    </svg>
                </div>
            </div>
        </section>

        <section class="lp-section" id="how">
            <div class="lp-wrap">
                <h2 class="lp-section__title" data-i18n="landing.how.title"></h2>
                <div class="lp-cards lp-cards--4">
                    <article class="lp-card">
                        <span class="lp-card__icon lp-card__icon--red">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <path
                                    d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2M9 11a4 4 0 100-8 4 4 0 000 8zM23 21v-2a4 4 0 00-3-3.9M16 3.1a4 4 0 010 7.8" />
                            </svg>
                        </span>
                        <h3 data-i18n="landing.how.parents"></h3>
                        <p data-i18n="landing.how.parentsText"></p>
                    </article>
                    <article class="lp-card">
                        <span class="lp-card__icon lp-card__icon--amber">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M3 10l9-7 9 7v10a1 1 0 01-1 1H4a1 1 0 01-1-1zM9 21v-6h6v6" />
                            </svg>
                        </span>
                        <h3 data-i18n="landing.how.nurseries"></h3>
                        <p data-i18n="landing.how.nurseriesText"></p>
                    </article>
                    <article class="lp-card">
                        <span class="lp-card__icon lp-card__icon--green">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M3 4h18v12H3zM8 20h8M12 16v4" />
                            </svg>
                        </span>
                        <h3 data-i18n="landing.how.teachers"></h3>
                        <p data-i18n="landing.how.teachersText"></p>
                    </article>
                    <article class="lp-card">
                        <span class="lp-card__icon lp-card__icon--blue">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M3 7h18v13H3zM8 7V4h8v3M3 13h18" />
                            </svg>
                        </span>
                        <h3 data-i18n="landing.how.admin"></h3>
                        <p data-i18n="landing.how.adminText"></p>
                    </article>
                </div>
            </div>
        </section>

        <section class="lp-section lp-section--alt" id="features">
            <div class="lp-wrap">
                <h2 class="lp-section__title" data-i18n="landing.features.title"></h2>
                <div class="lp-cards lp-cards--3">
                    <article class="lp-card lp-card--plain">
                        <h3 data-i18n="landing.f1"></h3>
                        <p data-i18n="landing.f1Text"></p>
                    </article>
                    <article class="lp-card lp-card--plain">
                        <h3 data-i18n="landing.f2"></h3>
                        <p data-i18n="landing.f2Text"></p>
                    </article>
                    <article class="lp-card lp-card--plain">
                        <h3 data-i18n="landing.f3"></h3>
                        <p data-i18n="landing.f3Text"></p>
                    </article>
                    <article class="lp-card lp-card--plain">
                        <h3 data-i18n="landing.f4"></h3>
                        <p data-i18n="landing.f4Text"></p>
                    </article>
                    <article class="lp-card lp-card--plain">
                        <h3 data-i18n="landing.f5"></h3>
                        <p data-i18n="landing.f5Text"></p>
                    </article>
                    <article class="lp-card lp-card--plain">
                        <h3 data-i18n="landing.f6"></h3>
                        <p data-i18n="landing.f6Text"></p>
                    </article>
                </div>
            </div>
        </section>

        <section class="lp-section">
            <div class="lp-wrap">
                <div class="lp-cta">
                    <h2 data-i18n="landing.cta.title"></h2>
                    <p data-i18n="landing.cta.text"></p>
                    <div class="lp-cta__actions">
                        <a href="/register" class="lp-btn lp-btn--light" data-i18n="landing.register"></a>
                        <a href="/login" class="lp-btn lp-btn--outline" data-i18n="landing.login"></a>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer class="lp-footer">
        <div class="lp-wrap">
            © {{ date('Y') }} <span data-i18n="login.footer"></span>
        </div>
    </footer>

    <script src="{{ asset('js/admin/i18n.js') }}"></script>
    <script>
    // Search results are for parents after sign-up, so the bar leads to registration for now
    document.getElementById('searchForm').addEventListener('submit', (e) => {
        e.preventDefault();
        location.href = '/register';
    });
    </script>
</body>

</html>