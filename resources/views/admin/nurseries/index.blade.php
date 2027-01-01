@extends('admin.layouts.app')

@section('title_key', 'nurseries.title')

@section('content')
@include('admin.partials.stat-cards', ['cards' => [
    ['total' => 'nurseries', 'label' => 'nurseries', 'icon' => 'building', 'tone' => 'blue', 'hint' => 'nurseries'],
    ['total' => 'approved', 'label' => 'approvedNurseries', 'icon' => 'clipboard', 'tone' => 'green', 'hint' => 'approved'],
    ['total' => 'expiring', 'label' => 'expiringLicenses', 'icon' => 'calendar', 'tone' => 'amber', 'hint' => 'expiring'],
]])

<div class="card">
    <div class="card__head">
        <h2 class="chart__title">
            <span data-i18n="nurseries.listTitle"></span>
        </h2>
    </div>

    <div class="list-bar">
        <div class="tabs" id="tabs">
            <button type="button" class="tab is-active" data-status="" data-i18n="status.all"></button>
            <button type="button" class="tab" data-status="pending" data-i18n="status.pending"></button>
            <button type="button" class="tab" data-status="approved" data-i18n="status.approved"></button>
            <button type="button" class="tab" data-status="rejected" data-i18n="status.rejected"></button>
            <button type="button" class="tab" data-status="suspended" data-i18n="status.suspended"></button>
            <button type="button" class="tab" data-status="renewal" data-i18n="nurseries.tab.renewal"></button>
        </div>

        <form class="toolbar toolbar--search" id="filterForm">
            <input type="search" id="searchInput" class="input toolbar__search" maxlength="100">
            <button type="submit" class="btn" data-i18n="common.search"></button>
        </form>
    </div>

    <div class="alert" id="pageError" hidden></div>

    <div class="n-grid n-grid--nurseries" id="tbody"></div>

    <p class="muted" id="emptyMsg" data-i18n="nurseries.empty" hidden></p>

    <div class="pagination">
        <button type="button" id="prevBtn" class="btn btn--ghost" data-i18n="common.prev"></button>
        <span id="pageInfo"></span>
        <button type="button" id="nextBtn" class="btn btn--ghost" data-i18n="common.next"></button>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/admin/nursery-shared.js') }}"></script>
<script>
const tbody = document.getElementById('tbody');
const emptyMsg = document.getElementById('emptyMsg');
const tabs = document.querySelectorAll('#tabs .tab');
const pageError = document.getElementById('pageError');
const prevBtn = document.getElementById('prevBtn');
const nextBtn = document.getElementById('nextBtn');
const pageInfo = document.getElementById('pageInfo');
const filterForm = document.getElementById('filterForm');
const searchInput = document.getElementById('searchInput');

let rows = [];
// The filter, page and search live in the address, so coming back or a notification lands on them
const start = new URLSearchParams(location.search);
let currentStatus = ['pending', 'approved', 'rejected', 'suspended', 'renewal'].includes(start.get('tab')) ? start.get('tab') : '';
let currentPage = Number(start.get('page')) || 1;
let lastPage = 1;

// The first picture of the nursery, otherwise its logo or the first letter, with the status over it
function nurseryCover(n) {
    const photo = photoUrl(n.images?.[0]?.path);
    const src = photo ?? photoUrl(n.logo);
    const cover = el('div', 'n-card__cover' + (photo ? '' : ' n-card__cover--plain'));

    if (src) {
        const img = el('img');
        img.src = src;
        img.alt = '';
        img.loading = 'lazy';
        cover.appendChild(img);
    } else {
        cover.appendChild(el('span', 'n-card__letter', (n.name ?? '?').trim().charAt(0).toUpperCase()));
    }

    cover.appendChild(statusBadge(n.status));
    if (n.pending_renewals_count > 0) {
        cover.appendChild(el('span', 'badge badge--pending n-card__renewal', t('nurseries.renewalBadge')));
    }

    return cover;
}

// A small label over its value, used in the card body
function metaItem(labelKey, value, sub = null) {
    const item = el('div', 'n-card__meta-item');
    const text = el('div', 'n-card__value');
    text.appendChild(el('strong', '', value));
    if (sub) text.appendChild(el('small', 'cell-sub', sub));
    item.append(el('span', 'n-card__label', t(labelKey)), text);
    return item;
}

function documentsCell(n) {
    const td = el('div', 'n-card__docs');

    [
        ['license', 'nurseries.licenseShort', n.license_number, n.license_file],
        ['cr', 'nurseries.crShort', n.cr_number, n.cr_file],
    ].forEach(([type, labelKey, number, file]) => {
        const line = el('div', 'doc-line');
        line.appendChild(el('span', '', t(labelKey) + ': ' + (number ?? '-')));

        if (file) {
            line.appendChild(actionButton('link-btn', 'nurseries.openFile', () => {
                hidePageError();
                openFile(n.id, type, showPageError);
            }));
        }

        td.appendChild(line);
    });

    return td;
}

