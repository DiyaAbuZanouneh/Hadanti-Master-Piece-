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
                </tr>
            </thead>
            <tbody id="tbody"></tbody>
        </table>
    </div>

    <p class="muted" id="emptyMsg" data-i18n="parent.search.empty" hidden></p>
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
            cell(distance)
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

document.addEventListener('langchange', () => {
    render();
    if (pageErrorKey) pageError.textContent = t(pageErrorKey);
});

loadChildren();
search();
</script>
@endpush