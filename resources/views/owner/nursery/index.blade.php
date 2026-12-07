@extends('owner.layouts.app')

@section('title_key', 'owner.nav.nursery')

@section('content')
<div class="alert" id="pageError" hidden></div>

<div class="card card--section" id="statusCard" hidden>
    <h2 class="chart__title" id="statusTitle"></h2>
    <div id="statusBadge"></div>
    <p id="statusText"></p>
    <div class="alert" id="rejectBox" hidden></div>
    <dl class="details" id="details"></dl>
</div>

<div class="card" id="formCard" hidden>
    <h2 class="chart__title" id="formTitle"></h2>
    <p class="muted" id="formHint"></p>

    <form id="form">
        <div class="form-group">
            <label for="name" data-i18n="owner.field.name"></label>
            <input type="text" id="name" class="input" maxlength="150" required>
        </div>

        <div class="form-group">
            <label for="region" data-i18n="owner.field.region"></label>
            <input type="text" id="region" class="input" maxlength="100" required>
        </div>

        <div class="form-group">
            <label for="address" data-i18n="owner.field.address"></label>
            <input type="text" id="address" class="input" maxlength="255">
        </div>

        <div class="form-group">
            <label for="phone" data-i18n="owner.field.phone"></label>
            <input type="text" id="phone" class="input" dir="ltr" maxlength="20">
        </div>

        <div class="form-group">
            <label for="startTime" data-i18n="owner.field.start"></label>
            <input type="time" id="startTime" class="input" value="07:00" required>
        </div>

        <div class="form-group">
            <label for="endTime" data-i18n="owner.field.end"></label>
            <input type="time" id="endTime" class="input" value="14:00" required>
        </div>

        <div class="form-group">
            <label for="licenseNumber" data-i18n="nurseries.licenseNumber"></label>
            <input type="text" id="licenseNumber" class="input" maxlength="100" required>
        </div>

        <div class="form-group">
            <label for="licenseExpiry" data-i18n="nurseries.licenseExpiry"></label>
            <input type="date" id="licenseExpiry" class="input" required>
        </div>

        <div class="form-group">
            <label for="crNumber" data-i18n="nurseries.crNumber"></label>
            <input type="text" id="crNumber" class="input" maxlength="100" required>
        </div>

        <div class="form-group">
            <label for="licenseFile" data-i18n="nurseries.licenseFile"></label>
            <input type="file" id="licenseFile" class="input" accept=".pdf,image/jpeg,image/png,image/webp">
            <small class="cell-sub" data-i18n="owner.fileHint"></small>
        </div>

        <div class="form-group">
            <label for="crFile" data-i18n="nurseries.crFile"></label>
            <input type="file" id="crFile" class="input" accept=".pdf,image/jpeg,image/png,image/webp">
            <small class="cell-sub" data-i18n="owner.fileHint"></small>
        </div>

        <div class="modal__actions">
            <button type="submit" id="saveBtn" class="btn"></button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
const MAX_FILE_BYTES = 5 * 1024 * 1024;
const FILE_TYPES = ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'];

const pageError = document.getElementById('pageError');
const statusCard = document.getElementById('statusCard');
const formCard = document.getElementById('formCard');
const form = document.getElementById('form');
const saveBtn = document.getElementById('saveBtn');
const licenseFile = document.getElementById('licenseFile');
const crFile = document.getElementById('crFile');

let nursery = null;
let errorKey = null;

function showPageError(key) {
    errorKey = key;
    pageError.textContent = t(key);
    pageError.hidden = false;
}

function hidePageError() {
    errorKey = null;
    pageError.hidden = true;
}

function addDetail(list, labelKey, value) {
    list.append(el('dt', '', t(labelKey)), el('dd', '', value || '-'));
}

function fileState(uploaded) {
    return t(uploaded ? 'owner.fileUploaded' : 'owner.fileMissing');
}

function renderStatus() {
    document.getElementById('statusTitle').textContent = nursery.name;
    document.getElementById('statusBadge').replaceChildren(statusBadge(nursery.status));
    document.getElementById('statusText').textContent = t('owner.status.' + nursery.status);

    const rejectBox = document.getElementById('rejectBox');
    rejectBox.hidden = nursery.status !== 'rejected' || !nursery.reject_reason;
    rejectBox.textContent = `${t('nurseries.rejectReason')}: ${nursery.reject_reason ?? ''}`;

    const details = document.getElementById('details');
    details.replaceChildren();
    addDetail(details, 'owner.field.region', nursery.region);
    addDetail(details, 'nurseries.address', nursery.address);
    addDetail(details, 'owner.field.phone', nursery.phone);
    addDetail(details, 'nurseries.hours', `${nursery.start_time.slice(0, 5)} - ${nursery.end_time.slice(0, 5)}`);
    addDetail(details, 'nurseries.licenseNumber', nursery.license_number);
    addDetail(details, 'nurseries.licenseExpiry', nursery.license_expiry?.slice(0, 10));
    addDetail(details, 'nurseries.crNumber', nursery.cr_number);
    addDetail(details, 'nurseries.licenseFile', fileState(nursery.has_license_file));
    addDetail(details, 'nurseries.crFile', fileState(nursery.has_cr_file));
}

