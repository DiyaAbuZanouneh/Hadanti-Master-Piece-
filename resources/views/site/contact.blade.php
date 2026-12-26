@extends('site.layout')

@section('title_key', 'site.contact.title')
@section('subtitle_key', 'site.contact.subtitle')

@section('content')
<section class="lp-section lp-ct">
    <img class="lp-deco lp-deco--bee" src="{{ asset('images/play/Animal-11.png') }}" alt="" aria-hidden="true">
    <div class="lp-wrap lp-post">
        <div class="lp-quick">
            <a class="lp-quick__card lp-quick__card--chat" href="#form" id="quickChat">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 12a8 8 0 0 1-11.8 7L4 20l1.1-4.6A8 8 0 1 1 21 12z"/></svg>
                <strong data-i18n="site.contact.chatCard"></strong>
                <span data-i18n="site.contact.chatText"></span>
            </a>
            <a class="lp-quick__card lp-quick__card--call" href="#form" id="quickCall">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.5c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.8 2.1z"/></svg>
                <strong data-i18n="site.contact.callCard"></strong>
                <span data-i18n="site.contact.callText"></span>
            </a>
            <a class="lp-quick__card lp-quick__card--mail" href="#form" id="quickMail">
                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                <strong data-i18n="site.contact.mailCard"></strong>
                <span data-i18n="site.contact.mailText"></span>
            </a>
        </div>

        <div class="lp-letter" id="letter">
        <form class="lp-ct__form lp-form" id="form" novalidate>
                <div class="lp-letter__stamp" aria-hidden="true"><img src="{{ asset('images/play/Animal-5-791x1024.png') }}" alt=""></div>
                <div class="lp-field">
                    <label for="nameInput" data-i18n="site.contact.name"></label>
                    <input type="text" id="nameInput" class="lp-input" maxlength="100" required>
                </div>
    
                <div class="lp-field">
                    <label for="emailInput" data-i18n="site.contact.email"></label>
                    <input type="email" id="emailInput" class="lp-input" maxlength="150" dir="ltr" required>
                </div>
    
                <div class="lp-field">
                    <label for="subjectInput" data-i18n="site.contact.subject"></label>
                    <input type="text" id="subjectInput" class="lp-input" maxlength="150">
                </div>
    
                <div class="lp-field">
                    <label for="messageInput" data-i18n="site.contact.message"></label>
                    <textarea id="messageInput" class="lp-input" rows="6" minlength="10" maxlength="2000" required></textarea>
                </div>
    
                <p class="lp-alert" id="formError" hidden></p>
                <p class="lp-success" id="formSuccess" hidden></p>
    
                <button type="submit" id="sendBtn" class="lp-btn lp-btn--aqua" data-i18n="site.contact.send"></button>
            </form>
            <svg class="lp-letter__envelope" viewBox="0 0 120 80" aria-hidden="true"><rect x="3" y="3" width="114" height="74" rx="10"/><path d="M5 8 60 46 115 8"/></svg>
        </div>

        <div class="lp-endband">
            <p data-i18n="site.contact.faqTitle"></p>
            <a href="/faq" class="lp-btn" data-i18n="site.contact.faqLink"></a>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
const form = document.getElementById('form');
const formError = document.getElementById('formError');
const formSuccess = document.getElementById('formSuccess');
const sendBtn = document.getElementById('sendBtn');

let errorKey = null;
let successKey = null;

function showError(key) {
    errorKey = key;
    successKey = null;
    formSuccess.hidden = true;
    formError.textContent = t(key);
    formError.hidden = false;
}

function showSuccess(key) {
    successKey = key;
    errorKey = null;
    formError.hidden = true;
    formSuccess.textContent = t(key);
    formSuccess.hidden = false;
}

const letter = document.getElementById('letter');

// the numbers are written once, in the footer
[['quickChat', 'a[href^="https://wa.me/"]'], ['quickCall', 'a[href^="tel:"]']].forEach(([id, selector]) => {
    const source = document.querySelector('.lp-footer ' + selector);
    if (!source) return;
    const card = document.getElementById(id);
    card.href = source.href;
    if (id === 'quickChat') { card.target = '_blank'; card.rel = 'noopener'; }
});
document.getElementById('quickMail').addEventListener('click', (e) => {
    e.preventDefault();
    document.getElementById('nameInput').focus();
    form.scrollIntoView({ behavior: 'smooth', block: 'center' });
});

form.addEventListener('submit', async (e) => {
    e.preventDefault();
    formError.hidden = true;
    formSuccess.hidden = true;

    const payload = {
        name: document.getElementById('nameInput').value.trim(),
        email: document.getElementById('emailInput').value.trim(),
        subject: document.getElementById('subjectInput').value.trim() || null,
        message: document.getElementById('messageInput').value.trim(),
    };

    if (!payload.name || !payload.email || payload.message.length < 10) {
        showError('site.contact.invalid');
        return;
    }

    sendBtn.disabled = true;
    const { ok, status } = await siteFetch('/contact', { method: 'POST', body: JSON.stringify(payload) });
    sendBtn.disabled = false;

    if (!ok) {
        showError(status === 422 ? 'site.contact.invalid' : status === 429 ? 'site.contact.throttle' : 'site.error');
        return;
    }

    // the letter folds into an envelope and flies off, then a fresh one comes back
    letter.classList.add('is-sent');
    setTimeout(() => { form.reset(); showSuccess('site.contact.sent'); }, 1200);
    setTimeout(() => letter.classList.remove('is-sent'), 2600);
});

document.addEventListener('langchange', () => {
    if (errorKey) formError.textContent = t(errorKey);
    if (successKey) formSuccess.textContent = t(successKey);
});
</script>
@endpush
