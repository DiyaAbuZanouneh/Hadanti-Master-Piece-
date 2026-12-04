@extends('admin.layouts.app')

@section('title_key', 'notif.title')

@section('content')
<div class="card">
    <div class="toolbar">
        <button type="button" id="readAllBtn" class="btn" data-i18n="notif.readAll"></button>
    </div>

    <div class="alert" id="pageError" hidden></div>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th data-i18n="notif.col.type"></th>
                    <th data-i18n="notif.col.details"></th>
                    <th data-i18n="tickets.col.date"></th>
                    <th data-i18n="nurseries.col.actions"></th>
                </tr>
            </thead>
            <tbody id="tbody"></tbody>
        </table>
    </div>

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
const tbody = document.getElementById('tbody');
const emptyMsg = document.getElementById('emptyMsg');
const pageError = document.getElementById('pageError');
const readAllBtn = document.getElementById('readAllBtn');
const prevBtn = document.getElementById('prevBtn');
const nextBtn = document.getElementById('nextBtn');
const pageInfo = document.getElementById('pageInfo');

let rows = [];
let currentPage = 1;
let lastPage = 1;

function showError() {
    pageError.textContent = t('common.error');
    pageError.hidden = false;
}

function actionButton(key, handler) {
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'btn btn--ghost';
    btn.textContent = t(key);
    btn.addEventListener('click', handler);
    return btn;
}

function renderRows() {
    tbody.replaceChildren();
    emptyMsg.hidden = rows.length > 0;

    rows.forEach((n) => {
        const tr = document.createElement('tr');
        if (!n.read_at) tr.className = 'is-unread';

        [
            t('notif.type.' + n.type),
            n.body ?? '-',
            new Date(n.created_at).toLocaleString(getLang()),
        ].forEach((text) => {
            const td = document.createElement('td');
            td.textContent = text;
            tr.appendChild(td);
        });

        const actions = document.createElement('div');
        actions.className = 'actions';
        if (n.link) actions.append(actionButton('common.view', () => open(n)));
        if (!n.read_at) actions.append(actionButton('notif.read', () => markRead(n)));

        const td = document.createElement('td');
        td.appendChild(actions);
        tr.appendChild(td);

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

    load(currentPage);
    refreshUnreadCount();
}

async function open(notification) {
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

    load(currentPage);
    refreshUnreadCount();
});

prevBtn.addEventListener('click', () => load(currentPage - 1));
nextBtn.addEventListener('click', () => load(currentPage + 1));
document.addEventListener('langchange', renderRows);

load(1);
</script>
@endpush