/**
 * Dropdown menus built on <details data-menu>: close on an outside click or
 * Escape. Without JavaScript the <details> still opens and closes on its own,
 * so every item inside stays reachable.
 */
export function initMenus() {
    const menus = [...document.querySelectorAll('details[data-menu]')];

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
