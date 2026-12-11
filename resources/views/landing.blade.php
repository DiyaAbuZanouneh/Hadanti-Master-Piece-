<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title data-i18n="landing.title">حضانتي</title>
    <link rel="stylesheet" href="{{ asset('css/landing.css') }}">
    <link rel="stylesheet" href="{{ asset('css/landing-motion.css') }}">
    <link rel="icon" type="image/png" href="{{ asset('images/logo-icon.png') }}">
    <script src="{{ asset('js/admin/theme.js') }}"></script>
</head>

<body class="landing">
    @include('site.partials.nav')

    <main id="top">
        <section class="lp-hero">
            <div class="lp-wrap lp-hero__grid">
                <div class="lp-hero__text">
                    <p class="lp-eyebrow" data-i18n="landing.hero.eyebrow"></p>
                    <h1 class="lp-title">
                        <span class="lp-title__small"><span data-i18n="landing.hero.t1a"></span> <img class="lp-title__deco lp-title__deco--bunny" src="{{ asset('images/play/an-01.png') }}" alt="" aria-hidden="true"> <span data-i18n="landing.hero.t1b"></span></span>
                        <span class="lp-title__big" data-i18n="landing.hero.t2"></span>
                        <span class="lp-title__mid"><span data-i18n="landing.hero.t3"></span> <img class="lp-title__deco lp-title__deco--flower" src="{{ asset('images/play/Untitled-7-copy.png') }}" alt="" aria-hidden="true"></span>
                    </h1>
                    <p class="lp-hero__sub" data-i18n="landing.hero.subtitle"></p>

                    <div class="lp-hero__cta">
                        <a href="/nurseries" class="lp-btn lp-btn--aqua" data-i18n="landing.search.btn"></a>
                        <a href="/register" class="lp-btn lp-btn--green" data-i18n="landing.register"></a>
                    </div>

