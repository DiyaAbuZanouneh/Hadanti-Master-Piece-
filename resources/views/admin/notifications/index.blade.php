@extends('admin.layouts.app')

@section('title_key', 'notif.title')

@section('content')
@include('admin.partials.page-cards', ['cards' => [['allNotes', 'mail', 'blue'], ['unreadNotes', 'chat', 'amber'], ['readNotes', 'clipboard', 'green']]])
<div class="card">
    <div class="card__head">
        <h2 class="chart__title">
            <span data-i18n="notif.listTitle"></span>
            <span class="count-chip" id="totalCount" hidden></span>
        </h2>
        <button type="button" id="readAllBtn" class="btn btn--ghost" data-i18n="notif.readAll"></button>
    </div>

    <div class="alert" id="pageError" hidden></div>

    <ul class="note-list" id="list"></ul>

    <p class="muted" id="emptyMsg" data-i18n="notif.empty" hidden></p>

    <div class="pagination">
        <button type="button" id="prevBtn" class="btn btn--ghost" data-i18n="common.prev"></button>
        <span id="pageInfo"></span>
        <button type="button" id="nextBtn" class="btn btn--ghost" data-i18n="common.next"></button>
    </div>
</div>
@endsection

@push('scripts')
<script>
const TYPE_STYLES = {
    new_nursery: ['--i-building', 'blue'],
    new_user: ['--i-users', 'green'],
    new_ticket: ['--i-chat', 'amber'],
    cancellation_request: ['--i-refresh', 'red'],
    new_booking: ['--i-calendar', 'blue'],
    new_payment: ['--i-card', 'green'],
    new_review: ['--i-star', 'amber'],
    new_contact_message: ['--i-clipboard', 'blue'],
    license_expiring: ['--i-file', 'red'],
    license_expired: ['--i-file', 'red'],
    license_renewal_requested: ['--i-file', 'amber'],
    refund_failed: ['--i-card', 'red'],
    late_payment: ['--i-card', 'amber'],
    dispute_created: ['--i-card', 'red'],
};

const list = document.getElementById('list');
const emptyMsg = document.getElementById('emptyMsg');
const pageError = document.getElementById('pageError');
const readAllBtn = document.getElementById('readAllBtn');
const prevBtn = document.getElementById('prevBtn');
const nextBtn = document.getElementById('nextBtn');
const pageInfo = document.getElementById('pageInfo');

// the item picked in the list under the bell
const target = Number(new URLSearchParams(location.search).get('id'));
let rows = [];
let total = 0;

async function countNotes() {
    const { ok, data } = await apiFetch('/admin/notifications/unread-count');
    if (ok) setCards({ allNotes: total, unreadNotes: data.count, readNotes: Math.max(total - data.count, 0) });
}
let currentPage = 1;
let lastPage = 1;

function showError() {
    pageError.textContent = t('common.error');
    pageError.hidden = false;
}

function actionButton(key, handler) {
    const btn = el('button', 'btn btn--ghost', t(key));
    btn.type = 'button';
    btn.addEventListener('click', handler);
    return btn;
}

function noteItem(n) {
    const [iconName, tone] = TYPE_STYLES[n.type] ?? ['--i-file', 'blue'];

    const icon = el('span', 'stat__icon tone--' + tone);
    icon.style.setProperty('--icon', `var(${iconName})`);

    const head = el('div', 'note__head');
    head.appendChild(el('strong', '', t('notif.type.' + n.type)));
    if (!n.read_at) head.appendChild(el('span', 'badge badge--active', t('notif.new')));

    const body = el('p', 'note__body', n.body ?? '-');
    body.dir = 'auto';

    const info = el('div', 'note__info');
    info.append(head, body, el('small', 'cell-sub', new Date(n.created_at).toLocaleString(getLang())));

    const actions = el('div', 'actions');
    if (n.link) actions.append(actionButton('common.view', () => openNotification(n)));
    if (!n.read_at) actions.append(actionButton('notif.read', () => markRead(n)));

    const item = el('li', (n.read_at ? 'note' : 'note note--unread') + ' note--' + tone + (n.id === target ? ' note--target' : ''));
    item.append(icon, info, actions);
    return item;
}

function renderRows() {
    countNotes();
    list.replaceChildren(...rows.map(noteItem));
    emptyMsg.hidden = rows.length > 0;
}

function renderPager() {
    pageInfo.textContent = currentPage + ' / ' + lastPage;
    prevBtn.disabled = currentPage <= 1;
    nextBtn.disabled = currentPage >= lastPage;
}

async function load(page = 1) {
    pageError.hidden = true;

    const {
        ok,
        data
    } = await apiFetch('/admin/notifications?' + new URLSearchParams({
        page
    }));

    if (!ok) {
        showError();
        return;
    }

    rows = data.data;
    total = data.total;

    const totalCount = document.getElementById('totalCount');
    totalCount.textContent = data.total ?? rows.length;
    totalCount.hidden = false;

    currentPage = data.current_page;
    lastPage = data.last_page;
    renderRows();
    renderPager();
}

async function sendRead(notification) {
    const {
        ok
    } = await apiFetch(`/admin/notifications/${notification.id}/read`, {
        method: 'PATCH',
    });

    if (!ok) showError();
    return ok;
}

async function markRead(notification) {
    if (!await sendRead(notification)) return;

    flash('flash.notifRead');
    load(currentPage);
    refreshUnreadCount();
}

async function openNotification(notification) {
    if (!notification.read_at && !await sendRead(notification)) return;

    location.href = notification.link;
}

readAllBtn.addEventListener('click', async () => {
    const {
        ok
    } = await apiFetch('/admin/notifications/read-all', {
        method: 'POST',
    });

    if (!ok) {
        showError();
        return;
    }

    flash('flash.notifAllRead');
    load(currentPage);
    refreshUnreadCount();
});

prevBtn.addEventListener('click', () => load(currentPage - 1));
nextBtn.addEventListener('click', () => load(currentPage + 1));

document.addEventListener('langchange', () => {
    renderRows();
    if (!pageError.hidden) pageError.textContent = t('common.error');
});

load(1);
</script>
@endpush