import { prefersReducedMotion } from './motion';

/**
 * Subtle parallax for `[data-parallax="speed"]` elements. The offset is
 * measured against the element's parent so it stays stable while the element
 * itself moves. Positive speeds lag behind the scroll, negative ones lead.
 *
 * When the element is taller than its parent (an "overscan" layer behind a
 * clipping frame), the offset is clamped to that overscan so the frame's
 * background can never show through.
 */
export function initParallax() {
    const elements = [...document.querySelectorAll('[data-parallax]')];

    if (!elements.length || prefersReducedMotion()) {
        return;
    }

    let scheduled = false;

    const update = () => {
        scheduled = false;
        const viewportHeight = window.innerHeight;

        elements.forEach((element) => {
            const parent = element.parentElement;
            const rect = parent.getBoundingClientRect();
            const speed = Number.parseFloat(element.dataset.parallax) || 0;
            const overscan = (element.offsetHeight - parent.offsetHeight) / 2;

            let offset = (viewportHeight / 2 - (rect.top + rect.height / 2)) * speed;

            if (overscan > 0) {
                offset = Math.max(-overscan, Math.min(overscan, offset));
            }

            element.style.transform = `translate3d(0, ${offset.toFixed(1)}px, 0)`;
        });
    };

    const schedule = () => {
        if (!scheduled) {
            scheduled = true;
            requestAnimationFrame(update);
        }
    };

    update();
    window.addEventListener('scroll', schedule, { passive: true });
    window.addEventListener('resize', schedule);
}
