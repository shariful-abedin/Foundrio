const FOCUSABLE = 'a[href], button:not([disabled]), [tabindex]:not([tabindex="-1"])';

/**
 * Sticky header behaviour: solid background after scrolling, the mobile
 * menu (with focus trap, Escape to close and scroll lock) and the active
 * section indicator for in-page navigation.
 */
export function initHeader() {
    const nav = document.querySelector('[data-site-nav]');

    if (!nav) {
        return;
    }

    const header = nav.querySelector('[data-site-header]');
    const toggle = nav.querySelector('[data-menu-toggle]');
    const toggleLabel = nav.querySelector('[data-menu-label]');
    const menu = nav.querySelector('[data-mobile-menu]');

    initScrolledState(header);

    if (toggle && menu) {
        initMobileMenu(nav, toggle, toggleLabel, menu);
    }

    initSectionIndicator(nav);
}

function initScrolledState(header) {
    const update = () => header.toggleAttribute('data-scrolled', window.scrollY > 24);

    update();
    window.addEventListener('scroll', update, { passive: true });
}

function initMobileMenu(nav, toggle, toggleLabel, menu) {
    const desktopQuery = window.matchMedia('(min-width: 64rem)');

    menu.querySelectorAll('[data-menu-item]').forEach((item, index) => {
        item.style.setProperty('--item-index', index);
    });

    const isOpen = () => nav.hasAttribute('data-menu-open');

    const open = () => {
        nav.setAttribute('data-menu-open', '');
        toggle.setAttribute('aria-expanded', 'true');
        toggleLabel.textContent = 'Close menu';
        document.documentElement.classList.add('menu-is-open');

        window.setTimeout(() => menu.querySelector(FOCUSABLE)?.focus({ preventScroll: true }), 80);
    };

    const close = ({ restoreFocus = true } = {}) => {
        if (!isOpen()) {
            return;
        }

        nav.removeAttribute('data-menu-open');
        toggle.setAttribute('aria-expanded', 'false');
        toggleLabel.textContent = 'Open menu';
        document.documentElement.classList.remove('menu-is-open');

        if (restoreFocus) {
            toggle.focus({ preventScroll: true });
        }
    };

    toggle.addEventListener('click', () => (isOpen() ? close() : open()));

    menu.addEventListener('click', (event) => {
        if (event.target.closest('a[href]')) {
            close({ restoreFocus: false });
        }
    });

    document.addEventListener('keydown', (event) => {
        if (!isOpen()) {
            return;
        }

        if (event.key === 'Escape') {
            event.preventDefault();
            close();

            return;
        }

        if (event.key === 'Tab') {
            trapFocus(event, [toggle, ...menu.querySelectorAll(FOCUSABLE)]);
        }
    });

    desktopQuery.addEventListener('change', (event) => {
        if (event.matches) {
            close({ restoreFocus: false });
        }
    });
}

function trapFocus(event, focusable) {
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

/**
 * Marks the navigation link of the section currently in the middle of the
 * viewport with aria-current, which also drives the visual indicator.
 */
function initSectionIndicator(nav) {
    const links = [...nav.querySelectorAll('[data-nav-link]')];
    const sections = [...new Set(links.map((link) => link.dataset.navLink))]
        .map((id) => document.getElementById(id))
        .filter(Boolean);

    if (!sections.length || !('IntersectionObserver' in window)) {
        return;
    }

    const setActive = (id) => {
        links.forEach((link) => {
            if (link.dataset.navLink === id) {
                link.setAttribute('aria-current', 'true');
            } else {
                link.removeAttribute('aria-current');
            }
        });
    };

    const observer = new IntersectionObserver(
        (entries) => {
            entries.filter((entry) => entry.isIntersecting).forEach((entry) => setActive(entry.target.id));
        },
        { rootMargin: '-45% 0px -50% 0px' },
    );

    sections.forEach((section) => observer.observe(section));
}
