@extends('admin.layouts.app')

@section('title_key', 'reviews.title')

@section('content')
<div class="card">
    <div class="card__head">
        <h2 class="chart__title" data-i18n="reviews.listTitle"></h2>
        <div class="tabs" id="tabs">
            <button type="button" class="tab is-active" data-hidden="" data-i18n="status.all"></button>
            <button type="button" class="tab" data-hidden="0" data-i18n="reviews.visible"></button>
            <button type="button" class="tab" data-hidden="1" data-i18n="reviews.hidden"></button>
        </div>
    </div>

    <form class="toolbar" id="filterForm">
        <input type="search" id="searchInput" class="input toolbar__search" maxlength="100">

        <label for="starsFilter" data-i18n="reviews.col.stars"></label>
        <select id="starsFilter" class="input input--auto">
            <option value="" data-i18n="status.all"></option>
            <option value="5">★ 5</option>
            <option value="4">★ 4</option>
            <option value="3">★ 3</option>
            <option value="2">★ 2</option>
            <option value="1">★ 1</option>
        </select>

        <button type="submit" class="btn" data-i18n="common.search"></button>
    </form>

    <div class="alert" id="pageError" hidden></div>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th data-i18n="reviews.col.id"></th>
                    <th data-i18n="reviews.col.parentNursery"></th>
                    <th data-i18n="reviews.col.stars"></th>
                    <th data-i18n="reviews.col.comment"></th>
                    <th data-i18n="reviews.col.status"></th>
                    <th data-i18n="reviews.col.date"></th>
                    <th data-i18n="nurseries.col.actions"></th>
                </tr>
            </thead>
            <tbody id="tbody"></tbody>
        </table>
    </div>

    <p class="muted" id="emptyMsg" data-i18n="reviews.empty" hidden></p>

    <div class="pagination">
        <button type="button" id="prevBtn" class="btn btn--ghost" data-i18n="common.prev"></button>
        <span id="pageInfo"></span>
        <button type="button" id="nextBtn" class="btn btn--ghost" data-i18n="common.next"></button>
    </div>
</div>

<div class="modal" id="modal" hidden>
    <div class="modal__box modal__box--wide">
        <div class="modal__head">
            <h2 data-i18n="reviews.details"></h2>
            <button type="button" id="closeModal" class="btn btn--ghost">✕</button>
        </div>

        <dl class="details" id="details"></dl>

        <div class="details__section details__section--block" data-i18n="reviews.comment"></div>
        <p class="ticket-text" id="comment"></p>

        <div class="details__section details__section--block" data-i18n="reviews.reply"></div>
        <p class="ticket-text" id="reply"></p>

        <div class="alert" id="modalError" hidden></div>

        <div class="modal__actions">
            <button type="button" id="toggleBtn" class="btn"></button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const tbody = document.getElementById('tbody');
const emptyMsg = document.getElementById('emptyMsg');
const tabs = document.querySelectorAll('#tabs .tab');
const starsFilter = document.getElementById('starsFilter');
const filterForm = document.getElementById('filterForm');
const searchInput = document.getElementById('searchInput');
const pageError = document.getElementById('pageError');
const prevBtn = document.getElementById('prevBtn');
const nextBtn = document.getElementById('nextBtn');
const pageInfo = document.getElementById('pageInfo');
const modal = document.getElementById('modal');
const details = document.getElementById('details');
const comment = document.getElementById('comment');
const reply = document.getElementById('reply');
const toggleBtn = document.getElementById('toggleBtn');
const modalError = document.getElementById('modalError');

let rows = [];
let currentHidden = '';
let currentPage = 1;
let lastPage = 1;
let selected = null;
let pageErrorKey = null;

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
        td.textContent = content;
    }
    return td;
}

function stacked(main, sub) {
    const box = el('div');
    box.append(el('strong', '', main), el('small', 'cell-sub', sub));
    return box;
}

function starsNode(count) {
    const box = el('span', 'stars');
    box.setAttribute('aria-label', count + ' / 5');
    box.append(
        el('span', 'stars__on', '★'.repeat(count)),
        el('span', 'stars__off', '★'.repeat(5 - count))
    );
    return box;
}

function formatDate(value) {
    return value ? new Date(value).toLocaleDateString(getLang()) : '-';
}

function visibilityBadge(review) {
    return el(
        'span',
        'badge ' + (review.is_hidden ? 'badge--rejected' : 'badge--active'),
        t(review.is_hidden ? 'reviews.hidden' : 'reviews.visible')
    );
}

function showPageError(key) {
    pageErrorKey = key;
    pageError.textContent = t(key);
    pageError.hidden = false;
}

function hidePageError() {
    pageErrorKey = null;
    pageError.hidden = true;
}

