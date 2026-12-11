'use strict';

// Shared navigation for all customer pages. Use hover on desktop and click/tap everywhere.
(() => {
    const trigger = document.getElementById('category-trigger');
    const menu = document.getElementById('category-menu');
    if (!trigger || !menu) return;

    const groups = Array.from(menu.querySelectorAll('[data-category-group]'));
    const panels = Array.from(menu.querySelectorAll('[data-category-panel]'));
    function selectGroup(key) {
        groups.forEach(group => {
            const active = group.dataset.categoryGroup === key;
            group.classList.toggle('is-active', active);
            group.setAttribute('aria-expanded', String(active));
        });
        panels.forEach(panel => {
            panel.hidden = panel.dataset.categoryPanel !== key;
        });
    }
    function openMenu() {
        selectGroup('laptop');
        menu.hidden = false;
        trigger.setAttribute('aria-expanded', 'true');
    }
    function closeMenu(returnFocus = false) {
        menu.hidden = true;
        trigger.setAttribute('aria-expanded', 'false');
        if (returnFocus) trigger.focus();
    }
    trigger.addEventListener('click', () => menu.hidden ? openMenu() : closeMenu());
    groups.forEach(group => {
        const activate = () => selectGroup(group.dataset.categoryGroup);
        group.addEventListener('pointerenter', event => {
            if (event.pointerType === 'mouse') activate();
        });
        group.addEventListener('click', activate);
        group.addEventListener('keydown', event => {
            if (event.key !== 'ArrowRight') return;
            activate();
            const panel = panels.find(item => item.dataset.categoryPanel === group.dataset.categoryGroup);
            const firstLink = panel?.querySelector('a');
            if (firstLink) {
                event.preventDefault();
                firstLink.focus();
            }
        });
    });
    document.addEventListener('click', event => {
        if (!menu.hidden && !menu.contains(event.target) && !trigger.contains(event.target)) closeMenu();
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && !menu.hidden) {
            event.preventDefault();
            closeMenu(true);
        }
    });
    document.addEventListener('focusin', event => {
        if (!menu.hidden && !menu.contains(event.target) && !trigger.contains(event.target)) closeMenu();
    });
    menu.addEventListener('click', event => {
        if (event.target.closest('a')) closeMenu();
    });
})();
