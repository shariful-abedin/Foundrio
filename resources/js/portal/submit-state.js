/**
 * Busy state for forms marked `data-submit-state`: once a submission starts,
 * the submit button is disabled (preventing duplicate requests) and shows
 * its `data-busy-label`. The state is reset when the browser restores the
 * page from the back/forward cache.
 */
export function initSubmitStates() {
    const forms = [...document.querySelectorAll('form[data-submit-state]')];

    if (!forms.length) {
        return;
    }

    forms.forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (form.hasAttribute('data-submitting')) {
                event.preventDefault();

                return;
            }

            setBusy(form, true);
        });
    });

    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            forms.forEach((form) => setBusy(form, false));
        }
    });
}

function setBusy(form, isBusy) {
    const button = form.querySelector('[data-submit-button]');
    const label = button?.querySelector('[data-submit-label]');

    form.toggleAttribute('data-submitting', isBusy);

    if (!button || !label) {
        return;
    }

    label.dataset.idleLabel ??= label.textContent;
    label.textContent = isBusy ? (button.dataset.busyLabel ?? label.dataset.idleLabel) : label.dataset.idleLabel;
    button.disabled = isBusy;
    button.setAttribute('aria-busy', String(isBusy));
}
