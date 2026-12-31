@extends('admin.layouts.app')

@section('title_key', 'commissions.title')

@section('content')
<div class="card card--section">
    <h2 class="chart__title" data-i18n="commissions.default.title"></h2>
    <p class="info-note" data-i18n="commissions.default.hint"></p>

    <form class="toolbar toolbar--row default-form" id="defaultForm">
        <div class="toolbar__field">
            <label for="defaultRate" data-i18n="bookings.commissionRate"></label>
            <div class="rate-field" dir="ltr">
                <input type="number" id="defaultRate" class="input rate-field__input" min="0" max="100" step="0.01"
                    required>
                <span class="rate-field__unit">%</span>
            </div>
        </div>
        <div class="toolbar__field">
            <label for="paymentDays" data-i18n="commissions.paymentDays"></label>
            <div class="rate-field">
                <input type="number" id="paymentDays" class="input rate-field__input" min="1" max="30" step="1" required>
            </div>
        </div>
        <button type="submit" id="defaultBtn" class="btn" data-i18n="common.save" disabled></button>
    </form>

    <div class="alert" id="defaultError" hidden></div>
</div>

<div class="card">
    <div class="card__head">
        <h2 class="chart__title">
            <span data-i18n="commissions.listTitle"></span>
            <span class="count-chip" id="totalCount" hidden></span>
        </h2>
    </div>

    <div class="list-bar">
        <div class="tabs" id="tabs">
            <button type="button" class="tab is-active" data-status="" data-i18n="status.all"></button>
            <button type="button" class="tab" data-status="pending" data-i18n="status.pending"></button>
            <button type="button" class="tab" data-status="accepted" data-i18n="status.accepted"></button>
            <button type="button" class="tab" data-status="rejected" data-i18n="status.rejected"></button>
            <button type="button" class="tab" data-status="paid" data-i18n="status.paid"></button>
            <button type="button" class="tab" data-status="cancelled" data-i18n="status.cancelled"></button>
            <button type="button" class="tab" data-status="completed" data-i18n="status.completed"></button>
            <button type="button" class="tab" data-status="expired" data-i18n="status.expired"></button>
        </div>
    </div>

    <p class="info-note" data-i18n="commissions.note"></p>

    <div class="alert" id="pageError" hidden></div>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th data-i18n="bookings.col.id"></th>
                    <th data-i18n="payments.col.parentNursery"></th>
                    <th data-i18n="bookings.col.price"></th>
                    <th data-i18n="bookings.col.status"></th>
                    <th data-i18n="bookings.commissionRate"></th>
                    <th data-i18n="bookings.commissionAmount"></th>
                    <th data-i18n="nurseries.col.actions"></th>
                </tr>
            </thead>
            <tbody id="tbody"></tbody>
        </table>
    </div>

    <p class="muted" id="emptyMsg" data-i18n="bookings.empty" hidden></p>

    <div class="pagination">
        <button type="button" id="prevBtn" class="btn btn--ghost" data-i18n="common.prev"></button>
        <span id="pageInfo"></span>
        <button type="button" id="nextBtn" class="btn btn--ghost" data-i18n="common.next"></button>
    </div>
</div>
@endsection

@push('scripts')
<script>
const tbody = document.getElementById('tbody');
const emptyMsg = document.getElementById('emptyMsg');
const tabs = document.querySelectorAll('#tabs .tab');
const pageError = document.getElementById('pageError');
const prevBtn = document.getElementById('prevBtn');
const nextBtn = document.getElementById('nextBtn');
const pageInfo = document.getElementById('pageInfo');

let rows = [];
let currentStatus = '';
let currentPage = 1;
let lastPage = 1;
let pageErrorKey = null;

function commissionOf(price, rate) {
    return (Number(price) * Number(rate) / 100).toFixed(3);
}

function showError(key) {
    pageErrorKey = key;
    pageError.textContent = t(key);
    pageError.hidden = false;
}

function hideError() {
    pageErrorKey = null;
    pageError.hidden = true;
}

