{{-- The parent's sections, inside the top bar --}}
<nav class="acc-tabs" aria-label="Sections">
    @foreach ([
        'children' => 'parent.nav.children',
        'bookings' => 'parent.nav.bookings',
        'report' => 'parent.nav.report',
        'payments' => 'parent.nav.payments',
        'tickets' => 'support.nav',
    ] as $section => $label)
        @php
            $active = request()->is("parent/{$section}*");
        @endphp
        <a href="/parent/{{ $section }}" class="acc-tab {{ $active ? 'is-active' : '' }}"
            @if ($active) aria-current="page" @endif data-i18n="{{ $label }}"></a>
    @endforeach
</nav>

<script>
// On a narrow screen the row scrolls; start it at the open section (after the words are filled in)
addEventListener('load', () => document.querySelector('.acc-tab.is-active')?.scrollIntoView({ block: 'nearest', inline: 'center' }));
</script>
