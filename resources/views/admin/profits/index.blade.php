@extends('admin.layouts.app')

@section('title_key', 'profits.title')

@section('content')
<div class="stats-grid stats-grid--kpi stats-grid--four profit-stats">
    <div class="stat stat--blue">
        <div class="stat__head">
            <span class="stat__icon" style="--icon: var(--i-card)"></span>
            <span class="stat__label" data-i18n="profits.paid"></span>
        </div>
        <div class="stat__value" id="statPaid">-</div>
    </div>
    <div class="stat stat--red">
        <div class="stat__head">
            <span class="stat__icon" style="--icon: var(--i-refresh)"></span>
            <span class="stat__label" data-i18n="profits.refunded"></span>
        </div>
        <div class="stat__value" id="statRefunded">-</div>
    </div>
    <div class="stat stat--amber">
        <div class="stat__head">
            <span class="stat__icon" style="--icon: var(--i-chart)"></span>
            <span class="stat__label" data-i18n="profits.net"></span>
        </div>
        <div class="stat__value" id="statNet">-</div>
    </div>
    <div class="stat stat--green">
        <div class="stat__head">
            <span class="stat__icon" style="--icon: var(--i-percent)"></span>
            <span class="stat__label" data-i18n="profits.commission"></span>
        </div>
        <div class="stat__value" id="statCommission">-</div>
    </div>
</div>

<div class="card">
    <div class="card__head">
        <h2 class="chart__title" data-i18n="profits.listTitle"></h2>
        <div class="toolbar toolbar--head">
            <div class="toolbar__field">
                <label for="monthInput" data-i18n="profits.month"></label>
                <input type="month" id="monthInput" class="input input--auto">
            </div>
            <button type="button" id="csvBtn" class="btn" data-i18n="profits.exportCsv" disabled></button>
            <button type="button" id="printBtn" class="btn btn--ghost" data-i18n="profits.print" disabled></button>
        </div>
    </div>

    <div class="alert" id="pageError" hidden></div>

    <div class="table-wrap table-wrap--paged">
        <table class="table profit-table">
            <thead>
                <tr>
                    <th data-i18n="bookings.col.nursery"></th>
                    <th data-i18n="profits.paid"></th>
                    <th data-i18n="profits.refunded"></th>
                    <th data-i18n="profits.net"></th>
                    <th data-i18n="profits.commission"></th>
                </tr>
            </thead>
            <tbody id="tbody"></tbody>
            <tfoot id="tfoot"></tfoot>
        </table>
    </div>

    <p class="muted" id="emptyMsg" data-i18n="profits.empty" hidden></p>

    <div class="pagination" id="pager" hidden>
        <button type="button" id="prevBtn" class="btn btn--ghost" data-i18n="common.prev"></button>
        <span id="pageInfo"></span>
        <button type="button" id="nextBtn" class="btn btn--ghost" data-i18n="common.next"></button>
    </div>
</div>
@endsection

@push('scripts')
<script>
const monthInput = document.getElementById('monthInput');
const tbody = document.getElementById('tbody');
const PER_PAGE = 6;
let currentPage = 1;
const tfoot = document.getElementById('tfoot');
const emptyMsg = document.getElementById('emptyMsg');
const pageError = document.getElementById('pageError');
const csvBtn = document.getElementById('csvBtn');
const printBtn = document.getElementById('printBtn');

const statFields = {
    paid: document.getElementById('statPaid'),
    refunded: document.getElementById('statRefunded'),
    net: document.getElementById('statNet'),
    commission: document.getElementById('statCommission'),
};

let report = null;

function money(value) {
    return Number(value).toFixed(3);
}

function moneyNode(value) {
    const node = el('span', 'num' + (Number(value) < 0 ? ' num--negative' : ''), money(value));
    node.dir = 'ltr';
    return node;
}

function shareBar(value, total) {
    const percent = total > 0 ? Math.min(Math.max(value / total * 100, 0), 100) : 0;

    const fill = el('span', 'share-bar__fill');
    fill.style.width = percent + '%';

    const bar = el('div', 'share-bar');
    bar.appendChild(fill);
    return bar;
}

