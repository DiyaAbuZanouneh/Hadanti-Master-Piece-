const API = '/api';
const TOKEN_KEY = 'auth_token';
// Admin pages sign in at /admin/login, every other role at /login
const LOGIN_URL = location.pathname.startsWith('/admin') ? '/admin/login' : '/login';

function getToken() {
    return localStorage.getItem(TOKEN_KEY) ?? sessionStorage.getItem(TOKEN_KEY);
}

function setToken(token, remember = false) {
    clearToken();
    (remember ? localStorage : sessionStorage).setItem(TOKEN_KEY, token);
}

function clearToken() {
    localStorage.removeItem(TOKEN_KEY);
    sessionStorage.removeItem(TOKEN_KEY);
}

async function apiFetch(path, options = {}) {
    const headers = {
        'Accept': 'application/json',
        'Accept-Language': getLang(),
        ...(options.headers || {}),
    };

    if (options.body && !(options.body instanceof FormData)) {
        headers['Content-Type'] = 'application/json';
    }

    const token = getToken();
    if (token) {
        headers['Authorization'] = 'Bearer ' + token;
    }

    const res = await fetch(API + path, { ...options, headers });
    const data = await res.json().catch(() => ({}));

        if (res.status === 401 && path !== '/login') {
        if (getToken()) flashNext('flash.sessionExpired', 'error');
        clearToken();
            location.href = LOGIN_URL;
    }

    return { ok: res.ok, status: res.status, data };
}

async function requireRole(role) {
    if (!getToken()) {
        location.href = LOGIN_URL;
        return;
    }

    const { ok, data } = await apiFetch('/me');

    if (!ok || data.role !== role) {
        clearToken();
        location.href = LOGIN_URL;
        return;
    }

    showAdmin(data);
}

function requireAdmin() {
    return requireRole('admin');
}

function showAdmin(user) {
    document.getElementById('adminName').textContent = user.name;
    document.getElementById('adminMenuName').textContent = user.name;
    document.getElementById('adminEmail').textContent = user.email;

    if (user.photo) {
        const avatar = document.getElementById('adminAvatar');
        avatar.textContent = '';
        avatar.style.backgroundImage = `url("${photoUrl(user.photo)}")`;
    }
}

async function logout() {
    await apiFetch('/logout', { method: 'POST' });
    clearToken();
    flashNext('flash.loggedOut');
    location.href = LOGIN_URL;
}

async function refreshUnreadCount() {
    const badge = document.getElementById('notifCount');
    const { ok, data } = await apiFetch('/admin/notifications/unread-count');

    if (!ok) return;

    badge.textContent = data.count > 99 ? '99+' : data.count;
    badge.hidden = data.count === 0;
}

const FLASH_KEY = 'admin_flash';
const FLASH_MS = 5000;

function flash(key, type = 'success') {
    let box = document.getElementById('flashBox');

    if (!box) {
        box = document.createElement('div');
        box.id = 'flashBox';
        box.className = 'flash-box';
        box.setAttribute('role', 'status');
        document.body.appendChild(box);
    }

    const text = document.createElement('span');
    text.dataset.i18n = key;
    text.textContent = t(key);

    const close = document.createElement('button');
    close.type = 'button';
    close.className = 'flash__close';
    close.textContent = '✕';
    close.setAttribute('aria-label', 'Close');

    const item = document.createElement('div');
    item.className = 'flash flash--' + type;
    item.style.setProperty('--flash-time', FLASH_MS + 'ms');
    item.append(text, close);
    box.appendChild(item);


    // fades out, then goes; hovering or focusing it holds the clock
    let left = FLASH_MS;
    let started = 0;
    let timer = null;

    const leave = () => {
        clearTimeout(timer);
        item.classList.add('is-leaving');
        setTimeout(() => item.remove(), 220);
    };
    const run = () => {
        clearTimeout(timer);
        started = Date.now();
        timer = setTimeout(leave, left);
        item.classList.remove('is-paused');
    };
    const hold = () => {
        clearTimeout(timer);
        left = Math.max(left - (Date.now() - started), 0);
        item.classList.add('is-paused');
    };

    close.addEventListener('click', leave);
    item.addEventListener('mouseenter', hold);
    item.addEventListener('mouseleave', run);
    item.addEventListener('focusin', hold);
    item.addEventListener('focusout', run);
    run();
}

// For messages that must survive a redirect
function flashNext(key, type = 'success') {
    sessionStorage.setItem(FLASH_KEY, JSON.stringify({ key, type }));
}

function showStoredFlash() {
    const stored = sessionStorage.getItem(FLASH_KEY);
    if (!stored) return;

    sessionStorage.removeItem(FLASH_KEY);
    const { key, type } = JSON.parse(stored);
    flash(key, type);
}

showStoredFlash();


// Styled replacement for window.confirm(), resolves to true or false
function confirmAction(key, danger = false) {
    return new Promise((resolve) => {
        const dialog = document.createElement('dialog');
        dialog.className = 'confirm';

        const title = document.createElement('h2');
        title.textContent = t('common.confirmTitle');

        const text = document.createElement('p');
        text.textContent = t(key);

        const cancel = document.createElement('button');
        cancel.className = 'btn btn--ghost';
        cancel.value = 'no';
        cancel.autofocus = true;
        cancel.textContent = t('common.cancel');

        const ok = document.createElement('button');
        ok.className = danger ? 'btn btn--danger' : 'btn';
        ok.value = 'yes';
        ok.textContent = t('common.confirm');

        const actions = document.createElement('form');
        actions.method = 'dialog';
        actions.className = 'confirm__actions';
        actions.append(cancel, ok);

        const box = document.createElement('div');
        box.className = 'confirm__box';
        box.append(title, text, actions);
        dialog.appendChild(box);

        dialog.addEventListener('click', (e) => {
            if (e.target === dialog) dialog.close('no');
        });
        dialog.addEventListener('close', () => {
            dialog.remove();
            resolve(dialog.returnValue === 'yes');
        });

        document.body.appendChild(dialog);
        dialog.showModal();
    });
}