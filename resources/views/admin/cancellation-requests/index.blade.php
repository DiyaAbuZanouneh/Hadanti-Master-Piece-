@extends('admin.layouts.app')

@section('title_key', 'cancelReq.title')

@section('content')
@include('admin.partials.page-cards', ['cards' => [['allRequests', 'file', 'blue'], ['openRequests', 'refresh', 'amber'], ['closedRequests', 'clipboard', 'green']]])
<div class="card">
    <div class="card__head">
        <h2 class="chart__title">
            <span data-i18n="cancelReq.listTitle"></span>
            <span class="count-chip" id="totalCount" hidden></span>
        </h2>
    </div>

    <div class="list-bar">
        <div class="tabs" id="tabs">
            <button type="button" class="tab is-active" data-status="" data-i18n="status.all"></button>
            <button type="button" class="tab" data-status="open" data-i18n="status.open"></button>
            <button type="button" class="tab" data-status="closed" data-i18n="status.closed"></button>
        </div>
    </div>

    <div class="alert" id="pageError" hidden></div>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th data-i18n="tickets.col.id"></th>
                    <th data-i18n="tickets.col.user"></th>
                    <th data-i18n="cancelReq.col.childNursery"></th>
                    <th data-i18n="cancelReq.startDate"></th>
                    <th data-i18n="tickets.col.date"></th>
                    <th data-i18n="cancelReq.refund"></th>
                    <th data-i18n="tickets.col.status"></th>
                    <th data-i18n="nurseries.col.actions"></th>
                </tr>
            </thead>
            <tbody id="tbody"></tbody>
        </table>
    </div>

    <p class="muted" id="emptyMsg" data-i18n="cancelReq.empty" hidden></p>

    <div class="pagination">
        <button type="button" id="prevBtn" class="btn btn--ghost" data-i18n="common.prev"></button>
        <span id="pageInfo"></span>
        <button type="button" id="nextBtn" class="btn btn--ghost" data-i18n="common.next"></button>
    </div>
</div>

<div class="modal modal--page" id="modal" hidden>
    <div class="modal__box modal__box--wide">
        <div class="modal__head">
            <h2 data-i18n="cancelReq.details"></h2>
            <button type="button" id="closeModal" class="btn btn--ghost">✕</button>
        </div>

        <div class="nd-hero" id="ndHero" hidden></div>

        <p class="ticket-text" id="description"></p>

        <div class="tabs nd-tabs" id="ndTabs"></div>
        <div class="details" id="details"></div>

        <div id="actionArea" class="decision-card">
            <div class="details__section details__section--block" data-i18n="cancelReq.section.decision"></div>

            <div class="form-group">
                <label for="noteInput" data-i18n="tickets.adminNote"></label>
                <textarea id="noteInput" class="input" rows="3" maxlength="2000"></textarea>
                <small class="cell-sub" data-i18n="cancelReq.emailHint"></small>
            </div>

            <div class="modal__actions">
                <button type="button" id="approveBtn" class="btn" data-i18n="cancelReq.approve"></button>
                <button type="button" id="rejectBtn" class="btn btn--danger" data-i18n="cancelReq.reject"></button>
            </div>
        </div>

        <div class="alert" id="modalError" hidden></div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const tbody = document.getElementById('tbody');
const emptyMsg = document.getElementById('emptyMsg');
const tabs = document.querySelectorAll('#tabs .tab');
const pageError = document.getElementById('pageError');
const prevBtn = document.getElementById('prevBtn');
const nextBtn = document.getElementById('nextBtn');
const pageInfo = document.getElementById('pageInfo');
const modal = document.getElementById('modal');
const details = document.getElementById('details');
const description = document.getElementById('description');
const actionArea = document.getElementById('actionArea');
const noteInput = document.getElementById('noteInput');
const approveBtn = document.getElementById('approveBtn');
const rejectBtn = document.getElementById('rejectBtn');
const modalError = document.getElementById('modalError');

let rows = [];
let currentStatus = '';
let currentPage = 1;
let lastPage = 1;
let selected = null;
let modalErrorKey = null;
let pageErrorKey = null;

function sumPayments(ticket, type, status) {
    return (ticket.booking?.payments ?? [])
        .filter((p) => p.type === type && p.status === status)
        .reduce((sum, p) => sum + Number(p.amount), 0);
}

// A started subscription is refunded for its remaining days, anything else from what was paid
function refundBasis(preview) {
    const key = preview.total_days === null ? 'cancelReq.percentOfPaid' : 'cancelReq.percentOfRemaining';

    return t(key)
        .replace('{percent}', preview.percent)
        .replace('{remaining}', preview.remaining_days)
        .replace('{total}', preview.total_days);
}

