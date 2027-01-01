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


<div class="card card--section" id="infoCard" hidden>
    <h2 class="chart__title" data-i18n="owner.info.title"></h2>

    <form id="infoForm">
        <div class="form-group">
            <label for="infoName" data-i18n="owner.field.name"></label>
            <input type="text" id="infoName" class="input" maxlength="150" required>
        </div>

        <div class="form-group">
            <label for="infoRegion" data-i18n="owner.field.region"></label>
            <input type="text" id="infoRegion" class="input" value="عمّان" readonly>
        </div>

        <div class="form-group">
            <label for="infoArea" data-i18n="field.area"></label>
            <select id="infoArea" class="input" required></select>
        </div>

        <div class="form-group">
            <label for="infoAddress" data-i18n="owner.field.address"></label>
            <input type="text" id="infoAddress" class="input" maxlength="255">
        </div>

        <div class="form-group">
            <label for="infoPhone" data-i18n="owner.field.phone"></label>
            <input type="text" id="infoPhone" class="input" dir="ltr" maxlength="20">
        </div>

        <div class="alert" id="infoError" hidden></div>

        <div class="modal__actions">
            <button type="submit" id="infoBtn" class="btn" data-i18n="common.save"></button>
        </div>
    </form>
</div>

<div class="card card--section" id="renewalCard" hidden>
    <h2 class="chart__title" data-i18n="owner.renewal.title"></h2>
    <p class="muted" id="renewalCurrent"></p>
    <div class="alert" id="renewalNote" hidden></div>

    <form id="renewalForm">
        <div class="form-group">
            <label for="renewalNumber" data-i18n="nurseries.licenseNumber"></label>
            <input type="text" id="renewalNumber" class="input" maxlength="100" required>
        </div>

        <div class="form-group">
            <label for="renewalExpiry" data-i18n="nurseries.licenseExpiry"></label>
            <input type="date" id="renewalExpiry" class="input" required>
        </div>

        <div class="form-group">
            <label for="renewalFile" data-i18n="nurseries.licenseFile"></label>
            <input type="file" id="renewalFile" class="input" accept=".pdf,image/jpeg,image/png,image/webp" required>
            <small class="cell-sub" data-i18n="owner.fileHint"></small>
        </div>

        <div class="alert" id="renewalError" hidden></div>

        <div class="modal__actions">
            <button type="submit" id="renewalBtn" class="btn" data-i18n="owner.renewal.send"></button>
        </div>
    </form>
</div>

<div class="card card--section" id="profileCard" hidden>
    <h2 class="chart__title" data-i18n="owner.profile.title"></h2>
    <p class="muted" data-i18n="owner.profile.hint"></p>

    <form id="profileForm">
        <div class="form-group">
            <label for="logoInput" data-i18n="nurseries.logo"></label>
            <div class="nursery-cell">
                <img id="logoPreview" class="nursery-logo" alt="" hidden>
                <span id="logoEmpty" class="muted" data-i18n="owner.profile.noLogo"></span>
            </div>
            <input type="file" id="logoInput" class="input" accept="image/jpeg,image/png,image/webp">
            <small class="cell-sub" data-i18n="owner.profile.imageHint"></small>
        </div>

        <div class="form-group">
            <label for="descriptionInput" data-i18n="nurseries.description"></label>
            <textarea id="descriptionInput" class="input" rows="5" maxlength="1000"></textarea>
            <small class="cell-sub" id="descriptionCount"></small>
        </div>

        <div class="alert" id="profileError" hidden></div>

        <div class="modal__actions">
            <button type="submit" id="profileBtn" class="btn" data-i18n="common.save"></button>
        </div>
    </form>

    <h3 class="chart__title" data-i18n="nurseries.images"></h3>
    <small class="cell-sub" id="galleryCount"></small>
    <div class="gallery" id="galleryBox"></div>
    <p class="muted" id="galleryEmpty" data-i18n="owner.profile.noImages" hidden></p>

    <div class="form-group">
        <input type="file" id="galleryInput" class="input" multiple accept="image/jpeg,image/png,image/webp">
        <small class="cell-sub" data-i18n="owner.profile.imageHint"></small>
    </div>

    <div class="alert" id="galleryError" hidden></div>

    <div class="modal__actions">
        <button type="button" id="galleryBtn" class="btn" data-i18n="owner.profile.addImages"></button>
    </div>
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

    <ol class="stepper" id="stepper">
        <li data-i18n="step.info"></li>
        <li data-i18n="step.hours"></li>
        <li data-i18n="step.license"></li>
    </ol>

    <form id="form">
        <fieldset class="step">
        <div class="form-group">
            <label for="name" data-i18n="owner.field.name"></label>
            <input type="text" id="name" class="input" maxlength="150" required>
        </div>

        <div class="form-group">
            <label for="region" data-i18n="owner.field.region"></label>
            <input type="text" id="region" class="input" value="عمّان" readonly>
        </div>

        <div class="form-group">
            <label for="area" data-i18n="field.area"></label>
            <select id="area" class="input" required></select>
        </div>

        <div class="form-group">
            <label for="address" data-i18n="owner.field.address"></label>
            <input type="text" id="address" class="input" maxlength="255">
        </div>

        <div class="form-group">
            <label for="phone" data-i18n="owner.field.phone"></label>
            <input type="text" id="phone" class="input" dir="ltr" maxlength="20">
        </div>

        </fieldset>
        <fieldset class="step" hidden>
        <div class="form-group">
            <label for="startTime" data-i18n="owner.field.start"></label>
            <input type="time" id="startTime" class="input" value="07:00" required>
        </div>

        <div class="form-group">
            <label for="endTime" data-i18n="owner.field.end"></label>
            <input type="time" id="endTime" class="input" value="14:00" required>
        </div>

        </fieldset>
        <fieldset class="step" hidden>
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

        </fieldset>

        <div class="modal__actions">
            <button type="button" id="stepBack" class="btn btn--ghost" data-i18n="step.back" hidden></button>
            <button type="button" id="stepNext" class="btn" data-i18n="step.next"></button>
            <button type="submit" id="saveBtn" class="btn" hidden disabled></button>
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
let areas = [];