function openNursery(id, query = '') {
    location.href = '/admin/nurseries/' + id + query;
}

function renderRows() {
    tbody.replaceChildren();
    emptyMsg.hidden = rows.length > 0;

    rows.forEach((n) => {
        const actions = el('div', 'actions n-card__actions');

        if (n.status === 'pending') {
            actions.append(
                actionButton('btn', 'nurseries.approve', (button) => approveRow(n, button)),
                actionButton('btn btn--danger', 'nurseries.reject', () => openNursery(n.id, '?reject=1'))
            );
        }

        actions.appendChild(actionButton('btn btn--ghost', 'common.view', () => openNursery(n.id)));

        const title = el('div', 'n-card__title');
        title.append(el('h3', '', n.name), el('span', 'n-card__region', n.region ?? '-'));

        const card = el('article', 'n-card n-card--' + n.status);
        card.append(nurseryCover(n), title);

        const meta = el('div', 'n-card__meta');
        meta.append(
            metaItem('nurseries.col.owner', n.owner?.name ?? '-', n.phone ?? '-'),
            metaItem('nurseries.col.date', formatDate(n.created_at))
        );

        const docs = el('div', 'n-card__section');
        docs.append(el('span', 'n-card__label', t('nurseries.col.documents')), documentsCell(n));

        card.append(meta, docs, actions);

        // a click anywhere on the card, except on its own buttons, opens the details
        card.addEventListener('click', (e) => {
            if (!e.target.closest('button, a')) openNursery(n.id);
        });

        tbody.appendChild(card);
    });
}

function renderPager() {
    pageInfo.textContent = currentPage + ' / ' + lastPage;
    prevBtn.disabled = currentPage <= 1;
    nextBtn.disabled = currentPage >= lastPage;
}

async function load(page = 1) {
    hidePageError();

    const query = new URLSearchParams({
        page
    });
    if (currentStatus === 'renewal') query.set('renewal', '1');
    else if (currentStatus) query.set('status', currentStatus);

    if (searchInput.value.trim()) {
        query.set('search', searchInput.value.trim());
    }

    const {
        ok,
        data
    } = await apiFetch('/admin/nurseries?' + query);

    if (!ok) {
        showPageError('common.error');
        return;
    }

    // the last card of a page may just have been moved out of this tab
    if (!data.data.length && data.current_page > data.last_page) {
        load(data.last_page);
        return;
    }

    const address = new URLSearchParams();
    if (currentStatus) address.set('tab', currentStatus);
    if (data.current_page > 1) address.set('page', data.current_page);
    if (searchInput.value.trim()) address.set('q', searchInput.value.trim());
    const saved = address.size ? '?' + address : '';
    history.replaceState(null, '', location.pathname + saved);
    sessionStorage.setItem('admin_nurseries_query', saved);

    rows = data.data;
    currentPage = data.current_page;
    lastPage = data.last_page;
    tabs.forEach((tab) => { tab.dataset.count = data.counts[tab.dataset.status || 'all']; });

    renderRows();
    renderPager();
}

async function approveRow(nursery, button) {
    if (!await confirmAction('nurseries.confirmApprove')) return;

    hidePageError();
    button.disabled = true;

    const {
        ok,
        status,
        data
    } = await apiFetch(`/admin/nurseries/${nursery.id}/approve`, {
        method: 'POST',
    });

    if (!ok) {
        button.disabled = false;
        if (data.code === 'license_expired') showPageError('nurseries.licenseExpired');
        else showPageError(status === 409 ? 'nurseries.alreadyReviewed' : 'common.error');
        return;
    }

    flash('flash.nurseryApproved');
    load(currentPage);
}

tabs.forEach((tab) => {
    tab.addEventListener('click', () => {
        currentStatus = tab.dataset.status;
        tabs.forEach((item) => item.classList.toggle('is-active', item === tab));
        load(1);
    });
});

prevBtn.addEventListener('click', () => load(currentPage - 1));
nextBtn.addEventListener('click', () => load(currentPage + 1));
function applySearchPlaceholder() {
    searchInput.placeholder = t('nurseries.search');
}

filterForm.addEventListener('submit', (e) => {
    e.preventDefault();
    load(1);
});

// the clear (x) button inside the search box shows everything again
searchInput.addEventListener('search', () => {
    if (searchInput.value === '') load(1);
});

document.addEventListener('langchange', () => {
    applySearchPlaceholder();
    renderRows();
    if (pageErrorKey) pageError.textContent = t(pageErrorKey);
});

applySearchPlaceholder();
tabs.forEach((tab) => tab.classList.toggle('is-active', tab.dataset.status === currentStatus));
searchInput.value = start.get('q') ?? '';
load(currentPage);
</script>
@endpush