function renderRows() {
    tbody.replaceChildren();
    emptyMsg.hidden = rows.length > 0;

    rows.forEach((b) => {
        const input = el('input', 'input rate-field__input');
        input.type = 'number';
        input.min = '0';
        input.max = '100';
        input.step = '0.01';
        input.value = b.commission_rate;

        const locked = !['pending', 'accepted'].includes(b.status);
        input.disabled = locked;

        const rateField = el('div', 'rate-field');
        rateField.dir = 'ltr';
        rateField.append(input, el('span', 'rate-field__unit', '%'));

        const amount = el('strong', 'amount amount--in', commissionOf(b.price, b.commission_rate));

        const saveBtn = el('button', 'btn', t('common.save'));
        saveBtn.type = 'button';
        saveBtn.disabled = true;
        saveBtn.addEventListener('click', () => save(b, input, saveBtn));

        input.addEventListener('input', () => {
            const rate = Number(input.value);
            const valid = input.value !== '' && rate >= 0 && rate <= 100;

            amount.textContent = valid ? commissionOf(b.price, rate) : '-';
            saveBtn.disabled = input.value !== '' && rate === Number(b.commission_rate);
        });

        const tr = el('tr');
        tr.append(
            cell(el('span', 'ticket-id', '#' + b.id)),
            cell(stacked(b.parent?.name ?? '-', b.nursery?.name ?? '-')),
            cell(b.price),
            cell(el('span', 'badge badge--' + b.status, t('status.' + b.status))),
            cell(rateField),
            cell(amount),
            cell(locked ? el('small', 'cell-sub', t('commissions.locked')) : saveBtn)
        );
        tbody.appendChild(tr);
    });
}

function renderPager() {
    pageInfo.textContent = currentPage + ' / ' + lastPage;
    prevBtn.disabled = currentPage <= 1;
    nextBtn.disabled = currentPage >= lastPage;
}

async function load(page = 1) {
    hideError();

    const query = new URLSearchParams({
        page
    });
    if (currentStatus) query.set('status', currentStatus);

    const clearSkeleton = skeletonRows(document.getElementById('tbody'));
    const {
        ok,
        data
    } = await apiFetch('/admin/bookings?' + query);
    clearSkeleton();

    if (!ok) {
        showError('common.error');
        return;
    }

    rows = data.data;

    const totalCount = document.getElementById('totalCount');
    totalCount.textContent = data.total ?? rows.length;
    totalCount.hidden = false;

    currentPage = data.current_page;
    lastPage = data.last_page;
    renderRows();
    renderPager();
}

async function save(booking, input, button) {
    const rate = Number(input.value);

    if (input.value === '' || rate < 0 || rate > 100) {
        showError('commissions.invalid');
        return;
    }

    if (!await confirmAction('commissions.confirm')) return;

    hideError();
    button.disabled = true;

    const {
        ok,
        status,
        data
    } = await apiFetch(`/admin/bookings/${booking.id}/commission`, {
        method: 'PATCH',
        body: JSON.stringify({
            commission_rate: rate
        }),
    });

    if (!ok) {
        button.disabled = false;

        if (status === 409) {
            showError('commissions.statusLocked');
        } else {
            showError(status === 422 ? 'commissions.invalid' : 'common.error');
        }

        return;
    }

    booking.commission_rate = data.booking.commission_rate;
    flash('flash.commissionSaved');
    renderRows();
}

tabs.forEach((tab) => {
    tab.addEventListener('click', () => {
        currentStatus = tab.dataset.status;
        tabs.forEach((item) => item.classList.toggle('is-active', item === tab));
        load(1);
    });
});

prevBtn.addEventListener('click', () => load(currentPage - 1));
nextBtn.addEventListener('click', () => load(currentPage + 1));

document.addEventListener('langchange', () => {
    renderRows();
    if (pageErrorKey) pageError.textContent = t(pageErrorKey);
});

const defaultForm = document.getElementById('defaultForm');
const defaultRate = document.getElementById('defaultRate');
const paymentDays = document.getElementById('paymentDays');
const defaultBtn = document.getElementById('defaultBtn');
const defaultError = document.getElementById('defaultError');
let defaultErrorKey = null;

function showDefaultError(key) {
    defaultErrorKey = key;
    defaultError.hidden = !key;
    if (key) defaultError.textContent = t(key);
}

async function loadDefault() {
    const {
        ok,
        data
    } = await apiFetch('/admin/commission-setting');

    if (!ok) {
        showDefaultError('common.error');
        return;
    }

    defaultRate.value = Number(data.default_rate);
    paymentDays.value = Math.round(data.payment_timeout_hours / 24);
    defaultBtn.disabled = false;
}

defaultForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    showDefaultError(null);
    defaultBtn.disabled = true;

    const {
        ok,
        status,
        data
    } = await apiFetch('/admin/commission-setting', {
        method: 'PUT',
        body: JSON.stringify({
            default_rate: Number(defaultRate.value),
            payment_timeout_hours: Number(paymentDays.value) * 24
        }),
    });

    defaultBtn.disabled = false;

    if (!ok) {
        showDefaultError(status === 422 ? 'commissions.invalid' : 'common.error');
        return;
    }

    defaultRate.value = Number(data.setting.default_rate);
    flash('commissions.default.saved');
});

document.addEventListener('langchange', () => {
    if (defaultErrorKey) defaultError.textContent = t(defaultErrorKey);
});

loadDefault();

load(1);
</script>
@endpush