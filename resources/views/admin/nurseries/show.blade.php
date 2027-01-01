@extends('admin.layouts.app')

@section('title_key', 'nurseries.details')

@section('content')
<a class="btn btn--ghost nd-back" id="backLink" href="/admin/nurseries" data-i18n="nurseries.back"></a>
<div class="alert" id="pageError" hidden></div>

<div class="nd-page nd-window" id="ndPage" hidden>
    <div class="card nd-head">
            <div class="nd-hero" id="ndHero" hidden></div>

            <div class="modal__actions nd-footer" id="infoActions">
                <button type="button" id="infoBtn" class="btn btn--ghost" data-i18n="nurseries.editInfo"></button>
                <div id="statusArea" hidden>
                    <button type="button" id="licenseBtn" class="btn btn--ghost" data-i18n="nurseries.editLicense"></button>
                    <button type="button" id="suspendBtn" class="btn btn--ghost" data-i18n="nurseries.suspend"></button>
                    <button type="button" id="activateBtn" class="btn" data-i18n="nurseries.activate"></button>
                </div>
            </div>
    </div>

    <div class="alert" id="modalError" hidden></div>

    <form id="licenseForm" class="card nd-panel" hidden>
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

    <form id="infoForm" class="card nd-panel" hidden>
        <div class="details__section details__section--block" data-i18n="nurseries.editInfo"></div>

        <div class="form-group">
            <label for="infoName" data-i18n="nurseries.col.name"></label>
            <input type="text" id="infoName" class="input" maxlength="150" required>
        </div>
        <div class="form-group">
            <label for="infoRegion" data-i18n="nurseries.city"></label>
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

    <div id="reviewArea" class="card nd-panel" hidden>
        <label for="reason" data-i18n="nurseries.reason"></label>
        <textarea id="reason" class="input" rows="3"></textarea>

        <div class="modal__actions">
            <button type="button" id="approveBtn" class="btn" data-i18n="nurseries.approve"></button>
            <button type="button" id="rejectBtn" class="btn btn--danger" data-i18n="nurseries.reject"></button>
        </div>
    </div>

    <div id="renewalArea" class="card nd-panel" hidden>
        <div class="details__section details__section--block" data-i18n="nurseries.sectionRenewal"></div>
        <dl class="details" id="renewalDetails"></dl>

        <label for="renewalReason" data-i18n="nurseries.reason"></label>
        <textarea id="renewalReason" class="input" rows="2"></textarea>

        <div class="modal__actions">
            <button type="button" id="renewalApproveBtn" class="btn" data-i18n="nurseries.renewalApprove"></button>
            <button type="button" id="renewalRejectBtn" class="btn btn--danger" data-i18n="nurseries.renewalReject"></button>
        </div>
    </div>

    <div class="card">
        <div class="money-grid" id="summaryBox" hidden></div>
        <div class="tabs nd-tabs" id="ndTabs"></div>
        <div class="details" id="details"></div>
        <div id="relatedBox"></div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/admin/nursery-shared.js') }}"></script>
<script>
const nurseryId = location.pathname.split('/').pop();
const pageError = document.getElementById('pageError');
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

let selected = null;
let modalErrorKey = null;
let currentGroup = null;

document.getElementById('backLink').href = '/admin/nurseries' + (sessionStorage.getItem('admin_nurseries_query') ?? '');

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

function addDetail(labelKey, value, icon = null) {
    const dd = el('dd');
    if (value instanceof Node) {
        dd.appendChild(value);
    } else {
        dd.textContent = value ?? '-';
    }

    // each label and value sit together in one block so they can be styled as a unit
    const item = el('dl', 'details__item');
    item.append(el('dt', '', t(labelKey)), dd);
    if (icon) item.dataset.icon = icon;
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
    await openModal();
}

