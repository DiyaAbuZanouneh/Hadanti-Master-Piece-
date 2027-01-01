@extends('admin.layouts.app')

@section('title_key', 'profile.title')

@section('content')
<div class="profile-grid profile-v2">
    <div class="card profile-card">
        <span class="avatar profile-avatar" id="preview">👤</span>
        <h2 class="profile-name" id="summaryName">-</h2>
        <span class="badge badge--role-admin" data-i18n="role.admin"></span>
        <div class="muted" id="summaryEmail"></div>
        <small class="cell-sub" id="summarySince"></small>

        <div class="profile-security">
            <strong data-i18n="profile.securityTitle"></strong>
            <a class="btn btn--ghost btn--link pf-lock" href="/forgot-password?from=admin" data-i18n="profile.changePassword"></a>
        </div>
    </div>

    <div class="card pf-card">
        <div class="pf-head">
            <span class="pf-head__icon" aria-hidden="true"></span>
            <div>
                <h2 data-i18n="profile.editTitle"></h2>
                <p class="muted" data-i18n="profile.editHint"></p>
            </div>
        </div>

        <form id="form">
            <div class="form-group">
                <label for="nameInput" data-i18n="profile.fullName"></label>
                <div class="pf-field pf-field--user pf-field--edit">
                    <input id="nameInput" class="input" type="text" maxlength="150" required>
                </div>
            </div>

            <div class="form-group">
                <label for="emailInput" data-i18n="profile.email"></label>
                <div class="pf-field pf-field--mail">
                    <input id="emailInput" class="input" type="email" maxlength="190" required>
                </div>
            </div>

            <div class="form-group" id="currentGroup" hidden>
                <label for="currentPassword" data-i18n="profile.currentPassword"></label>
                <input type="password" id="currentPassword" class="input" autocomplete="current-password">
            </div>

            <div class="form-group">
                <label for="phoneInput" data-i18n="profile.phoneNumber"></label>
                <div class="pf-field pf-field--phone">
                    <input id="phoneInput" class="input" type="text" maxlength="20" required>
                </div>
            </div>

            <div class="form-group">
                <label for="photoInput" data-i18n="profile.photoTitle"></label>
                <label class="pf-drop" for="photoInput">
                    <span class="pf-drop__icon" aria-hidden="true"></span>
                    <span class="pf-drop__text">
                        <bdi id="fileName"></bdi>
                    </span>
                    <span class="pf-drop__btn" data-i18n="profile.chooseFile"></span>
                    <input type="file" id="photoInput" class="pf-drop__input" accept="image/jpeg,image/png,image/webp">
                </label>
            </div>

            <div class="alert" id="pageError" hidden></div>

            <div class="modal__actions">
                <button type="submit" id="saveBtn" class="btn pf-save" data-i18n="common.save" disabled></button>
                <button type="button" id="cancelBtn" class="btn btn--ghost" data-i18n="common.cancel"></button>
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
const currentGroup = document.getElementById('currentGroup');
const currentPassword = document.getElementById('currentPassword');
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
    return photoUrl(profile?.photo);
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

function emailChanged() {
    return profile !== null && emailInput.value.trim() !== profile.email;
}

function toggleCurrentPassword() {
    const changed = emailChanged();

    currentGroup.hidden = !changed;
    currentPassword.required = changed;
    if (!changed) currentPassword.value = '';
}

emailInput.addEventListener('input', toggleCurrentPassword);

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
    showFileName();
});

form.addEventListener('submit', async (e) => {
    e.preventDefault();
    hideError();
    saveBtn.disabled = true;

    const body = new FormData();
    body.append('name', nameInput.value.trim());
    body.append('email', emailInput.value.trim());
    body.append('phone', phoneInput.value.trim());

    if (emailChanged()) {
        body.append('current_password', currentPassword.value);
    }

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
        if (status === 429) showError('login.error.tooMany');
        else if (status === 422 && data.errors?.current_password) showError('profile.wrongPassword');
        else if (status === 422) showError(data.errors?.phone ? 'users.phoneInvalid' : 'profile.invalid');
        else showError('common.error');
        return;
    }

    photoInput.value = '';
    showFileName();
    clearPreviewUrl();
    profile = data.user;
    toggleCurrentPassword();
    renderSummary();
    showAdmin(data.user);
    flash('profile.saved');
});

function showFileName() {
    document.getElementById('fileName').textContent = photoInput.files[0]?.name ?? t('profile.noFile');
}

// back to what is saved
document.getElementById('cancelBtn').addEventListener('click', () => {
    if (!profile) return;

    hideError();
    clearPreviewUrl();
    photoInput.value = '';
    nameInput.value = profile.name;
    emailInput.value = profile.email;
    phoneInput.value = profile.phone ?? '';
    toggleCurrentPassword();
    setPreview(savedPhotoUrl());
    showFileName();
});

showFileName();

document.addEventListener('langchange', () => {
    showFileName();
    renderSince();
    if (pageErrorKey) pageError.textContent = t(pageErrorKey);
});


load();
</script>
@endpush