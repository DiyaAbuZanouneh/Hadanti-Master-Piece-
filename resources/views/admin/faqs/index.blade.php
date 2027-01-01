@extends('admin.layouts.app')

@section('title_key', 'faqs.title')

@section('content')
<div class="stats-grid stats-grid--kpi">
    <div class="stat stat--blue">
        <div class="stat__head">
            <span class="stat__icon" style="--icon: var(--i-clipboard)"></span>
            <span class="stat__label" data-i18n="faqs.stats.total"></span>
        </div>
        <div class="stat__value" id="statTotal">-</div>
    </div>
    <div class="stat stat--green">
        <div class="stat__head">
            <span class="stat__icon" style="--icon: var(--i-smile)"></span>
            <span class="stat__label" data-i18n="faqs.stats.active"></span>
        </div>
        <div class="stat__value" id="statActive">-</div>
    </div>
    <div class="stat stat--amber">
        <div class="stat__head">
            <span class="stat__icon" style="--icon: var(--i-file)"></span>
            <span class="stat__label" data-i18n="faqs.stats.hidden"></span>
        </div>
        <div class="stat__value" id="statHidden">-</div>
    </div>
</div>

<div class="modal modal--inline" id="modal" hidden>
    <form class="modal__box" id="form">
        <div class="modal__head">
            <h2 id="modalTitle"></h2>
            <button type="button" id="closeModal" class="btn btn--ghost">✕</button>
        </div>

        <div class="form-group">
            <label for="categoryInput" data-i18n="faqs.category"></label>
            <select id="categoryInput" class="input" required>
                <option value="parents" data-i18n="faqs.cat.parents"></option>
                <option value="nurseries" data-i18n="faqs.cat.nurseries"></option>
                <option value="payment" data-i18n="faqs.cat.payment"></option>
            </select>
        </div>

        <div class="form-group">
            <label for="orderInput" data-i18n="faqs.order"></label>
            <input type="number" id="orderInput" class="input" min="0" max="1000" step="1" required>
        </div>

        <div class="form-group">
            <label for="questionArInput" data-i18n="faqs.questionAr"></label>
            <input type="text" id="questionArInput" class="input" maxlength="255" dir="rtl" required>
        </div>

        <div class="form-group">
            <label for="questionEnInput" data-i18n="faqs.questionEn"></label>
            <input type="text" id="questionEnInput" class="input" maxlength="255" dir="ltr" required>
        </div>

        <div class="form-group">
            <label for="answerArInput" data-i18n="faqs.answerAr"></label>
            <textarea id="answerArInput" class="input" rows="3" maxlength="2000" dir="rtl" required></textarea>
        </div>

        <div class="form-group">
            <label for="answerEnInput" data-i18n="faqs.answerEn"></label>
            <textarea id="answerEnInput" class="input" rows="3" maxlength="2000" dir="ltr" required></textarea>
        </div>

        <div class="form-group form-check">
            <label>
                <input type="checkbox" id="activeInput" checked>
                <span data-i18n="faqs.active"></span>
            </label>
        </div>

        <div class="alert" id="modalError" hidden></div>

        <div class="modal__actions">
            <button type="submit" id="saveBtn" class="btn" data-i18n="common.save"></button>
        </div>
    </form>
</div>

