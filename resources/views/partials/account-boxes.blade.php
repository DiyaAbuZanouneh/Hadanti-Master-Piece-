{{-- The three boxes above every section of the parent's and the teacher's page: photo, own details, password.
     Ids start with "acc" so they never clash with the section below. --}}
<div class="acc-grid">
    <div class="card acc-box acc-photo">
        <span class="avatar profile-avatar" id="accPreview">👤</span>
        <h2 class="profile-name" id="accSummaryName">-</h2>
        <div class="muted" id="accSummaryEmail"></div>
        <small class="cell-sub" id="accSince"></small>
        <label class="btn btn--ghost acc-photo__pick" for="accPhoto" data-i18n="profile.changePhoto"></label>
        <small class="cell-sub" data-i18n="profile.photo"></small>
        <input type="file" id="accPhoto" class="acc-photo__input" form="accForm" accept="image/jpeg,image/png,image/webp">
    </div>

    <div class="card acc-box">
        <h2 class="chart__title" data-i18n="profile.formTitle"></h2>
        <form id="accForm">
            <div class="form-group">
                <label for="accName" data-i18n="profile.name"></label>
                <input type="text" id="accName" class="input" maxlength="150" required>
            </div>
            <div class="form-group">
                <label for="accEmail" data-i18n="profile.email"></label>
                <input type="email" id="accEmail" class="input" disabled>
                <small class="cell-sub" data-i18n="profile.emailFixed"></small>
            </div>
            <div class="form-group">
                <label for="accPhone" data-i18n="profile.phone"></label>
                <input type="text" id="accPhone" class="input" maxlength="20">
            </div>
            <div class="alert" id="accError" hidden></div>
            <div class="modal__actions">
                <button type="submit" id="accSave" class="btn" data-i18n="common.save" disabled></button>
            </div>
        </form>
    </div>

    <div class="card acc-box">
        <h2 class="chart__title" data-i18n="profile.passwordTitle"></h2>
        <small class="cell-sub" data-i18n="profile.passwordHint"></small>
        <form id="accPasswordForm">
            <div class="form-group">
                <label for="accOld" data-i18n="profile.currentPasswordOnly"></label>
                <input type="password" id="accOld" class="input" autocomplete="current-password" required>
            </div>
            <div class="form-group">
                <label for="accNew" data-i18n="profile.newPassword"></label>
                <input type="password" id="accNew" class="input" autocomplete="new-password" minlength="8" required>
            </div>
            <div class="form-group">
                <label for="accConfirm" data-i18n="profile.confirmPassword"></label>
                <input type="password" id="accConfirm" class="input" autocomplete="new-password" minlength="8" required>
            </div>
            <div class="alert" id="accPasswordError" hidden></div>
            <div class="modal__actions">
                <button type="submit" id="accPasswordBtn" class="btn" data-i18n="profile.changePassword"></button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
(function () {
const oldPassword = document.getElementById('accOld');
const newPassword = document.getElementById('accNew');
const confirmPassword = document.getElementById('accConfirm');
const MAX_PHOTO_BYTES = 2 * 1024 * 1024;

const accountForm = document.getElementById('accForm');
const passwordForm = document.getElementById('accPasswordForm');
const nameInput = document.getElementById('accName');
const emailInput = document.getElementById('accEmail');
const phoneInput = document.getElementById('accPhone');
const photoInput = document.getElementById('accPhoto');
const saveBtn = document.getElementById('accSave');
const passwordBtn = document.getElementById('accPasswordBtn');
const accountError = document.getElementById('accError');
const passwordError = document.getElementById('accPasswordError');
const preview = document.getElementById('accPreview');

let account = null;
let previewUrl = null;
const shownErrors = new Map();

function showError(box, key) {
    shownErrors.set(box, key);
    box.textContent = t(key);
    box.hidden = false;
}

function hideError(box) {
    shownErrors.delete(box);
    box.hidden = true;
}

function setPreview(url) {
    preview.textContent = url ? '' : (account?.name.trim().charAt(0).toUpperCase() ?? '👤');
    preview.style.backgroundImage = url ? `url("${url}")` : '';
}

function clearPreviewUrl() {
    if (previewUrl) URL.revokeObjectURL(previewUrl);
    previewUrl = null;
}

function renderSince() {
    if (!account?.created_at) return;

    document.getElementById('accSince').textContent = t('profile.since')
        .replace('{date}', new Date(account.created_at).toLocaleDateString(getLang()));
}

function renderSummary() {
    document.getElementById('accSummaryName').textContent = account.name;
    document.getElementById('accSummaryEmail').textContent = account.email;
    setPreview(previewUrl ?? photoUrl(account.photo));
    renderSince();
}

async function loadProfile() {
    const {
        ok,
        data
    } = await apiFetch('/profile');

    if (!ok) {
        if (data.code === 'password_change_required') location.href = '/teacher/password';
        else showError(accountError, 'common.error');
        return;
    }

    account = data;
    nameInput.value = data.name;
    emailInput.value = data.email;
    phoneInput.value = data.phone ?? '';
    saveBtn.disabled = false;
    renderSummary();
}

photoInput.addEventListener('change', () => {
    hideError(accountError);
    clearPreviewUrl();

    const file = photoInput.files[0];

    if (file && file.size > MAX_PHOTO_BYTES) {
        photoInput.value = '';
        showError(accountError, 'profile.tooLarge');
    } else if (file) {
        previewUrl = URL.createObjectURL(file);
    }

    setPreview(previewUrl ?? photoUrl(account?.photo));
});

accountForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    hideError(accountError);
    saveBtn.disabled = true;

    const payload = new FormData();
    payload.append('name', nameInput.value.trim());
    payload.append('phone', phoneInput.value.trim());
    if (photoInput.files[0]) payload.append('photo', photoInput.files[0]);

    const {
        ok,
        status,
        data
    } = await apiFetch('/profile', {
        method: 'POST',
        body: payload,
    });

    saveBtn.disabled = false;

    if (!ok) {
        if (status === 429) showError(accountError, 'login.error.tooMany');
        else if (status === 422) showError(accountError, data.errors?.phone ? 'users.phoneInvalid' : 'profile.invalidOwn');
        else showError(accountError, 'common.error');
        return;
    }

    photoInput.value = '';
    clearPreviewUrl();
    account = data.user;
    renderSummary();
    showAdmin(data.user);
    flash('profile.saved');
});

passwordForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    hideError(passwordError);

    if (newPassword.value !== confirmPassword.value) {
        showError(passwordError, 'profile.passwordMismatch');
        return;
    }

    passwordBtn.disabled = true;

    const {
        ok,
        status,
        data
    } = await apiFetch('/profile/password', {
        method: 'POST',
        body: JSON.stringify({
            current_password: oldPassword.value,
            password: newPassword.value,
            password_confirmation: confirmPassword.value,
        }),
    });

    passwordBtn.disabled = false;

    if (!ok) {
        if (status === 429) showError(passwordError, 'login.error.tooMany');
        else if (status === 422 && data.errors?.current_password) showError(passwordError, 'profile.wrongPassword');
        else if (status === 422) showError(passwordError, 'profile.passwordInvalid');
        else showError(passwordError, 'common.error');
        return;
    }

    passwordForm.reset();
    flash('profile.passwordChanged');
});

document.addEventListener('langchange', () => {
    renderSince();
    shownErrors.forEach((key, box) => {
        box.textContent = t(key);
    });
});

loadProfile();
})();
</script>
@endpush
