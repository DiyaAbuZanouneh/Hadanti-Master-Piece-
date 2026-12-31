@extends('site.layout')

@section('title_key', 'site.nurseries.title')
@section('subtitle_key', 'site.nurseries.subtitle')

@section('content')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css"
    integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="anonymous">
<section class="lp-section lp-nurseries">
    <div class="lp-wrap">
        <div class="lp-filterbox">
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
        <div class="lp-filterbox__row">
            <div class="lp-regions" id="regionChips"></div>
            <button type="button" class="lp-clear" id="clearBtn" data-i18n="site.nurseries.clear" hidden></button>
        </div>
        </div>

        <p class="lp-alert" id="pageError" hidden></p>
        <div class="lp-find" id="find">
            <div class="lp-find__list" id="grid"></div>
            <div class="lp-find__map" id="map" dir="ltr"></div>
        </div>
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
<script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js"
    integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin="anonymous"></script>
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

const PALS = ['ani-02.png', 'ani-04-525x1024.png', 'Animal-1-1-505x1024.png', 'Animal-11.png'];

function hhmm(time) {
    return time ? time.slice(0, 5) : '';
}

// Western digits and two decimals on this page, like the hours and ratings beside them
function priceLine(labelKey, value, extra = '') {
    const line = mk('div', 'lp-price' + extra);
    const amount = Number(value).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    line.append(mk('span', '', t(labelKey)), mk('strong', '', amount + ' ' + t('site.currency')));
    return line;
}

// one pin per nursery, showing its monthly price
let map = null;
let pinLayer = null;
const pins = new Map();

if (window.L) {
    map = L.map('map', { scrollWheelZoom: false }).setView([31.9539, 35.9106], 8);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(map);
    pinLayer = L.layerGroup().addTo(map);
} else {
    // the map library did not load: the list takes the whole width
    document.getElementById('find').classList.add('lp-find--nomap');
}

function amount(value) {
    return Number(value).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function select(id, from) {
    grid.querySelectorAll('.lp-spot').forEach((el) => el.classList.toggle('is-active', el.dataset.id === String(id)));
    pins.forEach((pin, key) => {
        pin.getElement()?.classList.toggle('is-active', key === id);
        pin.setZIndexOffset(key === id ? 1000 : 0);
    });
    if (from === 'pin') grid.querySelector('.lp-spot[data-id="' + id + '"]')?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    else if (map && pins.has(id)) map.panTo(pins.get(id).getLatLng());
}

function placePins() {
    if (!map) return;
    pinLayer.clearLayers();
    pins.clear();
    nurseries.filter((n) => n.lat !== null && n.lng !== null).forEach((n) => {
        const label = mk('span', '', amount(n.monthly_price) + ' ' + t('site.currency'));
        const icon = L.divIcon({ className: 'lp-pin', html: label.outerHTML, iconSize: [0, 0] });
        const pin = L.marker([Number(n.lat), Number(n.lng)], { icon, title: n.name, alt: n.name }).addTo(pinLayer);
        pin.on('click', () => select(n.id, 'pin'));
        pins.set(n.id, pin);
    });
    map.invalidateSize();
    if (pins.size) map.fitBounds(L.featureGroup([...pins.values()]).getBounds(), { padding: [60, 60], maxZoom: 13 });
}

// card pictures are fetched only when they get close to the screen
const nearScreen = 'IntersectionObserver' in window
    ? new IntersectionObserver((entries) => entries.forEach((entry) => {
        if (!entry.isIntersecting) return;
        entry.target.style.backgroundImage = entry.target.dataset.picture;
        nearScreen.unobserve(entry.target);
    }), { rootMargin: '300px' })
    : null;

function lazyBackground(node, url) {
    node.dataset.picture = 'url("' + url + '")';
    if (nearScreen) nearScreen.observe(node);
    else node.style.backgroundImage = node.dataset.picture;
}

function card(n) {
    const art = mk('div', 'lp-spot__art');
    const picture = pictureUrl(n.cover || n.logo);
    if (picture) {
        lazyBackground(art, picture);
    } else {
        // no photo yet: one of the site's animals
        art.classList.add('lp-spot__art--pal');
        lazyBackground(art, '/images/play/' + PALS[n.id % PALS.length]);
    }

    const rating = n.reviews_count > 0
        ? '★ ' + Number(n.reviews_avg_stars).toFixed(1) + ' · ' + fill('site.nurseries.reviews', { n: n.reviews_count })
        : t('site.nurseries.noReviews');

    const info = mk('div', 'lp-spot__info');
    info.append(
        mk('h3', '', n.name),
        mk('small', 'lp-muted', n.region || ''),
        mk('small', 'lp-rating', rating),
        mk('small', 'lp-muted', t('site.nurseries.hours') + ': ' + hhmm(n.start_time) + ' - ' + hhmm(n.end_time))
    );

    const book = mk('a', 'lp-btn', t('site.nurseries.book'));
    book.href = '/nursery/' + n.id;

    const side = mk('div', 'lp-spot__side');
    side.append(
        priceLine('site.nurseries.monthly', n.monthly_price, ' lp-price--main'),
        priceLine('site.nurseries.daily', n.daily_price),
        book
    );

    const item = mk('article', 'lp-spot');
    item.dataset.id = n.id;
    item.tabIndex = 0;
    item.append(art, info, side);
    item.addEventListener('mouseenter', () => select(n.id));
    item.addEventListener('focus', () => select(n.id));
    item.addEventListener('click', () => select(n.id));
    return item;
}

function render() {
    grid.replaceChildren(...nurseries.map(card));
    placePins();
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
    const info = mk('div', 'lp-spot__info');
    info.append(mk('span', 'skeleton'), mk('span', 'skeleton'), mk('span', 'skeleton'));
    const item = mk('article', 'lp-spot lp-spot--loading');
    item.append(mk('div', 'lp-spot__art skeleton'), info);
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
        pinLayer?.clearLayers();
        pageError.textContent = t('site.error');
        pageError.hidden = false;
        return;
    }

    pageError.hidden = true;
    clearBtn.hidden = !(qInput.value || regionSelect.value || minPrice.value || maxPrice.value || sortSelect.value !== 'name');
    // the cards pop in one after another the first time only
    if (!grid.dataset.shown) {
        grid.dataset.shown = '1';
        grid.classList.add('lp-pop');
        setTimeout(() => grid.classList.remove('lp-pop'), 1800);
    }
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

const clearBtn = document.getElementById('clearBtn');
clearBtn.addEventListener('click', () => {
    clearTimeout(timer);
    qInput.value = minPrice.value = maxPrice.value = regionSelect.value = '';
    sortSelect.value = 'name';
    renderRegions();
    reload();
});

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
