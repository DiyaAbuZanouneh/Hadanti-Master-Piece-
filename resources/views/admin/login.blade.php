<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title data-i18n="login.title">تسجيل دخول الأدمن</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('css/auth-motion.css') }}">
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='14' fill='%23ec774b'/%3E%3Ctext x='32' y='45' text-anchor='middle' font-family='Tahoma,Arial' font-size='40' font-weight='700' fill='white'%3E%D8%AF%3C/text%3E%3C/svg%3E">
    <script src="{{ asset('js/admin/theme.js') }}"></script>
</head>

<body class="login">
    <header class="login__header">
        <a href="/" class="login__brand" aria-label="Dalil">
            <div>
                <div class="login__name" data-i18n="login.brand"></div>
                <div class="login__sub" data-i18n="login.panelName"></div>
            </div>
        </a>
        <div class="login__tools">
            <button type="button" id="themeBtn" class="btn btn--ghost" aria-label="Theme">🌙</button>
            <button type="button" id="langBtn" class="btn btn--ghost" data-i18n="lang.switch">English</button>
        </div>
    </header>

    <main class="login__main">
        <div class="login__card">
            <span class="login__badge" data-i18n="login.badge"></span>
            <h1 class="login__title" data-i18n="login.panelName"></h1>
            <p class="login__subtitle" data-i18n="login.subtitle"></p>

            <div class="login__notice">
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" />
                </svg>
                <span data-i18n="login.notice"></span>
            </div>

            <div class="alert" id="errorBox" hidden></div>

            <form id="loginForm">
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

                <div class="form-group">
                    <label for="password" data-i18n="login.password"></label>
                    <div class="field">
                        <svg class="field__icon" viewBox="0 0 24 24" aria-hidden="true">
                            <path
                                d="M5 11h14a1 1 0 011 1v8a1 1 0 01-1 1H5a1 1 0 01-1-1v-8a1 1 0 011-1zM8 11V7a4 4 0 018 0v4" />
                        </svg>
                        <input type="password" id="password" class="input" required autocomplete="current-password">
                        <button type="button" id="togglePw" class="field__eye" aria-label="Show password">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12zM12 15a3 3 0 100-6 3 3 0 000 6z" />
                                <path class="eye-slash" d="M3 3l18 18" />
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="login__row">
                    <label class="login__remember">
                        <input type="checkbox" id="remember">
                        <span data-i18n="login.remember"></span>
                    </label>
                    <a class="login__forgot" href="/forgot-password?from=admin" data-i18n="login.forgot"></a>
                </div>

                <button type="submit" id="submitBtn" class="btn btn--block login__submit">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M15 3h4a2 2 0 012 2v14a2 2 0 01-2 2h-4M10 17l5-5-5-5M15 12H3" />
                    </svg>
                    <span data-i18n="login.submit"></span>
                </button>
            </form>

            <p class="login__back">
                <span data-i18n="login.notAdmin"></span>
                <a href="/" data-i18n="login.back"></a>
            </p>
        </div>
    </main>

    <footer class="login__footer">
        © {{ date('Y') }} <span data-i18n="login.footer"></span>
    </footer>

    <script src="{{ asset('js/admin/i18n.js') }}"></script>
    <script src="{{ asset('js/admin/api.js') }}"></script>
    <script>
    if (getToken()) {
        location.href = '/admin';
    }

    const togglePw = document.getElementById('togglePw');
    togglePw.addEventListener('click', () => {
        const pw = document.getElementById('password');
        pw.type = pw.type === 'password' ? 'text' : 'password';
        togglePw.classList.toggle('is-visible', pw.type === 'text');
    });

    const form = document.getElementById('loginForm');
    const errorBox = document.getElementById('errorBox');
    const submitBtn = document.getElementById('submitBtn');
    let errorKey = null;

    function showError(key) {
        errorKey = key;
        errorBox.textContent = t(key);
        errorBox.hidden = false;
    }

    function hideError() {
        errorKey = null;
        errorBox.hidden = true;
    }

    document.addEventListener('langchange', () => {
        if (errorKey) {
            errorBox.textContent = t(errorKey);
        }
    });

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        hideError();
        submitBtn.disabled = true;

        try {
            const {
                ok,
                status,
                data
            } = await apiFetch('/login', {
                method: 'POST',
                body: JSON.stringify({
                    email: document.getElementById('email').value,
                    password: document.getElementById('password').value,
                    remember: document.getElementById('remember').checked,
                }),
            });

            if (!ok) {
                if (status === 401) showError('login.error.invalid');
                else if (status === 403) showError('login.error.inactive');
                else if (status === 422) showError('login.error.validation');
                else if (status === 429) showError('login.error.tooMany');
                else showError('login.error.generic');
                return;
            }

            setToken(data.token, document.getElementById('remember').checked);

            if (data.user.role !== 'admin') {
                await apiFetch('/logout', {
                    method: 'POST'
                });
                clearToken();
                showError('login.error.notAdmin');
                return;
            }

            flashNext('flash.loggedIn');
            location.href = '/admin';
        } catch (err) {
            showError('login.error.generic');
        } finally {
            submitBtn.disabled = false;
        }
    });
    </script>
</body>

</html>