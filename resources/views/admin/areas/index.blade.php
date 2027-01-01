@extends('admin.layouts.app')

@section('title_key', 'areas.title')

@section('content')
@include('admin.partials.page-cards', ['cards' => [['areas', 'home', 'blue'], ['usedAreas', 'building', 'green'], ['areaNurseries', 'chart', 'amber']]])
<div class="card">
    <div class="card__head">
        <h2 class="chart__title" data-i18n="areas.listTitle"></h2>
    </div>

    <div class="list-bar">
        <button type="button" id="addBtn" class="btn btn--add list-bar__add" data-i18n="areas.add"></button>
    </div>

    <form class="inline-form inline-form--pair" id="form" hidden>
        <h3 class="inline-form__title" id="formTitle"></h3>

        <div class="form-group">
            <label for="nameInput" data-i18n="areas.name"></label>
            <input type="text" id="nameInput" class="input" maxlength="100" required>
        </div>
        <div class="form-group">
            <label for="nameEnInput" data-i18n="areas.nameEn"></label>
            <input type="text" id="nameEnInput" class="input" maxlength="100" dir="ltr">
        </div>
        <div class="inline-form__actions">
            <button type="submit" id="saveBtn" class="btn" data-i18n="common.save"></button>
            <button type="button" id="cancelBtn" class="btn btn--ghost" data-i18n="common.cancel"></button>
        </div>

        <div class="alert" id="formError" hidden></div>
    </form>

    <div class="alert" id="pageError" hidden></div>

    <div class="table-wrap table-wrap--paged">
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
const form = document.getElementById('form');
const formTitle = document.getElementById('formTitle');
const nameInput = document.getElementById('nameInput');
const nameEnInput = document.getElementById('nameEnInput');
const saveBtn = document.getElementById('saveBtn');
const formError = document.getElementById('formError');

const prevBtn = document.getElementById('prevBtn');
const nextBtn = document.getElementById('nextBtn');
const PER_PAGE = 6;

let rows = [];
let currentPage = 1;
let editingId = null;
let pageErrorKey = null;
let formErrorKey = null;

function showPageError(key) {
    pageErrorKey = key;
    pageError.textContent = t(key);
    pageError.hidden = false;
}

function showFormError(key) {
    formErrorKey = key;
    formError.textContent = t(key);
    formError.hidden = false;
}

function hideFormError() {
    formErrorKey = null;
    formError.hidden = true;
}

function actionButton(textKey, className, handler) {
    const btn = el('button', className, t(textKey));
    btn.type = 'button';
    btn.addEventListener('click', handler);
    return btn;
}

function renderRows() {
    setCards({
        areas: rows.length,
        usedAreas: rows.filter((a) => a.nurseries_count > 0).length,
        areaNurseries: rows.reduce((sum, a) => sum + a.nurseries_count, 0),
    });
    tbody.replaceChildren();
    emptyMsg.hidden = rows.length > 0;

    // the list arrives whole, so it is cut into pages here
    const lastPage = Math.max(1, Math.ceil(rows.length / PER_PAGE));
    currentPage = Math.min(currentPage, lastPage);
    document.getElementById('pager').hidden = lastPage === 1;
    document.getElementById('pageInfo').textContent = currentPage + ' / ' + lastPage;
    prevBtn.disabled = currentPage === 1;
    nextBtn.disabled = currentPage === lastPage;

    rows.slice((currentPage - 1) * PER_PAGE, currentPage * PER_PAGE).forEach((area) => {
        const actions = el('div', 'actions');
        actions.append(
            actionButton('common.edit', 'btn btn--ghost', () => openForm(area)),
            actionButton('common.delete', 'btn btn--danger', () => remove(area))
        );

        const tr = el('tr');
        tr.append(cell(area.name), cell(area.name_en ?? '-'), cell(area.nurseries_count), cell(actions));
        tr.dataset.id = area.id;
        tbody.appendChild(tr);
    });
    markEditing();
}

// the row whose values are in the form; the table is not rebuilt for this, so its rows do not enter again
function markEditing() {
    tbody.querySelectorAll('tr').forEach((tr) => tr.classList.toggle('is-editing', Number(tr.dataset.id) === editingId));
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

function setFormTitle() {
    formTitle.textContent = t(editingId ? 'areas.edit' : 'areas.add');
}

function openForm(area = null) {
    editingId = area ? area.id : null;
    nameInput.value = area ? area.name : '';
    nameEnInput.value = area?.name_en ?? '';
    hideFormError();
    setFormTitle();
    moveForm(form, true);
    markEditing();
    // scrolling while the form is still growing would stop short
    nameInput.focus({ preventScroll: true });
    form.parentElement.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
}

function closeForm() {
    moveForm(form, false);
    editingId = null;
    markEditing();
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
    if (area.id === editingId) closeForm();
    load();
}

form.addEventListener('submit', async (e) => {
    e.preventDefault();
    hideFormError();
    saveBtn.disabled = true;

    const { ok, status } = await apiFetch(editingId ? '/admin/areas/' + editingId : '/admin/areas', {
        method: editingId ? 'PUT' : 'POST',
        body: JSON.stringify({ name: nameInput.value.trim(), name_en: nameEnInput.value.trim() || null }),
    });

    saveBtn.disabled = false;

    if (!ok) {
        showFormError(status === 422 ? 'areas.nameInvalid' : 'common.error');
        return;
    }

    flash(editingId ? 'flash.areaUpdated' : 'flash.areaAdded');
    const savedName = nameInput.value.trim();
    closeForm();
    await load();

    // turn to the page that holds what was just saved
    const index = rows.findIndex((area) => area.name === savedName);
    if (index >= 0) {
        currentPage = Math.floor(index / PER_PAGE) + 1;
        renderRows();
    }
});

document.getElementById('addBtn').addEventListener('click', () => openForm());
document.getElementById('cancelBtn').addEventListener('click', closeForm);
prevBtn.addEventListener('click', () => { currentPage--; renderRows(); });
nextBtn.addEventListener('click', () => { currentPage++; renderRows(); });

document.addEventListener('langchange', () => {
    renderRows();
    if (!form.hidden) setFormTitle();
    if (pageErrorKey) pageError.textContent = t(pageErrorKey);
    if (formErrorKey) formError.textContent = t(formErrorKey);
});

load();
</script>
@endpush
