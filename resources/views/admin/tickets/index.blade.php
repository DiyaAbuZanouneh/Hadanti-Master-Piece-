@extends('admin.layouts.app')

@section('title_key', 'tickets.title')

@section('content')
@include('admin.partials.stat-cards', ['cards' => [
    ['total' => 'open_tickets', 'label' => 'openTickets', 'icon' => 'chat', 'tone' => 'red', 'hint' => 'tickets'],
    ['total' => 'in_progress_tickets', 'label' => 'inProgressTickets', 'icon' => 'refresh', 'tone' => 'amber'],
    ['total' => 'closed_tickets', 'label' => 'closedTickets', 'icon' => 'clipboard', 'tone' => 'green'],
]])

<div class="card">
    <div class="card__head">
        <h2 class="chart__title">
            <span data-i18n="tickets.listTitle"></span>
            <span class="count-chip" id="totalCount" hidden></span>
        </h2>
    </div>

    <div class="list-bar">
        <div class="tabs" id="tabs">
            <button type="button" class="tab is-active" data-status="" data-i18n="status.all"></button>
            <button type="button" class="tab" data-status="open" data-i18n="status.open"></button>
            <button type="button" class="tab" data-status="in_progress" data-i18n="status.in_progress"></button>
            <button type="button" class="tab" data-status="closed" data-i18n="status.closed"></button>
        </div>

        <form class="toolbar toolbar--row" id="filterForm">
            <div class="toolbar--search">
                <input type="search" id="searchInput" class="input toolbar__search" maxlength="100">
            </div>

            <div class="toolbar__field">
                <label for="typeFilter" data-i18n="tickets.col.type"></label>
                <select id="typeFilter" class="input input--auto">
                    <option value="" data-i18n="status.all"></option>
                    <option value="complaint" data-i18n="type.complaint"></option>
                    <option value="inquiry" data-i18n="type.inquiry"></option>
                    <option value="suggestion" data-i18n="type.suggestion"></option>
                </select>
            </div>

            <div class="toolbar__field">
                <label for="roleFilter" data-i18n="tickets.col.role"></label>
                <select id="roleFilter" class="input input--auto">
                    <option value="" data-i18n="status.all"></option>
                    <option value="parent" data-i18n="role.parent"></option>
                    <option value="owner" data-i18n="role.owner"></option>
                    <option value="teacher" data-i18n="role.teacher"></option>
                </select>
            </div>

            <button type="submit" class="btn" data-i18n="common.search" hidden></button>
        </form>
    </div>

    <div class="alert" id="pageError" hidden></div>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th data-i18n="tickets.col.id"></th>
                    <th data-i18n="tickets.col.subject"></th>
                    <th data-i18n="tickets.col.user"></th>
                    <th data-i18n="tickets.col.type"></th>
                    <th data-i18n="tickets.col.nursery"></th>
                    <th data-i18n="tickets.col.date"></th>
                    <th data-i18n="tickets.col.status"></th>
                    <th data-i18n="nurseries.col.actions"></th>
                </tr>
            </thead>
            <tbody id="tbody"></tbody>
        </table>
    </div>

    <p class="muted" id="emptyMsg" data-i18n="tickets.empty" hidden></p>

    <div class="pagination">
        <button type="button" id="prevBtn" class="btn btn--ghost" data-i18n="common.prev"></button>
        <span id="pageInfo"></span>
        <button type="button" id="nextBtn" class="btn btn--ghost" data-i18n="common.next"></button>
    </div>
</div>

