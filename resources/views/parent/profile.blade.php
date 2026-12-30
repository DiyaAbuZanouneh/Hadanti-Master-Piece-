@extends('parent.layouts.app')

@section('title_key', 'parent.nav.profile')

@section('content')
@include('partials.my-profile', ['role' => 'parent', 'tabs' => ['overview' => 'me.tab.overview', 'workplace' => 'me.tab.workplace']])

<section data-panel="overview" class="me-children" id="kids" hidden></section>

<section data-panel="workplace" hidden>
    @include('parent.partials.workplace')
</section>
@endsection

@push('scripts')
<script>
(function () {
let children = null;
let bookings = null;
let paid = null;
let workplace = null;

function age(birth) {
    const from = new Date(birth);
    const now = new Date();
    let months = (now.getFullYear() - from.getFullYear()) * 12 + now.getMonth() - from.getMonth();
    if (now.getDate() < from.getDate()) months -= 1;

    if (months < 1) return t('me.age.new');

    return months < 24
        ? t('me.age.months').replace('{n}', months)
        : t('me.age.years').replace('{n}', Math.floor(months / 12));
}

// The child's booking that needs the parent most: to be paid, then waiting, then running
function currentBooking(child) {
    const today = new Date().toISOString().slice(0, 10);
    const open = bookings.filter((b) => b.child_id === child.id && !b.is_suspended
        && String(b.end_date).slice(0, 10) >= today);

    return ['accepted', 'pending', 'paid']
        .map((status) => open.find((b) => b.status === status))
        .find(Boolean);
}

function button(className, key, href) {
    const link = el('a', className, t(key));
    link.href = href;
    return link;
}

function bookingPart(booking) {
    const done = { pending: 1, accepted: 2, paid: 3 }[booking.status];

    const steps = el('ol', 'me-steps');
    ['me.step.request', 'me.step.approval', 'me.step.pay'].forEach((key, i) => {
        const step = el('li', i < done ? 'is-done' : i === done ? 'is-now' : '');
        step.append(el('b', '', i < done ? '✓' : String(i + 1)), el('span', '', t(key)));
        steps.append(step);
    });

    const note = booking.status === 'accepted' && booking.pay_before
        ? t('me.payBefore').replace('{date}', formatDate(booking.pay_before))
        : t('me.note.' + booking.status);

    const actions = el('div', 'me-child__actions');
    const page = '/parent/book?booking=' + booking.id;
    if (booking.status === 'accepted') actions.append(button('btn', 'me.payNow', page));
    else actions.append(button('btn btn--ghost', 'me.details', page));
    if (booking.status === 'paid') actions.append(button('btn btn--ghost', 'parent.nav.report', '/parent/report'));

    return [
        stacked(booking.nursery?.name ?? '-', formatDate(booking.start_date)),
        steps,
        el('p', 'muted', note),
        actions,
    ];
}

function noBookingPart() {
    const actions = el('div', 'me-child__actions');
    actions.append(button('btn', 'me.browse', '/nurseries'));
    return [el('p', 'muted', t('me.noCurrent')), actions];
}

function childCard(child) {
    const card = el('article', 'card me-child');

    const who = button('me-child__who', 'me.children', '/parent/children');
    const avatar = el('span', 'me-kid__photo', child.photo ? '' : child.name.trim().charAt(0));
    if (child.photo) avatar.style.backgroundImage = `url("${photoUrl(child.photo)}")`;
    who.replaceChildren(avatar, stacked(child.name, age(child.birth_date)));

    const booking = currentBooking(child);
    card.append(who, ...(booking ? bookingPart(booking) : noBookingPart()));
    return card;
}

function addCard() {
    const card = button('me-child me-child--add', 'me.addChild', '/parent/children');
    card.replaceChildren(el('span', 'me-kid__photo', '+'), el('strong', '', t('me.addChild')));
    return card;
}

function renderOverview() {
    if (!children || !bookings) return;

    document.getElementById('kids').replaceChildren(...children.map(childCard), addCard());
}

function activeCount() {
    if (!bookings) return null;
    const today = new Date().toISOString().slice(0, 10);

    return bookings.filter((b) => ['pending', 'accepted', 'paid'].includes(b.status)
        && String(b.end_date).slice(0, 10) >= today).length;
}

Me.set((user) => ({
    sub: workplace?.work_region,
    stats: [
        { key: 'me.stat.children', value: children?.length, href: '/parent/children' },
        { key: 'me.stat.active', value: activeCount(), href: '/parent/bookings' },
        { key: 'me.stat.paid', value: paid, href: '/parent/payments' },
    ],
    tasks: !(children && workplace) ? [] : [
        { key: 'me.task.photo', done: Boolean(user.photo), href: '#account' },
        { key: 'me.task.phone', done: Boolean(user.phone), href: '#account' },
        { key: 'me.task.region', done: Boolean(workplace.work_region), href: '#workplace' },
        { key: 'me.task.point', done: Boolean(workplace.work_lat), href: '#workplace' },
        { key: 'me.task.child', done: children.length > 0, href: '/parent/children' },
    ],
}));

// The workplace tab tells the header when it was saved
document.addEventListener('workplace', (e) => {
    workplace = e.detail;
    Me.refresh();
});

async function load() {
    const [kids, list, money] = await Promise.all([
        apiFetch('/parent/children'),
        apiFetch('/parent/bookings'),
        apiFetch('/parent/payments'),
    ]);

    if (kids.ok) children = kids.data.children;
    if (list.ok) bookings = list.data.bookings;
    if (money.ok) paid = money.data.summary.net;
    renderOverview();
    Me.refresh();
}

document.addEventListener('langchange', renderOverview);

load();
})();
</script>
@endpush
