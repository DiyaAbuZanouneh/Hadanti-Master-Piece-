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

function statusCell(booking) {
    const box = el('div');
    box.appendChild(statusBadge(booking.status));

    if (booking.status === 'rejected' && booking.reject_reason) {
        box.appendChild(el('small', 'cell-sub', booking.reject_reason));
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

load();
</script>
@endpush