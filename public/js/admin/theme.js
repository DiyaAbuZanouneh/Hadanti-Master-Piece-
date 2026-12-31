// Switching the language: the new page sweeps across the old one.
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
        setTimeout(() => button.classList.remove('vt-spin'), 1600);
    };

    // older browsers only get the spinning button
    if (!document.startViewTransition) {
        update();
        return;
    }

    const root = document.documentElement;
    // negative shift (to English): from the top left corner to the bottom right; positive (to Arabic): back
    const back = shift > 0;
    root.style.setProperty('--vt-from', back ? 'polygon(100% 100%, 100% 100%, 100% 100%)' : 'polygon(0 0, 0 0, 0 0)');
    root.style.setProperty('--vt-to', back ? 'polygon(100% 100%, -100% 100%, 100% -100%)' : 'polygon(0 0, 200% 0, 0 200%)');
    root.dataset.vt = kind;

    document.startViewTransition(update).finished.finally(() => {
        delete root.dataset.vt;
    });
}

// Here and not in a stylesheet, because this file is on every page whichever CSS it loads
document.head.insertAdjacentHTML('beforeend', `<style>
    html[data-vt] * { transition: none !important; }
    html[data-vt]::view-transition-old(root), html[data-vt]::view-transition-new(root) { mix-blend-mode: normal; }
    html[data-vt="lang"]::view-transition-old(root) { animation: none; }
    html[data-vt="lang"]::view-transition-new(root) { animation: vt-sweep 1.5s cubic-bezier(0.35, 0.1, 0.65, 0.9) both; }
    @keyframes vt-sweep { from { clip-path: var(--vt-from); } to { clip-path: var(--vt-to); } }
    html body #langBtn.vt-spin::before { animation: vt-spin 0.8s cubic-bezier(0.34, 1.56, 0.64, 1) !important; }
    html body #langBtn.vt-spin { animation: vt-flip 1s ease-in-out !important; }
    html body #langBtn.vt-spin::before { animation-duration: 1.2s !important; }
    @keyframes vt-spin { from { transform: rotate(-360deg) scale(0.3); } 60% { transform: rotate(20deg) scale(1.45); } }
    @keyframes vt-flip { 0% { transform: rotateX(0); } 50% { transform: rotateX(90deg) scale(1.15); } 100% { transform: rotateX(0); } }
</style>`);

// Runs in <head>: a signed-in visitor never sees the sign-in buttons of the public pages, not even for a moment
if (localStorage.getItem('auth_token') || sessionStorage.getItem('auth_token')) {
    document.documentElement.classList.add('has-session');
}

// remembers which side of the screen was pressed, so a modal can open from there
document.addEventListener('pointerdown', (e) => {
    const root = document.documentElement.style;
    root.setProperty('--from-x', (e.clientX - innerWidth / 2) + 'px');
    root.setProperty('--from-y', (e.clientY - innerHeight / 2) + 'px');
}, true);

// a small label under buttons that show only an icon
if (window.matchMedia('(hover: hover)').matches) {
    const TIPS = { langBtn: 'tip.lang', navBell: 'tip.notif', bellBtn: 'tip.notif', navToggle: 'tip.menu' };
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
