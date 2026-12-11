@extends('site.layout')

@section('title_key', 'site.contact.title')
@section('subtitle_key', 'site.contact.subtitle')

@section('content')
<section class="lp-section lp-ct">
    <img class="lp-deco lp-deco--bee" src="{{ asset('images/play/Animal-11.png') }}" alt="" aria-hidden="true">
    <div class="lp-wrap lp-ct__grid">
        <div class="lp-ct__side">
            <div class="lp-ct__art">
                <span class="lp-ct__blob" aria-hidden="true"></span>
                <img src="{{ asset('images/play/Animal-5-791x1024.png') }}" alt="" aria-hidden="true">
                <img class="lp-ct__flower" src="{{ asset('images/play/Untitled-7-copy.png') }}" alt="" aria-hidden="true">
            </div>
        </div>
        <form class="lp-ct__form lp-form" id="form" novalidate>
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

    form.reset();
    showSuccess('site.contact.sent');
});

document.addEventListener('langchange', () => {
    if (errorKey) formError.textContent = t(errorKey);
    if (successKey) formSuccess.textContent = t(successKey);
});
</script>
@endpush
