const reducedMotionQuery = window.matchMedia('(prefers-reduced-motion: reduce)');

/**
 * Whether the visitor has asked the operating system to minimise motion.
 */
export function prefersReducedMotion() {
    return reducedMotionQuery.matches;
}

/**
 * Pad a number to two digits, e.g. 3 → "03".
 */
export function twoDigits(value) {
    return String(value).padStart(2, '0');
}
