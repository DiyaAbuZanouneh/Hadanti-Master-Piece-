@extends('site.layout')

@section('title_key', 'site.contact.title')
@section('subtitle_key', 'site.contact.subtitle')

@section('content')
@php
    // one place for the numbers: config/ghiras.php
    $phone = config('ghiras.phone');
    $shownPhone = preg_replace('/^(\+962)(\d)(\d{4})(\d{4})$/', '$1 $2 $3 $4', $phone);
    $email = config('ghiras.email');
@endphp
<section class="lp-section lp-ct lp-mail">
    <div class="lp-wrap">
        <p class="lp-mail__hours">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
            <span data-i18n="site.contact.hours"></span>
            <span data-i18n="site.contact.replyTime"></span>
        </p>

        <div class="lp-post lp-post--side">
            <div class="lp-letter" id="letter">
            <form class="lp-ct__form lp-form" id="form" novalidate>
                <div class="lp-mail__head">
                    <div>
                        <h2 data-i18n="site.contact.formTitle"></h2>
                        <p class="lp-muted" data-i18n="site.contact.formText"></p>
                    </div>
                </div>

                <div class="lp-field">
                    <label for="nameInput" data-i18n="site.contact.name"></label>
                    <div class="lp-mail__control"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
                        <input type="text" id="nameInput" class="lp-input" maxlength="100" required>
                    </div>
                </div>

                <div class="lp-field">
                    <label for="emailInput" data-i18n="site.contact.email"></label>
                    <div class="lp-mail__control"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                        <input type="email" id="emailInput" class="lp-input" maxlength="150" placeholder="name@example.com" required>
                    </div>
                </div>

                <div class="lp-field">
                    <label for="subjectInput" data-i18n="site.contact.subject"></label>
                    <div class="lp-mail__control"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5M12 8h.01"/></svg>
                        <input type="text" id="subjectInput" class="lp-input" maxlength="150">
                    </div>
                </div>

                <div class="lp-field">
                    <label for="messageInput" data-i18n="site.contact.message"></label>
                    <div class="lp-mail__control"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>
                        <textarea id="messageInput" class="lp-input" rows="4" minlength="10" maxlength="2000" required></textarea>
                    </div>
                </div>

                <p class="lp-alert" id="formError" hidden></p>
                <p class="lp-success" id="formSuccess" hidden></p>

                <button type="submit" id="sendBtn" class="lp-btn lp-mail__send">
                    <span data-i18n="site.contact.send"></span>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M22 2 11 13M22 2l-7 20-4-9-9-4z"/></svg>
                </button>
            </form>
            <svg class="lp-letter__envelope" viewBox="0 0 120 80" aria-hidden="true"><rect x="3" y="3" width="114" height="74" rx="10"/><path d="M5 8 60 46 115 8"/></svg>
            </div>

            <div class="lp-quick">
            <a class="lp-quick__card lp-quick__card--chat" href="https://wa.me/{{ config('ghiras.whatsapp') }}" target="_blank" rel="noopener">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 12a8 8 0 0 1-11.8 7L4 20l1.1-4.6A8 8 0 1 1 21 12z"/></svg>
                <strong data-i18n="site.contact.chatCard"></strong>
                <span data-i18n="site.contact.chatText"></span>
                <b class="lp-mail__value"><span data-i18n="site.contact.chatAction"></span> <bdi dir="ltr">{{ $shownPhone }}</bdi></b>
            </a>
            <a class="lp-quick__card lp-quick__card--call" href="tel:{{ $phone }}">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.5c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.8 2.1z"/></svg>
                <strong data-i18n="site.contact.callCard"></strong>
                <span data-i18n="site.contact.callText"></span>
                <b class="lp-mail__value"><span data-i18n="site.contact.callAction"></span> <bdi dir="ltr">{{ $shownPhone }}</bdi></b>
            </a>
            <a class="lp-quick__card lp-quick__card--mail" href="mailto:{{ $email }}">
                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                <strong data-i18n="site.contact.mailCard"></strong>
                <span data-i18n="site.contact.mailText"></span>
                <b class="lp-mail__value"><bdi dir="ltr">{{ $email }}</bdi></b>
            </a>
                <a class="lp-mail__faq" href="/faq" data-i18n="site.contact.faq"></a>
            </div>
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

// the hints inside the fields, in the reader's language
function hints() {
    [['nameInput', 'nameHint'], ['subjectInput', 'subjectHint'], ['messageInput', 'messageHint']].forEach(([id, key]) => {
        document.getElementById(id).placeholder = t('site.contact.' + key);
    });
}
document.addEventListener('DOMContentLoaded', hints);
hints();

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
    hints();
    if (errorKey) formError.textContent = t(errorKey);
    if (successKey) formSuccess.textContent = t(successKey);
});
</script>
@endpush
