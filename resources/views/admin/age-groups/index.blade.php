@extends('admin.layouts.app')

@section('title_key', 'ageGroups.title')

@section('content')
<div class="stats-grid stats-grid--mini">
    <div class="stat stat--blue">
        <div class="stat__head">
            <span class="stat__icon" style="--icon: var(--i-smile)"></span>
            <span class="stat__label" data-i18n="ageGroups.stats.total"></span>
        </div>
        <div class="stat__value" id="statTotal">-</div>
    </div>
    <div class="stat stat--green">
        <div class="stat__head">
            <span class="stat__icon" style="--icon: var(--i-clipboard)"></span>
            <span class="stat__label" data-i18n="ageGroups.stats.active"></span>
        </div>
        <div class="stat__value" id="statActive">-</div>
    </div>
    <div class="stat stat--amber">
        <div class="stat__head">
            <span class="stat__icon" style="--icon: var(--i-building)"></span>
            <span class="stat__label" data-i18n="ageGroups.stats.classrooms"></span>
        </div>
        <div class="stat__value" id="statClassrooms">-</div>
    </div>
</div>

<div class="card">
    <div class="card__head">
        <h2 class="chart__title" data-i18n="ageGroups.listTitle"></h2>
        <div class="head-actions">
            <div class="tabs" id="tabs">
                <button type="button" class="tab is-active" data-filter="" data-i18n="status.all"></button>
                <button type="button" class="tab" data-filter="active" data-i18n="status.active"></button>
                <button type="button" class="tab" data-filter="inactive" data-i18n="status.inactive"></button>
            </div>
            <button type="button" id="addBtn" class="btn" data-i18n="ageGroups.add"></button>
        </div>
    </div>

    <div class="alert" id="pageError" hidden></div>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th data-i18n="ageGroups.col.name"></th>
                    <th data-i18n="ageGroups.col.range"></th>
                    <th data-i18n="ageGroups.col.classrooms"></th>
                    <th data-i18n="ageGroups.col.status"></th>
                    <th data-i18n="nurseries.col.actions"></th>
                </tr>
            </thead>
            <tbody id="tbody"></tbody>
        </table>
    </div>

    <p class="muted" id="emptyMsg" data-i18n="ageGroups.empty" hidden></p>
</div>

<div class="modal" id="modal" hidden>
    <form class="modal__box" id="form">
        <div class="modal__head">
            <h2 id="modalTitle"></h2>
            <button type="button" id="closeModal" class="btn btn--ghost">✕</button>
        </div>

        <div class="form-group">
            <label for="nameInput" data-i18n="ageGroups.name"></label>
            <input type="text" id="nameInput" class="input" maxlength="100" required>
        </div>

        <div class="age-fields">
            <div class="form-group">
                <label for="minInput" data-i18n="ageGroups.min"></label>
                <input type="number" id="minInput" class="input" min="0" max="240" step="1" required>
            </div>

            <div class="form-group">
                <label for="maxInput" data-i18n="ageGroups.max"></label>
                <input type="number" id="maxInput" class="input" min="0" max="240" step="1" required>
            </div>
        </div>

        <div class="form-group form-check">
            <label>
                <input type="checkbox" id="activeInput" checked>
                <span data-i18n="ageGroups.active"></span>
            </label>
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
const tabs = document.querySelectorAll('#tabs .tab');
const pageError = document.getElementById('pageError');
const modal = document.getElementById('modal');
const form = document.getElementById('form');
const modalTitle = document.getElementById('modalTitle');
const nameInput = document.getElementById('nameInput');
const minInput = document.getElementById('minInput');
const maxInput = document.getElementById('maxInput');
const activeInput = document.getElementById('activeInput');
const saveBtn = document.getElementById('saveBtn');
const modalError = document.getElementById('modalError');

let rows = [];
let currentFilter = '';
let editingId = null;
let pageErrorKey = null;
let modalErrorKey = null;

