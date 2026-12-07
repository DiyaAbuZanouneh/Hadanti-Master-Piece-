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
            cell(child.notes)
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

document.addEventListener('langchange', () => {
    render();
    if (pageErrorKey) pageError.textContent = t(pageErrorKey);
});

load();
</script>
@endpush