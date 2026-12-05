@extends('admin.layouts.app')

@section('title_key', 'profile.title')

@section('content')
<div class="profile-grid">
    <div class="card profile-card">
        <span class="avatar profile-avatar" id="preview">👤</span>
        <h2 class="profile-name" id="summaryName">-</h2>
        <div class="muted" id="summaryEmail"></div>
        <span class="badge badge--role-admin" data-i18n="role.admin"></span>
        <small class="cell-sub" id="summarySince"></small>

        <div class="profile-security">
            <strong data-i18n="profile.security"></strong>
            <small class="cell-sub" data-i18n="profile.securityHint"></small>
            <a class="btn btn--ghost btn--link" href="/admin/forgot-password" data-i18n="profile.changePassword"></a>
        </div>
    </div>

    <div class="card">
        <h2 class="chart__title" data-i18n="profile.formTitle"></h2>

        <form id="form">
            <div class="form-group">
                <label for="nameInput" data-i18n="profile.name"></label>
                <input type="text" id="nameInput" class="input" maxlength="150" required>
            </div>

            <div class="form-group">
                <label for="emailInput" data-i18n="profile.email"></label>
                <input type="email" id="emailInput" class="input" maxlength="190" required>
            </div>

            <div class="form-group">
                <label for="phoneInput" data-i18n="profile.phone"></label>
                <input type="text" id="phoneInput" class="input" maxlength="20">
            </div>

            <div class="form-group">
                <label for="photoInput" data-i18n="profile.photo"></label>
                <input type="file" id="photoInput" class="input" accept="image/jpeg,image/png,image/webp">
            </div>

            <div class="alert" id="pageError" hidden></div>

            <div class="modal__actions">
                <button type="submit" id="saveBtn" class="btn" data-i18n="common.save" disabled></button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
const MAX_PHOTO_BYTES = 2 * 1024 * 1024;

const form = document.getElementById('form');
const nameInput = document.getElementById('nameInput');
const emailInput = document.getElementById('emailInput');
const phoneInput = document.getElementById('phoneInput');
const photoInput = document.getElementById('photoInput');
const saveBtn = document.getElementById('saveBtn');
const pageError = document.getElementById('pageError');
const preview = document.getElementById('preview');
const summaryName = document.getElementById('summaryName');
const summaryEmail = document.getElementById('summaryEmail');
const summarySince = document.getElementById('summarySince');

let profile = null;
let previewUrl = null;
let pageErrorKey = null;

function showError(key) {
    pageErrorKey = key;
    pageError.textContent = t(key);
    pageError.hidden = false;
}

function hideError() {
    pageErrorKey = null;
    pageError.hidden = true;
}

function setPreview(url) {
    preview.textContent = url ? '' : (profile?.name.trim().charAt(0).toUpperCase() ?? '👤');
    preview.style.backgroundImage = url ? `url("${url}")` : '';
}

function savedPhotoUrl() {
    return profile?.photo ? `/storage/${encodeURI(profile.photo)}` : null;
}

function clearPreviewUrl() {
    if (previewUrl) URL.revokeObjectURL(previewUrl);
    previewUrl = null;
}

function renderSince() {
    if (!profile?.created_at) return;

    summarySince.textContent = t('profile.since')
        .replace('{date}', new Date(profile.created_at).toLocaleDateString(getLang()));
}

function renderSummary() {
    summaryName.textContent = profile.name;
    summaryEmail.textContent = profile.email;
    setPreview(previewUrl ?? savedPhotoUrl());
    renderSince();
}

async function load() {
    const {
        ok,
        data
    } = await apiFetch('/admin/profile');

    if (!ok) {
        showError('common.error');
        return;
    }

    profile = data;
    nameInput.value = data.name;
    emailInput.value = data.email;
    phoneInput.value = data.phone ?? '';
    saveBtn.disabled = false;
    renderSummary();
}

photoInput.addEventListener('change', () => {
    hideError();
    clearPreviewUrl();

    const file = photoInput.files[0];

    if (file && file.size > MAX_PHOTO_BYTES) {
        photoInput.value = '';
        showError('profile.tooLarge');
    } else if (file) {
        previewUrl = URL.createObjectURL(file);
    }

    setPreview(previewUrl ?? savedPhotoUrl());
});

form.addEventListener('submit', async (e) => {
    e.preventDefault();
    hideError();
    saveBtn.disabled = true;

    const body = new FormData();
    body.append('name', nameInput.value.trim());
    body.append('email', emailInput.value.trim());
    body.append('phone', phoneInput.value.trim());
    if (photoInput.files[0]) body.append('photo', photoInput.files[0]);

    const {
        ok,
        status,
        data
    } = await apiFetch('/admin/profile', {
        method: 'POST',
        body,
    });

    saveBtn.disabled = false;

    if (!ok) {
        showError(status === 422 ? 'profile.invalid' : 'common.error');
        return;
    }

    photoInput.value = '';
    clearPreviewUrl();
    profile = data.user;
    renderSummary();
    showAdmin(data.user);
    alert(t('profile.saved'));
});

document.addEventListener('langchange', () => {
    renderSince();
    if (pageErrorKey) pageError.textContent = t(pageErrorKey);
});

load();
</script>
@endpush