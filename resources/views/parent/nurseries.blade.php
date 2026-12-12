@extends('parent.layouts.app')

@section('title_key', 'parent.nav.search')

@section('content')
<div class="alert" id="pageError" hidden></div>

<div class="card card--section">
    <form id="form">
        <div class="form-group">
            <label for="childSelect" data-i18n="parent.search.child"></label>
            <select id="childSelect" class="input">
                <option value="" data-i18n="parent.search.anyAge"></option>
            </select>
        </div>

        <div class="form-group">
            <label for="region" data-i18n="owner.field.region"></label>
            <input type="text" id="region" class="input" maxlength="100">
        </div>

        <div class="form-group">
            <label for="from" data-i18n="parent.search.from"></label>
            <input type="time" id="from" class="input">
        </div>

        <div class="form-group">
            <label for="to" data-i18n="parent.search.to"></label>
            <input type="time" id="to" class="input">
        </div>

        <div class="modal__actions">
            <button type="submit" id="searchBtn" class="btn" data-i18n="parent.search.submit"></button>
        </div>
    </form>
</div>

<div class="card" id="resultsCard" hidden>
    <p class="muted" id="noLocation" hidden>
        <a href="/parent/workplace" data-i18n="parent.search.noLocation"></a>
    </p>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th data-i18n="parent.search.name"></th>
                    <th data-i18n="nurseries.hours"></th>
                    <th data-i18n="owner.schedule.daily"></th>
                    <th data-i18n="owner.schedule.monthly"></th>
                    <th data-i18n="parent.search.distance"></th>
                    <th data-i18n="parent.search.rating"></th>
                    <th data-i18n="nurseries.col.actions"></th>
                </tr>
            </thead>
            <tbody id="tbody"></tbody>
        </table>
    </div>

    <p class="muted" id="emptyMsg" data-i18n="parent.search.empty" hidden></p>
</div>


<div class="modal" id="bookModal" hidden>
    <form class="modal__box" id="bookForm">
        <div class="modal__head">
            <h2 data-i18n="parent.book.title"></h2>
            <button type="button" id="closeBook" class="btn btn--ghost">✕</button>
        </div>

        <p><strong id="bookNursery"></strong></p>

        <div class="form-group">
            <label for="bookChild" data-i18n="teacher.today.child"></label>
            <select id="bookChild" class="input"></select>
        </div>


        <div class="form-group">
            <label for="bookType" data-i18n="parent.book.type"></label>
            <select id="bookType" class="input">
                <option value="daily" data-i18n="bookings.type.daily"></option>
                <option value="monthly" data-i18n="bookings.type.monthly"></option>
            </select>
        </div>

        <div id="bookDays" hidden>
            <div class="form-group">
                <label data-i18n="parent.book.days"></label>
                @foreach (['sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat'] as $day)
                <label>
                    <input type="checkbox" value="{{ $day }}">
                    <span data-i18n="parent.day.{{ $day }}"></span>
                </label>
                @endforeach
            </div>
        </div>

        <div class="form-group">
            <label for="bookDate" data-i18n="parent.book.date"></label>
            <input type="date" id="bookDate" class="input" required>
        </div>

        <div class="alert" id="bookError" hidden></div>

        <div class="modal__actions">
            <button type="submit" id="bookBtn" class="btn" data-i18n="parent.book.send"></button>
        </div>
    </form>
</div>

<div class="modal" id="reviewsModal" hidden>
    <div class="modal__box">
        <div class="modal__head">
            <h2 data-i18n="parent.reviews.title"></h2>
            <button type="button" id="closeReviews" class="btn btn--ghost">✕</button>
        </div>

        <p><strong id="reviewsNursery"></strong></p>

        <div class="alert" id="reviewsError" data-i18n="common.error" hidden></div>
        <div id="reviewsList"></div>

        <div class="modal__actions">
            <button type="button" id="moreReviews" class="btn btn--ghost" data-i18n="parent.notif.more" hidden></button>
        </div>
    </div>
</div>

<div class="modal" id="teachersModal" hidden>
    <div class="modal__box">
        <div class="modal__head">
            <h2 data-i18n="parent.teachers.title"></h2>
            <button type="button" id="closeTeachers" class="btn btn--ghost">✕</button>
        </div>

        <p><strong id="teachersNursery"></strong></p>

        <div class="alert" id="teachersError" data-i18n="common.error" hidden></div>
        <p class="muted" id="noTeachers" data-i18n="parent.teachers.empty" hidden></p>
        <div id="teachersList"></div>
    </div>
