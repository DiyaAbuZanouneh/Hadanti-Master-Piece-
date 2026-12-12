const THEME_KEY = 'theme';

function getTheme() {
    return localStorage.getItem(THEME_KEY) === 'dark' ? 'dark' : 'light';
}

function applyTheme() {
    const theme = getTheme();
    document.documentElement.dataset.theme = theme;

    const btn = document.getElementById('themeBtn');
    if (btn) btn.textContent = theme === 'dark' ? '☀️' : '🌙';
}

// Runs in <head> so the page does not flash in the wrong theme
applyTheme();

document.addEventListener('DOMContentLoaded', () => {
    applyTheme();

    document.getElementById('themeBtn')?.addEventListener('click', () => {
        localStorage.setItem(THEME_KEY, getTheme() === 'dark' ? 'light' : 'dark');
        applyTheme();
    });
});

// remembers which side of the screen was pressed, so a modal can open from there
document.addEventListener('pointerdown', (e) => {
    const root = document.documentElement.style;
    root.setProperty('--from-x', (e.clientX - innerWidth / 2) + 'px');
    root.setProperty('--from-y', (e.clientY - innerHeight / 2) + 'px');
}, true);

// a small label under buttons that show only an icon
if (window.matchMedia('(hover: hover)').matches) {
    const TIPS = { themeBtn: 'tip.theme', langBtn: 'tip.lang', navBell: 'tip.notif', bellBtn: 'tip.notif', navToggle: 'tip.menu' };
    let tip = null;
    const hideTip = () => { if (tip) tip.remove(); tip = null; };
    const showTip = (e) => {
        const button = e.target.closest && e.target.closest(Object.keys(TIPS).map((id) => '#' + id).join(', '));
        if (!button || typeof t !== 'function') return;
        hideTip();
        tip = document.createElement('div');
        tip.className = 'tip';
        tip.setAttribute('role', 'tooltip');
        tip.textContent = t(TIPS[button.id]);
        document.body.appendChild(tip);
        const box = button.getBoundingClientRect();
        const half = tip.offsetWidth / 2;
        const x = Math.min(Math.max(box.left + box.width / 2, half + 6), document.documentElement.clientWidth - half - 6);
        tip.style.left = (x - half) + 'px';
        tip.style.top = (box.bottom + 8) + 'px';
    };
    document.addEventListener('pointerover', showTip);
    document.addEventListener('focusin', (e) => { if (e.target.matches(':focus-visible')) showTip(e); });
    document.addEventListener('pointerout', hideTip);
    document.addEventListener('focusout', hideTip);
    document.addEventListener('pointerdown', hideTip);
}
