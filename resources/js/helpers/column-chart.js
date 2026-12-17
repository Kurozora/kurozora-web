// column-chart.js

export default class ColumnChart {
    #chartSelector = '[data-column-chart]'
    #barSelector = '[data-column-chart-bar]'
    #labelSelector = '[data-column-chart-label]'
    #valueSelector = '[data-column-chart-value]'
    #barLabelSelector = '[data-column-chart-bar-label]'
    #barValueSelector = '[data-column-chart-bar-value]'
    #totals = new WeakMap()

    constructor() {
        document.addEventListener('click', (event) => this.#onClick(event))
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                document.querySelectorAll(this.#chartSelector).forEach((chart) => this.#select(chart, null))
            }
        })
    }

    /**
     * Selects the pressed bar, or clears the selection.
     *
     * @param {MouseEvent} event
     */
    #onClick(event) {
        const bar = event.target.closest(this.#barSelector)
        const chart = bar?.closest(this.#chartSelector) ?? null

        document.querySelectorAll(this.#chartSelector).forEach((otherChart) => {
            if (otherChart !== chart) {
                this.#select(otherChart, null)
            }
        })

        if (chart) {
            this.#select(chart, bar.getAttribute('aria-pressed') === 'true' ? null : bar)
        }
    }

    /**
     * Shows a bar's value in the chart's title, or the total.
     *
     * @param {HTMLElement} chart
     * @param {HTMLElement|null} selectedBar
     */
    #select(chart, selectedBar) {
        const label = chart.querySelector(this.#labelSelector)
        const value = chart.querySelector(this.#valueSelector)

        if (!this.#totals.has(chart)) {
            this.#totals.set(chart, { label: label.textContent, value: value.textContent })
        }

        chart.querySelectorAll(this.#barSelector).forEach((bar) => {
            bar.setAttribute('aria-pressed', String(bar === selectedBar))
            bar.toggleAttribute('data-dimmed', selectedBar !== null && bar !== selectedBar)
        })

        const total = this.#totals.get(chart)
        label.textContent = selectedBar ? selectedBar.querySelector(this.#barLabelSelector).textContent : total.label
        value.textContent = selectedBar ? selectedBar.querySelector(this.#barValueSelector).textContent : total.value
    }
}
