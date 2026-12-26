{{-- The photo half of the sign-in pages; hidden on small screens --}}
<aside class="auth-aside" style="--auth-photo: url('{{ asset($photo) }}')">
    <a href="/" class="auth-aside__brand">
        <img src="{{ asset('images/logo-icon.png') }}" alt="">
        <span data-i18n="login.brand"></span>
    </a>
    <p class="brand-slogan" data-i18n="brand.slogan"></p>

    <div class="auth-aside__text">
        <p class="auth-aside__title" data-i18n="login.tagline"></p>
        <ul class="auth-aside__points">
            <li data-i18n="auth.aside.p1"></li>
            <li data-i18n="auth.aside.p2"></li>
            <li data-i18n="auth.aside.p3"></li>
        </ul>
    </div>
</aside>
