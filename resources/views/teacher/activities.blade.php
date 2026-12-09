@extends('teacher.layouts.app')

@section('title_key', 'teacher.nav.activities')

@section('content')
<div class="alert" id="pageError" hidden></div>

<div class="card" id="noClass" hidden>
    <p class="muted" data-i18n="teacher.today.noClass"></p>
</div>

<div id="page" hidden>
    <div class="card card--section">
        <div class="card__head">
            <h2 class="chart__title" data-i18n="activities.generate.title"></h2>
            <span class="muted" id="remaining"></span>
        </div>

        <button type="button" class="btn" id="quickBtn" data-i18n="activities.generate.quick"></button>
        <button type="button" class="btn btn--ghost" id="customBtn" data-i18n="activities.generate.custom"></button>
        <button type="button" class="btn btn--ghost" id="manualBtn" data-i18n="activities.manual.add"></button>

        <form id="customForm" hidden>
            <div class="form-group">
                <label for="scope" data-i18n="activities.form.scope"></label>
                <select id="scope" class="input">
                    <option value="single" data-i18n="activities.scope.single"></option>
                    <option value="day" data-i18n="activities.scope.day"></option>
                    <option value="week" data-i18n="activities.scope.week"></option>
                </select>
            </div>
            <div class="form-group">
                <label for="duration" data-i18n="activities.form.duration"></label>
                <input type="number" id="duration" class="input" min="5" max="120" step="5">
            </div>
            <div class="form-group">
                <label for="place" data-i18n="activities.form.place"></label>
                <select id="place" class="input">
                    <option value="" data-i18n="activities.any"></option>
                    <option value="classroom" data-i18n="activities.place.classroom"></option>
                    <option value="outdoor" data-i18n="activities.place.outdoor"></option>
                </select>
            </div>
            <div class="form-group">
                <label for="skill" data-i18n="activities.form.skill"></label>
                <select id="skill" class="input">
                    <option value="" data-i18n="activities.any"></option>
                    <option value="motor" data-i18n="activities.skill.motor"></option>
                    <option value="language" data-i18n="activities.skill.language"></option>
                    <option value="cognitive" data-i18n="activities.skill.cognitive"></option>
                    <option value="social" data-i18n="activities.skill.social"></option>
                    <option value="art" data-i18n="activities.skill.art"></option>
                </select>
            </div>
            <div class="form-group">
                <label for="materials" data-i18n="activities.form.materials"></label>
                <input type="text" id="materials" class="input" maxlength="300">
            </div>
            <div class="form-group">
                <label for="note" data-i18n="activities.form.note"></label>
                <textarea id="note" class="input" rows="2" maxlength="300"></textarea>
                <small class="muted" data-i18n="activities.form.noNames"></small>
            </div>
            <button type="submit" class="btn" id="sendBtn" data-i18n="activities.generate.send"></button>
        </form>

        <p class="muted" id="loading" data-i18n="activities.loading" hidden></p>
        <p class="info-note" data-i18n="activities.review"></p>
    </div>

    <div class="tabs" id="tabs">
        <button type="button" class="tab is-active" data-list="suggestions" data-i18n="activities.tab.suggestions"></button>
        <button type="button" class="tab" data-list="scheduled" data-i18n="activities.tab.scheduled"></button>
        <button type="button" class="tab" data-list="history" data-i18n="activities.tab.history"></button>
    </div>

    <div id="list"></div>
    <p class="muted" id="emptyMsg" data-i18n="activities.empty" hidden></p>
</div>

