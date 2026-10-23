/**
 * Highlights one discipline at a time and swaps the accompanying image.
 * Pointer devices follow the hovered row; everywhere else the row crossing
 * the middle of the viewport becomes active while scrolling.
 */
export function initExpertise() {
    const root = document.querySelector('[data-expertise]');

    if (!root) {
        return;
    }

    const items = [...root.querySelectorAll('[data-expertise-item]')];
    const images = [...root.querySelectorAll('[data-expertise-image]')];

    const activate = (activeIndex) => {
        items.forEach((item, index) => item.classList.toggle('is-active', index === activeIndex));
        images.forEach((image, index) => image.classList.toggle('is-active', index === activeIndex));
    };

    items.forEach((item, index) => {
        item.addEventListener('mouseenter', () => activate(index));
    });

    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver(
            (entries) => {
                entries
                    .filter((entry) => entry.isIntersecting)
                    .forEach((entry) => activate(items.indexOf(entry.target)));
            },
            { rootMargin: '-48% 0px -48% 0px' },
        );

        items.forEach((item) => observer.observe(item));
    }
}
