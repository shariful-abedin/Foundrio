import { initChartTooltips } from './portal/chart-tooltips';
import { initMenus } from './portal/menu';
import { initPasswordToggles } from './portal/password-toggle';
import { initSubmitStates } from './portal/submit-state';

// The Super Admin panel. Shared behaviour comes from the portal modules;
// everything below is progressive enhancement: each page works without it.
initPasswordToggles();
initSubmitStates();
initChartTooltips();
initSidebar();
initNavGroups();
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
 * Sidebar groups are <details> dropdowns. Which ones the viewer left open is
 * remembered in this browser; the group holding the current page always
 * opens. Storage can be unavailable (private mode), so every access is
 * guarded and the server-rendered state stays as the fallback.
 */
function initNavGroups() {
    const groups = [...document.querySelectorAll('details[data-sa-nav-group]')];
    const storageKey = 'sa-nav-groups';

    if (!groups.length) {
        return;
    }

    let saved = {};

    try {
        saved = JSON.parse(localStorage.getItem(storageKey) || '{}') || {};
    } catch {
        saved = {};
    }

    groups.forEach((group) => {
        const key = group.dataset.saNavGroup;

        if (!group.hasAttribute('data-sa-nav-current') && typeof saved[key] === 'boolean') {
            group.open = saved[key];
        }

        group.addEventListener('toggle', () => {
            saved[key] = group.open;

            try {
                localStorage.setItem(storageKey, JSON.stringify(saved));
            } catch {
                // Not remembered this time; the sidebar still works.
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