function fileButton(type, path) {
    if (!path) return t('nurseries.noFile');

    return actionButton('btn btn--ghost', 'nurseries.openFile', () => {
        hideModalError();
        openFile(selected.id, type, showModalError);
    });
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

function summaryItem(labelKey, value, icon, note = null) {
    const item = el('div', 'money-item');
    item.dataset.icon = icon;

    const number = el('strong');
    number.appendChild(el('bdi', '', value));
    if (note !== null) number.appendChild(el('small', '', '(' + note + ')'));
    item.append(el('span', 'cell-sub', t(labelKey)), number);

    return item;
}

function renderRelated(n) {
    summaryBox.replaceChildren();
    relatedBox.replaceChildren();

    const operating = ['approved', 'suspended'].includes(n.status);
    summaryBox.hidden = !operating;

    if (!operating) return;

    const rated = n.reviews_count > 0;
    const rating = rated ? Number(n.reviews_avg_stars).toFixed(1) + ' / 5' : '-';

    summaryBox.append(
        summaryItem('nurseries.stats.bookings', n.bookings_count, 'calendar'),
        summaryItem('nurseries.stats.rating', rating, 'star', rated ? n.reviews_count : null),
        summaryItem('nurseries.stats.classrooms', n.classrooms.length, 'book'),
        summaryItem('nurseries.stats.teachers', n.teachers.length, 'users')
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
        el('span', 'n-card__region', t('nurseries.col.owner') + ': ' + (n.owner?.name ?? '-'))
    );

    const chip = (icon, text) => {
        const box = el('span', 'nd-chip');
        box.dataset.icon = icon;
        box.appendChild(el('bdi', '', text));
        return box;
    };

    const chips = el('div', 'nd-hero__chips');
    if (n.phone) chips.appendChild(chip('phone', n.phone));
    chips.appendChild(chip('calendar', t('nurseries.col.date') + ': ' + formatDate(n.created_at)));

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
    const price = (value) => value == null ? null : value + ' ' + t('common.jd');

    addDetail('nurseries.col.name', n.name, 'building');
    addDetail('nurseries.col.status', statusBadge(n.status));
    addDetail('nurseries.col.owner', n.owner?.name, 'user');
    addDetail('nurseries.email', n.owner?.email, 'mail');
    addDetail('nurseries.col.phone', n.phone, 'phone');
    addDetail('nurseries.col.region', [n.region, n.area?.name].filter(Boolean).join(' - ') || null, 'pin');
    addDetail('nurseries.address', n.address, 'pin');
    addDetail('nurseries.hours', n.start_time.slice(0, 5) + ' - ' + n.end_time.slice(0, 5), 'clock');
    addDetail('nurseries.dailyPrice', price(n.daily_price), 'coins');
    addDetail('nurseries.monthlyPrice', price(n.monthly_price), 'wallet');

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

    await openModal();
    flash(action === 'approve' ? 'nurseries.renewalApproved' : 'nurseries.renewalRejected');
}

// reads the nursery again; used on arrival and after every change
async function openModal(focusReason = false) {
    hidePageError();

    const {
        ok,
        data
    } = await apiFetch('/admin/nurseries/' + nurseryId);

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
    document.getElementById('ndPage').hidden = false;

    if (focusReason && !reviewArea.hidden) reasonInput.focus();
}

function showModalError(key) {
    modalErrorKey = key;
    modalError.textContent = t(key);
    modalError.hidden = false;
    modalError.scrollIntoView({ block: 'nearest' });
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

    await openModal();
    flash(action === 'approve' ? 'flash.nurseryApproved' : 'flash.nurseryRejected');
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

    await openModal();
    flash(action === 'suspend' ? 'flash.nurserySuspended' : 'flash.nurseryActivated');
}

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

approveBtn.addEventListener('click', () => review('approve'));
rejectBtn.addEventListener('click', () => review('reject'));
renewalApproveBtn.addEventListener('click', () => reviewRenewal('approve'));
renewalRejectBtn.addEventListener('click', () => reviewRenewal('reject'));
suspendBtn.addEventListener('click', () => changeStatus('suspend'));
activateBtn.addEventListener('click', () => changeStatus('activate'));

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
    await openModal();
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
    await openModal();
});

document.addEventListener('langchange', () => {
    if (selected) renderDetails();
    if (modalErrorKey) modalError.textContent = t(modalErrorKey);
    if (pageErrorKey) pageError.textContent = t(pageErrorKey);
});

// the reject button on a card of the list leads straight to the reason
openModal(new URLSearchParams(location.search).has('reject'));
</script>
@endpush