function buildRow(name, item) {
    const tr = el('tr');
    const nameCell = el('td');
    const who = el('div', 'log-who');
    who.append(el('span', 'log-who__avatar', String(name).trim().charAt(0).toUpperCase()), el('span', '', name));
    nameCell.appendChild(who);
    tr.appendChild(nameCell);

    [item.paid, item.refunded, item.net, item.commission].forEach((value) => {
        const td = el('td');
        td.appendChild(moneyNode(value));
        tr.appendChild(td);
    });

    return tr;
}

function renderStats() {
    Object.entries(statFields).forEach(([key, field]) => {
        field.replaceChildren(moneyNode(report.totals[key]));
    });
}

// rows off the current page are only hidden, so a printout still has every nursery
function showPage() {
    const lines = [...tbody.children];
    const lastPage = Math.max(1, Math.ceil(lines.length / PER_PAGE));
    currentPage = Math.min(currentPage, lastPage);
    lines.forEach((tr, i) => { tr.hidden = Math.floor(i / PER_PAGE) + 1 !== currentPage; });

    document.getElementById('pager').hidden = lastPage === 1;
    document.getElementById('pageInfo').textContent = currentPage + ' / ' + lastPage;
    document.getElementById('prevBtn').disabled = currentPage === 1;
    document.getElementById('nextBtn').disabled = currentPage === lastPage;
}

document.getElementById('prevBtn').addEventListener('click', () => { currentPage--; showPage(); });
document.getElementById('nextBtn').addEventListener('click', () => { currentPage++; showPage(); });
monthInput.addEventListener('change', () => { currentPage = 1; });

function render() {
    if (!report) return;

    renderStats();

    const positiveTotal = report.rows.reduce((sum, row) => sum + Math.max(row.commission, 0), 0);

    tbody.replaceChildren(...report.rows.map((row) => {
        const tr = buildRow(row.nursery_name, row);
        tr.lastElementChild.appendChild(shareBar(row.commission, positiveTotal));
        return tr;
    }));
    showPage();

    emptyMsg.hidden = report.rows.length > 0;
    csvBtn.disabled = printBtn.disabled = report.rows.length === 0;

    if (report.rows.length === 0) {
        tfoot.replaceChildren();
        return;
    }

    tfoot.replaceChildren(buildRow(t('profits.total'), report.totals));
}

function csvText(value) {
    let text = String(value);
    if (/^[=+\-@\t\r]/.test(text)) text = "'" + text;

    return '"' + text.replace(/"/g, '""') + '"';
}

function csvLine(name, item) {
    return [csvText(name), money(item.paid), money(item.refunded), money(item.net), money(item.commission)].join(',');
}

function exportCsv() {
    const header = ['bookings.col.nursery', 'profits.paid', 'profits.refunded', 'profits.net', 'profits.commission']
        .map((key) => csvText(t(key)))
        .join(',');

    const lines = [
        header,
        ...report.rows.map((row) => csvLine(row.nursery_name, row)),
        csvLine(t('profits.total'), report.totals),
    ];

    const blob = new Blob(['\uFEFF' + lines.join('\r\n')], {
        type: 'text/csv;charset=utf-8'
    });

    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = `ghiras-profits-${report.month}.csv`;
    link.click();
    URL.revokeObjectURL(link.href);
}

async function load() {
    pageError.hidden = true;
    csvBtn.disabled = printBtn.disabled = true;

    const query = new URLSearchParams();
    if (monthInput.value) query.set('month', monthInput.value);

    const clearSkeleton = skeletonRows(document.getElementById('tbody'));
    const {
        ok,
        data
    } = await apiFetch('/admin/profits?' + query);
    clearSkeleton();

    if (!ok) {
        pageError.textContent = t('common.error');
        pageError.hidden = false;
        return;
    }

    report = data;
    monthInput.value = data.month;
    render();
}

monthInput.addEventListener('change', load);
csvBtn.addEventListener('click', exportCsv);
printBtn.addEventListener('click', () => window.print());

document.addEventListener('langchange', () => {
    render();
    if (!pageError.hidden) pageError.textContent = t('common.error');
});

load();
</script>
@endpush