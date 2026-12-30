@extends('teacher.layouts.app')

@section('title_key', 'teacher.nav.profile')

@section('content')
@include('partials.my-profile', ['role' => 'teacher', 'tabs' => ['about' => 'me.tab.about', 'certificates' => 'me.tab.certificates']])

<section data-panel="about" hidden>
<div class="card">
    <h2 class="chart__title" data-i18n="teacher.profile.info"></h2>

    <form id="profileForm">
        <div class="form-group">
            <label for="specialization" data-i18n="owner.teachers.specialization"></label>
            <input type="text" id="specialization" class="input" maxlength="150">
        </div>

        <div class="form-group">
            <label for="qualification" data-i18n="owner.teachers.qualification"></label>
            <input type="text" id="qualification" class="input" maxlength="150">
        </div>

        <div class="form-group">
            <label for="experience" data-i18n="owner.teachers.experience"></label>
            <input type="number" id="experience" class="input" min="0" max="60" step="1">
        </div>

        <div class="form-group">
            <label for="bio" data-i18n="owner.teachers.bio"></label>
            <textarea id="bio" class="input" rows="3" maxlength="2000"></textarea>
        </div>

        <div class="form-group">
            <label for="cvFile" data-i18n="owner.teachers.cv"></label>
            <input type="file" id="cvFile" class="input" accept=".pdf,image/jpeg,image/png,image/webp">
            <small class="cell-sub" id="cvState"></small>
        </div>

        <div class="modal__actions">
            <button type="submit" id="profileBtn" class="btn" data-i18n="common.save"></button>
        </div>
    </form>
</div>
</section>

<section data-panel="certificates" hidden>
<div class="card">
    <h2 class="chart__title" data-i18n="owner.teachers.certificates"></h2>
    <div id="certificates"></div>

    <form id="certForm">
        <div class="form-group">
            <label for="certTitle" data-i18n="teacher.profile.certTitle"></label>
            <input type="text" id="certTitle" class="input" maxlength="200" required>
        </div>

        <div class="form-group">
            <label for="certIssuer" data-i18n="teacher.profile.issuer"></label>
            <input type="text" id="certIssuer" class="input" maxlength="150">
        </div>

        <div class="form-group">
            <label for="issueDate" data-i18n="teacher.profile.issueDate"></label>
            <input type="date" id="issueDate" class="input">
        </div>

        <div class="form-group">
            <label for="expiryDate" data-i18n="teacher.profile.expiryDate"></label>
            <input type="date" id="expiryDate" class="input">
        </div>

        <div class="form-group">
            <label for="certFile" data-i18n="teacher.profile.certFile"></label>
            <input type="file" id="certFile" class="input" accept=".pdf,image/jpeg,image/png,image/webp" required>
            <small class="cell-sub" data-i18n="owner.fileHint"></small>
        </div>

        <div class="modal__actions">
            <button type="submit" id="certBtn" class="btn" data-i18n="teacher.profile.addCert"></button>
        </div>
    </form>
</div>
</section>
@endsection

