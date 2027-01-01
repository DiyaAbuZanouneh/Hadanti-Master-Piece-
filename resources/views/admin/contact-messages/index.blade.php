@extends('admin.layouts.app')

@section('title_key', 'contactMessages.title')

@section('content')
<div class="stats-grid stats-grid--kpi">
    <div class="stat stat--blue">
        <div class="stat__head">
            <span class="stat__icon" style="--icon: var(--i-clipboard)"></span>
            <span class="stat__label" data-i18n="contactMessages.stats.total"></span>
        </div>
        <div class="stat__value" id="statTotal">-</div>
    </div>
    <div class="stat stat--amber">
        <div class="stat__head">
            <span class="stat__icon" style="--icon: var(--i-star)"></span>
            <span class="stat__label" data-i18n="contactMessages.stats.new"></span>
        </div>
        <div class="stat__value" id="statNew">-</div>
    </div>
    <div class="stat stat--green">
        <div class="stat__head">
            <span class="stat__icon" style="--icon: var(--i-clipboard)"></span>
            <span class="stat__label" data-i18n="contactMessages.stats.handled"></span>
        </div>
        <div class="stat__value" id="statHandled">-</div>
    </div>
</div>

<div class="card">
    <div class="card__head">
        <h2 class="chart__title">
            <span data-i18n="contactMessages.listTitle"></span>
            <span class="count-chip" id="totalCount" hidden></span>
        </h2>
    </div>

    <div class="list-bar">
        <div class="tabs" id="tabs">
            <button type="button" class="tab is-active" data-filter="" data-i18n="status.all"></button>
            <button type="button" class="tab" data-filter="new" data-i18n="contactMessages.status.new"></button>
            <button type="button" class="tab" data-filter="handled" data-i18n="contactMessages.status.handled"></button>
        </div>
    </div>

    <div class="alert" id="pageError" hidden></div>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th data-i18n="contactMessages.col.from"></th>
                    <th data-i18n="contactMessages.col.message"></th>
                    <th data-i18n="contactMessages.col.date"></th>
                    <th data-i18n="contactMessages.col.status"></th>
                    <th data-i18n="nurseries.col.actions"></th>
                </tr>
            </thead>
            <tbody id="tbody"></tbody>
        </table>
    </div>

    <p class="muted" id="emptyMsg" data-i18n="contactMessages.empty" hidden></p>

    <div class="pagination" id="pager" hidden>
        <button type="button" class="btn btn--ghost" id="prevBtn" data-i18n="common.prev"></button>
        <span id="pageInfo"></span>
        <button type="button" class="btn btn--ghost" id="nextBtn" data-i18n="common.next"></button>
    </div>
</div>

<div class="modal modal--page" id="modal" hidden>
    <form class="modal__box" id="form">
        <div class="modal__head">
            <h2 id="modalTitle"></h2>
            <button type="button" id="closeModal" class="btn btn--ghost">✕</button>
        </div>

        <p id="modalBody" style="white-space: pre-wrap"></p>

        <div class="form-group">
            <label for="noteInput" data-i18n="contactMessages.note"></label>
            <textarea id="noteInput" class="input" rows="3" maxlength="1000"></textarea>
        </div>

        <div class="alert" id="modalError" hidden></div>

        <div class="modal__actions">
            <button type="submit" id="saveBtn" class="btn"></button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
const tbody = document.getElementById('tbody');
const emptyMsg = document.getElementById('emptyMsg');
const tabs = document.querySelectorAll('#tabs .tab');
const pageError = document.getElementById('pageError');
const pager = document.getElementById('pager');
const pageInfo = document.getElementById('pageInfo');
const modal = document.getElementById('modal');
const form = document.getElementById('form');
const modalTitle = document.getElementById('modalTitle');
const modalBody = document.getElementById('modalBody');
const noteInput = document.getElementById('noteInput');
const saveBtn = document.getElementById('saveBtn');
const modalError = document.getElementById('modalError');

let rows = [];
let page = 1;
let lastPage = 1;
let currentFilter = '';
let editing = null;
let pageErrorKey = null;
let modalErrorKey = null;