function render() {
    statusCard.hidden = !nursery;
    if (nursery) renderStatus();

    const resubmit = nursery?.status === 'rejected';
    formCard.hidden = !(!nursery || resubmit);

    document.getElementById('formTitle').textContent = t(resubmit ? 'owner.resubmit.title' : 'owner.form.title');
    document.getElementById('formHint').textContent = t(resubmit ? 'owner.resubmit.hint' : 'owner.form.hint');
    saveBtn.textContent = t(resubmit ? 'owner.resubmitBtn' : 'owner.submit');

    // Files are only required the first time
    licenseFile.required = !nursery;
    crFile.required = !nursery;
}

function fillForm() {
    document.getElementById('licenseExpiry').min = new Date().toLocaleDateString('en-CA');

    if (!nursery) return;

    document.getElementById('name').value = nursery.name ?? '';
    document.getElementById('region').value = nursery.region ?? '';
    document.getElementById('address').value = nursery.address ?? '';
    document.getElementById('phone').value = nursery.phone ?? '';
    document.getElementById('startTime').value = nursery.start_time.slice(0, 5);
    document.getElementById('endTime').value = nursery.end_time.slice(0, 5);
    document.getElementById('licenseNumber').value = nursery.license_number ?? '';
    document.getElementById('licenseExpiry').value = nursery.license_expiry?.slice(0, 10) ?? '';
    document.getElementById('crNumber').value = nursery.cr_number ?? '';
}

async function loadNursery() {
    const {
        ok,
        data
    } = await apiFetch('/owner/nursery');

    if (!ok) {
        showPageError('login.error.generic');
        return;
    }

    nursery = data.nursery;
    fillForm();
    render();
}

function errorKeyFor(status, data) {
    if (status === 429) return 'login.error.tooMany';
    if (status === 409) return 'owner.error.conflict';
    if (status !== 422) return 'login.error.generic';

    const errors = data.errors ?? {};
    if (errors.license_number) return 'owner.error.licenseTaken';
    if (errors.license_expiry) return 'owner.error.licenseExpiry';
    if (errors.end_time || errors.start_time) return 'owner.error.hours';
    if (errors.phone) return 'owner.error.phone';
    if (errors.license_file || errors.cr_file) return 'owner.error.file';

    return 'owner.error.validation';
}

function badFile(input) {
    const file = input.files[0];
    return file && (file.size > MAX_FILE_BYTES || !FILE_TYPES.includes(file.type));
}

form.addEventListener('submit', async (e) => {
    e.preventDefault();
    hidePageError();

    if (badFile(licenseFile) || badFile(crFile)) {
        showPageError('owner.error.file');
        return;
    }

    const start = document.getElementById('startTime').value;
    const end = document.getElementById('endTime').value;

    if (end <= start) {
        showPageError('owner.error.hours');
        return;
    }

    const body = new FormData();
    body.append('name', document.getElementById('name').value.trim());
    body.append('region', document.getElementById('region').value.trim());
    body.append('address', document.getElementById('address').value.trim());
    body.append('phone', document.getElementById('phone').value.trim());
    body.append('start_time', start);
    body.append('end_time', end);
    body.append('license_number', document.getElementById('licenseNumber').value.trim());
    body.append('license_expiry', document.getElementById('licenseExpiry').value);
    body.append('cr_number', document.getElementById('crNumber').value.trim());
    if (licenseFile.files[0]) body.append('license_file', licenseFile.files[0]);
    if (crFile.files[0]) body.append('cr_file', crFile.files[0]);

    saveBtn.disabled = true;

    try {
        const {
            ok,
            status,
            data
        } = await apiFetch(nursery ? '/owner/nursery/resubmit' : '/owner/nursery', {
            method: 'POST',
            body,
        });

        if (!ok) {
            showPageError(errorKeyFor(status, data));
            if (status === 409) await loadNursery();
            return;
        }

        licenseFile.value = '';
        crFile.value = '';
        flash('owner.flash.submitted');
        await loadNursery();
    } catch (err) {
        showPageError('login.error.generic');
    } finally {
        saveBtn.disabled = false;
    }
});

document.addEventListener('langchange', () => {
    render();
    if (errorKey) pageError.textContent = t(errorKey);
});

loadNursery();
</script>
@endpush