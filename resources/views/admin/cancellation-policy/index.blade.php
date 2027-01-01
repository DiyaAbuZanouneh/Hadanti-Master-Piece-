@extends('admin.layouts.app')

@section('title_key', 'cancellation.title')

@section('content')
@include('admin.partials.page-cards', ['cards' => [['refundDays', 'calendar', 'blue'], ['refundPercent', 'percent', 'green'], ['policyUpdated', 'refresh', 'amber']]])
<div class="policy-grid">
    <div class="card card--section">
        <h2 class="chart__title" data-i18n="cancellation.formTitle"></h2>

        <form id="form">
            <div class="form-group">
                <label for="daysInput" data-i18n="cancellation.days"></label>
                <input type="number" id="daysInput" class="input" min="0" max="365" step="1" required>
            </div>

            <div class="form-group">
                <label for="percentInput" data-i18n="cancellation.percent"></label>
                <input type="number" id="percentInput" class="input" min="0" max="100" step="0.01" required>
            </div>

            <div class="form-group">
                <label for="descInput" data-i18n="cancellation.description"></label>
                <textarea id="descInput" class="input" rows="5" maxlength="2000"></textarea>
            </div>

            <div class="alert" id="pageError" hidden></div>

            <div class="modal__actions">
                <button type="submit" id="saveBtn" class="btn" data-i18n="common.save" disabled></button>
            </div>
        </form>
    </div>

    <div class="card card--section">
        <h2 class="chart__title" data-i18n="cancellation.previewTitle"></h2>
        <p class="info-note" data-i18n="cancellation.previewNote"></p>
        <ul class="tiers" id="tiers"></ul>
    </div>
</div>
@endsection

@push('scripts')
<script>
const form = document.getElementById('form');
const daysInput = document.getElementById('daysInput');
const percentInput = document.getElementById('percentInput');
const descInput = document.getElementById('descInput');
const saveBtn = document.getElementById('saveBtn');
const pageError = document.getElementById('pageError');
const tiers = document.getElementById('tiers');

let pageErrorKey = null;


function showError(key) {
    pageErrorKey = key;
    pageError.textContent = t(key);
    pageError.hidden = false;
}

function hideError() {
    pageErrorKey = null;
    pageError.hidden = true;
}

function tierItem(tone, labelKey, days, percent, noteKey = 'cancellation.tier.refund') {
    const info = el('div');
    info.append(
        el('strong', '', t(labelKey).replace('{days}', days)),
        el('small', 'cell-sub', t(noteKey))
    );

    const value = el('span', 'tier__value', percent === '-' ? '-' : percent + '%');
    value.dir = 'ltr';

    const item = el('li', 'tier tier--' + tone);
    item.append(info, value);
    return item;
}

function renderPreview() {
    const days = daysInput.value === '' ? '-' : Number(daysInput.value);
    const percent = percentInput.value === '' ? '-' : Number(percentInput.value);

    const items = [tierItem('full', 'cancellation.tier.full', days === 0 ? 1 : days, 100)];

    if (days === '-' || days > 1) {
        items.push(tierItem('partial', 'cancellation.tier.partial', days, percent));
    }

    items.push(tierItem('none', 'cancellation.tier.none', days, 0));
    items.push(tierItem('partial', 'cancellation.tier.monthly', days, percent, 'cancellation.tier.remaining'));
    tiers.replaceChildren(...items);
}

// the cards show what is saved, not what is being typed
function showSaved(policy) {
    setCards({
        refundDays: policy.full_refund_days,
        refundPercent: Number(policy.partial_refund_percent) + '%',
        policyUpdated: policy.updated_at ? new Date(policy.updated_at).toLocaleDateString(getLang()) : '-',
    });
}

function fill(policy) {
    showSaved(policy);
    daysInput.value = policy.full_refund_days;
    percentInput.value = Number(policy.partial_refund_percent);
    descInput.value = policy.description ?? '';
    renderPreview();
}

async function load() {
    const {
        ok,
        data
    } = await apiFetch('/admin/cancellation-policy');

    if (!ok) {
        showError('common.error');
        return;
    }

    fill(data);
    saveBtn.disabled = false;
}

form.addEventListener('submit', async (e) => {
    e.preventDefault();
    hideError();
    saveBtn.disabled = true;

    const {
        ok,
        status,
        data
    } = await apiFetch('/admin/cancellation-policy', {
        method: 'PUT',
        body: JSON.stringify({
            full_refund_days: Number(daysInput.value),
            partial_refund_percent: Number(percentInput.value),
            description: descInput.value.trim() || null,
        }),
    });

    saveBtn.disabled = false;

    if (!ok) {
        showError(status === 422 ? 'cancellation.invalid' : 'common.error');
        return;
    }

    fill(data.policy);
    flash('cancellation.saved');
});

daysInput.addEventListener('input', renderPreview);
percentInput.addEventListener('input', renderPreview);

document.addEventListener('langchange', () => {
    renderPreview();
    if (pageErrorKey) pageError.textContent = t(pageErrorKey);
});

renderPreview();
load();
</script>
@endpush