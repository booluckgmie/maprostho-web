// Light mode only: the site no longer supports a dark theme. Kept as a no-op shim so existing imports keep working.
export function updateTheme() {
    document.documentElement.classList.remove('dark');
    document.documentElement.style.colorScheme = 'light';
}

export function initializeTheme() {
    localStorage.removeItem('appearance');
    updateTheme();
}

export function useAppearance() {
    return { appearance: 'light' as const, updateAppearance: () => updateTheme() };
}
