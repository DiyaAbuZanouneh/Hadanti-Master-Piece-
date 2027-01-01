{{-- Summary cards above a list. Each card: total (key in /admin/stats), label, icon, tone, hint. --}}
<div class="stats-grid stats-grid--kpi {{ count($cards) === 3 ? '' : 'stats-grid--four' }}">
    @foreach ($cards as $card)
        <div class="stat stat--{{ $card['tone'] }}">
            <div class="stat__head">
                <span class="stat__icon" style="--icon: var(--i-{{ $card['icon'] }})"></span>
                <span class="stat__label" data-i18n="dashboard.cards.{{ $card['label'] }}"></span>
            </div>
            <div class="stat__value" data-total="{{ $card['total'] }}">-</div>
            @isset($card['hint'])
                <div class="stat__hint" data-i18n="dashboard.hints.{{ $card['hint'] }}"></div>
            @endisset
        </div>
    @endforeach
</div>

@push('scripts')
<script>
(() => {
    let totals = null;

    function show() {
        if (!totals) return;

        document.querySelectorAll('[data-total]').forEach((box) => {
            const key = box.dataset.total;
            let value = totals[key];
            if (key === 'average_rating') value = value.toFixed(1) + ' / 5';
            if (key === 'commission' || key === 'revenue') value = Number(value).toLocaleString(getLang(), { maximumFractionDigits: 3 });
            box.textContent = value;
        });
    }

    async function refresh() {
        const { ok, data } = await send('/admin/stats');
        if (!ok) return;

        totals = {
            ...data.totals,
            approved: data.nurseries_by_status.approved,
            // expired, or running out within 30 days
            expiring: data.expiring_licenses.length,
        };
        show();
    }

    // the numbers follow whatever the page below saves or deletes
    const send = window.apiFetch;
    window.apiFetch = async (path, options) => {
        const result = await send(path, options);
        if (result.ok && options?.method && options.method !== 'GET') refresh();

        return result;
    };

    document.addEventListener('langchange', show);
    refresh();
})();
</script>
@endpush
