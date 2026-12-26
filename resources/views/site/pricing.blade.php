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
            <div class="lp-calc">
                <h2 class="lp-calc__title" data-i18n="site.pricing.calc"></h2>
                <div class="lp-calc__controls">
                    <div class="lp-calc__tabs">
                        <button type="button" data-kind="monthly" aria-pressed="true" data-i18n="site.pricing.monthly"></button>
                        <button type="button" data-kind="daily" aria-pressed="false" data-i18n="site.pricing.daily"></button>
                    </div>
                    <div class="lp-calc__count">
                        <span data-i18n="site.pricing.children"></span>
                        <button type="button" id="lessBtn">−</button>
                        <output id="childCount" aria-live="polite">1</output>
                        <button type="button" id="moreBtn">+</button>
                    </div>
                </div>
                <div class="lp-calc__results" aria-live="polite">
                    <div class="lp-calc__box lp-calc__box--low"><span data-i18n="site.pricing.low"></span><strong id="calcMin"></strong></div>
                    <div class="lp-calc__box lp-calc__box--mid"><span data-i18n="site.pricing.mid"></span><strong id="calcAvg"></strong></div>
                    <div class="lp-calc__box lp-calc__box--high"><span data-i18n="site.pricing.high"></span><strong id="calcMax"></strong></div>
                </div>
                <p class="lp-note" id="basedOn"></p>
            </div>

            <h2 class="lp-pp__title" data-i18n="site.pricing.cheapest"></h2>
            <ol class="lp-podium" id="cheapest"></ol>

            <h2 class="lp-pp__title" data-i18n="site.pricing.policyTitle"></h2>
            <ol class="lp-timeline" id="policyList"></ol>
            <p class="lp-muted lp-timeline__text" id="policyText"></p>
            <p class="lp-note" data-i18n="site.pricing.note"></p>

            <div class="lp-endband">
                <p data-i18n="site.pricing.endTitle"></p>
                <a href="/nurseries" class="lp-btn" data-i18n="site.pricing.browse"></a>
            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
let pricing = null;
let kind = 'monthly';
let children = 1;

// Western digits and two decimals, the same as the nurseries page
function amount(value) {
    return Number(value).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' ' + t('site.currency');
}

function renderCalc() {
    const summary = pricing[kind];
    [['calcMin', summary.min], ['calcAvg', summary.avg], ['calcMax', summary.max]].forEach(([id, value]) => {
        document.getElementById(id).textContent = amount(value * children);
    });
    document.getElementById('childCount').textContent = children;
    document.getElementById('lessBtn').disabled = children <= 1;
    document.getElementById('moreBtn').disabled = children >= 10;
    document.querySelectorAll('[data-kind]').forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.kind === kind)));
}

function render() {
    if (!pricing) return;

    const empty = pricing.nurseries_count === 0;
    document.getElementById('emptyMsg').hidden = !empty;
    document.getElementById('content').hidden = empty;
    if (empty) return;

    renderCalc();
    document.getElementById('basedOn').textContent = fill('site.pricing.basedOn', { n: pricing.nurseries_count });

    // the list arrives cheapest first; the stylesheet puts the first one in the middle
    document.getElementById('cheapest').replaceChildren(...pricing.cheapest.slice(0, 3).map((n, i) => {
        const card = mk('div', 'lp-podium__card');
        card.append(mk('h3', '', n.name), mk('small', 'lp-muted', n.region || ''), mk('strong', '', amount(n.monthly_price)), mk('small', 'lp-muted', t('site.nurseries.monthly')));
        const item = mk('li', 'lp-podium__item');
        item.append(card, mk('span', 'lp-podium__step', i + 1));
        return item;
    }));

    const policy = pricing.policy;
    const stops = [
        ['100%', fill('site.pricing.policyFull', { days: policy.full_refund_days })],
        [policy.partial_refund_percent + '%', fill('site.pricing.policyPartial', { percent: policy.partial_refund_percent })],
        ['0%', t('site.pricing.policyNone')],
    ];
    document.getElementById('policyList').replaceChildren(...stops.map(([percent, text]) => {
        const item = mk('li', 'lp-timeline__stop');
        item.append(mk('strong', '', percent), mk('p', '', text));
        return item;
    }));
    document.getElementById('policyText').textContent = policy.description || '';
}

document.querySelectorAll('[data-kind]').forEach((b) => b.addEventListener('click', () => { kind = b.dataset.kind; renderCalc(); }));
document.getElementById('lessBtn').addEventListener('click', () => { children--; renderCalc(); });
document.getElementById('moreBtn').addEventListener('click', () => { children++; renderCalc(); });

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
