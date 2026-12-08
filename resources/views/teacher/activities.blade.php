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

    if (activity.status === 'planned') box.appendChild(scheduleControls(activity));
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

tabs.forEach((tab) => tab.addEventListener('click', () => openTab(tab.dataset.list)));

document.addEventListener('langchange', () => {
    render();
    if (pageErrorKey) pageError.textContent = t(pageErrorKey);
});

load();
</script>
@endpush
