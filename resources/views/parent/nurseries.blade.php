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
            <label for="bookDate" data-i18n="parent.book.date"></label>
            <input type="date" id="bookDate" class="input" required>
        </div>

        <div class="alert" id="bookError" hidden></div>

        <div class="modal__actions">
            <button type="submit" id="bookBtn" class="btn" data-i18n="parent.book.send"></button>
        </div>
    </form>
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
    if (!nursery.daily_price) return '-';

    const btn = el('button', 'btn', t('parent.book.button'));
    btn.type = 'button';
    btn.addEventListener('click', () => openBooking(nursery));
    return btn;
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
            cell(stacked(nursery.name, info)),
            cell(hours),
            cell(nursery.daily_price),
            cell(nursery.monthly_price),
            cell(distance),
            cell(bookButton(nursery))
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

    searchBtn.disabled = true;

    const {
        ok,
        data
    } = await apiFetch('/parent/nurseries?' + params);

    searchBtn.disabled = false;

    if (!ok) {
        showPageError('common.error');
        return;
    }

    result = data;
    render();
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

let bookNurseryId = null;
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
    bookNurseryId = nursery.id;
    bookForm.reset();
    hideBookError();
    document.getElementById('bookNursery').textContent = `${nursery.name} · ${nursery.daily_price}`;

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

    bookBtn.disabled = true;

    const {
        ok,
        status,
        data
    } = await apiFetch('/parent/bookings', {
        method: 'POST',
        body: JSON.stringify({
            child_id: Number(bookChild.value),
            nursery_id: bookNurseryId,
            date: bookDate.value,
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

document.addEventListener('langchange', () => {
    render();
    if (pageErrorKey) pageError.textContent = t(pageErrorKey);
    if (bookErrorKey) bookError.textContent = t(bookErrorKey);
});

loadChildren();
search();
</script>
@endpush