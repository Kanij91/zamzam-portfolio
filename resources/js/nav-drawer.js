const FOCUSABLE_SELECTOR = [
    'a[href]',
    'button:not([disabled])',
    'input:not([disabled])',
    'textarea:not([disabled])',
    'select:not([disabled])',
    '[tabindex]:not([tabindex="-1"])',
].join(', ');

export function initNavDrawer() {
    const openButton = document.querySelector('[data-drawer-open]');
    const drawer = document.querySelector('[data-drawer]');
    const panel = document.querySelector('[data-drawer-panel]');
    const backdrop = document.querySelector('[data-drawer-backdrop]');
    const closeButtons = document.querySelectorAll('[data-drawer-close]');
    const navLinks = document.querySelectorAll('[data-drawer-link]');

    if (!openButton || !drawer || !panel) {
        return;
    }

    let isOpen = false;

    const getFocusable = () => Array.from(panel.querySelectorAll(FOCUSABLE_SELECTOR));

    const openDrawer = () => {
        isOpen = true;
        drawer.classList.remove('hidden');
        drawer.setAttribute('aria-hidden', 'false');
        openButton.setAttribute('aria-expanded', 'true');
        document.body.classList.add('overflow-hidden');

        const focusable = getFocusable();
        if (focusable.length > 0) {
            focusable[0].focus();
        }
    };

    const closeDrawer = (restoreFocus = true) => {
        if (!isOpen) {
            return;
        }
        isOpen = false;
        drawer.classList.add('hidden');
        drawer.setAttribute('aria-hidden', 'true');
        openButton.setAttribute('aria-expanded', 'false');
        document.body.classList.remove('overflow-hidden');

        if (restoreFocus) {
            openButton.focus();
        }
    };

    openButton.addEventListener('click', () => {
        if (isOpen) {
            closeDrawer(true);
        } else {
            openDrawer();
        }
    });

    closeButtons.forEach((button) => {
        button.addEventListener('click', () => closeDrawer(true));
    });

    if (backdrop) {
        backdrop.addEventListener('click', () => closeDrawer(true));
    }

    navLinks.forEach((link) => {
        link.addEventListener('click', () => closeDrawer(false));
    });

    document.addEventListener('keydown', (event) => {
        if (!isOpen) {
            return;
        }

        if (event.key === 'Escape') {
            event.preventDefault();
            closeDrawer(true);
            return;
        }

        if (event.key === 'Tab') {
            const focusable = getFocusable();
            if (focusable.length === 0) {
                return;
            }
            const first = focusable[0];
            const last = focusable[focusable.length - 1];

            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        }
    });
}