// both forms pick the area from the admin's list
function fillAreas() {
    ['area', 'infoArea'].forEach((id) => {
        const select = document.getElementById(id);
        const chosen = select.value || String(nursery?.area_id ?? '');
        select.replaceChildren(
            new Option(t('field.chooseArea'), ''),
            ...areas.map((a) => new Option(getLang() === 'en' && a.name_en ? a.name_en : a.name, a.id))
        );
        select.value = chosen;
    });
}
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
    const area = areas.find((a) => a.id === nursery.area_id);
    addDetail(details, 'field.area', area && (getLang() === 'en' && area.name_en ? area.name_en : area.name));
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
    document.getElementById('profileCard').hidden = !nursery;
    // A rejected application is corrected through the resubmit form instead
    document.getElementById('infoCard').hidden = !nursery || resubmit;
    document.getElementById('renewalCard').hidden = !['approved', 'suspended'].includes(nursery?.status);
    renderGallery();
    renderRenewal();
}

function fillForm() {
    document.getElementById('licenseExpiry').min = new Date().toLocaleDateString('en-CA');

    if (!nursery) return;

    document.getElementById('name').value = nursery.name ?? '';
    document.getElementById('region').value = 'عمّان';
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
    areas = data.areas;
    fillAreas();
    fillForm();
    render();
    fillSchedule();
    fillLocation();
    fillProfile();
    fillInfo();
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

// the registration form is filled in three steps
const steps = [...form.querySelectorAll('.step')];
const stepBack = document.getElementById('stepBack');
const stepNext = document.getElementById('stepNext');
let step = 0;

function showStep(index) {
    step = index;
    const last = step === steps.length - 1;
    steps.forEach((fields, i) => { fields.hidden = i !== step; });
    document.querySelectorAll('#stepper li').forEach((li, i) => {
        li.classList.toggle('is-done', i < step);
        if (i === step) li.setAttribute('aria-current', 'step');
        else li.removeAttribute('aria-current');
    });
    stepBack.hidden = step === 0;
    stepNext.hidden = last;
    saveBtn.hidden = !last;
    saveBtn.disabled = !last;
}

// only the fields that are on screen are checked before moving on
function nextStep() {
    if ([...steps[step].querySelectorAll('input')].every((input) => input.reportValidity())) showStep(step + 1);
}

stepNext.addEventListener('click', nextStep);
stepBack.addEventListener('click', () => showStep(step - 1));
form.addEventListener('keydown', (e) => {
    if (e.key === 'Enter' && e.target.tagName === 'INPUT' && step < steps.length - 1) {
        e.preventDefault();
        nextStep();
    }
});
showStep(0);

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
    body.append('area_id', document.getElementById('area').value);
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

// Logo, description and gallery
const MAX_IMAGE_BYTES = 2 * 1024 * 1024;
const MAX_IMAGES = 8;
const MAX_DESCRIPTION = 1000;
const IMAGE_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

const profileForm = document.getElementById('profileForm');
const logoInput = document.getElementById('logoInput');
const logoPreview = document.getElementById('logoPreview');
const logoEmpty = document.getElementById('logoEmpty');
const descriptionInput = document.getElementById('descriptionInput');
const descriptionCount = document.getElementById('descriptionCount');
const profileBtn = document.getElementById('profileBtn');
const profileError = document.getElementById('profileError');
const galleryBox = document.getElementById('galleryBox');
const galleryInput = document.getElementById('galleryInput');
const galleryBtn = document.getElementById('galleryBtn');
const galleryError = document.getElementById('galleryError');

// error box => translation key, so a language switch can redraw it
const mediaErrors = new Map();

function showMediaError(box, key) {
    mediaErrors.set(box, key);
    box.textContent = t(key);
    box.hidden = false;
}

function hideMediaError(box) {
    mediaErrors.delete(box);
    box.hidden = true;
}

function badImage(file) {
    return file.size > MAX_IMAGE_BYTES || !IMAGE_TYPES.includes(file.type);
}

function updateDescriptionCount() {
    descriptionCount.textContent = `${descriptionInput.value.length} / ${MAX_DESCRIPTION}`;
}

function renderLogo(url) {
    logoPreview.hidden = !url;
    logoEmpty.hidden = Boolean(url);
    if (url) logoPreview.src = url;
}

function renderGallery() {
    const images = nursery?.images ?? [];

    document.getElementById('galleryEmpty').hidden = images.length > 0;
    document.getElementById('galleryCount').textContent = t('owner.profile.imageCount')
        .replace('{count}', images.length)
        .replace('{max}', MAX_IMAGES);
    galleryBtn.disabled = images.length >= MAX_IMAGES;

    galleryBox.replaceChildren(...images.map((image) => {
        const link = el('a');
        link.href = photoUrl(image.url);
        link.target = '_blank';
        link.rel = 'noopener';

        const img = el('img');
        img.src = link.href;
        img.alt = '';
        img.loading = 'lazy';
        link.appendChild(img);

        const remove = el('button', 'btn btn--ghost gallery__remove', '✕');
        remove.type = 'button';
        remove.setAttribute('aria-label', t('owner.profile.removeImage'));
        remove.addEventListener('click', () => removeImage(image.id));

        const item = el('div', 'gallery__item');
        item.append(link, remove);
        return item;
    }));
}

function fillProfile() {
    if (!nursery) return;

    descriptionInput.value = nursery.description ?? '';
    logoInput.value = '';
    renderLogo(photoUrl(nursery.logo));
    updateDescriptionCount();
    renderGallery();
}

function mediaErrorKey(status, data) {
    if (status === 429) return 'login.error.tooMany';
    if (status === 422 && data.errors?.images) return 'owner.profile.tooMany';
    if (status === 422) return 'owner.profile.invalid';

    return 'common.error';
}

descriptionInput.addEventListener('input', updateDescriptionCount);

profileForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    hideMediaError(profileError);

    const logo = logoInput.files[0];

    if (logo && badImage(logo)) {
        showMediaError(profileError, 'owner.profile.badImage');
        return;
    }

    const payload = new FormData();
    payload.append('description', descriptionInput.value.trim());
    if (logo) payload.append('logo', logo);

    profileBtn.disabled = true;

    const {
        ok,
        status,
        data
    } = await apiFetch('/owner/nursery/profile', {
        method: 'POST',
        body: payload,
    });

    profileBtn.disabled = false;

    if (!ok) {
        showMediaError(profileError, mediaErrorKey(status, data));
        return;
    }

    nursery = data.nursery;
    fillProfile();
    flash('owner.profile.saved');
});

