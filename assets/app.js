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

    let menuAnimation;

    const animateMenu = (isOpening) => {
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            menuAnimation?.cancel();
            menuAnimation = null;
            mobileMenu.style.overflow = '';
            mobileMenu.classList.toggle('hidden', !isOpening);
            return;
        }

        const isHidden = mobileMenu.classList.contains('hidden');
        const currentHeight = isHidden ? 0 : mobileMenu.getBoundingClientRect().height;
        const currentOpacity = isHidden ? 0 : Number.parseFloat(window.getComputedStyle(mobileMenu).opacity);

        menuAnimation?.cancel();

        if (isOpening) {
            mobileMenu.classList.remove('hidden');
        }

        const targetHeight = isOpening ? mobileMenu.getBoundingClientRect().height : 0;
        mobileMenu.style.overflow = 'hidden';
        menuAnimation = mobileMenu.animate(
            [
                { height: `${currentHeight}px`, opacity: currentOpacity },
                { height: `${targetHeight}px`, opacity: isOpening ? 1 : 0 },
            ],
            {
                duration: isOpening ? 180 : 140,
                easing: 'ease-out',
            },
        );

        menuAnimation.onfinish = () => {
            if (!isOpening && burgerButton.getAttribute('aria-expanded') === 'false') {
                mobileMenu.classList.add('hidden');
            }
            mobileMenu.style.overflow = '';
            menuAnimation = null;
        };
    };

    const closeMenu = () => {
        animateMenu(false);
        burgerButton.setAttribute('aria-expanded', 'false');
        burgerButton.setAttribute('aria-label', 'Ouvrir le menu');
        burgerIcon.classList.replace('fa-xmark', 'fa-bars');
    };

    burgerButton.addEventListener('click', () => {
        const isExpanded = burgerButton.getAttribute('aria-expanded') === 'true';
        animateMenu(!isExpanded);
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

document.addEventListener('DOMContentLoaded', () => {
    const zoomModal = document.getElementById('image-zoom-modal');
    const zoomImage = document.getElementById('image-zoom-content');
    const closeButton = document.getElementById('image-zoom-close');

    if (!zoomModal || !zoomImage || !closeButton) {
        return;
    }

    let previousBodyOverflow = '';
    let previouslyFocusedElement = null;

    const getOriginalImageUrl = (image) => {
        const source = image.dataset.full || image.currentSrc || image.src;
        if (!source) {
            return null;
        }

        const imageUrl = new URL(source, window.location.href);
        const uploadsPathIndex = imageUrl.pathname.indexOf('/uploads/');
        if (uploadsPathIndex === -1) {
            return null;
        }

        imageUrl.pathname = imageUrl.pathname.slice(uploadsPathIndex);
        return imageUrl.href;
    };

    const isHandledByPageLightbox = (image) =>
        image.closest('#image-zoom-modal, #lightbox, .lightbox-image, .photo-card') !== null;

    document.querySelectorAll('img').forEach((image) => {
        if (getOriginalImageUrl(image) && !isHandledByPageLightbox(image)) {
            image.style.cursor = 'zoom-in';
        }
    });

    const closeZoomModal = () => {
        if (zoomModal.classList.contains('hidden')) {
            return;
        }

        zoomModal.classList.add('hidden');
        zoomModal.classList.remove('flex');
        zoomModal.setAttribute('aria-hidden', 'true');
        zoomImage.removeAttribute('src');
        document.body.style.overflow = previousBodyOverflow;

        if (previouslyFocusedElement instanceof HTMLElement) {
            previouslyFocusedElement.focus();
        }
    };

    const openZoomModal = (image, source) => {
        previouslyFocusedElement = image;
        previousBodyOverflow = document.body.style.overflow;
        zoomImage.src = source;
        zoomImage.alt = image.alt;
        zoomModal.classList.remove('hidden');
        zoomModal.classList.add('flex');
        zoomModal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
        closeButton.focus();
    };

    document.addEventListener('click', (event) => {
        if (!(event.target instanceof Element)) {
            return;
        }

        const image = event.target.closest('img');
        if (!image || isHandledByPageLightbox(image)) {
            return;
        }

        const source = getOriginalImageUrl(image);
        if (!source) {
            return;
        }

        event.preventDefault();
        openZoomModal(image, source);
    });

    zoomModal.addEventListener('click', (event) => {
        if (event.target === zoomModal) {
            closeZoomModal();
        }
    });
    closeButton.addEventListener('click', closeZoomModal);
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeZoomModal();
        }
    });
});
