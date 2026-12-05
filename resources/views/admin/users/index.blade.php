@extends('admin.layouts.app')

@section('title_key', 'users.title')

@section('content')
<div class="card">
    <div class="card__head">
        <h2 class="chart__title" data-i18n="users.listTitle"></h2>
        <div class="tabs" id="tabs">
            <button type="button" class="tab is-active" data-role="" data-i18n="status.all"></button>
            <button type="button" class="tab" data-role="admin" data-i18n="role.admin"></button>
            <button type="button" class="tab" data-role="owner" data-i18n="role.owner"></button>
            <button type="button" class="tab" data-role="teacher" data-i18n="role.teacher"></button>
            <button type="button" class="tab" data-role="parent" data-i18n="role.parent"></button>
        </div>
    </div>

    <form class="toolbar" id="filterForm">
        <input type="search" id="searchInput" class="input toolbar__search" maxlength="100">

        <select id="statusFilter" class="input input--auto">
            <option value="" data-i18n="status.all"></option>
            <option value="active" data-i18n="status.active"></option>
            <option value="inactive" data-i18n="status.inactive"></option>
            <option value="suspended" data-i18n="status.suspended"></option>
        </select>

        <button type="submit" class="btn" data-i18n="common.search"></button>
        <button type="button" id="addAdminBtn" class="btn btn--ghost" data-i18n="users.addAdmin"></button>
    </form>

    <div class="alert" id="pageError" hidden></div>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th data-i18n="users.col.name"></th>
                    <th data-i18n="users.col.phone"></th>
                    <th data-i18n="users.col.role"></th>
                    <th data-i18n="users.col.date"></th>
                    <th data-i18n="users.col.status"></th>
                    <th data-i18n="nurseries.col.actions"></th>
                </tr>
            </thead>
            <tbody id="tbody"></tbody>
        </table>
    </div>

    <p class="muted" id="emptyMsg" data-i18n="users.empty" hidden></p>

    <div class="pagination">
        <button type="button" id="prevBtn" class="btn btn--ghost" data-i18n="common.prev"></button>
        <span id="pageInfo"></span>
        <button type="button" id="nextBtn" class="btn btn--ghost" data-i18n="common.next"></button>
    </div>
</div>

<div class="modal" id="modal" hidden>
    <div class="modal__box modal__box--wide">
        <div class="modal__head">
            <h2 data-i18n="users.details"></h2>
            <button type="button" id="closeModal" class="btn btn--ghost">✕</button>
        </div>

        <dl class="details" id="details"></dl>

        <div class="modal__actions">
            <button type="button" id="editBtn" class="btn btn--ghost" data-i18n="users.edit"></button>
        </div>

        <form id="editForm" hidden>
            <div class="form-group">
                <label for="editName" data-i18n="users.col.name"></label>
                <input type="text" id="editName" class="input" maxlength="150" required>
            </div>
            <div class="form-group">
                <label for="editEmail" data-i18n="users.col.email"></label>
                <input type="email" id="editEmail" class="input" maxlength="190" required>
            </div>
            <div class="form-group" id="editPasswordGroup" hidden>
                <label for="editPassword" data-i18n="users.yourPassword"></label>
                <input type="password" id="editPassword" class="input" autocomplete="current-password">
            </div>
            <div class="form-group">
                <label for="editPhone" data-i18n="users.col.phone"></label>
                <input type="tel" id="editPhone" class="input" maxlength="20">
            </div>

            <div class="modal__actions">
                <button type="submit" id="saveUserBtn" class="btn" data-i18n="common.save"></button>
            </div>
        </form>

        <div class="alert" id="modalError" hidden></div>
        <div id="relatedBox"></div>
    </div>
</div>

<div class="modal" id="adminModal" hidden>
    <div class="modal__box">
        <div class="modal__head">
            <h2 data-i18n="users.addAdmin"></h2>
            <button type="button" id="closeAdminModal" class="btn btn--ghost">✕</button>
        </div>

        <p class="muted" data-i18n="users.adminHint"></p>

        <form id="adminForm">
            <div class="form-group">
                <label for="newName" data-i18n="users.col.name"></label>
                <input type="text" id="newName" class="input" maxlength="150" required>
            </div>
            <div class="form-group">
                <label for="newEmail" data-i18n="users.col.email"></label>
                <input type="email" id="newEmail" class="input" maxlength="190" required>
            </div>
            <div class="form-group">
                <label for="newPhone" data-i18n="users.col.phone"></label>
                <input type="tel" id="newPhone" class="input" maxlength="20">
            </div>
            <div class="form-group">
                <label for="adminPassword" data-i18n="users.yourPassword"></label>
                <input type="password" id="adminPassword" class="input" required autocomplete="current-password">
            </div>

            <div class="modal__actions">
                <button type="submit" id="createAdminBtn" class="btn" data-i18n="common.save"></button>
            </div>
        </form>

        <div class="alert" id="adminError" hidden></div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const STATUSES = ['active', 'inactive', 'suspended'];

