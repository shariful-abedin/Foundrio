/*
 * Foundrio error pages: loaded only by resources/views/errors/page.blade.php.
 *
 * "Go back" links point at the homepage, so without JavaScript (or without a
 * same-site previous page) they land somewhere safe. With JavaScript they
 * return to the previous page when that page is on this site. Links marked
 * data-error-page-back-mode="reload" load the previous page afresh instead
 * of restoring it from history; the 419 page uses this so the form comes
 * back with a new CSRF token.
 */
(function () {
    'use strict';

    function sameSiteReferrer() {
        if (!document.referrer) {
            return null;
        }

        try {
            var referrer = new URL(document.referrer);

            if (referrer.origin !== window.location.origin || referrer.href === window.location.href) {
                return null;
            }

            return referrer.href;
        } catch (error) {
            return null;
        }
    }

    document.querySelectorAll('[data-error-page-back]').forEach(function (link) {
        link.addEventListener('click', function (event) {
            var referrer = sameSiteReferrer();

            if (referrer === null) {
                return;
            }

            event.preventDefault();

            if (link.getAttribute('data-error-page-back-mode') !== 'reload' && window.history.length > 1) {
                window.history.back();

                return;
            }

            window.location.assign(referrer);
        });
    });

    document.querySelectorAll('[data-error-page-reload]').forEach(function (button) {
        button.hidden = false;

        button.addEventListener('click', function () {
            window.location.reload();
        });
    });
})();
