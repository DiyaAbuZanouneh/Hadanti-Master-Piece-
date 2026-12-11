/* Register page: password strength bar and "passwords match" hint. Visual only. */
(function () {
    'use strict';

    var password = document.getElementById('password');
    var confirmInput = document.getElementById('passwordConfirm') || document.getElementById('confirmation');
    if (!password) return;

    var meter = document.createElement('div');
    meter.className = 'pw-meter';
    meter.dataset.level = '0';
    meter.setAttribute('aria-hidden', 'true');
    for (var i = 0; i < 4; i++) meter.appendChild(document.createElement('span'));

    var group = password.closest('.form-group');
    var field = password.closest('.field');
    field.insertAdjacentElement('afterend', meter);

    function score(value) {
        var points = 0;
        if (value.length >= 8) points++;
        if (/[a-z]/.test(value) && /[A-Z]/.test(value)) points++;
        if (/\d/.test(value)) points++;
        if (/[^A-Za-z0-9]/.test(value) || value.length >= 12) points++;
        return value.length === 0 ? 0 : Math.max(points, 1);
    }

    function update() {
        meter.dataset.level = String(score(password.value));

        if (confirmInput) {
            var match = confirmInput.value !== '' && confirmInput.value === password.value;
            confirmInput.closest('.field').classList.toggle('is-match', match);
        }
    }

    password.addEventListener('input', update);
    if (confirmInput) confirmInput.addEventListener('input', update);
    void group;
})();

/* Verify email page: six dots that fill while the code is typed. Visual only. */
(function () {
    'use strict';

    var code = document.getElementById('code');
    if (!code) return;

    var dots = document.createElement('div');
    dots.className = 'code-dots';
    dots.setAttribute('aria-hidden', 'true');
    for (var i = 0; i < 6; i++) dots.appendChild(document.createElement('span'));
    code.closest('.field').insertAdjacentElement('afterend', dots);

    function update() {
        var length = code.value.replace(/\D/g, '').length;
        dots.classList.toggle('is-full', length === 6);
        Array.prototype.forEach.call(dots.children, function (dot, index) {
            dot.classList.toggle('is-on', index < length);
        });
    }

    code.addEventListener('input', update);
    update();
})();
