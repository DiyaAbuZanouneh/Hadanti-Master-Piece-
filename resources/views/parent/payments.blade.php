@extends('parent.layouts.app')

@section('title_key', 'parent.nav.payments')

@section('content')
<div class="alert" id="pageError" hidden></div>

<div class="money-grid" id="summaryBox"></div>

<div class="card">
    <div class="card__head">
        <h2 class="chart__title" data-i18n="parent.payments.title"></h2>
        <div class="tabs" id="tabs">
            <button type="button" class="tab is-active" data-type="" data-i18n="status.all"></button>
            <button type="button" class="tab" data-type="payment" data-i18n="parent.payments.type.payment"></button>
            <button type="button" class="tab" data-type="refund" data-i18n="parent.payments.type.refund"></button>
        </div>
    </div>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th data-i18n="nurseries.col.date"></th>
                    <th data-i18n="parent.payments.booking"></th>
                    <th data-i18n="parent.payments.kind"></th>
                    <th data-i18n="parent.payments.amount"></th>
                    <th></th>
                </tr>
            </thead>
            <tbody id="tbody"></tbody>
        </table>
    </div>

    <p class="muted" id="emptyMsg" data-i18n="parent.payments.empty" hidden></p>
    <a class="btn empty-cta" href="/parent/bookings" data-i18n="empty.myBookings"></a>

    <div class="pagination">
        <button type="button" id="prevBtn" class="btn btn--ghost" data-i18n="common.prev"></button>
        <span id="pageInfo"></span>
        <button type="button" id="nextBtn" class="btn btn--ghost" data-i18n="common.next"></button>
    </div>
</div>

<div class="modal" id="receiptModal" hidden>
    <div class="modal__box" id="receiptBox">
        <div class="modal__head">
            <h2 data-i18n="parent.receipt.title"></h2>
            <button type="button" id="closeReceipt" class="btn btn--ghost no-print">✕</button>
        </div>

        <div class="alert" id="receiptError" hidden></div>
        <dl class="details" id="receiptDetails"></dl>

        <div class="modal__actions no-print">
            <button type="button" id="printBtn" class="btn" data-i18n="parent.receipt.print"></button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const pageError = document.getElementById('pageError');
const summaryBox = document.getElementById('summaryBox');
const tbody = document.getElementById('tbody');
const emptyMsg = document.getElementById('emptyMsg');
const tabs = document.querySelectorAll('#tabs .tab');
const prevBtn = document.getElementById('prevBtn');
const nextBtn = document.getElementById('nextBtn');
const pageInfo = document.getElementById('pageInfo');

let summary = null;
let rows = [];
let currentType = '';
let currentPage = 1;
let lastPage = 1;

const money = (value) => Number(value).toFixed(3);

function renderSummary() {
    if (!summary) return;

    summaryBox.replaceChildren(...[
        ['parent.payments.paid', summary.paid],
        ['parent.payments.refunded', summary.refunded],
        ['parent.payments.net', summary.net],
    ].map(([key, value]) => {
        const item = el('div', 'money-item');
        item.append(el('span', 'cell-sub', t(key)), el('strong', '', money(value)));
        return item;
    }));
}

function renderRows() {
    tbody.replaceChildren();
    emptyMsg.hidden = rows.length > 0;

    rows.forEach((payment) => {
        const link = el('button', 'btn btn--ghost', t('parent.payments.receipt'));
        link.type = 'button';
        link.addEventListener('click', () => openReceipt(payment.id));

        const refund = payment.type === 'refund';
        // A refund still on its way has no receipt yet
        const action = payment.status === 'pending' ? el('span', 'badge badge--pending', t('parent.payments.processing')) : link;
        const amount = el('strong', '', (refund ? '-' : '') + money(payment.amount));

        const tr = el('tr');
        tr.append(
            cell(formatDate(payment.created_at)),
            cell(stacked(payment.booking?.nursery?.name ?? '-', '#' + payment.booking_id + ' · ' + (payment.booking?.child?.name ?? '-'))),
            cell(t('parent.payments.type.' + payment.type)),
            cell(amount),
            cell(action)
        );
        tbody.appendChild(tr);
    });

    pageInfo.textContent = currentPage + ' / ' + lastPage;
    prevBtn.disabled = currentPage <= 1;
    nextBtn.disabled = currentPage >= lastPage;
}

async function load(page = 1) {
    pageError.hidden = true;

    const query = new URLSearchParams({
        page
    });
    if (currentType) query.set('type', currentType);

    const clearSkeleton = skeletonRows(document.getElementById('tbody'));
    const {
        ok,
        data
    } = await apiFetch('/parent/payments?' + query);

    clearSkeleton();

    if (!ok) {
        pageError.textContent = t('common.error');
        pageError.hidden = false;
        return;
    }

    summary = data.summary;
    rows = data.payments.data;
    currentPage = data.payments.current_page;
    lastPage = data.payments.last_page;
    renderSummary();
    renderRows();
}

// The receipt opens over the page, so the sign in of this tab is kept
const receiptModal = document.getElementById('receiptModal');
const receiptDetails = document.getElementById('receiptDetails');
const receiptError = document.getElementById('receiptError');
let receipt = null;

function renderReceipt() {
    receiptDetails.replaceChildren();
    if (!receipt) return;

    [
        ['parent.receipt.number', receipt.number],
        ['nurseries.col.date', formatDate(receipt.date)],
        ['parent.payments.kind', t('parent.payments.type.' + receipt.type)],
        ['parent.receipt.parent', receipt.parent],
        ['parent.receipt.nursery', receipt.nursery],
        ['parent.receipt.child', receipt.child],
        ['parent.receipt.booking', '#' + receipt.booking_id],
        ['parent.receipt.period', formatDate(receipt.start_date) + ' - ' + formatDate(receipt.end_date)],
        ['parent.payments.amount', (receipt.type === 'refund' ? '-' : '') + money(receipt.amount)],
    ].forEach(([key, value]) => {
        receiptDetails.append(el('dt', '', t(key)), el('dd', '', value ?? '-'));
    });
}

async function openReceipt(id) {
    pageError.hidden = true;

    const {
        ok,
        data
    } = await apiFetch('/parent/payments/' + id + '/receipt');

    if (!ok) {
        pageError.textContent = t('parent.receipt.notFound');
        pageError.hidden = false;
        return;
    }

    receipt = data.receipt;
    renderReceipt();
    receiptModal.hidden = false;
}

function closeReceipt() {
    receiptModal.hidden = true;
    receipt = null;
}

document.getElementById('closeReceipt').addEventListener('click', closeReceipt);
document.getElementById('printBtn').addEventListener('click', () => window.print());
receiptModal.addEventListener('click', (e) => {
    if (e.target === receiptModal) closeReceipt();
});

tabs.forEach((tab) => tab.addEventListener('click', () => {
    currentType = tab.dataset.type;
    tabs.forEach((item) => item.classList.toggle('is-active', item === tab));
    load(1);
}));

prevBtn.addEventListener('click', () => load(currentPage - 1));
nextBtn.addEventListener('click', () => load(currentPage + 1));

document.addEventListener('langchange', () => {
    renderSummary();
    renderRows();
    if (!receiptModal.hidden) renderReceipt();
});

load(1);
</script>
@endpush
