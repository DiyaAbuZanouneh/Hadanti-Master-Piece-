{{-- The cancellation policy the parent agrees to; shared by the bookings and tickets pages --}}
<div class="card card--section" id="policyBox" hidden>
    <h3 data-i18n="parent.policy.title"></h3>
    <ul id="policyList"></ul>
    <p class="muted" id="policyNote" hidden></p>
</div>

@push('scripts')
<script>
let cancellationPolicy = null;

function policyLines() {
    if (!cancellationPolicy) return [];

    const days = cancellationPolicy.full_refund_days;
    const percent = cancellationPolicy.partial_refund_percent;

    return [
        t('parent.policy.full').replace('{days}', days),
        t('parent.policy.partial').replace('{days}', days).replace('{percent}', percent),
        t('parent.policy.started').replace('{percent}', percent),
    ];
}

// One line for a place where the parent decides: before paying, or while asking to cancel
function policyShort() {
    if (!cancellationPolicy) return '';

    return t('parent.policy.short')
        .replace('{days}', cancellationPolicy.full_refund_days)
        .replace('{percent}', cancellationPolicy.partial_refund_percent);
}

// What cancelling today returns, as the server worked it out for a paid booking
function estimateText(booking) {
    if (!booking?.refund_estimate) return '';

    return t('parent.policy.estimate').replace('{amount}', Number(booking.refund_estimate.amount).toLocaleString(getLang(), {
        maximumFractionDigits: 3
    }));
}

function renderPolicy() {
    const box = document.getElementById('policyBox');
    const list = document.getElementById('policyList');
    const note = document.getElementById('policyNote');

    list.replaceChildren(...policyLines().map((line) => el('li', '', line)));

    note.textContent = cancellationPolicy?.description ?? '';
    note.hidden = !cancellationPolicy?.description;
    box.hidden = !cancellationPolicy;
}

async function loadPolicy() {
    const {
        ok,
        data
    } = await apiFetch('/parent/cancellation-policy');

    // The policy is extra information: the page works without it
    if (!ok) return;

    cancellationPolicy = data;
    renderPolicy();
    document.dispatchEvent(new Event('policyloaded'));
}

document.addEventListener('langchange', renderPolicy);
loadPolicy();
</script>
@endpush