<div class="card">
    <div class="card__head">
        <h2 class="chart__title">
            <span data-i18n="faqs.listTitle"></span>
            <span class="count-chip" id="totalCount" hidden></span>
        </h2>
    </div>

    <div class="list-bar">
        <div class="tabs" id="tabs">
            <button type="button" class="tab is-active" data-filter="" data-i18n="status.all"></button>
            <button type="button" class="tab" data-filter="active" data-i18n="status.active"></button>
            <button type="button" class="tab" data-filter="inactive" data-i18n="status.inactive"></button>
        </div>
        <button type="button" id="addBtn" class="btn btn--add list-bar__add" data-i18n="faqs.add"></button>
    </div>

    <div class="alert" id="pageError" hidden></div>

    <div class="table-wrap table-wrap--paged">
        <table class="table">
            <thead>
                <tr>
                    <th data-i18n="faqs.col.order"></th>
                    <th data-i18n="faqs.col.question"></th>
                    <th data-i18n="faqs.category"></th>
                    <th data-i18n="faqs.col.status"></th>
                    <th data-i18n="nurseries.col.actions"></th>
                </tr>
            </thead>
            <tbody id="tbody"></tbody>
        </table>
    </div>

    <p class="muted" id="emptyMsg" data-i18n="faqs.empty" hidden></p>

    <div class="pagination" id="pager" hidden>
        <button type="button" id="prevBtn" class="btn btn--ghost" data-i18n="common.prev"></button>
        <span id="pageInfo"></span>
        <button type="button" id="nextBtn" class="btn btn--ghost" data-i18n="common.next"></button>
    </div>
</div>

@endsection

@push('scripts')
<script>
const tbody = document.getElementById('tbody');
const emptyMsg = document.getElementById('emptyMsg');
const tabs = document.querySelectorAll('#tabs .tab');
const pageError = document.getElementById('pageError');
const modal = document.getElementById('modal');
const form = document.getElementById('form');
const modalTitle = document.getElementById('modalTitle');
const categoryInput = document.getElementById('categoryInput');
const questionArInput = document.getElementById('questionArInput');
const questionEnInput = document.getElementById('questionEnInput');
const answerArInput = document.getElementById('answerArInput');
const answerEnInput = document.getElementById('answerEnInput');
const orderInput = document.getElementById('orderInput');
const activeInput = document.getElementById('activeInput');
const saveBtn = document.getElementById('saveBtn');
const modalError = document.getElementById('modalError');

const PER_PAGE = 6;
let rows = [];
let currentPage = 1;
let currentFilter = '';
let editingId = null;
let pageErrorKey = null;
let modalErrorKey = null;

function showPageError(key) {
    pageErrorKey = key;
    pageError.textContent = t(key);
    pageError.hidden = false;
}

