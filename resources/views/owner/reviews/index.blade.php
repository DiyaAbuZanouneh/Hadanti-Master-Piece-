@extends('owner.layouts.app')

@section('title_key', 'owner.nav.reviews')

@section('content')
<div class="alert" id="pageError" hidden></div>

<div class="card" id="noNursery" hidden>
    <p class="muted" data-i18n="owner.reviews.noNursery"></p>
    <a href="/owner" class="btn" data-i18n="owner.nav.nursery"></a>
</div>

<div class="card" id="listCard" hidden>
    <div class="card__head">
        <h2 class="chart__title" data-i18n="owner.reviews.listTitle"></h2>
        <strong id="average"></strong>
    </div>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th data-i18n="owner.reviews.parent"></th>
                    <th data-i18n="owner.reviews.stars"></th>
                    <th data-i18n="owner.reviews.comment"></th>
                    <th data-i18n="owner.reviews.reply"></th>
                </tr>
            </thead>
            <tbody id="tbody"></tbody>
        </table>
    </div>

    <p class="muted" id="emptyMsg" data-i18n="owner.reviews.empty" hidden></p>

    <div class="pagination">
        <button type="button" id="prevBtn" class="btn btn--ghost" data-i18n="common.prev"></button>
        <span id="pageInfo"></span>
        <button type="button" id="nextBtn" class="btn btn--ghost" data-i18n="common.next"></button>
    </div>
</div>

<div class="modal" id="modal" hidden>
    <form class="modal__box" id="form">
        <div class="modal__head">
            <h2 data-i18n="owner.reviews.replyTitle"></h2>
            <button type="button" id="closeModal" class="btn btn--ghost">✕</button>
        </div>

        <p class="muted" id="modalInfo"></p>

        <div class="form-group">
            <label for="replyInput" data-i18n="owner.reviews.reply"></label>
            <textarea id="replyInput" class="input" rows="4" maxlength="1000" required></textarea>
            <small class="cell-sub" data-i18n="owner.reviews.onceHint"></small>
        </div>

        <div class="alert" id="modalError" hidden></div>

        <div class="modal__actions">
            <button type="submit" id="saveBtn" class="btn" data-i18n="common.save"></button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
const pageError = document.getElementById('pageError');
const noNursery = document.getElementById('noNursery');
const listCard = document.getElementById('listCard');
const tbody = document.getElementById('tbody');
const emptyMsg = document.getElementById('emptyMsg');
const prevBtn = document.getElementById('prevBtn');
const nextBtn = document.getElementById('nextBtn');
const pageInfo = document.getElementById('pageInfo');
const modal = document.getElementById('modal');
const form = document.getElementById('form');
const replyInput = document.getElementById('replyInput');
const saveBtn = document.getElementById('saveBtn');
const modalError = document.getElementById('modalError');

let rows = [];
let average = 0;
let currentPage = 1;
let lastPage = 1;
let selected = null;
let pageErrorKey = null;
let modalErrorKey = null;

function showPageError(key) {
    pageErrorKey = key;
    pageError.textContent = t(key);
    pageError.hidden = false;
}

function showModalError(key) {
    modalErrorKey = key;
    modalError.textContent = t(key);
    modalError.hidden = false;
}

function hideModalError() {
    modalErrorKey = null;
    modalError.hidden = true;
}

// The parent changed the review after publishing; a reply written before that may no longer fit
function editedCell(review, stars) {
    if (!review.edited_at) return stars;

    const box = el('div');
    box.append(
        stars,
        el('small', 'cell-sub', t('owner.reviews.edited') + ' · ' + formatDate(review.edited_at))
    );

    if (review.replied_at && new Date(review.edited_at) > new Date(review.replied_at)) {
        box.appendChild(el('small', 'cell-sub', t('owner.reviews.editedAfterReply')));
    }

    return box;
}

function replyCell(review) {
    if (review.reply) return stacked(review.reply, formatDate(review.replied_at));

    const btn = el('button', 'btn', t('owner.reviews.replyBtn'));
    btn.type = 'button';
    btn.addEventListener('click', () => openModal(review));
    return btn;
}

function renderRows() {
    tbody.replaceChildren();
    emptyMsg.hidden = rows.length > 0;
    document.getElementById('average').textContent = rows.length ? `★ ${average}` : '';

    rows.forEach((review) => {
        const tr = el('tr');
        tr.append(
            cell(stacked(review.parent.name, formatDate(review.created_at))),
            cell(editedCell(review, '★'.repeat(review.stars) + '☆'.repeat(5 - review.stars))),
            cell(review.comment),
            cell(replyCell(review))
        );
        tbody.appendChild(tr);
    });

    pageInfo.textContent = currentPage + ' / ' + lastPage;
    prevBtn.disabled = currentPage <= 1;
    nextBtn.disabled = currentPage >= lastPage;
}

async function load(page = 1) {
    const clearSkeleton = skeletonRows(document.getElementById('tbody'));
    const {
        ok,
        data
    } = await apiFetch('/owner/reviews?page=' + page);
    clearSkeleton();

    if (!ok) {
        showPageError('common.error');
        return;
    }

    noNursery.hidden = data.has_nursery;
    listCard.hidden = !data.has_nursery;
    if (!data.has_nursery) return;

    rows = data.reviews.data;
    average = data.average;
    currentPage = data.reviews.current_page;
    lastPage = data.reviews.last_page;
    renderRows();
}

function openModal(review) {
    selected = review;
    replyInput.value = '';
    document.getElementById('modalInfo').textContent = review.comment ?? '';
    hideModalError();
    modal.hidden = false;
    replyInput.focus();
}

function closeModal() {
    modal.hidden = true;
}

form.addEventListener('submit', async (e) => {
    e.preventDefault();
    hideModalError();
    saveBtn.disabled = true;

    const {
        ok,
        status
    } = await apiFetch(`/owner/reviews/${selected.id}/reply`, {
        method: 'POST',
        body: JSON.stringify({
            reply: replyInput.value.trim()
        }),
    });

    saveBtn.disabled = false;

    if (!ok) {
        if (status === 409) showModalError('owner.error.replied');
        else showModalError(status === 422 ? 'owner.error.validation' : 'common.error');
        return;
    }

    flash('owner.flash.replied');
    closeModal();
    load(currentPage);
});

prevBtn.addEventListener('click', () => load(currentPage - 1));
nextBtn.addEventListener('click', () => load(currentPage + 1));
document.getElementById('closeModal').addEventListener('click', closeModal);
modal.addEventListener('click', (e) => {
    if (e.target === modal) closeModal();
});

document.addEventListener('langchange', () => {
    renderRows();
    if (pageErrorKey) pageError.textContent = t(pageErrorKey);
    if (modalErrorKey) modalError.textContent = t(modalErrorKey);
});

load();
</script>
@endpush