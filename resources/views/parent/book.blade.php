@extends('parent.layouts.app')

@section('title_key', 'parent.steps.title')

@section('content')
<div class="alert" id="pageError" hidden></div>

<div class="card book" id="book" hidden>
    <ol class="steps" id="steps">
        @foreach (['nursery', 'child', 'details', 'approval', 'pay'] as $step)
        <li class="steps__item">
            <span class="steps__num">{{ $loop->iteration }}</span>
            <span data-i18n="parent.steps.{{ $step }}"></span>
        </li>
        @endforeach
    </ol>

    <div class="book__nursery">
        <strong id="nurseryName"></strong>
        <span id="nurseryInfo"></span>
        <a id="profileLink" data-i18n="parent.steps.profile"></a>
    </div>

    <p class="book__existing" id="existing" hidden>
        <span data-i18n="parent.steps.existing"></span>
        <a id="existingLink" data-i18n="parent.steps.follow"></a>
    </p>

    <section id="childPanel" hidden>
        <div class="book__children" id="children"></div>
        <button type="button" class="btn btn--ghost" id="addChildBtn" data-i18n="parent.steps.addChild"></button>

        <form id="childForm" hidden>
            <div class="form-group">
                <label for="nameInput" data-i18n="parent.children.name"></label>
                <input type="text" id="nameInput" class="input" maxlength="150" required>
            </div>
            <div class="form-group">
                <label for="birthInput" data-i18n="parent.children.birthDate"></label>
                <input type="date" id="birthInput" class="input" required>
            </div>
            <div class="form-group">
                <label for="genderInput" data-i18n="parent.children.gender"></label>
                <select id="genderInput" class="input">
                    <option value="">-</option>
                    <option value="male" data-i18n="parent.children.male"></option>
                    <option value="female" data-i18n="parent.children.female"></option>
                </select>
            </div>
            <button type="submit" class="btn" id="saveChildBtn" data-i18n="common.save"></button>
        </form>

        <div class="book__actions">
            <button type="button" class="btn" id="nextBtn" data-i18n="parent.steps.next" disabled></button>
        </div>
    </section>

    <form id="detailsPanel" hidden>
        <div class="form-group">
            <label for="typeSelect" data-i18n="parent.book.type"></label>
            <select id="typeSelect" class="input">
                <option value="daily" data-i18n="bookings.type.daily"></option>
                <option value="monthly" data-i18n="bookings.type.monthly"></option>
            </select>
        </div>

        <div class="form-group" id="days" hidden>
            <label data-i18n="parent.book.days"></label>
            <div class="book__days">
                @foreach (['sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat'] as $day)
                <label><input type="checkbox" value="{{ $day }}"> <span data-i18n="parent.day.{{ $day }}"></span></label>
                @endforeach
            </div>
        </div>

        <div class="form-group">
            <label for="dateInput" data-i18n="parent.book.date"></label>
            <input type="date" id="dateInput" class="input" required>
        </div>

        <div class="book__actions">
            <button type="button" class="btn btn--ghost" id="backBtn" data-i18n="parent.steps.back"></button>
            <button type="submit" class="btn" id="sendBtn" data-i18n="parent.book.send"></button>
        </div>
    </form>

    <section class="book__result" id="resultPanel" hidden>
        <div class="book__mark" id="mark" aria-hidden="true"></div>
        <h2 id="resultTitle" aria-live="polite"></h2>
        <p id="resultText"></p>
        <div class="book__actions">
            <button type="button" class="btn" id="payBtn" hidden></button>
            <button type="button" class="btn btn--ghost" id="refreshBtn" data-i18n="parent.steps.refresh" hidden></button>
            <a class="btn btn--ghost" href="/parent/bookings" data-i18n="parent.steps.myBookings"></a>
            <a class="btn btn--ghost" href="/nurseries" id="otherLink" data-i18n="parent.steps.other" hidden></a>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
localStorage.removeItem('book_nursery');

const query = new URLSearchParams(location.search);
const pageError = document.getElementById('pageError');
let nurseryId = Number(query.get('nursery')) || null;
let bookingId = Number(query.get('booking')) || null;
let paymentProblem = query.has('cancelled') ? 'cancelledPay' : null;

let nursery = null;   // the public prices and name
let booking = null;   // once the request is sent
let children = [];
let others = [];      // the parent's open requests at this nursery
let childId = null;
let view = 'child';   // child or details, before there is a booking
let errorKey = null;

