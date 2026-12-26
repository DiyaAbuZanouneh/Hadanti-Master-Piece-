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
        const next = getTheme() === 'dark' ? 'light' : 'dark';
        switchWithMotion('theme', document.getElementById('themeBtn'), () => {
            localStorage.setItem(THEME_KEY, next);
            applyTheme();
        });
    });
});

// Theme: the new colors spread in a circle from the button. Language: the page slides out, then in.
function switchWithMotion(kind, button, change, shift = 0) {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        change();
        return;
    }

    const update = () => {
        change();
        button.classList.remove('vt-spin');
        void button.offsetWidth; // so the spin starts over on a quick second click
        button.classList.add('vt-spin');
        setTimeout(() => button.classList.remove('vt-spin'), 1500);
    };

    // older browsers only get the spinning button
    if (!document.startViewTransition) {
        update();
        return;
    }

    const root = document.documentElement;
    const box = button.getBoundingClientRect();
    const x = box.left + box.width / 2;
    const y = box.top + box.height / 2;

    root.style.setProperty('--vt-x', x + 'px');
    root.style.setProperty('--vt-y', y + 'px');
    root.style.setProperty('--vt-r', Math.hypot(Math.max(x, innerWidth - x), Math.max(y, innerHeight - y)) + 'px');
    root.style.setProperty('--vt-shift', shift + 'px');
    root.dataset.vt = kind;

    document.startViewTransition(update).finished.finally(() => delete root.dataset.vt);
}

// Here and not in a stylesheet, because this file is on every page whichever CSS it loads
document.head.insertAdjacentHTML('beforeend', `<style>
    html[data-vt] * { transition: none !important; }
    html[data-vt]::view-transition-old(root), html[data-vt]::view-transition-new(root) { mix-blend-mode: normal; }
    html[data-vt="theme"]::view-transition-old(root) { animation: none; }
    html[data-vt="theme"]::view-transition-new(root) { animation: vt-circle 0.75s ease-in-out both; }
    html[data-vt="lang"]::view-transition-old(root) { animation: vt-out 0.55s ease-in-out both; }
    html[data-vt="lang"]::view-transition-new(root) { animation: vt-in 0.9s 0.5s cubic-bezier(0.22, 1, 0.36, 1) both; }
    @keyframes vt-circle { from { clip-path: circle(0 at var(--vt-x) var(--vt-y)); } to { clip-path: circle(var(--vt-r) at var(--vt-x) var(--vt-y)); } }
    @keyframes vt-out { to { opacity: 0; transform: translateX(calc(var(--vt-shift) * -1)); } }
    @keyframes vt-in { from { opacity: 0; transform: translateX(var(--vt-shift)); } }
    html body #themeBtn.vt-spin::before, html body #langBtn.vt-spin::before { animation: vt-spin 0.8s cubic-bezier(0.34, 1.56, 0.64, 1) !important; }
    html body #langBtn.vt-spin { animation: vt-flip 1.2s ease-in-out !important; }
    html body #langBtn.vt-spin::before { animation-duration: 1.4s !important; }
    @keyframes vt-spin { from { transform: rotate(-360deg) scale(0.3); } 60% { transform: rotate(20deg) scale(1.45); } }
    @keyframes vt-flip { 0% { transform: rotateX(0); } 50% { transform: rotateX(90deg) scale(1.15); } 100% { transform: rotateX(0); } }
</style>`);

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
