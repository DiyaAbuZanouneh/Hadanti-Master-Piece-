const ROLE_HOME = { admin: '/admin', owner: '/owner', teacher: '/teacher', parent: '/parent/profile' };

function homeFor(role, mustChangePassword = false) {
    if (role === 'teacher' && mustChangePassword) return '/teacher/password';
    if (role === 'parent') {
        // came from a nursery's "book" button before signing in: back to booking it
        const wanted = JSON.parse(localStorage.getItem('book_nursery') || 'null');
        localStorage.removeItem('book_nursery');
        if (wanted && Date.now() - wanted.at < 86400000) return '/parent/book?nursery=' + Number(wanted.id);
    }
    return ROLE_HOME[role] ?? '/';
}

// Plain fetch on purpose: apiFetch sends a 401 to /admin/login
async function redirectIfLoggedIn() {
    const token = getToken();
    if (!token) return;

    const res = await fetch(API + '/me', {
        headers: { 'Accept': 'application/json', 'Authorization': 'Bearer ' + token },
    });

    if (!res.ok) {
        clearToken();
        return;
    }

    const user = await res.json();
    location.href = homeFor(user.role, user.must_change_password);
}

const errorBox = document.getElementById('errorBox');
let errorKey = null;

function showFormError(key) {
    errorKey = key;
    errorBox.textContent = t(key);
    errorBox.hidden = false;
}

function hideFormError() {
    errorKey = null;
    errorBox.hidden = true;
}

document.addEventListener('langchange', () => {
    if (errorKey) errorBox.textContent = t(errorKey);
});

document.querySelectorAll('.field__eye').forEach((btn) => {
    btn.addEventListener('click', () => {
        const input = btn.closest('.field').querySelector('input');
        input.type = input.type === 'password' ? 'text' : 'password';
        btn.classList.toggle('is-visible', input.type === 'text');
    });
});