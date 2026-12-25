export const THEME_STORAGE_KEY = 'solilms_ui_theme';
export const THEME_ADMINLTE = 'adminlte';
export const THEME_TAILWIND = 'tailwind'; // Thème « Doux » (valeur historique conservée)
export const THEME_DARK = 'dark';

const THEMES = {
    [THEME_ADMINLTE]: { label: 'AdminLTE', icon: 'fa-palette' },
    [THEME_TAILWIND]: { label: 'Doux', icon: 'fa-palette' },
    [THEME_DARK]: { label: 'Sombre', icon: 'fa-moon' },
};

function normalizeTheme(theme) {
    return Object.prototype.hasOwnProperty.call(THEMES, theme) ? theme : THEME_ADMINLTE;
}

export function getCurrentTheme() {
    const fromAttribute = document.documentElement.getAttribute('data-ui-theme');
    if (fromAttribute === THEME_TAILWIND || fromAttribute === THEME_DARK) {
        return fromAttribute;
    }

    try {
        return normalizeTheme(window.localStorage.getItem(THEME_STORAGE_KEY));
    } catch {
        return THEME_ADMINLTE;
    }
}

export function syncThemeButtons(activeTheme = getCurrentTheme()) {
    const theme = normalizeTheme(activeTheme);
    const config = THEMES[theme];

    document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
        button.setAttribute('data-active-theme', theme);
        button.setAttribute('title', `Thème actif : ${config.label} — cliquer pour changer`);

        const label = button.querySelector('[data-theme-label]');
        if (label) {
            label.textContent = config.label;
        }

        const icon = button.querySelector('[data-theme-icon]');
        if (icon) {
            Object.values(THEMES).forEach((item) => icon.classList.remove(item.icon));
            icon.classList.add(config.icon);
        }
    });

    document.querySelectorAll('[data-theme-option]').forEach((option) => {
        const isActive = option.getAttribute('data-theme-option') === theme;
        option.classList.toggle('active', isActive);
        option.setAttribute('aria-current', isActive ? 'true' : 'false');
    });
}

export function applyTheme(theme) {
    const normalized = normalizeTheme(theme);

    if (normalized === THEME_ADMINLTE) {
        document.documentElement.removeAttribute('data-ui-theme');
    } else {
        document.documentElement.setAttribute('data-ui-theme', normalized);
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

export function initThemeSwitcher() {
    const activeTheme = getCurrentTheme();
    if (activeTheme !== THEME_ADMINLTE) {
        document.documentElement.setAttribute('data-ui-theme', activeTheme);
    }

    syncThemeButtons(activeTheme);

    if (document.documentElement.dataset.themeSwitcherBound === 'true') {
        return;
    }

    document.documentElement.dataset.themeSwitcherBound = 'true';
    document.addEventListener('click', (event) => {
        const option = event.target.closest('[data-theme-option]');
        if (!option) {
            return;
        }

        event.preventDefault();
        applyTheme(option.getAttribute('data-theme-option'));
    });
}
