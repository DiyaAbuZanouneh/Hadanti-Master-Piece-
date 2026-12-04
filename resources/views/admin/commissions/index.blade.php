@extends('admin.layouts.app')

@section('title_key', 'commissions.title')

@section('content')
<div class="card">
    <div class="alert" id="pageError" hidden></div>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th data-i18n="bookings.col.id"></th>
                    <th data-i18n="bookings.col.parent"></th>
                    <th data-i18n="bookings.col.nursery"></th>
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
const pageError = document.getElementById('pageError');
const prevBtn = document.getElementById('prevBtn');
const nextBtn = document.getElementById('nextBtn');
const pageInfo = document.getElementById('pageInfo');

let rows = [];
let currentPage = 1;
let lastPage = 1;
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

function cell(content) {
    const td = document.createElement('td');
    if (content instanceof Node) {
        td.appendChild(content);
    } else {
        td.textContent = content;
    }
    return td;
}

function renderRows() {
    tbody.replaceChildren();
    emptyMsg.hidden = rows.length > 0;

    rows.forEach((b) => {
        const badge = document.createElement('span');
        badge.className = 'badge badge--' + b.status;
        badge.textContent = t('status.' + b.status);

        const input = document.createElement('input');
        input.type = 'number';
        input.className = 'input input--auto';
        input.min = '0';
        input.max = '100';
        input.step = '0.01';
        input.value = b.commission_rate;

        const saveBtn = document.createElement('button');
        saveBtn.type = 'button';
        saveBtn.className = 'btn';
        saveBtn.textContent = t('common.save');
        saveBtn.addEventListener('click', () => save(b, input, saveBtn));

        const amount = (Number(b.price) * Number(b.commission_rate) / 100).toFixed(3);

        const tr = document.createElement('tr');
        tr.append(
            cell(b.id),
            cell(b.parent?.name ?? '-'),
            cell(b.nursery?.name ?? '-'),
            cell(b.price),
            cell(badge),
            cell(input),
            cell(amount),
            cell(saveBtn)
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

    const {
        ok,
        data
    } = await apiFetch('/admin/bookings?' + new URLSearchParams({
        page
    }));

    if (!ok) {
        showError('common.error');
        return;
    }

    rows = data.data;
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

    if (!confirm(t('commissions.confirm'))) return;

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

    button.disabled = false;

    if (!ok) {
        showError(status === 422 ? 'commissions.invalid' : 'common.error');
        return;
    }

    booking.commission_rate = data.booking.commission_rate;
    renderRows();
}

prevBtn.addEventListener('click', () => load(currentPage - 1));
nextBtn.addEventListener('click', () => load(currentPage + 1));

document.addEventListener('langchange', () => {
    renderRows();
    if (pageErrorKey) pageError.textContent = t(pageErrorKey);
});

load(1);
</script>
@endpush