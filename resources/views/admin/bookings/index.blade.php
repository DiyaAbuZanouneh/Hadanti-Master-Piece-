@extends('admin.layouts.app')

@section('title_key', 'bookings.title')

@section('content')
<div class="stats-grid stats-grid--kpi stats-grid--four">
    <div class="stat stat--blue">
        <div class="stat__head">
            <span class="stat__icon" style="--icon: var(--i-calendar)"></span>
            <span class="stat__label" data-i18n="bookings.stats.total"></span>
        </div>
        <div class="stat__value" id="statTotal">-</div>
    </div>
    <div class="stat stat--amber">
        <div class="stat__head">
            <span class="stat__icon" style="--icon: var(--i-clipboard)"></span>
            <span class="stat__label" data-i18n="bookings.stats.pending"></span>
        </div>
        <div class="stat__value" id="statPending">-</div>
    </div>
    <div class="stat stat--green">
        <div class="stat__head">
            <span class="stat__icon" style="--icon: var(--i-card)"></span>
            <span class="stat__label" data-i18n="bookings.stats.paid"></span>
        </div>
        <div class="stat__value" id="statPaid">-</div>
    </div>
    <div class="stat stat--red">
        <div class="stat__head">
            <span class="stat__icon" style="--icon: var(--i-refresh)"></span>
            <span class="stat__label" data-i18n="bookings.stats.cancelled"></span>
        </div>
        <div class="stat__value" id="statCancelled">-</div>
    </div>
</div>

<div class="card">
    <div class="card__head">
        <h2 class="chart__title">
            <span data-i18n="bookings.listTitle"></span>
            <span class="count-chip" id="totalCount" hidden></span>
        </h2>
    </div>

    <div class="list-bar">
        <div class="tabs" id="tabs">
            <button type="button" class="tab is-active" data-status="" data-i18n="status.all"></button>
            <button type="button" class="tab" data-status="pending" data-i18n="status.pending"></button>
            <button type="button" class="tab" data-status="accepted" data-i18n="status.accepted"></button>
            <button type="button" class="tab" data-status="rejected" data-i18n="status.rejected"></button>
            <button type="button" class="tab" data-status="paid" data-i18n="status.paid"></button>
            <button type="button" class="tab" data-status="cancelled" data-i18n="status.cancelled"></button>
            <button type="button" class="tab" data-status="completed" data-i18n="status.completed"></button>
            <button type="button" class="tab" data-status="expired" data-i18n="status.expired"></button>
        </div>

        <form class="toolbar toolbar--row" id="filterForm">
            <div class="toolbar--search">
                <input type="search" id="searchInput" class="input toolbar__search" maxlength="100">
            </div>

            <div class="toolbar__field">
                <label for="typeFilter" data-i18n="bookings.col.type"></label>
                <select id="typeFilter" class="input input--auto">
                    <option value="" data-i18n="status.all"></option>
                    <option value="daily" data-i18n="bookings.type.daily"></option>
                    <option value="monthly" data-i18n="bookings.type.monthly"></option>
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
                    <th data-i18n="bookings.col.id"></th>
                    <th data-i18n="bookings.col.childParent"></th>
                    <th data-i18n="bookings.col.nursery"></th>
                    <th data-i18n="bookings.col.type"></th>
                    <th data-i18n="bookings.col.period"></th>
                    <th data-i18n="bookings.col.price"></th>
                    <th data-i18n="bookings.col.status"></th>
                    <th data-i18n="nurseries.col.actions"></th>
                </tr>
            </thead>
            <tbody id="tbody"></tbody>
        </table>
    </div>

    <p class="muted" id="emptyMsg" data-i18n="bookings.empty" hidden></p>

    <div class="pagination">
        <button type="button" id="prevBtn" class="btn btn--ghost" data-i18n="common.prev"></button>
        <span id="pageInfo"></span>
        <button type="button" id="nextBtn" class="btn btn--ghost" data-i18n="common.next"></button>
    </div>
</div>

<div class="modal modal--page" id="modal" hidden>
    <div class="modal__box modal__box--wide">
        <div class="modal__head">
            <h2 data-i18n="bookings.details"></h2>
            <button type="button" id="closeModal" class="btn btn--ghost">✕</button>
        </div>

        <div class="nd-hero" id="ndHero" hidden></div>
        <div class="tabs nd-tabs" id="ndTabs"></div>
        <div class="details" id="details"></div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const tbody = document.getElementById('tbody');
const emptyMsg = document.getElementById('emptyMsg');
const tabs = document.querySelectorAll('#tabs .tab');
const typeFilter = document.getElementById('typeFilter');
const filterForm = document.getElementById('filterForm');
const searchInput = document.getElementById('searchInput');
const pageError = document.getElementById('pageError');
const prevBtn = document.getElementById('prevBtn');
const nextBtn = document.getElementById('nextBtn');
const pageInfo = document.getElementById('pageInfo');
const modal = document.getElementById('modal');
const details = document.getElementById('details');

