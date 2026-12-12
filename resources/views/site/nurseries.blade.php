@extends('site.layout')

@section('title_key', 'site.nurseries.title')
@section('subtitle_key', 'site.nurseries.subtitle')

@section('content')
<section class="lp-section">
    <div class="lp-wrap">
        <form class="lp-filters" id="filters">
            <input type="search" id="qInput" class="lp-input" maxlength="100">
            <select id="regionSelect" class="lp-input" aria-label="Region"></select>
            <select id="sortSelect" class="lp-input" aria-label="Sort">
                <option value="name" data-i18n="site.nurseries.sort.name"></option>
                <option value="price" data-i18n="site.nurseries.sort.price"></option>
                <option value="rating" data-i18n="site.nurseries.sort.rating"></option>
            </select>
            <input type="number" id="minPrice" class="lp-input" min="0" step="1" inputmode="numeric">
            <input type="number" id="maxPrice" class="lp-input" min="0" step="1" inputmode="numeric">
        </form>
        <div class="lp-regions" id="regionChips"></div>

        <p class="lp-alert" id="pageError" hidden></p>
        <div class="lp-cards lp-cards--3" id="grid"></div>
        <p class="lp-empty" id="emptyMsg" data-i18n="site.nurseries.empty" hidden></p>
        <a class="lp-btn empty-cta" href="/nurseries" data-i18n="empty.allNurseries"></a>

        <div class="lp-pager" id="pager" hidden>
            <button type="button" class="lp-btn lp-btn--ghost" id="prevBtn" data-i18n="site.nurseries.prev"></button>
            <span id="pageInfo"></span>
            <button type="button" class="lp-btn lp-btn--ghost" id="nextBtn" data-i18n="site.nurseries.next"></button>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
const grid = document.getElementById('grid');
const emptyMsg = document.getElementById('emptyMsg');
const pageError = document.getElementById('pageError');
const pager = document.getElementById('pager');
const qInput = document.getElementById('qInput');
const regionSelect = document.getElementById('regionSelect');
const sortSelect = document.getElementById('sortSelect');
const regionChips = document.getElementById('regionChips');
const minPrice = document.getElementById('minPrice');
const maxPrice = document.getElementById('maxPrice');

let page = 1;
let lastPage = 1;
let nurseries = [];
let regions = [];
let timer = null;

function hhmm(time) {
    return time ? time.slice(0, 5) : '';
}

function priceLine(labelKey, value) {
    const line = mk('div', 'lp-price');
    line.append(mk('span', '', t(labelKey)), mk('strong', '', money(value) + ' ' + t('site.currency')));
    return line;
}

function card(n) {
    const art = mk('div', 'lp-nursery__art');
    const picture = pictureUrl(n.cover || n.logo);
    if (picture) {
        art.style.backgroundImage = 'url("' + picture + '")';
    } else {
        art.textContent = '🏠';
    }

    const rating = n.reviews_count > 0
        ? '★ ' + Number(n.reviews_avg_stars).toFixed(1) + ' · ' + fill('site.nurseries.reviews', { n: n.reviews_count })
        : t('site.nurseries.noReviews');

    const book = mk('a', 'lp-btn', t('site.nurseries.book'));
    book.href = '/register';
    book.dataset.signedInHref = '/parent/nurseries?nursery=' + n.id;

    const body = mk('div', 'lp-nursery__body');
    body.append(
        mk('h3', '', n.name),
        mk('small', 'lp-muted', n.region || ''),
        mk('small', 'lp-rating', rating),
        mk('small', 'lp-muted', t('site.nurseries.hours') + ': ' + hhmm(n.start_time) + ' - ' + hhmm(n.end_time)),
        priceLine('site.nurseries.daily', n.daily_price),
        priceLine('site.nurseries.monthly', n.monthly_price),
        book
    );

    const item = mk('article', 'lp-card lp-nursery');
    item.append(art, body);
    return item;
}

function render() {
    grid.replaceChildren(...nurseries.map(card));
    emptyMsg.hidden = nurseries.length > 0;
    pager.hidden = lastPage <= 1;
    document.getElementById('pageInfo').textContent = fill('site.nurseries.page', { page, total: lastPage });
    document.getElementById('prevBtn').disabled = page <= 1;
    document.getElementById('nextBtn').disabled = page >= lastPage;
}

function renderRegions() {
    const current = regionSelect.value;
    regionSelect.replaceChildren(new Option(t('site.nurseries.allRegions'), ''));
    regions.forEach((region) => regionSelect.add(new Option(region, region)));
    regionSelect.value = current;

    // the areas are picked with chips; the select only holds the choice
    regionChips.replaceChildren(...[...regionSelect.options].map((option) => {
        const chip = mk('button', 'lp-region', option.textContent);
        chip.type = 'button';
        chip.setAttribute('aria-pressed', String(option.value === regionSelect.value));
        chip.addEventListener('click', () => {
            regionSelect.value = option.value;
            renderRegions();
            reload();
        });
        return chip;
    }));
}

function skeletonCard() {
    const body = mk('div', 'lp-nursery__body');
    body.append(mk('span', 'skeleton'), mk('span', 'skeleton'), mk('span', 'skeleton'));
    const item = mk('article', 'lp-card lp-nursery lp-nursery--loading');
    item.append(mk('div', 'lp-nursery__art skeleton'), body);
    return item;
}

function priceInputs() {
    minPrice.placeholder = t('site.nurseries.minPrice');
    maxPrice.placeholder = t('site.nurseries.maxPrice');
}

async function load() {
    const query = new URLSearchParams({ page, sort: sortSelect.value });
    if (qInput.value.trim()) query.set('q', qInput.value.trim());
    if (regionSelect.value) query.set('region', regionSelect.value);
    if (minPrice.value) query.set('min_price', Math.max(0, minPrice.value));
    if (maxPrice.value) query.set('max_price', Math.max(0, maxPrice.value));
    if (!grid.children.length) grid.append(skeletonCard(), skeletonCard(), skeletonCard());

    const { ok, data } = await siteFetch('/nurseries?' + query);

    if (!ok) {
        grid.replaceChildren();
        pageError.textContent = t('site.error');
        pageError.hidden = false;
        return;
    }

    pageError.hidden = true;
    nurseries = data.nurseries.data;
    lastPage = data.nurseries.last_page;
    regions = data.regions;
    renderRegions();
    render();

    // A signed-in visitor's buttons lead to their own page
    document.dispatchEvent(new Event('site-rendered'));
}

function reload() {
    page = 1;
    load();
}

qInput.addEventListener('input', () => {
    clearTimeout(timer);
    timer = setTimeout(reload, 350);
});
regionSelect.addEventListener('change', reload);
[minPrice, maxPrice].forEach((input) => input.addEventListener('input', () => {
    clearTimeout(timer);
    timer = setTimeout(reload, 500);
}));
sortSelect.addEventListener('change', reload);
document.getElementById('filters').addEventListener('submit', (e) => e.preventDefault());
document.getElementById('prevBtn').addEventListener('click', () => { page--; load(); });
document.getElementById('nextBtn').addEventListener('click', () => { page++; load(); });

document.addEventListener('langchange', () => {
    qInput.placeholder = t('site.nurseries.searchPlaceholder');
    priceInputs();
    renderRegions();
    render();
});

qInput.placeholder = t('site.nurseries.searchPlaceholder');
priceInputs();
renderRegions();

// A link from the footer can ask for one area
const wanted = new URLSearchParams(location.search).get('region');
if (wanted) {
    regions = [wanted];
    renderRegions();
    regionSelect.value = wanted;
}

load();
</script>
@endpush
