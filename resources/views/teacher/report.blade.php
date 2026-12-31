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

<div class="card" id="childrenCard" hidden>
    <div class="card__head">
        <h2 class="chart__title" data-i18n="teacher.exceptions.title"></h2>
    </div>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th data-i18n="teacher.today.child"></th>
                    <th data-i18n="teacher.exceptions.diff"></th>
                    <th data-i18n="nurseries.col.actions"></th>
                </tr>
            </thead>
            <tbody id="tbody"></tbody>
        </table>
    </div>

    <p class="muted" id="emptyMsg" data-i18n="teacher.exceptions.empty" hidden></p>
</div>

<div class="modal" id="modal" hidden>
    <form class="modal__box" id="childForm">
        <div class="modal__head">
            <h2 id="childName"></h2>
            <button type="button" id="closeModal" class="btn btn--ghost">✕</button>
        </div>

        <div class="form-group">
            <label for="cBreakfast" data-i18n="teacher.report.breakfast"></label>
            <select id="cBreakfast" class="input">
                <option value="" data-i18n="teacher.exceptions.same"></option>
                <option value="all" data-i18n="teacher.report.meal.all"></option>
                <option value="some" data-i18n="teacher.report.meal.some"></option>
                <option value="none" data-i18n="teacher.report.meal.none"></option>
            </select>
        </div>

        <div class="form-group">
            <label for="cLunch" data-i18n="teacher.report.lunch"></label>
            <select id="cLunch" class="input">
                <option value="" data-i18n="teacher.exceptions.same"></option>
                <option value="all" data-i18n="teacher.report.meal.all"></option>
                <option value="some" data-i18n="teacher.report.meal.some"></option>
                <option value="none" data-i18n="teacher.report.meal.none"></option>
            </select>
        </div>

        <div class="form-group">
            <label>
                <input type="checkbox" id="cNapSkipped">
                <span data-i18n="teacher.exceptions.napSkipped"></span>
            </label>
        </div>

        <div class="form-group">
            <label for="cNapFrom" data-i18n="teacher.report.napFrom"></label>
            <input type="time" id="cNapFrom" class="input">
        </div>

        <div class="form-group">
            <label for="cNapTo" data-i18n="teacher.report.napTo"></label>
            <input type="time" id="cNapTo" class="input">
        </div>

        <div class="form-group">
            <label for="cMood" data-i18n="teacher.report.mood"></label>
            <select id="cMood" class="input">
                <option value="" data-i18n="teacher.exceptions.same"></option>
                <option value="happy" data-i18n="teacher.report.mood.happy"></option>
                <option value="calm" data-i18n="teacher.report.mood.calm"></option>
                <option value="tired" data-i18n="teacher.report.mood.tired"></option>
                <option value="fussy" data-i18n="teacher.report.mood.fussy"></option>
            </select>
        </div>

        <div class="form-group">
            <label for="cNote" data-i18n="teacher.exceptions.note"></label>
            <textarea id="cNote" class="input" rows="3" maxlength="2000"></textarea>
        </div>

        <div class="alert" id="modalError" hidden></div>

        <div class="modal__actions">
            <button type="submit" id="childSaveBtn" class="btn" data-i18n="common.save"></button>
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

// exception type => label key
const TYPE_LABELS = {
    breakfast: 'teacher.report.breakfast',
    lunch: 'teacher.report.lunch',
    nap: 'teacher.exceptions.nap',
    mood: 'teacher.report.mood',
    other: 'teacher.exceptions.note',
};

const VALUE_PREFIXES = {
    breakfast: 'teacher.report.meal.',
    lunch: 'teacher.report.meal.',
    mood: 'teacher.report.mood.',
};

const pageError = document.getElementById('pageError');
const form = document.getElementById('form');
const saveBtn = document.getElementById('saveBtn');
const tbody = document.getElementById('tbody');
const modal = document.getElementById('modal');
const modalError = document.getElementById('modalError');
const childForm = document.getElementById('childForm');
const childSaveBtn = document.getElementById('childSaveBtn');
const napSkipped = document.getElementById('cNapSkipped');
const napFrom = document.getElementById('cNapFrom');
const napTo = document.getElementById('cNapTo');

let day = null;
let pageErrorKey = null;
let modalErrorKey = null;
let childId = null;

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

function showModalError(key) {
    modalErrorKey = key;
    modalError.textContent = t(key);
    modalError.hidden = false;
}

