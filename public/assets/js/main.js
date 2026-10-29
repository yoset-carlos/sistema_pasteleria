(function () {
    'use strict';
    const app = document.getElementById('mynApp');
    if (!app) return;
    const root = document.documentElement;
    const toggle = document.querySelector('[data-sidebar-toggle]');
    const hint = document.createElement('div');
    hint.className = 'myn-nav-hint';
    hint.setAttribute('role', 'tooltip');
    document.body.appendChild(hint);

    function hideHint() { hint.classList.remove('is-visible'); }
    function syncToggle() {
        if (!toggle) return;
        const collapsed = root.dataset.sidebar === 'collapsed';
        const label = collapsed ? 'Expandir menú' : 'Contraer menú';
        toggle.setAttribute('aria-label', label);
        toggle.setAttribute('title', label);
        toggle.setAttribute('aria-expanded', String(!collapsed));
        const icon = toggle.querySelector('i');
        const copy = toggle.querySelector('span');
        if (icon) icon.className = collapsed ? 'bi bi-chevron-right' : 'bi bi-chevron-left';
        if (copy) copy.textContent = label;
    }
    syncToggle();
    if (toggle) toggle.addEventListener('click', () => {
        root.dataset.sidebar = root.dataset.sidebar === 'collapsed' ? 'expanded' : 'collapsed';
        try { localStorage.setItem('sistemap_sidebar', root.dataset.sidebar); } catch (_) { /* Sigue funcionando esta visita. */ }
        hideHint();
        syncToggle();
    });

    function showHint(link) {
            if (root.dataset.sidebar !== 'collapsed' || !window.matchMedia('(min-width: 992px)').matches) return;
            const box = link.getBoundingClientRect();
            hint.textContent = link.getAttribute('aria-label') || link.textContent.trim();
            hint.style.left = `${box.right + 12}px`;
            hint.style.top = `${box.top + box.height / 2}px`;
            hint.classList.add('is-visible');
    }
    document.querySelectorAll('.myn-nav-link').forEach((link) => {
        link.addEventListener('pointerenter', () => showHint(link));
        link.addEventListener('pointerleave', hideHint);
        link.addEventListener('focus', () => showHint(link));
        link.addEventListener('blur', hideHint);
    });
    window.addEventListener('resize', hideHint);
    document.querySelector('.myn-nav')?.addEventListener('scroll', () => {
        const focusedLink = document.activeElement;
        if (focusedLink?.classList.contains('myn-nav-link')) showHint(focusedLink);
        else hideHint();
    });

    const openSidebar = () => {
        app.classList.add('sidebar-open');
        document.querySelectorAll('[data-sidebar-open]').forEach((button) => button.setAttribute('aria-expanded', 'true'));
    };
    const closeSidebar = () => {
        app.classList.remove('sidebar-open');
        document.querySelectorAll('[data-sidebar-open]').forEach((button) => button.setAttribute('aria-expanded', 'false'));
    };
    document.querySelectorAll('[data-sidebar-open]').forEach((button) => {
        button.addEventListener('click', openSidebar);
    });
    document.querySelectorAll('[data-sidebar-close]').forEach((button) => {
        button.addEventListener('click', closeSidebar);
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') { closeSidebar(); hideHint(); }
    });
})();
