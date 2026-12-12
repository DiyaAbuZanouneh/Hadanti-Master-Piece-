{{-- The list that opens under the bell; public/js/notif-menu.js fills it --}}
<div class="lp-notif" id="navNotif" role="region" aria-label="Notifications" hidden>
    <div class="lp-notif__head">
        <strong data-i18n="notif.title"></strong>
        <button type="button" id="navNotifReadAll" class="lp-notif__readall" data-i18n="notif.readAll"></button>
    </div>
    <div class="lp-notif__list" id="navNotifList"></div>
    <p class="lp-notif__msg" id="navNotifMsg" hidden></p>
    <button type="button" id="navNotifMore" class="lp-notif__more" data-i18n="parent.notif.more" hidden></button>
</div>
