@extends('owner.layouts.app')

@section('title_key', 'owner.nav.teachers')

@section('content')
<div class="alert" id="pageError" hidden></div>

<div class="card" id="noNursery" hidden>
    <p class="muted" data-i18n="owner.teachers.noNursery"></p>
    <a href="/owner" class="btn" data-i18n="owner.nav.nursery"></a>
</div>

<div class="card" id="listCard" hidden>
    <div class="card__head">
        <h2 class="chart__title" data-i18n="owner.teachers.listTitle"></h2>
        <button type="button" id="addBtn" class="btn" data-i18n="owner.teachers.add"></button>
    </div>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th data-i18n="owner.teachers.name"></th>
                    <th data-i18n="owner.teachers.email"></th>
                    <th data-i18n="owner.teachers.phone"></th>
                    <th data-i18n="owner.teachers.classroom"></th>
                </tr>
            </thead>
            <tbody id="tbody"></tbody>
        </table>
    </div>

    <p class="muted" id="emptyMsg" data-i18n="owner.teachers.empty" hidden></p>
</div>

<div class="modal" id="modal" hidden>
    <form class="modal__box" id="form">
        <div class="modal__head">
            <h2 data-i18n="owner.teachers.add"></h2>
            <button type="button" id="closeModal" class="btn btn--ghost">✕</button>
        </div>

        <div class="form-group">
            <label for="nameInput" data-i18n="owner.teachers.name"></label>
            <input type="text" id="nameInput" class="input" maxlength="150" required>
        </div>

        <div class="form-group">
            <label for="emailInput" data-i18n="owner.teachers.email"></label>
            <input type="email" id="emailInput" class="input" dir="ltr" maxlength="190" autocomplete="off" required>
        </div>

        <div class="form-group">
            <label for="phoneInput" data-i18n="owner.teachers.phone"></label>
            <input type="text" id="phoneInput" class="input" dir="ltr" maxlength="20">
        </div>

        <div class="form-group">
            <label for="passwordInput" data-i18n="owner.teachers.password"></label>
            <input type="text" id="passwordInput" class="input" dir="ltr" minlength="8" autocomplete="off" required>
            <small class="cell-sub" data-i18n="owner.teachers.passwordHint"></small>
        </div>

        <div class="form-group">
            <label for="classroomInput" data-i18n="owner.teachers.classroom"></label>
            <select id="classroomInput" class="input"></select>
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
const noNursery = document.getElementById('noNursery');
const listCard = document.getElementById('listCard');
const tbody = document.getElementById('tbody');
const emptyMsg = document.getElementById('emptyMsg');
const modal = document.getElementById('modal');
const form = document.getElementById('form');
const classroomInput = document.getElementById('classroomInput');
const saveBtn = document.getElementById('saveBtn');
const modalError = document.getElementById('modalError');

let teachers = [];
let classrooms = [];
let pageErrorKey = null;
let modalErrorKey = null;

function showPageError(key) {
    pageErrorKey = key;
    pageError.textContent = t(key);
    pageError.hidden = false;
}

function hidePageError() {
    pageErrorKey = null;
    pageError.hidden = true;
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

// A classroom that already has another teacher cannot be picked
function fillClassrooms(select, teacher = null) {
    const options = classrooms.map((c) => {
        const option = new Option(c.name, c.id);
        option.disabled = Boolean(c.teacher) && c.teacher.id !== teacher?.id;
        return option;
    });

    select.replaceChildren(new Option(t('owner.teachers.noClassroom'), ''), ...options);
    select.value = teacher?.classroom_id ?? '';
}

async function assign(teacher, select) {
    hidePageError();
    select.disabled = true;

    const {
        ok
    } = await apiFetch(`/owner/teachers/${teacher.id}/classroom`, {
        method: 'PATCH',
        body: JSON.stringify({
            classroom_id: select.value ? Number(select.value) : null
        }),
    });

    if (ok) flash('owner.flash.teacherAssigned');
    else showPageError('common.error');

    load();
}

function renderRows() {
    tbody.replaceChildren();
    emptyMsg.hidden = teachers.length > 0;

    teachers.forEach((teacher) => {
        const select = el('select', 'input');
        fillClassrooms(select, teacher);
        select.addEventListener('change', () => assign(teacher, select));

        const tr = el('tr');
        tr.append(
            cell(teacher.user.name),
            cell(teacher.user.email),
            cell(teacher.user.phone),
            cell(select)
        );
        tbody.appendChild(tr);
    });
}

function openModal() {
    form.reset();
    fillClassrooms(classroomInput);
    hideModalError();
    modal.hidden = false;
    document.getElementById('nameInput').focus();
}

function closeModal() {
    modal.hidden = true;
}

async function load() {
    const {
        ok,
        data
    } = await apiFetch('/owner/teachers');

    if (!ok) {
        showPageError('common.error');
        return;
    }

    teachers = data.teachers;
    classrooms = data.classrooms;
    noNursery.hidden = data.has_nursery;
    listCard.hidden = !data.has_nursery;
    renderRows();
}

function errorKeyFor(status, data) {
    if (status !== 422) return 'common.error';

    const errors = data.errors ?? {};
    if (errors.email) return 'owner.error.teacherEmail';
    if (errors.password) return 'owner.error.teacherPassword';
    if (errors.phone) return 'owner.error.phone';

    return 'owner.error.validation';
}

form.addEventListener('submit', async (e) => {
    e.preventDefault();
    hideModalError();
    saveBtn.disabled = true;

    const {
        ok,
        status,
        data
    } = await apiFetch('/owner/teachers', {
        method: 'POST',
        body: JSON.stringify({
            name: document.getElementById('nameInput').value.trim(),
            email: document.getElementById('emailInput').value.trim(),
            phone: document.getElementById('phoneInput').value.trim() || null,
            password: document.getElementById('passwordInput').value,
            classroom_id: classroomInput.value ? Number(classroomInput.value) : null,
        }),
    });

    saveBtn.disabled = false;

    if (!ok) {
        showModalError(errorKeyFor(status, data));
        return;
    }

    flash('owner.flash.teacherAdded');
    closeModal();
    load();
});

document.getElementById('addBtn').addEventListener('click', openModal);
document.getElementById('closeModal').addEventListener('click', closeModal);
modal.addEventListener('click', (e) => {
    if (e.target === modal) closeModal();
});

document.addEventListener('langchange', () => {
    renderRows();
    if (!modal.hidden) classroomInput.options[0].textContent = t('owner.teachers.noClassroom');
    if (pageErrorKey) pageError.textContent = t(pageErrorKey);
    if (modalErrorKey) modalError.textContent = t(modalErrorKey);
});

load();
</script>
@endpush