export default class LibraryTable {
    #library
    #headerSelector = '[data-library-column-header]'
    #handleSelector = '[data-library-resize]'
    #titleColumn = 0
    #dragThreshold = 4
    #cellPadding = 16
    #posterWidth = 108
    #animation = { duration: 200, easing: 'ease' }

    /**
     * The column being resized.
     *
     * @type {?Object}
     */
    #resize = null

    /**
     * The column being moved.
     *
     * @type {?Object}
     */
    #move = null

    constructor(library) {
        this.#library = library

        document.addEventListener('pointerdown', (event) => this.#onPointerDown(event))
        document.addEventListener('pointermove', (event) => this.#onPointerMove(event))
        document.addEventListener('pointerup', () => this.#finish())
        document.addEventListener('pointercancel', () => this.#finish())
        document.addEventListener('dblclick', (event) => this.#onDoubleClick(event))
        document.addEventListener('scroll', () => this.#renderPinnedHeader(), { passive: true })
        window.addEventListener('kurozora:page-changed', () => this.#renderPinnedHeader())
    }

    /**
     * Marks the library while the column titles are pinned below the page header.
     */
    #renderPinnedHeader() {
        const { root } = this.#library

        if (!root) {
            return
        }

        const headers = [...root.querySelectorAll('[data-library-header]')]
            .map((element) => {
                const { top, height } = element.getBoundingClientRect()

                return { element, height, offset: parseFloat(getComputedStyle(element).top) - top }
            })
            .filter(({ height }) => height > 0)
        const header = headers.findLast(({ offset }) => offset >= 0)?.element

        for (const { element, height, offset } of headers) {
            this.#renderLeavingHeader(element, Math.min(Math.round(offset), Math.ceil(height)))
        }

        root.toggleAttribute('data-header-pinned', header !== undefined)

        if (header) {
            const height = `${header.offsetHeight}px`

            if (root.style.getPropertyValue('--library-header-height') !== height) {
                root.style.setProperty('--library-header-height', height)
            }
        }
    }

    /**
     * Fades the part of a header that moved below the page header.
     *
     * @param {HTMLElement} header
     * @param {number} offset
     */
    #renderLeavingHeader(header, offset) {
        const isLeaving = offset > 0

        header.toggleAttribute('data-is-leaving', isLeaving)

        if (isLeaving) {
            header.style.setProperty('--library-header-offset', `${offset}px`)
        }
    }

    #onPointerDown(event) {
        const cell = event.target.closest?.(this.#headerSelector)

        if (!cell || event.button !== 0) {
            return
        }

        const table = cell.closest('[data-library-table]')
        const id = Number(cell.dataset.column)
        const display = this.#library.display

        event.preventDefault()

        if (event.target.closest(this.#handleSelector)) {
            this.#resize = { id, x: event.clientX, width: display.column(id).width, display }
        } else {
            this.#move = { id, x: event.clientX, grab: event.clientX - cell.getBoundingClientRect().left, isMoving: false, display, table, cell }
        }
    }

    #onPointerMove(event) {
        if (this.#resize) {
            const { id, x, width, display } = this.#resize

            display.resize(id, width + event.clientX - x)
            this.#library.applyDisplay(display)
        } else if (this.#move) {
            this.#moveColumn(event.clientX)
        }
    }

    #moveColumn(x) {
        const move = this.#move

        if (!move.isMoving && Math.abs(x - move.x) < this.#dragThreshold) {
            return
        }

        move.isMoving = true
        move.cell.style.opacity = '0.5'
        move.cell.style.zIndex = '1'

        const headerLeft = move.cell.parentElement.getBoundingClientRect().left
        const center = x - move.grab + move.cell.offsetWidth / 2 - headerLeft
        const columns = move.display.visibleColumns
        const index = columns.findIndex((column) => column.id === move.id)
        const previous = this.#headerCell(move.cell.parentElement, columns[index - 1]?.id)
        const next = this.#headerCell(move.cell.parentElement, columns[index + 1]?.id)

        if (previous && center < previous.offsetLeft + previous.offsetWidth / 2) {
            this.#swap(columns[index - 1].id)
        } else if (next && center > next.offsetLeft + next.offsetWidth / 2) {
            this.#swap(columns[index + 1].id)
        }

        move.cell.style.transform = `translateX(${x - move.grab - headerLeft - move.cell.offsetLeft}px)`
    }

    #headerCell(header, id) {
        return id === undefined ? null : header.querySelector(`${this.#headerSelector}[data-column="${id}"]`)
    }

    #swap(neighborID) {
        const { id, display, table, cell: movedCell } = this.#move
        const cells = [...table.querySelectorAll(`[data-column="${id}"], [data-column="${neighborID}"]`)]
            .filter((cell) => cell !== movedCell)
        const positions = cells.map((cell) => cell.offsetLeft)

        display.swap(id, neighborID)
        this.#library.applyDisplay(display)

        const distances = cells.map((cell, index) => positions[index] - cell.offsetLeft)

        cells.forEach((cell, index) => {
            cell.animate([{ transform: `translateX(${distances[index]}px)` }, { transform: 'none' }], this.#animation)
        })
    }

    #finish() {
        const change = this.#resize ?? this.#move

        if (this.#move) {
            for (const property of ['opacity', 'z-index', 'transform']) {
                this.#move.cell.style.removeProperty(property)
            }
        }

        if (this.#resize || this.#move?.isMoving) {
            this.#library.saveDisplay(change.display)
        }

        this.#resize = null
        this.#move = null
    }

    async #onDoubleClick(event) {
        const handle = event.target.closest?.(this.#handleSelector)

        if (!handle) {
            return
        }

        const id = Number(handle.dataset.libraryResize)
        const width = await this.#fittedWidth(handle.closest(this.#headerSelector), id)
        const { display } = this.#library

        display.resize(id, width)
        this.#library.applyDisplay(display)
        this.#library.saveDisplay(display)
    }

    /**
     * Returns the width that fits every title's value in a column.
     *
     * @param {HTMLElement} cell
     * @param {number} id
     * @returns {Promise<number>}
     */
    async #fittedWidth(cell, id) {
        const { display } = this.#library
        const label = cell.querySelector('[data-library-column-label]')

        if (!label) {
            return display.rule(id).width
        }

        const texts = await this.#library.columnTexts(id)
        const value = cell.closest('[data-library-table]').querySelector(`[data-library-row] [data-column="${id}"] p`)
        const headerWidth = this.#textWidth([label.textContent], label) + this.#cellPadding
        const isBesidePoster = id === this.#titleColumn && display.showsPoster
        const valueWidth = value ? this.#textWidth(texts, value) + (isBesidePoster ? this.#posterWidth : this.#cellPadding) : 0

        return Math.max(headerWidth, valueWidth)
    }

    #textWidth(texts, element) {
        const context = document.createElement('canvas').getContext('2d')
        const { fontStyle, fontWeight, fontSize, fontFamily } = getComputedStyle(element)

        context.font = `${fontStyle} ${fontWeight} ${fontSize} ${fontFamily}`

        return Math.ceil(texts.reduce((widest, text) => Math.max(widest, context.measureText(text).width), 0))
    }
}