galleryBtn.addEventListener('click', async () => {
    hideMediaError(galleryError);

    const files = [...galleryInput.files];

    if (!files.length) return;

    if (files.some(badImage)) {
        showMediaError(galleryError, 'owner.profile.badImage');
        return;
    }

    if ((nursery.images?.length ?? 0) + files.length > MAX_IMAGES) {
        showMediaError(galleryError, 'owner.profile.tooMany');
        return;
    }

    const payload = new FormData();
    files.forEach((file) => payload.append('images[]', file));

    galleryBtn.disabled = true;

    const {
        ok,
        status,
        data
    } = await apiFetch('/owner/nursery/images', {
        method: 'POST',
        body: payload,
    });

    if (!ok) {
        galleryBtn.disabled = false;
        showMediaError(galleryError, mediaErrorKey(status, data));
        return;
    }

    nursery = data.nursery;
    galleryInput.value = '';
    renderGallery();
    flash('owner.profile.imagesAdded');
});

async function removeImage(id) {
    if (!await confirmAction('owner.profile.removeConfirm', true)) return;

    hideMediaError(galleryError);

    const {
        ok,
        data
    } = await apiFetch(`/owner/nursery/images/${id}`, {
        method: 'DELETE',
    });

    if (!ok) {
        showMediaError(galleryError, 'common.error');
        return;
    }

    nursery = data.nursery;
    renderGallery();
    flash('owner.profile.imageRemoved');
}

