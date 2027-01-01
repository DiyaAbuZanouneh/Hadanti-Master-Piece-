{{-- Three summary cards the page fills itself with setCards({ key: value }). Each card: key, icon, tone. --}}
<div class="stats-grid stats-grid--kpi">
    @foreach ($cards as [$key, $icon, $tone])
        <div class="stat stat--{{ $tone }}">
            <div class="stat__head">
                <span class="stat__icon" style="--icon: var(--i-{{ $icon }})"></span>
                <span class="stat__label" data-i18n="pageCards.{{ $key }}"></span>
            </div>
            <div class="stat__value"><bdi data-card="{{ $key }}">-</bdi></div>
        </div>
    @endforeach
</div>

@push('scripts')
<script>
function setCards(values) {
    Object.entries(values).forEach(([key, value]) => {
        const box = document.querySelector('[data-card="' + key + '"]');
        if (box) box.textContent = value ?? '-';
    });
}
</script>
@endpush
