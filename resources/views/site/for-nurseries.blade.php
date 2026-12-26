@extends('site.layout')

@section('title_key', 'site.for.title')
@section('subtitle_key', 'site.for.subtitle')

@section('content')
<section class="lp-section lp-fn lp-build">
    <img class="lp-deco lp-deco--bunny2" src="{{ asset('images/play/Animal-5-791x1024.png') }}" alt="" aria-hidden="true">
    <div class="lp-wrap">
        <div class="lp-cubes" id="stats" hidden>
            <article class="lp-cube lp-cube--1">
                <strong id="statNurseries">-</strong>
                <span data-i18n="site.for.stat.nurseries"></span>
            </article>
            <article class="lp-cube lp-cube--2">
                <strong id="statParents">-</strong>
                <span data-i18n="site.for.stat.parents"></span>
            </article>
            <article class="lp-cube lp-cube--3">
                <strong id="statReviews">-</strong>
                <span data-i18n="site.for.stat.reviews"></span>
            </article>
            <article class="lp-cube lp-cube--4">
                <strong id="statCommission">-</strong>
                <span data-i18n="site.for.stat.commission"></span>
            </article>
        </div>
    </div>
</section>

<section class="lp-section lp-section--alt lp-fn lp-build">
    <img class="lp-deco lp-deco--giraffe" src="{{ asset('images/play/ani-04-525x1024.png') }}" alt="" aria-hidden="true">
    <div class="lp-wrap">
        <h2 class="lp-prog__title lp-build__title" data-i18n="site.for.benefitsTitle"></h2>
        <div class="lp-gains">
            <img class="lp-gains__photo" src="{{ asset('images/kids/sq-02-1024x1024.jpg') }}" alt="" loading="lazy">
            <article class="lp-gain lp-gain--1">
                <img src="{{ asset('images/play/ico-05.png') }}" alt="" aria-hidden="true">
                <h3 data-i18n="site.for.b1"></h3>
                <p data-i18n="site.for.b1Text"></p>
            </article>
            <article class="lp-gain lp-gain--2">
                <img src="{{ asset('images/play/ico-06.png') }}" alt="" aria-hidden="true">
                <h3 data-i18n="site.for.b2"></h3>
                <p data-i18n="site.for.b2Text"></p>
            </article>
            <article class="lp-gain lp-gain--3">
                <img src="{{ asset('images/play/ico-07.png') }}" alt="" aria-hidden="true">
                <h3 data-i18n="site.for.b3"></h3>
                <p data-i18n="site.for.b3Text"></p>
            </article>
            <article class="lp-gain lp-gain--4">
                <img src="{{ asset('images/play/ico-04.png') }}" alt="" aria-hidden="true">
                <h3 data-i18n="site.for.b4"></h3>
                <p data-i18n="site.for.b4Text"></p>
            </article>
        </div>
    </div>
</section>

<section class="lp-section lp-fn lp-build">
    <img class="lp-deco lp-deco--bee" src="{{ asset('images/play/Animal-11.png') }}" alt="" aria-hidden="true">
    <div class="lp-wrap">
        <h2 class="lp-prog__title lp-build__title" data-i18n="site.for.stepsTitle"></h2>
        <div class="lp-path" id="path" aria-hidden="true">
            <span class="lp-path__stop"></span><span class="lp-path__stop"></span><span class="lp-path__stop"></span>
            <img class="lp-path__walker" src="{{ asset('images/play/Animal-1-1-505x1024.png') }}" alt="">
        </div>
        <div class="lp-fn__steps">
            <article class="lp-fn__step lp-fn__step--yellow">
                <span class="lp-fn__num">1</span>
                <h3 data-i18n="site.for.s1"></h3>
                <p data-i18n="site.for.s1Text"></p>
            </article>
            <article class="lp-fn__step lp-fn__step--blue">
                <span class="lp-fn__num">2</span>
                <h3 data-i18n="site.for.s2"></h3>
                <p data-i18n="site.for.s2Text"></p>
            </article>
            <article class="lp-fn__step lp-fn__step--green">
                <span class="lp-fn__num">3</span>
                <h3 data-i18n="site.for.s3"></h3>
                <p data-i18n="site.for.s3Text"></p>
            </article>
        </div>

        <div class="lp-endband">
            <p data-i18n="site.for.endTitle"></p>
            <a href="/register" class="lp-btn" data-signed-in-href="{home}" data-i18n="site.for.join"></a>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
const statsBox = document.getElementById('stats');
const calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

// the numbers count up once, when the cubes come into view
function countUp(totals) {
    const show = (share) => totals.forEach(([id, total, unit]) => {
        document.getElementById(id).textContent = Math.round(total * share) + unit;
    });
    if (calm || !('IntersectionObserver' in window)) return show(1);

    show(0);
    const seen = new IntersectionObserver((entries) => {
        if (!entries[entries.length - 1].isIntersecting) return;
        seen.disconnect();
        const start = performance.now();
        const tick = (now) => {
            const share = Math.min((now - start) / 1400, 1);
            show(share);
            if (share < 1) requestAnimationFrame(tick);
        };
        requestAnimationFrame(tick);
        setTimeout(() => show(1), 1600); // in case frames are paused
    });
    seen.observe(statsBox);
}

// the rabbit walks the road as the page scrolls
const path = document.getElementById('path');
function walk() {
    const top = path.getBoundingClientRect().top;
    const share = Math.min(Math.max((innerHeight * 0.9 - top) / (innerHeight * 0.55), 0), 1);
    path.style.setProperty('--walk', share.toFixed(3));
}
addEventListener('scroll', walk, { passive: true });
addEventListener('resize', walk);
walk();

async function load() {
    const { ok, data } = await siteFetch('/stats');

    // The numbers are a bonus: the page works without them
    if (!ok) return;

    statsBox.hidden = false;
    countUp([
        ['statNurseries', data.nurseries, ''],
        ['statParents', data.parents, ''],
        ['statReviews', data.reviews, ''],
        ['statCommission', Number(data.commission_rate), '%'],
    ]);
    walk();
}

load();
</script>
@endpush