</div>

                <div class="lp-hero__art" aria-hidden="true">
                    <div class="lp-hero__photo lp-slider" data-slider>
                        <div class="lp-slider__track">
                            <img src="{{ asset('images/kids/vert-01-683x1024.jpg') }}" alt="" loading="lazy" draggable="false">
                            <img src="{{ asset('images/kids/vert-03-683x1024.jpg') }}" alt="" loading="lazy" draggable="false">
                            <img src="{{ asset('images/kids/vert-04-683x1024.jpg') }}" alt="" loading="lazy" draggable="false">
                            <img src="{{ asset('images/kids/sq-01-1024x1024.jpg') }}" alt="" loading="lazy" draggable="false">
                            <img src="{{ asset('images/kids/sq-02-1024x1024.jpg') }}" alt="" loading="lazy" draggable="false">
                        </div>
                    </div>
                    <img class="lp-deco lp-deco--bunny" src="{{ asset('images/play/an-01.png') }}" alt="">
                    <img class="lp-deco lp-deco--flower" src="{{ asset('images/play/Untitled-7-copy.png') }}" alt="">
                    <img class="lp-deco lp-deco--mushroom" src="{{ asset('images/play/Untitled-11-copy.png') }}" alt="">
                </div>
            </div>
        </section>

        <section class="lp-edu">
            <h2 class="lp-edu__big" data-i18n="landing.edu.big"></h2>
            <img class="lp-deco lp-deco--bee" src="{{ asset('images/play/Animal-11.png') }}" alt="" aria-hidden="true" loading="lazy">
            <img class="lp-deco lp-deco--edudog" src="{{ asset('images/play/ani-03.png') }}" alt="" aria-hidden="true" loading="lazy">
            <img class="lp-edu__bunny" src="{{ asset('images/play/an-01.png') }}" alt="" loading="lazy">
            <div class="lp-wrap lp-edu__grid">
                <div class="lp-edu__photos">
                    <div class="lp-edu__ph lp-edu__ph--a"><img src="{{ asset('images/kids/sq-04-1024x1024.jpg') }}" alt="" loading="lazy"></div>
                    <div class="lp-edu__ph lp-edu__ph--b"><img src="{{ asset('images/kids/pr-24-1024x893.jpg') }}" alt="" loading="lazy"></div>
                    <div class="lp-edu__ph lp-edu__ph--c"><img src="{{ asset('images/kids/sq-01-1024x1024.jpg') }}" alt="" loading="lazy"></div>
                </div>
                <div class="lp-edu__text">
                    <p class="lp-edu__eyebrow" data-i18n="landing.edu.eyebrow"></p>
                    <h2 class="lp-edu__title" data-i18n="landing.edu.title"></h2>
                    <p class="lp-edu__p" data-i18n="landing.edu.text"></p>
                    <ul class="lp-edu__list">
                        <li data-i18n="landing.edu.l1"></li>
                        <li data-i18n="landing.edu.l2"></li>
                        <li data-i18n="landing.edu.l3"></li>
                        <li data-i18n="landing.edu.l4"></li>
                    </ul>
                    <a class="lp-btn lp-btn--aqua" href="/nurseries" data-i18n="landing.edu.btn"></a>
                </div>
            </div>
        </section>

        <section class="lp-section lp-section--lion" id="how">
                <img class="lp-deco lp-deco--bee2" src="{{ asset('images/play/Animal-11.png') }}" alt="" aria-hidden="true" loading="lazy">
                <img class="lp-deco lp-deco--lion" src="{{ asset('images/play/ani-02.png') }}" alt="" aria-hidden="true">
            <div class="lp-wrap lp-prog">
                <div class="lp-prog__head">
                    <p class="lp-prog__eyebrow" data-i18n="landing.how.eyebrow"></p>
                    <h2 class="lp-prog__title" data-i18n="landing.how.title"></h2>
                    <p class="lp-prog__sub" data-i18n="landing.how.sub"></p>
                </div>
                <article class="lp-prog__card">
                        <img src="{{ asset('images/play/ico-05.png') }}" alt="" aria-hidden="true" loading="lazy">
                        <h3 data-i18n="landing.how.parents"></h3>
                        <p data-i18n="landing.how.parentsText"></p>
                    </article>
                <article class="lp-prog__card">
                        <img src="{{ asset('images/play/ico-04.png') }}" alt="" aria-hidden="true" loading="lazy">
                        <h3 data-i18n="landing.how.nurseries"></h3>
                        <p data-i18n="landing.how.nurseriesText"></p>
                    </article>
                <article class="lp-prog__card">
                        <img src="{{ asset('images/play/ico-06.png') }}" alt="" aria-hidden="true" loading="lazy">
                        <h3 data-i18n="landing.how.teachers"></h3>
                        <p data-i18n="landing.how.teachersText"></p>
                    </article>
                <article class="lp-prog__card">
                        <img src="{{ asset('images/play/ico-07.png') }}" alt="" aria-hidden="true" loading="lazy">
                        <h3 data-i18n="landing.how.admin"></h3>
                        <p data-i18n="landing.how.adminText"></p>
                    </article>
                <article class="lp-prog__card lp-prog__card--cta">
                    <img src="{{ asset('images/play/ico-09.png') }}" alt="" aria-hidden="true" loading="lazy">
                    <h3 data-i18n="landing.how.ctaTitle"></h3>
                    <p data-i18n="landing.how.ctaText"></p>
                    <a class="lp-prog__btn" href="/register" data-i18n="landing.register"></a>
                </article>
            </div>
        </section>

        <section class="lp-section lp-section--alt lp-why" id="features">
                <img class="lp-deco lp-deco--giraffe" src="{{ asset('images/play/ani-04-525x1024.png') }}" alt="" aria-hidden="true" loading="lazy">
                <img class="lp-deco lp-deco--bunny2" src="{{ asset('images/play/Animal-5-791x1024.png') }}" alt="" aria-hidden="true" loading="lazy">
            <div class="lp-wrap">
                <h2 class="lp-why__title" data-i18n="landing.features.title"></h2>
                <div class="lp-why__grid">
                    <article class="lp-why__item lp-why__item--yellow">
                        <span class="lp-why__num">1</span>
                        <h3 data-i18n="landing.f1"></h3>
                        <p data-i18n="landing.f1Text"></p>
                    </article>
                    <article class="lp-why__item lp-why__item--blue">
                        <span class="lp-why__num">2</span>
                        <h3 data-i18n="landing.f2"></h3>
                        <p data-i18n="landing.f2Text"></p>
                    </article>
                    <article class="lp-why__item lp-why__item--green">
                        <span class="lp-why__num">3</span>
                        <h3 data-i18n="landing.f3"></h3>
                        <p data-i18n="landing.f3Text"></p>
                    </article>
                    <article class="lp-why__item lp-why__item--purple">
                        <span class="lp-why__num">4</span>
                        <h3 data-i18n="landing.f4"></h3>
                        <p data-i18n="landing.f4Text"></p>
                    </article>
                    <article class="lp-why__item lp-why__item--orange">
                        <span class="lp-why__num">5</span>
                        <h3 data-i18n="landing.f5"></h3>
                        <p data-i18n="landing.f5Text"></p>
                    </article>
                    <article class="lp-why__item lp-why__item--red">
                        <span class="lp-why__num">6</span>
                        <h3 data-i18n="landing.f6"></h3>
                        <p data-i18n="landing.f6Text"></p>
                    </article>
                </div>
            </div>
        </section>

        <section class="lp-reviews" id="reviews" hidden>
            <div class="lp-wrap">
                <h2 class="lp-reviews__title" data-i18n="landing.reviews.title"></h2>
            </div>
            <div class="lp-reviews__viewport" dir="ltr">
                <div class="lp-reviews__track" id="reviewsTrack"></div>
            </div>
        </section>

    </main>

    @include('site.partials.footer')

    <script>
        // Parent reviews slide sideways, right to left, without stopping
        (function () {
            var section = document.getElementById('reviews');
            var track = document.getElementById('reviewsTrack');

            function card(r) {
                var el = document.createElement('article');
                el.className = 'lp-reviews__card';
                el.setAttribute('dir', document.documentElement.getAttribute('dir') || 'rtl');

                var stars = document.createElement('div');
                stars.className = 'lp-reviews__stars';
                stars.textContent = '\u2605'.repeat(r.stars) + '\u2606'.repeat(5 - r.stars);

                var text = document.createElement('p');
                text.textContent = r.comment;

                var who = document.createElement('div');
                who.className = 'lp-reviews__who';
                var name = document.createElement('strong');
                name.textContent = r.parent;
                var nursery = document.createElement('span');
                nursery.textContent = r.nursery || '';
                who.append(name, nursery);

                el.append(stars, text, who);
                return el;
            }

            function build(reviews) {
                track.replaceChildren(...reviews.map(card));
                var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

                if (!reduce) {
                    // A second copy makes the loop seamless
                    reviews.forEach(function (r) {
                        var copy = card(r);
                        copy.setAttribute('aria-hidden', 'true');
                        track.appendChild(copy);
                    });
                    track.style.setProperty('--lp-rev-time', Math.max(reviews.length * 7, 28) + 's');
                    track.classList.add('is-moving');
                }
            }

            fetch('/api/site/reviews', { headers: { Accept: 'application/json' } })
                .then(function (res) { return res.ok ? res.json() : null; })
                .then(function (data) {
                    if (!data || !data.reviews || !data.reviews.length) return;
                    build(data.reviews);
                    section.hidden = false;
                })
                .catch(function () {});

            // Cards keep the direction of the page
            window.addEventListener('langchange', function () {
                var dir = document.documentElement.getAttribute('dir') || 'rtl';
                track.querySelectorAll('.lp-reviews__card').forEach(function (c) { c.setAttribute('dir', dir); });
            });
        })();
    </script>
    <script src="{{ asset('js/admin/i18n.js') }}"></script>
    <script src="{{ asset('js/site-nav.js') }}"></script>
    <script src="{{ asset('js/hero-slider.js') }}"></script>
    <script src="{{ asset('js/landing-motion.js') }}"></script>
</body>

</html>