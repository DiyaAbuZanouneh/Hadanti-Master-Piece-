@extends('site.layout')

@section('title_key', 'site.nursery.title')
@section('subtitle_key', 'site.nursery.subtitle')

@section('content')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css"
    integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="anonymous">
<section class="lp-section lp-profile">
    <div class="lp-wrap">
        <p class="lp-alert" id="pageError" hidden></p>

        <div id="content" hidden>
            <div class="lp-profile__top">
                <div class="lp-profile__cover" id="cover"></div>
                <aside class="lp-profile__box">
                    <p class="lp-rating" id="rating"></p>
                    <p id="hours"></p>
                    <div id="prices"></div>
                    <a class="lp-btn" id="bookLink" data-i18n="site.nurseries.book"></a>
                </aside>
            </div>

            <div class="lp-profile__block" id="aboutBlock">
                <h2 data-i18n="site.nursery.about"></h2>
                <p id="about"></p>
            </div>

            <div class="lp-profile__block" id="ownerBlock" hidden>
                <h2 data-i18n="site.nursery.owner"></h2>
                <div class="lp-profile__cards" id="owner"></div>
            </div>

            <div class="lp-profile__block" id="galleryBlock" hidden>
                <h2 data-i18n="site.nursery.gallery"></h2>
                <div class="lp-profile__gallery" id="gallery"></div>
            </div>

            <div class="lp-profile__block" id="teachersBlock" hidden>
                <h2 data-i18n="site.nursery.teachers"></h2>
                <div class="lp-profile__cards" id="teachers"></div>
            </div>

            <div class="lp-profile__block" id="reviewsBlock" hidden>
                <h2 data-i18n="site.nursery.reviews"></h2>
                <div class="lp-profile__cards" id="reviews"></div>
                <p class="lp-muted" id="noReviews" data-i18n="site.nurseries.noReviews" hidden></p>
            </div>

            <div class="lp-profile__block" id="locationBlock">
                <h2 data-i18n="site.nursery.location"></h2>
                <p id="address"></p>
                <div class="lp-profile__map" id="map" dir="ltr"></div>
            </div>

            <p class="lp-endband" id="guestNote" hidden>
                <span data-i18n="site.nursery.guest"></span>
                <a class="lp-btn" href="/login" id="loginLink" data-i18n="site.nursery.login"></a>
            </p>
        </div>
    </div>
</section>

<dialog class="lp-person" id="person" aria-labelledby="personName">
    <button type="button" class="lp-person__close" id="personClose" aria-label="Close">✕</button>
    <div id="personBody"></div>
</dialog>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js"
    integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin="anonymous"></script>
<script>
const id = Number(location.pathname.split('/').pop());
const token = localStorage.getItem('auth_token') || sessionStorage.getItem('auth_token');
let nursery = null;
let more = null; // gallery, teachers and reviews: signed in parents only
let visitor = !token;
let people = null; // the owner and the teachers, for every visitor

function amount(value) {
    return Number(value).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' ' + t('site.currency');
}

function price(key, value) {
    const row = mk('div', 'lp-price');
    row.append(mk('span', '', t(key)), mk('strong', '', amount(value)));
    return row;
}

async function asParent(path) {
    const res = await fetch('/api/parent' + path, { headers: { Accept: 'application/json', 'Accept-Language': localStorage.getItem('lang') === 'en' ? 'en' : 'ar', Authorization: 'Bearer ' + token } });
    return res.ok ? res.json() : null;
}

// the photo, or the first letter of the name when there is none
function avatar(person) {
    const box = mk('span', 'lp-avatar', person.photo ? '' : person.name.trim().charAt(0));
    if (person.photo) box.style.backgroundImage = 'url("' + pictureUrl(person.photo) + '")';
    return box;
}

function personCard(person, line, details) {
    const card = mk('button', 'lp-profile__card lp-personcard');
    card.type = 'button';
    card.append(avatar(person), mk('strong', '', person.name), mk('small', 'lp-muted', line));
    card.addEventListener('click', () => openPerson(person, line, details));
    return card;
}

function openPerson(person, line, details) {
    const name = mk('h2', '', person.name);
    name.id = 'personName';
    document.getElementById('personBody').replaceChildren(avatar(person), name, mk('p', 'lp-muted', line), ...details);
    document.getElementById('person').showModal();
}

// an empty part is left out instead of showing a bare title
function part(titleKey, text) {
    if (!text) return [];
    return [mk('h3', '', t(titleKey)), mk('p', '', text)];
}

function renderPeople() {
    if (!people) return;

    const owner = people.owner;
    const since = owner.since ? fill('site.nursery.since', { year: owner.since }) : '';
    document.getElementById('ownerBlock').hidden = false;
    document.getElementById('owner').replaceChildren(personCard(owner, t('site.nursery.ownerRole'), [
        ...part('site.nursery.about', nursery.description),
        ...part('site.nursery.runs', [nursery.name, since].filter(Boolean).join(' · ')),
    ]));

    document.getElementById('teachersBlock').hidden = !people.teachers.length;
    document.getElementById('teachers').replaceChildren(...people.teachers.map((teacher) => {
        const years = teacher.years_experience === null ? null : fill('parent.teachers.years', { years: teacher.years_experience });
        return personCard(teacher, teacher.classroom + ' · ' + teacher.age_group, [
            ...part('site.nursery.background', [teacher.specialization, teacher.qualification, years].filter(Boolean).join(' · ')),
            ...part('site.nursery.bio', teacher.bio),
            ...part('parent.teachers.certificates', teacher.certificates.map((c) => [c.title, c.issuer].filter(Boolean).join(' - ')).join('، ')),
        ]);
    }));
}

