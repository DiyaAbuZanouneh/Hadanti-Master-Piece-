{{-- The sections of the teacher's page; the chosen one shows underneath --}}
<nav class="acc-tabs" id="sections" aria-label="Sections">
    @foreach ([
        'teacher' => 'teacher.nav.today',
        'teacher/report' => 'teacher.nav.report',
        'teacher/activities' => 'teacher.nav.activities',
        'teacher/info' => 'teacher.nav.info',
        'teacher/support' => 'support.nav',
    ] as $path => $label)
        @php
            // "My profile" opens on the first section
            $active = request()->is($path) || ($path === 'teacher' && request()->is('teacher/profile'));
        @endphp
        <a href="/{{ $path }}#sections" class="acc-tab {{ $active ? 'is-active' : '' }}"
            @if ($active) aria-current="page" @endif data-i18n="{{ $label }}"></a>
    @endforeach
</nav>
