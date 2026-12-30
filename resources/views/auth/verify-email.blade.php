<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title data-i18n="auth.verify.title">تأكيد البريد الإلكتروني - دليل</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('css/auth-motion.css') }}">
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='14' fill='%23ec774b'/%3E%3Ctext x='32' y='45' text-anchor='middle' font-family='Tahoma,Arial' font-size='40' font-weight='700' fill='white'%3E%D8%AF%3C/text%3E%3C/svg%3E">
    <script src="{{ asset('js/admin/theme.js') }}"></script>
</head>

<body class="login login--split">
    @include('auth.partials.aside', ['photo' => 'images/kids/sq-02.jpg'])

    <header class="login__header">
        <a href="/" class="login__brand">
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
            <h1 class="login__title" data-i18n="auth.verify.heading"></h1>
            <p class="login__subtitle">
                <span data-i18n="auth.verify.subtitle"></span>
                <strong id="emailShown" dir="ltr"></strong>
            </p>

            <div class="alert" id="errorBox" hidden></div>

            <form id="verifyForm">
                <div class="form-group">
                    <label for="code" data-i18n="auth.verify.code"></label>
                    <div class="field">
                        <svg class="field__icon" viewBox="0 0 24 24" aria-hidden="true">
                            <path
                                d="M5 11h14a1 1 0 011 1v8a1 1 0 01-1 1H5a1 1 0 01-1-1v-8a1 1 0 011-1zM8 11V7a4 4 0 018 0v4" />
                        </svg>
                        <input type="text" id="code" class="input" dir="ltr" required inputmode="numeric" maxlength="6"
                            pattern="[0-9]{6}" autocomplete="one-time-code"
                            style="letter-spacing: 4px; text-align: center">
                    </div>
                </div>

                <button type="submit" id="submitBtn" class="btn btn--block login__submit">
                    <span data-i18n="auth.verify.submit"></span>
                </button>
            </form>

            <p class="login__back">
                <button type="button" id="resendBtn" class="btn btn--ghost"></button>
            </p>
            <p class="login__back">
                <a href="/register" data-i18n="auth.verify.wrongEmail"></a>
            </p>
        </div>
    </main>

    <footer class="login__footer">
        © {{ date('Y') }} <span data-i18n="login.footer"></span>
    </footer>

    <script src="{{ asset('js/admin/i18n.js') }}"></script>
    <script src="{{ asset('js/admin/api.js') }}"></script>
    <script src="{{ asset('js/auth.js') }}"></script>
    <script src="{{ asset('js/auth-motion.js') }}"></script>
    <script>
    const email = sessionStorage.getItem('pending_email');

    if (!email) {
        location.href = '/login';
    }

    redirectIfLoggedIn();

    document.getElementById('emailShown').textContent = email;

    const form = document.getElementById('verifyForm');
    const submitBtn = document.getElementById('submitBtn');
    const codeInput = document.getElementById('code');
    const resendBtn = document.getElementById('resendBtn');

    codeInput.addEventListener('input', () => {
        codeInput.value = codeInput.value.replace(/\D/g, '');
    });

    // Resend cooldown: a code was just sent when this page opened
    let cooldown = 0;
    let timer = null;

    function renderResend() {
        resendBtn.disabled = cooldown > 0;
        resendBtn.textContent = cooldown > 0 ?
            `${t('auth.verify.resendIn')} ${cooldown}` :
            t('auth.verify.resend');
    }

    function startCooldown(seconds = 60) {
        cooldown = seconds;
        renderResend();
        clearInterval(timer);
        timer = setInterval(() => {
            cooldown--;
            renderResend();
            if (cooldown <= 0) clearInterval(timer);
        }, 1000);
    }

    document.addEventListener('langchange', renderResend);
    startCooldown();

    resendBtn.addEventListener('click', async () => {
        hideFormError();
        resendBtn.disabled = true;

        try {
            const {
                ok,
                status
            } = await apiFetch('/email/verification/send', {
                method: 'POST',
                body: JSON.stringify({
                    email
                }),
            });

            if (!ok) {
                showFormError(status === 429 ? 'login.error.tooMany' : 'login.error.generic');
                renderResend();
                return;
            }

            flash('auth.verify.sent');
            startCooldown();
        } catch (err) {
            showFormError('login.error.generic');
            renderResend();
        }
    });

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        hideFormError();
        submitBtn.disabled = true;

        const remember = sessionStorage.getItem('pending_remember') === '1';

        try {
            const {
                ok,
                status,
                data
            } = await apiFetch('/email/verification/verify', {
                method: 'POST',
                body: JSON.stringify({
                    email,
                    code: codeInput.value,
                    remember
                }),
            });

            if (!ok) {
                if (status === 429) showFormError('login.error.tooMany');
                else if (status === 400 || status === 422) showFormError('auth.error.code');
                else showFormError('login.error.generic');
                return;
            }

            setToken(data.token, remember);
            sessionStorage.removeItem('pending_email');
            sessionStorage.removeItem('pending_remember');

            if (ROLE_HOME[data.user.role]) flashNext('flash.loggedIn');
            location.href = homeFor(data.user.role);
        } catch (err) {
            showFormError('login.error.generic');
        } finally {
            submitBtn.disabled = false;
        }
    });
    </script>
</body>

</html>