function renderRows() {
    tbody.replaceChildren();
    emptyMsg.hidden = rows.length > 0;

    rows.forEach((r) => {
        const button = el('button', 'btn btn--ghost', t('common.view'));
        button.type = 'button';
        button.addEventListener('click', () => openModal(r));

        const tr = el('tr', r.is_hidden ? 'row-muted' : '');
        tr.append(
            cell(r.id),
            cell(stacked(r.parent?.name ?? '-', r.nursery?.name ?? '-')),
            cell(starsNode(r.stars)),
            cell(el('div', 'cell-clip', r.comment || '-')),
            cell(visibilityBadge(r)),
            cell(formatDate(r.created_at)),
            cell(button)
        );
        tbody.appendChild(tr);
    });
}

function renderPager() {
    pageInfo.textContent = currentPage + ' / ' + lastPage;
    prevBtn.disabled = currentPage <= 1;
    nextBtn.disabled = currentPage >= lastPage;
}

async function load(page = 1) {
    hidePageError();

    const query = new URLSearchParams({
        page
    });
    if (starsFilter.value) query.set('stars', starsFilter.value);
    if (currentHidden) query.set('hidden', currentHidden);

    if (searchInput.value.trim()) {
        query.set('search', searchInput.value.trim());
    }

    const {
        ok,
        data
    } = await apiFetch('/admin/reviews?' + query);

    if (!ok) {
        showPageError('common.error');
        return;
    }

    rows = data.data;
    currentPage = data.current_page;
    lastPage = data.last_page;
    renderRows();
    renderPager();
}

function addDetail(labelKey, value) {
    const dd = el('dd');
    if (value instanceof Node) {
        dd.appendChild(value);
    } else {
        dd.textContent = value ?? '-';
    }
    details.append(el('dt', '', t(labelKey)), dd);
}

function renderDetails() {
    details.replaceChildren();
    const r = selected;

    addDetail('reviews.col.id', r.id);
    addDetail('reviews.col.parent', r.parent?.name);
    addDetail('reviews.col.nursery', r.nursery?.name);
    addDetail('reviews.col.stars', starsNode(r.stars));
    addDetail('reviews.col.status', visibilityBadge(r));
    addDetail('reviews.col.date', formatDate(r.created_at));

    comment.textContent = r.comment || t('reviews.noComment');
    reply.textContent = r.reply || t('reviews.noReply');

    toggleBtn.textContent = t(r.is_hidden ? 'reviews.show' : 'reviews.hide');
    toggleBtn.className = 'btn' + (r.is_hidden ? '' : ' btn--danger');
}

function openModal(review) {
    selected = review;
    modalError.hidden = true;
    renderDetails();
    modal.hidden = false;
}

function closeModal() {
    modal.hidden = true;
    selected = null;
}

async function toggleVisibility() {
    const hide = !selected.is_hidden;

    if (!await confirmAction(hide ? 'reviews.confirmHide' : 'reviews.confirmShow', hide)) return;

    modalError.hidden = true;
    toggleBtn.disabled = true;

    const {
        ok
    } = await apiFetch(`/admin/reviews/${selected.id}/visibility`, {
        method: 'PATCH',
        body: JSON.stringify({
            is_hidden: hide
        }),
    });

    toggleBtn.disabled = false;

    if (!ok) {
        modalError.textContent = t('common.error');
        modalError.hidden = false;
        return;
    }

    flash(hide ? 'flash.reviewHidden' : 'flash.reviewShown');
    closeModal();
    load(currentPage);
}

tabs.forEach((tab) => {
    tab.addEventListener('click', () => {
        currentHidden = tab.dataset.hidden;
        tabs.forEach((item) => item.classList.toggle('is-active', item === tab));
        load(1);
    });
});

starsFilter.addEventListener('change', () => load(1));
prevBtn.addEventListener('click', () => load(currentPage - 1));
nextBtn.addEventListener('click', () => load(currentPage + 1));
toggleBtn.addEventListener('click', toggleVisibility);
document.getElementById('closeModal').addEventListener('click', closeModal);
modal.addEventListener('click', (e) => {
    if (e.target === modal) closeModal();
});

function applySearchPlaceholder() {
    searchInput.placeholder = t('reviews.search');
}

filterForm.addEventListener('submit', (e) => {
    e.preventDefault();
    load(1);
});

document.addEventListener('langchange', () => {
    applySearchPlaceholder();
    renderRows();
    if (selected) renderDetails();
    if (pageErrorKey) pageError.textContent = t(pageErrorKey);
    if (!modalError.hidden) modalError.textContent = t('common.error');
});

applySearchPlaceholder();
load(1);
</script>
@endpush