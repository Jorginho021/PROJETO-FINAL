'use strict';

document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (!window.confirm(form.dataset.confirm || 'Confirmar esta ação?')) {
            event.preventDefault();
        }
    });
});

const menuToggle = document.querySelector('.menu-toggle');
const sidebarBackdrop = document.querySelector('.sidebar-backdrop');

function setMenuOpen(open) {
    document.body.classList.toggle('menu-open', open);
    if (menuToggle) {
        menuToggle.setAttribute('aria-expanded', String(open));
    }
}

if (menuToggle) {
    menuToggle.addEventListener('click', () => {
        setMenuOpen(!document.body.classList.contains('menu-open'));
    });
}

if (sidebarBackdrop) {
    sidebarBackdrop.addEventListener('click', () => setMenuOpen(false));
}