function showPageError(key) {
    pageErrorKey = key;
    pageError.textContent = t(key);
    pageError.hidden = false;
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

function shorten(text) {
    return text.length > 90 ? text.slice(0, 90) + '…' : text;
}

function renderRows() {
    tbody.replaceChildren();
    emptyMsg.hidden = rows.length > 0;

    rows.forEach((m) => {
        const open = el('button', 'btn btn--ghost', t('common.view'));
        open.type = 'button';
        open.addEventListener('click', () => openModal(m));

        const status = el('span', 'badge badge--' + (m.status === 'new' ? 'pending' : 'active'),
            t('contactMessages.status.' + m.status));

        const body = stacked(m.subject || t('contactMessages.noSubject'), shorten(m.message));

        const tr = el('tr');
        tr.append(
            cell(stacked(m.name, m.email)),
            cell(body),
            cell(formatDate(m.created_at)),
            cell(status),
            cell(open)
        );
        tbody.appendChild(tr);
    });

    pager.hidden = lastPage <= 1;
    pageInfo.textContent = page + ' / ' + lastPage;
    document.getElementById('prevBtn').disabled = page <= 1;
    document.getElementById('nextBtn').disabled = page >= lastPage;
}

async function load() {
    const query = new URLSearchParams({ page });
    if (currentFilter) query.set('status', currentFilter);

    const clearSkeleton = skeletonRows(document.getElementById('tbody'));
    const { ok, data } = await apiFetch('/admin/contact-messages?' + query);
    clearSkeleton();

    if (!ok) {
        showPageError('common.error');
        return;
    }

    // the last row of a page may just have left this tab
    if (!data.data.length && page > data.last_page) {
        page = data.last_page;
        load();
        return;
    }

    rows = data.data;
    tabs.forEach((tab) => { tab.dataset.count = data.counts[tab.dataset.filter || 'all'] ?? 0; });
    lastPage = data.last_page;

    // the counts cover every message, whichever tab is open
    document.getElementById('statTotal').textContent = data.counts.all;
    document.getElementById('statNew').textContent = data.counts.new ?? 0;
    document.getElementById('statHandled').textContent = data.counts.handled ?? 0;
    const totalCount = document.getElementById('totalCount');
    totalCount.textContent = data.total;
    totalCount.hidden = false;

    renderRows();
}

function setModal() {
    if (!editing) return;
    modalTitle.textContent = editing.subject || t('contactMessages.noSubject');
    saveBtn.textContent = t(editing.status === 'new' ? 'contactMessages.markHandled' : 'contactMessages.reopen');
}

function openModal(message) {
    editing = message;
    modalBody.textContent = message.name + ' <' + message.email + '>\n\n' + message.message;
    noteInput.value = message.admin_note ?? '';
    hideModalError();
    setModal();
    modal.hidden = false;
}

function closeModal() {
    modal.hidden = true;
    editing = null;
}

form.addEventListener('submit', async (e) => {
    e.preventDefault();
    hideModalError();
    saveBtn.disabled = true;

    const { ok } = await apiFetch('/admin/contact-messages/' + editing.id, {
        method: 'PATCH',
        body: JSON.stringify({
            status: editing.status === 'new' ? 'handled' : 'new',
            admin_note: noteInput.value.trim() || null,
        }),
    });

    saveBtn.disabled = false;

    if (!ok) {
        showModalError('common.error');
        return;
    }

    flash('flash.contactUpdated');
    closeModal();
    load();
});

tabs.forEach((tab) => {
    tab.addEventListener('click', () => {
        currentFilter = tab.dataset.filter;
        page = 1;
        tabs.forEach((item) => item.classList.toggle('is-active', item === tab));
        load();
    });
});

document.getElementById('prevBtn').addEventListener('click', () => { page--; load(); });
document.getElementById('nextBtn').addEventListener('click', () => { page++; load(); });
document.getElementById('closeModal').addEventListener('click', closeModal);
modal.addEventListener('click', (e) => {
    if (e.target === modal) closeModal();
});

document.addEventListener('langchange', () => {
    renderRows();
    setModal();
    if (pageErrorKey) pageError.textContent = t(pageErrorKey);
    if (modalErrorKey) modalError.textContent = t(modalErrorKey);
});

load();
</script>
@endpush
