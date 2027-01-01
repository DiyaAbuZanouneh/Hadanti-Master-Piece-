@extends('admin.layouts.app')

@section('title_key', 'logs.title')

@section('content')
@include('admin.partials.page-cards', ['cards' => [['allLogs', 'clipboard', 'blue'], ['todayLogs', 'calendar', 'green'], ['weekLogs', 'chart', 'amber']]])
<div class="card">
    <div class="card__head">
        <h2 class="chart__title">
            <span data-i18n="logs.listTitle"></span>
            <span class="count-chip" id="totalCount" hidden></span>
        </h2>
    </div>

    <div class="list-bar">
    <form class="toolbar toolbar--row" id="filterForm">
        <div class="toolbar--search">
            <input type="search" id="searchInput" class="input toolbar__search" maxlength="100">
        </div>

        <div class="toolbar__field">
        <select id="groupFilter" class="input input--auto">
            <option value="" data-i18n="status.all"></option>
            <option value="nursery" data-i18n="logs.group.nursery"></option>
            <option value="user" data-i18n="logs.group.user"></option>
            <option value="booking" data-i18n="logs.group.booking"></option>
            <option value="ticket" data-i18n="logs.group.ticket"></option>
            <option value="review" data-i18n="logs.group.review"></option>
            <option value="age_group" data-i18n="logs.group.age_group"></option>
            <option value="area" data-i18n="logs.group.area"></option>
            <option value="payment_method" data-i18n="logs.group.payment_method"></option>
            <option value="faq" data-i18n="logs.group.faq"></option>
            <option value="contact_message" data-i18n="logs.group.contact_message"></option>
            <option value="commission_setting" data-i18n="logs.group.commission_setting"></option>
            <option value="cancellation_policy" data-i18n="logs.group.cancellation_policy"></option>
            <option value="cancellation_request" data-i18n="logs.group.cancellation_request"></option>
            <option value="profile" data-i18n="logs.group.profile"></option>
        </select>
        </div>

        <button type="submit" class="btn" data-i18n="common.search" hidden></button>
    </form>
    </div>

    <div class="alert" id="pageError" hidden></div>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th data-i18n="logs.col.date"></th>
                    <th data-i18n="logs.col.admin"></th>
                    <th data-i18n="logs.col.action"></th>
                    <th data-i18n="logs.col.subject"></th>
                    <th data-i18n="logs.col.details"></th>
                </tr>
            </thead>
            <tbody id="tbody"></tbody>
        </table>
    </div>

    <p class="muted" id="emptyMsg" data-i18n="logs.empty" hidden></p>

    <div class="pagination">
        <button type="button" id="prevBtn" class="btn btn--ghost" data-i18n="common.prev"></button>
        <span id="pageInfo"></span>
        <button type="button" id="nextBtn" class="btn btn--ghost" data-i18n="common.next"></button>
    </div>
</div>
@endsection

@push('scripts')
<script>
const tbody = document.getElementById('tbody');
const emptyMsg = document.getElementById('emptyMsg');
const filterForm = document.getElementById('filterForm');
const searchInput = document.getElementById('searchInput');
const groupFilter = document.getElementById('groupFilter');
const pageError = document.getElementById('pageError');
const prevBtn = document.getElementById('prevBtn');
const nextBtn = document.getElementById('nextBtn');
const pageInfo = document.getElementById('pageInfo');

let rows = [];
let currentPage = 1;
let lastPage = 1;
let pageErrorKey = null;

// Falls back to the raw text when there is no translation
function label(key, fallback) {
    const text = t(key);
    return text === key ? fallback : text;
}

function formatValue(field, value) {
    if (value === null || value === '') return '-';
    if (typeof value === 'boolean') return value ? '✓' : '✗';
    if (field === 'status') return label('status.' + value, value);
    return String(value);
}

function subjectText(log) {
    if (!log.subject_type) return '-';

    const type = label('logs.group.' + log.subject_type, log.subject_type);
    return log.subject_label ? type + ': ' + log.subject_label : type;
}

function detailsBox(details) {
    const box = el('div', 'log-details');
    const entries = Object.entries(details ?? {});

    if (entries.length === 0) box.textContent = '-';

    entries.forEach(([field, value]) => {
        box.appendChild(el('small', 'cell-sub', label('logs.field.' + field, field) + ': ' +
            formatValue(field, value)));
    });

    return box;
}

function showError(key) {
    pageErrorKey = key;
    pageError.textContent = t(key);
    pageError.hidden = false;
}

function hideError() {
    pageErrorKey = null;
    pageError.hidden = true;
}

function renderRows() {
    tbody.replaceChildren();
    emptyMsg.hidden = rows.length > 0;

    rows.forEach((log) => {
        const when = new Date(log.created_at);
        const adminName = log.user?.name ?? '-';
        const who = el('div', 'log-who');
        who.append(el('span', 'log-who__avatar', adminName.trim().charAt(0).toUpperCase()), el('span', '', adminName));

        const tr = el('tr');
        tr.append(
            cell(stacked(when.toLocaleDateString(getLang()), when.toLocaleTimeString(getLang(), {
                hour: '2-digit',
                minute: '2-digit'
            }))),
            cell(who),
            cell(el('span', 'log-action', label('logs.action.' + log.action, log.action))),
            cell(subjectText(log)),
            cell(detailsBox(log.details))
        );
        tbody.appendChild(tr);
    });
}

function renderPager() {
    pageInfo.textContent = currentPage + ' / ' + lastPage;
    prevBtn.disabled = currentPage <= 1;
    nextBtn.disabled = currentPage >= lastPage;
}

async function load(page = 1) {
    hideError();

    const query = new URLSearchParams({
        page
    });
    if (groupFilter.value) query.set('group', groupFilter.value);
    if (searchInput.value.trim()) query.set('search', searchInput.value.trim());

    const clearSkeleton = skeletonRows(document.getElementById('tbody'));
    const {
        ok,
        data
    } = await apiFetch('/admin/logs?' + query);
    clearSkeleton();

    if (!ok) {
        showError('common.error');
        return;
    }

    rows = data.data;
    setCards(data.summary);

    const totalCount = document.getElementById('totalCount');
    totalCount.textContent = data.total ?? rows.length;
    totalCount.hidden = false;

    currentPage = data.current_page;
    lastPage = data.last_page;
    renderRows();
    renderPager();
}

function applySearchPlaceholder() {
    searchInput.placeholder = t('logs.search');
}

filterForm.addEventListener('submit', (e) => {
    e.preventDefault();
    load(1);
});
groupFilter.addEventListener('change', () => load(1));
prevBtn.addEventListener('click', () => load(currentPage - 1));
nextBtn.addEventListener('click', () => load(currentPage + 1));

document.addEventListener('langchange', () => {
    applySearchPlaceholder();
    renderRows();
    if (pageErrorKey) pageError.textContent = t(pageErrorKey);
});

applySearchPlaceholder();
load(1);
</script>
@endpush