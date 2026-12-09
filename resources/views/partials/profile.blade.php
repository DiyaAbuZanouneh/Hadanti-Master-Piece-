{{-- Own account block for parent, owner and teacher; $role is "parent", "owner" or "teacher" --}}
<div class="profile-grid">
    <div class="card profile-card">
        <span class="avatar profile-avatar" id="preview">👤</span>
        <h2 class="profile-name" id="summaryName">-</h2>
        <div class="muted" id="summaryEmail"></div>
        <span class="badge badge--role-{{ $role }}" data-i18n="role.{{ $role }}"></span>
        <small class="cell-sub" id="summarySince"></small>
    </div>

    <div>
        <div class="card card--section">
            <h2 class="chart__title" data-i18n="profile.formTitle"></h2>

            <form id="accountForm">
                <div class="form-group">
                    <label for="nameInput" data-i18n="profile.name"></label>
                    <input type="text" id="nameInput" class="input" maxlength="150" required>
                </div>

                <div class="form-group">
                    <label for="emailInput" data-i18n="profile.email"></label>
                    <input type="email" id="emailInput" class="input" disabled>
                    <small class="cell-sub" data-i18n="profile.emailFixed"></small>
                </div>

                <div class="form-group">
                    <label for="phoneInput" data-i18n="profile.phone"></label>
                    <input type="text" id="phoneInput" class="input" maxlength="20">
                </div>

                <div class="form-group">
                    <label for="photoInput" data-i18n="profile.photo"></label>
                    <input type="file" id="photoInput" class="input" accept="image/jpeg,image/png,image/webp">
                </div>

                <div class="alert" id="accountError" hidden></div>

                <div class="modal__actions">
                    <button type="submit" id="saveBtn" class="btn" data-i18n="common.save" disabled></button>
                </div>
            </form>
        </div>

        <div class="card card--section">
            <h2 class="chart__title" data-i18n="profile.passwordTitle"></h2>
            <small class="cell-sub" data-i18n="profile.passwordHint"></small>

            <form id="passwordForm">
                <div class="form-group">
                    <label for="oldPassword" data-i18n="profile.currentPasswordOnly"></label>
                    <input type="password" id="oldPassword" class="input" autocomplete="current-password" required>
                </div>

                <div class="form-group">
                    <label for="newPassword" data-i18n="profile.newPassword"></label>
                    <input type="password" id="newPassword" class="input" autocomplete="new-password" minlength="8" required>
                </div>

                <div class="form-group">
                    <label for="confirmPassword" data-i18n="profile.confirmPassword"></label>
                    <input type="password" id="confirmPassword" class="input" autocomplete="new-password" minlength="8" required>
                </div>

                <div class="alert" id="passwordError" hidden></div>

                <div class="modal__actions">
                    <button type="submit" id="passwordBtn" class="btn" data-i18n="profile.changePassword"></button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
const MAX_PHOTO_BYTES = 2 * 1024 * 1024;

const accountForm = document.getElementById('accountForm');
const passwordForm = document.getElementById('passwordForm');
const nameInput = document.getElementById('nameInput');
const emailInput = document.getElementById('emailInput');
const phoneInput = document.getElementById('phoneInput');
const photoInput = document.getElementById('photoInput');
const saveBtn = document.getElementById('saveBtn');
const passwordBtn = document.getElementById('passwordBtn');
const accountError = document.getElementById('accountError');
const passwordError = document.getElementById('passwordError');
const preview = document.getElementById('preview');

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

    document.getElementById('summarySince').textContent = t('profile.since')
        .replace('{date}', new Date(account.created_at).toLocaleDateString(getLang()));
}

function renderSummary() {
    document.getElementById('summaryName').textContent = account.name;
    document.getElementById('summaryEmail').textContent = account.email;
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
</script>
@endpush
