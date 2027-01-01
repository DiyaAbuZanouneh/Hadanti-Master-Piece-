@extends('admin.layouts.app')

@section('title_key', 'nurseries.title')

@section('content')
<div class="card">
    <div class="card__head">
        <h2 class="chart__title">
            <span data-i18n="nurseries.listTitle"></span>
            <span class="count-chip" id="totalCount" hidden></span>
        </h2>
    </div>

    <div class="list-bar">
        <div class="tabs" id="tabs">
            <button type="button" class="tab is-active" data-status="pending" data-i18n="status.pending"></button>
            <button type="button" class="tab" data-status="approved" data-i18n="status.approved"></button>
            <button type="button" class="tab" data-status="rejected" data-i18n="status.rejected"></button>
            <button type="button" class="tab" data-status="suspended" data-i18n="status.suspended"></button>
            <button type="button" class="tab" data-status="renewal" data-i18n="nurseries.tab.renewal"></button>
            <button type="button" class="tab" data-status="" data-i18n="status.all"></button>
        </div>

        <form class="toolbar toolbar--search" id="filterForm">
            <input type="search" id="searchInput" class="input toolbar__search" maxlength="100">
            <button type="submit" class="btn" data-i18n="common.search"></button>
        </form>
    </div>

    <div class="alert" id="pageError" hidden></div>

    <div class="n-grid" id="tbody"></div>

    <p class="muted" id="emptyMsg" data-i18n="nurseries.empty" hidden></p>

    <div class="pagination">
        <button type="button" id="prevBtn" class="btn btn--ghost" data-i18n="common.prev"></button>
        <span id="pageInfo"></span>
        <button type="button" id="nextBtn" class="btn btn--ghost" data-i18n="common.next"></button>
    </div>
</div>

<div class="modal" id="modal" hidden>
    <div class="modal__box modal__box--wide">
        <div class="modal__head">
            <h2 data-i18n="nurseries.details"></h2>
            <button type="button" id="closeModal" class="btn btn--ghost">✕</button>
        </div>

        <div class="nd-hero" id="ndHero" hidden></div>
        <div class="money-grid" id="summaryBox" hidden></div>
        <div class="tabs nd-tabs" id="ndTabs"></div>
        <div class="details" id="details"></div>
        <div id="relatedBox"></div>

        <div id="reviewArea" hidden>
            <label for="reason" data-i18n="nurseries.reason"></label>
            <textarea id="reason" class="input" rows="3"></textarea>

            <div class="modal__actions">
                <button type="button" id="approveBtn" class="btn" data-i18n="nurseries.approve"></button>
                <button type="button" id="rejectBtn" class="btn btn--danger" data-i18n="nurseries.reject"></button>
            </div>
        </div>

        <div id="statusArea" hidden>
            <div class="modal__actions">
                <button type="button" id="suspendBtn" class="btn btn--danger" data-i18n="nurseries.suspend"></button>
                <button type="button" id="activateBtn" class="btn" data-i18n="nurseries.activate"></button>
                <button type="button" id="licenseBtn" class="btn btn--ghost" data-i18n="nurseries.editLicense"></button>
            </div>
        </div>

        <div class="modal__actions" id="infoActions">
            <button type="button" id="infoBtn" class="btn btn--ghost" data-i18n="nurseries.editInfo"></button>
        </div>

        <form id="infoForm" hidden>
            <div class="details__section details__section--block" data-i18n="nurseries.editInfo"></div>

            <div class="form-group">
                <label for="infoName" data-i18n="nurseries.col.name"></label>
                <input type="text" id="infoName" class="input" maxlength="150" required>
            </div>
            <div class="form-group">
                <label for="infoRegion" data-i18n="nurseries.col.region"></label>
                <input type="text" id="infoRegion" class="input" maxlength="100" required>
            </div>
            <div class="form-group">
                <label for="infoArea" data-i18n="field.area"></label>
                <select id="infoArea" class="input"></select>
            </div>
            <div class="form-group">
                <label for="infoAddress" data-i18n="nurseries.address"></label>
                <input type="text" id="infoAddress" class="input" maxlength="255">
            </div>
            <div class="form-group">
                <label for="infoPhone" data-i18n="nurseries.col.phone"></label>
                <input type="text" id="infoPhone" class="input" dir="ltr" maxlength="20">
            </div>
            <div class="form-group">
                <label for="infoDescription" data-i18n="nurseries.description"></label>
                <textarea id="infoDescription" class="input" rows="3" maxlength="1000"></textarea>
            </div>

            <div class="modal__actions">
                <button type="submit" id="saveInfoBtn" class="btn" data-i18n="common.save"></button>
            </div>
        </form>

        <div id="renewalArea" hidden>
            <div class="details__section details__section--block" data-i18n="nurseries.sectionRenewal"></div>
            <dl class="details" id="renewalDetails"></dl>

            <label for="renewalReason" data-i18n="nurseries.reason"></label>
            <textarea id="renewalReason" class="input" rows="2"></textarea>

            <div class="modal__actions">
                <button type="button" id="renewalApproveBtn" class="btn" data-i18n="nurseries.renewalApprove"></button>
                <button type="button" id="renewalRejectBtn" class="btn btn--danger" data-i18n="nurseries.renewalReject"></button>
            </div>
        </div>

        <form id="licenseForm" hidden>
            <div class="details__section details__section--block" data-i18n="nurseries.editLicense"></div>

            <div class="age-fields">
                <div class="form-group">
                    <label for="licenseNumber" data-i18n="nurseries.licenseNumber"></label>
                    <input type="text" id="licenseNumber" class="input" maxlength="100" required>
                </div>
                <div class="form-group">
                    <label for="licenseExpiry" data-i18n="nurseries.licenseExpiry"></label>
                    <input type="date" id="licenseExpiry" class="input" required>
                </div>
            </div>

            <div class="modal__actions">
                <button type="submit" id="saveLicenseBtn" class="btn" data-i18n="common.save"></button>
            </div>
        </form>

        <div class="alert" id="modalError" hidden></div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const tbody = document.getElementById('tbody');