function hidePageError() {
    pageErrorKey = null;
    pageError.hidden = true;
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

function actionButton(textKey, className, handler) {
    const btn = el('button', className, t(textKey));
    btn.type = 'button';
    btn.addEventListener('click', handler);
    return btn;
}

function renderStats() {
    document.getElementById('statTotal').textContent = rows.length;
    document.getElementById('statActive').textContent = rows.filter((f) => f.is_active).length;
    document.getElementById('statHidden').textContent = rows.filter((f) => !f.is_active).length;

    const totalCount = document.getElementById('totalCount');
    totalCount.textContent = rows.length;
    totalCount.hidden = false;
}

function renderRows() {
    tabs.forEach((tab) => {
        const wanted = tab.dataset.filter;
        tab.dataset.count = rows.filter((f) => !wanted || f.is_active === (wanted === 'active')).length;
    });
    const visible = rows.filter((f) => !currentFilter || f.is_active === (currentFilter === 'active'));
    const lang = getLang();

    tbody.replaceChildren();
    emptyMsg.hidden = visible.length > 0;

    // the list arrives whole, so it is cut into pages here
    const lastPage = Math.max(1, Math.ceil(visible.length / PER_PAGE));
    currentPage = Math.min(currentPage, lastPage);
    document.getElementById('pager').hidden = lastPage === 1;
    document.getElementById('pageInfo').textContent = currentPage + ' / ' + lastPage;
    document.getElementById('prevBtn').disabled = currentPage === 1;
    document.getElementById('nextBtn').disabled = currentPage === lastPage;

    visible.slice((currentPage - 1) * PER_PAGE, currentPage * PER_PAGE).forEach((f) => {
        const status = f.is_active ? 'active' : 'inactive';

        const actions = el('div', 'actions');
        actions.append(
            actionButton('common.edit', 'btn btn--ghost', () => openModal(f)),
            actionButton('common.delete', 'btn btn--danger', () => remove(f))
        );

        const tr = el('tr');
        tr.append(
            cell(f.sort_order),
            cell(stacked(f['question_' + lang], f['answer_' + lang])),
            cell(t('faqs.cat.' + f.category)),
            cell(el('span', 'badge badge--' + status, t('status.' + status))),
            cell(actions)
        );
        tbody.appendChild(tr);
    });
}

async function load() {
    const clearSkeleton = skeletonRows(document.getElementById('tbody'));
    const { ok, data } = await apiFetch('/admin/faqs');
    clearSkeleton();

    if (!ok) {
        showPageError('common.error');
        return;
    }

    rows = data;
    renderStats();
    renderRows();
}

function setModalTitle() {
    modalTitle.textContent = t(editingId ? 'faqs.edit' : 'faqs.add');
}

function openModal(faq = null) {
    editingId = faq ? faq.id : null;
    categoryInput.value = faq ? faq.category : 'parents';
    questionArInput.value = faq ? faq.question_ar : '';
    questionEnInput.value = faq ? faq.question_en : '';
    answerArInput.value = faq ? faq.answer_ar : '';
    answerEnInput.value = faq ? faq.answer_en : '';
    orderInput.value = faq ? faq.sort_order : rows.length + 1;
    activeInput.checked = faq ? faq.is_active : true;
    hideModalError();
    setModalTitle();
    modal.hidden = false;
    questionArInput.focus();
}

function closeModal() {
    modal.hidden = true;
    editingId = null;
}

async function remove(faq) {
    if (!await confirmAction('faqs.confirmDelete', true)) return;

    hidePageError();

    const { ok } = await apiFetch('/admin/faqs/' + faq.id, { method: 'DELETE' });

    if (!ok) {
        showPageError('common.error');
        return;
    }

    flash('flash.faqDeleted');
    load();
}

form.addEventListener('submit', async (e) => {
    e.preventDefault();
    hideModalError();

    const payload = {
        category: categoryInput.value,
        question_ar: questionArInput.value.trim(),
        question_en: questionEnInput.value.trim(),
        answer_ar: answerArInput.value.trim(),
        answer_en: answerEnInput.value.trim(),
        sort_order: Number(orderInput.value),
        is_active: activeInput.checked,
    };

    saveBtn.disabled = true;

    const { ok, status } = await apiFetch(
        editingId ? '/admin/faqs/' + editingId : '/admin/faqs', {
            method: editingId ? 'PUT' : 'POST',
            body: JSON.stringify(payload),
        }
    );

    saveBtn.disabled = false;

    if (!ok) {
        showModalError(status === 422 ? 'faqs.invalid' : 'common.error');
        return;
    }

    flash(editingId ? 'flash.faqUpdated' : 'flash.faqAdded');
    closeModal();
    load();
});

tabs.forEach((tab) => {
    tab.addEventListener('click', () => {
        currentFilter = tab.dataset.filter;
        currentPage = 1;
        tabs.forEach((item) => item.classList.toggle('is-active', item === tab));
        renderRows();
    });
});

document.getElementById('addBtn').addEventListener('click', () => openModal());
document.getElementById('closeModal').addEventListener('click', closeModal);
modal.addEventListener('click', (e) => {
    if (e.target === modal) closeModal();
});

document.addEventListener('langchange', () => {
    renderRows();
    if (!modal.hidden) setModalTitle();
    if (pageErrorKey) pageError.textContent = t(pageErrorKey);
    if (modalErrorKey) modalError.textContent = t(modalErrorKey);
});

document.getElementById('prevBtn').addEventListener('click', () => { currentPage--; renderRows(); });
document.getElementById('nextBtn').addEventListener('click', () => { currentPage++; renderRows(); });

load();
</script>
@endpush
