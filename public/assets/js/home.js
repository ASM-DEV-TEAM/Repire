/* Home landing page JS (loaded only by home). */
(() => {
    'use strict';

    const nav = document.getElementById('landingNav');
    if (!nav) return;

    const syncNav = () => {
        if (window.scrollY > 24) {
            nav.classList.add('nav-scrolled');
        } else {
            nav.classList.remove('nav-scrolled');
        }
    };

    syncNav();
    window.addEventListener('scroll', syncNav, { passive: true });

    const menu = document.getElementById('landingNavMenu');
    if (!menu || !window.bootstrap) return;

    menu.querySelectorAll('a.nav-link[href*="#"]').forEach((link) => {
        link.addEventListener('click', () => {
            if (menu.classList.contains('show')) {
                const instance = window.bootstrap.Collapse.getOrCreateInstance(menu, { toggle: false });
                instance.hide();
            }
        });
    });
})();
