@extends('owner.layouts.app')

@section('title_key', 'owner.nav.notifications')

@section('content')
<div class="alert" id="pageError" hidden></div>

<div class="card">
    <div class="card__head">
        <h2 class="chart__title" data-i18n="owner.nav.notifications"></h2>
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
    license_expiring: 'owner.notif.licenseExpiring',
    license_expired: 'owner.notif.licenseExpired',
    booking_expired: 'owner.notif.bookingExpired',
    booking_renewed: 'owner.notif.renewed',
    subscription_suspended: 'owner.notif.suspended',
    booking_cancelled: 'owner.notif.cancelled',
    ticket_replied: 'parent.notif.ticketReplied',
    nursery_edited: 'owner.notif.edited',
    license_renewal_approved: 'owner.notif.renewalApproved',
    license_renewal_rejected: 'owner.notif.renewalRejected',
};

const pageError = document.getElementById('pageError');
const tbody = document.getElementById('tbody');
const moreBtn = document.getElementById('moreBtn');

let items = [];
let page = 1;
let loaded = false;

async function open(item) {
    await apiFetch(`/owner/notifications/${item.id}/read`, {
        method: 'PATCH'
    });
    location.href = item.link ?? '/owner/notifications';
}

function render() {
    if (!loaded) return;

    tbody.replaceChildren();
    document.getElementById('emptyMsg').hidden = items.length > 0;

    items.forEach((item) => {
        const text = TYPE_KEYS[item.type] ? t(TYPE_KEYS[item.type]) : item.title;
        const title = (item.read_at ? '' : '● ') + text;
        const when = new Date(item.created_at).toLocaleString(getLang());

        const btn = el('button', 'btn btn--ghost', t('parent.notif.open'));
        btn.type = 'button';
        btn.addEventListener('click', () => open(item));

        const tr = el('tr');
        tr.append(cell(stacked(title, item.body ?? '')), cell(when), cell(btn));
        tbody.appendChild(tr);
    });
}

async function load() {
    const {
        ok,
        data
    } = await apiFetch(`/owner/notifications?page=${page}`);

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
    await apiFetch('/owner/notifications/read-all', {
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