// Open requests show the expected refund, closed ones show what was recorded
function refundAmount(ticket) {
    const amount = ticket.refund_preview ?
        ticket.refund_preview.amount :
        sumPayments(ticket, 'refund', 'refunded');

    return Number(amount).toFixed(3);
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

function showModalError(key) {
    modalErrorKey = key;
    modalError.textContent = t(key);
    modalError.hidden = false;
}

function hideModalError() {
    modalErrorKey = null;
    modalError.hidden = true;
}

function renderRows() {
    tbody.replaceChildren();
    emptyMsg.hidden = rows.length > 0;

    rows.forEach((tk) => {
        const isOpen = tk.status !== 'closed';
        const button = el('button', isOpen ? 'btn' : 'btn btn--ghost', t(isOpen ? 'tickets.handle' :
            'common.view'));
        button.type = 'button';
        button.addEventListener('click', () => openModal(tk));

        const percent = tk.refund_preview ? refundBasis(tk.refund_preview) : '';

        const tr = el('tr');
        tr.append(
            cell(el('span', 'ticket-id', '#' + tk.id)),
            cell(stacked(tk.user?.name ?? '-', tk.user?.email ?? '')),
            cell(stacked(tk.booking?.child?.name ?? '-', tk.booking?.nursery?.name ?? '-')),
            cell(formatDate(tk.booking?.start_date)),
            cell(formatDate(tk.created_at)),
            cell(stacked(el('strong', 'amount amount--out', refundAmount(tk)), percent)),
            cell(statusBadge(tk.status)),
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

    const clearSkeleton = skeletonRows(document.getElementById('tbody'));
    const {
        ok,
        data
    } = await apiFetch('/admin/cancellation-requests?' + query);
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
    setCards({
        allRequests: data.counts.all,
        openRequests: (data.counts.open ?? 0) + (data.counts.in_progress ?? 0),
        closedRequests: data.counts.closed ?? 0,
    });

    const totalCount = document.getElementById('totalCount');
    totalCount.textContent = data.total ?? rows.length;
    totalCount.hidden = false;

    currentPage = data.current_page;
    lastPage = data.last_page;
    renderRows();
    renderPager();
}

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

// Requester, child and nursery, request status at the top of the window
function renderHero(tk) {
    const ndHero = document.getElementById('ndHero');
    ndHero.className = 'nd-hero n-card--' + (tk.status === 'closed' ? 'approved' : 'pending');

    const avatar = el('div', 'n-card__avatar', (tk.user?.name ?? '?').trim().charAt(0).toUpperCase());

    const title = el('div', 'n-card__title');
    title.append(
        el('h3', '', tk.user?.name ?? '-'),
        el('span', 'n-card__region', [tk.booking?.child?.name, tk.booking?.nursery?.name].filter(Boolean).join(' · '))
    );

    const chips = el('div', 'nd-hero__chips');
    chips.append(el('span', 'nd-chip', '#' + tk.id), el('span', 'nd-chip', formatDate(tk.created_at)));

    const main = el('div', 'nd-hero__main');
    main.append(title, chips);

    ndHero.replaceChildren(avatar, main, statusBadge(tk.status));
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

function moneyItem(label, value, modifier = '') {
    const item = el('div', 'money-item' + modifier);
    item.append(el('span', 'cell-sub', label), el('strong', '', value));
    return item;
}

function renderDetails() {
    details.replaceChildren();
    const tk = selected;
    renderHero(tk);
    const preview = tk.refund_preview;

    addSection('cancelReq.section.booking');
    addDetail('bookings.col.child', tk.booking?.child?.name);
    addDetail('bookings.col.nursery', tk.booking?.nursery?.name);
    addDetail('cancelReq.bookingStatus', statusBadge(tk.booking.status));
    addDetail('cancelReq.startDate', formatDate(tk.booking.start_date));

    addSection('cancelReq.section.request');
    addDetail('tickets.col.status', statusBadge(tk.status));
    addDetail('tickets.col.user', tk.user?.name);
    addDetail('tickets.email', tk.user?.email);
    addDetail('tickets.col.date', formatDate(tk.created_at));

    if (tk.status === 'closed') {
        addDetail('tickets.adminNote', tk.admin_note);
        addDetail('tickets.closedAt', formatDate(tk.closed_at));
    }

    description.textContent = tk.description;

    const paid = preview ? preview.paid : sumPayments(tk, 'payment', 'paid');
    const refundLabel = preview ?
        t('cancelReq.refund') + ' (' + refundBasis(preview) + ')' :
        t('cancelReq.refund');

    const moneyGroup = addGroup(t('cancelReq.section.money'));
    const moneyGrid = el('div', 'money-grid');
    moneyGrid.append(
        moneyItem(t('bookings.col.price'), tk.booking.price),
        moneyItem(t('cancelReq.paid'), Number(paid).toFixed(3)),
        moneyItem(refundLabel, refundAmount(tk), ' money-item--refund')
    );
    moneyGroup.appendChild(moneyGrid);
    renderTabs();

    actionArea.hidden = tk.status === 'closed';
}

function openModal(ticket) {
    selected = ticket;
    noteInput.value = '';
    hideModalError();
    renderDetails();
    modal.hidden = false;
}

function closeModal() {
    modal.hidden = true;
    selected = null;
}

async function decide(action) {
    hideModalError();
    const note = noteInput.value.trim();

    if (action === 'reject' && !note) {
        showModalError('cancelReq.noteRequired');
        noteInput.focus();
        return;
    }

    if (!await confirmAction(action === 'approve' ? 'cancelReq.confirmApprove' : 'cancelReq.confirmReject',
            action === 'reject')) return;

    approveBtn.disabled = true;
    rejectBtn.disabled = true;

    const {
        ok,
        status
    } = await apiFetch(`/admin/cancellation-requests/${selected.id}/${action}`, {
        method: 'POST',
        body: JSON.stringify({
            admin_note: note || null
        }),
    });

    approveBtn.disabled = false;
    rejectBtn.disabled = false;

    if (!ok) {
        showModalError(status === 409 ? 'cancelReq.notAllowed' : 'common.error');
        return;
    }

    flash(action === 'approve' ? 'flash.cancelApproved' : 'flash.cancelRejected');
    closeModal();
    load(1);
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
approveBtn.addEventListener('click', () => decide('approve'));
rejectBtn.addEventListener('click', () => decide('reject'));
document.getElementById('closeModal').addEventListener('click', closeModal);
modal.addEventListener('click', (e) => {
    if (e.target === modal) closeModal();
});

document.addEventListener('langchange', () => {
    renderRows();
    if (selected) renderDetails();
    if (modalErrorKey) modalError.textContent = t(modalErrorKey);
    if (pageErrorKey) pageError.textContent = t(pageErrorKey);
});

load(1);
</script>
@endpush