<div class="modal modal--page" id="modal" hidden>
    <div class="modal__box modal__box--wide">
        <div class="modal__head">
            <h2 data-i18n="tickets.details"></h2>
            <button type="button" id="closeModal" class="btn btn--ghost">✕</button>
        </div>

        <div class="nd-hero" id="ndHero" hidden></div>

        <p class="ticket-text" id="description"></p>

        <div class="details" id="details"></div>

        <div id="replyArea">
            <div class="details__section" data-i18n="tickets.sectionReply"></div>

            <div class="form-group">
                <label for="statusSelect" data-i18n="tickets.statusLabel"></label>
                <select id="statusSelect" class="input">
                    <option value="open" data-i18n="status.open"></option>
                    <option value="in_progress" data-i18n="status.in_progress"></option>
                    <option value="closed" data-i18n="status.closed"></option>
                </select>
            </div>

            <div class="form-group">
                <label for="noteInput" data-i18n="tickets.adminNote"></label>
                <textarea id="noteInput" class="input" rows="3" maxlength="2000"></textarea>
                <small class="cell-sub" data-i18n="tickets.emailHint"></small>
            </div>

            <div class="modal__actions">
                <button type="button" id="saveBtn" class="btn" data-i18n="tickets.save"></button>
            </div>
        </div>

        <p class="modal__actions" id="cancelArea" hidden>
            <a class="btn btn--link" href="/admin/cancellation-requests" data-i18n="tickets.cancelLink"></a>
        </p>

        <div class="alert" id="modalError" hidden></div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const tbody = document.getElementById('tbody');
const emptyMsg = document.getElementById('emptyMsg');
const tabs = document.querySelectorAll('#tabs .tab');
const typeFilter = document.getElementById('typeFilter');
const roleFilter = document.getElementById('roleFilter');
const filterForm = document.getElementById('filterForm');
const searchInput = document.getElementById('searchInput');
const pageError = document.getElementById('pageError');
const prevBtn = document.getElementById('prevBtn');
const nextBtn = document.getElementById('nextBtn');
const pageInfo = document.getElementById('pageInfo');
const modal = document.getElementById('modal');
const details = document.getElementById('details');
const description = document.getElementById('description');
const replyArea = document.getElementById('replyArea');
const cancelArea = document.getElementById('cancelArea');
const statusSelect = document.getElementById('statusSelect');
const noteInput = document.getElementById('noteInput');
const saveBtn = document.getElementById('saveBtn');
const modalError = document.getElementById('modalError');

let rows = [];
let currentStatus = '';
let currentPage = 1;
let lastPage = 1;
let selected = null;
let modalErrorKey = null;
let pageErrorKey = null;

function typeBadge(type) {
    if (!type) return el('span', '', '-');

    return el('span', 'badge badge--type-' + type, t('type.' + type));
}

