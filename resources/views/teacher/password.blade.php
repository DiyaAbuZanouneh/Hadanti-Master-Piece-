<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title data-i18n="teacher.password.title">تغيير كلمة السر</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
    <link rel="icon" type="image/png" href="{{ asset('images/logo-icon.png') }}">
    <script src="{{ asset('js/admin/theme.js') }}"></script>
</head>

<body class="login">
    <header class="login__header">
        <a href="/" class="login__brand">
            <img src="{{ asset('images/logo-icon.png') }}" alt="" class="login__logo">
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
            <h1 class="login__title" data-i18n="teacher.password.title"></h1>
            <p class="login__subtitle" data-i18n="teacher.password.subtitle"></p>

            <div class="alert" id="errorBox" hidden></div>

            <form id="passwordForm">
                <div class="form-group">
                    <label for="currentPassword" data-i18n="teacher.password.current"></label>
                    <input type="password" id="currentPassword" class="input" required autocomplete="current-password">
                </div>

                <div class="form-group">
                    <label for="newPassword" data-i18n="teacher.password.new"></label>
                    <input type="password" id="newPassword" class="input" minlength="8" required
                        autocomplete="new-password">
                </div>

                <div class="form-group">
                    <label for="confirmPassword" data-i18n="teacher.password.confirm"></label>
                    <input type="password" id="confirmPassword" class="input" minlength="8" required
                        autocomplete="new-password">
                </div>

                <button type="submit" id="submitBtn" class="btn btn--block login__submit"
                    data-i18n="profile.changePassword"></button>
            </form>
        </div>
    </main>

    <footer class="login__footer">
        © {{ date('Y') }} <span data-i18n="login.footer"></span>
    </footer>

    <script src="{{ asset('js/admin/i18n.js') }}"></script>
    <script src="{{ asset('js/admin/api.js') }}"></script>
    <script src="{{ asset('js/auth.js') }}"></script>
    <script>
    const form = document.getElementById('passwordForm');
    const submitBtn = document.getElementById('submitBtn');

    // Only a teacher who still has the temporary password stays on this page
    async function guard() {
        if (!getToken()) {
            location.href = '/login';
            return;
        }

        const {
            ok,
            data
        } = await apiFetch('/me');

        if (ok && !(data.role === 'teacher' && data.must_change_password)) {
            location.href = homeFor(data.role);
        }
    }

    function errorKeyFor(status, data) {
        if (status === 429) return 'login.error.tooMany';
        if (status !== 422) return 'login.error.generic';

        return data.errors?.current_password ? 'teacher.error.current' : 'teacher.error.rules';
    }

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        hideFormError();

        const current = document.getElementById('currentPassword').value;
        const password = document.getElementById('newPassword').value;
        const confirmation = document.getElementById('confirmPassword').value;

        if (password !== confirmation) {
            showFormError('teacher.error.mismatch');
            return;
        }

        submitBtn.disabled = true;

        try {
            const {
                ok,
                status,
                data
            } = await apiFetch('/teacher/password', {
                method: 'POST',
                body: JSON.stringify({
                    current_password: current,
                    password,
                    password_confirmation: confirmation,
                }),
            });

            if (!ok) {
                showFormError(errorKeyFor(status, data));
                return;
            }

            flashNext('teacher.flash.passwordChanged');
            location.href = homeFor('teacher');
        } catch (err) {
            showFormError('login.error.generic');
        } finally {
            submitBtn.disabled = false;
        }
    });

    guard();
    </script>
</body>

</html>