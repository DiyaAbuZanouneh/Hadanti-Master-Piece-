// Used by the nurseries list and the nursery page; each has a #pageError box
let pageErrorKey = null;

function actionButton(className, labelKey, onClick) {
    const button = el('button', className, t(labelKey));
    button.type = 'button';
    button.addEventListener('click', () => onClick(button));
    return button;
}

function showPageError(key) {
    pageErrorKey = key;
    pageError.textContent = t(key);
    pageError.hidden = false;
}

function hidePageError() {
    pageErrorKey = null;
    pageError.hidden = true;
}

// The logo when there is one, otherwise the first letter of the name
function nurseryAvatar(n) {
    const avatar = el('div', 'n-card__avatar');
    const logo = photoUrl(n.logo);

    if (logo) {
        const img = el('img');
        img.src = logo;
        img.alt = '';
        img.loading = 'lazy';
        avatar.appendChild(img);
    } else {
        avatar.textContent = (n.name ?? '?').trim().charAt(0).toUpperCase();
    }

    return avatar;
}

async function openFile(id, type, onError) {
    const win = window.open('', '_blank');
    if (!win) {
        onError('nurseries.popupBlocked');
        return;
    }

    try {
        // A renewal request has its own file address
        const url = type === 'renewal' ? `${API}/admin/license-renewals/${id}/file` : `${API}/admin/nurseries/${id}/files/${type}`;

        const res = await fetch(url, {
            headers: {
                'Accept': 'application/json',
                'Authorization': 'Bearer ' + getToken(),
            },
        });

        if (!res.ok) throw new Error(res.status);

        const blobUrl = URL.createObjectURL(await res.blob());
        win.location.href = blobUrl;
        setTimeout(() => URL.revokeObjectURL(blobUrl), 60000);
    } catch {
        win.close();
        onError('nurseries.fileError');
    }
}
