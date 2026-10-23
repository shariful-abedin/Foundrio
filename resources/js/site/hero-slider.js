import { prefersReducedMotion, twoDigits } from './motion';

/**
 * Cross-fading hero slideshow with a progress indicator. It pauses when the
 * hero leaves the viewport or the tab is hidden, never autoplays for
 * reduced-motion visitors, and always offers a pause/play control.
 */
export function initHeroSlider() {
    const root = document.querySelector('[data-hero-slider]');

    if (!root) {
        return;
    }

    const slides = [...root.querySelectorAll('[data-hero-slide]')];
    const current = root.querySelector('[data-hero-current]');
    const caption = root.querySelector('[data-hero-caption]');
    const progress = root.querySelector('[data-hero-progress]');
    const toggle = root.querySelector('[data-hero-toggle]');
    const next = root.querySelector('[data-hero-next]');
    const pauseIcon = toggle?.querySelector('[data-icon-pause]');
    const playIcon = toggle?.querySelector('[data-icon-play]');

    if (slides.length < 2) {
        root.querySelector('[data-hero-controls]')?.setAttribute('hidden', '');

        return;
    }

    const interval = Number(root.dataset.interval) || 7000;
    root.style.setProperty('--slide-interval', `${interval}ms`);

    let index = 0;
    let timer = null;
    let userPaused = prefersReducedMotion();
    let inView = true;

    const restartProgress = () => {
        progress.classList.remove('is-running');
        void progress.offsetWidth; // Force a reflow so the CSS animation restarts.
        progress.classList.add('is-running');
    };

    const isPlaying = () => !userPaused && inView && !document.hidden;

    const schedule = () => {
        window.clearTimeout(timer);
        root.toggleAttribute('data-playing', isPlaying());

        if (isPlaying()) {
            restartProgress();
            timer = window.setTimeout(() => show(index + 1), interval);
        }
    };

    const show = (target) => {
        slides[index].classList.remove('is-active');
        slides[index].setAttribute('aria-hidden', 'true');

        index = (target + slides.length) % slides.length;

        slides[index].classList.add('is-active');
        slides[index].removeAttribute('aria-hidden');
        current.textContent = twoDigits(index + 1);
        caption.textContent = slides[index].dataset.label;

        schedule();
    };

    const renderToggle = () => {
        toggle.setAttribute('aria-label', userPaused ? 'Play slideshow' : 'Pause slideshow');
        pauseIcon?.classList.toggle('hidden', userPaused);
        playIcon?.classList.toggle('hidden', !userPaused);
        // Announce slide changes only while the visitor is in control.
        caption.setAttribute('aria-live', userPaused ? 'polite' : 'off');
    };

    toggle?.addEventListener('click', () => {
        userPaused = !userPaused;
        renderToggle();
        schedule();
    });

    next?.addEventListener('click', () => show(index + 1));

    document.addEventListener('visibilitychange', schedule);

    if ('IntersectionObserver' in window) {
        new IntersectionObserver(
            ([entry]) => {
                inView = entry.isIntersecting;
                schedule();
            },
            { threshold: 0.25 },
        ).observe(root);
    }

    renderToggle();
    schedule();
}
