export default class RadioRows {
    /**
     * Marks the row with the given value as picked.
     *
     * @param {Iterable<HTMLButtonElement>} rows
     * @param {string} value
     */
    static pick(rows, value) {
        for (const row of rows) {
            const isChecked = row.value === value

            row.setAttribute('aria-checked', String(isChecked))
            row.querySelector('[data-radio-check]').classList.toggle('invisible', !isChecked)
        }
    }
}
