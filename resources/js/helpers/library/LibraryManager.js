import LibraryCopy from './LibraryCopy'
import LibraryDisplay from './LibraryDisplay'
import LibraryDisplayStore from './LibraryDisplayStore'
import LibraryDragging from './LibraryDragging'
import LibraryPositions from './LibraryPositions'
import LibraryRow from './LibraryRow'
import LibrarySelection from './LibrarySelection'
import LibrarySingleList from './LibrarySingleList'
import LibraryStatusBar from './LibraryStatusBar'
import LibraryTable from './LibraryTable'

export default class LibraryManager {
    #store
    #selection
    #batchSize = 500
    #singleListMode = '1'
    #observer = new MutationObserver((mutations) => this.#onItemsChanged(mutations))
    #methods = { favorite: 'setFavorited', reminder: 'setReminded', hidden: 'setHidden' }

    /**
     * The copy of the library being shown.
     *
     * @type {?LibraryCopy}
     */
    #copy = null

    /**
     * The list with every status.
     *
     * @type {?LibrarySingleList}
     */
    singleList = null

    /**
     * The bar with the statuses.
     *
     * @type {LibraryStatusBar}
     */
    statusBar = new LibraryStatusBar(this)

    constructor(settings, paginationManager) {
        this.paginationManager = paginationManager
        this.#store = new LibraryDisplayStore(settings, () => this.#reloadStaleList())
        this.#selection = new LibrarySelection(this)
        new LibraryDragging(this, this.#selection)
        new LibraryTable(this)

        document.addEventListener('click', (event) => this.#onClick(event))
        document.addEventListener('keydown', (event) => this.#onKeydown(event))
        document.addEventListener('livewire:navigated', () => {
            this.#connect()
            this.#reloadStaleList()
        })
        window.addEventListener('kurozora:page-changed', () => this.#connect())
        window.addEventListener('kurozora:library-counted', (event) => this.#renderTotal(event.detail.total))
        window.addEventListener('storage', () => this.#renderPins())
        window.addEventListener('resize', () => this.singleList?.draw())
        document.addEventListener('scroll', () => this.singleList?.draw(), { passive: true })
        document.addEventListener('visibilitychange', () => document.hidden || this.singleList?.refresh())
        window.Livewire?.on('library-updated', () => this.#removeMovedItems())
        setInterval(() => this.#renderCountdowns(), 1000)

        this.#connect()
        new LibraryPositions(this)
        this.#reloadStaleList()
    }

    // MARK: - List
    get root() {
        return document.querySelector('[data-library]')
    }

    get isOwner() {
        return this.root?.hasAttribute('data-is-owner') ?? false
    }

    get status() {
        return this.root.dataset.library.split('.')[1]
    }

    /**
     * The Livewire component that lists the titles.
     *
     * @returns {?Object}
     */
    get component() {
        const results = this.root?.querySelector('[data-library-results]')

        return results ? window.Livewire.find(results.getAttribute('wire:id')) : null
    }

    get display() {
        const { root } = this
        const rules = root.querySelector('[data-library-table]')?.dataset.libraryRules

        return new LibraryDisplay(this.#store.value(root.dataset.library, this.isOwner), rules ? JSON.parse(rules) : [])
    }

    #connect() {
        const { root } = this

        this.#observer.disconnect()
        this.#connectSingleList()

        if (!root) {
            return
        }

        const items = root.querySelector('[data-library-items]')

        if (items && !this.singleList) {
            this.#observer.observe(items, { childList: true })
        }

        this.statusBar.connect()
        this.#selection.render()
        this.#renderPins()
        this.#renderCountdowns()
    }

    #connectSingleList() {
        const { root } = this
        const sections = root?.querySelector('[data-library-sections]') ?? null

        if ((this.singleList?.element ?? null) === sections) {
            return
        }

        this.singleList?.disconnect()
        this.singleList = null
        this.#copy = null

        if (sections) {
            this.#copy = LibraryCopy.at(root.dataset.libraryTitlesUrl, this.isOwner)
            this.singleList = new LibrarySingleList(this, this.#copy)
        }
    }

    get #isSingleListChosen() {
        return this.#store.value(this.#viewModeKey, true) === this.#singleListMode
    }

    get #viewModeKey() {
        return `${this.root.dataset.library.split('.')[0]}.view`
    }

    /**
     * Reloads the list when it's drawn in another display than the stored one.
     */
    #reloadStaleList() {
        const { root } = this

        if (!root?.hasAttribute('data-library-display')) {
            return
        }

        const isStale = root.dataset.libraryDisplay !== this.#store.drawnValue(root.dataset.library, this.isOwner)

        if (isStale || root.hasAttribute('data-library-titles-url') !== this.#isSingleListChosen) {
            this.#reload()
        }
    }

    #reload() {
        const { root } = this

        root.dataset.libraryDisplay = this.#store.drawnValue(root.dataset.library, this.isOwner)
        this.paginationManager.load(root, root.dataset.paginatedUrl ?? window.location.href)
    }

    #changeViewMode(viewMode) {
        const { root } = this
        const url = new URL(root.dataset.paginatedUrl ?? window.location.href)

        for (const name of [...url.searchParams.keys()]) {
            if (['page', 'perPage', 'status'].includes(name) || name.startsWith('order[')) {
                url.searchParams.delete(name)
            }
        }

        this.#store.save(this.#viewModeKey, viewMode === this.#singleListMode ? viewMode : '', true)
        this.paginationManager.load(root, url.href, { history: 'replace' })
    }

    /**
     * Prepares the rows a list just drew.
     *
     * @param {HTMLElement[]} rows
     */
    rowsAdded(rows) {
        this.#selection.renderItems(rows)
        this.#renderPins(rows)
        this.#renderCountdowns(rows)
    }

    /**
     * Updates what depends on the listed titles.
     */
    titlesChanged() {
        if (this.#copy.isLoaded) {
            this.#renderTotal(this.#copy.total)
            this.#selection.keepListed()
        }
    }

    #onItemsChanged(mutations) {
        for (const node of mutations.flatMap((mutation) => [...mutation.addedNodes])) {
            const slug = node.dataset?.libraryItem

            if (slug && node.parentElement?.querySelector(`[data-library-item="${CSS.escape(slug)}"]`) !== node) {
                node.remove()
            }
        }

        this.#selection.render()
        this.#renderPins()
        this.#renderCountdowns()
    }

    #items(slugs) {
        const wanted = new Set(slugs)

        return [...this.root.querySelectorAll('[data-library-item]')].filter((item) => wanted.has(item.dataset.libraryItem))
    }

    /**
     * Moves titles to a library status.
     *
     * @param {string[]} slugs
     * @param {number} status
     */
    async moveTitles(slugs, status) {
        const moved = this.titlesToMove(slugs, status)

        if (this.singleList) {
            this.#moveCopies(moved, status)
        }

        try {
            const typeSummary = await this.#send('moveTitles', moved, status)

            if (!this.singleList && moved.length > 0) {
                this.removeItems(moved, typeSummary)
            }
        } catch (error) {
            this.#recover(error)
        }
    }

    /**
     * Returns the titles that aren't in a library status yet.
     *
     * @param {string[]} slugs
     * @param {number} status
     * @returns {string[]}
     */
    titlesToMove(slugs, status) {
        if (this.singleList) {
            return slugs.filter((slug) => this.#copy.value(slug, 'status') !== status)
        }

        return String(status) === this.status ? [] : slugs
    }

    #moveCopies(slugs, status) {
        this.#copy.update(slugs, { status, updated: Date.now() / 1000 })

        for (const item of this.#items(slugs)) {
            LibraryRow.renderStatus(item, status)
        }

        this.singleList.update()
    }

    /**
     * Removes titles from the library.
     *
     * @param {string[]} slugs
     */
    async removeTitles(slugs) {
        try {
            this.removeItems(slugs, await this.#send('removeTitles', slugs))
        } catch (error) {
            this.#recover(error)
        }
    }

    /**
     * Calls a method of the component for titles in batches.
     *
     * @param {string} method
     * @param {string[]} slugs
     * @param {...*} values
     * @returns {Promise<*>}
     */
    async #send(method, slugs, ...values) {
        const { component } = this
        let answer = null

        for (let start = 0; start < slugs.length; start += this.#batchSize) {
            answer = await component[method](slugs.slice(start, start + this.#batchSize), ...values)
        }

        return answer
    }

    #recover(error) {
        console.error('Updating the library failed:', error)
        this.singleList?.refresh(true)
    }

    /**
     * Takes titles that left the list off the page.
     *
     * @param {string[]} slugs
     * @param {string} typeSummary
     */
    removeItems(slugs, typeSummary) {
        const { singleList } = this

        this.root.querySelector('[data-library-types]').textContent = typeSummary

        if (singleList) {
            this.#copy.remove(slugs)
            singleList.update()
        } else {
            for (const item of this.#items(slugs)) {
                item.remove()
            }

            this.#renderTotal(Math.max(0, Number(this.root.querySelector('[data-library-total]').dataset.libraryTotal) - slugs.length))
        }

        if (singleList ? singleList.isEmpty : !this.root.querySelector('[data-library-item]')) {
            this.#reload()
        }
    }

    #renderTotal(total) {
        const label = this.root?.querySelector('[data-library-total]')

        if (label) {
            label.dataset.libraryTotal = total
            label.textContent = (total === 1 ? label.dataset.oneLabel : label.dataset.manyLabel).replace('__count__', total.toLocaleString())
        }
    }

    async #removeMovedItems() {
        if (this.singleList) {
            await this.#updateMovedTitles()
            return
        }

        if (!this.root || !this.isOwner) {
            return
        }

        const slugs = [...this.root.querySelectorAll('[data-library-item]')]
            .filter((item) => LibraryRow.link(item)?.dataset.catalogStatus !== this.status)
            .map((item) => item.dataset.libraryItem)

        if (slugs.length > 0) {
            this.removeItems(slugs, await this.component.forgetTitles(slugs.length))
        }
    }

