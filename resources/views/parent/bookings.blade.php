@extends('parent.layouts.app')

@section('title_key', 'parent.nav.bookings')

@section('content')
<div class="alert" id="pageError" hidden></div>

<div class="card">
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th data-i18n="owner.bookings.child"></th>
                    <th data-i18n="parent.search.name"></th>
                    <th data-i18n="owner.bookings.period"></th>
                    <th data-i18n="owner.bookings.price"></th>
                    <th data-i18n="parent.bookings.status"></th>
                </tr>
            </thead>
            <tbody id="tbody"></tbody>
        </table>
    </div>

    <p class="muted" id="emptyMsg" data-i18n="parent.bookings.empty" hidden></p>
</div>
@endsection

@push('scripts')
<script>
const pageError = document.getElementById('pageError');
const tbody = document.getElementById('tbody');
const emptyMsg = document.getElementById('emptyMsg');

let bookings = null;
let pageErrorKey = null;

function showPageError(key) {
    pageErrorKey = key;
    pageError.textContent = t(key);
    pageError.hidden = false;
}

function periodText(booking) {
    const start = formatDate(booking.start_date);
    if (booking.type === 'daily') return start;

    return `${start} - ${formatDate(booking.end_date)}`;
}

async function pay(bookingId, button) {
    pageErrorKey = null;
    pageError.hidden = true;
    button.disabled = true;

    const {
        ok,
        data
    } = await apiFetch(`/parent/bookings/${bookingId}/checkout`, {
        method: 'POST'
    });

    if (!ok) {
        const codeKeys = {
            not_payable: 'parent.error.notPayable',
            already_paid: 'parent.error.alreadyPaid',
        };
        showPageError(codeKeys[data.code] ?? 'parent.error.payment');
        load();
        return;
    }

    // Stripe's own payment page
    location.href = data.url;
}


function statusCell(booking) {
    const box = el('div');
    box.appendChild(statusBadge(booking.status));

    if (booking.status === 'rejected' && booking.reject_reason) {
        box.appendChild(el('small', 'cell-sub', booking.reject_reason));
    }


    const today = new Date().toLocaleDateString('en-CA');

    if (booking.status === 'accepted' && booking.end_date.slice(0, 10) >= today) {
        const btn = el('button', 'btn', t('parent.pay.button'));
        btn.type = 'button';
        btn.addEventListener('click', () => pay(booking.id, btn));
        box.appendChild(btn);
    }

    return box;
}

function render() {
    if (!bookings) return;

    tbody.replaceChildren();
    emptyMsg.hidden = bookings.length > 0;

    bookings.forEach((booking) => {
        const tr = el('tr');
        tr.append(
            cell(booking.child?.name),
            cell(booking.nursery?.name),
            cell(stacked(periodText(booking), t('bookings.type.' + booking.type))),
            cell(booking.price),
            cell(statusCell(booking))
        );
        tbody.appendChild(tr);
    });
}

async function load() {
    const {
        ok,
        data
    } = await apiFetch('/parent/bookings');

    if (!ok) {
        showPageError('common.error');
        return;
    }

    bookings = data.bookings;
    render();
}

document.addEventListener('langchange', () => {
    render();
    if (pageErrorKey) pageError.textContent = t(pageErrorKey);
});

// Stripe sends the parent back here with ?session_id=...
async function confirmPayment() {
    const sessionId = new URLSearchParams(location.search).get('session_id');
    if (!sessionId) return;

    const {
        ok,
        data
    } = await apiFetch('/parent/payments/confirm', {
        method: 'POST',
        body: JSON.stringify({
            session_id: sessionId
        }),
    });

    if (!ok) {
        showPageError('parent.error.payment');
        return;
    }

    history.replaceState(null, '', location.pathname);

    if (data.paid) flash('parent.flash.paid');
    else showPageError('parent.error.notPaid');
}

confirmPayment().then(load);
</script>
@endpush