function el(tag, className, text) {
    const node = document.createElement(tag);
    if (className) node.className = className;
    if (text !== undefined) node.textContent = text;
    return node;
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

function showModalError(key) {
    modalErrorKey = key;
    modalError.textContent = t(key);
    modalError.hidden = false;
}

function hideModalError() {
    modalErrorKey = null;
    modalError.hidden = true;
}

function actionButton(textKey, className, handler) {
    const btn = el('button', className, t(textKey));
    btn.type = 'button';
    btn.addEventListener('click', handler);
    return btn;
}

function cell(content) {
    const td = el('td');
    if (content instanceof Node) {
        td.appendChild(content);
    } else {
        td.textContent = content;
    }
    return td;
}

function nameBox(group) {
    const icon = el('span', 'stat__icon age-icon');
    icon.style.setProperty('--icon', 'var(--i-smile)');

    const box = el('div', 'age-name');
    box.append(icon, el('strong', '', group.name));
    return box;
}

function rangeBox(group, scale) {
    const text = t('ageGroups.rangeText')
        .replace('{min}', group.min_months)
        .replace('{max}', group.max_months);

    const fill = el('span', 'age-bar__fill');
    fill.style.insetInlineStart = (group.min_months / scale * 100) + '%';
    fill.style.width = ((group.max_months - group.min_months) / scale * 100) + '%';

    const bar = el('div', 'age-bar');
    bar.appendChild(fill);

    const box = el('div');
    box.append(el('span', '', text), bar);
    return box;
}

function renderStats() {
    document.getElementById('statTotal').textContent = rows.length;
    document.getElementById('statActive').textContent = rows.filter((g) => g.is_active).length;
    document.getElementById('statClassrooms').textContent =
        rows.reduce((sum, g) => sum + g.classrooms_count, 0);
}

function renderRows() {
    const visible = rows.filter((g) => !currentFilter || g.is_active === (currentFilter === 'active'));
    const scale = Math.max(1, ...rows.map((g) => g.max_months));

    tbody.replaceChildren();
    emptyMsg.hidden = visible.length > 0;

    visible.forEach((g) => {
        const status = g.is_active ? 'active' : 'inactive';

        const actions = el('div', 'actions');
        actions.append(
            actionButton('common.edit', 'btn btn--ghost', () => openModal(g)),
            actionButton('common.delete', 'btn btn--danger', () => remove(g))
        );

        const tr = el('tr');
        tr.append(
            cell(nameBox(g)),
            cell(rangeBox(g, scale)),
            cell(g.classrooms_count),
            cell(el('span', 'badge badge--' + status, t('status.' + status))),
            cell(actions)
        );
        tbody.appendChild(tr);
    });
}

async function load() {
    const {
        ok,
        data
    } = await apiFetch('/admin/age-groups');

    if (!ok) {
        showPageError('common.error');
        return;
    }

    rows = data;
    renderStats();
    renderRows();
}

function setModalTitle() {
    modalTitle.textContent = t(editingId ? 'ageGroups.edit' : 'ageGroups.add');
}

function openModal(group = null) {
    editingId = group ? group.id : null;
    nameInput.value = group ? group.name : '';
    minInput.value = group ? group.min_months : '';
    maxInput.value = group ? group.max_months : '';
    activeInput.checked = group ? group.is_active : true;
    hideModalError();
    setModalTitle();
    modal.hidden = false;
    nameInput.focus();
}

function closeModal() {
    modal.hidden = true;
    editingId = null;
}

async function remove(group) {
    if (!await confirmAction('ageGroups.confirmDelete', true)) return;

    hidePageError();

    const {
        ok,
        status
    } = await apiFetch('/admin/age-groups/' + group.id, {
        method: 'DELETE',
    });

    if (!ok) {
        showPageError(status === 409 ? 'ageGroups.inUse' : 'common.error');
        return;
    }

    flash('flash.ageGroupDeleted');
    load();
}

form.addEventListener('submit', async (e) => {
    e.preventDefault();
    hideModalError();

    const payload = {
        name: nameInput.value.trim(),
        min_months: Number(minInput.value),
        max_months: Number(maxInput.value),
        is_active: activeInput.checked,
    };

    if (payload.max_months <= payload.min_months) {
        showModalError('ageGroups.rangeInvalid');
        return;
    }

    saveBtn.disabled = true;

    const {
        ok,
        status,
        data
    } = await apiFetch(
        editingId ? '/admin/age-groups/' + editingId : '/admin/age-groups', {
            method: editingId ? 'PUT' : 'POST',
            body: JSON.stringify(payload),
        }
    );

    saveBtn.disabled = false;

    if (!ok) {
        if (status === 422) showModalError(data.errors?.name ? 'ageGroups.nameInvalid' :
            'ageGroups.invalid');
        else showModalError('common.error');
        return;
    }

    flash(editingId ? 'flash.ageGroupUpdated' : 'flash.ageGroupAdded');
    closeModal();
    load();
});

tabs.forEach((tab) => {
    tab.addEventListener('click', () => {
        currentFilter = tab.dataset.filter;
        tabs.forEach((item) => item.classList.toggle('is-active', item === tab));
        renderRows();
    });
});

document.getElementById('addBtn').addEventListener('click', () => openModal());
document.getElementById('closeModal').addEventListener('click', closeModal);
modal.addEventListener('click', (e) => {
    if (e.target === modal) closeModal();
});

document.addEventListener('langchange', () => {
    renderRows();
    if (!modal.hidden) setModalTitle();
    if (pageErrorKey) pageError.textContent = t(pageErrorKey);
    if (modalErrorKey) modalError.textContent = t(modalErrorKey);
});

load();
</script>
@endpush