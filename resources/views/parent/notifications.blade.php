@extends('parent.layouts.app')

@section('title_key', 'parent.nav.notifications')

@section('content')
<div class="alert" id="pageError" hidden></div>

<div class="card">
    <div class="card__head">
        <h2 class="chart__title" data-i18n="parent.nav.notifications"></h2>
        <button type="button" id="readAllBtn" class="btn btn--ghost" data-i18n="parent.notif.readAll"></button>
    </div>

    <div class="table-wrap">
        <table class="table">
            <tbody id="tbody"></tbody>
        </table>
    </div>

    <p class="muted" id="emptyMsg" data-i18n="parent.notif.empty" hidden></p>

    <div class="modal__actions">
        <button type="button" id="moreBtn" class="btn btn--ghost" data-i18n="parent.notif.more" hidden></button>
    </div>
</div>
@endsection

@push('scripts')
<script>
// the stored title is English; these show it in the page language
const TYPE_KEYS = {
    booking_accepted: 'parent.notif.accepted',
    booking_rejected: 'parent.notif.rejected',
    payment_received: 'parent.notif.paid',
    late_payment_refunded: 'parent.notif.latePayment',
    booking_cancelled: 'parent.notif.cancelled',
    ticket_replied: 'parent.notif.ticketReplied',
    booking_moved: 'parent.notif.moved',
    booking_refunded: 'parent.notif.refunded',
    booking_expired: 'parent.notif.expired',
    booking_renewed: 'parent.notif.renewed',
    renewal_failed: 'parent.notif.renewalFailed',
    subscription_suspended: 'parent.notif.suspended',
    cancellation_rejected: 'parent.notif.cancelRejected',
    daily_summary: 'parent.notif.summary',
};

const ALERT_KEYS = {
    'Fever': 'teacher.alert.kind.fever',
    'Fall': 'teacher.alert.kind.fall',
    'Health alert': 'teacher.alert.kind.other',
};

const pageError = document.getElementById('pageError');
const tbody = document.getElementById('tbody');
const moreBtn = document.getElementById('moreBtn');

let items = [];
let page = 1;
let loaded = false;

function titleText(item) {
    if (item.type === 'child_alert') {
        const kind = ALERT_KEYS[item.title] ? t(ALERT_KEYS[item.title]) : item.title;
        return `${t('parent.notif.alert')}: ${kind}`;
    }

    return TYPE_KEYS[item.type] ? t(TYPE_KEYS[item.type]) : item.title;
}

async function open(item) {
    await apiFetch(`/parent/notifications/${item.id}/read`, {
        method: 'PATCH'
    });
    location.href = item.type === 'child_alert' ? '/parent/report' : (item.link ?? '/parent/notifications');
}

function render() {
    if (!loaded) return;

    tbody.replaceChildren();
    document.getElementById('emptyMsg').hidden = items.length > 0;

    items.forEach((item) => {
        const title = (item.read_at ? '' : '● ') + titleText(item);
        const when = new Date(item.created_at).toLocaleString(getLang());

        const btn = el('button', 'btn btn--ghost', t('parent.notif.open'));
        btn.type = 'button';
        btn.addEventListener('click', () => open(item));

        const text = stacked(title, item.body ?? '');
        // The daily summary has one line per detail
        if (item.type === 'daily_summary') text.style.whiteSpace = 'pre-line';

        const tr = el('tr');
        tr.append(cell(text), cell(when), cell(btn));
        tbody.appendChild(tr);
    });
}

async function load() {
    const clearSkeleton = skeletonRows(document.getElementById('tbody'));
    const {
        ok,
        data
    } = await apiFetch(`/parent/notifications?page=${page}`);

    clearSkeleton();

    if (!ok) {
        pageError.textContent = t('common.error');
        pageError.hidden = false;
        return;
    }

    items = page === 1 ? data.data : items.concat(data.data);
    loaded = true;
    moreBtn.hidden = data.current_page >= data.last_page;
    render();
}

moreBtn.addEventListener('click', () => {
    page += 1;
    load();
});

document.getElementById('readAllBtn').addEventListener('click', async () => {
    await apiFetch('/parent/notifications/read-all', {
        method: 'POST'
    });
    page = 1;
    load();
    refreshUnread();
});

document.addEventListener('langchange', render);

load();
</script>
@endpush