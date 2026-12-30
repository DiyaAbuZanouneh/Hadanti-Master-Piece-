<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title data-i18n="forgot.title">تغيير كلمة السر</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('css/auth-motion.css') }}">
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='14' fill='%23ec774b'/%3E%3Ctext x='32' y='45' text-anchor='middle' font-family='Tahoma,Arial' font-size='40' font-weight='700' fill='white'%3E%D8%AF%3C/text%3E%3C/svg%3E">
    <script src="{{ asset('js/admin/theme.js') }}"></script>
</head>

<body class="login login--split">
    @include('auth.partials.aside', ['photo' => 'images/kids/sq-02.jpg'])

    <header class="login__header">
        <a href="/" class="login__brand" aria-label="Dalil">
            <div>
                <div class="login__name" data-i18n="login.brand"></div>
                <div class="login__sub" data-i18n="login.tagline"></div>
            </div>
        </a>
        <div class="login__tools">
            <button type="button" id="themeBtn" class="btn btn--ghost" aria-label="Theme">🌙</button>
            <button type="button" id="langBtn" class="btn btn--ghost" data-i18n="lang.switch">English</button>
        </div>
    </header>

    <main class="login__main">
        <div class="login__card">
            <h1 class="login__title" data-i18n="forgot.title"></h1>
            <p class="login__subtitle" id="hint"></p>

            <div class="alert" id="errorBox" hidden></div>

            <form id="emailForm">
                <div class="form-group">
                    <label for="email" data-i18n="login.email"></label>
                    <div class="field">
                        <svg class="field__icon" viewBox="0 0 24 24" aria-hidden="true">
                            <path
                                d="M4 5h16a2 2 0 012 2v10a2 2 0 01-2 2H4a2 2 0 01-2-2V7a2 2 0 012-2zM22 7l-10 6L2 7" />
                        </svg>
                        <input type="email" id="email" class="input" required autocomplete="username">
                    </div>
                </div>

                <button type="submit" class="btn btn--block login__submit" data-i18n="forgot.send"></button>
            </form>

            <form id="resetForm" hidden>
                <div class="form-group">
                    <label for="code" data-i18n="forgot.code"></label>
                    <div class="field">
                        <svg class="field__icon" viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10zM9 12l2 2 4-4" />
                        </svg>
                        <input type="text" id="code" class="input" inputmode="numeric" pattern="[0-9]{6}" maxlength="6"
                            required autocomplete="one-time-code">
                    </div>
                </div>

                <div class="form-group">
                    <label for="password" data-i18n="forgot.password"></label>
                    <div class="field">
                        <svg class="field__icon" viewBox="0 0 24 24" aria-hidden="true">
                            <path
                                d="M5 11h14a1 1 0 011 1v8a1 1 0 01-1 1H5a1 1 0 01-1-1v-8a1 1 0 011-1zM8 11V7a4 4 0 018 0v4" />
                        </svg>
                        <input type="password" id="password" class="input" minlength="8" required
                            autocomplete="new-password">
                        <button type="button" class="field__eye" data-target="password" aria-label="Show password">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12zM12 15a3 3 0 100-6 3 3 0 000 6z" />
                                <path class="eye-slash" d="M3 3l18 18" />
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="form-group">
                    <label for="confirmation" data-i18n="forgot.confirm"></label>
                    <div class="field">
                        <svg class="field__icon" viewBox="0 0 24 24" aria-hidden="true">
                            <path
                                d="M5 11h14a1 1 0 011 1v8a1 1 0 01-1 1H5a1 1 0 01-1-1v-8a1 1 0 011-1zM8 11V7a4 4 0 018 0v4" />
                        </svg>
                        <input type="password" id="confirmation" class="input" minlength="8" required
                            autocomplete="new-password">
                        <button type="button" class="field__eye" data-target="confirmation" aria-label="Show password">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12zM12 15a3 3 0 100-6 3 3 0 000 6z" />
                                <path class="eye-slash" d="M3 3l18 18" />
                            </svg>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn--block login__submit" data-i18n="forgot.change"></button>
            </form>

            <p class="login__back">
                <a href="{{ request('from') === 'admin' ? '/admin/login' : '/login' }}" data-i18n="forgot.back"></a>
            </p>
        </div>
    </main>

    <footer class="login__footer">
        © {{ date('Y') }} <span data-i18n="login.footer"></span>
    </footer>

    <script src="{{ asset('js/admin/i18n.js') }}"></script>
    <script src="{{ asset('js/admin/api.js') }}"></script>
    <script src="{{ asset('js/auth-motion.js') }}"></script>
    <script>
    const emailForm = document.getElementById('emailForm');
    const resetForm = document.getElementById('resetForm');
    const emailInput = document.getElementById('email');
    const errorBox = document.getElementById('errorBox');
    const hint = document.getElementById('hint');

    let hintKey = 'forgot.hintEmail';
    let errorKey = null;

    function render() {
        hint.textContent = t(hintKey);
        errorBox.hidden = !errorKey;
        if (errorKey) errorBox.textContent = t(errorKey);
    }

    function showError(key) {
        errorKey = key;
        render();
    }

    async function post(form, path, payload) {
        const button = form.querySelector('button[type="submit"]');
        button.disabled = true;
        showError(null);

        try {
            const res = await apiFetch(path, {
                method: 'POST',
                body: JSON.stringify(payload),
            });

            if (res.ok) return true;

            const errors = {
                400: 'forgot.error.code',
                422: 'forgot.error.validation',
                429: 'login.error.tooMany',
            };
            showError(errors[res.status] ?? 'common.error');
        } catch (err) {
            showError('common.error');
        } finally {
            button.disabled = false;
        }

        return false;
    }

    document.querySelectorAll('.field__eye').forEach((eye) => {
        eye.addEventListener('click', () => {
            const input = document.getElementById(eye.dataset.target);
            input.type = input.type === 'password' ? 'text' : 'password';
            eye.classList.toggle('is-visible', input.type === 'text');
        });
    });

    emailForm.addEventListener('submit', async (e) => {
        e.preventDefault();

        if (!await post(emailForm, '/password/otp', {
                email: emailInput.value
            })) return;

        emailForm.hidden = true;
        resetForm.hidden = false;
        hintKey = 'forgot.hintCode';
        render();
        flash('flash.codeSent');
    });

    resetForm.addEventListener('submit', async (e) => {
        e.preventDefault();

        const changed = await post(resetForm, '/password/reset', {
            email: emailInput.value,
            code: document.getElementById('code').value,
            password: document.getElementById('password').value,
            password_confirmation: document.getElementById('confirmation').value,
        });

        if (!changed) return;

        flashNext('forgot.done');
        clearToken();
        location.href = document.querySelector('.login__back a').getAttribute('href');
    });

    document.addEventListener('langchange', render);
    render();
    </script>
</body>

</html>