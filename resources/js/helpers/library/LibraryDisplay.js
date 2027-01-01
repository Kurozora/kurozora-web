export default class LibraryDisplay {
    static compact = 1
    static list = 2
    static table = 3

    /**
     * Creates the display a stored value describes.
     *
     * @param {string} value
     * @param {Object[]} rules
     */
    constructor(value = '', rules = []) {
        const [layout, titles, poster, columns] = value.split('.')

        this.rules = rules
        this.layout = Number.parseInt(layout, 10) || 0
        this.shownLayout = layout.endsWith('n') ? LibraryDisplay.list : this.layout
        this.titles = Number(titles) || 0
        this.showsPoster = poster !== '0'
        this.storedColumns = columns ?? ''
        this.columns = this.#arrange(this.storedColumns)
    }

    #arrange(value) {
        const rules = new Map(this.rules.map((rule) => [rule.id, rule]))
        const columns = []

        for (const [, id, width, isHidden] of value.matchAll(/(?:^|_)(\d{1,2})-(\d{1,4})(h?)(?=_|$)/g)) {
            const rule = rules.get(Number(id))

            if (rule) {
                columns.push({ id: rule.id, width: Math.max(rule.minimum, Number(width)), isHidden: isHidden === 'h' && rule.id !== 0 })
                rules.delete(rule.id)
            }
        }

        return [...columns, ...[...rules.values()].map(({ id, width, isHidden }) => ({ id, width, isHidden }))]
    }

    /**
     * Whether another display draws its rows the same way.
     *
     * @param {LibraryDisplay} display
     * @returns {boolean}
     */
    sharesRows(display) {
        return this.shownLayout === display.shownLayout
            && (this.shownLayout !== LibraryDisplay.compact || this.titles === display.titles)
    }

    rule(id) {
        return this.rules.find((rule) => rule.id === id)
    }

    column(id) {
        return this.columns.find((column) => column.id === id)
    }

    shows(column) {
        return !column.isHidden && !(this.showsPoster && this.rule(column.id).isBesidePoster)
    }

    get visibleColumns() {
        return this.columns.filter((column) => this.shows(column))
    }

    resize(id, width) {
        this.column(id).width = Math.min(9999, Math.max(this.rule(id).minimum, Math.round(width)))
    }

    /**
     * Swaps the places of two columns.
     *
     * @param {number} first
     * @param {number} second
     */
    swap(first, second) {
        const firstIndex = this.columns.findIndex((column) => column.id === first)
        const secondIndex = this.columns.findIndex((column) => column.id === second)

        ;[this.columns[firstIndex], this.columns[secondIndex]] = [this.columns[secondIndex], this.columns[firstIndex]]
    }

    reset() {
        this.showsPoster = true
        this.columns = this.#arrange('')
    }

    get #columnsValue() {
        if (this.rules.length === 0) {
            return this.storedColumns
        }

        const serialize = (columns) => columns.map(({ id, width, isHidden }) => `${id}-${width}${isHidden ? 'h' : ''}`).join('_')
        const value = serialize(this.columns)

        return value === serialize(this.#arrange('')) ? '' : value
    }

    /**
     * The value to store, empty for the default display.
     *
     * @returns {string}
     */
    get value() {
        const value = [this.layout, this.titles, Number(this.showsPoster), this.#columnsValue].join('.')

        return value === '0.0.1.' ? '' : value
    }

    /**
     * Arranges the columns of a table.
     *
     * @param {HTMLElement} table
     */
    apply(table) {
        const lastID = this.visibleColumns.at(-1)?.id

        this.columns.forEach((column, position) => {
            const name = `--library-column-${column.id}`
            const isLast = column.id === lastID

            table.style.setProperty(`${name}-order`, position)
            table.style.setProperty(`${name}-display`, this.shows(column) ? 'flex' : 'none')
            table.style.setProperty(`${name}-flex`, this.#flex(column, isLast))
            table.style.setProperty(`${name}-handle`, isLast ? 'none' : 'block')
            table.style.setProperty(`${name}-inset`, `${isLast ? 38 : 0}px`)
        })

        table.toggleAttribute('data-shows-poster', this.showsPoster)
    }

    #flex({ id, width }, isLast) {
        const shrink = isLast ? 1000000000 : { 0: 1000000, 7: 1000 }[id] ?? 1

        return `${Number(isLast)} ${shrink} ${width}px`
    }
}
