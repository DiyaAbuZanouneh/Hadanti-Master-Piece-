{{-- The signed-in user's profile: cover, photo, numbers, alerts, inner tabs and the account panel.
     $role is "parent", "owner" or "teacher"; $tabs lists the page's own tabs (key => title), "account" is added here.
     The page puts one <section data-panel="key"> per tab after this include and calls Me.set(). --}}
<header class="me-hero">
    <div class="me-cover" id="meCover">
        <div class="me-cover__tools">
            <label class="me-cover__btn" for="meCoverFile" data-i18n="me.cover.change"></label>
            <button type="button" class="me-cover__btn" id="meCoverRemove" data-i18n="me.cover.remove" hidden></button>
        </div>
        <input type="file" id="meCoverFile" class="me-file" accept="image/jpeg,image/png,image/webp">
    </div>
    <div class="me-head">
        <label class="me-avatar" id="meRing" for="mePhoto" data-i18n-title="profile.changePhoto">
            <span class="avatar profile-avatar" id="meAvatar">👤</span>
            <span class="me-avatar__pen" aria-hidden="true">📷</span>
        </label>
        <input type="file" id="mePhoto" class="me-file" accept="image/jpeg,image/png,image/webp">

        <div class="me-id">
            <h2 class="me-name"><span id="meName">-</span> <span id="meVerified" class="me-verified" hidden>✔</span></h2>
            <div class="me-sub" id="meSub"></div>
            <div class="me-meta">
                <span class="badge badge--role-{{ $role }}" data-i18n="role.{{ $role }}"></span>
                <small id="meSince"></small>
            </div>
            <a class="me-progress" id="meProgress" hidden></a>
        </div>

        <div class="me-stats" id="meStats"></div>

        <a class="btn me-action" id="meAction" hidden></a>
    </div>
    <div class="me-tabs" role="tablist">
        @foreach ($tabs + ['account' => 'me.tab.account'] as $key => $title)
            <button type="button" class="me-tab" role="tab" data-tab="{{ $key }}" data-i18n="{{ $title }}"></button>
        @endforeach
    </div>
</header>

<div class="alert" id="meError" hidden></div>
<div id="meAlerts"></div>

<section data-panel="account" class="me-two" hidden>
    <div class="card">
        <h2 class="chart__title" data-i18n="profile.formTitle"></h2>
        <form id="meForm">
            <div class="form-group">
                <label for="meNameInput" data-i18n="profile.name"></label>
                <input type="text" id="meNameInput" class="input" maxlength="150" required>
            </div>
            <div class="form-group">
                <label for="meEmail" data-i18n="profile.email"></label>
                <input type="email" id="meEmail" class="input" disabled>
                <small class="cell-sub" data-i18n="profile.emailFixed"></small>
            </div>
            <div class="form-group">
                <label for="mePhone" data-i18n="profile.phone"></label>
                <input type="text" id="mePhone" class="input" maxlength="20">
            </div>
            <div class="modal__actions">
                <button type="submit" id="meSave" class="btn" data-i18n="common.save" disabled></button>
            </div>
        </form>
    </div>

    <div class="card">
        <h2 class="chart__title" data-i18n="profile.passwordTitle"></h2>
        <small class="cell-sub" data-i18n="profile.passwordHint"></small>
        <form id="mePasswordForm">
            <div class="form-group">
                <label for="meOld" data-i18n="profile.currentPasswordOnly"></label>
                <input type="password" id="meOld" class="input" autocomplete="current-password" required>
            </div>
            <div class="form-group">
                <label for="meNew" data-i18n="profile.newPassword"></label>
                <input type="password" id="meNew" class="input" autocomplete="new-password" minlength="8" required>
            </div>
            <div class="form-group">
                <label for="meConfirm" data-i18n="profile.confirmPassword"></label>
                <input type="password" id="meConfirm" class="input" autocomplete="new-password" minlength="8" required>
            </div>
            <div class="modal__actions">
                <button type="submit" id="mePasswordBtn" class="btn" data-i18n="profile.changePassword"></button>
            </div>
        </form>
    </div>
</section>

