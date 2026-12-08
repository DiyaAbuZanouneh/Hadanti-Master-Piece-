@extends('owner.layouts.app')

@section('title_key', 'owner.nav.nursery')

@section('content')
<div class="alert" id="pageError" hidden></div>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css"
    integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="anonymous">

<div class="card card--section" id="statusCard" hidden>
    <h2 class="chart__title" id="statusTitle"></h2>
    <div id="statusBadge"></div>
    <p id="statusText"></p>
    <div class="alert" id="rejectBox" hidden></div>
    <dl class="details" id="details"></dl>
</div>


<div class="card card--section" id="scheduleCard" hidden>
    <h2 class="chart__title" data-i18n="owner.schedule.title"></h2>

    <form id="scheduleForm">
        <div class="form-group">
            <label for="periodName" data-i18n="owner.schedule.periodName"></label>
            <input type="text" id="periodName" class="input" maxlength="50">
        </div>

        <div class="form-group">
            <label for="scheduleStart" data-i18n="owner.field.start"></label>
            <input type="time" id="scheduleStart" class="input" required>
        </div>

        <div class="form-group">
            <label for="scheduleEnd" data-i18n="owner.field.end"></label>
            <input type="time" id="scheduleEnd" class="input" required>
        </div>

        <div class="form-group">
            <label for="dailyPrice" data-i18n="owner.schedule.daily"></label>
            <input type="number" id="dailyPrice" class="input" min="0.001" step="0.001" required>
        </div>

        <div class="form-group">
            <label for="monthlyPrice" data-i18n="owner.schedule.monthly"></label>
            <input type="number" id="monthlyPrice" class="input" min="0.001" step="0.001" required>
        </div>

        <div class="alert" id="scheduleError" hidden></div>

        <div class="modal__actions">
            <button type="submit" id="scheduleBtn" class="btn" data-i18n="common.save"></button>
        </div>
    </form>
</div>

<div class="card card--section" id="locationCard" hidden>
    <h2 class="chart__title" data-i18n="owner.location.title"></h2>
    <p class="muted" data-i18n="owner.location.hint"></p>
    <div id="nurseryMap" dir="ltr" style="height: 320px; position: relative; z-index: 0;"></div>

    <div class="alert" id="locationError" hidden></div>

    <div class="modal__actions">
        <button type="button" id="locationBtn" class="btn" data-i18n="common.save"></button>
    </div>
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
<script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js"
    integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin="anonymous"></script>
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
    // A rejected application edits its hours in the resubmit form
    document.getElementById('scheduleCard').hidden = !nursery || resubmit;
    document.getElementById('locationCard').hidden = !nursery;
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
    fillSchedule();
    fillLocation();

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



const scheduleForm = document.getElementById('scheduleForm');
const scheduleError = document.getElementById('scheduleError');
const scheduleBtn = document.getElementById('scheduleBtn');

let scheduleErrorKey = null;

function showScheduleError(key) {
    scheduleErrorKey = key;
    scheduleError.textContent = t(key);
    scheduleError.hidden = false;
}

function fillSchedule() {
    if (!nursery) return;

    document.getElementById('periodName').value = nursery.period_name ?? '';
    document.getElementById('scheduleStart').value = nursery.start_time.slice(0, 5);
    document.getElementById('scheduleEnd').value = nursery.end_time.slice(0, 5);
    document.getElementById('dailyPrice').value = nursery.daily_price ?? '';
    document.getElementById('monthlyPrice').value = nursery.monthly_price ?? '';
}

scheduleForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    scheduleErrorKey = null;
    scheduleError.hidden = true;

    const start = document.getElementById('scheduleStart').value;
    const end = document.getElementById('scheduleEnd').value;

    if (end <= start) {
        showScheduleError('owner.error.hours');
        return;
    }

    scheduleBtn.disabled = true;

    const {
        ok,
        status,
        data
    } = await apiFetch('/owner/nursery/schedule', {
        method: 'PUT',
        body: JSON.stringify({
            period_name: document.getElementById('periodName').value.trim() || null,
            start_time: start,
            end_time: end,
            daily_price: document.getElementById('dailyPrice').value,
            monthly_price: document.getElementById('monthlyPrice').value,
        }),
    });

    scheduleBtn.disabled = false;

    if (!ok) {
        const priceError = data.errors?.daily_price || data.errors?.monthly_price;
        if (status !== 422) showScheduleError('common.error');
        else showScheduleError(priceError ? 'owner.error.price' : 'owner.error.validation');
        return;
    }

    flash('owner.flash.scheduleSaved');
    loadNursery();
});

document.addEventListener('langchange', () => {
    if (scheduleErrorKey) scheduleError.textContent = t(scheduleErrorKey);
});

const AMMAN = [31.9539, 35.9106];
const locationBtn = document.getElementById('locationBtn');
const locationError = document.getElementById('locationError');

let locationMap = null;
let locationMarker = null;
let locationPoint = null;
let locationErrorKey = null;

function showLocationError(key) {
    locationErrorKey = key;
    locationError.textContent = t(key);
    locationError.hidden = false;
}

function setLocation(lat, lng) {
    locationPoint = {
        lat,
        lng
    };
    locationMarker?.remove();
    locationMarker = L.marker([lat, lng]).addTo(locationMap);
}

function createLocationMap() {
    locationMap = L.map('nurseryMap').setView(AMMAN, 12);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap',
    }).addTo(locationMap);

    locationMap.on('click', (e) => {
        const {
            lat,
            lng
        } = e.latlng.wrap();
        setLocation(Number(lat.toFixed(7)), Number(lng.toFixed(7)));
    });
}

// The map is created only after its card is visible, so it gets the right size
function fillLocation() {
    if (!nursery) return;
    if (!locationMap) createLocationMap();

    if (nursery.lat && nursery.lng) {
        setLocation(Number(nursery.lat), Number(nursery.lng));
        locationMap.setView([locationPoint.lat, locationPoint.lng], 15);
    }
}

locationBtn.addEventListener('click', async () => {
    locationErrorKey = null;
    locationError.hidden = true;

    if (!locationPoint) {
        showLocationError('owner.error.location');
        return;
    }

    locationBtn.disabled = true;

    const {
        ok
    } = await apiFetch('/owner/nursery/location', {
        method: 'PUT',
        body: JSON.stringify(locationPoint),
    });

    locationBtn.disabled = false;

    if (!ok) {
        showLocationError('common.error');
        return;
    }

    flash('owner.flash.locationSaved');
});

document.addEventListener('langchange', () => {
    if (locationErrorKey) locationError.textContent = t(locationErrorKey);
});

loadNursery();
</script>
@endpush