@push('scripts')
<script>
(function () {
const MAX_FILE_BYTES = 5 * 1024 * 1024;
const FILE_TYPES = ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'];

const profileForm = document.getElementById('profileForm');
const certForm = document.getElementById('certForm');
const cvFile = document.getElementById('cvFile');
const certFile = document.getElementById('certFile');

let profile = null;
let today = null;

function showPageError(key) {
    Me.error(key);
}

function hidePageError() {
    Me.error(null);
}

function badFile(input) {
    const file = input.files[0];
    return file && (file.size > MAX_FILE_BYTES || !FILE_TYPES.includes(file.type));
}

function render() {
    if (!profile) return;

    document.getElementById('cvState').textContent =
        t(profile.has_cv ? 'owner.fileUploaded' : 'owner.fileMissing');

    const rows = profile.certificates.map((c) => {
        const dates = `${formatDate(c.issue_date)} → ${formatDate(c.expiry_date)}`;
        const row = el('div', 'form-group');
        row.appendChild(stacked(c.title, [c.issuer, dates].filter(Boolean).join(' · ')));
        return row;
    });

    document.getElementById('certificates').replaceChildren(
        ...(rows.length ? rows : [el('p', 'muted', t('owner.teachers.noCertificates'))])
    );
}

function fillForm() {
    document.getElementById('specialization').value = profile.specialization ?? '';
    document.getElementById('qualification').value = profile.qualification ?? '';
    document.getElementById('experience').value = profile.years_experience ?? '';
    document.getElementById('bio').value = profile.bio ?? '';
}

async function load() {
    const {
        ok,
        data
    } = await apiFetch('/teacher/profile');

    if (!ok) {
        if (data.code !== 'password_change_required') showPageError('common.error');
        return;
    }

    profile = data;
    fillForm();
    render();
    Me.refresh();
}

// Both forms send files and get the whole profile back
async function send(path, body, button, flashKey) {
    button.disabled = true;

    try {
        const {
            ok,
            status,
            data
        } = await apiFetch(path, {
            method: 'POST',
            body
        });

        if (!ok) {
            if (status === 429) showPageError('login.error.tooMany');
            else showPageError(status === 422 ? 'owner.error.validation' : 'common.error');
            return false;
        }

        profile = data;
        render();
        Me.refresh();
        flash(flashKey);
        return true;
    } catch (err) {
        showPageError('common.error');
        return false;
    } finally {
        button.disabled = false;
    }
}

profileForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    hidePageError();

    if (badFile(cvFile)) {
        showPageError('owner.error.file');
        return;
    }

    const body = new FormData();
    body.append('specialization', document.getElementById('specialization').value.trim());
    body.append('qualification', document.getElementById('qualification').value.trim());
    body.append('years_experience', document.getElementById('experience').value);
    body.append('bio', document.getElementById('bio').value.trim());
    if (cvFile.files[0]) body.append('cv_file', cvFile.files[0]);

    const saved = await send('/teacher/profile', body,
        document.getElementById('profileBtn'), 'teacher.flash.profileSaved');

    if (saved) cvFile.value = '';
});

certForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    hidePageError();

    if (badFile(certFile)) {
        showPageError('owner.error.file');
        return;
    }

    const body = new FormData();
    body.append('title', document.getElementById('certTitle').value.trim());
    body.append('issuer', document.getElementById('certIssuer').value.trim());
    body.append('issue_date', document.getElementById('issueDate').value);
    body.append('expiry_date', document.getElementById('expiryDate').value);
    body.append('file', certFile.files[0]);

    const saved = await send('/teacher/certificates', body,
        document.getElementById('certBtn'), 'teacher.flash.certificateAdded');

    if (saved) certForm.reset();
});

document.addEventListener('langchange', () => {
    render();
});

function certificateAlerts() {
    return (profile?.certificates ?? []).filter((c) => c.expiry_date).flatMap((c) => {
        const days = (new Date(c.expiry_date) - new Date()) / 86400000;
        if (days > 60) return [];

        const key = days < -1 ? 'me.alert.certExpired' : 'me.alert.certSoon';
        return [{ text: t(key).replace('{title}', c.title).replace('{date}', formatDate(c.expiry_date)), href: '#certificates' }];
    });
}

Me.set((user) => ({
    sub: [profile?.specialization, today?.classroom?.name, today?.nursery].filter(Boolean).join(' · '),
    stats: [
        { key: 'me.stat.classChildren', value: today?.children.length, href: '/teacher' },
        { key: 'me.stat.experience', value: profile ? profile.years_experience ?? '–' : null, href: '#about' },
        { key: 'me.stat.certificates', value: profile?.certificates.length, href: '#certificates' },
    ],
    alerts: certificateAlerts(),
    tasks: !profile ? [] : [
        { key: 'me.task.photo', done: Boolean(user.photo), href: '#account' },
        { key: 'me.task.phone', done: Boolean(user.phone), href: '#account' },
        { key: 'me.task.specialization', done: Boolean(profile.specialization), href: '#about' },
        { key: 'me.task.qualification', done: Boolean(profile.qualification), href: '#about' },
        { key: 'me.task.bio', done: Boolean(profile.bio), href: '#about' },
        { key: 'me.task.cv', done: profile.has_cv, href: '#about' },
        { key: 'me.task.certificate', done: profile.certificates.length > 0, href: '#certificates' },
    ],
}));

apiFetch('/teacher/class').then(({ ok, data }) => {
    if (!ok) return;
    today = data;
    Me.refresh();
});

load();
})();
</script>
@endpush
