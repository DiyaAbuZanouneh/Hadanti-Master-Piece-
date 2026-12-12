@extends('parent.layouts.app')

@section('title_key', 'parent.nav.report')

@section('content')
<div class="alert" id="pageError" hidden></div>

<div class="card card--section">
    <div class="form-group">
        <label for="childSelect" data-i18n="teacher.today.child"></label>
        <select id="childSelect" class="input"></select>
    </div>

    <div class="form-group">
        <label for="dateInput" data-i18n="parent.report.date"></label>
        <input type="date" id="dateInput" class="input">
    </div>
</div>

<p class="muted" id="noChildren" data-i18n="parent.children.empty" hidden></p>
<a class="btn empty-cta" href="/parent/children" data-i18n="parent.children.add"></a>

<div id="alerts"></div>

<div class="card" id="reportCard" hidden>
    <p id="attendanceText"></p>
    <p class="muted" id="noReport" data-i18n="parent.report.none" hidden></p>
    <dl class="details" id="details"></dl>

    <div id="activitiesBox" hidden>
        <h3 class="chart__title" data-i18n="parent.report.doneActivities"></h3>
        <ul id="activities"></ul>
    </div>
</div>
@endsection

@push('scripts')
<script>
const pageError = document.getElementById('pageError');
const childSelect = document.getElementById('childSelect');
const dateInput = document.getElementById('dateInput');
const reportCard = document.getElementById('reportCard');
const alertsBox = document.getElementById('alerts');
const details = document.getElementById('details');

let day = null;
let pageErrorKey = null;

function showPageError(key) {
    pageErrorKey = key;
    pageError.textContent = t(key);
    pageError.hidden = false;
}

function addDetail(labelKey, value) {
    if (!value) return;
    details.append(el('dt', '', t(labelKey)), el('dd', '', value));
}

function napText(report) {
    if (report.nap_skipped) return t('teacher.exceptions.napSkipped');
    if (!report.nap_from) return '';

    const to = report.nap_to ? '-' + report.nap_to.slice(0, 5) : '';
    // keeps a time range left-to-right inside Arabic text
    return '\u2066' + report.nap_from.slice(0, 5) + to + '\u2069';
}

function attendanceText(attendance) {
    if (!attendance) return t('parent.report.absent');

    const parts = [`${t('teacher.attendance.in')} ${attendance.check_in.slice(0, 5)}`];
    if (attendance.check_out) parts.push(`${t('teacher.attendance.out')} ${attendance.check_out.slice(0, 5)}`);

    return parts.join(' · ');
}

function renderAlerts() {
    alertsBox.replaceChildren();

    day.alerts.forEach((item) => {
        const text = [item.time, t('teacher.alert.kind.' + item.kind), item.text].filter(Boolean).join(' · ');
        alertsBox.appendChild(el('div', 'alert', text));
    });
}

function renderActivities() {
    document.getElementById('activitiesBox').hidden = day.activities.length === 0;

    document.getElementById('activities').replaceChildren(...day.activities.map((activity) => {
        const minutes = t('activities.minutes').replace('{minutes}', activity.duration);
        return el('li', '', [activity.title, activity.skill, minutes].filter(Boolean).join(' · '));
    }));
}

function render() {
    if (!day) return;

    renderAlerts();
    renderActivities();
    reportCard.hidden = false;
    document.getElementById('attendanceText').textContent = attendanceText(day.attendance);
    document.getElementById('noReport').hidden = !day.attendance || Boolean(day.report);
    details.replaceChildren();

    const report = day.report;
    if (!report) return;

    const meal = (value) => value ? t('parent.report.meal.' + value) : '';

    addDetail('teacher.report.breakfast', meal(report.breakfast));
    addDetail('teacher.report.lunch', meal(report.lunch));
    addDetail('teacher.exceptions.nap', napText(report));
    addDetail('teacher.report.mood', report.mood ? t('parent.report.mood.' + report.mood) : '');
    addDetail('teacher.report.activities', report.activities_text);
    addDetail('teacher.report.note', report.general_note);
    addDetail('teacher.exceptions.note', report.child_note);
}

async function loadReport() {
    pageErrorKey = null;
    pageError.hidden = true;

    const {
        ok,
        data
    } = await apiFetch(`/parent/children/${childSelect.value}/report?date=${dateInput.value}`);

    if (!ok) {
        showPageError('common.error');
        return;
    }

    day = data;
    render();
}

async function load() {
    const {
        ok,
        data
    } = await apiFetch('/parent/children');

    if (!ok) {
        showPageError('common.error');
        return;
    }

    document.getElementById('noChildren').hidden = data.children.length > 0;

    data.children.forEach((child) => {
        const option = el('option', '', child.name);
        option.value = child.id;
        childSelect.appendChild(option);
    });

    // A notification links to one child and one day
    const query = new URLSearchParams(location.search);
    if (data.children.some((child) => String(child.id) === query.get('child'))) {
        childSelect.value = query.get('child');
    }
    if (query.get('date') && query.get('date') <= todayDate) dateInput.value = query.get('date');

    if (data.children.length) loadReport();
}

const todayDate = new Date().toLocaleDateString('en-CA');
dateInput.value = todayDate;
dateInput.max = todayDate;

childSelect.addEventListener('change', loadReport);
dateInput.addEventListener('change', loadReport);

document.addEventListener('langchange', () => {
    render();
    if (pageErrorKey) pageError.textContent = t(pageErrorKey);
});

load();
</script>
@endpush