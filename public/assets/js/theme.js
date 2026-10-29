(function () {
    'use strict';
    const key = 'sistemap_theme';
    let saved = null;
    try { saved = localStorage.getItem(key); } catch (_) { /* El tema sigue funcionando durante esta visita. */ }
    const root = document.documentElement;
    root.dataset.theme = saved === 'light' ? 'light' : 'dark';
    root.style.colorScheme = root.dataset.theme;
    try { root.dataset.sidebar = localStorage.getItem('sistemap_sidebar') === 'collapsed' ? 'collapsed' : 'expanded'; }
    catch (_) { root.dataset.sidebar = 'expanded'; }

    function syncButtons() {
        const dark = root.dataset.theme === 'dark';
        document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
            const label = dark ? 'Usar tema claro' : 'Usar tema oscuro';
            button.setAttribute('aria-label', label);
            button.setAttribute('title', label);
            button.setAttribute('aria-pressed', String(!dark));
            const icon = button.querySelector('i');
            if (icon) icon.className = dark ? 'bi bi-sun' : 'bi bi-moon-stars';
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        syncButtons();
        document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
            button.addEventListener('click', () => {
                root.dataset.theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
                root.style.colorScheme = root.dataset.theme;
                try { localStorage.setItem(key, root.dataset.theme); } catch (_) { /* Preferencia temporal. */ }
                syncButtons();
                window.dispatchEvent(new CustomEvent('sistemap:themechange', { detail: { theme: root.dataset.theme } }));
            });
        });
    });
})();
