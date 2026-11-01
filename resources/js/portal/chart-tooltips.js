/**
 * Hover and keyboard-focus tooltips for chart marks marked up as
 * `[data-chart-tooltip]`. The text is set with textContent, never as HTML.
 * Each mark also carries an aria-label with the same text, and every chart
 * has a data table, so nothing depends on this script.
 */
export function initChartTooltips() {
    const points = [...document.querySelectorAll('[data-chart-tooltip]')];

    if (!points.length) {
        return;
    }

    const tooltip = document.createElement('div');
    tooltip.className = 'chart-tooltip';
    tooltip.setAttribute('role', 'presentation');
    tooltip.hidden = true;
    document.body.append(tooltip);

    const show = (point) => {
        tooltip.textContent = point.dataset.chartTooltip;
        tooltip.hidden = false;

        const mark = point.getBoundingClientRect();
        const box = tooltip.getBoundingClientRect();
        const left = Math.min(Math.max(8, mark.left + mark.width / 2 - box.width / 2), window.innerWidth - box.width - 8);
        const above = mark.top - box.height - 10;

        tooltip.style.left = `${left}px`;
        tooltip.style.top = `${above > 8 ? above : mark.bottom + 10}px`;
    };

    const hide = () => {
        tooltip.hidden = true;
    };

    points.forEach((point) => {
        point.addEventListener('pointerenter', () => show(point));
        point.addEventListener('pointerleave', hide);
        point.addEventListener('focus', () => show(point));
        point.addEventListener('blur', hide);
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            hide();
        }
    });

    window.addEventListener('scroll', hide, { passive: true });
}
