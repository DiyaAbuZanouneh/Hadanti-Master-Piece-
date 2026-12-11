@php
    // Change these four lines to your real accounts and numbers
    $facebook = 'https://facebook.com/';
    $instagram = 'https://instagram.com/';
    $whatsapp = '962700000000';   // country code + number, digits only
    $phone = '+962700000000';
@endphp
<footer class="lp-footer">
    <div class="lp-wrap lp-footer__grid">
        <div class="lp-footer__brand">
            <a href="/" class="lp-brand">
                <img src="{{ asset('images/logo-icon.png') }}" alt="" class="lp-brand__logo">
                <span data-i18n="login.brand"></span>
            </a>
            <p data-i18n="footer.tagline"></p>
        </div>

        <nav class="lp-footer__links" aria-label="Footer">
            <h3 data-i18n="footer.links"></h3>
            <a href="/nurseries" data-i18n="landing.nav.nurseries"></a>
            <a href="/pricing" data-i18n="landing.nav.pricing"></a>
            <a href="/for-nurseries" data-i18n="landing.nav.forNurseries"></a>
            <a href="/contact" data-i18n="landing.nav.contact"></a>
            <a href="/faq" data-i18n="landing.nav.faq"></a>
        </nav>

        <div class="lp-footer__social">
            <h3 data-i18n="footer.follow"></h3>
            <div class="lp-social">
                <a class="lp-social__btn lp-social__btn--facebook" href="{{ $facebook }}" target="_blank" rel="noopener" aria-label="Facebook">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z" /></svg>
                </a>
                <a class="lp-social__btn lp-social__btn--instagram" href="{{ $instagram }}" target="_blank" rel="noopener" aria-label="Instagram">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="2" y="2" width="20" height="20" rx="5" /><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z" /><path d="M17.5 6.5h.01" /></svg>
                </a>
                <a class="lp-social__btn lp-social__btn--whatsapp" href="https://wa.me/{{ $whatsapp }}" target="_blank" rel="noopener" aria-label="WhatsApp">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z" /></svg>
                </a>
                <a class="lp-social__btn lp-social__btn--phone" href="tel:{{ $phone }}" aria-label="Phone">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z" /></svg>
                </a>
            </div>
            <a class="lp-footer__phone" href="tel:{{ $phone }}" dir="ltr">{{ $phone }}</a>
        </div>
    </div>

    <div class="lp-wrap lp-footer__copy">
        © {{ date('Y') }} <span data-i18n="login.footer"></span>
    </div>
</footer>
