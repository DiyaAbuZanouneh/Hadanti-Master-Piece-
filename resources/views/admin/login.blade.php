<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title data-i18n="login.title">تسجيل دخول الأدمن</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
    <script src="{{ asset('js/admin/theme.js') }}"></script>
</head>

<body class="auth">
    <section class="auth__hero">
        <div class="auth__brandrow">
            <div class="auth__logo"><img src="{{ asset('images/logo.jpg') }}" alt="Hadanti"></div>
            <div>
                <div class="auth__name" data-i18n="login.brand"></div>
                <div class="auth__tag" data-i18n="login.tagline"></div>
            </div>
        </div>

        <h2 class="auth__welcome" data-i18n="login.welcome"></h2>
        <p class="auth__welcome-text" data-i18n="login.welcomeText"></p>

        <ul class="auth__chips">
            <li><span class="chip-dot" style="background:#2b8fd6"></span><span data-i18n="login.chip.nurseries"></span>
            </li>
            <li><span class="chip-dot" style="background:#f59e0b"></span><span data-i18n="login.chip.bookings"></span>
            </li>
            <li><span class="chip-dot" style="background:#7bc160"></span><span data-i18n="login.chip.programs"></span>
            </li>
            <li><span class="chip-dot" style="background:#e0488f"></span><span data-i18n="login.chip.parents"></span>
            </li>
        </ul>
    </section>

    <div class="auth__bg" aria-hidden="true">
        <span class="fl" style="top:8%;left:6%;--r:-8deg;--d:9s;--delay:0s;color:#e0488f;font-size:3.5rem">abc</span>
        <span class="fl" style="top:16%;left:30%;--r:8deg;--d:11s;--delay:-3s;color:#2b8fd6;font-size:2.6rem">123</span>
        <span class="fl" style="top:70%;left:5%;--r:-6deg;--d:10s;--delay:-5s;color:#7bc160;font-size:4rem">أب</span>
        <span class="fl" style="top:80%;left:32%;--r:0deg;--d:8s;--delay:-2s;color:#fbc72c;font-size:2rem">★</span>
        <span class="fl" style="top:6%;left:56%;--r:5deg;--d:12s;--delay:-6s;color:#f59e0b;font-size:2.4rem">٥</span>
        <span class="fl" style="top:44%;left:48%;--r:-10deg;--d:13s;--delay:-4s;color:#2b8fd6;font-size:3rem">ت</span>
        <span class="fl" style="top:84%;left:58%;--r:6deg;--d:9.5s;--delay:-7s;color:#e0488f;font-size:2.6rem">A</span>
        <span class="fl"
            style="top:12%;left:80%;--r:-5deg;--d:10.5s;--delay:-1s;color:#7bc160;font-size:3.2rem">7</span>
        <span class="fl" style="top:52%;left:90%;--r:9deg;--d:11.5s;--delay:-8s;color:#f59e0b;font-size:3rem">ج</span>
        <span class="fl"
            style="top:78%;left:84%;--r:-7deg;--d:9s;--delay:-3.5s;color:#2b8fd6;font-size:2.8rem">42</span>
        <span class="fl"
            style="top:30%;left:68%;--r:0deg;--d:8.5s;--delay:-5.5s;color:#fbc72c;font-size:1.8rem">★</span>
        <span class="fl" style="top:62%;left:22%;--r:4deg;--d:12.5s;--delay:-9s;color:#7bc160;font-size:2.2rem">B</span>
    </div>

    <main class="auth__panel">
        <div class="auth__lang">
            <button type="button" id="themeBtn" class="btn btn--ghost" aria-label="Theme">🌙</button>
            <button type="button" id="langBtn" class="btn btn--ghost" data-i18n="lang.switch">English</button>
        </div>

        <div class="auth__box">
            <span class="auth__badge" data-i18n="login.badge"></span>
            <h1 class="auth__title" data-i18n="login.heading"></h1>
            <p class="auth__subtitle" data-i18n="login.subtitle"></p>

            <div class="alert" id="errorBox" hidden></div>

            <form id="loginForm">
                <div class="form-group">
                    <label for="email" data-i18n="login.email"></label>
                    <input type="email" id="email" class="input" required autocomplete="username">
                </div>

                <div class="form-group">
                    <label for="password" data-i18n="login.password"></label>
                    <div class="input-wrap">
                        <input type="password" id="password" class="input" required autocomplete="current-password">
                        <button type="button" id="togglePw" class="input-eye" aria-label="Show password">👁</button>
                    </div>
                </div>

                <button type="submit" id="submitBtn" class="btn btn--block auth__submit">
                    <span data-i18n="login.submit"></span>
                    <span aria-hidden="true">←</span>
                </button>
            </form>

            <p class="auth__back">
                <a href="/admin/forgot-password" data-i18n="login.forgot"></a>
            </p>

            <p class="auth__back">
                <span data-i18n="login.notAdmin"></span>
                <a href="/" data-i18n="login.back"></a>
            </p>
        </div>
    </main>

    <script src="{{ asset('js/admin/i18n.js') }}"></script>
    <script src="{{ asset('js/admin/api.js') }}"></script>
    <script>
    if (getToken()) {
        location.href = '/admin';
    }

    document.getElementById('togglePw').addEventListener('click', () => {
        const pw = document.getElementById('password');
        pw.type = pw.type === 'password' ? 'text' : 'password';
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

            setToken(data.token);

            if (data.user.role !== 'admin') {
                await apiFetch('/logout', {
                    method: 'POST'
                });
                clearToken();
                showError('login.error.notAdmin');
                return;
            }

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