const emptyMsg = document.getElementById('emptyMsg');
const tabs = document.querySelectorAll('#tabs .tab');
const pageError = document.getElementById('pageError');
const prevBtn = document.getElementById('prevBtn');
const nextBtn = document.getElementById('nextBtn');
const pageInfo = document.getElementById('pageInfo');
const modal = document.getElementById('modal');
const details = document.getElementById('details');
const reviewArea = document.getElementById('reviewArea');
const reasonInput = document.getElementById('reason');
const approveBtn = document.getElementById('approveBtn');
const rejectBtn = document.getElementById('rejectBtn');
const modalError = document.getElementById('modalError');
const statusArea = document.getElementById('statusArea');
const suspendBtn = document.getElementById('suspendBtn');
const activateBtn = document.getElementById('activateBtn');
const summaryBox = document.getElementById('summaryBox');
const relatedBox = document.getElementById('relatedBox');
const filterForm = document.getElementById('filterForm');
const searchInput = document.getElementById('searchInput');
const licenseBtn = document.getElementById('licenseBtn');
const licenseForm = document.getElementById('licenseForm');
const licenseNumber = document.getElementById('licenseNumber');
const licenseExpiry = document.getElementById('licenseExpiry');
const saveLicenseBtn = document.getElementById('saveLicenseBtn');



const infoBtn = document.getElementById('infoBtn');
const infoForm = document.getElementById('infoForm');
const saveInfoBtn = document.getElementById('saveInfoBtn');
const renewalArea = document.getElementById('renewalArea');
const renewalDetails = document.getElementById('renewalDetails');
const renewalReason = document.getElementById('renewalReason');
const renewalApproveBtn = document.getElementById('renewalApproveBtn');
const renewalRejectBtn = document.getElementById('renewalRejectBtn');