const $ = (id) => document.getElementById(id);

function showError(key) {
    errorKey = key;
    pageError.textContent = t(key);
    pageError.hidden = false;
    pageError.scrollIntoView({ block: 'nearest' });
}

function hideError() {
    errorKey = null;
    pageError.hidden = true;
}

function amount(value) {
    return Number(value).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' ' + t('site.currency');
}

// how far the booking got: the steps before "current" are done, "failed" marks the current one
function progress() {
    if (!booking) return { current: view === 'child' ? 1 : 2 };

    switch (booking.status) {
        case 'pending': return { current: 3, state: 'waiting' };
        case 'rejected': return { current: 3, state: 'rejected', failed: true };
        case 'accepted': return paymentProblem
            ? { current: 4, state: paymentProblem, failed: true, pay: true }
            : { current: 4, state: 'accepted', pay: true };
        case 'expired': return { current: 4, state: 'expired', failed: true };
        case 'cancelled': return { current: booking.accepted_at ? 4 : 3, state: 'cancelled', failed: true };
        default: return { current: 5, state: 'paid' };
    }
}

function render() {
    if (!nursery && !booking) return;
    $('book').hidden = false;

    const step = progress();

    document.querySelectorAll('.steps__item').forEach((item, i) => {
        const done = i < step.current;
        const failed = i === step.current && step.failed;
        item.classList.toggle('is-done', done);
        item.classList.toggle('is-failed', !!failed);
        item.classList.toggle('is-current', i === step.current && !failed);
        item.querySelector('.steps__num').textContent = done ? '✅' : failed ? '❌' : i + 1;
    });

    const id = booking ? booking.nursery_id : nursery.id;
    $('nurseryName').textContent = booking ? booking.nursery.name : nursery.name;
    $('nurseryInfo').textContent = booking
        ? booking.child.name + ' · ' + amount(booking.price)
        : [nursery.monthly_price && t('site.nurseries.monthly') + ': ' + amount(nursery.monthly_price),
            nursery.daily_price && t('site.nurseries.daily') + ': ' + amount(nursery.daily_price)].filter(Boolean).join(' · ');
    $('profileLink').href = '/nursery/' + id;

    $('existing').hidden = !!booking || !others.length;
    if (others.length) $('existingLink').href = '/parent/book?booking=' + others[0].id;

    $('childPanel').hidden = !!booking || view !== 'child';
    $('detailsPanel').hidden = !!booking || view !== 'details';
    $('resultPanel').hidden = !booking;

    if (!booking) {
        renderChildren();
        return;
    }

    $('mark').textContent = step.state === 'waiting' ? '⏳' : step.state === 'accepted' ? '💳' : step.failed ? '❌' : '✅';
    $('resultTitle').textContent = t('parent.steps.' + step.state);
    $('resultText').textContent = t('parent.steps.' + step.state + 'Text')
        + (step.pay && booking.pay_before ? ' ' + t('parent.steps.payBefore').replace('{date}', new Date(booking.pay_before).toLocaleString('en-GB', { dateStyle: 'short', timeStyle: 'short' })) : '');
    $('payBtn').hidden = !step.pay;
    $('payBtn').textContent = t(step.failed ? 'parent.steps.retry' : 'parent.steps.payNow') + ' · ' + amount(booking.price);
    $('refreshBtn').hidden = step.state !== 'waiting';
    $('otherLink').hidden = !['rejected', 'expired', 'cancelled'].includes(step.state);
}

function renderChildren() {
    $('children').replaceChildren(...children.map((child) => {
        const button = el('button', 'book__child' + (child.id === childId ? ' is-picked' : ''), child.name);
        button.type = 'button';
        button.setAttribute('aria-pressed', String(child.id === childId));
        button.addEventListener('click', () => { childId = child.id; render(); });
        return button;
    }));
    $('nextBtn').disabled = !childId;
}

async function loadBookings() {
    const { ok, data } = await apiFetch('/parent/bookings');
    if (!ok) return false;

    booking = bookingId ? data.bookings.find((item) => item.id === bookingId) ?? null : null;
    others = data.bookings.filter((item) => item.nursery_id === nurseryId && ['pending', 'accepted'].includes(item.status));
    return true;
}

async function loadChildren() {
    const { ok, data } = await apiFetch('/parent/children');
    if (!ok) return false;

    children = data.children;
    if (!childId && children.length === 1) childId = children[0].id;
    return true;
}

