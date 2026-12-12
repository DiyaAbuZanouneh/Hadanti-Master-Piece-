// Shared by the landing page and the public pages: the account chip and the mobile menu
(function () {
    var HOME = { admin: '/admin', owner: '/owner', teacher: '/teacher', parent: '/parent/profile' };
    var home = null;

    // Pages that ask a visitor to sign up lead a signed-in user to their own page instead
    function applySignedInLinks() {
        if (!home) return;

        document.querySelectorAll('[data-signed-in-href]').forEach(function (link) {
            link.setAttribute('href', link.dataset.signedInHref.replace('{home}', home));
        });
    }

    document.addEventListener('site-rendered', applySignedInLinks);

    // Signed-in visitors see their name and photo instead of the login/register buttons
    var token = localStorage.getItem('auth_token') || sessionStorage.getItem('auth_token');

    if (token) {
        fetch('/api/me', { headers: { Accept: 'application/json', Authorization: 'Bearer ' + token } })
            .then(function (res) { return res.ok ? res.json() : null; })
            .then(function (user) {
                if (!user) return;

                home = HOME[user.role] || '/';

                document.getElementById('userName').textContent = user.name;
                document.getElementById('userChip').href = home;

                if (user.photo) {
                    var url = /^https?:\/\//.test(user.photo) ? user.photo : '/storage/' + encodeURI(user.photo);
                    var avatar = document.getElementById('userAvatar');
                    avatar.textContent = '';
                    avatar.style.backgroundImage = 'url("' + url + '")';
                }

                document.getElementById('guestBtns').hidden = true;
                document.getElementById('userChip').hidden = false;
                document.body.classList.add('is-signed-in');
                applySignedInLinks();
                window.initNotifMenu(user.role, token);
            })
            .catch(function () {});
    }

    var toggle = document.getElementById('navToggle');
    var links = document.getElementById('navLinks');

    if (toggle && links) {
        toggle.addEventListener('click', function () {
            var open = links.classList.toggle('is-open');
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    }
})();
