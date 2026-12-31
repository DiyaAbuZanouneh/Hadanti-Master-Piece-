@extends('owner.layouts.app')

@section('title_key', 'owner.nav.classrooms')

@section('content')
<div class="alert" id="pageError" hidden></div>

<div class="card" id="noNursery" hidden>
    <p class="muted" data-i18n="owner.classrooms.noNursery"></p>
    <a href="/owner" class="btn" data-i18n="owner.nav.nursery"></a>
</div>

<div class="card" id="listCard" hidden>
    <div class="card__head">
        <h2 class="chart__title" data-i18n="owner.classrooms.listTitle"></h2>
        <button type="button" id="addBtn" class="btn" data-i18n="owner.classrooms.add"></button>
    </div>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th data-i18n="owner.classrooms.name"></th>
                    <th data-i18n="owner.classrooms.ageGroup"></th>
                    <th data-i18n="owner.classrooms.capacity"></th>
                    <th data-i18n="owner.classrooms.teacher"></th>
                    <th data-i18n="nurseries.col.actions"></th>
                </tr>
            </thead>
            <tbody id="tbody"></tbody>
        </table>
    </div>

    <p class="muted" id="emptyMsg" data-i18n="owner.classrooms.empty" hidden></p>
</div>

<div class="modal" id="modal" hidden>
    <form class="modal__box" id="form">
        <div class="modal__head">
            <h2 id="modalTitle"></h2>
            <button type="button" id="closeModal" class="btn btn--ghost">✕</button>
        </div>

        <div class="form-group">
            <label for="nameInput" data-i18n="owner.classrooms.name"></label>
            <input type="text" id="nameInput" class="input" maxlength="100" required>
        </div>

        <div class="form-group">
            <label for="groupInput" data-i18n="owner.classrooms.ageGroup"></label>
            <select id="groupInput" class="input" required></select>
            <small class="cell-sub" id="groupNote" data-i18n="owner.classrooms.groupLocked" hidden></small>
        </div>

        <div class="form-group">
            <label for="capacityInput" data-i18n="owner.classrooms.capacity"></label>
            <input type="number" id="capacityInput" class="input" min="1" max="100" step="1" required>
            <small class="cell-sub" id="capacityNote" hidden></small>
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
const modalTitle = document.getElementById('modalTitle');
const nameInput = document.getElementById('nameInput');
const groupInput = document.getElementById('groupInput');
const capacityInput = document.getElementById('capacityInput');
const saveBtn = document.getElementById('saveBtn');
const modalError = document.getElementById('modalError');

let classrooms = [];
let ageGroups = [];
let editingId = null;
let editingRoom = null;
let modalErrorParams = null;
let pageErrorKey = null;
let modalErrorKey = null;

function showPageError(key) {
    pageErrorKey = key;
    pageError.textContent = t(key);
    pageError.hidden = false;
}

function modalErrorText() {
    return t(modalErrorKey).replace('{n}', modalErrorParams ?? '');
}

function showModalError(key, params = null) {
    modalErrorKey = key;
    modalErrorParams = params;
    modalError.textContent = modalErrorText();
    modalError.hidden = false;
}

function hideModalError() {
    modalErrorKey = null;
    modalError.hidden = true;
}


async function remove(classroom) {
    if (!await confirmAction('owner.classrooms.confirmDelete', true)) return;

    pageErrorKey = null;
    pageError.hidden = true;

    const {
        ok,
        status
    } = await apiFetch('/owner/classrooms/' + classroom.id, {
        method: 'DELETE',
    });

    if (!ok) {
        showPageError(status === 409 ? 'owner.error.classroomInUse' : 'common.error');
        return;
    }

    flash('owner.flash.classroomDeleted');
    load();
}

function renderRows() {
    tbody.replaceChildren();
    emptyMsg.hidden = classrooms.length > 0;

    classrooms.forEach((c) => {
        const edit = el('button', 'btn btn--ghost', t('common.edit'));
        edit.type = 'button';
        edit.addEventListener('click', () => openModal(c));

        const del = el('button', 'btn btn--danger', t('common.delete'));
        del.type = 'button';
        del.addEventListener('click', () => remove(c));

        const actions = el('div', 'actions');
        actions.append(edit, del);

        const tr = el('tr');
        tr.append(
            cell(c.name),
            cell(c.age_group?.name),
            cell(c.capacity),
            cell(c.teacher?.user?.name),
            cell(actions)
        );
        tbody.appendChild(tr);
    });
}

// A classroom may keep its age group even after the admin deactivates it
function fillGroups(classroom) {
    const options = [...ageGroups];
    const current = classroom?.age_group;

    if (current && !options.some((g) => g.id === current.id)) options.push(current);

    groupInput.replaceChildren(...options.map((g) => new Option(g.name, g.id)));
    groupInput.value = classroom ? classroom.age_group_id : (options[0]?.id ?? '');
}

function setModalTitle() {
    modalTitle.textContent = t(editingId ? 'owner.classrooms.edit' : 'owner.classrooms.add');
}

function openModal(classroom = null) {
    editingId = classroom ? classroom.id : null;
    editingRoom = classroom;
    nameInput.value = classroom ? classroom.name : '';
    capacityInput.value = classroom ? classroom.capacity : '';
    fillGroups(classroom);
    // Booked children keep the age group, and the capacity cannot go below them
    groupInput.disabled = Boolean(classroom?.active_bookings);
    document.getElementById('groupNote').hidden = !groupInput.disabled;
    renderCapacityNote();
    hideModalError();
    setModalTitle();
    modal.hidden = false;
    nameInput.focus();
}

function renderCapacityNote() {
    const note = document.getElementById('capacityNote');
    const booked = editingRoom?.max_booked ?? 0;

    note.hidden = booked === 0;
    note.textContent = t('owner.classrooms.capacityNote').replace('{n}', booked);
}

function closeModal() {
    modal.hidden = true;
    editingId = null;
    editingRoom = null;
}

async function load() {
    const clearSkeleton = skeletonRows(document.getElementById('tbody'));
    const {
        ok,
        data
    } = await apiFetch('/owner/classrooms');
    clearSkeleton();

    if (!ok) {
        showPageError('common.error');
        return;
    }

    classrooms = data.classrooms;
    ageGroups = data.age_groups;
    noNursery.hidden = data.has_nursery;
    listCard.hidden = !data.has_nursery;
    renderRows();
}

form.addEventListener('submit', async (e) => {
    e.preventDefault();
    hideModalError();
    saveBtn.disabled = true;

    const {
        ok,
        status,
        data
    } = await apiFetch(
        editingId ? '/owner/classrooms/' + editingId : '/owner/classrooms', {
            method: editingId ? 'PUT' : 'POST',
            body: JSON.stringify({
                name: nameInput.value.trim(),
                age_group_id: Number(groupInput.value),
                capacity: Number(capacityInput.value),
            }),
        }
    );

    saveBtn.disabled = false;

    if (!ok) {
        if (data.code === 'has_bookings') showModalError('owner.error.groupLocked');
        else if (data.code === 'capacity_below_booked') showModalError('owner.error.capacityBelow', data.booked);
        else showModalError(status === 422 ? 'owner.error.validation' : 'common.error');
        return;
    }

    flash(editingId ? 'owner.flash.classroomUpdated' : 'owner.flash.classroomAdded');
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
    if (!modal.hidden) {
        setModalTitle();
        renderCapacityNote();
    }
    if (pageErrorKey) pageError.textContent = t(pageErrorKey);
    if (modalErrorKey) modalError.textContent = modalErrorText();
});

load();
</script>
@endpush