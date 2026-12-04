@extends('admin.layouts.app')

@section('title_key', 'cancellation.title')

@section('content')
<div class="card">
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
            <textarea id="descInput" class="input" rows="4" maxlength="2000"></textarea>
        </div>

        <p class="muted" data-i18n="cancellation.afterStart"></p>

        <div class="alert" id="pageError" hidden></div>

        <div class="modal__actions">
            <button type="submit" id="saveBtn" class="btn" data-i18n="common.save" disabled></button>
        </div>
    </form>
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

function fill(policy) {
    daysInput.value = policy.full_refund_days;
    percentInput.value = policy.partial_refund_percent;
    descInput.value = policy.description ?? '';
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
    alert(t('cancellation.saved'));
});

document.addEventListener('langchange', () => {
    if (pageErrorKey) pageError.textContent = t(pageErrorKey);
});

load();
</script>
@endpush