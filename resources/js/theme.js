const STORAGE_KEY = 'theme';

function isDarkMode() {
    return document.documentElement.classList.contains('dark');
}

function syncToggleButtons() {
    const dark = isDarkMode();
    document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
        button.setAttribute('aria-pressed', dark ? 'true' : 'false');
        button.setAttribute('aria-label', dark ? 'Switch to light mode' : 'Switch to dark mode');

        const sunIcon = button.querySelector('[data-theme-icon="sun"]');
        const moonIcon = button.querySelector('[data-theme-icon="moon"]');
        if (sunIcon && moonIcon) {
            sunIcon.classList.toggle('hidden', !dark);
            moonIcon.classList.toggle('hidden', dark);
        }
    });
}

function applyTheme(theme) {
    document.documentElement.classList.toggle('dark', theme === 'dark');
    try {
        localStorage.setItem(STORAGE_KEY, theme);
    } catch {
        // Ignore storage restrictions
    }
    syncToggleButtons();
}

export function initThemeToggle() {
    syncToggleButtons();

    document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            applyTheme(isDarkMode() ? 'light' : 'dark');
        });
    });

    const mediaQuery = window.matchMedia('(prefers-color-scheme: dark)');
    mediaQuery.addEventListener('change', (event) => {
        try {
            if (!localStorage.getItem(STORAGE_KEY)) {
                document.documentElement.classList.toggle('dark', event.matches);
                syncToggleButtons();
            }
        } catch {
            // Ignore storage restrictions
        }
    });
}
