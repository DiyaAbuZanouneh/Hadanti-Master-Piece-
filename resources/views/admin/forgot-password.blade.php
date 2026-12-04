<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title data-i18n="forgot.title">تغيير كلمة السر</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
    <script src="{{ asset('js/admin/theme.js') }}"></script>
</head>

<body class="auth">
    <main class="auth__panel">
        <div class="auth__lang">
            <button type="button" id="themeBtn" class="btn btn--ghost" aria-label="Theme">🌙</button>
            <button type="button" id="langBtn" class="btn btn--ghost" data-i18n="lang.switch">English</button>
        </div>

        <div class="auth__box">
            <h1 class="auth__title" data-i18n="forgot.title"></h1>
            <p class="auth__subtitle" id="hint"></p>

            <div class="alert" id="errorBox" hidden></div>

            <form id="emailForm">
                <div class="form-group">
                    <label for="email" data-i18n="login.email"></label>
                    <input type="email" id="email" class="input" required autocomplete="username">
                </div>

                <button type="submit" class="btn btn--block auth__submit" data-i18n="forgot.send"></button>
            </form>

            <form id="resetForm" hidden>
                <div class="form-group">
                    <label for="code" data-i18n="forgot.code"></label>
                    <input type="text" id="code" class="input" inputmode="numeric" pattern="[0-9]{6}" maxlength="6"
                        required autocomplete="one-time-code">
                </div>

                <div class="form-group">
                    <label for="password" data-i18n="forgot.password"></label>
                    <input type="password" id="password" class="input" minlength="8" required
                        autocomplete="new-password">
                </div>

                <div class="form-group">
                    <label for="confirmation" data-i18n="forgot.confirm"></label>
                    <input type="password" id="confirmation" class="input" minlength="8" required
                        autocomplete="new-password">
                </div>

                <button type="submit" class="btn btn--block auth__submit" data-i18n="forgot.change"></button>
            </form>

            <p class="auth__back">
                <a href="/admin/login" data-i18n="forgot.back"></a>
            </p>
        </div>
    </main>

    <script src="{{ asset('js/admin/i18n.js') }}"></script>
    <script src="{{ asset('js/admin/api.js') }}"></script>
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
        const button = form.querySelector('button');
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

    emailForm.addEventListener('submit', async (e) => {
        e.preventDefault();

        if (!await post(emailForm, '/admin/password/otp', {
                email: emailInput.value
            })) return;

        emailForm.hidden = true;
        resetForm.hidden = false;
        hintKey = 'forgot.hintCode';
        render();
    });

    resetForm.addEventListener('submit', async (e) => {
        e.preventDefault();

        const changed = await post(resetForm, '/admin/password/reset', {
            email: emailInput.value,
            code: document.getElementById('code').value,
            password: document.getElementById('password').value,
            password_confirmation: document.getElementById('confirmation').value,
        });

        if (!changed) return;

        alert(t('forgot.done'));
        clearToken();
        location.href = '/admin/login';
    });

    document.addEventListener('langchange', render);
    render();
    </script>
</body>

</html>