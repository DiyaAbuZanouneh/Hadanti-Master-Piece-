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
                    <th data-i18n="nurseries.col.actions"></th>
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

<div class="modal" id="viewModal" hidden>
    <div class="modal__box">
        <div class="modal__head">
            <h2 id="viewTitle"></h2>
            <button type="button" id="closeView" class="btn btn--ghost">✕</button>
        </div>

        <div class="alert" id="viewError" hidden></div>
        <dl class="details" id="viewDetails"></dl>

        <h3 data-i18n="owner.teachers.certificates"></h3>
        <div id="viewCerts"></div>
    </div>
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

        const view = el('button', 'btn btn--ghost', t('common.view'));
        view.type = 'button';
        view.addEventListener('click', () => viewTeacher(teacher));

        const tr = el('tr');
        tr.append(
            cell(teacher.user.name),
            cell(teacher.user.email),
            cell(teacher.user.phone),
            cell(select),
            cell(view)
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

const viewModal = document.getElementById('viewModal');
const viewDetails = document.getElementById('viewDetails');
const viewCerts = document.getElementById('viewCerts');
const viewError = document.getElementById('viewError');

let viewed = null;

// The files are private, so they are fetched with the token then opened
async function openFile(path) {
    viewError.hidden = true;
    const tab = window.open('', '_blank');

    try {
        const res = await fetch(API + path, {
            headers: {
                'Accept': 'application/json',
                'Authorization': 'Bearer ' + getToken()
            },
        });

        if (!res.ok) throw new Error();

        const url = URL.createObjectURL(await res.blob());
        if (tab) tab.location = url;
        else location.href = url;
        setTimeout(() => URL.revokeObjectURL(url), 60000);
    } catch (err) {
        tab?.close();
        viewError.textContent = t('common.error');
        viewError.hidden = false;
    }
}

function fileButton(path) {
    const btn = el('button', 'btn btn--ghost', t('nurseries.openFile'));
    btn.type = 'button';
    btn.addEventListener('click', () => openFile(path));
    return btn;
}

function renderView() {
    const {
        id,
        data
    } = viewed;

    document.getElementById('viewTitle').textContent = data.name;
    viewDetails.replaceChildren();

    [
        ['owner.teachers.specialization', data.specialization],
        ['owner.teachers.qualification', data.qualification],
        ['owner.teachers.experience', data.years_experience],
        ['owner.teachers.bio', data.bio],
    ].forEach(([key, value]) => {
        viewDetails.append(el('dt', '', t(key)), el('dd', '', value ?? '-'));
    });

    const cv = el('dd');
    cv.append(data.has_cv ? fileButton(`/owner/teachers/${id}/cv`) : t('owner.teachers.noCv'));
    viewDetails.append(el('dt', '', t('owner.teachers.cv')), cv);

    const certs = data.certificates.map((c) => {
        const dates = `${formatDate(c.issue_date)} → ${formatDate(c.expiry_date)}`;
        const row = el('div', 'form-group');
        row.append(
            stacked(c.title, [c.issuer, dates].filter(Boolean).join(' · ')),
            fileButton(`/owner/teachers/${id}/certificates/${c.id}/file`)
        );
        return row;
    });

    viewCerts.replaceChildren(...(certs.length ? certs : [el('p', 'muted', t('owner.teachers.noCertificates'))]));
}

async function viewTeacher(teacher) {
    hidePageError();

    const {
        ok,
        data
    } = await apiFetch('/owner/teachers/' + teacher.id);

    if (!ok) {
        showPageError('common.error');
        return;
    }

    viewed = {
        id: teacher.id,
        data
    };
    viewError.hidden = true;
    renderView();
    viewModal.hidden = false;
}

document.getElementById('closeView').addEventListener('click', () => viewModal.hidden = true);
viewModal.addEventListener('click', (e) => {
    if (e.target === viewModal) viewModal.hidden = true;
});

document.addEventListener('langchange', () => {
    renderRows();
    if (!modal.hidden) classroomInput.options[0].textContent = t('owner.teachers.noClassroom');
    if (!viewModal.hidden) renderView();
    if (pageErrorKey) pageError.textContent = t(pageErrorKey);
    if (modalErrorKey) modalError.textContent = t(modalErrorKey);
});

load();
</script>
@endpush