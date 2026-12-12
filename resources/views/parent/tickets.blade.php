@extends('parent.layouts.app')

@section('title_key', 'parent.nav.tickets')

@section('content')
<div class="alert" id="pageError" hidden></div>

@include('parent.partials.policy')

<div class="card card--section">
    <form id="form">
        <div class="form-group">
            <label for="kind" data-i18n="parent.ticket.kind"></label>
            <select id="kind" class="input">
                <option value="complaint" data-i18n="parent.ticket.complaint"></option>
                <option value="cancellation" data-i18n="parent.ticket.cancellation"></option>
            </select>
        </div>

        <div class="form-group">
            <label for="bookingSelect" data-i18n="parent.ticket.booking"></label>
            <select id="bookingSelect" class="input"></select>
            <small class="muted" id="refundHint" hidden></small>
        </div>

        <div class="form-group">
            <label for="description" data-i18n="parent.ticket.description"></label>
            <textarea id="description" class="input" rows="4" maxlength="2000" required></textarea>
        </div>

        <div class="modal__actions">
            <button type="submit" id="sendBtn" class="btn" data-i18n="parent.ticket.send"></button>
        </div>
    </form>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th data-i18n="parent.ticket.kind"></th>
                    <th data-i18n="parent.ticket.description"></th>
                    <th data-i18n="parent.bookings.status"></th>
                </tr>
            </thead>
            <tbody id="tbody"></tbody>
        </table>
    </div>

    <p class="muted" id="emptyMsg" data-i18n="parent.ticket.empty" hidden></p>
</div>
@endsection

@push('scripts')
<script>
const CANCELLABLE = ['pending', 'accepted', 'paid'];

const pageError = document.getElementById('pageError');
const form = document.getElementById('form');
const sendBtn = document.getElementById('sendBtn');
const kind = document.getElementById('kind');
const bookingSelect = document.getElementById('bookingSelect');
const tbody = document.getElementById('tbody');

let bookings = [];
let tickets = null;
let pageErrorKey = null;

function showPageError(key) {
    pageErrorKey = key;
    pageError.textContent = t(key);
    pageError.hidden = false;
    pageError.scrollIntoView({
        block: 'nearest'
    });
}

function hidePageError() {
    pageErrorKey = null;
    pageError.hidden = true;
}

function bookingText(booking) {
    return `#${booking.id} · ${booking.nursery?.name ?? '-'} · ${formatDate(booking.start_date)}`;
}

function fillBookings() {
    const cancellation = kind.value === 'cancellation';
    const list = cancellation ? bookings.filter((b) => CANCELLABLE.includes(b.status)) : bookings;
    const selected = bookingSelect.value;

    bookingSelect.replaceChildren();

    if (!cancellation) {
        const none = el('option', '', t('parent.ticket.noBooking'));
        none.value = '';
        bookingSelect.appendChild(none);
    }

    list.forEach((booking) => {
        const option = el('option', '', bookingText(booking));
        option.value = booking.id;
        bookingSelect.appendChild(option);
    });

    if ([...bookingSelect.options].some((o) => o.value === selected)) bookingSelect.value = selected;
}

// Asking to cancel a paid booking: the policy and what it returns today
function showRefundHint() {
    const hint = document.getElementById('refundHint');
    const booking = bookings.find((b) => String(b.id) === bookingSelect.value);
    const lines = [];

    if (kind.value === 'cancellation') {
        if (cancellationPolicy) lines.push(policyShort());
        if (booking?.refund_estimate) lines.push(estimateText(booking) + ' ' + t('parent.policy.estimateNote'));
    }

    hint.textContent = lines.join(' ');
    hint.hidden = lines.length === 0;
}

function render() {
    if (!tickets) return;

    tbody.replaceChildren();
    document.getElementById('emptyMsg').hidden = tickets.length > 0;

    tickets.forEach((ticket) => {
        const type = ticket.category === 'cancellation' ? 'cancellation' : 'complaint';
        const booking = ticket.booking ? bookingText(ticket.booking) : '';

        const status = el('div');
        status.appendChild(statusBadge(ticket.status));
        if (ticket.admin_note) {
            status.appendChild(el('small', 'cell-sub', `${t('parent.ticket.reply')}: ${ticket.admin_note}`));
        }


        // The sender can pull back a ticket nobody answered yet
        if (ticket.status === 'open' && !ticket.admin_note) {
            const withdrawBtn = el('button', 'btn btn--ghost', t('support.withdraw'));
            withdrawBtn.type = 'button';
            withdrawBtn.addEventListener('click', () => withdrawTicket(ticket));
            status.appendChild(withdrawBtn);
        }

        const tr = el('tr');
        tr.append(
            cell(stacked(t('parent.ticket.' + type), booking)),
            cell(ticket.description),
            cell(status)
        );
        tbody.appendChild(tr);
    });
}

async function withdrawTicket(ticket) {
    if (!await confirmAction('support.confirmWithdraw', true)) return;

    const {
        ok,
        data
    } = await apiFetch('/parent/tickets' + '/' + ticket.id + '/withdraw', {
        method: 'POST'
    });

    if (!ok) {
        showPageError(data.code === 'not_withdrawable' ? 'support.notWithdrawable' : 'common.error');
        load();
        return;
    }

    flash('support.withdrawn');
    load();
}

async function load() {
    const clearSkeleton = skeletonRows(document.getElementById('tbody'));
    const [bookingsResult, ticketsResult] = await Promise.all([
        apiFetch('/parent/bookings'),
        apiFetch('/parent/tickets'),
    ]);

    clearSkeleton();

    if (!bookingsResult.ok || !ticketsResult.ok) {
        showPageError('common.error');
        return;
    }

    bookings = bookingsResult.data.bookings;
    tickets = ticketsResult.data.tickets;
    fillBookings();
    showRefundHint();
    render();
}

form.addEventListener('submit', async (e) => {
    e.preventDefault();
    hidePageError();

    if (kind.value === 'cancellation' && !bookingSelect.value) {
        showPageError('parent.error.noBooking');
        return;
    }

    sendBtn.disabled = true;

    const {
        ok,
        status,
        data
    } = await apiFetch('/parent/tickets', {
        method: 'POST',
        body: JSON.stringify({
            kind: kind.value,
            booking_id: bookingSelect.value ? Number(bookingSelect.value) : null,
            description: document.getElementById('description').value.trim(),
        }),
    });

    sendBtn.disabled = false;

    if (!ok) {
        const codeKeys = {
            not_cancellable: 'parent.error.notCancellable',
            already_requested: 'parent.error.alreadyRequested',
        };
        const fallback = status === 422 ? 'owner.error.validation' : 'common.error';
        showPageError(codeKeys[data.code] ?? fallback);
        return;
    }

    document.getElementById('description').value = '';
    flash('parent.flash.ticketSent');
    load();
});

kind.addEventListener('change', () => {
    fillBookings();
    showRefundHint();
});
bookingSelect.addEventListener('change', showRefundHint);
document.addEventListener('policyloaded', showRefundHint);

document.addEventListener('langchange', () => {
    fillBookings();
    showRefundHint();
    render();
    if (pageErrorKey) pageError.textContent = t(pageErrorKey);
});

load();
</script>
@endpush