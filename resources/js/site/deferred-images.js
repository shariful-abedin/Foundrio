/**
 * Loads `<picture data-deferred-picture>` sources once the page has finished
 * loading, so non-critical images never compete with the hero image.
 */
export function loadDeferredImages() {
    const load = () => {
        document.querySelectorAll('[data-deferred-picture]').forEach((picture) => {
            picture.querySelectorAll('source[data-srcset]').forEach((source) => {
                source.srcset = source.dataset.srcset;
                source.removeAttribute('data-srcset');
            });

            const image = picture.querySelector('img[data-src]');

            if (image) {
                image.src = image.dataset.src;
                image.removeAttribute('data-src');
            }

            picture.removeAttribute('data-deferred-picture');
        });
    };

    if (document.readyState === 'complete') {
        load();
    } else {
        window.addEventListener('load', load, { once: true });
    }
}
