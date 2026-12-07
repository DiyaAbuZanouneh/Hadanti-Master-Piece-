@extends('teacher.layouts.app')

@section('title_key', 'teacher.nav.report')

@section('content')
<div class="alert" id="pageError" hidden></div>

<div class="card" id="noClass" hidden>
    <p class="muted" data-i18n="teacher.today.noClass"></p>
</div>

<div class="card" id="reportCard" hidden>
    <div class="card__head">
        <h2 class="chart__title" id="className"></h2>
        <span class="muted" id="reportDate"></span>
    </div>

    <form id="form">
        <div class="form-group">
            <label for="breakfast" data-i18n="teacher.report.breakfast"></label>
            <select id="breakfast" class="input">
                <option value="">-</option>
                <option value="all" data-i18n="teacher.report.meal.all"></option>
                <option value="some" data-i18n="teacher.report.meal.some"></option>
                <option value="none" data-i18n="teacher.report.meal.none"></option>
            </select>
        </div>

        <div class="form-group">
            <label for="lunch" data-i18n="teacher.report.lunch"></label>
            <select id="lunch" class="input">
                <option value="">-</option>
                <option value="all" data-i18n="teacher.report.meal.all"></option>
                <option value="some" data-i18n="teacher.report.meal.some"></option>
                <option value="none" data-i18n="teacher.report.meal.none"></option>
            </select>
        </div>

        <div class="form-group">
            <label for="napFrom" data-i18n="teacher.report.napFrom"></label>
            <input type="time" id="napFrom" class="input">
        </div>

        <div class="form-group">
            <label for="napTo" data-i18n="teacher.report.napTo"></label>
            <input type="time" id="napTo" class="input">
        </div>

        <div class="form-group">
            <label for="mood" data-i18n="teacher.report.mood"></label>
            <select id="mood" class="input">
                <option value="">-</option>
                <option value="happy" data-i18n="teacher.report.mood.happy"></option>
                <option value="calm" data-i18n="teacher.report.mood.calm"></option>
                <option value="tired" data-i18n="teacher.report.mood.tired"></option>
                <option value="fussy" data-i18n="teacher.report.mood.fussy"></option>
            </select>
        </div>

        <div class="form-group">
            <label for="activities" data-i18n="teacher.report.activities"></label>
            <textarea id="activities" class="input" rows="3" maxlength="2000"></textarea>
        </div>

        <div class="form-group">
            <label for="note" data-i18n="teacher.report.note"></label>
            <textarea id="note" class="input" rows="3" maxlength="2000"></textarea>
        </div>

        <div class="modal__actions">
            <button type="submit" id="saveBtn" class="btn" data-i18n="common.save"></button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
// input id => report column
const FIELDS = {
    breakfast: 'breakfast',
    lunch: 'lunch',
    napFrom: 'nap_from',
    napTo: 'nap_to',
    mood: 'mood',
    activities: 'activities_text',
    note: 'general_note',
};

const pageError = document.getElementById('pageError');
const form = document.getElementById('form');
const saveBtn = document.getElementById('saveBtn');

let day = null;
let pageErrorKey = null;

function showPageError(key) {
    pageErrorKey = key;
    pageError.textContent = t(key);
    pageError.hidden = false;
    pageError.scrollIntoView({
        block: 'nearest'
    });
}

function hidePageError() {
    pageErrorKey = null;
    pageError.hidden = true;
}

function renderHeader() {
    if (!day?.classroom) return;

    document.getElementById('className').textContent = day.classroom.name;
    document.getElementById('reportDate').textContent = formatDate(day.date);
}

function fillForm() {
    Object.entries(FIELDS).forEach(([id, column]) => {
        let value = day.report?. [column] ?? '';
        if (column.startsWith('nap_')) value = value.slice(0, 5);
        document.getElementById(id).value = value;
    });
}

async function load() {
    const {
        ok,
        data
    } = await apiFetch('/teacher/report');

    if (!ok) {
        if (data.code === 'password_change_required') location.href = '/teacher/password';
        else showPageError('common.error');
        return;
    }

    day = data;
    document.getElementById('noClass').hidden = Boolean(data.classroom);
    document.getElementById('reportCard').hidden = !data.classroom;
    renderHeader();
    fillForm();
}

form.addEventListener('submit', async (e) => {
    e.preventDefault();
    hidePageError();

    const body = {};
    Object.entries(FIELDS).forEach(([id, column]) => {
        body[column] = document.getElementById(id).value.trim() || null;
    });

    if (body.nap_to && (!body.nap_from || body.nap_to <= body.nap_from)) {
        showPageError('teacher.error.nap');
        return;
    }

    saveBtn.disabled = true;

    const {
        ok,
        status
    } = await apiFetch('/teacher/report', {
        method: 'PUT',
        body: JSON.stringify(body),
    });

    saveBtn.disabled = false;

    if (!ok) {
        showPageError(status === 422 ? 'owner.error.validation' : 'common.error');
        return;
    }

    flash('teacher.flash.reportSaved');
});

document.addEventListener('langchange', () => {
    renderHeader();
    if (pageErrorKey) pageError.textContent = t(pageErrorKey);
});

load();
</script>
@endpush