function categoryLabel(category) {
    if (category === 'cancellation') return t('nav.cancelRequests');

    return category ?? '-';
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


function renderRows() {
    tbody.replaceChildren();
    emptyMsg.hidden = rows.length > 0;

    rows.forEach((tk) => {
        const subject = el('div');
        subject.append(
            el('strong', '', categoryLabel(tk.category)),
            el('small', 'cell-sub cell-clip', tk.description)
        );

        const isOpen = tk.status !== 'closed';
        const button = el('button', isOpen ? 'btn' : 'btn btn--ghost', t(isOpen ? 'tickets.handle' :
            'common.view'));
        button.type = 'button';
        button.addEventListener('click', () => openModal(tk.id));

        const tr = el('tr');
        tr.append(
            cell(el('span', 'ticket-id', '#' + tk.id)),
            cell(subject),
            cell(stacked(tk.user?.name ?? '-', tk.user?.role ? t('role.' + tk.user.role) : '')),
            cell(typeBadge(tk.type)),
            cell(tk.nursery?.name ?? '-'),
            cell(formatDate(tk.created_at)),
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
    if (typeFilter.value) query.set('type', typeFilter.value);
    if (roleFilter.value) query.set('role', roleFilter.value);

    if (searchInput.value.trim()) {
        query.set('search', searchInput.value.trim());
    }

    const clearSkeleton = skeletonRows(document.getElementById('tbody'));
    const {
        ok,
        data
    } = await apiFetch('/admin/tickets?' + query);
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
    currentPage = data.current_page;
    lastPage = data.last_page;

    const totalCount = document.getElementById('totalCount');
    totalCount.textContent = data.total ?? rows.length;
    totalCount.hidden = false;

    renderRows();
    renderPager();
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

// Who sent it, what it is about and where it stands, at the top of the window
function renderHero(tk) {
    const ndHero = document.getElementById('ndHero');
    const tone = {
        open: 'pending',
        in_progress: 'progress',
        closed: 'approved'
    };
    ndHero.className = 'nd-hero n-card--' + (tone[tk.status] ?? 'suspended');

    const avatar = el('div', 'n-card__avatar', (tk.user?.name ?? '?').trim().charAt(0).toUpperCase());

    const title = el('div', 'n-card__title');
    title.append(
        el('h3', '', categoryLabel(tk.category)),
        el('span', 'n-card__region', [tk.user?.name, tk.user?.role ? t('role.' + tk.user.role) : null]
            .filter(Boolean).join(' · '))
    );

    const chips = el('div', 'nd-hero__chips');
    chips.append(
        el('span', 'nd-chip', '#' + tk.id),
        typeBadge(tk.type),
        el('span', 'nd-chip', formatDate(tk.created_at))
    );

    const main = el('div', 'nd-hero__main');
    main.append(title, chips);

    ndHero.replaceChildren(avatar, main, statusBadge(tk.status));
    ndHero.hidden = false;
}

let currentGroup = null;

function renderDetails() {
    details.replaceChildren();
    const tk = selected;

    renderHero(tk);

    currentGroup = el('div', 'nd-group');
    details.appendChild(currentGroup);

    // id, status, type, name, role and category are already in the hero above
    addDetail('tickets.email', tk.user?.email);
    addDetail('tickets.col.nursery', tk.nursery?.name);
    addDetail('tickets.booking', tk.booking_id);

    if (tk.status === 'closed') {
        addDetail('tickets.closedBy', tk.closer?.name);
        addDetail('tickets.closedAt', formatDate(tk.closed_at));
    }

    description.textContent = tk.description;

    const isCancellation = tk.category === 'cancellation';
    replyArea.hidden = isCancellation;
    cancelArea.hidden = !isCancellation;
}

async function openModal(id) {
    hidePageError();

    const {
        ok,
        data
    } = await apiFetch('/admin/tickets/' + id);

    if (!ok) {
        showPageError('common.error');
        return;
    }

    selected = data;
    statusSelect.value = data.status;
    noteInput.value = data.admin_note ?? '';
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

async function save() {
    hideModalError();
    saveBtn.disabled = true;

    const {
        ok,
        status
    } = await apiFetch('/admin/tickets/' + selected.id, {
        method: 'PATCH',
        body: JSON.stringify({
            status: statusSelect.value,
            admin_note: noteInput.value,
        }),
    });

    saveBtn.disabled = false;

    if (!ok) {
        showModalError(status === 409 ? 'tickets.useCancellation' : 'common.error');
        return;
    }

    flash('flash.ticketSaved');
    closeModal();
    load(currentPage);
}

tabs.forEach((tab) => {
    tab.addEventListener('click', () => {
        currentStatus = tab.dataset.status;
        tabs.forEach((item) => item.classList.toggle('is-active', item === tab));
        load(1);
    });
});

typeFilter.addEventListener('change', () => load(1));
roleFilter.addEventListener('change', () => load(1));
prevBtn.addEventListener('click', () => load(currentPage - 1));
nextBtn.addEventListener('click', () => load(currentPage + 1));
saveBtn.addEventListener('click', save);
document.getElementById('closeModal').addEventListener('click', closeModal);
modal.addEventListener('click', (e) => {
    if (e.target === modal) closeModal();
});

function applySearchPlaceholder() {
    searchInput.placeholder = t('tickets.search');
}

filterForm.addEventListener('submit', (e) => {
    e.preventDefault();
    load(1);
});

document.addEventListener('langchange', () => {
    applySearchPlaceholder();
    renderRows();
    if (selected) renderDetails();
    if (modalErrorKey) modalError.textContent = t(modalErrorKey);
    if (pageErrorKey) pageError.textContent = t(pageErrorKey);
});

applySearchPlaceholder();
load(1);
</script>
@endpush