const tbody = document.getElementById('tbody');
const emptyMsg = document.getElementById('emptyMsg');
const tabs = document.querySelectorAll('#tabs .tab');
const filterForm = document.getElementById('filterForm');
const searchInput = document.getElementById('searchInput');
const statusFilter = document.getElementById('statusFilter');
const pageError = document.getElementById('pageError');
const prevBtn = document.getElementById('prevBtn');
const nextBtn = document.getElementById('nextBtn');
const pageInfo = document.getElementById('pageInfo');

let rows = [];
let currentRole = '';
let currentPage = 1;
let lastPage = 1;
let pageErrorKey = null;

function el(tag, className, text) {
    const node = document.createElement(tag);
    if (className) node.className = className;
    if (text !== undefined) node.textContent = text;
    return node;
}

function showError(key) {
    pageErrorKey = key;
    pageError.textContent = t(key);
    pageError.hidden = false;
}

function hideError() {
    pageErrorKey = null;
    pageError.hidden = true;
}

function formatDate(value) {
    return value ? new Date(value).toLocaleDateString(getLang()) : '-';
}

function applySearchPlaceholder() {
    searchInput.placeholder = t('users.search');
}

function userCell(user) {
    const avatar = el('span', 'avatar user-cell__avatar');

    if (user.photo) {
        avatar.style.backgroundImage = `url("/storage/${encodeURI(user.photo)}")`;
    } else {
        avatar.textContent = user.name.trim().charAt(0).toUpperCase();
    }

    const info = el('div');
    info.append(el('strong', '', user.name), el('small', 'cell-sub', user.email));

    const box = el('div', 'user-cell');
    box.append(avatar, info);

    const td = el('td');
    td.appendChild(box);

    return td;
}

function statusSelect(user) {
    const select = el('select', 'input input--auto status-select status-select--' + user.status);

    STATUSES.forEach((s) => {
        const option = el('option', '', t('status.' + s));
        option.value = s;
        select.appendChild(option);
    });

    select.value = user.status;

    select.addEventListener('change', async () => {
        const newStatus = select.value;

        if (!await confirmAction('users.confirm', newStatus !== 'active')) {
            select.value = user.status;
            return;
        }

        hideError();
        select.disabled = true;

        const {
            ok,
            status
        } = await apiFetch(`/admin/users/${user.id}/status`, {
            method: 'PATCH',
            body: JSON.stringify({
                status: newStatus
            }),
        });

        select.disabled = false;

        if (!ok) {
            select.value = user.status;
            showError(status === 403 ? 'users.cannotSelf' : 'common.error');
            return;
        }

        user.status = newStatus;
        flash('flash.userStatus');
        load(currentPage);
    });

    return select;
}

function renderRows() {
    tbody.replaceChildren();
    emptyMsg.hidden = rows.length > 0;

    rows.forEach((u) => {
        const tdRole = el('td');
        tdRole.appendChild(el('span', 'badge badge--role-' + u.role, t('role.' + u.role)));

        const tdStatus = el('td');
        tdStatus.appendChild(statusSelect(u));

        const view = el('button', 'btn btn--ghost', t('common.view'));
        view.type = 'button';
        view.addEventListener('click', () => openModal(u.id));

        const tdActions = el('td');
        tdActions.appendChild(view);

        const tr = el('tr');
        tr.append(
            userCell(u),
            el('td', '', u.phone ?? '-'),
            tdRole,
            el('td', '', formatDate(u.created_at)),
            tdStatus,
            tdActions
        );
        tbody.appendChild(tr);
    });
}

function renderPager() {
    pageInfo.textContent = currentPage + ' / ' + lastPage;
    prevBtn.disabled = currentPage <= 1;
    nextBtn.disabled = currentPage >= lastPage;
}

async function load(page = 1) {
    const query = new URLSearchParams({
        page
    });
    if (searchInput.value.trim()) query.set('search', searchInput.value.trim());
    if (currentRole) query.set('role', currentRole);
    if (statusFilter.value) query.set('status', statusFilter.value);

    const {
        ok,
        data
    } = await apiFetch('/admin/users?' + query);

    if (!ok) {
        showError('common.error');
        return;
    }

    hideError();
    rows = data.data;
    currentPage = data.current_page;
    lastPage = data.last_page;
    renderRows();
    renderPager();
}