<div class="modal" id="manualModal" hidden>
    <form class="modal__box" id="manualForm">
        <div class="modal__head">
            <h2 id="manualTitle"></h2>
            <button type="button" id="closeManual" class="btn btn--ghost">✕</button>
        </div>

        <div class="form-group">
            <label for="mTitle" data-i18n="activities.manual.name"></label>
            <input type="text" id="mTitle" class="input" maxlength="200" required>
        </div>

        <div class="form-group">
            <label for="mDuration" data-i18n="activities.form.duration"></label>
            <input type="number" id="mDuration" class="input" min="5" max="120" step="5" required>
        </div>

        <div class="form-group">
            <label for="mPlace" data-i18n="activities.form.place"></label>
            <select id="mPlace" class="input">
                <option value="" data-i18n="activities.any"></option>
                <option value="classroom" data-i18n="activities.place.classroom"></option>
                <option value="outdoor" data-i18n="activities.place.outdoor"></option>
            </select>
        </div>

        <div class="form-group">
            <label for="mSkill" data-i18n="activities.form.skill"></label>
            <select id="mSkill" class="input">
                <option value="" data-i18n="activities.any"></option>
                <option value="motor" data-i18n="activities.skill.motor"></option>
                <option value="language" data-i18n="activities.skill.language"></option>
                <option value="cognitive" data-i18n="activities.skill.cognitive"></option>
                <option value="social" data-i18n="activities.skill.social"></option>
                <option value="art" data-i18n="activities.skill.art"></option>
            </select>
        </div>

        <div class="form-group">
            <label for="mMaterials" data-i18n="activities.materials"></label>
            <textarea id="mMaterials" class="input" rows="3"></textarea>
            <small class="muted" data-i18n="activities.manual.perLine"></small>
        </div>

        <div class="form-group">
            <label for="mSteps" data-i18n="activities.steps"></label>
            <textarea id="mSteps" class="input" rows="5" required></textarea>
            <small class="muted" data-i18n="activities.manual.perLine"></small>
        </div>

        <div id="placementBox">
            <div class="form-group">
                <label for="mPlacement" data-i18n="activities.manual.placement"></label>
                <select id="mPlacement" class="input">
                    <option value="suggestion" data-i18n="activities.manual.asSuggestion"></option>
                    <option value="scheduled" data-i18n="activities.manual.asScheduled"></option>
                    <option value="done" data-i18n="activities.manual.asDone"></option>
                </select>
            </div>

            <div class="form-group" id="dateBox" hidden>
                <label for="mDate" data-i18n="activities.manual.date"></label>
                <input type="date" id="mDate" class="input">
                <input type="time" id="mTime" class="input">
            </div>
        </div>

        <div class="alert" id="manualError" hidden></div>

        <div class="modal__actions">
            <button type="submit" id="manualSave" class="btn" data-i18n="common.save"></button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
const pageError = document.getElementById('pageError');
const list = document.getElementById('list');
const emptyMsg = document.getElementById('emptyMsg');
const remaining = document.getElementById('remaining');
const customForm = document.getElementById('customForm');
const loading = document.getElementById('loading');
const tabs = document.querySelectorAll('#tabs .tab');
const generateButtons = ['quickBtn', 'sendBtn'].map((id) => document.getElementById(id));

let state = null;
let current = 'suggestions';
let pageErrorKey = null;

function showError(key) {
    pageErrorKey = key;
    pageError.hidden = !key;
    if (key) pageError.textContent = t(key);
}

function button(textKey, className, handler) {
    const btn = el('button', className, t(textKey));
    btn.type = 'button';
    btn.addEventListener('click', handler);
    return btn;
}

async function send(activity, action, body) {
    showError(null);

    const {
        ok
    } = await apiFetch(`/teacher/activities/${activity.id}/${action}`, {
        method: 'PATCH',
        body: JSON.stringify(body),
    });

    if (!ok) showError(action === 'schedule' ? 'activities.error.date' : 'common.error');

    load();
}

function scheduleControls(activity) {
    const date = el('input', 'input');
    date.type = 'date';
    date.min = state.today;
    date.value = activity.scheduled_date?.slice(0, 10) ?? state.today;

    const time = el('input', 'input');
    time.type = 'time';
    time.value = activity.scheduled_time?.slice(0, 5) ?? '';

    const box = el('div', 'actions');
    box.append(
        date,
        time,
        button('activities.action.schedule', 'btn', () => send(activity, 'schedule', {
            date: date.value,
            time: time.value || null,
        })),
        button('activities.action.done', 'btn btn--ghost', () => send(activity, 'status', {
            status: 'done'
        })),
        button('activities.action.skip', 'btn btn--ghost', () => send(activity, 'status', {
            status: 'skipped'
        }))
    );

    return box;
}

