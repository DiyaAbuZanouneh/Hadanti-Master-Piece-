@extends('parent.layouts.app')

@section('title_key', 'parent.nav.bookings')

@section('content')
<div class="alert" id="pageError" hidden></div>

@include('parent.partials.policy')

<div class="card">
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th data-i18n="owner.bookings.child"></th>
                    <th data-i18n="parent.search.name"></th>
                    <th data-i18n="owner.bookings.period"></th>
                    <th data-i18n="owner.bookings.price"></th>
                    <th data-i18n="parent.bookings.status"></th>
                </tr>
            </thead>
            <tbody id="tbody"></tbody>
        </table>
    </div>

    <p class="muted" id="emptyMsg" data-i18n="parent.bookings.empty" hidden></p>
    <a class="btn empty-cta" href="/nurseries" data-i18n="empty.findNursery"></a>
</div>
<div class="modal" id="reviewModal" hidden>
    <form class="modal__box" id="reviewForm">
        <div class="modal__head">
            <h2 data-i18n="parent.review.title"></h2>
            <button type="button" id="closeReview" class="btn btn--ghost">✕</button>
        </div>

        <p><strong id="reviewNursery"></strong></p>

        <div class="form-group">
            <label for="reviewStars" data-i18n="parent.review.stars"></label>
            <select id="reviewStars" class="input">
                <option value="5">★★★★★</option>
                <option value="4">★★★★</option>
                <option value="3">★★★</option>
                <option value="2">★★</option>
                <option value="1">★</option>
            </select>
        </div>

        <div class="form-group">
            <label for="reviewComment" data-i18n="parent.review.comment"></label>
            <textarea id="reviewComment" class="input" rows="3" maxlength="1000"></textarea>
        </div>

        <div class="alert" id="reviewError" hidden></div>

        <div class="modal__actions">
            <button type="submit" id="reviewBtn" class="btn" data-i18n="parent.review.send"></button>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
const pageError = document.getElementById('pageError');
const tbody = document.getElementById('tbody');
const emptyMsg = document.getElementById('emptyMsg');

let bookings = null;
let latestLoad = 0;
let pageErrorKey = null;

function showPageError(key) {
    pageErrorKey = key;
    pageError.textContent = t(key);
    pageError.hidden = false;
}

function periodText(booking) {
    const start = formatDate(booking.start_date);
    if (booking.type === 'daily') return start;

    return `${start} - ${formatDate(booking.end_date)}`;
}

async function pay(bookingId, button) {
    pageErrorKey = null;
    pageError.hidden = true;
    button.disabled = true;

    const {
        ok,
        data
    } = await apiFetch(`/parent/bookings/${bookingId}/checkout`, {
        method: 'POST'
    });

    if (!ok) {
        const codeKeys = {
            not_payable: 'parent.error.notPayable',
            already_paid: 'parent.error.alreadyPaid',
            nursery_unavailable: 'parent.error.nurseryUnavailable',
        };
        showPageError(codeKeys[data.code] ?? 'parent.error.payment');
        load();
        return;
    }

    // Stripe's own payment page
    location.href = data.url;
}


// A new month from today, then straight to the payment page
async function resume(bookingId, button) {
    if (!await confirmAction('parent.resume.confirm')) return;

    pageErrorKey = null;
    pageError.hidden = true;
    button.disabled = true;

    const {
        ok,
        data
    } = await apiFetch(`/parent/bookings/${bookingId}/resume`, {
        method: 'POST'
    });

    if (!ok) {
        const codeKeys = {
            nursery_unavailable: 'parent.error.nurseryUnavailable',
            classroom_gone: 'parent.error.resumeNoSeat',
            classroom_full: 'parent.error.resumeNoSeat',
            age_mismatch: 'parent.error.resumeAge',
            already_booked: 'parent.error.resumeBusy',
        };
        showPageError(codeKeys[data.code] ?? 'common.error');
        load();
        return;
    }

    pay(bookingId, button);
}

