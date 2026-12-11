@extends('site.layout')

@section('title_key', 'site.for.title')
@section('subtitle_key', 'site.for.subtitle')

@section('content')
<section class="lp-section lp-fn">
    <img class="lp-deco lp-deco--bunny2" src="{{ asset('images/play/Animal-5-791x1024.png') }}" alt="" aria-hidden="true">
    <div class="lp-wrap">
        <div class="lp-actions lp-actions--start">
            <a href="/register" class="lp-btn lp-btn--aqua" data-signed-in-href="{home}" data-i18n="site.for.join"></a>
        </div>

        <div class="lp-fn__stats lp-gap" id="stats" hidden>
            <article class="lp-fn__stat">
                <strong id="statNurseries">-</strong>
                <span data-i18n="site.for.stat.nurseries"></span>
            </article>
            <article class="lp-fn__stat">
                <strong id="statParents">-</strong>
                <span data-i18n="site.for.stat.parents"></span>
            </article>
            <article class="lp-fn__stat">
                <strong id="statReviews">-</strong>
                <span data-i18n="site.for.stat.reviews"></span>
            </article>
            <article class="lp-fn__stat">
                <strong id="statCommission">-</strong>
                <span data-i18n="site.for.stat.commission"></span>
            </article>
        </div>
    </div>
</section>

<section class="lp-section lp-section--alt lp-fn">
    <img class="lp-deco lp-deco--giraffe" src="{{ asset('images/play/ani-04-525x1024.png') }}" alt="" aria-hidden="true">
    <div class="lp-wrap lp-prog">
        <div class="lp-prog__head">
            <h2 class="lp-prog__title" data-i18n="site.for.benefitsTitle"></h2>
            <p class="lp-prog__sub" data-i18n="site.for.subtitle"></p>
        </div>
            <article class="lp-prog__card">
                <img src="{{ asset('images/play/ico-05.png') }}" alt="" aria-hidden="true">
                <h3 data-i18n="site.for.b1"></h3>
                <p data-i18n="site.for.b1Text"></p>
            </article>
            <article class="lp-prog__card">
                <img src="{{ asset('images/play/ico-06.png') }}" alt="" aria-hidden="true">
                <h3 data-i18n="site.for.b2"></h3>
                <p data-i18n="site.for.b2Text"></p>
            </article>
            <article class="lp-prog__card">
                <img src="{{ asset('images/play/ico-07.png') }}" alt="" aria-hidden="true">
                <h3 data-i18n="site.for.b3"></h3>
                <p data-i18n="site.for.b3Text"></p>
            </article>
            <article class="lp-prog__card">
                <img src="{{ asset('images/play/ico-04.png') }}" alt="" aria-hidden="true">
                <h3 data-i18n="site.for.b4"></h3>
                <p data-i18n="site.for.b4Text"></p>
            </article>
        <article class="lp-prog__card lp-prog__card--join">
            <img src="{{ asset('images/play/ico-09.png') }}" alt="" aria-hidden="true">
            <h3 data-i18n="site.for.stepsTitle"></h3>
            <a class="lp-prog__btn" href="/register" data-signed-in-href="{home}" data-i18n="site.for.join"></a>
        </article>
    </div>
</section>

<section class="lp-section lp-fn">
    <img class="lp-deco lp-deco--bee" src="{{ asset('images/play/Animal-11.png') }}" alt="" aria-hidden="true">
    <div class="lp-wrap">
        <h2 class="lp-prog__title" data-i18n="site.for.stepsTitle"></h2>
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

        <div class="lp-actions">
            <a href="/register" class="lp-btn lp-btn--green" data-signed-in-href="{home}" data-i18n="site.for.join"></a>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
async function load() {
    const { ok, data } = await siteFetch('/stats');

    // The numbers are a bonus: the page works without them
    if (!ok) return;

    document.getElementById('statNurseries').textContent = data.nurseries;
    document.getElementById('statParents').textContent = data.parents;
    document.getElementById('statReviews').textContent = data.reviews;
    document.getElementById('statCommission').textContent = data.commission_rate + '%';
    document.getElementById('stats').hidden = false;
}

load();
</script>
@endpush
