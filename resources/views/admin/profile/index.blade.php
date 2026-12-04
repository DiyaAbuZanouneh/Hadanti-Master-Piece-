@extends('admin.layouts.app')

@section('title_key', 'profile.title')

@section('content')
<div class="card">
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
@endsection

@push('scripts')
<script>
const form = document.getElementById('form');
const nameInput = document.getElementById('nameInput');
const emailInput = document.getElementById('emailInput');
const phoneInput = document.getElementById('phoneInput');
const photoInput = document.getElementById('photoInput');
const saveBtn = document.getElementById('saveBtn');
const pageError = document.getElementById('pageError');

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

async function load() {
    const {
        ok,
        data
    } = await apiFetch('/admin/profile');

    if (!ok) {
        showError('common.error');
        return;
    }

    nameInput.value = data.name;
    emailInput.value = data.email;
    phoneInput.value = data.phone ?? '';
    saveBtn.disabled = false;
}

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
    showAdmin(data.user);
    alert(t('profile.saved'));
});

document.addEventListener('langchange', () => {
    if (pageErrorKey) pageError.textContent = t(pageErrorKey);
});

load();
</script>
@endpush