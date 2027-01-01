@extends('site.layout')

@section('title_key', 'site.nurseries.title')
@section('subtitle_key', 'site.nurseries.subtitle')

@section('content')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css"
    integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="anonymous">
<section class="lp-section lp-nurseries">
    <div class="lp-wrap">
        <div class="lp-findbar">
        <form class="lp-filters" id="filters">
            <label class="lp-findbar__field lp-findbar__field--name">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7" /><path d="m20 20-3.5-3.5" /></svg>
                <input type="search" id="qInput" maxlength="100">
            </label>
            <label class="lp-findbar__field lp-findbar__field--area">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-7-5.6-7-11a7 7 0 0 1 14 0c0 5.4-7 11-7 11z" /><circle cx="12" cy="10" r="2.5" /></svg>
                <select id="areaSelect" aria-label="Area"></select>
            </label>
        </form>
        <div class="lp-filterbox__row">
            <div class="lp-regions" id="ageChips" role="group" aria-labelledby="ageLabel">
                <span class="lp-muted" id="ageLabel" data-i18n="site.nurseries.age"></span>
            </div>
            <button type="button" class="lp-clear" id="clearBtn" data-i18n="site.nurseries.clear" hidden></button>
        </div>
        </div>

        <p class="lp-alert" id="pageError" hidden></p>
        <p class="lp-muted" id="closestNote" data-i18n="site.nurseries.closest" hidden></p>
        <p class="lp-muted" id="locationNote" data-i18n="site.map.noLocation" hidden></p>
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
<script src="{{ asset('js/trip.js') }}"></script>
<script>
const grid = document.getElementById('grid');
const emptyMsg = document.getElementById('emptyMsg');
const pageError = document.getElementById('pageError');
const pager = document.getElementById('pager');
const qInput = document.getElementById('qInput');
const areaSelect = document.getElementById('areaSelect');
const ageChips = document.getElementById('ageChips');
const closestNote = document.getElementById('closestNote');

let page = 1;
let lastPage = 1;
let nurseries = [];
let areas = [];
let ageGroups = [];
let ageGroup = '';
let latestLoad = 0;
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
// lines are drawn on a canvas: the site's icon rule would shrink an svg layer to 20px
let lineLayer = null;

if (window.L) {
    map = L.map('map', { scrollWheelZoom: false, zoomSnap: 0.25 }).setView([31.9539, 35.9106], 8);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(map);
    pinLayer = L.layerGroup().addTo(map);
    lineLayer = L.canvas({ padding: 0.5 });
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
    lines.forEach((line) => line.setStyle(ROUTE_STYLE));
    const chosen = lines.get(id);
    if (chosen) chosen.setStyle({ color: '#ec774b', weight: 6, opacity: 1 }).bringToFront();
    if (from === 'pin') grid.querySelector('.lp-spot[data-id="' + id + '"]')?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    else if (map && pins.has(id)) map.panTo(pins.get(id).getLatLng());
}

// the visitor's own spot, once the browser is allowed to tell it
let me = null;
let latestRoute = 0;

// the pin carries the name only; the driving time sits on the line to it
function pinIcon(n) {
    return L.divIcon({ className: 'lp-pin', html: mk('span', '', n.name).outerHTML, iconSize: [0, 0] });
}

// nursery id => the road from the visitor to it
const lines = new Map();
const ROUTE_STYLE = { color: '#2f6fd6', weight: 4, opacity: 0.75 };

function placePins() {
    if (!map) return;
    pinLayer.clearLayers();
    pins.clear();
    lines.clear();
    const placed = nurseries.filter((n) => n.lat !== null && n.lng !== null);

    placed.forEach((n) => {
        const pin = L.marker([Number(n.lat), Number(n.lng)], { icon: pinIcon(n), title: n.name, alt: n.name }).addTo(pinLayer);
        pin.on('click', () => select(n.id, 'pin'));
        pins.set(n.id, pin);
    });

    if (me) {
        const icon = L.divIcon({ className: 'lp-me', html: mk('b', '', t('site.map.you')).outerHTML, iconSize: [0, 0] });
        L.marker(me, { icon, title: t('site.map.you'), alt: t('site.map.you'), zIndexOffset: 2000 }).addTo(pinLayer);
    }

    map.invalidateSize();
    const points = [...pins.values()].map((pin) => pin.getLatLng());
    if (me) points.push(L.latLng(me));
    if (points.length) map.fitBounds(L.latLngBounds(points), { padding: [110, 50], maxZoom: 14 });

    showTimes(placed);
}