let rows = [];
// A notification about a license renewal opens the page on its own tab
let currentStatus = new URLSearchParams(location.search).get('tab') === 'renewal' ? 'renewal' : 'pending';
let currentPage = 1;
let lastPage = 1;
let selected = null;
let modalErrorKey = null;
let pageErrorKey = null;

function actionButton(className, labelKey, onClick) {
    const button = el('button', className, t(labelKey));
    button.type = 'button';
    button.addEventListener('click', () => onClick(button));
    return button;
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

// The logo when there is one, otherwise the first letter of the name
function nurseryAvatar(n) {
    const avatar = el('div', 'n-card__avatar');
    const logo = photoUrl(n.logo);

    if (logo) {
        const img = el('img');
        img.src = logo;
        img.alt = '';
        img.loading = 'lazy';
        avatar.appendChild(img);
    } else {
        avatar.textContent = (n.name ?? '?').trim().charAt(0).toUpperCase();
    }

    return avatar;
}

// A small label over its value, used in the card body
function metaItem(labelKey, value, sub = null) {
    const item = el('div', 'n-card__meta-item');
    const text = el('div', 'n-card__value');
    text.appendChild(el('strong', '', value));
    if (sub) text.appendChild(el('small', 'cell-sub', sub));
    item.append(el('span', 'n-card__label', t(labelKey)), text);
    return item;
}

function documentsCell(n) {
    const td = el('div', 'n-card__docs');

    [
        ['license', 'nurseries.licenseShort', n.license_number, n.license_file],
        ['cr', 'nurseries.crShort', n.cr_number, n.cr_file],
    ].forEach(([type, labelKey, number, file]) => {
        const line = el('div', 'doc-line');
        line.appendChild(el('span', '', t(labelKey) + ': ' + (number ?? '-')));

        if (file) {
            line.appendChild(actionButton('link-btn', 'nurseries.openFile', () => {
                hidePageError();
                openFile(n.id, type, showPageError);
            }));
        }

        td.appendChild(line);
    });

    return td;
}

function renderRows() {
    tbody.replaceChildren();
    emptyMsg.hidden = rows.length > 0;

    rows.forEach((n) => {
        const actions = el('div', 'actions n-card__actions');

        if (n.status === 'pending') {
            actions.append(
                actionButton('btn', 'nurseries.approve', (button) => approveRow(n, button)),
                actionButton('btn btn--danger', 'nurseries.reject', () => openModal(n.id, true))
            );
        }

        actions.appendChild(actionButton('btn btn--ghost', 'common.view', () => openModal(n.id)));

        const avatar = nurseryAvatar(n);

        const title = el('div', 'n-card__title');
        title.append(el('h3', '', n.name), el('span', 'n-card__region', n.region ?? '-'));

        const top = el('div', 'n-card__top');
        top.append(avatar, title, statusBadge(n.status));

        const card = el('article', 'n-card n-card--' + n.status);
        card.appendChild(top);

        if (n.pending_renewals_count > 0) {
            card.appendChild(el('div', 'badge badge--pending n-card__renewal', t('nurseries.renewalBadge')));
        }

        const meta = el('div', 'n-card__meta');
        meta.append(
            metaItem('nurseries.col.owner', n.owner?.name ?? '-', n.phone ?? '-'),
            metaItem('nurseries.col.date', formatDate(n.created_at))
        );

        const docs = el('div', 'n-card__section');
        docs.append(el('span', 'n-card__label', t('nurseries.col.documents')), documentsCell(n));

        card.append(meta, docs, actions);

        // a click anywhere on the card, except on its own buttons, opens the details
        card.addEventListener('click', (e) => {
            if (!e.target.closest('button, a')) openModal(n.id);
        });

        tbody.appendChild(card);
    });
}

function renderPager() {
    pageInfo.textContent = currentPage + ' / ' + lastPage;
    prevBtn.disabled = currentPage <= 1;
    nextBtn.disabled = currentPage >= lastPage;
}

async function load(page = 1) {
    hidePageError();

    const query = new URLSearchParams({
        page
    });
    if (currentStatus === 'renewal') query.set('renewal', '1');
    else if (currentStatus) query.set('status', currentStatus);

    if (searchInput.value.trim()) {
        query.set('search', searchInput.value.trim());
    }

    const {
        ok,
        data
    } = await apiFetch('/admin/nurseries?' + query);

    if (!ok) {
        showPageError('common.error');
        return;
    }

    rows = data.data;
    currentPage = data.current_page;
    lastPage = data.last_page;

    const totalCount = document.getElementById('totalCount');
    totalCount.textContent = data.total ?? rows.length;
    totalCount.hidden = false;

    renderRows();
    renderPager();
}

async function approveRow(nursery, button) {
    if (!await confirmAction('nurseries.confirmApprove')) return;

    hidePageError();
    button.disabled = true;

    const {
        ok,
        status,
        data
    } = await apiFetch(`/admin/nurseries/${nursery.id}/approve`, {
        method: 'POST',
    });

    if (!ok) {
        button.disabled = false;
        if (data.code === 'license_expired') showPageError('nurseries.licenseExpired');
        else showPageError(status === 409 ? 'nurseries.alreadyReviewed' : 'common.error');
        return;
    }

    flash('flash.nurseryApproved');
    load(currentPage);
}

// The details window is split into groups, one per tab; a group is a block of fields
let currentGroup = null;

function addGroup(titleKey) {
    const group = el('div', 'nd-group');
    group.dataset.title = t(titleKey);
    details.appendChild(group);
    return group;
}

function addSection(titleKey) {
    currentGroup = addGroup(titleKey);
}

function renderTabs() {
    const bar = document.getElementById('ndTabs');
    const groups = [...details.querySelectorAll(':scope > .nd-group')];

    // keep the sliding pill that motion.js put in the bar
    bar.querySelectorAll('.tab').forEach((tab) => tab.remove());

    groups.forEach((group, index) => {
        const tab = el('button', 'tab' + (index === 0 ? ' is-active' : ''), group.dataset.title);
        tab.type = 'button';
        tab.addEventListener('click', () => showGroup(index));
        bar.appendChild(tab);
        group.hidden = index !== 0;
    });
}

function showGroup(index) {
    document.querySelectorAll('#ndTabs .tab').forEach((tab, i) => tab.classList.toggle('is-active', i === index));
    details.querySelectorAll(':scope > .nd-group').forEach((group, i) => {
        group.hidden = i !== index;
    });
}

function addDetail(labelKey, value) {
    const dd = el('dd');
    if (value instanceof Node) {
        dd.appendChild(value);
    } else {
        dd.textContent = value ?? '-';
    }

    // each label and value sit together in one block so they can be styled as a unit
    const item = el('dl', 'details__item');
    item.append(el('dt', '', t(labelKey)), dd);
    currentGroup.appendChild(item);
}

// onRemove(index) adds a delete button under each picture
function imageList(paths, onRemove = null) {
    if (!paths.length) return t('nurseries.noFile');

    const box = el('div', 'thumbs');

    paths.forEach((path, index) => {
        const link = el('a');
        link.href = photoUrl(path);
        link.target = '_blank';
        link.rel = 'noopener';

        const img = el('img');
        img.src = link.href;
        img.alt = '';
        img.loading = 'lazy';

        link.appendChild(img);

        const item = el('div');
        item.appendChild(link);
        if (onRemove) item.appendChild(actionButton('btn btn--danger', 'nurseries.removeContent', () => onRemove(index)));
        box.appendChild(item);
    });

    return box;
}

// Removes content the owner published; the nursery is told
async function removeContent(path, flashKey) {
    if (!await confirmAction('nurseries.confirmRemove', true)) return;

    hideModalError();

    const {
        ok
    } = await apiFetch(`/admin/nurseries/${selected.id}/${path}`, {
        method: 'DELETE'
    });

    if (!ok) {
        showModalError('common.error');
        return;
    }

    flash(flashKey);
    await openModal(selected.id);
    load(currentPage);
}

function fileButton(type, path) {
    if (!path) return t('nurseries.noFile');

    return actionButton('btn btn--ghost', 'nurseries.openFile', () => {
        hideModalError();
        openFile(selected.id, type, showModalError);
    });
}

async function openFile(id, type, onError) {
    const win = window.open('', '_blank');
    if (!win) {
        onError('nurseries.popupBlocked');
        return;
    }

    try {
        // A renewal request has its own file address
        const url = type === 'renewal' ? `${API}/admin/license-renewals/${id}/file` : `${API}/admin/nurseries/${id}/files/${type}`;

        const res = await fetch(url, {
            headers: {
                'Accept': 'application/json',
                'Authorization': 'Bearer ' + getToken(),
            },
        });

        if (!res.ok) throw new Error(res.status);

        const blobUrl = URL.createObjectURL(await res.blob());
        win.location.href = blobUrl;
        setTimeout(() => URL.revokeObjectURL(blobUrl), 60000);
    } catch {
        win.close();
        onError('nurseries.fileError');
    }
}

function addTable(titleKey, headKeys, list, toCells) {
    const group = addGroup(titleKey);

    if (list.length === 0) {
        group.appendChild(el('p', 'muted', t('users.noRecords')));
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
    group.appendChild(wrap);
}

function summaryItem(labelKey, value) {
    const item = el('div', 'money-item');
    item.append(el('span', 'cell-sub', t(labelKey)), el('strong', '', value));
    return item;
}

function renderRelated(n) {
    summaryBox.replaceChildren();
    relatedBox.replaceChildren();

    const operating = ['approved', 'suspended'].includes(n.status);
    summaryBox.hidden = !operating;

    if (!operating) return;

    const rating = n.reviews_count > 0 ?
        Number(n.reviews_avg_stars).toFixed(1) + ' / 5 (' + n.reviews_count + ')' :
        '-';

    summaryBox.append(
        summaryItem('nurseries.stats.bookings', n.bookings_count),
        summaryItem('nurseries.stats.rating', rating),
        summaryItem('nurseries.stats.classrooms', n.classrooms.length),
        summaryItem('nurseries.stats.teachers', n.teachers.length)
    );

    addTable('nurseries.sectionClassrooms',
        ['nurseries.col.name', 'nurseries.ageGroup', 'nurseries.capacity', 'role.teacher'],
        n.classrooms,
        (c) => [c.name, c.age_group?.name, c.capacity, c.teacher?.user?.name]);

    addTable('nurseries.sectionTeachers',
        ['nurseries.col.name', 'nurseries.col.phone', 'bookings.classroom', 'users.specialization',
            'nurseries.col.status'
        ],
        n.teachers,
        (item) => [item.user?.name, item.user?.phone, item.classroom?.name, item.specialization,
            statusBadge(item.status)
        ]);
}


// Name, status and contact chips at the top of the details window
function renderHero(n) {
    const ndHero = document.getElementById('ndHero');
    ndHero.className = 'nd-hero n-card--' + n.status;

    const title = el('div', 'n-card__title');
    title.append(
        el('h3', '', n.name),
        el('span', 'n-card__region', [n.region, n.owner?.name].filter(Boolean).join(' · '))
    );

    const chips = el('div', 'nd-hero__chips');
    if (n.phone) chips.appendChild(el('span', 'nd-chip', n.phone));
    chips.appendChild(el('span', 'nd-chip', t('nurseries.col.date') + ': ' + formatDate(n.created_at)));

    const main = el('div', 'nd-hero__main');
    main.append(title, chips);

    ndHero.replaceChildren(nurseryAvatar(n), main, statusBadge(n.status));
    ndHero.hidden = false;
}

function renderDetails() {
    details.replaceChildren();
    const n = selected;

    renderHero(n);

    addSection('nurseries.sectionInfo');
    addDetail('nurseries.col.name', n.name);
    addDetail('nurseries.col.status', statusBadge(n.status));
    addDetail('nurseries.col.owner', n.owner?.name);
    addDetail('nurseries.email', n.owner?.email);
    addDetail('nurseries.col.phone', n.phone);
    addDetail('nurseries.col.region', n.region);
    addDetail('nurseries.address', n.address);
    addDetail('nurseries.hours', n.start_time.slice(0, 5) + ' - ' + n.end_time.slice(0, 5));
    addDetail('nurseries.dailyPrice', n.daily_price);
    addDetail('nurseries.monthlyPrice', n.monthly_price);

    if (n.status === 'rejected') {
        addDetail('nurseries.rejectReason', n.reject_reason);
    }

    addSection('nurseries.sectionDocs');
    addDetail('nurseries.licenseNumber', n.license_number);
    addDetail('nurseries.licenseExpiry', n.license_expiry ? formatDate(n.license_expiry) : null);
    addDetail('nurseries.licenseFile', fileButton('license', n.license_file));
    addDetail('nurseries.crNumber', n.cr_number);
    addDetail('nurseries.crFile', fileButton('cr', n.cr_file));

    addSection('nurseries.sectionMedia');
    const descriptionValue = el('div');
    descriptionValue.appendChild(el('p', '', n.description ?? '-'));
    if (n.description) {
        descriptionValue.appendChild(actionButton('btn btn--danger', 'nurseries.removeContent',
            () => removeContent('description', 'nurseries.contentRemoved')));
    }
    addDetail('nurseries.description', descriptionValue);
    addDetail('nurseries.logo', imageList(n.logo ? [n.logo] : [],
        () => removeContent('logo', 'nurseries.contentRemoved')));
    addDetail('nurseries.images', imageList((n.images ?? []).map((image) => image.path),
        (index) => removeContent('images/' + n.images[index].id, 'nurseries.contentRemoved')));

    reviewArea.hidden = n.status !== 'pending';
    statusArea.hidden = !['approved', 'suspended'].includes(n.status);
    suspendBtn.hidden = n.status !== 'approved';
    activateBtn.hidden = n.status !== 'suspended';
    renderRenewal(n);
    renderRelated(n);
    renderTabs();
}

// A license renewal waiting for the admin
function renderRenewal(n) {
    const renewal = n.license_renewals?.[0];
    renewalArea.hidden = !renewal;
    renewalDetails.replaceChildren();

    if (!renewal) return;

    const addRow = (labelKey, value) => {
        const dd = el('dd');
        if (value instanceof Node) dd.appendChild(value);
        else dd.textContent = value ?? '-';
        const item = el('div', 'details__item');
        item.append(el('dt', '', t(labelKey)), dd);
        renewalDetails.appendChild(item);
    };

    addRow('nurseries.licenseNumber', renewal.license_number);
    addRow('nurseries.licenseExpiry', formatDate(renewal.license_expiry));
    addRow('nurseries.licenseFile', actionButton('btn btn--ghost', 'nurseries.openFile', () => {
        hideModalError();
        openFile(renewal.id, 'renewal', showModalError);
    }));
}

async function reviewRenewal(action) {
    hideModalError();

    const renewal = selected.license_renewals[0];
    let body;

    if (action === 'reject') {
        const reason = renewalReason.value.trim();
        if (!reason) {
            showModalError('nurseries.reasonRequired');
            return;
        }
        body = JSON.stringify({
            reason
        });
    }

    renewalApproveBtn.disabled = true;
    renewalRejectBtn.disabled = true;

    const {
        ok,
        data
    } = await apiFetch(`/admin/license-renewals/${renewal.id}/${action}`, {
        method: 'POST',
        body,
    });

    renewalApproveBtn.disabled = false;
    renewalRejectBtn.disabled = false;

    if (!ok) {
        const codeKeys = {
            already_reviewed: 'nurseries.alreadyReviewed',
            license_expired: 'nurseries.renewalExpired',
            license_taken: 'nurseries.renewalTaken',
        };
        showModalError(codeKeys[data.code] ?? 'common.error');
        return;
    }

    closeModal();
    flash(action === 'approve' ? 'nurseries.renewalApproved' : 'nurseries.renewalRejected');
    load(currentPage);
}

async function openModal(id, focusReason = false) {
    hidePageError();

    const {
        ok,
        data
    } = await apiFetch('/admin/nurseries/' + id);

    if (!ok) {
        showPageError('common.error');
        return;
    }

    selected = data;
    reasonInput.value = '';
    renewalReason.value = '';
    hideModalError();
    licenseForm.hidden = true;
    infoForm.hidden = true;
    renderDetails();
    modal.hidden = false;

    if (focusReason && !reviewArea.hidden) reasonInput.focus();
}

function closeModal() {
    modal.hidden = true;
    selected = null;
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

async function review(action) {
    hideModalError();

    let body;
    if (action === 'reject') {
        const reason = reasonInput.value.trim();
        if (!reason) {
            showModalError('nurseries.reasonRequired');
            return;
        }
        body = JSON.stringify({
            reason
        });
    }

    approveBtn.disabled = true;
    rejectBtn.disabled = true;

    const {
        ok,
        status,
        data
    } = await apiFetch(`/admin/nurseries/${selected.id}/${action}`, {
        method: 'POST',
        body,
    });

    approveBtn.disabled = false;
    rejectBtn.disabled = false;

    if (!ok) {
        if (data.code === 'license_expired') showModalError('nurseries.licenseExpired');
        else showModalError(status === 409 ? 'nurseries.alreadyReviewed' : 'common.error');
        return;
    }

    closeModal();
    flash(action === 'approve' ? 'flash.nurseryApproved' : 'flash.nurseryRejected');
    load(currentPage);
}

async function changeStatus(action) {
    const confirmKey = action === 'suspend' ? 'nurseries.confirmSuspend' : 'nurseries.confirmActivate';
    if (!await confirmAction(confirmKey, action === 'suspend')) return;

    hideModalError();
    suspendBtn.disabled = true;
    activateBtn.disabled = true;

    const {
        ok,
        status,
        data
    } = await apiFetch(`/admin/nurseries/${selected.id}/${action}`, {
        method: 'POST',
    });

    suspendBtn.disabled = false;
    activateBtn.disabled = false;

    if (!ok) {
        if (data.code === 'license_expired') showModalError('nurseries.licenseExpired');
        else showModalError(status === 409 ? 'nurseries.statusChanged' : 'common.error');
        return;
    }

    closeModal();
    flash(action === 'suspend' ? 'flash.nurserySuspended' : 'flash.nurseryActivated');
    load(currentPage);
}

tabs.forEach((tab) => {
    tab.addEventListener('click', () => {
        currentStatus = tab.dataset.status;
        tabs.forEach((item) => item.classList.toggle('is-active', item === tab));
        load(1);
    });
});

prevBtn.addEventListener('click', () => load(currentPage - 1));
nextBtn.addEventListener('click', () => load(currentPage + 1));
approveBtn.addEventListener('click', () => review('approve'));
rejectBtn.addEventListener('click', () => review('reject'));
renewalApproveBtn.addEventListener('click', () => reviewRenewal('approve'));
renewalRejectBtn.addEventListener('click', () => reviewRenewal('reject'));
suspendBtn.addEventListener('click', () => changeStatus('suspend'));
activateBtn.addEventListener('click', () => changeStatus('activate'));
// the list is asked for each time, so a newly added area is there
async function fillAreaSelect(chosen) {
    const select = document.getElementById('infoArea');
    const { ok, data } = await apiFetch('/admin/areas');

    // if the list did not load, the field is left out of the save and the area stays as it is
    select.disabled = !ok;
    if (!ok) return;

    select.replaceChildren(
        new Option(t('field.chooseArea'), ''),
        ...data.map((a) => new Option(getLang() === 'en' && a.name_en ? a.name_en : a.name, a.id))
    );
    select.value = String(chosen ?? '');
}

infoBtn.addEventListener('click', () => {
    hideModalError();
    infoForm.hidden = !infoForm.hidden;

    if (!infoForm.hidden) {
        document.getElementById('infoName').value = selected.name ?? '';
        document.getElementById('infoRegion').value = selected.region ?? '';
        document.getElementById('infoAddress').value = selected.address ?? '';
        document.getElementById('infoPhone').value = selected.phone ?? '';
        document.getElementById('infoDescription').value = selected.description ?? '';
        fillAreaSelect(selected.area_id);
    }
});

infoForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    hideModalError();
    saveInfoBtn.disabled = true;

    const id = selected.id;
    const {
        ok,
        status,
        data
    } = await apiFetch(`/admin/nurseries/${id}/info`, {
        method: 'PUT',
        body: JSON.stringify({
            name: document.getElementById('infoName').value.trim(),
            region: document.getElementById('infoRegion').value.trim(),
            area_id: document.getElementById('infoArea').disabled ? undefined : (Number(document.getElementById('infoArea').value) || null),
            address: document.getElementById('infoAddress').value.trim() || null,
            phone: document.getElementById('infoPhone').value.trim() || null,
            description: document.getElementById('infoDescription').value.trim() || null,
        }),
    });

    saveInfoBtn.disabled = false;

    if (!ok) {
        showModalError(status === 422 ? (data.errors?.phone ? 'nurseries.phoneInvalid' : 'nurseries.infoInvalid') : 'common.error');
        return;
    }

    flash('nurseries.infoSaved');
    await openModal(id);
    load(currentPage);
});

licenseBtn.addEventListener('click', () => {
    hideModalError();
    licenseForm.hidden = !licenseForm.hidden;

    if (!licenseForm.hidden) {
        licenseNumber.value = selected.license_number ?? '';
        licenseExpiry.value = selected.license_expiry?.slice(0, 10) ?? '';
        licenseNumber.focus();
    }
});

licenseForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    hideModalError();
    saveLicenseBtn.disabled = true;

    const id = selected.id;
    const {
        ok,
        status,
        data
    } = await apiFetch(`/admin/nurseries/${id}/license`, {
        method: 'PATCH',
        body: JSON.stringify({
            license_number: licenseNumber.value.trim(),
            license_expiry: licenseExpiry.value,
        }),
    });

    saveLicenseBtn.disabled = false;

    if (!ok) {
        if (status === 422) {
            showModalError(data.errors?.license_expiry ? 'nurseries.licensePast' :
                'nurseries.licenseInvalid');
        } else {
            showModalError(status === 409 ? 'nurseries.statusChanged' : 'common.error');
        }
        return;
    }

    flash('flash.licenseUpdated');
    await openModal(id);
    load(currentPage);
});
document.getElementById('closeModal').addEventListener('click', closeModal);
modal.addEventListener('click', (e) => {
    if (e.target === modal) closeModal();
});

function applySearchPlaceholder() {
    searchInput.placeholder = t('nurseries.search');
}

filterForm.addEventListener('submit', (e) => {
    e.preventDefault();
    load(1);
});

// the clear (x) button inside the search box shows everything again
searchInput.addEventListener('search', () => {
    if (searchInput.value === '') load(1);
});

document.addEventListener('langchange', () => {
    applySearchPlaceholder();
    renderRows();
    if (selected) renderDetails();
    if (modalErrorKey) modalError.textContent = t(modalErrorKey);
    if (pageErrorKey) pageError.textContent = t(pageErrorKey);
});

applySearchPlaceholder();
tabs.forEach((tab) => tab.classList.toggle('is-active', tab.dataset.status === currentStatus));
load(1);
</script>
@endpush