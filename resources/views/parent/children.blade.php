@extends('parent.layouts.app')

@section('title_key', 'parent.nav.children')

@section('content')
<div class="alert" id="pageError" hidden></div>

<div class="card">
    <div class="card__head">
        <h2 class="chart__title" data-i18n="parent.nav.children"></h2>
        <button type="button" id="addBtn" class="btn" data-i18n="parent.children.add"></button>
    </div>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th data-i18n="parent.children.name"></th>
                    <th data-i18n="parent.children.gender"></th>
                    <th data-i18n="parent.children.notes"></th>
                    <th data-i18n="nurseries.col.actions"></th>
                </tr>
            </thead>
            <tbody id="tbody"></tbody>
        </table>
    </div>

    <p class="muted" id="emptyMsg" data-i18n="parent.children.empty" hidden></p>
</div>

<div class="modal" id="modal" hidden>
    <form class="modal__box" id="form">
        <div class="modal__head">
            <h2 id="modalTitle"></h2>
            <button type="button" id="closeModal" class="btn btn--ghost">✕</button>
        </div>

        <div class="form-group">
            <label for="nameInput" data-i18n="parent.children.name"></label>
            <input type="text" id="nameInput" class="input" maxlength="150" required>
        </div>

        <div class="form-group">
            <label for="birthInput" data-i18n="parent.children.birthDate"></label>
            <input type="date" id="birthInput" class="input" required>
        </div>

        <div class="form-group">
            <label for="genderInput" data-i18n="parent.children.gender"></label>
            <select id="genderInput" class="input">
                <option value="">-</option>
                <option value="male" data-i18n="parent.children.male"></option>
                <option value="female" data-i18n="parent.children.female"></option>
            </select>
        </div>

        <div class="form-group">
            <label for="notesInput" data-i18n="parent.children.notes"></label>
            <textarea id="notesInput" class="input" rows="3" maxlength="2000"></textarea>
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
const pageError = document.getElementById('pageError');
const tbody = document.getElementById('tbody');
const emptyMsg = document.getElementById('emptyMsg');
const modal = document.getElementById('modal');
const modalTitle = document.getElementById('modalTitle');
const modalError = document.getElementById('modalError');
const form = document.getElementById('form');
const saveBtn = document.getElementById('saveBtn');
const nameInput = document.getElementById('nameInput');
const birthInput = document.getElementById('birthInput');
const genderInput = document.getElementById('genderInput');
const notesInput = document.getElementById('notesInput');

let children = null;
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

function hideModalError() {
    modalErrorKey = null;
    modalError.hidden = true;
}

function ageText(birthDate) {
    const birth = new Date(birthDate);
    const now = new Date();
    let months = (now.getFullYear() - birth.getFullYear()) * 12 + now.getMonth() - birth.getMonth();
    if (now.getDate() < birth.getDate()) months -= 1;

    return t('teacher.today.age').replace('{months}', Math.max(months, 0));
}

function renderTitle() {
    modalTitle.textContent = t(editingId ? 'parent.children.edit' : 'parent.children.add');
}

function render() {
    if (!children) return;

    tbody.replaceChildren();
    emptyMsg.hidden = children.length > 0;

    children.forEach((child) => {
        const btn = el('button', 'btn btn--ghost', t('parent.children.editBtn'));
        btn.type = 'button';
        btn.addEventListener('click', () => openModal(child));

        const tr = el('tr');
        tr.append(
            cell(stacked(child.name, ageText(child.birth_date))),
            cell(child.gender ? t('parent.children.' + child.gender) : '-'),
            cell(child.notes),
            cell(btn)
        );
        tbody.appendChild(tr);
    });
}

function openModal(child = null) {
    editingId = child?.id ?? null;
    form.reset();
    hideModalError();
    renderTitle();
    birthInput.max = new Date().toLocaleDateString('en-CA');

    if (child) {
        nameInput.value = child.name;
        birthInput.value = child.birth_date.slice(0, 10);
        genderInput.value = child.gender ?? '';
        notesInput.value = child.notes ?? '';
    }

    modal.hidden = false;
}

function closeModal() {
    modal.hidden = true;
}

async function load() {
    const {
        ok,
        data
    } = await apiFetch('/parent/children');

    if (!ok) {
        showPageError('common.error');
        return;
    }

    children = data.children;
    render();
}

form.addEventListener('submit', async (e) => {
    e.preventDefault();
    hideModalError();
    saveBtn.disabled = true;

    const {
        ok,
        status
    } = await apiFetch(editingId ? `/parent/children/${editingId}` : '/parent/children', {
        method: editingId ? 'PUT' : 'POST',
        body: JSON.stringify({
            name: nameInput.value.trim(),
            birth_date: birthInput.value,
            gender: genderInput.value || null,
            notes: notesInput.value.trim() || null,
        }),
    });

    saveBtn.disabled = false;

    if (!ok) {
        showModalError(status === 422 ? 'owner.error.validation' : 'common.error');
        return;
    }

    flash(editingId ? 'parent.flash.childUpdated' : 'parent.flash.childAdded');
    closeModal();
    load();
});

document.getElementById('addBtn').addEventListener('click', () => openModal());
document.getElementById('closeModal').addEventListener('click', closeModal);
modal.addEventListener('click', (e) => {
    if (e.target === modal) closeModal();
});

document.addEventListener('langchange', () => {
    render();
    renderTitle();
    if (pageErrorKey) pageError.textContent = t(pageErrorKey);
    if (modalErrorKey) modalError.textContent = t(modalErrorKey);
});

load();
</script>
@endpush