async function showTimes(placed) {
    const current = ++latestRoute;
    if (!me) return;

    await Promise.all(placed.map(async (n) => {
        const { minutes, path, onRoads } = await trip.route(me, [Number(n.lat), Number(n.lng)]);
        // the list changed while the answer was on its way
        if (current !== latestRoute) return;

        // dashed when it is only a straight guess
        lines.set(n.id, L.polyline(path, { ...ROUTE_STYLE, dashArray: onRoads ? null : '8 6', interactive: false, renderer: lineLayer }).addTo(pinLayer));

        L.tooltip({ permanent: true, direction: 'center', className: 'lp-trip' })
            // nearer the nursery than the visitor, where the roads have spread apart
            .setLatLng(path.length > 2 ? path[Math.floor(path.length * 0.65)] : [(me[0] + path[1][0]) / 2, (me[1] + path[1][1]) / 2])
            .setContent(t('site.map.minutes').replace('{n}', minutes))
            .addTo(pinLayer);
    }));
}

function findMe() {
    const note = document.getElementById('locationNote');
    if (!map) return;
    if (!navigator.geolocation) {
        note.hidden = false;
        return;
    }

    navigator.geolocation.getCurrentPosition((position) => {
        me = trip.roundPoint(position.coords.latitude, position.coords.longitude);
        reload();
    }, () => { note.hidden = false; }, { timeout: 10000, maximumAge: 300000 });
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
        mk('small', 'lp-muted', [n.area && areaName(n.area), n.region].filter(Boolean).join(getLang() === 'en' ? ', ' : '، ')),
        mk('small', 'lp-rating', rating),
        mk('small', 'lp-muted', t('site.nurseries.hours') + ': ' + hhmm(n.start_time) + ' - ' + hhmm(n.end_time))
    );

    const book = mk('a', 'lp-btn', t('site.nurseries.view'));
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

// one chip for each age group, picking one searches at once
function renderAges() {
    const chips = [{ id: '', name: t('site.nurseries.anyAge') }, ...ageGroups].map((group) => {
        const chip = mk('button', 'lp-region', group.name);
        chip.type = 'button';
        chip.setAttribute('aria-pressed', String(String(group.id) === ageGroup));
        chip.addEventListener('click', () => {
            ageGroup = String(group.id);
            renderAges();
            reload();
        });
        return chip;
    });
    ageChips.replaceChildren(document.getElementById('ageLabel'), ...chips);
}

function skeletonCard() {
    const info = mk('div', 'lp-spot__info');
    info.append(mk('span', 'skeleton'), mk('span', 'skeleton'), mk('span', 'skeleton'));
    const item = mk('article', 'lp-spot lp-spot--loading');
    item.append(mk('div', 'lp-spot__art skeleton'), info);
    return item;
}

// the area in the reader's language
function areaName(area) {
    return getLang() === 'en' && area.name_en ? area.name_en : area.name;
}

function renderAreas() {
    const chosen = areaSelect.value;
    areaSelect.replaceChildren(
        new Option(t('site.nurseries.allAreas'), ''),
        ...areas.map((area) => new Option(areaName(area), area.id))
    );
    areaSelect.value = chosen;
}

async function load() {
    const query = new URLSearchParams({ page });
    if (me) {
        query.set('lat', me[0]);
        query.set('lng', me[1]);
    }
    if (qInput.value.trim()) query.set('q', qInput.value.trim());
    if (ageGroup) query.set('age_group', ageGroup);
    if (areaSelect.value) query.set('area', areaSelect.value);
    if (!grid.children.length) grid.append(skeletonCard(), skeletonCard(), skeletonCard());

    const request = ++latestLoad;
    const { ok, data } = await siteFetch('/nurseries?' + query);

    // a newer letter was typed while this answer was on its way
    if (request !== latestLoad) return;

    if (!ok) {
        grid.replaceChildren();
        pinLayer?.clearLayers();
        // an empty map box under the message would only be blank space
        document.getElementById('find').hidden = true;
        pageError.textContent = t('site.error');
        pageError.hidden = false;
        return;
    }

    pageError.hidden = true;
    document.getElementById('find').hidden = false;
    clearBtn.hidden = !(qInput.value || areaSelect.value || ageGroup);
    closestNote.hidden = !data.closest;
    // the cards pop in one after another the first time only
    if (!grid.dataset.shown) {
        grid.dataset.shown = '1';
        grid.classList.add('lp-pop');
        setTimeout(() => grid.classList.remove('lp-pop'), 1800);
    }
    nurseries = data.nurseries.data;
    lastPage = data.nurseries.last_page;
    areas = data.areas;
    renderAreas();
    ageGroups = data.age_groups;
    renderAges();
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
    qInput.value = areaSelect.value = ageGroup = '';
    renderAges();
    reload();
});

qInput.addEventListener('input', () => {
    clearTimeout(timer);
    timer = setTimeout(reload, 250);
});
areaSelect.addEventListener('change', reload);
document.getElementById('filters').addEventListener('submit', (e) => e.preventDefault());
document.getElementById('prevBtn').addEventListener('click', () => { page--; load(); });
document.getElementById('nextBtn').addEventListener('click', () => { page++; load(); });

document.addEventListener('langchange', () => {
    qInput.placeholder = t('site.nurseries.searchPlaceholder');
    renderAreas();
    renderAges();
    render();
});

qInput.placeholder = t('site.nurseries.searchPlaceholder');
renderAreas();
renderAges();

load();
findMe();
</script>
@endpush
