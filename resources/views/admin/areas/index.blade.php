@extends('admin.layouts.app')

@section('title_key', 'areas.title')

@section('content')
<div class="card">
    <div class="card__head">
        <h2 class="chart__title" data-i18n="areas.listTitle"></h2>
    </div>

    <div class="list-bar">
        <button type="button" id="addBtn" class="btn btn--add list-bar__add" data-i18n="areas.add"></button>
    </div>

    <div class="alert" id="pageError" hidden></div>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th data-i18n="areas.name"></th>
                    <th data-i18n="areas.nameEn"></th>
                    <th data-i18n="areas.nurseries"></th>
                    <th data-i18n="nurseries.col.actions"></th>
                </tr>
            </thead>
            <tbody id="tbody"></tbody>
        </table>
    </div>

    <p class="muted" id="emptyMsg" data-i18n="areas.empty" hidden></p>
</div>

<div class="modal" id="modal" hidden>
    <form class="modal__box" id="form">
        <div class="modal__head">
            <h2 id="modalTitle"></h2>
            <button type="button" id="closeModal" class="btn btn--ghost">✕</button>
        </div>

        <div class="form-group">
            <label for="nameInput" data-i18n="areas.name"></label>
            <input type="text" id="nameInput" class="input" maxlength="100" required>
        </div>

        <div class="form-group">
            <label for="nameEnInput" data-i18n="areas.nameEn"></label>
            <input type="text" id="nameEnInput" class="input" maxlength="100" dir="ltr">
        </div>

        <div class="alert" id="modalError" hidden></div>

        <div class="modal__actions">
            <button type="submit" id="saveBtn" class="btn" data-i18n="common.save"></button>
        </div>
    </form>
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
const saveBtn = document.getElementById('saveBtn');
const modalError = document.getElementById('modalError');

let rows = [];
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
    tbody.replaceChildren();
    emptyMsg.hidden = rows.length > 0;

    rows.forEach((area) => {
        const actions = el('div', 'actions');
        actions.append(
            actionButton('common.edit', 'btn btn--ghost', () => openModal(area)),
            actionButton('common.delete', 'btn btn--danger', () => remove(area))
        );

        const tr = el('tr');
        tr.append(cell(area.name), cell(area.name_en ?? '-'), cell(area.nurseries_count), cell(actions));
        tbody.appendChild(tr);
    });
}

async function load() {
    const clearSkeleton = skeletonRows(tbody);
    const { ok, data } = await apiFetch('/admin/areas');
    clearSkeleton();

    if (!ok) {
        showPageError('common.error');
        return;
    }

    rows = data;
    renderRows();
}

function openModal(area = null) {
    editingId = area ? area.id : null;
    nameInput.value = area ? area.name : '';
    nameEnInput.value = area?.name_en ?? '';
    modalTitle.textContent = t(editingId ? 'areas.edit' : 'areas.add');
    modalErrorKey = null;
    modalError.hidden = true;
    modal.hidden = false;
    nameInput.focus();
}

function closeModal() {
    modal.hidden = true;
}

async function remove(area) {
    if (!await confirmAction('areas.confirmDelete', true)) return;

    pageErrorKey = null;
    pageError.hidden = true;

    const { ok, status } = await apiFetch('/admin/areas/' + area.id, { method: 'DELETE' });

    if (!ok) {
        showPageError(status === 409 ? 'areas.inUse' : 'common.error');
        return;
    }

    flash('flash.areaDeleted');
    load();
}

form.addEventListener('submit', async (e) => {
    e.preventDefault();
    modalError.hidden = true;
    saveBtn.disabled = true;

    const { ok, status } = await apiFetch(editingId ? '/admin/areas/' + editingId : '/admin/areas', {
        method: editingId ? 'PUT' : 'POST',
        body: JSON.stringify({ name: nameInput.value.trim(), name_en: nameEnInput.value.trim() || null }),
    });

    saveBtn.disabled = false;

    if (!ok) {
        showModalError(status === 422 ? 'areas.nameInvalid' : 'common.error');
        return;
    }

    flash(editingId ? 'flash.areaUpdated' : 'flash.areaAdded');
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
    if (!modal.hidden) modalTitle.textContent = t(editingId ? 'areas.edit' : 'areas.add');
    if (pageErrorKey) pageError.textContent = t(pageErrorKey);
    if (modalErrorKey) modalError.textContent = t(modalErrorKey);
});

load();
</script>
@endpush