// Before anything is paid the parent cancels alone; a paid booking is cancelled from the requests page
async function cancelBooking(bookingId, button) {
    if (!await confirmAction('parent.cancel.confirm', true)) return;

    pageErrorKey = null;
    pageError.hidden = true;
    button.disabled = true;

    const {
        ok,
        status,
        data
    } = await apiFetch(`/parent/bookings/${bookingId}/cancel`, {
        method: 'POST'
    });

    if (!ok) {
        const codeKeys = {
            already_paid: 'parent.error.cancelPaid',
            not_cancellable: 'parent.error.cancelNotAllowed',
            payment_unavailable: 'parent.error.cancelPayment',
        };
        showPageError(codeKeys[data.code] ?? (status === 429 ? 'login.error.tooMany' : 'common.error'));
        load();
        return;
    }

    flash('parent.flash.cancelled');
    load();
}

function statusCell(booking) {
    const box = el('div');

    if (booking.is_suspended) {
        box.appendChild(el('span', 'badge badge--suspended', t('parent.resume.badge')));

        const btn = el('button', 'btn', t('parent.resume.button'));
        btn.type = 'button';
        btn.addEventListener('click', () => resume(booking.id, btn));
        box.appendChild(btn);
    } else {
        box.appendChild(statusBadge(booking.status));
    }

    // A paid booking shows what cancelling today would return
    if (booking.refund_estimate) {
        box.appendChild(el('small', 'cell-sub', estimateText(booking)));
    }

    // A rejection and a cancellation by the nursery both carry the reason
    if (['rejected', 'cancelled'].includes(booking.status) && booking.reject_reason) {
        box.appendChild(el('small', 'cell-sub', booking.reject_reason));
    }

    if (['pending', 'accepted'].includes(booking.status) && !booking.is_suspended) {
        const cancel = el('button', 'btn btn--ghost', t('parent.cancel.button'));
        cancel.type = 'button';
        cancel.addEventListener('click', () => cancelBooking(booking.id, cancel));
        box.appendChild(cancel);
    }


    // The server sends pay_before for accepted bookings only
    if (booking.pay_before && new Date(booking.pay_before) > new Date()) {
        const deadline = new Date(booking.pay_before).toLocaleString(getLang(), {
            dateStyle: 'medium',
            timeStyle: 'short',
        });
        box.appendChild(el('small', 'cell-sub', `${t('parent.pay.before')}: ${deadline}`));

        // The parent sees the refund terms at the moment of paying
        if (cancellationPolicy) box.appendChild(el('small', 'cell-sub', policyShort()));

        const btn = el('button', 'btn', t('parent.pay.button'));
        btn.type = 'button';
        btn.addEventListener('click', () => pay(booking.id, btn));
        box.appendChild(btn);
    }

    if (booking.review) {
        box.appendChild(el('small', 'cell-sub', '★'.repeat(booking.review.stars)));

        if (booking.review.reply) {
            box.appendChild(el('small', 'cell-sub', `${t('parent.review.reply')}: ${booking.review.reply}`));
        }

        // A review the admin hid cannot be edited, but the parent can still remove it
        if (booking.review.is_hidden) {
            box.appendChild(el('small', 'cell-sub', t('parent.review.hidden')));
        } else {
            const edit = el('button', 'btn btn--ghost', t('parent.review.edit'));
            edit.type = 'button';
            edit.addEventListener('click', () => openReview(booking, booking.review));
            box.appendChild(edit);
        }

        const del = el('button', 'btn btn--danger', t('parent.review.delete'));
        del.type = 'button';
        del.addEventListener('click', () => deleteReview(booking.review));
        box.appendChild(del);
    } else if (booking.status === 'completed') {
        const btn = el('button', 'btn btn--ghost', t('parent.review.button'));
        btn.type = 'button';
        btn.addEventListener('click', () => openReview(booking));
        box.appendChild(btn);
    }

    return box;
}

function render() {
    if (!bookings) return;

    tbody.replaceChildren();
    emptyMsg.hidden = bookings.length > 0;

    bookings.forEach((booking) => {
        const tr = el('tr');
        tr.append(
            cell(booking.child?.name),
            cell(booking.nursery?.name),
            cell(stacked(periodText(booking), t('bookings.type.' + booking.type))),
            cell(booking.price),
            cell(statusCell(booking))
        );
        tbody.appendChild(tr);
    });
}

