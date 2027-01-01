@extends('admin.layouts.app')

@section('title_key', 'paymentMethods.title')

@section('content')
@include('admin.partials.page-cards', ['cards' => [['methods', 'card', 'blue'], ['availableMethods', 'clipboard', 'green'], ['soonMethods', 'refresh', 'amber']]])
<div class="modal modal--inline" id="modal" hidden>
    <form class="modal__box" id="form">
        <div class="modal__head">
            <h2 id="modalTitle"></h2>
            <button type="button" id="closeModal" class="btn btn--ghost">✕</button>
        </div>

        <div class="form-group">
            <label for="nameInput" data-i18n="paymentMethods.name"></label>
            <input type="text" id="nameInput" class="input" maxlength="100" required>
        </div>

        <div class="form-group">
            <label for="nameEnInput" data-i18n="paymentMethods.nameEn"></label>
            <input type="text" id="nameEnInput" class="input" maxlength="100" dir="ltr" required>
        </div>

        <div class="form-group">
            <label for="descriptionInput" data-i18n="paymentMethods.description"></label>
            <input type="text" id="descriptionInput" class="input" maxlength="255">
        </div>

        <div class="form-group">
            <label for="descriptionEnInput" data-i18n="paymentMethods.descriptionEn"></label>
            <input type="text" id="descriptionEnInput" class="input" maxlength="255" dir="ltr">
        </div>

        <div class="form-group">
            <label for="availableInput" data-i18n="paymentMethods.status"></label>
            <select id="availableInput" class="input">
                <option value="0" data-i18n="site.pricing.soon"></option>
                <option value="1" data-i18n="site.pricing.available"></option>
            </select>
        </div>

        <div class="form-group">
            <label for="orderInput" data-i18n="paymentMethods.order"></label>
            <input type="number" id="orderInput" class="input" min="0" max="999" required>
        </div>

        <div class="alert" id="modalError" hidden></div>

        <div class="modal__actions">
            <button type="submit" id="saveBtn" class="btn" data-i18n="common.save"></button>
        </div>
    </form>
</div>

<div class="card">
    <div class="card__head">
        <h2 class="chart__title" data-i18n="paymentMethods.listTitle"></h2>
    </div>

    <div class="list-bar">
        <button type="button" id="addBtn" class="btn btn--add list-bar__add" data-i18n="paymentMethods.add"></button>
    </div>

    <div class="alert" id="pageError" hidden></div>

    <div class="table-wrap table-wrap--paged">
        <table class="table">
            <thead>
                <tr>
                    <th data-i18n="paymentMethods.name"></th>
                    <th data-i18n="paymentMethods.nameEn"></th>
                    <th data-i18n="paymentMethods.status"></th>
                    <th data-i18n="paymentMethods.order"></th>
                    <th data-i18n="nurseries.col.actions"></th>
                </tr>
            </thead>
            <tbody id="tbody"></tbody>
        </table>
    </div>

    <p class="muted" id="emptyMsg" data-i18n="paymentMethods.empty" hidden></p>

    <div class="pagination" id="pager" hidden>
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
const modal = document.getElementById('modal');
const form = document.getElementById('form');
const modalTitle = document.getElementById('modalTitle');
const nameInput = document.getElementById('nameInput');
const nameEnInput = document.getElementById('nameEnInput');
const descriptionInput = document.getElementById('descriptionInput');
const descriptionEnInput = document.getElementById('descriptionEnInput');
const availableInput = document.getElementById('availableInput');
const orderInput = document.getElementById('orderInput');
const saveBtn = document.getElementById('saveBtn');
const modalError = document.getElementById('modalError');

const PER_PAGE = 6;
let rows = [];
let currentPage = 1;
let editingId = null;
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

function actionButton(textKey, className, handler) {
    const btn = el('button', className, t(textKey));
    btn.type = 'button';
    btn.addEventListener('click', handler);
    return btn;
}

