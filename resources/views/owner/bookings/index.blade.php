@extends('owner.layouts.app')

@section('title_key', 'owner.nav.bookings')

@section('content')
<div class="alert" id="pageError" hidden></div>

<div class="card" id="noNursery" hidden>
    <p class="muted" data-i18n="owner.bookings.noNursery"></p>
    <a href="/owner" class="btn" data-i18n="owner.nav.nursery"></a>
</div>

<div class="card" id="listCard" hidden>
    <div class="card__head">
        <h2 class="chart__title" data-i18n="owner.bookings.listTitle"></h2>
        <div class="tabs" id="tabs">
            <button type="button" class="tab is-active" data-status="" data-i18n="status.all"></button>
            <button type="button" class="tab" data-status="pending" data-i18n="status.pending"></button>
            <button type="button" class="tab" data-status="accepted" data-i18n="status.accepted"></button>
            <button type="button" class="tab" data-status="paid" data-i18n="status.paid"></button>
            <button type="button" class="tab" data-status="rejected" data-i18n="status.rejected"></button>
            <button type="button" class="tab" data-status="expired" data-i18n="status.expired"></button>
            <button type="button" class="tab" data-status="cancelled" data-i18n="status.cancelled"></button>
            <button type="button" class="tab" data-status="completed" data-i18n="status.completed"></button>
        </div>
    </div>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th data-i18n="owner.bookings.child"></th>
                    <th data-i18n="owner.bookings.parent"></th>
                    <th data-i18n="owner.bookings.period"></th>
                    <th data-i18n="owner.bookings.price"></th>
                    <th data-i18n="owner.bookings.classroom"></th>
                    <th data-i18n="ageGroups.col.status"></th>
                    <th data-i18n="nurseries.col.actions"></th>
                </tr>
            </thead>
            <tbody id="tbody"></tbody>
        </table>
    </div>

    <p class="muted" id="emptyMsg" data-i18n="owner.bookings.empty" hidden></p>

    <div class="pagination">
        <button type="button" id="prevBtn" class="btn btn--ghost" data-i18n="common.prev"></button>
        <span id="pageInfo"></span>
        <button type="button" id="nextBtn" class="btn btn--ghost" data-i18n="common.next"></button>
    </div>
</div>

<div class="card" id="suspendedCard" hidden>
    <h2 class="chart__title" data-i18n="owner.suspended.title"></h2>
    <p class="info-note" data-i18n="owner.suspended.note"></p>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th data-i18n="owner.bookings.child"></th>
                    <th data-i18n="owner.bookings.parent"></th>
                    <th data-i18n="owner.bookings.classroom"></th>
                    <th data-i18n="owner.suspended.since"></th>
                    <th data-i18n="nurseries.col.actions"></th>
                </tr>
            </thead>
            <tbody id="suspendedBody"></tbody>
        </table>
    </div>
</div>

<div class="modal" id="modal" hidden>
    <form class="modal__box" id="form">
        <div class="modal__head">
            <h2 id="modalTitle"></h2>
            <button type="button" id="closeModal" class="btn btn--ghost">✕</button>
        </div>

        <p class="muted" id="modalInfo"></p>

        <div class="form-group" id="classroomGroup">
            <label for="classroomInput" data-i18n="owner.bookings.classroom"></label>
            <select id="classroomInput" class="input"></select>
        </div>

        <div class="form-group" id="reasonGroup">
            <label for="reasonInput" data-i18n="owner.bookings.reason"></label>
            <textarea id="reasonInput" class="input" rows="3" maxlength="1000"></textarea>
        </div>

        <div class="alert" id="modalError" hidden></div>

        <div class="modal__actions">
            <button type="submit" id="saveBtn" class="btn"></button>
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
const tabs = document.querySelectorAll('#tabs .tab');
const prevBtn = document.getElementById('prevBtn');
const nextBtn = document.getElementById('nextBtn');
const pageInfo = document.getElementById('pageInfo');
const modal = document.getElementById('modal');
const form = document.getElementById('form');
const classroomInput = document.getElementById('classroomInput');
const reasonInput = document.getElementById('reasonInput');
const saveBtn = document.getElementById('saveBtn');
const modalError = document.getElementById('modalError');

