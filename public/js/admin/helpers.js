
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