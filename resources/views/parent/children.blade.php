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
    <button type="button" class="btn empty-cta" onclick="document.getElementById('addBtn').click()" data-i18n="parent.children.add"></button>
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

        <div class="form-group" id="photoGroup" hidden>
            <label for="photoInput" data-i18n="parent.children.photo"></label>
            <div class="nursery-cell">
                <img id="photoPreview" class="nursery-logo" alt="" hidden>
                <input type="file" id="photoInput" class="input" accept="image/jpeg,image/png,image/webp">
            </div>
            <div class="modal__actions">
                <button type="button" id="photoRemoveBtn" class="btn btn--ghost" data-i18n="parent.children.photoRemove" hidden></button>
            </div>
            <small class="cell-sub" data-i18n="parent.children.photoHint"></small>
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
const photoGroup = document.getElementById('photoGroup');
const photoInput = document.getElementById('photoInput');
const photoPreview = document.getElementById('photoPreview');
const photoRemoveBtn = document.getElementById('photoRemoveBtn');
const PHOTO_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

let children = null;
let editingId = null;
let pageErrorKey = null;
let modalErrorKey = null;
let modalErrorParams = null;
let editingChild = null;

function showPageError(key) {
    pageErrorKey = key;
    pageError.textContent = t(key);
    pageError.hidden = false;
}

function modalErrorText() {
    return t(modalErrorKey).replace('{name}', modalErrorParams ?? '');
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

        const del = el('button', 'btn btn--danger', t('common.delete'));
        del.type = 'button';
        del.addEventListener('click', () => removeChild(child));

        const actions = el('div', 'actions');
        actions.append(btn, del);

        const name = el('div', 'nursery-cell');
        if (child.photo) {
            const img = el('img', 'nursery-logo nursery-logo--small');
            img.src = photoUrl(child.photo);
            img.alt = '';
            img.loading = 'lazy';
            name.appendChild(img);
        }
        name.appendChild(stacked(child.name, ageText(child.birth_date)));

        const tr = el('tr');
        tr.append(
            cell(name),
            cell(child.gender ? t('parent.children.' + child.gender) : '-'),
            cell(child.notes),
            cell(actions)
        );
        tbody.appendChild(tr);
    });
}

function openModal(child = null) {
    editingId = child?.id ?? null;
    editingChild = child;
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

    // The picture is uploaded to an existing child, so a new child gets it after saving
    photoGroup.hidden = !child;
    renderPhoto();
    modal.hidden = false;
}

function renderPhoto() {
    const photo = editingChild?.photo;
    photoPreview.hidden = !photo;
    if (photo) photoPreview.src = photoUrl(photo);
    photoRemoveBtn.hidden = !photo;
}

async function removeChild(child) {
    if (!await confirmAction('parent.children.confirmDelete', true)) return;

    pageErrorKey = null;
    pageError.hidden = true;

    const {
        ok,
        data
    } = await apiFetch('/parent/children/' + child.id, {
        method: 'DELETE'
    });

    if (!ok) {
        showPageError(data.code === 'has_active_bookings' ? 'parent.error.childBooked' : 'common.error');
        return;
    }

    flash('parent.flash.childDeleted');
    load();
}

// Upload the chosen picture right away
photoInput.addEventListener('change', async () => {
    const file = photoInput.files[0];
    if (!file) return;

    hideModalError();

    if (file.size > 2 * 1024 * 1024 || !PHOTO_TYPES.includes(file.type)) {
        photoInput.value = '';
        showModalError('parent.error.childPhoto');
        return;
    }

    const payload = new FormData();
    payload.append('photo', file);

    const {
        ok
    } = await apiFetch(`/parent/children/${editingId}/photo`, {
        method: 'POST',
        body: payload
    });

    photoInput.value = '';

    if (!ok) {
        showModalError('parent.error.childPhoto');
        return;
    }

    await refreshEditing();
});

photoRemoveBtn.addEventListener('click', async () => {
    hideModalError();

    const {
        ok
    } = await apiFetch(`/parent/children/${editingId}/photo`, {
        method: 'DELETE'
    });

    if (!ok) {
        showModalError('common.error');
        return;
    }

    await refreshEditing();
});

async function refreshEditing() {
    await load();
    editingChild = children.find((c) => c.id === editingId) ?? null;
    renderPhoto();
}

function closeModal() {
    modal.hidden = true;
}

async function load() {
    const clearSkeleton = skeletonRows(document.getElementById('tbody'));
    const {
        ok,
        data
    } = await apiFetch('/parent/children');

    clearSkeleton();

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
        status,
        data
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
        if (data.code === 'birth_date_conflict') showModalError('parent.error.childBirth', data.nursery);
        else showModalError(status === 422 ? 'owner.error.validation' : 'common.error');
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
    if (modalErrorKey) modalError.textContent = modalErrorText();
});

load();
</script>
@endpush