function renderRows() {
    const available = rows.filter((method) => method.is_available).length;
    setCards({ methods: rows.length, availableMethods: available, soonMethods: rows.length - available });
    tbody.replaceChildren();
    emptyMsg.hidden = rows.length > 0;

    // the list arrives whole, so it is cut into pages here
    const lastPage = Math.max(1, Math.ceil(rows.length / PER_PAGE));
    currentPage = Math.min(currentPage, lastPage);
    document.getElementById('pager').hidden = lastPage === 1;
    document.getElementById('pageInfo').textContent = currentPage + ' / ' + lastPage;
    document.getElementById('prevBtn').disabled = currentPage === 1;
    document.getElementById('nextBtn').disabled = currentPage === lastPage;

    rows.slice((currentPage - 1) * PER_PAGE, currentPage * PER_PAGE).forEach((method) => {
        const actions = el('div', 'actions');
        actions.append(
            actionButton('common.edit', 'btn btn--ghost', () => openModal(method)),
            actionButton('common.delete', 'btn btn--danger', () => remove(method))
        );

        const tr = el('tr');
        tr.append(cell(method.name), cell(method.name_en ?? '-'), cell(t(method.is_available ? 'site.pricing.available' : 'site.pricing.soon')), cell(method.sort_order), cell(actions));
        tbody.appendChild(tr);
    });
}

async function load() {
    const clearSkeleton = skeletonRows(tbody);
    const { ok, data } = await apiFetch('/admin/payment-methods');
    clearSkeleton();

    if (!ok) {
        showPageError('common.error');
        return;
    }

    rows = data;
    renderRows();
}

function openModal(method = null) {
    editingId = method ? method.id : null;
    nameInput.value = method ? method.name : '';
    nameEnInput.value = method?.name_en ?? '';
    descriptionInput.value = method?.description ?? '';
    descriptionEnInput.value = method?.description_en ?? '';
    availableInput.value = method?.is_available ? '1' : '0';
    // a new one goes after the last
    orderInput.value = method ? method.sort_order : Math.max(0, ...rows.map((row) => row.sort_order)) + 1;
    modalTitle.textContent = t(editingId ? 'paymentMethods.edit' : 'paymentMethods.add');
    modalErrorKey = null;
    modalError.hidden = true;
    modal.hidden = false;
    nameInput.focus();
}

function closeModal() {
    modal.hidden = true;
}

async function remove(method) {
    if (!await confirmAction('paymentMethods.confirmDelete', true)) return;

    pageErrorKey = null;
    pageError.hidden = true;

    const { ok } = await apiFetch('/admin/payment-methods/' + method.id, { method: 'DELETE' });

    if (!ok) {
        showPageError('common.error');
        return;
    }

    flash('flash.paymentMethodDeleted');
    load();
}

form.addEventListener('submit', async (e) => {
    e.preventDefault();
    modalError.hidden = true;
    saveBtn.disabled = true;

    const { ok, status } = await apiFetch(editingId ? '/admin/payment-methods/' + editingId : '/admin/payment-methods', {
        method: editingId ? 'PUT' : 'POST',
        body: JSON.stringify({
            name: nameInput.value.trim(),
            name_en: nameEnInput.value.trim(),
            description: descriptionInput.value.trim() || null,
            description_en: descriptionEnInput.value.trim() || null,
            is_available: availableInput.value === '1',
            sort_order: Number(orderInput.value),
        }),
    });

    saveBtn.disabled = false;

    if (!ok) {
        showModalError(status === 422 ? 'paymentMethods.invalid' : 'common.error');
        return;
    }

    flash(editingId ? 'flash.paymentMethodUpdated' : 'flash.paymentMethodAdded');
    closeModal();
    load();
});

document.getElementById('addBtn').addEventListener('click', () => openModal());
document.getElementById('closeModal').addEventListener('click', closeModal);
modal.addEventListener('click', (e) => {
    if (e.target === modal) closeModal();
});

document.addEventListener('langchange', () => {
    renderRows();
    if (!modal.hidden) modalTitle.textContent = t(editingId ? 'paymentMethods.edit' : 'paymentMethods.add');
    if (pageErrorKey) pageError.textContent = t(pageErrorKey);
    if (modalErrorKey) modalError.textContent = t(modalErrorKey);
});

document.getElementById('prevBtn').addEventListener('click', () => { currentPage--; renderRows(); });
document.getElementById('nextBtn').addEventListener('click', () => { currentPage++; renderRows(); });

load();
</script>
@endpush
