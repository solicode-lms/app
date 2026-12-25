export const THEME_STORAGE_KEY = 'solilms_ui_theme';
export const THEME_ADMINLTE = 'adminlte';
export const THEME_TAILWIND = 'tailwind';

export function getCurrentTheme() {
    if (document.documentElement.getAttribute('data-ui-theme') === THEME_TAILWIND) {
        return THEME_TAILWIND;
    }

    try {
        return window.localStorage.getItem(THEME_STORAGE_KEY) === THEME_TAILWIND
            ? THEME_TAILWIND
            : THEME_ADMINLTE;
    } catch {
        return THEME_ADMINLTE;
    }
}

export function syncThemeButtons(activeTheme = getCurrentTheme()) {
    const isTailwind = activeTheme === THEME_TAILWIND;
    const buttons = document.querySelectorAll('[data-theme-toggle]');

    buttons.forEach((button) => {
        button.setAttribute('data-active-theme', activeTheme);
        button.setAttribute('aria-pressed', isTailwind ? 'true' : 'false');
        button.setAttribute(
            'title',
            isTailwind
                ? 'Thème Tailwind UI actif — cliquer pour revenir à AdminLTE'
                : 'Thème AdminLTE actif — cliquer pour passer au thème Tailwind UI'
        );

        const label = button.querySelector('[data-theme-label]');
        if (label) {
            label.textContent = isTailwind ? 'Tailwind' : 'AdminLTE';
        }
    });
}

export function applyTheme(theme) {
    const normalized = theme === THEME_TAILWIND ? THEME_TAILWIND : THEME_ADMINLTE;

    if (normalized === THEME_TAILWIND) {
        document.documentElement.setAttribute('data-ui-theme', THEME_TAILWIND);
    } else {
        document.documentElement.removeAttribute('data-ui-theme');
    }

    try {
        window.localStorage.setItem(THEME_STORAGE_KEY, normalized);
    } catch {
        // Ignore storage errors in restricted browsing contexts
    }

    syncThemeButtons(normalized);
    window.dispatchEvent(
        new CustomEvent('solilms:theme-changed', {
            detail: { theme: normalized },
        })
    );

    return normalized;
}

export function toggleTheme() {
    const nextTheme = getCurrentTheme() === THEME_TAILWIND ? THEME_ADMINLTE : THEME_TAILWIND;
    return applyTheme(nextTheme);
}

export function initThemeSwitcher() {
    const activeTheme = getCurrentTheme();
    if (activeTheme === THEME_TAILWIND) {
        document.documentElement.setAttribute('data-ui-theme', THEME_TAILWIND);
    }

    syncThemeButtons(activeTheme);

    if (document.documentElement.dataset.themeSwitcherBound === 'true') {
        return;
    }

    document.documentElement.dataset.themeSwitcherBound = 'true';
    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('[data-theme-toggle]');
        if (!trigger) {
            return;
        }

        event.preventDefault();
        toggleTheme();
    });
}