@push('scripts')
<script>
// Me.set(fn): fn(user) returns { sub, cover, verified, action, stats, tasks, alerts }; Me.refresh() draws it again
const Me = (function () {
    const MAX_PHOTO_BYTES = 2 * 1024 * 1024;
    const MAX_COVER_BYTES = 4 * 1024 * 1024;
    const $ = (id) => document.getElementById(id);
    const tabs = [...document.querySelectorAll('.me-tab')];

    let user = null;
    let describe = () => ({});
    let errorKey = null;

    function error(key) {
        errorKey = key;
        $('meError').hidden = !key;
        if (!key) return;
        $('meError').textContent = t(key);
        $('meError').scrollIntoView({ block: 'nearest' });
    }

    // The tab comes from the address, so a link like #workplace opens it
    function showTab() {
        const wanted = location.hash.slice(1);
        const key = tabs.some((tab) => tab.dataset.tab === wanted) ? wanted : tabs[0].dataset.tab;

        tabs.forEach((tab) => {
            const on = tab.dataset.tab === key;
            tab.classList.toggle('is-active', on);
            tab.setAttribute('aria-selected', on);
        });
        document.querySelectorAll('[data-panel]').forEach((panel) => {
            panel.hidden = panel.dataset.panel !== key;
        });
        document.dispatchEvent(new CustomEvent('tabshow', { detail: key }));
    }

    function link(className, href, text) {
        const node = el(href ? 'a' : 'div', className, text);
        if (href) node.href = href;
        return node;
    }

    function draw() {
        if (!user) return;
        const view = describe(user);

        $('meName').textContent = user.name;
        $('meSub').textContent = view.sub || user.email;
        $('meVerified').hidden = !view.verified;
        $('meVerified').title = t('me.verified');
        $('meSince').textContent = user.created_at
            ? t('profile.since').replace('{date}', formatDate(user.created_at)) : '';
        // The user's own cover wins over the page's default picture
        const cover = user.cover ? photoUrl(user.cover) : view.cover;
        $('meCover').style.backgroundImage = cover ? `url("${cover}")` : '';
        $('meCoverRemove').hidden = !user.cover;

        const avatar = $('meAvatar');
        avatar.textContent = user.photo ? '' : user.name.trim().charAt(0).toUpperCase();
        avatar.style.backgroundImage = user.photo ? `url("${photoUrl(user.photo)}")` : '';

        $('meAction').hidden = !view.action;
        if (view.action) {
            $('meAction').textContent = t(view.action.key);
            $('meAction').href = view.action.href;
        }

        $('meStats').replaceChildren(...(view.stats ?? []).map((stat) => {
            const box = link('me-stat', stat.href);
            box.append(el('strong', '', String(stat.value ?? '–')), el('span', '', t(stat.key)));
            return box;
        }));

        $('meAlerts').replaceChildren(...(view.alerts ?? []).map((alert) => {
            const node = link('me-alert', alert.href);
            node.append(el('span', '', alert.text));
            if (alert.href) node.append(el('b', '', alert.cta ?? t('me.open')));
            return node;
        }));

        const tasks = view.tasks ?? [];
        const next = tasks.find((task) => !task.done);
        const percent = next ? Math.round((tasks.filter((task) => task.done).length / tasks.length) * 100) : 100;
        $('meProgress').hidden = !next;
        $('meRing').classList.toggle('is-open', Boolean(next));
        $('meRing').style.setProperty('--done', percent + '%');
        if (next) {
            $('meProgress').textContent = `${t('me.progress').replace('{percent}', percent)} · ${t(next.key)}`;
            $('meProgress').href = next.href;
        }
    }

    function fillForm() {
        $('meNameInput').value = user.name;
        $('meEmail').value = user.email;
        $('mePhone').value = user.phone ?? '';
    }

    // Name and phone travel with the pictures because the server needs the name
    async function save(name, phone, extra = {}) {
        error(null);

        const body = new FormData();
        body.append('name', name);
        body.append('phone', phone);
        Object.entries(extra).forEach(([key, value]) => body.append(key, value));

        const { ok, status, data } = await apiFetch('/profile', { method: 'POST', body });

        if (!ok) {
            if (status === 429) error('login.error.tooMany');
            else if (status === 422 && data.errors?.cover) error('me.cover.invalid');
            else if (status === 422) error(data.errors?.phone ? 'users.phoneInvalid' : 'profile.invalidOwn');
            else error('common.error');
            return;
        }

        user = { ...user, ...data.user };
        fillForm();
        draw();
        showAdmin(user);
        flash('profile.saved');
    }

    $('meForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        $('meSave').disabled = true;
        await save($('meNameInput').value.trim(), $('mePhone').value.trim());
        $('meSave').disabled = false;
    });

    $('mePhoto').addEventListener('change', async () => {
        const file = $('mePhoto').files[0];
        $('mePhoto').value = '';
        if (!file || !user) return;

        if (file.size > MAX_PHOTO_BYTES) {
            error('profile.tooLarge');
            return;
        }

        await save(user.name, user.phone ?? '', { photo: file });
    });

    $('meCoverFile').addEventListener('change', async () => {
        const file = $('meCoverFile').files[0];
        $('meCoverFile').value = '';
        if (!file || !user) return;

        if (file.size > MAX_COVER_BYTES) {
            error('me.cover.invalid');
            return;
        }

        await save(user.name, user.phone ?? '', { cover: file });
    });

    $('meCoverRemove').addEventListener('click', async () => {
        if (await confirmAction('me.cover.confirm', true)) {
            await save(user.name, user.phone ?? '', { remove_cover: 1 });
        }
    });

    $('mePasswordForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        error(null);

        if ($('meNew').value !== $('meConfirm').value) {
            error('profile.passwordMismatch');
            return;
        }

        $('mePasswordBtn').disabled = true;

        const { ok, status, data } = await apiFetch('/profile/password', {
            method: 'POST',
            body: JSON.stringify({
                current_password: $('meOld').value,
                password: $('meNew').value,
                password_confirmation: $('meConfirm').value,
            }),
        });

        $('mePasswordBtn').disabled = false;

        if (!ok) {
            if (status === 429) error('login.error.tooMany');
            else if (status === 422 && data.errors?.current_password) error('profile.wrongPassword');
            else if (status === 422) error('profile.passwordInvalid');
            else error('common.error');
            return;
        }

        $('mePasswordForm').reset();
        flash('profile.passwordChanged');
    });

    tabs.forEach((tab) => tab.addEventListener('click', () => {
        history.replaceState(null, '', '#' + tab.dataset.tab);
        showTab();
    }));
    window.addEventListener('hashchange', showTab);

    document.addEventListener('langchange', () => {
        draw();
        if (errorKey) $('meError').textContent = t(errorKey);
    });

    // After the page's own script, so its "tabshow" listener is already there
    document.addEventListener('DOMContentLoaded', showTab);

    apiFetch('/profile').then(({ ok, data }) => {
        if (!ok) {
            if (data.code === 'password_change_required') location.href = '/teacher/password';
            else error('common.error');
            return;
        }

        user = data;
        fillForm();
        $('meSave').disabled = false;
        draw();
    });

    return {
        set(fn) {
            describe = fn;
            draw();
        },
        refresh: draw,
        error,
    };
})();
</script>
@endpush