function ratingControls(activity) {
    const box = el('div', 'actions');

    ['liked', 'neutral', 'disliked'].forEach((rating) => {
        box.appendChild(button('activities.rating.' + rating,
            activity.rating === rating ? 'btn' : 'btn btn--ghost',
            () => send(activity, 'rating', {
                rating
            })));
    });

    return box;
}

function bulletList(tag, items) {
    const element = el(tag);
    (items ?? []).forEach((item) => element.appendChild(el('li', '', item)));
    return element;
}

function card(activity) {
    const box = el('div', 'card card--section');
    const meta = [
        t('activities.minutes').replace('{minutes}', activity.duration),
        activity.skill,
        activity.place,
    ];

    if (activity.scheduled_date) {
        meta.push(formatDate(activity.scheduled_date));
        if (activity.scheduled_time) meta.push(activity.scheduled_time.slice(0, 5));
    }

    box.append(
        el('h3', 'chart__title', activity.title),
        el('p', 'muted', meta.filter(Boolean).join(' · ')),
        el('strong', '', t('activities.materials')),
        bulletList('ul', activity.materials),
        el('strong', '', t('activities.steps')),
        bulletList('ol', activity.steps)
    );

    if (activity.status === 'planned') {
        box.appendChild(scheduleControls(activity));

        const manage = el('div', 'actions');
        manage.append(
            button('common.edit', 'btn btn--ghost', () => openManual(activity)),
            button('common.delete', 'btn btn--danger', () => removeActivity(activity))
        );
        box.appendChild(manage);
    }
    else if (activity.status === 'done') box.appendChild(ratingControls(activity));
    else box.appendChild(el('span', 'badge badge--cancelled', t('activities.skipped')));

    return box;
}

function render() {
    if (!state) return;

    const items = state[current];
    list.replaceChildren(...items.map(card));
    emptyMsg.hidden = items.length > 0;
    remaining.textContent = t('activities.remaining').replace('{count}', state.remaining);
}

function openTab(name) {
    current = name;
    tabs.forEach((tab) => tab.classList.toggle('is-active', tab.dataset.list === name));
    render();
}

async function load() {
    const {
        ok,
        data
    } = await apiFetch('/teacher/activities');

    if (!ok) {
        showError('common.error');
        return;
    }

    document.getElementById('noClass').hidden = Boolean(data.classroom);
    document.getElementById('page').hidden = !data.classroom;
    if (!data.classroom) return;

    state = data;
    render();
}

async function generate(body) {
    showError(null);
    loading.hidden = false;
    generateButtons.forEach((btn) => btn.disabled = true);

    const {
        ok,
        data
    } = await apiFetch('/teacher/activities/generate', {
        method: 'POST',
        body: JSON.stringify({
            ...body,
            lang: getLang()
        }),
    });

    loading.hidden = true;
    generateButtons.forEach((btn) => btn.disabled = false);

    if (!ok) {
        const codeKeys = {
            daily_limit: 'activities.error.limit',
            busy: 'activities.error.busy',
        };
        showError(codeKeys[data?.code] ?? 'activities.error.failed');
        return;
    }

    openTab('suggestions');
    load();
}

document.getElementById('quickBtn').addEventListener('click', () => generate({
    scope: 'day'
}));

document.getElementById('customBtn').addEventListener('click', () => {
    customForm.hidden = !customForm.hidden;
});

customForm.addEventListener('submit', (e) => {
    e.preventDefault();

    const value = (id) => document.getElementById(id).value.trim() || null;

    generate({
        scope: value('scope'),
        duration: value('duration') ? Number(value('duration')) : null,
        place: value('place'),
        skill: value('skill'),
        materials: value('materials'),
        note: value('note'),
    });
});

// Activities the teacher writes herself
const manualModal = document.getElementById('manualModal');
const manualForm = document.getElementById('manualForm');
const manualError = document.getElementById('manualError');
const manualSave = document.getElementById('manualSave');
const placementSelect = document.getElementById('mPlacement');
let editingActivity = null;
let manualErrorKey = null;

