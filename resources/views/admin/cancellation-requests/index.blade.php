@extends('admin.layouts.app')

@section('title_key', 'cancelReq.title')

@section('content')
<div class="card">
    <div class="toolbar">
        <select id="statusFilter" class="input input--auto">
            <option value="open" data-i18n="status.open"></option>
            <option value="closed" data-i18n="status.closed"></option>
            <option value="" data-i18n="status.all"></option>
        </select>
    </div>

    <div class="alert" id="pageError" hidden></div>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th data-i18n="tickets.col.id"></th>
                    <th data-i18n="tickets.col.user"></th>
                    <th data-i18n="bookings.col.child"></th>
                    <th data-i18n="bookings.col.nursery"></th>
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

<div class="modal" id="modal" hidden>
    <div class="modal__box">
        <div class="modal__head">
            <h2 data-i18n="cancelReq.details"></h2>
            <button type="button" id="closeModal" class="btn btn--ghost">✕</button>
        </div>

        <dl class="details" id="details"></dl>

        <div id="actionArea">
            <div class="form-group">
                <label for="noteInput" data-i18n="tickets.adminNote"></label>
                <textarea id="noteInput" class="input" rows="3" maxlength="2000"></textarea>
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
const statusFilter = document.getElementById('statusFilter');
const pageError = document.getElementById('pageError');
const prevBtn = document.getElementById('prevBtn');
const nextBtn = document.getElementById('nextBtn');
const pageInfo = document.getElementById('pageInfo');
const modal = document.getElementById('modal');
const details = document.getElementById('details');
const actionArea = document.getElementById('actionArea');
const noteInput = document.getElementById('noteInput');
const approveBtn = document.getElementById('approveBtn');
const rejectBtn = document.getElementById('rejectBtn');
const modalError = document.getElementById('modalError');

let rows = [];
let currentPage = 1;
let lastPage = 1;
let selected = null;
let modalErrorKey = null;

function statusBadge(status) {
    const span = document.createElement('span');
    span.className = 'badge badge--' + status;
    span.textContent = t('status.' + status);
    return span;
}

function formatDate(value) {
    return value ? new Date(value).toLocaleDateString(getLang()) : '-';
}

// Open requests show the expected refund, closed ones show what was recorded
function refundText(ticket) {
    if (ticket.refund_preview) {
        return ticket.refund_preview.amount.toFixed(3) + ' (' + ticket.refund_preview.percent + '%)';
    }

    return (ticket.booking?.payments ?? [])
        .filter((p) => p.type === 'refund' && p.status === 'refunded')
        .reduce((sum, p) => sum + Number(p.amount), 0)
        .toFixed(3);
}

function renderRows() {
    tbody.replaceChildren();
    emptyMsg.hidden = rows.length > 0;

    rows.forEach((tk) => {
        const tr = document.createElement('tr');

        [
            tk.id,
            tk.user?.name ?? '-',
            tk.booking?.child?.name ?? '-',
            tk.booking?.nursery?.name ?? '-',
            formatDate(tk.booking?.start_date),
            formatDate(tk.created_at),
            refundText(tk),
        ].forEach((text) => {
            const td = document.createElement('td');
            td.textContent = text;
            tr.appendChild(td);
        });

        const tdStatus = document.createElement('td');
        tdStatus.appendChild(statusBadge(tk.status));
        tr.appendChild(tdStatus);

        const viewBtn = document.createElement('button');
        viewBtn.type = 'button';
        viewBtn.className = 'btn btn--ghost';
        viewBtn.textContent = t('common.view');
        viewBtn.addEventListener('click', () => openModal(tk));
        const tdActions = document.createElement('td');
        tdActions.appendChild(viewBtn);
        tr.appendChild(tdActions);

        tbody.appendChild(tr);
    });
}

function renderPager() {
    pageInfo.textContent = currentPage + ' / ' + lastPage;
    prevBtn.disabled = currentPage <= 1;
    nextBtn.disabled = currentPage >= lastPage;
}

async function load(page = 1) {
    pageError.hidden = true;

    const query = new URLSearchParams({
        page
    });
    if (statusFilter.value) query.set('status', statusFilter.value);

    const {
        ok,
        data
    } = await apiFetch('/admin/cancellation-requests?' + query);

    if (!ok) {
        pageError.textContent = t('common.error');
        pageError.hidden = false;
        return;
    }

    rows = data.data;
    currentPage = data.current_page;
    lastPage = data.last_page;
    renderRows();
    renderPager();
}

function addDetail(labelKey, value) {
    const dt = document.createElement('dt');
    dt.textContent = t(labelKey);
    const dd = document.createElement('dd');
    if (value instanceof Node) {
        dd.appendChild(value);
    } else {
        dd.textContent = value ?? '-';
    }
    details.append(dt, dd);
}

function renderDetails() {
    details.replaceChildren();
    const tk = selected;

    addDetail('tickets.col.user', tk.user?.name);
    addDetail('tickets.email', tk.user?.email);
    addDetail('bookings.col.child', tk.booking?.child?.name);
    addDetail('bookings.col.nursery', tk.booking?.nursery?.name);
    addDetail('bookings.col.price', tk.booking?.price);
    addDetail('cancelReq.bookingStatus', t('status.' + tk.booking.status));
    addDetail('cancelReq.startDate', formatDate(tk.booking.start_date));
    addDetail('tickets.col.date', formatDate(tk.created_at));
    addDetail('tickets.description', tk.description);
    if (tk.refund_preview) {
        addDetail('cancelReq.paid', tk.refund_preview.paid.toFixed(3));
    }
    addDetail('cancelReq.refund', refundText(tk));
    addDetail('tickets.col.status', statusBadge(tk.status));

    if (tk.status === 'closed') {
        addDetail('tickets.adminNote', tk.admin_note);
        addDetail('tickets.closedAt', formatDate(tk.closed_at));
    }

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

function showModalError(key) {
    modalErrorKey = key;
    modalError.textContent = t(key);
    modalError.hidden = false;
}

function hideModalError() {
    modalErrorKey = null;
    modalError.hidden = true;
}

async function decide(action) {
    hideModalError();
    const note = noteInput.value.trim();

    if (action === 'reject' && !note) {
        showModalError('cancelReq.noteRequired');
        return;
    }

    if (!confirm(t(action === 'approve' ? 'cancelReq.confirmApprove' : 'cancelReq.confirmReject'))) return;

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

    closeModal();
    load(1);
}

statusFilter.addEventListener('change', () => load(1));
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
});

load(1);
</script>
@endpush