</div>

@endsection

@push('scripts')
<script>
const pageError = document.getElementById('pageError');
const form = document.getElementById('form');
const searchBtn = document.getElementById('searchBtn');
const childSelect = document.getElementById('childSelect');
const resultsCard = document.getElementById('resultsCard');
const tbody = document.getElementById('tbody');

// input id => query parameter
const FILTERS = {
    childSelect: 'child_id',
    region: 'region',
    from: 'from',
    to: 'to',
};

let result = null;
let pageErrorKey = null;

function showPageError(key) {
    pageErrorKey = key;
    pageError.textContent = t(key);
    pageError.hidden = false;
}

function hidePageError() {
    pageErrorKey = null;
    pageError.hidden = true;
}

function bookButton(nursery) {

    if (!nursery.daily_price && !nursery.monthly_price) {
        return '-';
    }

    const btn = el('button', 'btn', t('parent.book.button'));
    btn.type = 'button';
    btn.addEventListener('click', () => openBooking(nursery));
    return btn;
}

function actionsCell(nursery) {
    const teachers = el('button', 'btn btn--ghost', t('parent.teachers.button'));
    teachers.type = 'button';
    teachers.addEventListener('click', () => openTeachers(nursery));

    const book = bookButton(nursery);
    const box = el('div', 'actions');
    box.appendChild(teachers);
    if (book instanceof Node) box.appendChild(book);
    return box;
}

function ratingCell(nursery) {
    if (!nursery.reviews_count) return t('parent.reviews.none');

    const average = Number(nursery.reviews_avg_stars).toFixed(1);
    const btn = el('button', 'btn btn--ghost',
        t('parent.reviews.show').replace('{count}', nursery.reviews_count));
    btn.type = 'button';
    btn.addEventListener('click', () => openReviews(nursery));

    const box = el('div');
    box.append(el('strong', '', `★ ${average}`), btn);
    return box;
}

// Logo, name, description and a strip of gallery pictures
function nurseryCell(nursery, info) {
    const text = stacked(nursery.name, info);

    if (nursery.description) text.appendChild(el('div', 'nursery-desc', nursery.description));

    if (nursery.gallery.length) {
        const strip = el('div', 'gallery gallery--small');

        nursery.gallery.forEach((url) => {
            const link = el('a');
            link.href = photoUrl(url);
            link.target = '_blank';
            link.rel = 'noopener';

            const img = el('img');
            img.src = link.href;
            img.alt = '';
            link.appendChild(img);
            strip.appendChild(link);
        });

        text.appendChild(strip);
    }

    const box = el('div', 'nursery-cell');

    if (nursery.logo) {
        const logo = el('img', 'nursery-logo nursery-logo--small');
        logo.src = photoUrl(nursery.logo);
        logo.alt = '';
        box.appendChild(logo);
    }

    box.appendChild(text);
    return box;
}

function render() {
    if (!result) return;

    resultsCard.hidden = false;
    document.getElementById('noLocation').hidden = result.has_location;
    document.getElementById('emptyMsg').hidden = result.nurseries.length > 0;
    tbody.replaceChildren();

    result.nurseries.forEach((nursery) => {
        const info = [nursery.region, nursery.address, nursery.phone].filter(Boolean).join(' · ');
        const hours = `${nursery.start_time.slice(0, 5)} - ${nursery.end_time.slice(0, 5)}`;
        const distance = nursery.distance_km === null ?
            '-' :
            t('parent.search.km').replace('{km}', nursery.distance_km);

        const tr = el('tr');
        tr.append(
            cell(nurseryCell(nursery, info)),
            cell(hours),
            cell(nursery.daily_price),
            cell(nursery.monthly_price),
            cell(distance),
            cell(ratingCell(nursery)),
            cell(actionsCell(nursery))
        );
        tbody.appendChild(tr);
    });
}

async function search() {
    hidePageError();

    const params = new URLSearchParams();
    Object.entries(FILTERS).forEach(([id, name]) => {
        const value = document.getElementById(id).value.trim();
        if (value) params.set(name, value);
    });

    const clearSkeleton = skeletonRows(document.getElementById('tbody'));
    searchBtn.disabled = true;

    const {
        ok,
        data
    } = await apiFetch('/parent/nurseries?' + params);

    clearSkeleton();

    searchBtn.disabled = false;

    if (!ok) {
        showPageError('common.error');
        return;
    }

    result = data;
    render();
    openWanted();
}

