@extends('parent.layouts.app')

@section('title_key', 'parent.receipt.title')

@section('content')
<div class="alert" id="pageError" hidden></div>

<div class="card card--section" id="receiptCard" hidden>
    <h2 class="chart__title" data-i18n="parent.receipt.title"></h2>
    <dl class="details" id="receiptDetails"></dl>

    <div class="modal__actions no-print">
        <button type="button" id="printBtn" class="btn" data-i18n="parent.receipt.print"></button>
        <a href="/parent/payments" class="btn btn--ghost" data-i18n="parent.receipt.back"></a>
    </div>
</div>
@endsection

@push('scripts')
<script>
const pageError = document.getElementById('pageError');
const receiptCard = document.getElementById('receiptCard');
const receiptDetails = document.getElementById('receiptDetails');
const PAYMENT_ID = location.pathname.split('/')[3];

let receipt = null;

function renderReceipt() {
    if (!receipt) return;

    receiptDetails.replaceChildren();

    [
        ['parent.receipt.number', receipt.number],
        ['nurseries.col.date', formatDate(receipt.date)],
        ['parent.payments.kind', t('parent.payments.type.' + receipt.type)],
        ['parent.receipt.parent', receipt.parent],
        ['parent.receipt.nursery', receipt.nursery],
        ['parent.receipt.child', receipt.child],
        ['parent.receipt.booking', '#' + receipt.booking_id],
        ['parent.receipt.period', formatDate(receipt.start_date) + ' - ' + formatDate(receipt.end_date)],
        ['parent.payments.amount', (receipt.type === 'refund' ? '-' : '') + Number(receipt.amount).toFixed(3)],
    ].forEach(([key, value]) => {
        receiptDetails.append(el('dt', '', t(key)), el('dd', '', value ?? '-'));
    });
}

async function load() {
    const {
        ok,
        data
    } = await apiFetch('/parent/payments/' + PAYMENT_ID + '/receipt');

    if (!ok) {
        pageError.textContent = t('parent.receipt.notFound');
        pageError.hidden = false;
        return;
    }

    receipt = data.receipt;
    receiptCard.hidden = false;
    renderReceipt();
}

document.getElementById('printBtn').addEventListener('click', () => window.print());
document.addEventListener('langchange', renderReceipt);

load();
</script>
@endpush
