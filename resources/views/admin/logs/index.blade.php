@extends('admin.layouts.app')

@section('title_key', 'logs.title')

@section('content')
<div class="card">
    <div class="card__head">
        <h2 class="chart__title" data-i18n="logs.listTitle"></h2>
    </div>

    <form class="toolbar" id="filterForm">
        <input type="search" id="searchInput" class="input toolbar__search" maxlength="100">

        <select id="groupFilter" class="input input--auto">
            <option value="" data-i18n="status.all"></option>
            <option value="nursery" data-i18n="logs.group.nursery"></option>
            <option value="user" data-i18n="logs.group.user"></option>
            <option value="booking" data-i18n="logs.group.booking"></option>
            <option value="ticket" data-i18n="logs.group.ticket"></option>
            <option value="review" data-i18n="logs.group.review"></option>
            <option value="age_group" data-i18n="logs.group.age_group"></option>
            <option value="commission_setting" data-i18n="logs.group.commission_setting"></option>
            <option value="cancellation_policy" data-i18n="logs.group.cancellation_policy"></option>
            <option value="cancellation_request" data-i18n="logs.group.cancellation_request"></option>
            <option value="profile" data-i18n="logs.group.profile"></option>
        </select>

        <button type="submit" class="btn" data-i18n="common.search"></button>
    </form>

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

function el(tag, className, text) {
    const node = document.createElement(tag);
    if (className) node.className = className;
    if (text !== undefined) node.textContent = text;
    return node;
}

function cell(content) {
    const td = el('td');
    if (content instanceof Node) {
        td.appendChild(content);
    } else {
        td.textContent = content;
    }
    return td;
}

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
    return type + ': ' + (log.subject_label ?? '#' + log.subject_id);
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
        const tr = el('tr');
        tr.append(
            cell(new Date(log.created_at).toLocaleString(getLang())),
            cell(log.user?.name ?? '-'),
            cell(el('strong', '', label('logs.action.' + log.action, log.action))),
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

    const {
        ok,
        data
    } = await apiFetch('/admin/logs?' + query);

    if (!ok) {
        showError('common.error');
        return;
    }

    rows = data.data;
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