// Arriving from "book" on the public page: open the form for that nursery, once
let wantedNursery = Number(new URLSearchParams(location.search).get('nursery')) || null;

function openWanted() {
    if (!wantedNursery) return;

    const nursery = result.nurseries.find((item) => item.id === wantedNursery);
    wantedNursery = null;
    // the children must be in the list before the form copies them
    if (nursery) childrenLoaded.then(() => openBooking(nursery));
}

async function loadChildren() {
    const {
        ok,
        data
    } = await apiFetch('/parent/children');

    if (!ok) return;

    data.children.forEach((child) => {
        const option = el('option', '', child.name);
        option.value = child.id;
        childSelect.appendChild(option);
    });
}

form.addEventListener('submit', (e) => {
    e.preventDefault();
    search();
});

const bookModal = document.getElementById('bookModal');
const bookForm = document.getElementById('bookForm');
const bookError = document.getElementById('bookError');
const bookChild = document.getElementById('bookChild');
const bookDate = document.getElementById('bookDate');
const bookBtn = document.getElementById('bookBtn');

const bookType = document.getElementById('bookType');

let selectedNursery = null;

function checkedDays() {
    return [...document.querySelectorAll('#bookDays input:checked')].map((input) => input.value);
}

function renderBookType() {
    const monthly = bookType.value === 'monthly';
    const price = monthly ? selectedNursery.monthly_price : selectedNursery.daily_price;

    document.getElementById('bookDays').hidden = !monthly;
    document.getElementById('bookNursery').textContent = `${selectedNursery.name} · ${price}`;
}

bookType.addEventListener('change', renderBookType);
let bookErrorKey = null;

function showBookError(key) {
    bookErrorKey = key;
    bookError.textContent = t(key);
    bookError.hidden = false;
}

function hideBookError() {
    bookErrorKey = null;
    bookError.hidden = true;
}

function openBooking(nursery) {
    bookForm.reset();
    hideBookError();
    selectedNursery = nursery;
    bookType.options[0].disabled = !nursery.daily_price;
    bookType.options[1].disabled = !nursery.monthly_price;
    bookType.value = nursery.daily_price ? 'daily' : 'monthly';
    renderBookType();
    // the same children as the search filter, without "all ages"
    bookChild.replaceChildren(...[...childSelect.options].slice(1).map((option) => option.cloneNode(true)));
    if (childSelect.value) bookChild.value = childSelect.value;

    bookDate.min = new Date().toLocaleDateString('en-CA');
    bookModal.hidden = false;
}

function closeBooking() {
    bookModal.hidden = true;
}

bookForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    hideBookError();

    if (!bookChild.value) {
        showBookError('parent.error.noChild');
        return;
    }


    if (bookType.value === 'monthly' && !checkedDays().length) {
        showBookError('parent.error.noDays');
        return;
    }

    bookBtn.disabled = true;

    const {
        ok,
        status,
        data
    } = await apiFetch('/parent/bookings', {
        method: 'POST',
        body: JSON.stringify({
            child_id: Number(bookChild.value),
            nursery_id: selectedNursery.id,
            date: bookDate.value,
            type: bookType.value,
            days: bookType.value === 'monthly' ? checkedDays() : undefined,
        }),
    });

    bookBtn.disabled = false;

    if (!ok) {
        const codeKeys = {
            nursery_unavailable: 'parent.error.nurseryUnavailable',
            age_mismatch: 'parent.error.ageMismatch',
            already_booked: 'parent.error.alreadyBooked',
        };
        const fallback = status === 422 ? 'owner.error.validation' : 'common.error';
        showBookError(codeKeys[data.code] ?? fallback);
        return;
    }

    closeBooking();
    flash('parent.flash.booked');
});

document.getElementById('closeBook').addEventListener('click', closeBooking);
bookModal.addEventListener('click', (e) => {
    if (e.target === bookModal) closeBooking();
});

const reviewsModal = document.getElementById('reviewsModal');
const reviewsList = document.getElementById('reviewsList');
const reviewsError = document.getElementById('reviewsError');
const moreReviews = document.getElementById('moreReviews');

