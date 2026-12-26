// Shared by the landing page and the public pages: the account chip and the mobile menu
(function () {
    var HOME = { admin: '/admin', owner: '/owner', teacher: '/teacher/profile', parent: '/parent/profile' };
    var PROFILE = { admin: '/admin/profile', owner: '/owner/profile', teacher: '/teacher/profile', parent: '/parent/profile' };
    var WITH_DASHBOARD = ['admin', 'owner'];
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
                document.getElementById('menuName').textContent = user.name;
                document.getElementById('menuEmail').textContent = user.email;
                document.getElementById('menuProfile').href = PROFILE[user.role] || home;

                var dashboard = document.getElementById('menuDashboard');
                dashboard.href = home;
                dashboard.hidden = WITH_DASHBOARD.indexOf(user.role) === -1;

                if (user.photo) {
                    var url = /^https?:\/\//.test(user.photo) ? user.photo : '/storage/' + encodeURI(user.photo);
                    var avatar = document.getElementById('userAvatar');
                    avatar.textContent = '';
                    avatar.style.backgroundImage = 'url("' + url + '")';
                }

                document.getElementById('guestBtns').hidden = true;
                document.getElementById('userChip').hidden = false;
                document.body.classList.add('is-signed-in');
                // the footer's shortcuts for this role
                document.querySelectorAll('.lp-footer [data-role="' + user.role + '"]').forEach(function (link) { link.hidden = false; });
                applySignedInLinks();
                window.initNotifMenu(user.role, token);
            })
            .catch(function () {});
    }

    // the menu that opens from the name and photo
    var chip = document.getElementById('userChip');
    var menu = document.getElementById('accountMenu');

    function showMenu(open) {
        menu.hidden = !open;
        chip.setAttribute('aria-expanded', open ? 'true' : 'false');
    }

    if (chip && menu) {
        chip.addEventListener('click', function () { showMenu(menu.hidden); });

        document.addEventListener('click', function (e) {
            if (!e.target.closest('.lp-account')) showMenu(false);
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') showMenu(false);
        });

        document.getElementById('menuLogout').addEventListener('click', function () {
            var leave = function () {
                localStorage.removeItem('auth_token');
                sessionStorage.removeItem('auth_token');
                location.reload();
            };

            fetch('/api/logout', { method: 'POST', headers: { Accept: 'application/json', Authorization: 'Bearer ' + token } })
                .then(leave, leave);
        });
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