    /**
     * Takes over the statuses that changed outside the list.
     */
    async #updateMovedTitles() {
        if (!this.#copy.isLoaded) {
            return
        }

        const { isOwner } = this
        const field = isOwner ? 'status' : 'viewerStatus'
        const removed = []

        for (const item of this.root.querySelectorAll('[data-library-item]')) {
            const { catalogStatus } = LibraryRow.link(item).dataset
            const slug = item.dataset.libraryItem
            const status = catalogStatus === undefined ? null : Number(catalogStatus)

            if (status === null && isOwner) {
                removed.push(slug)
            } else if (status !== (this.#copy.value(slug, field) ?? null)) {
                this.#copy.update([slug], isOwner ? { status, updated: Date.now() / 1000 } : { viewerStatus: status })
            }
        }

        if (removed.length > 0) {
            this.removeItems(removed, await this.component.forgetTitles(removed.length))
        } else if (isOwner) {
            this.singleList.update()
        }
    }

    // MARK: - Display
    saveDisplay(display) {
        const { root } = this

        this.#store.save(root.dataset.library, display.value, this.isOwner)
        root.dataset.libraryDisplay = this.#store.drawnValue(root.dataset.library, this.isOwner)
        this.singleList?.settle()
    }

    /**
     * Arranges the columns of the table.
     *
     * @param {LibraryDisplay} display
     */
    applyDisplay(display) {
        const apply = () => display.apply(this.root.querySelector('[data-library-table]'))

        if (this.singleList) {
            this.singleList.keepPosition(apply)
        } else {
            apply()
        }
    }

