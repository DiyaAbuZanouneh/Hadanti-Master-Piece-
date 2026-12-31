@extends('owner.layouts.app')

@section('title_key', 'profile.title')

@section('content')
@include('partials.my-profile', ['role' => 'owner', 'tabs' => ['overview' => 'me.tab.overview', 'licenses' => 'me.tab.licenses']])

<section data-panel="overview" hidden>
    <div class="card" id="nurseryCard"></div>
</section>

<section data-panel="licenses" hidden>
    <div class="card" id="licenseCard"></div>
</section>
@endsection

@push('scripts')
<script>
(function () {
let nursery = null;
let loaded = false;
let rating = null;
let classrooms = null;
let teachers = null;
let paid = null;
let pending = 0;

function heading(titleKey, linkKey) {
    const head = el('div', 'card__head');
    const link = el('a', 'btn btn--ghost', t(linkKey));
    link.href = '/owner';
    head.append(el('h2', 'chart__title', t(titleKey)), link);
    return head;
}

function row(labelKey, value) {
    const line = el('div', 'me-row');
    line.append(el('span', 'muted', t(labelKey)), el('strong', '', value || '-'));
    return line;
}

function time(value) {
    return value ? value.slice(0, 5) : '-';
}

function renderCards() {
    const about = document.getElementById('nurseryCard');
    const license = document.getElementById('licenseCard');

    if (!nursery) {
        about.replaceChildren(heading('me.nurseryCard', 'me.action.register'), el('p', 'muted', t('me.alert.noNursery')));
        license.replaceChildren(el('p', 'muted', t('me.alert.noNursery')));
        return;
    }

    const thumbs = el('div', 'me-thumbs');
    thumbs.append(...nursery.images.map((image) => {
        const img = el('img');
        img.src = photoUrl(image.url);
        img.alt = '';
        img.loading = 'lazy';
        return img;
    }));

    about.replaceChildren(
        heading('me.nurseryCard', 'me.edit'),
        el('h3', '', nursery.name),
        el('p', 'muted', [nursery.region, nursery.address, nursery.phone].filter(Boolean).join(' · ')),
        el('p', '', nursery.description ?? ''),
        row('me.hours', `${time(nursery.start_time)} – ${time(nursery.end_time)}`),
        row('me.daily', nursery.daily_price),
        row('me.monthly', nursery.monthly_price),
        thumbs,
    );

    const state = el('div', 'me-row');
    state.append(el('span', 'muted', t('me.status')), statusBadge(nursery.status));

    const rows = [
        heading('me.license', 'me.renew'),
        state,
        row('me.licenseNumber', nursery.license_number),
        row('me.licenseExpiry', formatDate(nursery.license_expiry)),
        row('me.crNumber', nursery.cr_number),
    ];

    if (nursery.license_renewal) {
        const renewal = el('div', 'me-row');
        renewal.append(el('span', 'muted', t('me.renewal')), statusBadge(nursery.license_renewal.status));
        rows.push(renewal);
    }

    license.replaceChildren(...rows);
}

function alerts() {
    if (!loaded) return [];
    if (!nursery) return [{ text: t('me.alert.noNursery'), href: '/owner' }];

    const list = [];
    if (nursery.status !== 'approved') {
        list.push({ text: t('me.alert.status').replace('{status}', t('status.' + nursery.status)), href: '/owner' });
    }

    if (nursery.license_expiry) {
        const days = (new Date(nursery.license_expiry) - new Date()) / 86400000;
        if (days < -1) list.push({ text: t('me.alert.licenseExpired'), href: '/owner' });
        else if (days <= 60) {
            list.push({ text: t('me.alert.licenseSoon').replace('{date}', formatDate(nursery.license_expiry)), href: '/owner' });
        }
    }

    if (pending) list.push({ text: t('me.alert.pending').replace('{count}', pending), href: '/owner/bookings' });

    return list;
}

Me.set((user) => ({
    sub: nursery?.name,
    cover: nursery?.images[0] ? photoUrl(nursery.images[0].url) : '',
    verified: nursery?.status === 'approved',
    action: nursery?.status === 'approved' ? { key: 'me.action.publicPage', href: '/nursery/' + nursery.id } : null,
    stats: [
        { key: 'me.stat.rating', value: rating, href: '/owner/reviews' },
        { key: 'me.stat.classrooms', value: classrooms, href: '/owner/classrooms' },
        { key: 'me.stat.teachers', value: teachers, href: '/owner/teachers' },
        { key: 'me.stat.bookings', value: paid, href: '/owner/bookings' },
    ],
    alerts: alerts(),
    tasks: !loaded ? [] : [
        { key: 'me.task.photo', done: Boolean(user.photo), href: '#account' },
        { key: 'me.task.phone', done: Boolean(user.phone), href: '#account' },
        ...(nursery ? [
            { key: 'me.task.logo', done: Boolean(nursery.logo), href: '/owner' },
            { key: 'me.task.description', done: Boolean(nursery.description), href: '/owner' },
            { key: 'me.task.images', done: nursery.images.length > 0, href: '/owner' },
            { key: 'me.task.location', done: Boolean(nursery.lat && nursery.lng), href: '/owner' },
        ] : []),
    ],
}));

async function load() {
    const { ok, data } = await apiFetch('/owner/nursery');
    if (!ok) {
        Me.error('common.error');
        return;
    }

    nursery = data.nursery;
    loaded = true;
    renderCards();
    Me.refresh();
    if (!nursery) return;

    const [reviews, rooms, staff, paidList, waiting] = await Promise.all([
        apiFetch('/owner/reviews'),
        apiFetch('/owner/classrooms'),
        apiFetch('/owner/teachers'),
        apiFetch('/owner/bookings?status=paid'),
        apiFetch('/owner/bookings?status=pending'),
    ]);

    if (reviews.ok) rating = reviews.data.reviews.total ? reviews.data.average : '–';
    if (rooms.ok) classrooms = rooms.data.classrooms.length;
    if (staff.ok) teachers = staff.data.teachers.length;
    if (paidList.ok) paid = paidList.data.bookings.total;
    if (waiting.ok) pending = waiting.data.bookings.total;
    Me.refresh();
}

document.addEventListener('langchange', () => {
    if (loaded) renderCards();
});

load();
})();
</script>
@endpush
