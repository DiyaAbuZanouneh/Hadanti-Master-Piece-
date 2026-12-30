{{-- The teacher's sections, inside the top bar --}}
<nav class="acc-tabs" aria-label="Sections">
    @foreach ([
        'teacher' => 'teacher.nav.today',
        'teacher/report' => 'teacher.nav.report',
        'teacher/activities' => 'teacher.nav.activities',
        'teacher/support' => 'support.nav',
    ] as $path => $label)
        @php
            $active = request()->is($path);
        @endphp
        <a href="/{{ $path }}" class="acc-tab {{ $active ? 'is-active' : '' }}"
            @if ($active) aria-current="page" @endif data-i18n="{{ $label }}"></a>
    @endforeach
</nav>

<script>
// On a narrow screen the row scrolls; start it at the open section (after the words are filled in)
addEventListener('load', () => document.querySelector('.acc-tab.is-active')?.scrollIntoView({ block: 'nearest', inline: 'center' }));
</script>