let rows = [];
let summary = null;

function renderSummary() {
    if (!summary) return;

    document.getElementById('statTotal').textContent = summary.total;
    document.getElementById('statPending').textContent = summary.pending;
    document.getElementById('statPaid').textContent = summary.paid;
    document.getElementById('statCancelled').textContent = summary.cancelled;
}
let currentStatus = '';
let currentPage = 1;
let lastPage = 1;
let selected = null;
let pageErrorKey = null;

function typeBadge(type) {
    return el('span', 'badge badge--booking-' + type, t('bookings.type.' + type));
}

function showPageError(key) {
    pageErrorKey = key;
    pageError.textContent = t(key);
    pageError.hidden = false;
}

function hidePageError() {
    pageErrorKey = null;
    pageError.hidden = true;
}

function renderRows() {
    tbody.replaceChildren();
    emptyMsg.hidden = rows.length > 0;

    rows.forEach((b) => {
        const button = el('button', 'btn btn--ghost', t('common.view'));
        button.type = 'button';
        button.addEventListener('click', () => openModal(b.id));

        const until = t('bookings.until').replace('{date}', formatDate(b.end_date));

        const tr = el('tr');
        tr.append(
            cell(el('span', 'ticket-id', '#' + b.id)),
            cell(stacked(b.child?.name ?? '-', b.parent?.name ?? '-')),
            cell(b.nursery?.name ?? '-'),
            cell(typeBadge(b.type)),
            cell(stacked(formatDate(b.start_date), until)),
            cell(el('strong', '', b.price)),
            cell(statusBadge(b.status)),
            cell(button)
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
    hidePageError();

    const query = new URLSearchParams({
        page
    });
    if (currentStatus) query.set('status', currentStatus);
    if (typeFilter.value) query.set('type', typeFilter.value);

    if (searchInput.value.trim()) {
        query.set('search', searchInput.value.trim());
    }


    const clearSkeleton = skeletonRows(document.getElementById('tbody'));
    const {
        ok,
        data
    } = await apiFetch('/admin/bookings?' + query);
    clearSkeleton();

    if (!ok) {
        showPageError('common.error');
        return;
    }

    // the last row of a page may just have left this tab
    if (!data.data.length && data.current_page > data.last_page) {
        load(data.last_page);
        return;
    }

    rows = data.data;
    tabs.forEach((tab) => { tab.dataset.count = data.counts[tab.dataset.status || 'all'] ?? 0; });
    summary = data.summary;

    const totalCount = document.getElementById('totalCount');
    totalCount.textContent = data.total ?? rows.length;
    totalCount.hidden = false;

    renderSummary();
    currentPage = data.current_page;
    lastPage = data.last_page;
    renderRows();
    renderPager();
}

// The details window is split into groups, one per tab
let currentGroup = null;

function addGroup(title) {
    const group = el('div', 'nd-group');
    group.dataset.title = title;
    details.appendChild(group);
    return group;
}

function addSection(labelKey) {
    currentGroup = addGroup(t(labelKey));
}

function renderTabs() {
    const bar = document.getElementById('ndTabs');
    const groups = [...details.querySelectorAll(':scope > .nd-group')];

    // keep the sliding pill that motion.js put in the bar
    bar.querySelectorAll('.tab').forEach((tab) => tab.remove());

    groups.forEach((group, index) => {
        const tab = el('button', 'tab' + (index === 0 ? ' is-active' : ''), group.dataset.title);
        tab.type = 'button';
        tab.addEventListener('click', () => showGroup(index));
        bar.appendChild(tab);
        group.hidden = index !== 0;
    });
}

function showGroup(index) {
    document.querySelectorAll('#ndTabs .tab').forEach((tab, i) => tab.classList.toggle('is-active', i === index));
    details.querySelectorAll(':scope > .nd-group').forEach((group, i) => {
        group.hidden = i !== index;
    });
}

// Child, family, type and price at the top of the window
function renderHero(b) {
    const ndHero = document.getElementById('ndHero');
    const tone = {
        pending: 'pending',
        accepted: 'progress',
        paid: 'approved',
        completed: 'approved',
        rejected: 'rejected',
        cancelled: 'rejected',
        expired: 'suspended'
    };
    ndHero.className = 'nd-hero n-card--' + (tone[b.status] ?? 'suspended');

    const avatar = el('div', 'n-card__avatar', (b.child?.name ?? '?').trim().charAt(0).toUpperCase());

    const title = el('div', 'n-card__title');
    title.append(
        el('h3', '', b.child?.name ?? '-'),
        el('span', 'n-card__region', [b.parent?.name, b.nursery?.name].filter(Boolean).join(' · '))
    );

    const chips = el('div', 'nd-hero__chips');
    chips.append(
        el('span', 'nd-chip', '#' + b.id),
        typeBadge(b.type),
        el('span', 'nd-chip', b.price)
    );

    const main = el('div', 'nd-hero__main');
    main.append(title, chips);

    ndHero.replaceChildren(avatar, main, statusBadge(b.status));
    ndHero.hidden = false;
}

function addDetail(labelKey, value) {
    const dd = el('dd');
    if (value instanceof Node) {
        dd.appendChild(value);
    } else {
        dd.textContent = value ?? '-';
    }

    const item = el('dl', 'details__item');
    item.append(el('dt', '', t(labelKey)), dd);
    currentGroup.appendChild(item);
}

function moneyItem(labelKey, value) {
    const item = el('div', 'money-item');
    item.append(el('span', 'cell-sub', t(labelKey)), el('strong', '', value));
    return item;
}

function renderPayments() {
    const list = selected.payments ?? [];
    const group = addGroup(t('bookings.payments'));

    if (list.length === 0) {
        group.appendChild(el('p', 'muted', t('bookings.noPayments')));
        return;
    }

    const head = el('tr');
    ['payments.col.amount', 'payments.col.type', 'payments.col.status', 'payments.col.date'].forEach((key) => {
        head.appendChild(el('th', '', t(key)));
    });
    const thead = el('thead');
    thead.appendChild(head);

    const body = el('tbody');
    list.forEach((p) => {
        const tr = el('tr');
        tr.append(
            cell(p.amount),
            cell(t('payments.type.' + p.type)),
            cell(statusBadge(p.status)),
            cell(formatDate(p.created_at))
        );
        body.appendChild(tr);
    });

    const table = el('table', 'table');
    table.append(thead, body);

    const wrap = el('div', 'table-wrap');
    wrap.appendChild(table);
    group.appendChild(wrap);
}

function renderDetails() {
    details.replaceChildren();
    const b = selected;

    renderHero(b);

    const commissionAmount = (Number(b.price) * Number(b.commission_rate) / 100).toFixed(3);
    const days = b.days_of_week ?
        b.days_of_week.split(',').map((d) => t('days.' + d)).join('، ') :
        null;

    addSection('bookings.section.booking');
    addDetail('bookings.col.id', b.id);
    addDetail('bookings.col.status', statusBadge(b.status));
    addDetail('bookings.col.type', typeBadge(b.type));
    addDetail('bookings.col.nursery', b.nursery?.name);
    addDetail('bookings.classroom', b.classroom?.name);
    addDetail('bookings.col.period', stacked(formatDate(b.start_date),
        t('bookings.until').replace('{date}', formatDate(b.end_date))));
    addDetail('bookings.days', days);
    addDetail('bookings.acceptedAt', formatDate(b.accepted_at));
    addDetail('bookings.paidAt', formatDate(b.paid_at));

    if (b.status === 'rejected') {
        addDetail('bookings.rejectReason', b.reject_reason);
    }

    addSection('bookings.section.family');
    addDetail('bookings.col.child', b.child?.name);
    addDetail('bookings.birthDate', formatDate(b.child?.birth_date));
    addDetail('bookings.col.parent', b.parent?.name);
    addDetail('bookings.email', b.parent?.email);
    addDetail('bookings.phone', b.parent?.phone);

    const moneyGroup = addGroup(t('bookings.section.money'));
    const moneyGrid = el('div', 'money-grid');
    moneyGrid.append(
        moneyItem('bookings.col.price', b.price),
        moneyItem('bookings.commissionRate', b.commission_rate),
        moneyItem('bookings.commissionAmount', commissionAmount)
    );
    moneyGroup.appendChild(moneyGrid);

    renderPayments();
    renderTabs();
}

async function openModal(id) {
    hidePageError();

    const {
        ok,
        data
    } = await apiFetch('/admin/bookings/' + id);

    if (!ok) {
        showPageError('common.error');
        return;
    }

    selected = data;
    renderDetails();
    modal.hidden = false;
}

function closeModal() {
    modal.hidden = true;
    selected = null;
}

tabs.forEach((tab) => {
    tab.addEventListener('click', () => {
        currentStatus = tab.dataset.status;
        tabs.forEach((item) => item.classList.toggle('is-active', item === tab));
        load(1);
    });
});

typeFilter.addEventListener('change', () => load(1));
prevBtn.addEventListener('click', () => load(currentPage - 1));
nextBtn.addEventListener('click', () => load(currentPage + 1));
document.getElementById('closeModal').addEventListener('click', closeModal);
modal.addEventListener('click', (e) => {
    if (e.target === modal) closeModal();
});

function applySearchPlaceholder() {
    searchInput.placeholder = t('bookings.search');
}

filterForm.addEventListener('submit', (e) => {
    e.preventDefault();
    load(1);
});

document.addEventListener('langchange', () => {
    applySearchPlaceholder();
    renderRows();
    renderSummary();
    if (selected) renderDetails();
    if (pageErrorKey) pageError.textContent = t(pageErrorKey);
});

applySearchPlaceholder();
load(1);
</script>
@endpush