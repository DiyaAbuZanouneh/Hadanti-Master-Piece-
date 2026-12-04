@extends('admin.layouts.app')

@section('title_key', 'profits.title')

@section('content')
<div class="card">
    <div class="toolbar">
        <label for="monthInput" data-i18n="profits.month"></label>
        <input type="month" id="monthInput" class="input input--auto">
        <button type="button" id="csvBtn" class="btn" data-i18n="profits.exportCsv" disabled></button>
        <button type="button" id="printBtn" class="btn btn--ghost" data-i18n="profits.print" disabled></button>
    </div>

    <div class="alert" id="pageError" hidden></div>

    <div class="table-wrap">
        <table class="table">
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
</div>
@endsection

@push('scripts')
<script>
const monthInput = document.getElementById('monthInput');
const tbody = document.getElementById('tbody');
const tfoot = document.getElementById('tfoot');
const emptyMsg = document.getElementById('emptyMsg');
const pageError = document.getElementById('pageError');
const csvBtn = document.getElementById('csvBtn');
const printBtn = document.getElementById('printBtn');


let report = null;

function money(value) {
    return Number(value).toFixed(3);
}

function buildRow(name, item) {
    const tr = document.createElement('tr');

    [name, money(item.paid), money(item.refunded), money(item.net), money(item.commission)].forEach((text) => {
        const td = document.createElement('td');
        td.textContent = text;
        tr.appendChild(td);
    });

    return tr;
}

function render() {
    if (!report) return;

    tbody.replaceChildren(...report.rows.map((row) => buildRow(row.nursery_name, row)));
    emptyMsg.hidden = report.rows.length > 0;
    csvBtn.disabled = printBtn.disabled = report.rows.length === 0;

    if (report.rows.length === 0) {
        tfoot.replaceChildren();
        return;
    }

    const total = buildRow(t('profits.total'), report.totals);
    total.style.fontWeight = 'bold';
    tfoot.replaceChildren(total);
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
    link.download = `hadanti-profits-${report.month}.csv`;
    link.click();
    URL.revokeObjectURL(link.href);
}

async function load() {
    pageError.hidden = true;
    csvBtn.disabled = printBtn.disabled = true;

    const query = new URLSearchParams();
    if (monthInput.value) query.set('month', monthInput.value);

    const {
        ok,
        data
    } = await apiFetch('/admin/profits?' + query);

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
document.getElementById('csvBtn').addEventListener('click', exportCsv);
document.getElementById('printBtn').addEventListener('click', () => window.print());

document.addEventListener('langchange', () => {
    render();
    if (!pageError.hidden) pageError.textContent = t('common.error');
});

load();
</script>
@endpush