const modal = document.getElementById('modal');
const details = document.getElementById('details');
const relatedBox = document.getElementById('relatedBox');
let selected = null;
let modalErrorKey = null;
const modalError = document.getElementById('modalError');
const editBtn = document.getElementById('editBtn');
const editForm = document.getElementById('editForm');
const editName = document.getElementById('editName');
const editEmail = document.getElementById('editEmail');
const editPhone = document.getElementById('editPhone');
const saveUserBtn = document.getElementById('saveUserBtn');
let adminErrorKey = null;
const adminModal = document.getElementById('adminModal');
const adminForm = document.getElementById('adminForm');
const adminError = document.getElementById('adminError');
const newName = document.getElementById('newName');
const newEmail = document.getElementById('newEmail');
const newPhone = document.getElementById('newPhone');
const createAdminBtn = document.getElementById('createAdminBtn');
const editPasswordGroup = document.getElementById('editPasswordGroup');
const editPassword = document.getElementById('editPassword');
const adminPassword = document.getElementById('adminPassword');


function badge(status) {
    return el('span', 'badge badge--' + status, t('status.' + status));
}

function cell(content) {
    const td = el('td');
    if (content instanceof Node) {
        td.appendChild(content);
    } else {
        td.textContent = content ?? '-';
    }
    return td;
}

function addSection(labelKey) {
    details.appendChild(el('div', 'details__section', t(labelKey)));
}

function addDetail(labelKey, value) {
    const dd = el('dd');
    if (value instanceof Node) {
        dd.appendChild(value);
    } else {
        dd.textContent = value ?? '-';
    }
    details.append(el('dt', '', t(labelKey)), dd);
}

function addTable(titleKey, headKeys, list, toCells, total) {
    const title = t(titleKey) + (total === undefined ? '' : ` (${total})`);
    relatedBox.appendChild(el('div', 'details__section details__section--block', title));

    if (list.length === 0) {
        relatedBox.appendChild(el('p', 'muted', t('users.noRecords')));
        return;
    }

    const head = el('tr');
    headKeys.forEach((key) => head.appendChild(el('th', '', t(key))));
    const thead = el('thead');
    thead.appendChild(head);

    const body = el('tbody');
    list.forEach((item) => {
        const tr = el('tr');
        tr.append(...toCells(item).map(cell));
        body.appendChild(tr);
    });

    const table = el('table', 'table');
    table.append(thead, body);

    const wrap = el('div', 'table-wrap');
    wrap.appendChild(table);
    relatedBox.appendChild(wrap);
}

function renderDetails() {
    const u = selected;
    details.replaceChildren();
    relatedBox.replaceChildren();

    addSection('users.section.account');
    addDetail('users.col.name', u.name);
    addDetail('users.col.email', u.email);
    addDetail('users.col.phone', u.phone);
    addDetail('users.col.role', t('role.' + u.role));
    addDetail('users.col.status', badge(u.status));
    addDetail('users.col.date', formatDate(u.created_at));
    if (u.work_region) addDetail('users.workRegion', u.work_region);
    if (u.work_address) addDetail('users.workAddress', u.work_address);

    if (u.role === 'owner') {
        addSection('users.section.nursery');
        addDetail('nurseries.col.name', u.nursery?.name);
        addDetail('nurseries.col.region', u.nursery?.region);
        addDetail('nurseries.col.status', u.nursery ? badge(u.nursery.status) : null);
    }

    if (u.role === 'teacher') {
        addSection('users.section.teacher');
        addDetail('bookings.col.nursery', u.teacher?.nursery?.name);
        addDetail('bookings.classroom', u.teacher?.classroom?.name);
        addDetail('users.specialization', u.teacher?.specialization);
        addDetail('users.hireDate', formatDate(u.teacher?.hire_date));
    }

    if (u.role === 'parent') {
        addTable('users.section.children',
            ['users.col.name', 'users.birthDate', 'users.gender'],
            u.children,
            (c) => [c.name, formatDate(c.birth_date), c.gender ? t('gender.' + c.gender) : '-']);

        addTable('users.section.bookings',
            ['bookings.col.child', 'bookings.col.nursery', 'bookings.col.type', 'bookings.col.price',
                'bookings.col.status'
            ],
            u.bookings,
            (b) => [b.child?.name, b.nursery?.name, t('bookings.type.' + b.type), b.price, badge(b.status)],
            u.bookings_count);
    }

    if (u.role !== 'admin' || u.tickets_count > 0) {
        addTable('users.section.tickets',
            ['tickets.col.id', 'tickets.col.type', 'tickets.col.status', 'tickets.col.date'],
            u.tickets,
            (item) => [item.id, t('type.' + item.type), badge(item.status), formatDate(item.created_at)],
            u.tickets_count);
    }
}

async function openModal(id) {
    hideError();

    const {
        ok,
        data
    } = await apiFetch('/admin/users/' + id);

    if (!ok) {
        showError('common.error');
        return;
    }

    selected = data;
    editForm.hidden = true;
    hideModalError();
    renderDetails();
    modal.hidden = false;
}