document.addEventListener('langchange', () => {
    fillAreas();
    mediaErrors.forEach((key, box) => {
        box.textContent = t(key);
    });
    renderGallery();
});

// Name, address and phone
const infoForm = document.getElementById('infoForm');
const infoBtn = document.getElementById('infoBtn');
const infoError = document.getElementById('infoError');

function fillInfo() {
    if (!nursery) return;

    document.getElementById('infoName').value = nursery.name ?? '';
    document.getElementById('infoRegion').value = 'عمّان';
    document.getElementById('infoAddress').value = nursery.address ?? '';
    document.getElementById('infoPhone').value = nursery.phone ?? '';
}

infoForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    hideMediaError(infoError);
    infoBtn.disabled = true;

    const {
        ok,
        status,
        data
    } = await apiFetch('/owner/nursery/info', {
        method: 'PUT',
        body: JSON.stringify({
            name: document.getElementById('infoName').value.trim(),
            region: document.getElementById('infoRegion').value.trim(),
            area_id: Number(document.getElementById('infoArea').value),
            address: document.getElementById('infoAddress').value.trim() || null,
            phone: document.getElementById('infoPhone').value.trim() || null,
        }),
    });

    infoBtn.disabled = false;

    if (!ok) {
        if (status === 429) showMediaError(infoError, 'login.error.tooMany');
        else if (status === 422) showMediaError(infoError, data.errors?.phone ? 'owner.error.phone' : 'owner.error.validation');
        else showMediaError(infoError, 'common.error');
        return;
    }

    nursery = data.nursery;
    render();
    flash('owner.info.saved');
});

// License renewal: a new license waits for the admin before it counts
const renewalForm = document.getElementById('renewalForm');
const renewalBtn = document.getElementById('renewalBtn');
const renewalError = document.getElementById('renewalError');
const renewalFile = document.getElementById('renewalFile');

function renderRenewal() {
    if (!nursery) return;

    const expiry = nursery.license_expiry ? formatDate(nursery.license_expiry) : '-';
    document.getElementById('renewalCurrent').textContent = t('owner.renewal.current')
        .replace('{number}', nursery.license_number ?? '-')
        .replace('{date}', expiry);

    const renewal = nursery.license_renewal;
    const note = document.getElementById('renewalNote');
    const noteKey = {
        pending: 'owner.renewal.pending',
        rejected: 'owner.renewal.rejected',
    }[renewal?.status];

    note.hidden = !noteKey;
    if (noteKey) {
        note.textContent = [t(noteKey), renewal.status === 'rejected' ? renewal.reject_reason : null]
            .filter(Boolean).join(': ');
    }

    // One request waits at a time
    renewalForm.hidden = renewal?.status === 'pending';
    document.getElementById('renewalExpiry').min = new Date(Date.now() + 86400000).toLocaleDateString('en-CA');
}

renewalForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    hideMediaError(renewalError);

    const file = renewalFile.files[0];

    if (!file || file.size > MAX_FILE_BYTES || !FILE_TYPES.includes(file.type)) {
        showMediaError(renewalError, 'owner.error.file');
        return;
    }

    const payload = new FormData();
    payload.append('license_number', document.getElementById('renewalNumber').value.trim());
    payload.append('license_expiry', document.getElementById('renewalExpiry').value);
    payload.append('license_file', file);

    renewalBtn.disabled = true;

    const {
        ok,
        status,
        data
    } = await apiFetch('/owner/nursery/license-renewal', {
        method: 'POST',
        body: payload,
    });

    renewalBtn.disabled = false;

    if (!ok) {
        const codeKeys = {
            renewal_pending: 'owner.renewal.alreadyPending',
            not_renewable: 'owner.error.conflict',
        };
        let key = codeKeys[data.code] ?? 'common.error';
        if (status === 429) key = 'login.error.tooMany';
        else if (status === 422) key = data.errors?.license_number ? 'owner.error.licenseTaken' : 'owner.error.licenseExpiry';
        showMediaError(renewalError, key);
        return;
    }

    renewalForm.reset();
    nursery = data.nursery;
    render();
    flash('owner.renewal.sent');
});

document.addEventListener('langchange', () => {
    renderRenewal();
});

loadNursery();
</script>
@endpush