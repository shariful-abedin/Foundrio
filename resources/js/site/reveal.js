import { prefersReducedMotion } from './motion';

/**
 * Reveal types whose hidden state is invisible to IntersectionObserver
 * (translated out of a clipping parent, or fully clipped by clip-path).
 * Their parent element is observed instead.
 */
const PARENT_TRIGGERED = ['rise', 'clip'];

/**
 * Adds `is-revealed` to `[data-reveal]` elements as they enter the viewport.
 * The hidden starting state is CSS-only and scoped to `.js`, so content is
 * never hidden when scripts fail.
 */
export function initReveal() {
    const elements = [...document.querySelectorAll('[data-reveal]')];

    if (!elements.length) {
        return;
    }

    if (prefersReducedMotion() || !('IntersectionObserver' in window)) {
        elements.forEach((element) => element.classList.add('is-revealed'));

        return;
    }

    const targets = new Map();

    elements.forEach((element) => {
        const trigger = PARENT_TRIGGERED.includes(element.dataset.reveal) ? element.parentElement : element;

        targets.set(trigger, [...(targets.get(trigger) ?? []), element]);
    });

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    targets.get(entry.target)?.forEach((element) => element.classList.add('is-revealed'));
                    observer.unobserve(entry.target);
                }
            });
        },
        { rootMargin: '0px 0px -8% 0px', threshold: 0.05 },
    );

    targets.forEach((_, trigger) => observer.observe(trigger));
}