// Stripe sent the parent back: the server asks Stripe, the address bar is not trusted
async function confirmPayment() {
    const sessionId = query.get('session_id');
    if (!sessionId) return;

    const { ok, data } = await apiFetch('/parent/payments/confirm', { method: 'POST', body: JSON.stringify({ session_id: sessionId }) });
    paymentProblem = ok && data.paid ? null : 'notPaid';
    history.replaceState(null, '', location.pathname + '?booking=' + bookingId);
}

async function load() {
    await confirmPayment();

    if (!await loadBookings()) return showError('common.error');

    if (!booking) {
        if (!nurseryId) return showError('parent.steps.notFound');

        const { ok, data } = await apiFetch('/parent/nurseries');
        if (!ok || !await loadChildren()) return showError('common.error');

        nursery = data.nurseries.find((item) => item.id === nurseryId) ?? null;
        if (!nursery) return showError('parent.error.nurseryUnavailable');

        $('typeSelect').options[0].disabled = !nursery.daily_price;
        $('typeSelect').options[1].disabled = !nursery.monthly_price;
        $('typeSelect').value = nursery.daily_price ? 'daily' : 'monthly';
        $('days').hidden = $('typeSelect').value !== 'monthly';
    }

    render();
}

$('dateInput').min = $('birthInput').max = new Date().toLocaleDateString('en-CA');
$('typeSelect').addEventListener('change', () => { $('days').hidden = $('typeSelect').value !== 'monthly'; });
$('nextBtn').addEventListener('click', () => { hideError(); view = 'details'; render(); });
$('backBtn').addEventListener('click', () => { hideError(); view = 'child'; render(); });
$('addChildBtn').addEventListener('click', () => { $('childForm').hidden = !$('childForm').hidden; });

$('childForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    hideError();
    $('saveChildBtn').disabled = true;
    const { ok, status, data } = await apiFetch('/parent/children', {
        method: 'POST',
        body: JSON.stringify({ name: $('nameInput').value.trim(), birth_date: $('birthInput').value, gender: $('genderInput').value || null }),
    });
    $('saveChildBtn').disabled = false;
    if (!ok) return showError(status === 422 ? 'owner.error.validation' : 'common.error');

    childId = data.child.id;
    $('childForm').reset();
    $('childForm').hidden = true;
    await loadChildren();
    render();
});

$('detailsPanel').addEventListener('submit', async (e) => {
    e.preventDefault();
    hideError();

    const type = $('typeSelect').value;
    const days = [...document.querySelectorAll('#days input:checked')].map((input) => input.value);
    if (type === 'monthly' && !days.length) return showError('parent.error.noDays');

    $('sendBtn').disabled = true;
    const { ok, status, data } = await apiFetch('/parent/bookings', {
        method: 'POST',
        body: JSON.stringify({ child_id: childId, nursery_id: nursery.id, date: $('dateInput').value, type, days: type === 'monthly' ? days : undefined }),
    });
    $('sendBtn').disabled = false;

    if (!ok) {
        const codeKeys = { nursery_unavailable: 'parent.error.nurseryUnavailable', age_mismatch: 'parent.error.ageMismatch', already_booked: 'parent.error.alreadyBooked' };
        return showError(codeKeys[data.code] ?? (status === 422 ? 'owner.error.validation' : 'common.error'));
    }

    bookingId = data.booking_id;
    history.replaceState(null, '', location.pathname + '?booking=' + bookingId);
    await loadBookings();
    render();
});

$('payBtn').addEventListener('click', async () => {
    hideError();
    $('payBtn').disabled = true;
    const { ok, data } = await apiFetch('/parent/bookings/' + bookingId + '/checkout', { method: 'POST' });

    if (!ok) {
        const codeKeys = { not_payable: 'parent.error.notPayable', already_paid: 'parent.error.alreadyPaid', nursery_unavailable: 'parent.error.nurseryUnavailable' };
        showError(codeKeys[data.code] ?? 'parent.error.payment');
        $('payBtn').disabled = false;
        await loadBookings();
        return render();
    }

    // Stripe's own payment page
    location.href = data.url;
});

async function refresh() {
    if (await loadBookings()) render();
}
$('refreshBtn').addEventListener('click', refresh);
// the nursery answers while the parent waits
setInterval(() => { if (booking?.status === 'pending') refresh(); }, 30000);

document.addEventListener('langchange', () => {
    render();
    if (errorKey) pageError.textContent = t(errorKey);
});

load();
</script>
@endpush