function render() {
    if (!nursery) return;
    renderPeople();

    const title = document.querySelector('.lp-pagehead h1');
    const sub = document.querySelector('.lp-pagehead p');
    title.removeAttribute('data-i18n');
    sub.removeAttribute('data-i18n');
    title.textContent = nursery.name;
    sub.textContent = nursery.region || '';
    document.title = nursery.name;

    const cover = document.getElementById('cover');
    const picture = pictureUrl(nursery.cover || nursery.logo);
    cover.style.backgroundImage = 'url("' + (picture || '/images/kids/sq-02-1024x1024.jpg') + '")';

    document.getElementById('rating').textContent = nursery.reviews_count > 0
        ? '★ ' + Number(nursery.reviews_avg_stars).toFixed(1) + ' · ' + fill('site.nurseries.reviews', { n: nursery.reviews_count })
        : t('site.nurseries.noReviews');
    document.getElementById('hours').textContent = t('site.nurseries.hours') + ': ' + nursery.start_time.slice(0, 5) + ' - ' + nursery.end_time.slice(0, 5);

    const prices = [];
    if (nursery.monthly_price) prices.push(price('site.nurseries.monthly', nursery.monthly_price));
    if (nursery.daily_price) prices.push(price('site.nurseries.daily', nursery.daily_price));
    document.getElementById('prices').replaceChildren(...prices);

    document.getElementById('aboutBlock').hidden = !nursery.description;
    document.getElementById('about').textContent = nursery.description || '';
    document.getElementById('address').textContent = [nursery.region, nursery.address].filter(Boolean).join(' · ');

    // a visitor signs up first and comes back here to book; another role cannot book
    const book = document.getElementById('bookLink');
    book.hidden = !visitor && !more;
    book.href = more ? '/parent/book?nursery=' + id : '/register';
    document.getElementById('guestNote').hidden = !visitor;

    if (!more) return;

    document.getElementById('galleryBlock').hidden = !more.gallery.length;
    document.getElementById('gallery').replaceChildren(...more.gallery.map((path) => {
        const link = mk('a');
        link.href = pictureUrl(path);
        link.target = '_blank';
        link.rel = 'noopener';
        const img = mk('img');
        img.src = link.href;
        img.alt = '';
        link.append(img);
        return link;
    }));

    document.getElementById('reviewsBlock').hidden = false;
    document.getElementById('noReviews').hidden = more.reviews.length > 0;
    document.getElementById('reviews').replaceChildren(...more.reviews.map((review) => {
        const card = mk('article', 'lp-profile__card');
        card.append(mk('strong', 'lp-rating', '★'.repeat(review.stars)), mk('small', 'lp-muted', review.author));
        if (review.comment) card.append(mk('p', '', review.comment));
        if (review.reply) card.append(mk('small', 'lp-muted', t('parent.review.reply') + ': ' + review.reply));
        return card;
    }));
}

function showMap() {
    const block = document.getElementById('map');
    if (!window.L || nursery.lat === null || nursery.lng === null) {
        block.hidden = true;
        return;
    }
    const point = [Number(nursery.lat), Number(nursery.lng)];
    const map = L.map(block, { scrollWheelZoom: false }).setView(point, 15);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(map);
    L.circleMarker(point, { radius: 11, color: '#fff', weight: 3, fillColor: '#ec774b', fillOpacity: 1 }).addTo(map);
}

async function load() {
    const { ok, data } = await siteFetch('/nurseries/' + id);

    if (!ok) {
        const error = document.getElementById('pageError');
        error.textContent = t('site.nursery.notFound');
        error.hidden = false;
        return;
    }

    nursery = data.nursery;
    document.getElementById('content').hidden = false;
    showMap();
    render();

    const answer = await siteFetch('/nurseries/' + id + '/people');
    if (answer.ok) {
        people = answer.data;
        render();
    }

    if (!token) return;

    const list = await asParent('/nurseries');
    if (!list) return;

    const reviews = await asParent('/nurseries/' + id + '/reviews');
    more = {
        gallery: list.nurseries.find((item) => item.id === id)?.gallery ?? [],
        reviews: reviews?.data ?? [],
    };
    render();
}

// remembered, so signing in or up brings the parent back to this nursery
function remember() {
    if (visitor) localStorage.setItem('book_nursery', JSON.stringify({ id, at: Date.now() }));
}
document.getElementById('bookLink').addEventListener('click', remember);
document.getElementById('loginLink').addEventListener('click', remember);

const person = document.getElementById('person');
document.getElementById('personClose').addEventListener('click', () => person.close());
// a click on the dimmed area around the window closes it
person.addEventListener('click', (e) => { if (e.target === person) person.close(); });

document.addEventListener('langchange', () => {
    person.close();
    render();
});
load();
</script>
@endpush
