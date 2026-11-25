import { initChartTooltips } from './portal/chart-tooltips';
import { initPasswordToggles } from './portal/password-toggle';
import { initSubmitStates } from './portal/submit-state';

// The Super Admin panel. Shared behaviour comes from the portal modules;
// everything below is progressive enhancement: each page works without it.
initPasswordToggles();
initSubmitStates();
initChartTooltips();
initSidebar();
initMenus();
initConfirmPhrases();

/**
 * Below the lg breakpoint the sidebar is an off-canvas drawer opened with
 * the menu button; Escape or the backdrop closes it.
 */
function initSidebar() {
    const sidebar = document.querySelector('[data-sa-sidebar]');
    const toggles = [...document.querySelectorAll('[data-sa-menu-toggle]')];
    const backdrop = document.querySelector('[data-sa-backdrop]');

    if (!sidebar || !toggles.length) {
        return;
    }

    const setOpen = (isOpen) => {
        sidebar.toggleAttribute('data-open', isOpen);
        backdrop?.toggleAttribute('hidden', !isOpen);
        toggles.forEach((toggle) => toggle.setAttribute('aria-expanded', String(isOpen)));
        document.documentElement.classList.toggle('overflow-hidden', isOpen);

        if (isOpen) {
            sidebar.querySelector('a, button')?.focus({ preventScroll: true });
        }
    };

    toggles.forEach((toggle) => toggle.addEventListener('click', (event) => {
        // The toggles are #links so the menu also opens without JavaScript.
        event.preventDefault();
        setOpen(!sidebar.hasAttribute('data-open'));
    }));
    backdrop?.addEventListener('click', () => setOpen(false));

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && sidebar.hasAttribute('data-open')) {
            setOpen(false);
            toggles[0].focus();
        }
    });

    window.matchMedia('(min-width: 64rem)').addEventListener('change', (event) => {
        if (event.matches) {
            setOpen(false);
        }
    });

    // Keep the current page's link in view in a long sidebar.
    sidebar.querySelector('[aria-current="page"]')?.scrollIntoView({ block: 'nearest' });
}

/**
 * Dropdown menus built on <details>: close on an outside click or Escape.
 */
function initMenus() {
    const menus = [...document.querySelectorAll('details[data-sa-menu]')];

    if (!menus.length) {
        return;
    }

    document.addEventListener('click', (event) => {
        menus.forEach((menu) => {
            if (menu.open && !menu.contains(event.target)) {
                menu.open = false;
            }
        });
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') {
            return;
        }

        menus.forEach((menu) => {
            if (menu.open) {
                menu.open = false;
                menu.querySelector('summary')?.focus();
            }
        });
    });
}

/**
 * Destructive forms ask for a typed phrase. The submit button stays disabled
 * until the phrase matches; the server checks it again.
 */
function initConfirmPhrases() {
    document.querySelectorAll('input[data-confirm-phrase]').forEach((input) => {
        const button = input.form?.querySelector('[data-submit-button]');

        if (!button) {
            return;
        }

        const update = () => {
            button.disabled = input.value.trim() !== input.dataset.confirmPhrase;
        };

        input.addEventListener('input', update);
        update();
    });
}
