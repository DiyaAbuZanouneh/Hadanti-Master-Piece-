@extends('admin.layouts.app')

@section('title_key', 'payments.title')

@section('content')
<div class="stats-grid stats-grid--kpi stats-grid--four">
    <div class="stat stat--green">
        <div class="stat__head">
            <span class="stat__icon" style="--icon: var(--i-card)"></span>
            <span class="stat__label" data-i18n="payments.stats.received"></span>
        </div>
        <div class="stat__value" id="statReceived">-</div>
    </div>
    <div class="stat stat--red">
        <div class="stat__head">
            <span class="stat__icon" style="--icon: var(--i-refresh)"></span>
            <span class="stat__label" data-i18n="payments.stats.refunded"></span>
        </div>
        <div class="stat__value" id="statRefunded">-</div>
    </div>
    <div class="stat stat--blue">
        <div class="stat__head">
            <span class="stat__icon" style="--icon: var(--i-chart)"></span>
            <span class="stat__label" data-i18n="payments.stats.net"></span>
        </div>
        <div class="stat__value" id="statNet">-</div>
    </div>
    <div class="stat stat--amber">
        <div class="stat__head">
            <span class="stat__icon" style="--icon: var(--i-clipboard)"></span>
            <span class="stat__label" data-i18n="payments.stats.pending"></span>
        </div>
        <div class="stat__value" id="statPending">-</div>
    </div>
</div>

<div class="card">
    <div class="card__head">
        <h2 class="chart__title">
            <span data-i18n="payments.listTitle"></span>
            <span class="count-chip" id="totalCount" hidden></span>
        </h2>
    </div>

    <div class="list-bar">
        <div class="tabs" id="tabs">
            <button type="button" class="tab is-active" data-status="" data-i18n="status.all"></button>
            <button type="button" class="tab" data-status="pending" data-i18n="status.pending"></button>
            <button type="button" class="tab" data-status="paid" data-i18n="status.paid"></button>
            <button type="button" class="tab" data-status="failed" data-i18n="status.failed"></button>
            <button type="button" class="tab" data-status="refunded" data-i18n="status.refunded"></button>
        </div>

        <form class="toolbar toolbar--row" id="filterForm">
            <div class="toolbar--search">
                <input type="search" id="searchInput" class="input toolbar__search" maxlength="100">
            </div>

            <div class="toolbar__field">
                <label for="typeFilter" data-i18n="payments.col.type"></label>
                <select id="typeFilter" class="input input--auto">
                    <option value="" data-i18n="status.all"></option>
                    <option value="payment" data-i18n="payments.type.payment"></option>
                    <option value="refund" data-i18n="payments.type.refund"></option>
                </select>
            </div>

            <div class="toolbar__field">
                <label for="dateFrom" data-i18n="payments.from"></label>
                <input type="date" id="dateFrom" class="input input--auto">
            </div>

            <div class="toolbar__field">
                <label for="dateTo" data-i18n="payments.to"></label>
                <input type="date" id="dateTo" class="input input--auto">
            </div>

            <button type="submit" class="btn" data-i18n="common.search" hidden></button>
        </form>
    </div>

    <div class="alert" id="pageError" hidden></div>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th data-i18n="payments.col.id"></th>
                    <th data-i18n="payments.col.booking"></th>
                    <th data-i18n="payments.col.parentNursery"></th>
                    <th data-i18n="payments.col.amount"></th>
                    <th data-i18n="payments.col.type"></th>
                    <th data-i18n="payments.col.status"></th>
                    <th data-i18n="payments.col.ref"></th>
                    <th data-i18n="payments.col.date"></th>
                </tr>
            </thead>
            <tbody id="tbody"></tbody>
        </table>
    </div>

    <p class="muted" id="emptyMsg" data-i18n="payments.empty" hidden></p>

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
const tabs = document.querySelectorAll('#tabs .tab');
const typeFilter = document.getElementById('typeFilter');
const filterForm = document.getElementById('filterForm');
const searchInput = document.getElementById('searchInput');
const dateFrom = document.getElementById('dateFrom');
const dateTo = document.getElementById('dateTo');
const pageError = document.getElementById('pageError');
const prevBtn = document.getElementById('prevBtn');
const nextBtn = document.getElementById('nextBtn');
const pageInfo = document.getElementById('pageInfo');