    #changeColumns(change) {
        const { display } = this

        change(display)
        this.applyDisplay(display)
        this.saveDisplay(display)
        this.#renderColumnOptions(display)
    }

    /**
     * Returns the distinct texts of every title in a column.
     *
     * @param {number} column
     * @returns {Promise<string[]>}
     */
    async columnTexts(column) {
        return this.singleList?.isLoaded ? this.singleList.texts(column) : this.component.columnTexts(column)
    }

    #renderColumnOptions(display) {
        const { root } = this

        this.#setChecked(root.querySelector('[data-library-poster]'), display.showsPoster)

        for (const option of root.querySelectorAll('[data-library-column-toggle]')) {
            const id = Number(option.dataset.libraryColumnToggle)

            option.hidden = display.showsPoster && display.rule(id).isBesidePoster
            this.#setChecked(option, !display.column(id).isHidden)
        }
    }

    #setChecked(option, isChecked) {
        option.setAttribute('aria-checked', String(isChecked))
        option.querySelector('[data-library-check]').classList.toggle('invisible', !isChecked)
    }

    // MARK: - Actions
    #onClick(event) {
        const { target } = event

        if (target.closest('[data-sidebar-action], [data-sidebar-pin-button]')) {
            setTimeout(() => {
                this.#renderPins()
                this.#renderVisibility()
            })
            return
        }

        const kind = target.closest('[data-library-kinds] [data-segment]')

        if (kind) {
            window.Livewire.navigate(kind.dataset.segment)
            return
        }

        const option = target.closest('[data-library-menu] [data-menu-item]')

        if (option) {
            this.#perform(option)
            return
        }

        const toggle = target.closest('[data-library-toggle]')

        if (toggle) {
            this.#toggleState(toggle)
            return
        }

        const stars = target.closest('[data-library-rate]')

        if (stars) {
            const rect = stars.getBoundingClientRect()

            this.#rate(stars, Math.ceil((event.clientX - rect.left) / rect.width * 10) / 2)
        }
    }

    #onKeydown(event) {
        const stars = event.target.closest?.('[data-library-rate]')
        const step = { ArrowRight: 0.5, ArrowUp: 0.5, ArrowLeft: -0.5, ArrowDown: -0.5 }[event.key]

        if (stars && step) {
            event.preventDefault()
            this.#rate(stars, Number(stars.getAttribute('aria-valuenow')) + step)
        }
    }

    #perform({ dataset }) {
        if (dataset.libraryLayout !== undefined || dataset.libraryTitles !== undefined) {
            const { display } = this

            display.layout = Number(dataset.libraryLayout ?? display.layout)
            display.titles = Number(dataset.libraryTitles ?? display.titles)
            this.#store.save(this.root.dataset.library, display.value, this.isOwner)
            this.#reloadStaleList()
        } else if (dataset.libraryViewMode !== undefined) {
            this.#changeViewMode(dataset.libraryViewMode)
        } else if (dataset.libraryPoster !== undefined) {
            this.#changeColumns((display) => {
                display.showsPoster = !display.showsPoster
            })
        } else if (dataset.libraryColumnToggle !== undefined) {
            this.#changeColumns((display) => {
                const column = display.column(Number(dataset.libraryColumnToggle))

                column.isHidden = !column.isHidden
            })
        } else if (dataset.libraryReset !== undefined) {
            this.#changeColumns((display) => display.reset())
        } else if (dataset.libraryShare !== undefined) {
            window.dispatchEvent(new CustomEvent('share', {
                detail: {
                    item: dataset.libraryShareItem,
                    library: dataset.libraryShareKind,
                    url: dataset.libraryShare,
                    title: dataset.libraryShareTitle,
                },
            }))
        }
    }

    // MARK: - States
    #toggleState(toggle) {
        const item = toggle.closest('[data-library-item]')
        const state = toggle.dataset.libraryToggle

        if (state === 'pin') {
            window.dispatchEvent(new CustomEvent('episode-pin-toggled', { detail: { target: item.querySelector('a[data-catalog-item]') } }))
            this.#renderPins()
        } else {
            this.setState(state, [item.dataset.libraryItem], toggle.getAttribute('aria-pressed') !== 'true')
        }
    }

    /**
     * Changes a state of titles.
     *
     * @param {string} state
     * @param {string[]} slugs
     * @param {boolean} isOn
     */
    async setState(state, slugs, isOn) {
        this.#renderState(slugs, state, isOn)

        try {
            await this.#send(this.#methods[state], slugs, isOn)
        } catch (error) {
            this.#renderState(slugs, state, !isOn)
            this.#recover(error)
        }
    }

    #renderState(slugs, state, isOn) {
        this.#updateCopy(slugs, { [state]: Number(isOn) })

        for (const item of this.#items(slugs)) {
            LibraryRow.renderState(item, state, isOn)
        }
    }

    #updateCopy(slugs, values) {
        if (this.#copy?.isLoaded) {
            this.#copy.update(slugs, values)
        }
    }

    #renderVisibility() {
        const field = this.isOwner ? 'hidden' : 'viewerHidden'

        for (const item of this.root?.querySelectorAll('[data-library-item]') ?? []) {
            const isHidden = LibraryRow.link(item).hasAttribute('data-catalog-hidden')
            const slug = item.dataset.libraryItem

            if (this.isOwner) {
                LibraryRow.renderState(item, 'hidden', isHidden)
            }

            if (this.#copy?.isLoaded && (this.#copy.value(slug, field) === 1) !== isHidden) {
                this.#copy.update([slug], { [field]: Number(isHidden) })
            }
        }
    }

    #renderPins(items = this.root?.querySelectorAll('[data-library-item]') ?? []) {
        for (const item of items) {
            const toggle = item.querySelector('[data-library-toggle="pin"]')

            if (!toggle) {
                continue
            }

            const state = { target: LibraryRow.link(item) }

            window.dispatchEvent(new CustomEvent('episode-pin-state', { detail: state }))
            LibraryRow.renderState(item, 'pin', state.isPinned === true)
            toggle.disabled = !state.isPinned && !state.isPinnable
        }
    }

    async #rate(stars, value) {
        const slug = stars.closest('[data-library-item]').dataset.libraryItem
        const previousRating = Number(stars.getAttribute('aria-valuenow'))
        const rating = Math.min(5, Math.max(0.5, value))

        this.#renderRating(slug, rating)

        try {
            if (!await this.component.rateTitle(slug, rating)) {
                this.#renderRating(slug, previousRating)
            }
        } catch (error) {
            console.error('Rating the title failed:', error)
            this.#renderRating(slug, previousRating)
        }
    }

    #renderRating(slug, rating) {
        this.#updateCopy([slug], { rating })

        for (const item of this.#items([slug])) {
            LibraryRow.renderRating(item, rating)
        }
    }

    #renderCountdowns(items = [document]) {
        for (const label of items.flatMap((item) => [...item.querySelectorAll('[data-library-countdown]')])) {
            label.textContent = `(${Date.broadcastString(Number(label.dataset.libraryCountdown) * 1000, Number(label.dataset.libraryDuration))})`
        }
    }
}
