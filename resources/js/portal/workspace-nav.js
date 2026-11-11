/**
 * Keeps the current page's link visible in the workspace navigation.
 * Below the lg breakpoint the navigation is a sideways-scrolling tab bar, and
 * on short laptop screens the sidebar scrolls vertically, so links near the
 * end (e.g. Finance or Activity log) could open off-screen. Only the
 * navigation is scrolled, never the page.
 */
export function initWorkspaceNav() {
    const nav = document.querySelector('[data-panel] [data-workspace-nav]');
    const current = nav?.querySelector('[aria-current="page"]');

    if (!nav || !current) {
        return;
    }

    const navBox = nav.getBoundingClientRect();
    const linkBox = current.getBoundingClientRect();

    if (nav.scrollWidth > nav.clientWidth && (linkBox.left < navBox.left || linkBox.right > navBox.right)) {
        nav.scrollLeft += linkBox.left - navBox.left - (navBox.width - linkBox.width) / 2;
    }

    if (nav.scrollHeight > nav.clientHeight && (linkBox.top < navBox.top || linkBox.bottom > navBox.bottom)) {
        nav.scrollTop += linkBox.top - navBox.top - (navBox.height - linkBox.height) / 2;
    }
}
