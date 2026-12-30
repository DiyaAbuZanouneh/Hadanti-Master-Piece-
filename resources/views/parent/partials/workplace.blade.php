{{-- Where the parent works; the "My workplace" tab of the profile --}}
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css"
    integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="anonymous">

<div class="alert" id="pageError" hidden></div>

<div class="card">
    <form id="form">
        <div class="form-group">
            <label for="region" data-i18n="parent.workplace.region"></label>
            <input type="text" id="region" class="input" maxlength="100" required>
        </div>

        <div class="form-group">
            <label for="address" data-i18n="parent.workplace.address"></label>
            <input type="text" id="address" class="input" maxlength="255">
        </div>

        <div class="form-group">
            <label data-i18n="parent.workplace.map"></label>
            <small class="cell-sub" data-i18n="parent.workplace.mapHint"></small>
            <div id="map" dir="ltr" style="height: 320px; position: relative; z-index: 0;"></div>
        </div>

        <div class="modal__actions">
            <button type="submit" id="saveBtn" class="btn" data-i18n="common.save"></button>
        </div>
    </form>
</div>
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js"
    integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin="anonymous"></script>
<script>
(function () {
const AMMAN = [31.9539, 35.9106];

const pageError = document.getElementById('pageError');
const form = document.getElementById('form');
const saveBtn = document.getElementById('saveBtn');
const regionInput = document.getElementById('region');
const addressInput = document.getElementById('address');

const map = L.map('map').setView(AMMAN, 12);
L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '&copy; OpenStreetMap',
}).addTo(map);

let marker = null;
let point = null;
let pageErrorKey = null;

function showPageError(key) {
    pageErrorKey = key;
    pageError.textContent = t(key);
    pageError.hidden = false;
    pageError.scrollIntoView({
        block: 'nearest'
    });
}

function hidePageError() {
    pageErrorKey = null;
    pageError.hidden = true;
}

function setPoint(lat, lng) {
    point = {
        lat,
        lng
    };
    marker?.remove();
    marker = L.marker([lat, lng]).addTo(map);
}

map.on('click', (e) => {
    const {
        lat,
        lng
    } = e.latlng.wrap();
    setPoint(Number(lat.toFixed(7)), Number(lng.toFixed(7)));
});

async function load() {
    const {
        ok,
        data
    } = await apiFetch('/parent/workplace');

    if (!ok) {
        showPageError('common.error');
        return;
    }

    const saved = data.workplace;
    document.dispatchEvent(new CustomEvent('workplace', { detail: saved }));
    regionInput.value = saved.work_region ?? '';
    addressInput.value = saved.work_address ?? '';

    if (saved.work_lat && saved.work_lng) {
        setPoint(Number(saved.work_lat), Number(saved.work_lng));
        map.setView([point.lat, point.lng], 15);
    }
}

form.addEventListener('submit', async (e) => {
    e.preventDefault();
    hidePageError();
    saveBtn.disabled = true;

    const {
        ok,
        status
    } = await apiFetch('/parent/workplace', {
        method: 'PUT',
        body: JSON.stringify({
            work_region: regionInput.value.trim(),
            work_address: addressInput.value.trim() || null,
            work_lat: point?.lat ?? null,
            work_lng: point?.lng ?? null,
        }),
    });

    saveBtn.disabled = false;

    if (!ok) {
        showPageError(status === 422 ? 'owner.error.validation' : 'common.error');
        return;
    }

    document.dispatchEvent(new CustomEvent('workplace', {
        detail: { work_region: regionInput.value.trim(), work_lat: point?.lat ?? null },
    }));
    flash('parent.flash.workplaceSaved');
});

document.addEventListener('langchange', () => {
    if (pageErrorKey) pageError.textContent = t(pageErrorKey);
});

// A map built inside a hidden tab has no size until the tab opens
document.addEventListener('tabshow', (e) => {
    if (e.detail !== 'workplace') return;
    map.invalidateSize();
    if (point) map.setView([point.lat, point.lng], 15);
});

load();
})();
</script>
@endpush
