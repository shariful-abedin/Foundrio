/**
 * Show/hide control for password fields. The button is rendered `hidden` and
 * only revealed here, so it never appears when JavaScript is unavailable.
 * Fields are switched back to `password` before the form is submitted so a
 * readable value is never left on screen or offered to text autofill.
 */
export function initPasswordToggles() {
    document.querySelectorAll('[data-password-toggle]').forEach((toggle) => {
        const input = document.getElementById(toggle.getAttribute('aria-controls'));
        const label = toggle.querySelector('[data-password-toggle-label]');

        if (!input || !label) {
            return;
        }

        const setVisible = (isVisible) => {
            input.type = isVisible ? 'text' : 'password';
            label.textContent = isVisible ? 'Hide' : 'Show';
        };

        toggle.hidden = false;

        toggle.addEventListener('click', () => {
            setVisible(input.type === 'password');
            input.focus({ preventScroll: true });
        });

        input.form?.addEventListener('submit', () => setVisible(false));
    });
}
