@extends('admin.layouts.app')

@section('title_key', 'ageGroups.title')

@section('content')
<div class="stats-grid stats-grid--kpi">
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
        <h2 class="chart__title">
            <span data-i18n="ageGroups.listTitle"></span>
        </h2>
    </div>

    <div class="list-bar">
            <div class="tabs" id="tabs">
                <button type="button" class="tab is-active" data-filter="" data-i18n="status.all"></button>
                <button type="button" class="tab" data-filter="active" data-i18n="status.active"></button>
                <button type="button" class="tab" data-filter="inactive" data-i18n="status.inactive"></button>
            </div>
            <button type="button" id="addBtn" class="btn btn--add list-bar__add" data-i18n="ageGroups.add"></button>
    </div>

    <form class="inline-form" id="form" hidden>
        <h3 class="inline-form__title" id="formTitle"></h3>

        <div class="form-group inline-form__wide">
            <label for="nameInput" data-i18n="ageGroups.name"></label>
            <input type="text" id="nameInput" class="input" maxlength="100" required>
        </div>
        <div class="form-group">
            <label for="minInput" data-i18n="ageGroups.min"></label>
            <input type="number" id="minInput" class="input" min="0" max="240" step="1" required>
        </div>
        <div class="form-group">
            <label for="maxInput" data-i18n="ageGroups.max"></label>
            <input type="number" id="maxInput" class="input" min="0" max="240" step="1" required>
        </div>
        <div class="form-check">
            <label>
                <input type="checkbox" id="activeInput" checked>
                <span data-i18n="ageGroups.active"></span>
            </label>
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
const tabs = document.querySelectorAll('#tabs .tab');
const pageError = document.getElementById('pageError');
const form = document.getElementById('form');
const formTitle = document.getElementById('formTitle');
const nameInput = document.getElementById('nameInput');
const minInput = document.getElementById('minInput');
const maxInput = document.getElementById('maxInput');
const activeInput = document.getElementById('activeInput');
const saveBtn = document.getElementById('saveBtn');
const formError = document.getElementById('formError');

const prevBtn = document.getElementById('prevBtn');
const nextBtn = document.getElementById('nextBtn');
const PER_PAGE = 6;

let rows = [];
let currentPage = 1;
let currentFilter = '';
let editingId = null;
let pageErrorKey = null;
let formErrorKey = null;

function showPageError(key) {
    pageErrorKey = key;
    pageError.textContent = t(key);
    pageError.hidden = false;
}

function hidePageError() {
    pageErrorKey = null;
    pageError.hidden = true;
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

// the groups the chosen filter lets through
function filtered() {
    return rows.filter((g) => !currentFilter || g.is_active === (currentFilter === 'active'));
}

function renderRows() {
    tabs.forEach((tab) => {
        const wanted = tab.dataset.filter;
        tab.dataset.count = rows.filter((g) => !wanted || g.is_active === (wanted === 'active')).length;
    });
    const visible = filtered();
    const scale = Math.max(1, ...rows.map((g) => g.max_months));

    tbody.replaceChildren();
    emptyMsg.hidden = visible.length > 0;

    // the list arrives whole, so it is cut into pages here
    const lastPage = Math.max(1, Math.ceil(visible.length / PER_PAGE));
    currentPage = Math.min(currentPage, lastPage);
    document.getElementById('pager').hidden = lastPage === 1;
    document.getElementById('pageInfo').textContent = currentPage + ' / ' + lastPage;
    prevBtn.disabled = currentPage === 1;
    nextBtn.disabled = currentPage === lastPage;

    visible.slice((currentPage - 1) * PER_PAGE, currentPage * PER_PAGE).forEach((g) => {
        const status = g.is_active ? 'active' : 'inactive';

        const actions = el('div', 'actions');
        actions.append(
            actionButton('common.edit', 'btn btn--ghost', () => openForm(g)),
            actionButton('common.delete', 'btn btn--danger', () => remove(g))
        );

        const tr = el('tr');
        tr.dataset.id = g.id;
        tr.append(
            cell(nameBox(g)),
            cell(rangeBox(g, scale)),
            cell(g.classrooms_count),
            cell(el('span', 'badge badge--' + status, t('status.' + status))),
            cell(actions)
        );
        tbody.appendChild(tr);
    });
    markEditing();
}

// the row whose values are in the form; the table is not rebuilt for this, so its rows do not enter again
function markEditing() {
    tbody.querySelectorAll('tr').forEach((tr) => tr.classList.toggle('is-editing', Number(tr.dataset.id) === editingId));
}

async function load() {
    const clearSkeleton = skeletonRows(document.getElementById('tbody'));
    const {
        ok,
        data
    } = await apiFetch('/admin/age-groups');
    clearSkeleton();

    if (!ok) {
        showPageError('common.error');
        return;
    }

    rows = data;
    renderStats();
    renderRows();
}

function setFormTitle() {
    formTitle.textContent = t(editingId ? 'ageGroups.edit' : 'ageGroups.add');
}

function openForm(group = null) {
    editingId = group ? group.id : null;
    nameInput.value = group ? group.name : '';
    minInput.value = group ? group.min_months : '';
    maxInput.value = group ? group.max_months : '';
    activeInput.checked = group ? group.is_active : true;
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
    if (group.id === editingId) closeForm();
    load();
}

form.addEventListener('submit', async (e) => {
    e.preventDefault();
    hideFormError();

    const payload = {
        name: nameInput.value.trim(),
        min_months: Number(minInput.value),
        max_months: Number(maxInput.value),
        is_active: activeInput.checked,
    };

    if (payload.max_months <= payload.min_months) {
        showFormError('ageGroups.rangeInvalid');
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
        if (status === 422) showFormError(data.errors?.name ? 'ageGroups.nameInvalid' :
            'ageGroups.invalid');
        else showFormError('common.error');
        return;
    }

    flash(editingId ? 'flash.ageGroupUpdated' : 'flash.ageGroupAdded');
    const savedName = nameInput.value.trim();
    closeForm();
    await load();

    // turn to the page that holds what was just saved, if the filter shows it
    const index = filtered().findIndex((g) => g.name === savedName);
    if (index >= 0) {
        currentPage = Math.floor(index / PER_PAGE) + 1;
        renderRows();
    }
});

tabs.forEach((tab) => {
    tab.addEventListener('click', () => {
        currentFilter = tab.dataset.filter;
        currentPage = 1;
        tabs.forEach((item) => item.classList.toggle('is-active', item === tab));
        renderRows();
    });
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