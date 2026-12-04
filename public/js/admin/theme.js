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