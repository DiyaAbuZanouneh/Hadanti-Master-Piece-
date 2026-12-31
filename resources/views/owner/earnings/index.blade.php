@extends('owner.layouts.app')

@section('title_key', 'owner.nav.earnings')

@section('content')
<div class="alert" id="pageError" hidden></div>

<div class="card" id="noNursery" hidden>
    <p class="muted" data-i18n="owner.earnings.noNursery"></p>
    <a href="/owner" class="btn" data-i18n="owner.nav.nursery"></a>
</div>

<div id="earnings" hidden>
    <div class="stats-grid stats-grid--mini">
        <div class="stat stat--blue">
            <div class="stat__head">
                <span class="stat__icon" style="--icon: var(--i-calendar)"></span>
                <span class="stat__label" data-i18n="owner.earnings.count"></span>
            </div>
            <div class="stat__value" id="statCount">-</div>
        </div>
        <div class="stat stat--amber">
            <div class="stat__head">
                <span class="stat__icon" style="--icon: var(--i-card)"></span>
                <span class="stat__label" data-i18n="owner.earnings.total"></span>
            </div>
            <div class="stat__value" id="statTotal">-</div>
        </div>
        <div class="stat stat--red">
            <div class="stat__head">
                <span class="stat__icon" style="--icon: var(--i-percent)"></span>
                <span class="stat__label" data-i18n="owner.earnings.commission"></span>
            </div>
            <div class="stat__value" id="statCommission">-</div>
        </div>
        <div class="stat stat--green">
            <div class="stat__head">
                <span class="stat__icon" style="--icon: var(--i-chart)"></span>
                <span class="stat__label" data-i18n="owner.earnings.net"></span>
            </div>
            <div class="stat__value" id="statNet">-</div>
        </div>
    </div>

    <div class="card">
        <div class="card__head">
            <h2 class="chart__title" data-i18n="owner.earnings.listTitle"></h2>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th data-i18n="owner.earnings.child"></th>
                        <th data-i18n="owner.earnings.period"></th>
                        <th data-i18n="owner.earnings.price"></th>
                        <th data-i18n="owner.earnings.commission"></th>
                        <th data-i18n="owner.earnings.net"></th>
                    </tr>
                </thead>
                <tbody id="tbody"></tbody>
            </table>
        </div>

        <p class="muted" id="emptyMsg" data-i18n="owner.earnings.empty" hidden></p>

        <div class="pagination">
            <button type="button" id="prevBtn" class="btn btn--ghost" data-i18n="common.prev"></button>
            <span id="pageInfo"></span>
            <button type="button" id="nextBtn" class="btn btn--ghost" data-i18n="common.next"></button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const pageError = document.getElementById('pageError');
const noNursery = document.getElementById('noNursery');
const earnings = document.getElementById('earnings');
const tbody = document.getElementById('tbody');
const emptyMsg = document.getElementById('emptyMsg');
const prevBtn = document.getElementById('prevBtn');
const nextBtn = document.getElementById('nextBtn');
const pageInfo = document.getElementById('pageInfo');

let rows = [];
let currentPage = 1;
let lastPage = 1;
let pageErrorKey = null;

function showPageError(key) {
    pageErrorKey = key;
    pageError.textContent = t(key);
    pageError.hidden = false;
}

function periodText(b) {
    const start = formatDate(b.start_date);
    return b.type === 'daily' ? start : `${start} → ${formatDate(b.end_date)}`;
}

function renderRows() {
    tbody.replaceChildren();
    emptyMsg.hidden = rows.length > 0;

    rows.forEach((b) => {
        const tr = el('tr');
        const period = stacked(t('bookings.type.' + b.type), periodText(b));
        // a cancelled booking is listed for the money that was not refunded
        if (b.status === 'cancelled') period.appendChild(statusBadge(b.status));

        tr.append(
            cell(b.child.name),
            cell(period),
            cell(b.amount),
            cell(stacked(b.commission, `${Number(b.commission_rate)}%`)),
            cell(b.net)
        );
        tbody.appendChild(tr);
    });

    pageInfo.textContent = currentPage + ' / ' + lastPage;
    prevBtn.disabled = currentPage <= 1;
    nextBtn.disabled = currentPage >= lastPage;
}

async function load(page = 1) {
    const clearSkeleton = skeletonRows(document.getElementById('tbody'));
    const {
        ok,
        data
    } = await apiFetch('/owner/earnings?page=' + page);
    clearSkeleton();

    if (!ok) {
        showPageError('common.error');
        return;
    }

    noNursery.hidden = data.has_nursery;
    earnings.hidden = !data.has_nursery;
    if (!data.has_nursery) return;

    document.getElementById('statCount').textContent = data.totals.count;
    document.getElementById('statTotal').textContent = data.totals.total;
    document.getElementById('statCommission').textContent = data.totals.commission;
    document.getElementById('statNet').textContent = data.totals.net;

    rows = data.bookings.data;
    currentPage = data.bookings.current_page;
    lastPage = data.bookings.last_page;
    renderRows();
}

prevBtn.addEventListener('click', () => load(currentPage - 1));
nextBtn.addEventListener('click', () => load(currentPage + 1));

document.addEventListener('langchange', () => {
    renderRows();
    if (pageErrorKey) pageError.textContent = t(pageErrorKey);
});

load();
</script>
@endpush