let rows = [];
let suspended = [];
let classrooms = [];
let currentStatus = '';
let currentPage = 1;
let lastPage = 1;
let selected = null;
let action = null;
let pageErrorKey = null;
let modalErrorKey = null;
let latestLoad = 0;
let snapshot = '';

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

function ageInMonths(birthDate) {
    const birth = new Date(birthDate);
    const now = new Date();
    const months = (now.getFullYear() - birth.getFullYear()) * 12 + now.getMonth() - birth.getMonth();
    return now.getDate() < birth.getDate() ? months - 1 : months;
}

function childAge(child) {
    return t('owner.bookings.age').replace('{months}', ageInMonths(child.birth_date));
}

function periodText(b) {
    const start = formatDate(b.start_date);
    return b.type === 'daily' ? start : `${start} → ${formatDate(b.end_date)}`;
}

function actionButton(textKey, className, handler) {
    const btn = el('button', className, t(textKey));
    btn.type = 'button';
    btn.addEventListener('click', handler);
    return btn;
}

function renderRows() {
    tbody.replaceChildren();
    emptyMsg.hidden = rows.length > 0;

    rows.forEach((b) => {
        const actions = el('div', 'actions');

        if (b.status === 'pending') {
            actions.append(
                actionButton('owner.bookings.accept', 'btn', () => openModal(b, 'accept')),
                actionButton('owner.bookings.reject', 'btn btn--danger', () => openModal(b, 'reject'))
            );
        }

        // The nursery can still cancel what it accepted; the unused part is refunded
        if (['accepted', 'paid'].includes(b.status)) {
            actions.append(
                actionButton('owner.bookings.move', 'btn btn--ghost', () => openModal(b, 'move')),
                actionButton('owner.bookings.cancel', 'btn btn--danger', () => openModal(b, 'cancel'))
            );
        }

        const tr = el('tr');
        tr.append(
            cell(stacked(b.child.name, childAge(b.child))),
            cell(stacked(b.parent.name, b.parent.phone ?? '-')),
            cell(stacked(t('bookings.type.' + b.type), periodText(b))),
            cell(b.price),
            cell(b.classroom?.name),
            cell(statusBadge(b.status)),
            cell(actions)
        );
        tbody.appendChild(tr);
    });

    pageInfo.textContent = currentPage + ' / ' + lastPage;
    prevBtn.disabled = currentPage <= 1;
    nextBtn.disabled = currentPage >= lastPage;
}

function renderSuspended() {
    document.getElementById('suspendedCard').hidden = suspended.length === 0;

    document.getElementById('suspendedBody').replaceChildren(...suspended.map((b) => {
        const tr = el('tr');
        tr.append(
            cell(b.child.name),
            cell(stacked(b.parent.name, b.parent.phone ?? '-')),
            cell(b.classroom?.name),
            cell(formatDate(b.updated_at)),
            cell(actionButton('owner.suspended.remove', 'btn btn--danger', () => removeChild(b)))
        );
        return tr;
    }));
}

async function removeChild(booking) {
    if (!await confirmAction('owner.suspended.confirm', true)) return;

    const {
        ok
    } = await apiFetch(`/owner/bookings/${booking.id}/remove`, {
        method: 'POST'
    });

    if (ok) flash('owner.suspended.removed');
    else showPageError('common.error');

    load(currentPage);
}

// silent is the background refresh: no placeholders, no errors, and no redraw without a change
async function load(page = 1, silent = false) {
    const request = ++latestLoad;
    const clearSkeleton = silent ? () => {} : skeletonRows(tbody);
    const params = new URLSearchParams({
        page
    });
    if (currentStatus) params.set('status', currentStatus);

    const {
        ok,
        data
    } = await apiFetch('/owner/bookings?' + params);

    clearSkeleton();

    // another tab or page was asked for in the meantime
    if (request !== latestLoad) return;

    if (!ok) {
        if (!silent) showPageError('common.error');
        return;
    }

    const fresh = JSON.stringify(data);
    if (silent && (pageBusy() || fresh === snapshot)) return;
    snapshot = fresh;

    noNursery.hidden = data.has_nursery;
    listCard.hidden = !data.has_nursery;
    if (!data.has_nursery) return;

    rows = data.bookings.data;
    currentPage = data.bookings.current_page;
    lastPage = data.bookings.last_page;
    classrooms = data.classrooms;
    suspended = data.suspended;
    renderRows();
    renderSuspended();
}