const lines = (id) => document.getElementById(id).value.split('\n').map((line) => line.trim()).filter(Boolean);

function showManualError(key) {
    manualErrorKey = key;
    manualError.textContent = t(key);
    manualError.hidden = false;
}

function renderManualTitle() {
    document.getElementById('manualTitle').textContent = t(editingActivity ? 'activities.manual.edit' : 'activities.manual.add');
}

function openManual(activity = null) {
    editingActivity = activity;
    manualForm.reset();
    manualErrorKey = null;
    manualError.hidden = true;
    renderManualTitle();

    // Where it goes is chosen only for a new activity
    document.getElementById('placementBox').hidden = Boolean(activity);
    document.getElementById('dateBox').hidden = true;
    document.getElementById('mDate').min = state.today;
    document.getElementById('mDate').value = state.today;

    if (activity) {
        document.getElementById('mTitle').value = activity.title;
        document.getElementById('mDuration').value = activity.duration;
        document.getElementById('mPlace').value = activity.place ?? '';
        document.getElementById('mSkill').value = activity.skill ?? '';
        document.getElementById('mMaterials').value = (activity.materials ?? []).join('\n');
        document.getElementById('mSteps').value = (activity.steps ?? []).join('\n');
    }

    manualModal.hidden = false;
}

function closeManual() {
    manualModal.hidden = true;
}

async function removeActivity(activity) {
    if (!await confirmAction('activities.manual.confirmDelete', true)) return;

    showError(null);

    const {
        ok,
        data
    } = await apiFetch('/teacher/activities/' + activity.id, {
        method: 'DELETE'
    });

    if (!ok) showError(data?.code === 'not_planned' ? 'activities.manual.notPlanned' : 'common.error');
    else flash('activities.manual.deleted');

    load();
}

manualForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    manualError.hidden = true;
    manualErrorKey = null;

    const steps = lines('mSteps');
    if (!steps.length) {
        showManualError('activities.manual.stepsRequired');
        return;
    }

    const body = {
        title: document.getElementById('mTitle').value.trim(),
        duration: Number(document.getElementById('mDuration').value),
        place: document.getElementById('mPlace').value || null,
        skill: document.getElementById('mSkill').value || null,
        materials: lines('mMaterials'),
        steps,
    };

    if (!editingActivity) {
        body.placement = placementSelect.value;
        if (body.placement === 'scheduled') {
            body.date = document.getElementById('mDate').value;
            body.time = document.getElementById('mTime').value || null;
        }
    }

    manualSave.disabled = true;

    const {
        ok,
        status,
        data
    } = await apiFetch(editingActivity ? '/teacher/activities/' + editingActivity.id : '/teacher/activities', {
        method: editingActivity ? 'PUT' : 'POST',
        body: JSON.stringify(body),
    });

    manualSave.disabled = false;

    if (!ok) {
        const codeKeys = {
            not_planned: 'activities.manual.notPlanned',
            too_many: 'activities.manual.tooMany',
        };
        showManualError(codeKeys[data?.code] ?? (status === 422 ? 'activities.manual.invalid' : 'common.error'));
        return;
    }

    closeManual();
    flash(editingActivity ? 'activities.manual.updated' : 'activities.manual.added');

    if (!editingActivity) openTab({
        suggestion: 'suggestions',
        scheduled: 'scheduled',
        done: 'history'
    } [body.placement]);

    load();
});

placementSelect.addEventListener('change', () => {
    document.getElementById('dateBox').hidden = placementSelect.value !== 'scheduled';
});

document.getElementById('manualBtn').addEventListener('click', () => openManual());
document.getElementById('closeManual').addEventListener('click', closeManual);
manualModal.addEventListener('click', (e) => {
    if (e.target === manualModal) closeManual();
});

tabs.forEach((tab) => tab.addEventListener('click', () => openTab(tab.dataset.list)));

document.addEventListener('langchange', () => {
    render();
    if (!manualModal.hidden) renderManualTitle();
    if (manualErrorKey) manualError.textContent = t(manualErrorKey);
    if (pageErrorKey) pageError.textContent = t(pageErrorKey);
});

load();
</script>
@endpush