function hideModalError() {
    modalErrorKey = null;
    modalError.hidden = true;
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

// the child's differences as { type: value }
function differences(child) {
    return Object.fromEntries(child.report_exceptions
        .filter((item) => TYPE_LABELS[item.type])
        .map((item) => [item.type, item.type === 'other' ? item.text : item.value]));
}

function valueText(type, value) {
    if (VALUE_PREFIXES[type]) return t(VALUE_PREFIXES[type] + value);
    if (type === 'nap' && value === 'none') return t('teacher.exceptions.napSkipped');
    // keeps a time range left-to-right inside Arabic text
    if (type === 'nap') return '\u2066' + value + '\u2069';
    return value;
}

function renderChildren() {
    if (!day?.classroom) return;

    tbody.replaceChildren();
    document.getElementById('emptyMsg').hidden = day.children.length > 0;

    day.children.forEach((child) => {
        const parts = Object.entries(differences(child))
            .map(([type, value]) => t(TYPE_LABELS[type]) + ': ' + valueText(type, value));

        const btn = el('button', 'btn btn--ghost', t('teacher.exceptions.edit'));
        btn.type = 'button';
        btn.addEventListener('click', () => openModal(child));

        const tr = el('tr');
        tr.append(
            cell(child.name),
            cell(parts.join(' · ') || t('teacher.exceptions.same')),
            cell(btn)
        );
        tbody.appendChild(tr);
    });
}

function toggleNap() {
    napFrom.disabled = napSkipped.checked;
    napTo.disabled = napSkipped.checked;

    if (napSkipped.checked) {
        napFrom.value = '';
        napTo.value = '';
    }
}

function openModal(child) {
    const values = differences(child);
    const [from, to] = values.nap && values.nap !== 'none' ? values.nap.split('-') : ['', ''];

    childId = child.id;
    hideModalError();
    document.getElementById('childName').textContent = child.name;
    document.getElementById('cBreakfast').value = values.breakfast ?? '';
    document.getElementById('cLunch').value = values.lunch ?? '';
    document.getElementById('cMood').value = values.mood ?? '';
    document.getElementById('cNote').value = values.other ?? '';
    napSkipped.checked = values.nap === 'none';
    napFrom.value = from;
    napTo.value = to;
    toggleNap();
    modal.hidden = false;
}

function closeModal() {
    modal.hidden = true;
}

async function load() {
    const clearSkeleton = skeletonRows(document.getElementById('tbody'));
    const {
        ok,
        data
    } = await apiFetch('/teacher/report');
    clearSkeleton();

    if (!ok) {
        if (data.code === 'password_change_required') location.href = '/teacher/password';
        else showPageError('common.error');
        return;
    }

    day = data;
    document.getElementById('noClass').hidden = Boolean(data.classroom);
    document.getElementById('reportCard').hidden = !data.classroom;
    document.getElementById('childrenCard').hidden = !data.classroom;
    renderHeader();
    fillForm();
    renderChildren();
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

childForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    hideModalError();

    const from = napFrom.value;
    const to = napTo.value;

    if ((from || to) && (!from || !to || to <= from)) {
        showModalError('teacher.error.nap');
        return;
    }

    childSaveBtn.disabled = true;

    const {
        ok,
        status,
        data
    } = await apiFetch('/teacher/report/children/' + childId, {
        method: 'PUT',
        body: JSON.stringify({
            breakfast: document.getElementById('cBreakfast').value || null,
            lunch: document.getElementById('cLunch').value || null,
            mood: document.getElementById('cMood').value || null,
            nap_skipped: napSkipped.checked,
            nap_from: from || null,
            nap_to: to || null,
            note: document.getElementById('cNote').value.trim() || null,
        }),
    });

    childSaveBtn.disabled = false;

    if (!ok) {
        const statusKeys = {
            409: 'teacher.error.reportMissing',
            422: 'owner.error.validation',
        };
        showModalError(statusKeys[status] ?? 'common.error');
        return;
    }

    // the class form is not refilled, so unsaved typing there stays
    day = data;
    renderChildren();
    closeModal();
    flash('teacher.flash.exceptionSaved');
});

napSkipped.addEventListener('change', toggleNap);
document.getElementById('closeModal').addEventListener('click', closeModal);
modal.addEventListener('click', (e) => {
    if (e.target === modal) closeModal();
});

document.addEventListener('langchange', () => {
    renderHeader();
    renderChildren();
    if (pageErrorKey) pageError.textContent = t(pageErrorKey);
    if (modalErrorKey) modalError.textContent = t(modalErrorKey);
});

load();
</script>
@endpush