// The notification list under the bell, shared by the public, parent and teacher pages
(function () {
    // The stored titles are English; these show them in the page language
    var TITLE_KEYS = {
        owner: {
            license_expiring: 'owner.notif.licenseExpiring', license_expired: 'owner.notif.licenseExpired',
            booking_expired: 'owner.notif.bookingExpired', booking_renewed: 'owner.notif.renewed',
            subscription_suspended: 'owner.notif.suspended', booking_cancelled: 'owner.notif.cancelled',
            ticket_replied: 'parent.notif.ticketReplied', nursery_edited: 'owner.notif.edited',
            license_renewal_approved: 'owner.notif.renewalApproved', license_renewal_rejected: 'owner.notif.renewalRejected',
        },
        teacher: {
            ticket_replied: 'parent.notif.ticketReplied', classroom_assigned: 'teacher.notif.assigned',
        },
        parent: {
            booking_accepted: 'parent.notif.accepted', booking_rejected: 'parent.notif.rejected',
            payment_received: 'parent.notif.paid', late_payment_refunded: 'parent.notif.latePayment',
            booking_cancelled: 'parent.notif.cancelled', ticket_replied: 'parent.notif.ticketReplied',
            booking_moved: 'parent.notif.moved', booking_refunded: 'parent.notif.refunded',
            booking_expired: 'parent.notif.expired', booking_renewed: 'parent.notif.renewed',
            renewal_failed: 'parent.notif.renewalFailed', subscription_suspended: 'parent.notif.suspended',
            cancellation_rejected: 'parent.notif.cancelRejected', daily_summary: 'parent.notif.summary',
        },
    };
    var ALERT_KEYS = { 'Fever': 'teacher.alert.kind.fever', 'Fall': 'teacher.alert.kind.fall', 'Health alert': 'teacher.alert.kind.other' };

    // The bell opens a list on the same page
    window.initNotifMenu = function (role, token, options) {
        var bell = document.getElementById('navBell');

        if (!bell || ['admin', 'owner', 'teacher', 'parent'].indexOf(role) === -1) return;

        var panel = document.getElementById('navNotif');
        var list = document.getElementById('navNotifList');
        var msg = document.getElementById('navNotifMsg');
        var more = document.getElementById('navNotifMore');
        var readAll = document.getElementById('navNotifReadAll');
        var items = [];
        var page = 1;
        var state = 'loading';
        var base = '/api/' + role + '/notifications';

        function api(url, method) {
            return fetch(url, {
                method: method || 'GET',
                headers: { Accept: 'application/json', Authorization: 'Bearer ' + token },
            }).then(function (res) { return res.ok ? res.json() : Promise.reject(res.status); });
        }

        function refreshCount() {
            api(base + '/unread-count').then(function (data) {
                var badge = document.getElementById('navBellCount');
                badge.textContent = data.count > 99 ? '99+' : data.count;
                badge.hidden = !data.count;
            }).catch(function () {});
        }

        function titleText(item) {
            if (role === 'admin') {
                var key = 'notif.type.' + item.type;
                return t(key) === key ? item.title : t(key);
            }
            if (item.type === 'child_alert') {
                return t('parent.notif.alert') + ': ' + (ALERT_KEYS[item.title] ? t(ALERT_KEYS[item.title]) : item.title);
            }
            return TITLE_KEYS[role][item.type] ? t(TITLE_KEYS[role][item.type]) : item.title;
        }

        function add(parent, tag, className, text) {
            var node = document.createElement(tag);
            node.className = className;
            node.textContent = text;
            parent.appendChild(node);
            return node;
        }

        function render() {
            list.replaceChildren();

            items.forEach(function (item) {
                var row = add(list, 'button', 'lp-notif__item' + (item.read_at ? '' : ' is-unread'), '');
                row.type = 'button';
                add(row, 'span', 'lp-notif__title', titleText(item));
                if (item.body) add(row, 'span', 'lp-notif__body', item.body);
                add(row, 'span', 'lp-notif__time', new Date(item.created_at).toLocaleString(getLang()));
                row.addEventListener('click', function (e) {
                    // the list is rebuilt, so keep the click away from the "outside click" handler
                    e.stopPropagation();
                    if (item.read_at) return;
                    api(base + '/' + item.id + '/read', 'PATCH').then(function () {
                        item.read_at = new Date().toISOString();
                        render();
                        refreshCount();
                    }).catch(function () {});
                });
            });

            var text = state === 'loading' ? '…' : state === 'error' ? t('common.error') : items.length ? '' : t('notif.empty');
            msg.textContent = text;
            msg.hidden = !text;
            readAll.hidden = !items.some(function (item) { return !item.read_at; });
        }

        function load(next) {
            state = 'loading';
            more.hidden = true;
            render();

            api(base + '?page=' + next).then(function (data) {
                page = data.current_page;
                items = page === 1 ? data.data : items.concat(data.data);
                state = 'done';
                more.hidden = page >= data.last_page;
                render();
                refreshCount();
            }).catch(function () {
                state = 'error';
                render();
            });
        }

        function setOpen(open) {
            panel.hidden = !open;
            bell.setAttribute('aria-expanded', open ? 'true' : 'false');
            if (open) {
                items = [];
                load(1);
            }
        }

        bell.hidden = false;
        bell.addEventListener('click', function () { setOpen(panel.hidden); });
        more.addEventListener('click', function (e) {
            e.stopPropagation();
            load(page + 1);
        });
        readAll.addEventListener('click', function (e) {
            e.stopPropagation();
            api(base + '/read-all', 'POST').then(function () {
                items.forEach(function (item) { item.read_at = item.read_at || new Date().toISOString(); });
                render();
                refreshCount();
            }).catch(function () {});
        });
        document.addEventListener('click', function (e) {
            if (!panel.hidden && !panel.contains(e.target) && !bell.contains(e.target)) setOpen(false);
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && !panel.hidden) {
                setOpen(false);
                bell.focus();
            }
        });
        document.addEventListener('langchange', function () {
            if (!panel.hidden) render();
        });

        refreshCount();
        if (!options || options.poll !== false) setInterval(refreshCount, 60000);
    };
})();
