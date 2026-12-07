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
    const {
        ok,
        data
    } = await apiFetch('/teacher/class');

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

    actions.appendChild(actionButton('teacher.attendance.undo', 'btn btn--ghost',
        (e) => mark(child.id, '', 'DELETE', e.currentTarget)));

    return actions;
}

document.addEventListener('langchange', () => {
    render();
    if (pageErrorKey) pageError.textContent = t(pageErrorKey);
});

load();
</script>
@endpush