let rows = [];
let summary = null;

function renderSummary() {
    if (!summary) return;

    const money = (value) => Number(value).toLocaleString(getLang(), {
        maximumFractionDigits: 3
    });

    document.getElementById('statReceived').textContent = money(summary.received);
    document.getElementById('statRefunded').textContent = money(summary.refunded);
    document.getElementById('statNet').textContent = money(summary.net);
    document.getElementById('statPending').textContent = money(summary.pending);
}
let currentStatus = '';
let currentPage = 1;
let lastPage = 1;
let pageErrorKey = null;

function formatTime(value) {
    return value ? new Date(value).toLocaleTimeString(getLang(), {
        hour: '2-digit',
        minute: '2-digit'
    }) : '';
}

function amountCell(payment) {
    const isRefund = payment.type === 'refund';
    const isSettled = payment.status === (isRefund ? 'refunded' : 'paid');
    const tone = !isSettled ? 'idle' : (isRefund ? 'out' : 'in');

    const amount = el('strong', 'amount amount--' + tone, (isRefund ? '−' : '+') + payment.amount);
    amount.dir = 'ltr';
    return amount;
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

// A refund that failed shows why, and the admin can send it again
function statusCell(p) {
    const box = el('div');
    box.appendChild(el('span', 'badge badge--' + p.status, t('status.' + p.status)));

    if (p.type !== 'refund') return box;

    if (p.status === 'pending') box.appendChild(el('small', 'cell-sub', t('payments.refundSending')));

    if (p.status === 'failed') {
        const reason = p.gateway_data?.error;
        if (reason) box.appendChild(el('small', 'cell-sub', reason));

        const btn = el('button', 'btn btn--ghost', t('payments.retryRefund'));
        btn.type = 'button';
        btn.addEventListener('click', () => retryRefund(p, btn));
        box.appendChild(btn);
    }

    return box;
}

async function retryRefund(payment, button) {
    hidePageError();
    button.disabled = true;

    const {
        ok
    } = await apiFetch('/admin/payments/' + payment.id + '/retry-refund', {
        method: 'POST'
    });

    if (!ok) {
        button.disabled = false;
        showPageError('payments.retryFailed');
        return;
    }

    flash('payments.retrySent');
    load(currentPage);
}

function renderRows() {
    tbody.replaceChildren();
    emptyMsg.hidden = rows.length > 0;

    rows.forEach((p) => {
        const ref = p.gateway_ref ? el('code', 'ref-code', p.gateway_ref) : el('span', 'muted', '-');

        const tr = el('tr');
        tr.append(
            cell(el('span', 'ticket-id', '#' + p.id)),
            cell(el('span', 'ticket-id', '#' + p.booking_id)),
            cell(stacked(p.booking?.parent?.name ?? '-', p.booking?.nursery?.name ?? '-')),
            cell(amountCell(p)),
            cell(el('span', 'badge badge--pay-' + p.type, t('payments.type.' + p.type))),
            cell(statusCell(p)),
            cell(ref),
            cell(stacked(formatDate(p.created_at), formatTime(p.created_at)))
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
    if (dateFrom.value) {
        query.set('from', dateFrom.value);
    }
    if (dateTo.value) {
        query.set('to', dateTo.value);
    }


    const clearSkeleton = skeletonRows(document.getElementById('tbody'));
    const {
        ok,
        data
    } = await apiFetch('/admin/payments?' + query);
    clearSkeleton();

    if (!ok) {
        showPageError(data.errors?.to ? 'payments.dateInvalid' : 'common.error');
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

function applySearchPlaceholder() {
    searchInput.placeholder = t('payments.search');
}

filterForm.addEventListener('submit', (e) => {
    e.preventDefault();
    load(1);
});

dateFrom.addEventListener('change', () => load(1));
dateTo.addEventListener('change', () => load(1));

document.addEventListener('langchange', () => {
    applySearchPlaceholder();
    renderRows();
    renderSummary();
    if (pageErrorKey) pageError.textContent = t(pageErrorKey);
});

applySearchPlaceholder();
load(1);
</script>
@endpush