function closeModal() {
    modal.hidden = true;
    selected = null;
}


tabs.forEach((tab) => {
    tab.addEventListener('click', () => {
        currentRole = tab.dataset.role;
        tabs.forEach((item) => item.classList.toggle('is-active', item === tab));
        load(1);
    });
});

filterForm.addEventListener('submit', (e) => {
    e.preventDefault();
    load(1);
});
statusFilter.addEventListener('change', () => load(1));
prevBtn.addEventListener('click', () => load(currentPage - 1));
nextBtn.addEventListener('click', () => load(currentPage + 1));

function showModalError(key) {
    modalErrorKey = key;
    modalError.textContent = t(key);
    modalError.hidden = false;
}

function hideModalError() {
    modalErrorKey = null;
    modalError.hidden = true;
}

function needsPassword() {
    return selected !== null && selected.role === 'admin' && editEmail.value.trim() !== selected.email;
}

function toggleEditPassword() {
    const needed = needsPassword();

    editPasswordGroup.hidden = !needed;
    editPassword.required = needed;
    if (!needed) editPassword.value = '';
}

editEmail.addEventListener('input', toggleEditPassword);

editBtn.addEventListener('click', () => {
    hideModalError();
    editForm.hidden = !editForm.hidden;

    if (!editForm.hidden) {
        editName.value = selected.name;
        editEmail.value = selected.email;
        editPhone.value = selected.phone ?? '';
        editPassword.value = '';
        toggleEditPassword();
        editName.focus();
    }
});

editForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    hideModalError();
    saveUserBtn.disabled = true;

    const id = selected.id;
    const {
        ok,
        status,
        data
    } = await apiFetch('/admin/users/' + id, {
        method: 'PATCH',
        body: JSON.stringify({
            name: editName.value.trim(),
            email: editEmail.value.trim(),
            phone: editPhone.value.trim() || null,
            current_password: needsPassword() ? editPassword.value : undefined,
        }),
    });

    saveUserBtn.disabled = false;

    if (!ok) {
        if (status === 429) showModalError('login.error.tooMany');
        else if (status === 422) {
            showModalError(data.errors?.current_password ? 'profile.wrongPassword' :
                data.errors?.email ? 'users.emailInvalid' :
                data.errors?.phone ? 'users.phoneInvalid' : 'users.invalid');
        } else showModalError(status === 403 ? 'users.selfEmail' : 'common.error');
        return;
    }

    flash('flash.userUpdated');
    await openModal(id);
    load(currentPage);
});

function showAdminError(key) {
    adminErrorKey = key;
    adminError.textContent = t(key);
    adminError.hidden = false;
}

function hideAdminError() {
    adminErrorKey = null;
    adminError.hidden = true;
}

document.getElementById('addAdminBtn').addEventListener('click', () => {
    adminForm.reset();
    hideAdminError();
    adminModal.hidden = false;
    newName.focus();
});

document.getElementById('closeAdminModal').addEventListener('click', () => adminModal.hidden = true);
adminModal.addEventListener('click', (e) => {
    if (e.target === adminModal) adminModal.hidden = true;
});

adminForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    if (!await confirmAction('users.confirmAdmin')) return;

    hideAdminError();
    createAdminBtn.disabled = true;

    const {
        ok,
        status,
        data
    } = await apiFetch('/admin/users', {
        method: 'POST',
        body: JSON.stringify({
            name: newName.value.trim(),
            email: newEmail.value.trim(),
            phone: newPhone.value.trim() || null,
            current_password: adminPassword.value,
        }),
    });

    createAdminBtn.disabled = false;

    if (!ok) {
        if (status === 429) showAdminError('login.error.tooMany');
        else if (status === 422) {
            showAdminError(data.errors?.current_password ? 'profile.wrongPassword' :
                data.errors?.email ? 'users.emailInvalid' :
                data.errors?.phone ? 'users.phoneInvalid' : 'users.invalid');
        } else showAdminError('common.error');
        return;
    }

    adminModal.hidden = true;
    flash('flash.adminCreated');
    load(1);
});


document.getElementById('closeModal').addEventListener('click', closeModal);
modal.addEventListener('click', (e) => {
    if (e.target === modal) closeModal();
});

document.addEventListener('langchange', () => {
    applySearchPlaceholder();
    renderRows();
    if (selected) renderDetails();
    if (modalErrorKey) modalError.textContent = t(modalErrorKey);
    if (adminErrorKey) adminError.textContent = t(adminErrorKey);
    if (pageErrorKey) pageError.textContent = t(pageErrorKey);
});

applySearchPlaceholder();
load(1);
</script>
@endpush