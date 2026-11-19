import './stimulus_bootstrap.js';
/*
 * Welcome to your app's main JavaScript file!
 *
 * This file will be included onto the page via the importmap() Twig function,
 * which should already be in your base.html.twig.
 */
import './styles/app.css';

console.log('This log comes from assets/app.js - welcome to AssetMapper! 🎉');

document.addEventListener('DOMContentLoaded', () => {
    const burgerButton = document.getElementById('burger-btn');
    const mobileMenu = document.getElementById('mobile-menu');
    const burgerIcon = document.getElementById('burger-icon');

    if (!burgerButton || !mobileMenu || !burgerIcon) {
        return;
    }

    const closeMenu = () => {
        mobileMenu.classList.add('hidden');
        burgerButton.setAttribute('aria-expanded', 'false');
        burgerButton.setAttribute('aria-label', 'Ouvrir le menu');
        burgerIcon.classList.replace('fa-xmark', 'fa-bars');
    };

    burgerButton.addEventListener('click', () => {
        const isExpanded = burgerButton.getAttribute('aria-expanded') === 'true';
        mobileMenu.classList.toggle('hidden', isExpanded);
        burgerButton.setAttribute('aria-expanded', String(!isExpanded));
        burgerButton.setAttribute('aria-label', isExpanded ? 'Ouvrir le menu' : 'Fermer le menu');
        burgerIcon.classList.replace(isExpanded ? 'fa-xmark' : 'fa-bars', isExpanded ? 'fa-bars' : 'fa-xmark');
    });

    mobileMenu.addEventListener('click', (event) => {
        if (event.target instanceof Element && event.target.closest('a')) {
            closeMenu();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && burgerButton.getAttribute('aria-expanded') === 'true') {
            closeMenu();
            burgerButton.focus();
        }
    });
});
