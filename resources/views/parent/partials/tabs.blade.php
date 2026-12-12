{{-- The sections of the parent's page; the chosen one shows underneath --}}
<nav class="acc-tabs" id="sections" aria-label="Sections">
    @foreach ([
        'workplace' => 'parent.nav.workplace',
        'children' => 'parent.nav.children',
        'bookings' => 'parent.nav.bookings',
        'report' => 'parent.nav.report',
        'payments' => 'parent.nav.payments',
        'tickets' => 'parent.nav.tickets',
    ] as $section => $label)
        @php
            // "My profile" opens on the first section
            $active = request()->is("parent/{$section}*") || ($section === 'workplace' && request()->is('parent/profile'));
        @endphp
        <a href="/parent/{{ $section }}#sections" class="acc-tab {{ $active ? 'is-active' : '' }}"
            @if ($active) aria-current="page" @endif data-i18n="{{ $label }}"></a>
    @endforeach
</nav>