// accept, reject and cancel share one form
const MODAL_TEXTS = {
    accept: ['owner.bookings.acceptTitle', 'owner.bookings.accept'],
    reject: ['owner.bookings.rejectTitle', 'owner.bookings.reject'],
    cancel: ['owner.bookings.cancelTitle', 'owner.bookings.cancel'],
    move: ['owner.bookings.moveTitle', 'owner.bookings.moveSave'],
};

function setModalTexts() {
    const info = [selected.child.name, childAge(selected.child), selected.child.notes];
    if (action === 'cancel') info.push(t('owner.bookings.cancelNote'));

    document.getElementById('modalTitle').textContent = t(MODAL_TEXTS[action][0]);
    document.getElementById('modalInfo').textContent = info.filter(Boolean).join(' · ');
    saveBtn.textContent = t(MODAL_TEXTS[action][1]);
}

function openModal(booking, type) {
    selected = booking;
    action = type;

    // Accept and move both pick a classroom
    const accept = ['accept', 'move'].includes(type);
    document.getElementById('classroomGroup').hidden = !accept;
    document.getElementById('reasonGroup').hidden = accept;
    classroomInput.required = accept;
    reasonInput.required = !accept;
    saveBtn.className = type === 'cancel' || type === 'reject' ? 'btn btn--danger' : 'btn';

    classroomInput.replaceChildren(
        ...classrooms.map((c) => {
            const option = new Option(`${c.name} (${c.capacity})`, c.id);
            // The current classroom is not a target of a move
            option.disabled = type === 'move' && c.id === booking.classroom_id;
            return option;
        })
    );
    if (type === 'move') classroomInput.value = classrooms.find((c) => c.id !== booking.classroom_id)?.id ?? '';
    reasonInput.value = '';

    hideModalError();
    if (accept && !classrooms.length) showModalError('owner.bookings.noClassrooms');
    setModalTexts();
    modal.hidden = false;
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
        status,
        data
    } = await apiFetch(`/owner/bookings/${selected.id}/${action}`, {
        method: 'POST',
        body: JSON.stringify(['accept', 'move'].includes(action) ? {
            classroom_id: Number(classroomInput.value)
        } : {
            reason: reasonInput.value.trim()
        }),
    });

    saveBtn.disabled = false;


    if (!ok) {
        const codeKeys = {
            age_mismatch: 'owner.error.ageMismatch',
            classroom_full: 'owner.error.classroomFull',
            not_pending: 'owner.error.notPending',
            nursery_inactive: 'owner.error.nurseryInactive',
            not_cancellable: 'owner.error.notCancellable',
            not_movable: 'owner.error.notMovable',
            same_classroom: 'owner.error.sameClassroom',
            payment_unavailable: 'owner.error.paymentUnavailable',
        };
        const fallback = status === 422 ? 'owner.error.validation' : 'common.error';

        showModalError(codeKeys[data.code] ?? fallback);
        return;
    }


    flash({
        accept: 'owner.flash.bookingAccepted',
        reject: 'owner.flash.bookingRejected',
        cancel: 'owner.flash.bookingCancelled',
        move: 'owner.flash.bookingMoved',
    }[action]);
    closeModal();
    load(currentPage);
});

tabs.forEach((tab) => {
    tab.addEventListener('click', () => {
        currentStatus = tab.dataset.status;
        tabs.forEach((item) => item.classList.toggle('is-active', item === tab));
        load();
    });
});

prevBtn.addEventListener('click', () => load(currentPage - 1));
nextBtn.addEventListener('click', () => load(currentPage + 1));
document.getElementById('closeModal').addEventListener('click', closeModal);
modal.addEventListener('click', (e) => {
    if (e.target === modal) closeModal();
});

document.addEventListener('langchange', () => {
    renderRows();
    renderSuspended();
    if (!modal.hidden) setModalTexts();
    if (pageErrorKey) pageError.textContent = t(pageErrorKey);
    if (modalErrorKey) modalError.textContent = t(modalErrorKey);
});

load().then(() => smartReload(() => load(currentPage, true)));
</script>
@endpush