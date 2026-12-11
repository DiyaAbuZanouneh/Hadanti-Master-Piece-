@extends('site.layout')

@section('title_key', 'site.pricing.title')
@section('subtitle_key', 'site.pricing.subtitle')

@section('content')
<section class="lp-section lp-pp-section">
    <img class="lp-deco lp-deco--bee" src="{{ asset('images/play/Animal-11.png') }}" alt="" aria-hidden="true">
    <img class="lp-deco lp-deco--giraffe" src="{{ asset('images/play/ani-04-525x1024.png') }}" alt="" aria-hidden="true">
    <div class="lp-wrap">
        <p class="lp-alert" id="pageError" hidden></p>
        <p class="lp-empty" id="emptyMsg" data-i18n="site.pricing.empty" hidden></p>

        <div id="content" hidden>
            <div class="lp-pp">
                <article class="lp-pp__card">
                    <img src="{{ asset('images/play/ico-04.png') }}" alt="" aria-hidden="true">
                    <h3 data-i18n="site.pricing.daily"></h3>
                    <div class="lp-plan__price"><small data-i18n="site.pricing.from"></small> <strong id="dailyMin"></strong></div>
                    <p id="dailyRange"></p>
                    <p id="dailyAvg"></p>
                </article>

                <article class="lp-pp__card lp-pp__card--hot">
                    <img src="{{ asset('images/play/ico-09.png') }}" alt="" aria-hidden="true">
                    <h3 data-i18n="site.pricing.monthly"></h3>
                    <div class="lp-plan__price"><small data-i18n="site.pricing.from"></small> <strong id="monthlyMin"></strong></div>
                    <p id="monthlyRange"></p>
                    <p id="monthlyAvg"></p>
                </article>
            </div>

            <p class="lp-note" id="basedOn"></p>

            <h2 class="lp-pp__title" data-i18n="site.pricing.cheapest"></h2>
            <div class="lp-pp__grid" id="cheapest"></div>

            <h2 class="lp-pp__title" data-i18n="site.pricing.policyTitle"></h2>
            <div class="lp-pp__policy">
                <ul class="lp-list" id="policyList"></ul>
                <p class="lp-muted" id="policyText"></p>
            </div>

            <p class="lp-note" data-i18n="site.pricing.note"></p>

            <div class="lp-actions">
                <a href="/nurseries" class="lp-btn" data-i18n="site.pricing.browse"></a>
            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
let pricing = null;

function renderRange(prefix, summary) {
    document.getElementById(prefix + 'Min').textContent = money(summary.min) + ' ' + t('site.currency');
    document.getElementById(prefix + 'Range').textContent = fill('site.pricing.range', { min: money(summary.min), max: money(summary.max) });
    document.getElementById(prefix + 'Avg').textContent = fill('site.pricing.avg', { avg: money(summary.avg) });
}

function render() {
    if (!pricing) return;

    const empty = pricing.nurseries_count === 0;
    document.getElementById('emptyMsg').hidden = !empty;
    document.getElementById('content').hidden = empty;
    if (empty) return;

    renderRange('daily', pricing.daily);
    renderRange('monthly', pricing.monthly);
    document.getElementById('basedOn').textContent = fill('site.pricing.basedOn', { n: pricing.nurseries_count });

    document.getElementById('cheapest').replaceChildren(...pricing.cheapest.map((n) => {
        const item = mk('article', 'lp-pp__card');
        const price = mk('div', 'lp-price');
        price.append(mk('span', '', t('site.nurseries.monthly')), mk('strong', '', money(n.monthly_price) + ' ' + t('site.currency')));
        item.append(mk('h3', '', n.name), mk('small', 'lp-muted', n.region || ''), price);
        return item;
    }));

    const policy = pricing.policy;
    document.getElementById('policyList').replaceChildren(
        mk('li', '', fill('site.pricing.policyFull', { days: policy.full_refund_days })),
        mk('li', '', fill('site.pricing.policyPartial', { percent: policy.partial_refund_percent })),
        mk('li', '', t('site.pricing.policyNone'))
    );
    document.getElementById('policyText').textContent = policy.description || '';
}

async function load() {
    const { ok, data } = await siteFetch('/pricing');

    if (!ok) {
        const error = document.getElementById('pageError');
        error.textContent = t('site.error');
        error.hidden = false;
        return;
    }

    pricing = data;
    render();
}

document.addEventListener('langchange', render);
load();
</script>
@endpush
