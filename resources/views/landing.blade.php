<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title data-i18n="landing.title">دليل</title>
    <link rel="stylesheet" href="{{ asset('css/landing.css') }}">
    <link rel="stylesheet" href="{{ asset('css/landing-motion.css') }}">
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='14' fill='%23ec774b'/%3E%3Ctext x='32' y='45' text-anchor='middle' font-family='Tahoma,Arial' font-size='40' font-weight='700' fill='white'%3E%D8%AF%3C/text%3E%3C/svg%3E">
    @include('site.partials.share')
    <script src="{{ asset('js/admin/theme.js') }}"></script>
</head>

<body class="landing">
    @include('site.partials.nav')

    <main id="top">
        <section class="lp-hero">
            <img class="lp-pal lp-pal--start lp-pal--fly lp-pal--bee" src="{{ asset('images/play/Animal-11.png') }}" alt="" aria-hidden="true" loading="lazy">
            <img class="lp-pal lp-pal--end lp-pal--hop lp-pal--rabbit" src="{{ asset('images/play/Animal-1-1-505x1024.png') }}" alt="" aria-hidden="true" loading="lazy">
            <div class="lp-wrap lp-hero__grid">
                <div class="lp-hero__text">
                    <p class="lp-badge"><span data-i18n="landing.hero.eyebrow"></span></p>
                    <h1 class="lp-title">
                        <span class="lp-title__small"><span data-i18n="landing.hero.t1a"></span> <img class="lp-title__deco lp-title__deco--bunny" src="{{ asset('images/play/an-01.png') }}" alt="" aria-hidden="true"> <span data-i18n="landing.hero.t1b"></span></span>
                        <span class="lp-title__big"><span class="lp-brandtitle__mark"><span data-i18n="landing.hero.t2"></span><svg viewBox="0 0 300 24" preserveAspectRatio="none" aria-hidden="true"><path pathLength="1" d="M6 17C70 7 150 4 294 11"/></svg></span></span>
                        <span class="lp-title__mid"><span data-i18n="landing.hero.t3"></span> <img class="lp-title__deco lp-title__deco--flower" src="{{ asset('images/play/Untitled-7-copy.png') }}" alt="" aria-hidden="true"></span>
                    </h1>
                    <p class="lp-hero__sub" data-i18n="landing.hero.subtitle"></p>
                </div>

                <div class="lp-hero__art">
                    <div class="lp-stack" data-stack>
                        <figure class="lp-stack__card" data-pos="0"><img src="{{ asset('images/kids/vert-01-683x1024.jpg') }}" alt="" draggable="false"></figure>
                        <figure class="lp-stack__card" data-pos="1"><img src="{{ asset('images/kids/vert-03-683x1024.jpg') }}" alt="" draggable="false"></figure>
                        <figure class="lp-stack__card" data-pos="2"><img src="{{ asset('images/kids/vert-04-683x1024.jpg') }}" alt="" draggable="false"></figure>
                        <figure class="lp-stack__card" data-pos="3"><img src="{{ asset('images/kids/sq-01-1024x1024.jpg') }}" alt="" draggable="false"></figure>
                        <figure class="lp-stack__card" data-pos="4"><img src="{{ asset('images/kids/sq-02-1024x1024.jpg') }}" alt="" draggable="false"></figure>
                    </div>
                    <div class="lp-stack__dots"></div>
                    <img class="lp-deco lp-deco--bunny" src="{{ asset('images/play/an-01.png') }}" alt="">
                    <img class="lp-deco lp-deco--flower" src="{{ asset('images/play/Untitled-7-copy.png') }}" alt="">
                    <img class="lp-deco lp-deco--mushroom" src="{{ asset('images/play/Untitled-11-copy.png') }}" alt="">
                </div>
            </div>
        </section>

        <section class="lp-section lp-section--alt lp-why" id="features">
            <img class="lp-pal lp-pal--start lp-pal--peek lp-pal--giraffe" src="{{ asset('images/play/ani-04-525x1024.png') }}" alt="" aria-hidden="true" loading="lazy">
            <img class="lp-pal lp-pal--end lp-pal--hop lp-pal--rabbit" src="{{ asset('images/play/Animal-1-1-505x1024.png') }}" alt="" aria-hidden="true" loading="lazy">
            <div class="lp-wrap">
                <h2 class="lp-why__title" data-i18n="landing.features.title"></h2>
                <div class="lp-why__grid">
                    <article class="lp-why__item lp-why__item--yellow">
                        <svg class="lp-why__bunch" viewBox="0 0 160 160" aria-hidden="true">
                            <path class="lp-why__strings" d="M40 76 C36 108 70 128 80 160 M120 70 C126 104 92 128 80 160 M80 94 C90 114 70 136 80 160 M14 112 C16 134 62 142 80 160 M146 108 C142 134 98 140 80 160" />
                            <g class="lp-why__side lp-why__side--c"><ellipse cx="14" cy="84" rx="19" ry="23" /><path d="M14 105l-5 8h10z" /></g>
                            <g class="lp-why__side lp-why__side--d"><ellipse cx="146" cy="80" rx="19" ry="23" /><path d="M146 101l-5 8h10z" /></g>
                            <g class="lp-why__side lp-why__side--a"><ellipse cx="40" cy="48" rx="23" ry="28" /><path d="M40 73l-6 9h12z" /></g>
                            <g class="lp-why__side lp-why__side--b"><ellipse cx="120" cy="42" rx="23" ry="28" /><path d="M120 67l-6 9h12z" /></g>
                            <g class="lp-why__main"><ellipse cx="80" cy="50" rx="34" ry="42" /><path d="M80 89l-7 10h14z" /><text x="80" y="60">1</text></g>
                        </svg>
                        <h3 data-i18n="landing.f1"></h3>
                        <p data-i18n="landing.f1Text"></p>
                    </article>
                    <article class="lp-why__item lp-why__item--purple">
                        <svg class="lp-why__bunch" viewBox="0 0 160 160" aria-hidden="true">
                            <path class="lp-why__strings" d="M40 76 C36 108 70 128 80 160 M120 70 C126 104 92 128 80 160 M80 94 C90 114 70 136 80 160 M14 112 C16 134 62 142 80 160 M146 108 C142 134 98 140 80 160" />
                            <g class="lp-why__side lp-why__side--c"><ellipse cx="14" cy="84" rx="19" ry="23" /><path d="M14 105l-5 8h10z" /></g>
                            <g class="lp-why__side lp-why__side--d"><ellipse cx="146" cy="80" rx="19" ry="23" /><path d="M146 101l-5 8h10z" /></g>
                            <g class="lp-why__side lp-why__side--a"><ellipse cx="40" cy="48" rx="23" ry="28" /><path d="M40 73l-6 9h12z" /></g>
                            <g class="lp-why__side lp-why__side--b"><ellipse cx="120" cy="42" rx="23" ry="28" /><path d="M120 67l-6 9h12z" /></g>
                            <g class="lp-why__main"><ellipse cx="80" cy="50" rx="34" ry="42" /><path d="M80 89l-7 10h14z" /><text x="80" y="60">2</text></g>
                        </svg>
                        <h3 data-i18n="landing.f4"></h3>
                        <p data-i18n="landing.f4Text"></p>
                    </article>
                    <article class="lp-why__item lp-why__item--orange">
                        <svg class="lp-why__bunch" viewBox="0 0 160 160" aria-hidden="true">
                            <path class="lp-why__strings" d="M40 76 C36 108 70 128 80 160 M120 70 C126 104 92 128 80 160 M80 94 C90 114 70 136 80 160 M14 112 C16 134 62 142 80 160 M146 108 C142 134 98 140 80 160" />
                            <g class="lp-why__side lp-why__side--c"><ellipse cx="14" cy="84" rx="19" ry="23" /><path d="M14 105l-5 8h10z" /></g>
                            <g class="lp-why__side lp-why__side--d"><ellipse cx="146" cy="80" rx="19" ry="23" /><path d="M146 101l-5 8h10z" /></g>
                            <g class="lp-why__side lp-why__side--a"><ellipse cx="40" cy="48" rx="23" ry="28" /><path d="M40 73l-6 9h12z" /></g>
                            <g class="lp-why__side lp-why__side--b"><ellipse cx="120" cy="42" rx="23" ry="28" /><path d="M120 67l-6 9h12z" /></g>
                            <g class="lp-why__main"><ellipse cx="80" cy="50" rx="34" ry="42" /><path d="M80 89l-7 10h14z" /><text x="80" y="60">3</text></g>
                        </svg>
                        <h3 data-i18n="landing.f5"></h3>
                        <p data-i18n="landing.f5Text"></p>
                    </article>
                    <article class="lp-why__item lp-why__item--red">
                        <svg class="lp-why__bunch" viewBox="0 0 160 160" aria-hidden="true">
                            <path class="lp-why__strings" d="M40 76 C36 108 70 128 80 160 M120 70 C126 104 92 128 80 160 M80 94 C90 114 70 136 80 160 M14 112 C16 134 62 142 80 160 M146 108 C142 134 98 140 80 160" />
                            <g class="lp-why__side lp-why__side--c"><ellipse cx="14" cy="84" rx="19" ry="23" /><path d="M14 105l-5 8h10z" /></g>
                            <g class="lp-why__side lp-why__side--d"><ellipse cx="146" cy="80" rx="19" ry="23" /><path d="M146 101l-5 8h10z" /></g>
                            <g class="lp-why__side lp-why__side--a"><ellipse cx="40" cy="48" rx="23" ry="28" /><path d="M40 73l-6 9h12z" /></g>
                            <g class="lp-why__side lp-why__side--b"><ellipse cx="120" cy="42" rx="23" ry="28" /><path d="M120 67l-6 9h12z" /></g>
                            <g class="lp-why__main"><ellipse cx="80" cy="50" rx="34" ry="42" /><path d="M80 89l-7 10h14z" /><text x="80" y="60">4</text></g>
                        </svg>
                        <h3 data-i18n="landing.f6"></h3>
                        <p data-i18n="landing.f6Text"></p>
                    </article>
                </div>
            </div>
        </section>

        <section class="lp-section lp-section--lion" id="how">
            <img class="lp-pal lp-pal--start lp-pal--sway lp-pal--lion" src="{{ asset('images/play/ani-02.png') }}" alt="" aria-hidden="true" loading="lazy">
            <img class="lp-pal lp-pal--end lp-pal--fly lp-pal--bee" src="{{ asset('images/play/Animal-11.png') }}" alt="" aria-hidden="true" loading="lazy">
            <div class="lp-wrap lp-prog">
                <div class="lp-prog__head">
                    <p class="lp-prog__eyebrow" data-i18n="landing.how.eyebrow"></p>
                    <h2 class="lp-prog__title" data-i18n="landing.how.title"></h2>
                    <p class="lp-prog__sub" data-i18n="landing.how.sub"></p>
                </div>
                <div class="lp-road" aria-hidden="true">
                    <svg viewBox="0 0 1000 60" preserveAspectRatio="none"><path d="M125 30 C205 -4 295 -4 375 30 S545 64 625 30 S795 -4 875 30" /></svg>
                    <span></span><span></span><span></span><span></span>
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
            </div>
        </section>

        <section class="lp-edu">
            <img class="lp-pal lp-pal--start lp-pal--fly lp-pal--bee" src="{{ asset('images/play/Animal-11.png') }}" alt="" aria-hidden="true" loading="lazy">
            <img class="lp-pal lp-pal--end lp-pal--sway lp-pal--dog" src="{{ asset('images/play/ani-03.png') }}" alt="" aria-hidden="true" loading="lazy">
            <h2 class="lp-edu__big" data-i18n="landing.edu.big"></h2>
            <div class="lp-wrap lp-edu__grid">
                <div class="lp-edu__photos">
                    <div class="lp-edu__ph lp-edu__ph--a"><img src="{{ asset('images/kids/sq-04-1024x1024.jpg') }}" alt="" loading="lazy"></div>
                    <div class="lp-edu__ph lp-edu__ph--b"><img src="{{ asset('images/kids/pr-24-1024x893.jpg') }}" alt="" loading="lazy"></div>
                    <div class="lp-edu__ph lp-edu__ph--c"><img src="{{ asset('images/kids/sq-01-1024x1024.jpg') }}" alt="" loading="lazy"></div>
                </div>
                <div class="lp-edu__text">
                    <h2 class="lp-edu__title" data-i18n="landing.edu.title"></h2>
                    <ul class="lp-edu__cards">
                        <li class="lp-edu__card">
                            <img src="{{ asset('images/play/ico-08.png') }}" alt="" aria-hidden="true" loading="lazy">
                            <div>
                                <h3 data-i18n="landing.edu.l1"></h3>
                                <p data-i18n="landing.edu.d1"></p>
                            </div>
                        </li>
                        <li class="lp-edu__card">
                            <img src="{{ asset('images/play/ico-07.png') }}" alt="" aria-hidden="true" loading="lazy">
                            <div>
                                <h3 data-i18n="landing.edu.l2"></h3>
                                <p data-i18n="landing.edu.d2"></p>
                            </div>
                        </li>
                        <li class="lp-edu__card">
                            <img src="{{ asset('images/play/ico-06.png') }}" alt="" aria-hidden="true" loading="lazy">
                            <div>
                                <h3 data-i18n="landing.edu.l3"></h3>
                                <p data-i18n="landing.edu.d3"></p>
                            </div>
                        </li>
                        <li class="lp-edu__card">
                            <img src="{{ asset('images/play/ico-05.png') }}" alt="" aria-hidden="true" loading="lazy">
                            <div>
                                <h3 data-i18n="landing.edu.l4"></h3>
                                <p data-i18n="landing.edu.d4"></p>
                            </div>
                        </li>
                    </ul>
                    <div class="lp-stats" id="stats" hidden>
                    <div class="lp-stats__row">
                        <div class="lp-stats__item" data-stat="nurseries" hidden>
                            <strong><span class="lp-stats__num">0</span></strong>
                            <span data-i18n="landing.stat.nurseries"></span>
                        </div>
                        <div class="lp-stats__item" data-stat="regions" hidden>
                            <strong><span class="lp-stats__num">0</span></strong>
                            <span data-i18n="landing.stat.regions"></span>
                        </div>
                        <div class="lp-stats__item" data-stat="reviews" hidden>
                            <strong><span class="lp-stats__num">0</span></strong>
                            <span data-i18n="landing.stat.reviews"></span>
                        </div>
                        <div class="lp-stats__item" data-stat="rating" hidden>
                            <strong><span class="lp-stats__num">0</span><i aria-hidden="true">★</i></strong>
                            <span data-i18n="landing.stat.rating"></span>
                        </div>
                    </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="lp-reviews" id="reviews" hidden>
            <img class="lp-pal lp-pal--start lp-pal--sway lp-pal--dog" src="{{ asset('images/play/ani-03.png') }}" alt="" aria-hidden="true" loading="lazy">
            <img class="lp-pal lp-pal--end lp-pal--peek lp-pal--giraffe" src="{{ asset('images/play/ani-04-525x1024.png') }}" alt="" aria-hidden="true" loading="lazy">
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
        // Real numbers from the database; a number that is zero is left out, and the strip counts up when seen
        (function () {
            var section = document.getElementById('stats');

            fetch('/api/site/stats', { headers: { Accept: 'application/json' } })
                .then(function (res) { return res.ok ? res.json() : null; })
                .then(function (data) {
                    if (!data || !data.nurseries) return;

                    var shown = [];
                    section.querySelectorAll('[data-stat]').forEach(function (item) {
                        var value = Number(data[item.dataset.stat]) || 0;
                        if (!value) return;
                        item.hidden = false;
                        shown.push({ num: item.querySelector('.lp-stats__num'), value: value, digits: value % 1 ? 1 : 0 });
                    });
                    section.hidden = false;

                    function draw(progress) {
                        shown.forEach(function (s) { s.num.textContent = (s.value * progress).toFixed(s.digits); });
                    }

                    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches || !window.IntersectionObserver) {
                        draw(1);
                        return;
                    }

                    draw(0);
                    var observer = new IntersectionObserver(function (entries) {
                        if (!entries[0].isIntersecting) return;
                        observer.disconnect();
                        var start = null;
                        requestAnimationFrame(function step(time) {
                            start = start || time;
                            var p = Math.min((time - start) / 1200, 1);
                            draw(1 - Math.pow(1 - p, 3));
                            if (p < 1) requestAnimationFrame(step);
                        });
                    }, { threshold: 0.4 });
                    observer.observe(section);
                })
                .catch(function () {});
        })();
    </script>
    <script>
        // Parent reviews slide sideways, right to left, without stopping
        (function () {
            var section = document.getElementById('reviews');
            var track = document.getElementById('reviewsTrack');

            function card(r) {
                var el = document.createElement('article');
                el.className = 'lp-reviews__card';
                // the colour follows the review, so a repeated copy looks the same and the loop has no jump
                el.dataset.tone = items.indexOf(r) % 4;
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

            var items = [];
            var builtCopies = 0;

            function hidden(r) {
                var copy = card(r);
                copy.setAttribute('aria-hidden', 'true');
                return copy;
            }

            function build() {
                track.classList.remove('is-moving');
                track.replaceChildren(...items.map(card));
                builtCopies = 0;
                if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

                // One set must be at least as wide as the screen, or the strip would run out before it repeats
                var style = getComputedStyle(track);
                var step = track.firstElementChild.offsetWidth + parseFloat(style.columnGap || 0);
                var copies = Math.max(1, Math.ceil(section.clientWidth / (step * items.length)));

                for (var i = 1; i < copies; i++) items.forEach(function (r) { track.appendChild(hidden(r)); });
                // The second set makes the loop seamless
                for (var j = 0; j < copies; j++) items.forEach(function (r) { track.appendChild(hidden(r)); });
                builtCopies = copies;

                // The same speed (45px a second) however many cards there are
                track.style.setProperty('--lp-rev-time', (step * items.length * copies / 45) + 's');
                track.classList.add('is-moving');
            }

            // A wider window may need more copies
            var resizeTimer;
            window.addEventListener('resize', function () {
                clearTimeout(resizeTimer);
                resizeTimer = setTimeout(function () {
                    if (!items.length || !builtCopies) return;
                    var step = track.firstElementChild.offsetWidth + parseFloat(getComputedStyle(track).columnGap || 0);
                    if (step * items.length * builtCopies < section.clientWidth) build();
                }, 250);
            });

            fetch('/api/site/reviews', { headers: { Accept: 'application/json' } })
                .then(function (res) { return res.ok ? res.json() : null; })
                .then(function (data) {
                    if (!data || !data.reviews || !data.reviews.length) return;
                    items = data.reviews;
                    // shown first, so the cards can be measured
                    section.hidden = false;
                    build();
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
    <script src="{{ asset('js/notif-menu.js') }}"></script>
    <script src="{{ asset('js/site-nav.js') }}"></script>
    <script src="{{ asset('js/hero-slider.js') }}"></script>
    <script src="{{ asset('js/landing-motion.js') }}"></script>
</body>

</html>