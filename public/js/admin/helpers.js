
function el(tag, className, text) {
    const node = document.createElement(tag);
    if (className) node.className = className;
    if (text !== undefined) node.textContent = text;
    return node;
}

function cell(content) {
    const td = el('td');
    if (content instanceof Node) {
        td.appendChild(content);
    } else {
        td.textContent = content ?? '-';
    }
    return td;
}

function stacked(main, sub) {
    const box = el('div');
    box.append(el('strong', '', main), el('small', 'cell-sub', sub));
    return box;
}

function formatDate(value) {
    return value ? new Date(value).toLocaleDateString(getLang()) : '-';
}

function statusBadge(status) {
    return el('span', 'badge badge--' + status, t('status.' + status));
}

function photoUrl(photo) {
    if (!photo) return null;
    return /^https?:\/\//.test(photo) ? photo : '/storage/' + encodeURI(photo);
}

// grey placeholder rows while a table is being loaded for the first time
function skeletonRows(tbody, count = 4) {
    if (!tbody || tbody.children.length) return () => {};
    const cols = tbody.closest('table').querySelectorAll('thead th').length || 1;
    const rows = Array.from({ length: count }, () => {
        const tr = el('tr', 'skeleton-row');
        for (let i = 0; i < cols; i++) tr.appendChild(el('td')).appendChild(el('span', 'skeleton'));
        return tr;
    });
    tbody.append(...rows);
    return () => rows.forEach((row) => row.remove());
}

// True while a background refresh would get in the user's way
function pageBusy() {
    return document.hidden
        || !!document.querySelector('.modal:not([hidden]), dialog[open]')
        || !!document.activeElement?.matches('input, textarea, select');
}

// Calls refresh every interval while the page is in use, and again when the tab comes back
function smartReload(refresh, interval = 30000) {
    let running = false;
    let last = Date.now();

    async function tick() {
        if (running || pageBusy()) return;
        running = true;
        last = Date.now();
        try {
            await refresh();
        } catch {
            // offline for a moment: the next tick tries again
        } finally {
            running = false;
        }
    }

    setInterval(tick, interval);
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden && Date.now() - last > 5000) tick();
    });
}