let reviewsNurseryId = null;
let reviews = [];
let reviewsPage = 1;

function renderReviews() {
    reviewsList.replaceChildren(...reviews.map((review) => {
        const head = `${'★'.repeat(review.stars)} · ${review.author} · ${formatDate(review.created_at)}`;
        const box = el('div', 'form-group');
        box.appendChild(el('strong', '', head));

        if (review.comment) box.appendChild(el('p', '', review.comment));

        if (review.reply) {
            box.appendChild(el('small', 'cell-sub', `${t('parent.review.reply')}: ${review.reply}`));
        }

        return box;
    }));
}

async function loadReviews() {
    const id = reviewsNurseryId;
    reviewsError.hidden = true;
    moreReviews.disabled = true;

    const {
        ok,
        data
    } = await apiFetch(`/parent/nurseries/${id}/reviews?page=${reviewsPage}`);

    // another nursery was opened while this one was loading
    if (id !== reviewsNurseryId) return;

    moreReviews.disabled = false;

    if (!ok) {
        reviewsError.hidden = false;
        return;
    }

    reviews = reviews.concat(data.data);
    reviewsPage = data.current_page + 1;
    moreReviews.hidden = data.current_page >= data.last_page;
    renderReviews();
}

function openReviews(nursery) {
    reviewsNurseryId = nursery.id;
    reviews = [];
    reviewsPage = 1;
    moreReviews.hidden = true;
    renderReviews();
    document.getElementById('reviewsNursery').textContent = nursery.name;
    reviewsModal.hidden = false;
    loadReviews();
}

function closeReviews() {
    reviewsModal.hidden = true;
}

moreReviews.addEventListener('click', loadReviews);
document.getElementById('closeReviews').addEventListener('click', closeReviews);
reviewsModal.addEventListener('click', (e) => {
    if (e.target === reviewsModal) closeReviews();
});

const teachersModal = document.getElementById('teachersModal');
const teachersList = document.getElementById('teachersList');
const teachersError = document.getElementById('teachersError');
const noTeachers = document.getElementById('noTeachers');

let teachersNurseryId = null;
let teachers = null;

function teacherBox(teacher) {
    const box = el('div', 'form-group');
    box.appendChild(stacked(teacher.name, `${teacher.classroom} · ${teacher.age_group}`));

    const years = teacher.years_experience === null ?
        null :
        t('parent.teachers.years').replace('{years}', teacher.years_experience);
    const background = [teacher.specialization, teacher.qualification, years].filter(Boolean).join(' · ');

    if (background) box.appendChild(el('p', '', background));
    if (teacher.bio) box.appendChild(el('p', '', teacher.bio));

    if (teacher.certificates.length) {
        const list = teacher.certificates
            .map((certificate) => [certificate.title, certificate.issuer].filter(Boolean).join(' - '))
            .join('، ');
        box.appendChild(el('small', 'cell-sub', `${t('parent.teachers.certificates')}: ${list}`));
    }

    return box;
}

function renderTeachers() {
    noTeachers.hidden = !teachers || teachers.length > 0;
    teachersList.replaceChildren(...(teachers ?? []).map(teacherBox));
}

async function openTeachers(nursery) {
    teachersNurseryId = nursery.id;
    teachers = null;
    teachersError.hidden = true;
    renderTeachers();
    document.getElementById('teachersNursery').textContent = nursery.name;
    teachersModal.hidden = false;

    const {
        ok,
        data
    } = await apiFetch(`/parent/nurseries/${nursery.id}/teachers`);

    // another nursery was opened while this one was loading
    if (nursery.id !== teachersNurseryId) return;

    if (!ok) {
        teachersError.hidden = false;
        return;
    }

    teachers = data.teachers;
    renderTeachers();
}

function closeTeachers() {
    teachersModal.hidden = true;
}

document.getElementById('closeTeachers').addEventListener('click', closeTeachers);
teachersModal.addEventListener('click', (e) => {
    if (e.target === teachersModal) closeTeachers();
});

document.addEventListener('langchange', () => {
    render();
    renderReviews();
    renderTeachers();
    if (pageErrorKey) pageError.textContent = t(pageErrorKey);
    if (bookErrorKey) bookError.textContent = t(bookErrorKey);
});

const childrenLoaded = loadChildren();
search();
</script>
@endpush