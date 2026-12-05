@extends('admin.layouts.app')

@section('title_key', 'users.title')

@section('content')
<div class="card">
    <div class="card__head">
        <h2 class="chart__title" data-i18n="users.listTitle"></h2>
        <div class="tabs" id="tabs">
            <button type="button" class="tab is-active" data-role="" data-i18n="status.all"></button>
            <button type="button" class="tab" data-role="admin" data-i18n="role.admin"></button>
            <button type="button" class="tab" data-role="owner" data-i18n="role.owner"></button>
            <button type="button" class="tab" data-role="teacher" data-i18n="role.teacher"></button>
            <button type="button" class="tab" data-role="parent" data-i18n="role.parent"></button>
        </div>
    </div>

    <form class="toolbar" id="filterForm">
        <input type="search" id="searchInput" class="input toolbar__search" maxlength="100">

        <select id="statusFilter" class="input input--auto">
            <option value="" data-i18n="status.all"></option>
            <option value="active" data-i18n="status.active"></option>
            <option value="inactive" data-i18n="status.inactive"></option>
            <option value="suspended" data-i18n="status.suspended"></option>
        </select>

        <button type="submit" class="btn" data-i18n="common.search"></button>
    </form>

    <div class="alert" id="pageError" hidden></div>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th data-i18n="users.col.name"></th>
                    <th data-i18n="users.col.phone"></th>
                    <th data-i18n="users.col.role"></th>
                    <th data-i18n="users.col.date"></th>
                    <th data-i18n="users.col.status"></th>
                </tr>
            </thead>
            <tbody id="tbody"></tbody>
        </table>
    </div>

    <p class="muted" id="emptyMsg" data-i18n="users.empty" hidden></p>

    <div class="pagination">
        <button type="button" id="prevBtn" class="btn btn--ghost" data-i18n="common.prev"></button>
        <span id="pageInfo"></span>
        <button type="button" id="nextBtn" class="btn btn--ghost" data-i18n="common.next"></button>
    </div>
</div>
@endsection

@push('scripts')
<script>
const STATUSES = ['active', 'inactive', 'suspended'];

const tbody = document.getElementById('tbody');
const emptyMsg = document.getElementById('emptyMsg');
const tabs = document.querySelectorAll('#tabs .tab');
const filterForm = document.getElementById('filterForm');
const searchInput = document.getElementById('searchInput');
const statusFilter = document.getElementById('statusFilter');
const pageError = document.getElementById('pageError');
const prevBtn = document.getElementById('prevBtn');
const nextBtn = document.getElementById('nextBtn');
const pageInfo = document.getElementById('pageInfo');

let rows = [];
let currentRole = '';
let currentPage = 1;
let lastPage = 1;
let pageErrorKey = null;

function el(tag, className, text) {
    const node = document.createElement(tag);
    if (className) node.className = className;
    if (text !== undefined) node.textContent = text;
    return node;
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

function formatDate(value) {
    return value ? new Date(value).toLocaleDateString(getLang()) : '-';
}

function applySearchPlaceholder() {
    searchInput.placeholder = t('users.search');
}

function userCell(user) {
    const avatar = el('span', 'avatar user-cell__avatar');

    if (user.photo) {
        avatar.style.backgroundImage = `url("/storage/${encodeURI(user.photo)}")`;
    } else {
        avatar.textContent = user.name.trim().charAt(0).toUpperCase();
    }

    const info = el('div');
    info.append(el('strong', '', user.name), el('small', 'cell-sub', user.email));

    const box = el('div', 'user-cell');
    box.append(avatar, info);

    const td = el('td');
    td.appendChild(box);

    return td;
}

function statusSelect(user) {
    const select = el('select', 'input input--auto status-select status-select--' + user.status);

    STATUSES.forEach((s) => {
        const option = el('option', '', t('status.' + s));
        option.value = s;
        select.appendChild(option);
    });

    select.value = user.status;

    select.addEventListener('change', async () => {
        const newStatus = select.value;

        if (!confirm(t('users.confirm'))) {
            select.value = user.status;
            return;
        }

        hideError();
        select.disabled = true;

        const {
            ok,
            status
        } = await apiFetch(`/admin/users/${user.id}/status`, {
            method: 'PATCH',
            body: JSON.stringify({
                status: newStatus
            }),
        });

        select.disabled = false;

        if (!ok) {
            select.value = user.status;
            showError(status === 403 ? 'users.cannotSelf' : 'common.error');
            return;
        }

        user.status = newStatus;
        flash('flash.userStatus');
        load(currentPage);
    });

    return select;
}

function renderRows() {
    tbody.replaceChildren();
    emptyMsg.hidden = rows.length > 0;

    rows.forEach((u) => {
        const tdRole = el('td');
        tdRole.appendChild(el('span', 'badge badge--role-' + u.role, t('role.' + u.role)));

        const tdStatus = el('td');
        tdStatus.appendChild(statusSelect(u));

        const tr = el('tr');
        tr.append(
            userCell(u),
            el('td', '', u.phone ?? '-'),
            tdRole,
            el('td', '', formatDate(u.created_at)),
            tdStatus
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
    const query = new URLSearchParams({
        page
    });
    if (searchInput.value.trim()) query.set('search', searchInput.value.trim());
    if (currentRole) query.set('role', currentRole);
    if (statusFilter.value) query.set('status', statusFilter.value);

    const {
        ok,
        data
    } = await apiFetch('/admin/users?' + query);

    if (!ok) {
        showError('common.error');
        return;
    }

    hideError();
    rows = data.data;
    currentPage = data.current_page;
    lastPage = data.last_page;
    renderRows();
    renderPager();
}

tabs.forEach((tab) => {
    tab.addEventListener('click', () => {
        currentRole = tab.dataset.role;
        tabs.forEach((item) => item.classList.toggle('is-active', item === tab));
        load(1);
    });
});

filterForm.addEventListener('submit', (e) => {
    e.preventDefault();
    load(1);
});
statusFilter.addEventListener('change', () => load(1));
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