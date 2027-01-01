// Keeps what was typed in any form, so a reload or coming back to the page does not lose it.
//
// A draft is tied to the values the form held before the first keystroke. The same form is used to
// add and to edit, so this keeps one record's unsaved changes from landing on another, and drops a
// draft once the saved data behind it has changed.
//
// Passwords, codes and files are never stored. Add data-no-draft to opt a field or a form out.
(function () {
    const PREFIX = 'draft:';
    const LIFETIME = 7 * 24 * 60 * 60 * 1000;
    const SKIP_TYPES = ['password', 'file', 'hidden', 'submit', 'button', 'reset', 'image'];
    const SECRET = /password|passwd|otp|code|token|card|cvc|cvv/i;

    // a draft belongs to the session that wrote it: signing out or changing account drops it
    function owner() {
        const token = localStorage.getItem('auth_token') || sessionStorage.getItem('auth_token') || '';
        return token ? hash(token) : 'guest';
    }

    function hash(text) {
        let value = 0;
        for (let i = 0; i < text.length; i++) value = (value * 31 + text.charCodeAt(i)) | 0;
        return (value >>> 0).toString(36);
    }

    function read(key) {
        try { return JSON.parse(localStorage.getItem(key)); } catch (e) { return null; }
    }

    function cleanUp() {
        const mine = PREFIX + owner() + ':';
        Object.keys(localStorage)
            .filter((key) => key.startsWith(PREFIX))
            .forEach((key) => {
                const draft = read(key);
                if (!key.startsWith(mine) || !draft || Date.now() - draft.at > LIFETIME) localStorage.removeItem(key);
            });
    }

    function allowed(field) {
        if (SKIP_TYPES.includes(field.type) || field.readOnly || field.disabled) return false;
        if (field.closest('[data-no-draft]')) return false;
        const hints = field.id + ' ' + field.name + ' ' + (field.getAttribute('autocomplete') || '');
        return !SECRET.test(hints) && !/^cc-|one-time-code/.test(field.getAttribute('autocomplete') || '');
    }

    // a form is kept as one piece; a loose field (a search box, a filter) on its own.
    // Loose fields inside tables are left alone: changing them saves to the server.
    function groupOf(field) {
        if (field.form) return field.form.method === 'dialog' ? null : field.form;
        return field.id && !field.closest('table, dialog') ? field : null;
    }

    function fieldsOf(group) {
        return (group.tagName === 'FORM' ? [...group.elements] : [group])
            .filter((el) => /^(INPUT|TEXTAREA|SELECT)$/.test(el.tagName) && allowed(el));
    }

    function valuesOf(group) {
        return fieldsOf(group).map((el) => (el.type === 'checkbox' || el.type === 'radio' ? el.checked : el.value));
    }

    function keyOf(group, base) {
        const name = group.id || 'form' + [...document.forms].indexOf(group);
        return PREFIX + owner() + ':' + location.pathname + ':' + name + ':' + hash(base);
    }

    const states = new Map();

    function apply(group, values) {
        fieldsOf(group).forEach((el, i) => {
            const tick = el.type === 'checkbox' || el.type === 'radio';
            if (values[i] === undefined || (tick ? el.checked : el.value) === values[i]) return;

            if (tick) el.checked = values[i];
            else el.value = values[i];

            // so the page reacts as if it had just been filled: prices, filters, counters
            el.dispatchEvent(new Event('input', { bubbles: true }));
            el.dispatchEvent(new Event('change', { bubbles: true }));
        });
    }

    // Notices a form that has just appeared or been filled by the page, and puts its draft back
    function look(group) {
        if (!group.isConnected || !group.getClientRects().length) {
            states.delete(group);
            return;
        }

        const now = JSON.stringify(valuesOf(group));
        const state = states.get(group);
        if (state && state.last === now) return;

        states.set(group, { base: now, last: now });
        const draft = read(keyOf(group, now));
        if (draft) {
            apply(group, draft.values);
            states.get(group).last = JSON.stringify(valuesOf(group));
        }
    }

    function lookAll() {
        const groups = new Set();
        document.querySelectorAll('input, textarea, select').forEach((field) => {
            const group = allowed(field) && groupOf(field);
            if (group) groups.add(group);
        });
        groups.forEach(look);
    }

    function save(group) {
        const state = states.get(group);
        if (!state) return;

        const values = valuesOf(group);
        state.last = JSON.stringify(values);
        const key = keyOf(group, state.base);

        try {
            if (state.last === state.base) localStorage.removeItem(key);
            else localStorage.setItem(key, JSON.stringify({ at: Date.now(), values }));
        } catch (e) {}
    }

    // take the starting values before the user can change anything
    ['focusin', 'pointerdown'].forEach((type) => document.addEventListener(type, (e) => {
        const field = e.target.closest?.('input, textarea, select, label');
        const control = field?.tagName === 'LABEL' ? field.control : field;
        const group = control && groupOf(control);
        if (group && !states.has(group)) look(group);
    }, true));

    ['input', 'change'].forEach((type) => document.addEventListener(type, (e) => {
        if (!e.isTrusted) return;
        const group = groupOf(e.target);
        // after the page's own handlers, which may fill other fields
        if (group) setTimeout(() => save(group));
    }, true));

    // "cancel" and "✕" throw the draft away; a reload or leaving the page keeps it
    document.addEventListener('click', (e) => {
        const button = e.target.closest?.('#cancelBtn, button[id^="close"]');
        const box = button?.closest('form, .modal');
        if (!box) return;

        (box.tagName === 'FORM' ? [box] : box.querySelectorAll('form')).forEach((form) => {
            const state = states.get(form);
            if (state) localStorage.removeItem(keyOf(form, state.base));
        });
    }, true);

    // once the server has accepted what a form sent, its draft is done with
    let sent = null;
    document.addEventListener('submit', (e) => {
        const state = states.get(e.target);
        if (state) sent = { group: e.target, key: keyOf(e.target, state.base), at: Date.now() };
    }, true);

    const send = window.fetch;
    window.fetch = async function (input, options) {
        const response = await send.apply(this, arguments);
        const method = (options?.method || input?.method || 'GET').toUpperCase();

        if (method !== 'GET' && response.ok && sent && Date.now() - sent.at < 60000) {
            localStorage.removeItem(sent.key);
            states.delete(sent.group);
            sent = null;
        }
        return response;
    };

    cleanUp();
    setInterval(lookAll, 400);
})();
