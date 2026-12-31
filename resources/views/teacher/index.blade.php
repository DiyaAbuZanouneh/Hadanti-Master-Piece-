@extends('teacher.layouts.app')

@section('title_key', 'teacher.nav.today')

@section('content')
<div class="alert" id="pageError" hidden></div>

<div class="card" id="noClass" hidden>
    <p class="muted" data-i18n="teacher.today.noClass"></p>
</div>

<div class="card" id="classCard" hidden>
    <div class="card__head">
        <h2 class="chart__title" id="className"></h2>
        <span class="muted" id="classInfo"></span>
    </div>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th data-i18n="teacher.today.child"></th>
                    <th data-i18n="teacher.today.notes"></th>
                    <th data-i18n="teacher.attendance.title"></th>
                </tr>
            </thead>
            <tbody id="tbody"></tbody>
        </table>
    </div>

    <p class="muted" id="emptyMsg" data-i18n="teacher.today.empty" hidden></p>
</div>

<div class="modal" id="alertModal" hidden>
    <form class="modal__box" id="alertForm">
        <div class="modal__head">
            <h2 data-i18n="teacher.alert.title"></h2>
            <button type="button" id="closeAlert" class="btn btn--ghost">✕</button>
        </div>

        <p><strong id="alertChild"></strong></p>

        <div class="form-group">
            <label for="alertKind" data-i18n="teacher.alert.kind"></label>
            <select id="alertKind" class="input">
                <option value="fever" data-i18n="teacher.alert.kind.fever"></option>
                <option value="fall" data-i18n="teacher.alert.kind.fall"></option>
                <option value="other" data-i18n="teacher.alert.kind.other"></option>
            </select>
        </div>

        <div class="form-group">
            <label for="alertDetails" data-i18n="teacher.alert.details"></label>
            <textarea id="alertDetails" class="input" rows="3" maxlength="500"></textarea>
        </div>

        <div class="alert" id="alertError" hidden></div>

        <div class="modal__actions">
            <button type="submit" id="alertBtn" class="btn" data-i18n="teacher.alert.send"></button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
const pageError = document.getElementById('pageError');
const noClass = document.getElementById('noClass');
const classCard = document.getElementById('classCard');
const tbody = document.getElementById('tbody');
const emptyMsg = document.getElementById('emptyMsg');

let today = null;
let pageErrorKey = null;

function showPageError(key) {
    pageErrorKey = key;
    pageError.textContent = t(key);
    pageError.hidden = false;
}

function ageText(birthDate) {
    const birth = new Date(birthDate);
    const now = new Date(today.date);
    let months = (now.getFullYear() - birth.getFullYear()) * 12 + now.getMonth() - birth.getMonth();
    if (now.getDate() < birth.getDate()) months -= 1;

    return t('teacher.today.age').replace('{months}', months);
}

function render() {
    if (!today) return;

    noClass.hidden = Boolean(today.classroom);
    classCard.hidden = !today.classroom;
    if (!today.classroom) return;

    document.getElementById('className').textContent = today.classroom.name;
    document.getElementById('classInfo').textContent =
        `${formatDate(today.date)} · ${t('teacher.today.count').replace('{count}', today.children.length)}`;

    tbody.replaceChildren();
    emptyMsg.hidden = today.children.length > 0;

    today.children.forEach((child) => {
        const tr = el('tr');
        tr.append(
            cell(stacked(child.name, ageText(child.birth_date))),
            cell(child.notes),
            cell(attendanceCell(child))
        );
        tbody.appendChild(tr);
    });
}

async function load() {
    const clearSkeleton = skeletonRows(document.getElementById('tbody'));
    const {
        ok,
        data
    } = await apiFetch('/teacher/class');
    clearSkeleton();

    if (!ok) {
        if (data.code === 'password_change_required') location.href = '/teacher/password';
        else showPageError('common.error');
        return;
    }

    today = data;
    render();
}


function actionButton(textKey, className, handler) {
    const btn = el('button', className, t(textKey));
    btn.type = 'button';
    btn.addEventListener('click', handler);
    return btn;
}

// The three attendance calls all return the whole class again
async function mark(childId, path, method, button) {
    pageErrorKey = null;
    pageError.hidden = true;
    button.disabled = true;

    const {
        ok,
        data
    } = await apiFetch(`/teacher/attendance/${childId}${path}`, {
        method
    });

    if (!ok) {
        showPageError('common.error');
        load();
        return;
    }

    today = data;
    render();
}

function attendanceCell(child) {
    const record = child.attendance;
    const actions = el('div', 'actions');

    if (!record) {
        actions.appendChild(actionButton('teacher.attendance.checkIn', 'btn',
            (e) => mark(child.id, '/check-in', 'POST', e.currentTarget)));
        return actions;
    }

    const times = [`${t('teacher.attendance.in')} ${record.check_in.slice(0, 5)}`];
    if (record.check_out) times.push(`${t('teacher.attendance.out')} ${record.check_out.slice(0, 5)}`);
    actions.appendChild(el('span', '', times.join(' · ')));

    if (!record.check_out) {
        actions.appendChild(actionButton('teacher.attendance.checkOut', 'btn',
            (e) => mark(child.id, '/check-out', 'POST', e.currentTarget)));
    }

    actions.appendChild(actionButton('teacher.alert.button', 'btn btn--ghost',
        () => openAlert(child)));

    actions.appendChild(actionButton('teacher.attendance.undo', 'btn btn--ghost',
        (e) => mark(child.id, '', 'DELETE', e.currentTarget)));

    return actions;
}

const alertModal = document.getElementById('alertModal');
const alertForm = document.getElementById('alertForm');
const alertError = document.getElementById('alertError');
const alertKind = document.getElementById('alertKind');
const alertDetails = document.getElementById('alertDetails');
const alertBtn = document.getElementById('alertBtn');

let alertChildId = null;
let alertErrorKey = null;

function showAlertError(key) {
    alertErrorKey = key;
    alertError.textContent = t(key);
    alertError.hidden = false;
}

function hideAlertError() {
    alertErrorKey = null;
    alertError.hidden = true;
}

function openAlert(child) {
    alertChildId = child.id;
    alertForm.reset();
    hideAlertError();
    document.getElementById('alertChild').textContent = child.name;
    alertModal.hidden = false;
}

function closeAlert() {
    alertModal.hidden = true;
}

alertForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    hideAlertError();

    const details = alertDetails.value.trim();

    if (alertKind.value === 'other' && !details) {
        showAlertError('teacher.error.alertDetails');
        return;
    }

    alertBtn.disabled = true;

    const {
        ok
    } = await apiFetch(`/teacher/alerts/${alertChildId}`, {
        method: 'POST',
        body: JSON.stringify({
            kind: alertKind.value,
            details: details || null,
        }),
    });

    alertBtn.disabled = false;

    if (!ok) {
        showAlertError('common.error');
        return;
    }

    closeAlert();
    flash('teacher.flash.alertSent');
});

document.getElementById('closeAlert').addEventListener('click', closeAlert);
alertModal.addEventListener('click', (e) => {
    if (e.target === alertModal) closeAlert();
});

document.addEventListener('langchange', () => {
    render();
    if (pageErrorKey) pageError.textContent = t(pageErrorKey);
    if (alertErrorKey) alertError.textContent = t(alertErrorKey);
});

load();
</script>
@endpush