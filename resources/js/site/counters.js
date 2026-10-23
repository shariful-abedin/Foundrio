import { prefersReducedMotion } from './motion';

const DURATION = 1800;

const easeOutCubic = (progress) => 1 - (1 - progress) ** 3;

/**
 * Counts `[data-counter]` numbers up from zero once they become visible.
 * The final value is rendered by the server, so it is correct without
 * JavaScript and for screen readers (the animated copy is aria-hidden).
 */
export function initCounters() {
    const counters = document.querySelectorAll('[data-counter]');

    if (!counters.length || prefersReducedMotion() || !('IntersectionObserver' in window)) {
        return;
    }

    const formatter = new Intl.NumberFormat('en-US');

    const animate = (element) => {
        const target = Number(element.dataset.counter) || 0;
        const start = performance.now();

        const tick = (now) => {
            const progress = Math.min((now - start) / DURATION, 1);
            element.textContent = formatter.format(Math.round(target * easeOutCubic(progress)));

            if (progress < 1) {
                requestAnimationFrame(tick);
            }
        };

        requestAnimationFrame(tick);
    };

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    animate(entry.target);
                    observer.unobserve(entry.target);
                }
            });
        },
        { threshold: 0.6 },
    );

    counters.forEach((counter) => {
        counter.textContent = '0';
        observer.observe(counter);
    });
}
