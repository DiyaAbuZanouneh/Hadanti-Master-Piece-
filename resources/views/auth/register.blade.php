<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title data-i18n="auth.register.title">إنشاء حساب - دليل</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('css/auth-motion.css') }}">
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='14' fill='%23ec774b'/%3E%3Ctext x='32' y='45' text-anchor='middle' font-family='Tahoma,Arial' font-size='40' font-weight='700' fill='white'%3E%D8%AF%3C/text%3E%3C/svg%3E">
    <script src="{{ asset('js/admin/theme.js') }}"></script>
</head>

<body class="login login--split">
    @include('auth.partials.aside', ['photo' => 'images/kids/sq-03-1-1024x1024.jpg'])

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
            <h1 class="login__title" data-i18n="auth.register.heading"></h1>
            <p class="login__subtitle" data-i18n="auth.register.subtitle"></p>

            <div class="alert" id="errorBox" hidden></div>

            <form id="registerForm">
                <fieldset class="role-pick">
                    <legend data-i18n="auth.role"></legend>
                    @foreach (['parent', 'owner'] as $role)
                        <label class="role-card">
                            <input type="radio" name="role" value="{{ $role }}" @checked($role === 'parent')>
                            <span class="role-card__body">
                                <strong data-i18n="auth.role.{{ $role }}"></strong>
                                <small data-i18n="auth.role.{{ $role }}Hint"></small>
                            </span>
                        </label>
                    @endforeach
                </fieldset>

                <div class="form-group">
                    <label for="name" data-i18n="auth.name"></label>
                    <div class="field">
                        <svg class="field__icon" viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2M12 11a4 4 0 100-8 4 4 0 000 8z" />
                        </svg>
                        <input type="text" id="name" class="input" required maxlength="150" autocomplete="name">
                    </div>
                </div>

                <div class="form-group">
                    <label for="email" data-i18n="login.email"></label>
                    <div class="field">
                        <svg class="field__icon" viewBox="0 0 24 24" aria-hidden="true">
                            <path
                                d="M4 5h16a2 2 0 012 2v10a2 2 0 01-2 2H4a2 2 0 01-2-2V7a2 2 0 012-2zM22 7l-10 6L2 7" />
                        </svg>
                        <input type="email" id="email" class="input" required maxlength="190" autocomplete="email">
                    </div>
                </div>

                <div class="form-group">
                    <label for="phone" data-i18n="auth.phone"></label>
                    <div class="field">
                        <svg class="field__icon" viewBox="0 0 24 24" aria-hidden="true">
                            <path
                                d="M22 16.9v3a2 2 0 01-2.2 2 19.8 19.8 0 01-8.6-3.1 19.5 19.5 0 01-6-6A19.8 19.8 0 012.1 4.2 2 2 0 014.1 2h3a2 2 0 012 1.7c.1 1 .4 1.9.7 2.8a2 2 0 01-.5 2.1L8 9.9a16 16 0 006 6l1.3-1.3a2 2 0 012.1-.4c.9.3 1.8.6 2.8.7a2 2 0 011.7 2z" />
                        </svg>
                        <input type="tel" id="phone" class="input" dir="ltr" maxlength="20" autocomplete="tel">
                    </div>
                </div>

                <div class="form-group">
                    <label for="password" data-i18n="login.password"></label>
                    <div class="field">
                        <svg class="field__icon" viewBox="0 0 24 24" aria-hidden="true">
                            <path
                                d="M5 11h14a1 1 0 011 1v8a1 1 0 01-1 1H5a1 1 0 01-1-1v-8a1 1 0 011-1zM8 11V7a4 4 0 018 0v4" />
                        </svg>
                        <input type="password" id="password" class="input" required minlength="8"
                            autocomplete="new-password">
                        <button type="button" class="field__eye" aria-label="Show password">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12zM12 15a3 3 0 100-6 3 3 0 000 6z" />
                                <path class="eye-slash" d="M3 3l18 18" />
                            </svg>
                        </button>
                    </div>
                    <small class="cell-sub" data-i18n="auth.passwordHint"></small>
                </div>

                <div class="form-group">
                    <label for="passwordConfirm" data-i18n="auth.passwordConfirm"></label>
                    <div class="field">
                        <svg class="field__icon" viewBox="0 0 24 24" aria-hidden="true">
                            <path
                                d="M5 11h14a1 1 0 011 1v8a1 1 0 01-1 1H5a1 1 0 01-1-1v-8a1 1 0 011-1zM8 11V7a4 4 0 018 0v4" />
                        </svg>
                        <input type="password" id="passwordConfirm" class="input" required autocomplete="new-password">
                    </div>
                </div>

                <button type="submit" id="submitBtn" class="btn btn--block login__submit">
                    <span data-i18n="auth.registerSubmit"></span>
                </button>
            </form>

            <p class="login__back">
                <span data-i18n="auth.haveAccount"></span>
                <a href="/login" data-i18n="auth.loginLink"></a>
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
    redirectIfLoggedIn();

    const form = document.getElementById('registerForm');
    const submitBtn = document.getElementById('submitBtn');

    function errorKeyFor(status, data) {
        if (status === 429) return 'login.error.tooMany';
        if (status !== 422) return 'login.error.generic';

        const errors = data.errors ?? {};
        if (errors.email) return 'auth.error.emailTaken';
        if (errors.password) return 'auth.error.password';
        if (errors.phone) return 'auth.error.phone';

        return 'auth.error.validation';
    }

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        hideFormError();

        const password = document.getElementById('password').value;

        if (password !== document.getElementById('passwordConfirm').value) {
            showFormError('auth.error.mismatch');
            return;
        }

        submitBtn.disabled = true;

        const email = document.getElementById('email').value.trim();

        try {
            const {
                ok,
                status,
                data
            } = await apiFetch('/register', {
                method: 'POST',
                body: JSON.stringify({
                    name: document.getElementById('name').value.trim(),
                    email,
                    phone: document.getElementById('phone').value.trim() || null,
                    password,
                    password_confirmation: password,
                    role: document.querySelector('input[name="role"]:checked').value,
                }),
            });

            if (!ok) {
                showFormError(errorKeyFor(status, data));
                return;
            }

            sessionStorage.setItem('pending_email', email);
            sessionStorage.setItem('pending_remember', '0');

            // The code is sent here; the verify page only offers a resend
            await apiFetch('/email/verification/send', {
                method: 'POST',
                body: JSON.stringify({
                    email
                }),
            });

            location.href = '/verify-email';
        } catch (err) {
            showFormError('login.error.generic');
        } finally {
            submitBtn.disabled = false;
        }
    });
    </script>
</body>

</html>