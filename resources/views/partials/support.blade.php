{{-- Message to the admin for owner and teacher; $role is "owner" or "teacher" --}}
<div class="alert" id="pageError" hidden></div>

<div class="card card--section">
    <h2 class="chart__title" data-i18n="support.formTitle"></h2>

    <form id="supportForm">
        <div class="form-group">
            <label for="supportType" data-i18n="support.type"></label>
            <select id="supportType" class="input">
                <option value="complaint" data-i18n="type.complaint"></option>
                <option value="inquiry" data-i18n="type.inquiry"></option>
                <option value="suggestion" data-i18n="type.suggestion"></option>
            </select>
        </div>

        <div class="form-group">
            <label for="supportText" data-i18n="support.message"></label>
            <textarea id="supportText" class="input" rows="4" maxlength="2000" required></textarea>
        </div>

        <div class="modal__actions">
            <button type="submit" id="supportBtn" class="btn" data-i18n="support.send"></button>
        </div>
    </form>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th data-i18n="support.type"></th>
                    <th data-i18n="support.message"></th>
                    <th data-i18n="nurseries.col.status"></th>
                </tr>
            </thead>
            <tbody id="supportBody"></tbody>
        </table>
    </div>

    <p class="muted" id="supportEmpty" data-i18n="support.empty" hidden></p>
</div>

@push('scripts')
<script>
const SUPPORT_API = '/{{ $role }}/tickets';

const pageError = document.getElementById('pageError');
const supportForm = document.getElementById('supportForm');
const supportBtn = document.getElementById('supportBtn');
const supportBody = document.getElementById('supportBody');

let supportTickets = null;
let pageErrorKey = null;

function showPageError(key) {
    pageErrorKey = key;
    pageError.textContent = t(key);
    pageError.hidden = false;
}

function renderSupport() {
    if (!supportTickets) return;

    supportBody.replaceChildren();
    document.getElementById('supportEmpty').hidden = supportTickets.length > 0;

    supportTickets.forEach((ticket) => {
        const status = el('div');
        status.appendChild(statusBadge(ticket.status));
        if (ticket.admin_note) {
            status.appendChild(el('small', 'cell-sub', t('support.reply') + ': ' + ticket.admin_note));
        }


        // The sender can pull back a ticket nobody answered yet
        if (ticket.status === 'open' && !ticket.admin_note) {
            const withdrawBtn = el('button', 'btn btn--ghost', t('support.withdraw'));
            withdrawBtn.type = 'button';
            withdrawBtn.addEventListener('click', () => withdrawTicket(ticket));
            status.appendChild(withdrawBtn);
        }

        const tr = el('tr');
        tr.append(
            cell(stacked(t('type.' + ticket.type), formatDate(ticket.created_at))),
            cell(ticket.description),
            cell(status)
        );
        supportBody.appendChild(tr);
    });
}

async function withdrawTicket(ticket) {
    if (!await confirmAction('support.confirmWithdraw', true)) return;

    const {
        ok,
        data
    } = await apiFetch(SUPPORT_API + '/' + ticket.id + '/withdraw', {
        method: 'POST'
    });

    if (!ok) {
        showPageError(data.code === 'not_withdrawable' ? 'support.notWithdrawable' : 'common.error');
        loadSupport();
        return;
    }

    flash('support.withdrawn');
    loadSupport();
}

async function loadSupport() {
    const {
        ok,
        data
    } = await apiFetch(SUPPORT_API);

    if (!ok) {
        showPageError('common.error');
        return;
    }

    supportTickets = data.tickets;
    renderSupport();
}

supportForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    pageErrorKey = null;
    pageError.hidden = true;
    supportBtn.disabled = true;

    const {
        ok,
        status
    } = await apiFetch(SUPPORT_API, {
        method: 'POST',
        body: JSON.stringify({
            type: document.getElementById('supportType').value,
            description: document.getElementById('supportText').value.trim(),
        }),
    });

    supportBtn.disabled = false;

    if (!ok) {
        showPageError(status === 429 ? 'support.tooMany' : status === 422 ? 'owner.error.validation' : 'common.error');
        return;
    }

    document.getElementById('supportText').value = '';
    flash('support.sent');
    loadSupport();
});

document.addEventListener('langchange', () => {
    renderSupport();
    if (pageErrorKey) pageError.textContent = t(pageErrorKey);
});

loadSupport();
</script>
@endpush
