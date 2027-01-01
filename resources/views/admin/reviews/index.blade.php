@extends('admin.layouts.app')

@section('title_key', 'reviews.title')

@section('content')
@include('admin.partials.stat-cards', ['cards' => [
    ['total' => 'reviews', 'label' => 'reviews', 'icon' => 'chat', 'tone' => 'blue'],
    ['total' => 'average_rating', 'label' => 'rating', 'icon' => 'star', 'tone' => 'amber'],
    ['total' => 'hidden_reviews', 'label' => 'hiddenReviews', 'icon' => 'file', 'tone' => 'red'],
]])

<div class="card">
    <div class="card__head">
        <h2 class="chart__title">
            <span data-i18n="reviews.listTitle"></span>
            <span class="count-chip" id="totalCount" hidden></span>
        </h2>
    </div>

    <div class="list-bar">
        <div class="tabs" id="tabs">
            <button type="button" class="tab is-active" data-hidden="" data-i18n="status.all"></button>
            <button type="button" class="tab" data-hidden="0" data-i18n="reviews.visible"></button>
            <button type="button" class="tab" data-hidden="1" data-i18n="reviews.hidden"></button>
        </div>

        <form class="toolbar toolbar--row" id="filterForm">
            <div class="toolbar--search">
                <input type="search" id="searchInput" class="input toolbar__search" maxlength="100">
            </div>

            <div class="toolbar__field">
                <label for="starsFilter" data-i18n="reviews.col.stars"></label>
                <select id="starsFilter" class="input input--auto">
                    <option value="" data-i18n="status.all"></option>
                    <option value="5">★ 5</option>
                    <option value="4">★ 4</option>
                    <option value="3">★ 3</option>
                    <option value="2">★ 2</option>
                    <option value="1">★ 1</option>
                </select>
            </div>

            <button type="submit" class="btn" data-i18n="common.search" hidden></button>
        </form>
    </div>

    <div class="alert" id="pageError" hidden></div>

    <div class="n-grid" id="tbody"></div>

    <p class="muted" id="emptyMsg" data-i18n="reviews.empty" hidden></p>

    <div class="pagination">
        <button type="button" id="prevBtn" class="btn btn--ghost" data-i18n="common.prev"></button>
        <span id="pageInfo"></span>
        <button type="button" id="nextBtn" class="btn btn--ghost" data-i18n="common.next"></button>
    </div>
</div>

<div class="modal modal--page" id="modal" hidden>
    <div class="modal__box modal__box--wide">
        <div class="modal__head">
            <h2 data-i18n="reviews.details"></h2>
            <button type="button" id="closeModal" class="btn btn--ghost">✕</button>
        </div>

        <div class="nd-hero" id="ndHero" hidden></div>

        <div class="review-texts">
            <div>
                <div class="details__section details__section--block" data-i18n="reviews.comment"></div>
                <p class="ticket-text" id="comment"></p>
            </div>
            <div>
                <div class="details__section details__section--block" data-i18n="reviews.reply"></div>
                <p class="ticket-text" id="reply"></p>
            </div>
        </div>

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

function starsNode(count) {
    const box = el('span', 'stars');
    box.setAttribute('aria-label', count + ' / 5');
    box.append(
        el('span', 'stars__on', '★'.repeat(count)),
        el('span', 'stars__off', '★'.repeat(5 - count))
    );
    return box;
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
        const avatar = el('div', 'n-card__avatar', (r.parent?.name ?? '?').trim().charAt(0).toUpperCase());

        const title = el('div', 'n-card__title');
        title.append(el('h3', '', r.parent?.name ?? '-'), el('span', 'n-card__region', r.nursery?.name ?? '-'));

        const top = el('div', 'n-card__top');
        top.append(avatar, title, visibilityBadge(r));

        const rating = el('div', 'n-card__rating');
        rating.append(
            starsNode(r.stars),
            el('small', 'cell-sub', formatDate(r.created_at) + (r.edited_at ? ' · ' + t('reviews.edited') : ''))
        );

        const quote = el('p', 'n-card__quote' + (r.comment ? '' : ' is-empty'), r.comment || t('reviews.noComment'));

        const button = el('button', 'btn btn--ghost', t('common.view'));
        button.type = 'button';
        button.addEventListener('click', () => openModal(r));

        const actions = el('div', 'actions n-card__actions');
        actions.appendChild(button);

        // hidden reviews are grey, visible ones green
        const card = el('article', 'n-card n-card--' + (r.is_hidden ? 'suspended' : 'approved'));
        card.append(top, rating, quote);

        if (r.reply) {
            card.appendChild(el('div', 'n-card__reply', t('reviews.reply') + ': ' + r.reply));
        }

        card.appendChild(actions);

        // a click anywhere on the card, except on its button, opens the details
        card.addEventListener('click', (e) => {
            if (!e.target.closest('button, a')) openModal(r);
        });

        tbody.appendChild(card);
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

    // the last row of a page may just have left this tab
    if (!data.data.length && data.current_page > data.last_page) {
        load(data.last_page);
        return;
    }

    rows = data.data;
    tabs.forEach((tab) => { tab.dataset.count = data.counts[tab.dataset.hidden || 'all'] ?? 0; });
    currentPage = data.current_page;
    lastPage = data.last_page;

    const totalCount = document.getElementById('totalCount');
    totalCount.textContent = data.total ?? rows.length;
    totalCount.hidden = false;

    renderRows();
    renderPager();
}

// Who wrote it, for which nursery, the stars and whether it is shown
function renderHero(r) {
    const ndHero = document.getElementById('ndHero');
    ndHero.className = 'nd-hero n-card--' + (r.is_hidden ? 'suspended' : 'approved');

    const avatar = el('div', 'n-card__avatar', (r.parent?.name ?? '?').trim().charAt(0).toUpperCase());

    const title = el('div', 'n-card__title');
    title.append(el('h3', '', r.parent?.name ?? '-'), el('span', 'n-card__region', r.nursery?.name ?? '-'));

    const chips = el('div', 'nd-hero__chips');
    chips.append(starsNode(r.stars), el('span', 'nd-chip', '#' + r.id), el('span', 'nd-chip', formatDate(r.created_at)));

    const main = el('div', 'nd-hero__main');
    main.append(title, chips);

    ndHero.replaceChildren(avatar, main, visibilityBadge(r));
    ndHero.hidden = false;
}

function renderDetails() {
    const r = selected;

    renderHero(r);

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