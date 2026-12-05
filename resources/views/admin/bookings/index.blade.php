@extends('admin.layouts.app')

@section('title_key', 'bookings.title')

@section('content')
<div class="stats-grid stats-grid--mini">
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
        <h2 class="chart__title" data-i18n="bookings.listTitle"></h2>
        <div class="tabs" id="tabs">
            <button type="button" class="tab is-active" data-status="" data-i18n="status.all"></button>
            <button type="button" class="tab" data-status="pending" data-i18n="status.pending"></button>
            <button type="button" class="tab" data-status="accepted" data-i18n="status.accepted"></button>
            <button type="button" class="tab" data-status="rejected" data-i18n="status.rejected"></button>
            <button type="button" class="tab" data-status="paid" data-i18n="status.paid"></button>
            <button type="button" class="tab" data-status="cancelled" data-i18n="status.cancelled"></button>
            <button type="button" class="tab" data-status="completed" data-i18n="status.completed"></button>
        </div>
    </div>

    <form class="toolbar" id="filterForm">
        <input type="search" id="searchInput" class="input toolbar__search" maxlength="100">

        <label for="typeFilter" data-i18n="bookings.col.type"></label>
        <select id="typeFilter" class="input input--auto">
            <option value="" data-i18n="status.all"></option>
            <option value="daily" data-i18n="bookings.type.daily"></option>
            <option value="monthly" data-i18n="bookings.type.monthly"></option>
        </select>

        <button type="submit" class="btn" data-i18n="common.search"></button>
    </form>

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

<div class="modal" id="modal" hidden>
    <div class="modal__box modal__box--wide">
        <div class="modal__head">
            <h2 data-i18n="bookings.details"></h2>
            <button type="button" id="closeModal" class="btn btn--ghost">✕</button>
        </div>

        <dl class="details" id="details"></dl>

        <div class="details__section details__section--block" data-i18n="bookings.section.money"></div>
        <div class="money-grid" id="moneyBox"></div>

        <div class="details__section details__section--block" data-i18n="bookings.payments"></div>
        <div id="paymentsBox"></div>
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
const moneyBox = document.getElementById('moneyBox');
const paymentsBox = document.getElementById('paymentsBox');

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

function stacked(main, sub) {
    const box = el('div');
    box.append(el('strong', '', main), el('small', 'cell-sub', sub));
    return box;
}

function statusBadge(status) {
    return el('span', 'badge badge--' + status, t('status.' + status));
}

function typeBadge(type) {
    return el('span', 'badge badge--booking-' + type, t('bookings.type.' + type));
}

function formatDate(value) {
    return value ? new Date(value).toLocaleDateString(getLang()) : '-';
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
            cell(b.id),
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


    const {
        ok,
        data
    } = await apiFetch('/admin/bookings?' + query);

    if (!ok) {
        showPageError('common.error');
        return;
    }

    rows = data.data;
    summary = data.summary;
    renderSummary();
    currentPage = data.current_page;
    lastPage = data.last_page;
    renderRows();
    renderPager();
}

function addSection(labelKey) {
    details.appendChild(el('div', 'details__section', t(labelKey)));
}

function addDetail(labelKey, value) {
    const dd = el('dd');
    if (value instanceof Node) {
        dd.appendChild(value);
    } else {
        dd.textContent = value ?? '-';
    }
    details.append(el('dt', '', t(labelKey)), dd);
}

function moneyItem(labelKey, value) {
    const item = el('div', 'money-item');
    item.append(el('span', 'cell-sub', t(labelKey)), el('strong', '', value));
    return item;
}

function renderPayments() {
    const list = selected.payments ?? [];

    if (list.length === 0) {
        paymentsBox.replaceChildren(el('p', 'muted', t('bookings.noPayments')));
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
    paymentsBox.replaceChildren(wrap);
}

function renderDetails() {
    details.replaceChildren();
    const b = selected;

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

    moneyBox.replaceChildren(
        moneyItem('bookings.col.price', b.price),
        moneyItem('bookings.commissionRate', b.commission_rate),
        moneyItem('bookings.commissionAmount', commissionAmount)
    );

    renderPayments();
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