// silent is the background refresh: no placeholders, no errors, and no redraw without a change
async function load(silent = false) {
    const request = ++latestLoad;
    const clearSkeleton = silent ? () => {} : skeletonRows(tbody);
    const {
        ok,
        data
    } = await apiFetch('/parent/bookings');

    clearSkeleton();

    // a newer request is on its way
    if (request !== latestLoad) return;

    if (!ok) {
        if (!silent) showPageError('common.error');
        return;
    }

    if (silent && (pageBusy() || JSON.stringify(data.bookings) === JSON.stringify(bookings))) return;

    bookings = data.bookings;
    render();
}

document.addEventListener('langchange', () => {
    render();
    if (pageErrorKey) pageError.textContent = t(pageErrorKey);
});

// The pay hint needs the policy, which may arrive after the bookings
document.addEventListener('policyloaded', () => {
    if (bookings) render();
});

// Stripe sends the parent back here with ?session_id=...
async function confirmPayment() {
    const sessionId = new URLSearchParams(location.search).get('session_id');
    if (!sessionId) return;

    const {
        ok,
        data
    } = await apiFetch('/parent/payments/confirm', {
        method: 'POST',
        body: JSON.stringify({
            session_id: sessionId
        }),
    });

    if (!ok) {
        showPageError('parent.error.payment');
        return;
    }

    history.replaceState(null, '', location.pathname);

    if (data.paid) flash('parent.flash.paid');
    else showPageError('parent.error.notPaid');
}

const reviewModal = document.getElementById('reviewModal');
const reviewForm = document.getElementById('reviewForm');
const reviewError = document.getElementById('reviewError');
const reviewBtn = document.getElementById('reviewBtn');

let reviewBookingId = null;
let editingReview = null;
let reviewErrorKey = null;

function showReviewError(key) {
    reviewErrorKey = key;
    reviewError.textContent = t(key);
    reviewError.hidden = false;
}

function openReview(booking, review = null) {
    reviewBookingId = booking.id;
    editingReview = review;
    reviewForm.reset();
    if (review) {
        document.getElementById('reviewStars').value = String(review.stars);
        document.getElementById('reviewComment').value = review.comment ?? '';
    }
    reviewErrorKey = null;
    reviewError.hidden = true;
    document.getElementById('reviewNursery').textContent = booking.nursery?.name ?? '';
    reviewModal.hidden = false;
}

async function deleteReview(review) {
    if (!await confirmAction('parent.review.confirmDelete', true)) return;

    const {
        ok
    } = await apiFetch('/parent/reviews/' + review.id, {
        method: 'DELETE'
    });

    if (!ok) {
        flash('common.error');
        return;
    }

    flash('parent.flash.reviewDeleted');
    load();
}

function closeReview() {
    reviewModal.hidden = true;
}

reviewForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    reviewError.hidden = true;
    reviewBtn.disabled = true;

    const {
        ok,
        status,
        data
    } = await apiFetch(editingReview ? '/parent/reviews/' + editingReview.id : `/parent/bookings/${reviewBookingId}/review`, {
        method: editingReview ? 'PUT' : 'POST',
        body: JSON.stringify({
            stars: Number(document.getElementById('reviewStars').value),
            comment: document.getElementById('reviewComment').value.trim() || null,
        }),
    });

    reviewBtn.disabled = false;

    if (!ok) {
        const codeKeys = {
            not_completed: 'parent.error.notCompleted',
            already_reviewed: 'parent.error.alreadyReviewed',
            review_hidden: 'parent.error.reviewHidden',
        };
        const fallback = status === 422 ? 'owner.error.validation' : 'common.error';
        showReviewError(codeKeys[data.code] ?? fallback);
        return;
    }

    closeReview();
    flash(editingReview ? 'parent.flash.reviewUpdated' : 'parent.flash.reviewed');
    load();
});

document.getElementById('closeReview').addEventListener('click', closeReview);
reviewModal.addEventListener('click', (e) => {
    if (e.target === reviewModal) closeReview();
});

document.addEventListener('langchange', () => {
    if (reviewErrorKey) reviewError.textContent = t(reviewErrorKey);
});

confirmPayment().then(() => load()).then(() => smartReload(() => load(true)));
</script>
@endpush