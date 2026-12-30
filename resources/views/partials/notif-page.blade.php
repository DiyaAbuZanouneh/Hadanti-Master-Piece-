{{-- Notifications page, laid out like the admin's; $role is "parent", "teacher" or "owner" --}}
<div class="alert" id="pageError" hidden></div>

<div class="card">
    <div class="card__head">
        <h2 class="chart__title">
            <span data-i18n="notif.listTitle"></span>
            <span class="count-chip" id="totalCount" hidden></span>
        </h2>
        <button type="button" id="readAllBtn" class="btn btn--ghost" data-i18n="notif.readAll"></button>
    </div>

    <ul class="note-list" id="list"></ul>

    <p class="muted" id="emptyMsg" data-i18n="notif.empty" hidden></p>

    <div class="pagination">
        <button type="button" id="prevBtn" class="btn btn--ghost" data-i18n="common.prev"></button>
        <span id="pageInfo"></span>
        <button type="button" id="nextBtn" class="btn btn--ghost" data-i18n="common.next"></button>
    </div>
</div>

@push('scripts')
<script src="{{ asset('js/notif-menu.js') }}"></script>
<script>
(function () {
const ROLE = '{{ $role }}';
const API = `/${ROLE}/notifications`;

const TYPE_STYLES = {
    booking_accepted: ['--i-calendar', 'green'],
    booking_rejected: ['--i-calendar', 'red'],
    booking_cancelled: ['--i-calendar', 'red'],
    booking_moved: ['--i-refresh', 'blue'],
    booking_expired: ['--i-calendar', 'amber'],
    booking_renewed: ['--i-refresh', 'green'],
    booking_refunded: ['--i-card', 'amber'],
    late_payment_refunded: ['--i-card', 'amber'],
    payment_received: ['--i-card', 'green'],
    renewal_failed: ['--i-card', 'red'],
    subscription_suspended: ['--i-card', 'red'],
    cancellation_rejected: ['--i-calendar', 'red'],
    ticket_replied: ['--i-chat', 'amber'],
    daily_summary: ['--i-clipboard', 'blue'],
    child_alert: ['--i-help', 'red'],
    classroom_assigned: ['--i-users', 'blue'],
    nursery_edited: ['--i-building', 'blue'],
    license_expiring: ['--i-file', 'amber'],
    license_expired: ['--i-file', 'red'],
    license_renewal_approved: ['--i-file', 'green'],
    license_renewal_rejected: ['--i-file', 'red'],
};

const list = document.getElementById('list');
const emptyMsg = document.getElementById('emptyMsg');
const pageError = document.getElementById('pageError');
const prevBtn = document.getElementById('prevBtn');
const nextBtn = document.getElementById('nextBtn');

// the item picked in the list under the bell
let target = Number(new URLSearchParams(location.search).get('id')) || null;
let rows = [];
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

// Where "view" leads; nothing when it would only bring the user back here
function linkOf(n) {
    if (n.type === 'child_alert') return '/parent/report';

    return n.link && n.link !== location.pathname ? n.link : null;
}

function noteItem(n) {
    const [iconName, tone] = TYPE_STYLES[n.type] ?? ['--i-file', 'blue'];

    const icon = el('span', 'stat__icon tone--' + tone);
    icon.style.setProperty('--icon', `var(${iconName})`);

    const head = el('div', 'note__head');
    head.appendChild(el('strong', '', notifTitle(ROLE, n)));
    if (!n.read_at) head.appendChild(el('span', 'badge badge--active', t('notif.new')));

    const body = el('p', 'note__body', n.body ?? '');
    body.style.unicodeBidi = 'plaintext';
    body.style.textAlign = document.documentElement.dir === 'rtl' ? 'right' : 'left';
    // The daily summary has one line per detail
    body.style.whiteSpace = 'pre-line';

    const info = el('div', 'note__info');
    info.append(head, body, el('small', 'cell-sub', new Date(n.created_at).toLocaleString(getLang())));

    const actions = el('div', 'actions');
    const link = linkOf(n);
    if (link) actions.append(actionButton('common.view', () => openNotification(n, link)));
    if (!n.read_at) actions.append(actionButton('notif.read', () => markRead(n)));

    const item = el('li', (n.read_at ? 'note' : 'note note--unread') + ' note--' + tone + (n.id === target ? ' note--target' : ''));
    item.append(icon, info, actions);
    return item;
}

function render() {
    list.replaceChildren(...rows.map(noteItem));
    emptyMsg.hidden = rows.length > 0;
    document.getElementById('pageInfo').textContent = currentPage + ' / ' + lastPage;
    prevBtn.disabled = currentPage <= 1;
    nextBtn.disabled = currentPage >= lastPage;
}

async function load(page = 1) {
    pageError.hidden = true;

    const { ok, data } = await apiFetch(API + '?page=' + page);
    if (!ok) return showError();

    rows = data.data;
    currentPage = data.current_page;
    lastPage = data.last_page;

    const totalCount = document.getElementById('totalCount');
    totalCount.textContent = data.total ?? rows.length;
    totalCount.hidden = false;
    render();
}

async function sendRead(n) {
    const { ok } = await apiFetch(`${API}/${n.id}/read`, { method: 'PATCH' });
    if (!ok) showError();
    return ok;
}

async function markRead(n) {
    if (!await sendRead(n)) return;

    load(currentPage);
    if (typeof refreshUnread === 'function') refreshUnread();
}

async function openNotification(n, link) {
    if (!n.read_at && !await sendRead(n)) return;

    location.href = link;
}

document.getElementById('readAllBtn').addEventListener('click', async () => {
    const { ok } = await apiFetch(API + '/read-all', { method: 'POST' });
    if (!ok) return showError();

    load(currentPage);
    if (typeof refreshUnread === 'function') refreshUnread();
});

prevBtn.addEventListener('click', () => load(currentPage - 1));
nextBtn.addEventListener('click', () => load(currentPage + 1));
document.addEventListener('langchange', render);

load().then(() => list.querySelector('.note--target')?.scrollIntoView({ block: 'center' }));
})();
</script>
@endpush
