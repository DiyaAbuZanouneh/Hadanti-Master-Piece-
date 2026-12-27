@extends('site.layout')

@section('title_key', 'site.pricing.title')
@section('subtitle_key', 'site.pricing.subtitle')

@section('content')
<section class="lp-section lp-pp-section">
    <img class="lp-deco lp-deco--giraffe" src="{{ asset('images/play/ani-04-525x1024.png') }}" alt="" aria-hidden="true">
    <div class="lp-wrap">
        <p class="lp-alert" id="pageError" hidden></p>

        <div id="content" hidden>
            <h2 class="lp-pp__title" data-i18n="site.pricing.policyTitle"></h2>
            <ol class="lp-timeline" id="policyList"></ol>
            <p class="lp-muted lp-timeline__text" id="policyText"></p>

            <h2 class="lp-pp__title" data-i18n="site.pricing.howTitle"></h2>
            <ol class="lp-pay" id="paySteps"></ol>
            <p class="lp-note" data-i18n="site.pricing.note"></p>

            <div class="lp-endband">
                <p data-i18n="site.pricing.endTitle"></p>
                <a href="/nurseries" class="lp-btn" data-i18n="site.pricing.browse"></a>
            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
let pricing = null;

function render() {
    if (!pricing) return;

    document.getElementById('content').hidden = false;

    const policy = pricing.policy;
    const stops = [
        ['100%', fill('site.pricing.policyFull', { days: policy.full_refund_days })],
        [policy.partial_refund_percent + '%', fill('site.pricing.policyPartial', { percent: policy.partial_refund_percent })],
        ['0%', fill('site.pricing.policyNone', { percent: policy.partial_refund_percent })],
    ];
    document.getElementById('policyList').replaceChildren(...stops.map(([percent, text]) => {
        const item = mk('li', 'lp-timeline__stop');
        item.append(mk('strong', '', percent), mk('p', '', text));
        return item;
    }));
    document.getElementById('policyText').textContent = policy.description || '';

    document.getElementById('paySteps').replaceChildren(...['how1', 'how2', 'how3', 'how4'].map((key, i) => {
        const item = mk('li', 'lp-pay__step');
        item.append(mk('b', '', i + 1), mk('p', '', fill('site.pricing.' + key, { hours: pricing.payment_timeout_hours })));
        return item;
    }));
}

async function load() {
    const { ok, data } = await siteFetch('/pricing');

    if (!ok) {
        const error = document.getElementById('pageError');
        error.textContent = t('site.error');
        error.hidden = false;
        return;
    }

    pricing = data;
    render();
}

document.addEventListener('langchange', render);
load();
</script>
@endpush
