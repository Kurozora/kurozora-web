import LibraryDisplay from './LibraryDisplay'
import LibraryDisplayStore from './LibraryDisplayStore'
import LibraryDragging from './LibraryDragging'
import LibrarySelection from './LibrarySelection'
import LibraryTable from './LibraryTable'

export default class LibraryManager {
    #store
    #selection
    #observer = new MutationObserver((mutations) => this.#onItemsChanged(mutations))
    #methods = { favorite: 'setFavorited', reminder: 'setReminded', hidden: 'setHidden' }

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
        window.Livewire?.on('library-updated', () => this.#removeMovedItems())
        setInterval(() => this.#renderCountdowns(), 1000)

        this.#connect()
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
        this.#observer.disconnect()

        if (!this.root) {
            return
        }

        const items = this.root.querySelector('[data-library-items]')

        if (items) {
            this.#observer.observe(items, { childList: true })
        }

        this.#selection.render()
        this.#renderPins()
        this.#renderCountdowns()
    }

    /**
     * Reloads the list when it's drawn in another display than the stored one.
     */
    #reloadStaleList() {
        const { root } = this

        if (root?.hasAttribute('data-library-display') && root.dataset.libraryDisplay !== this.#store.drawnValue(root.dataset.library, this.isOwner)) {
            this.#reload()
        }
    }

    #reload() {
        const { root } = this

        root.dataset.libraryDisplay = this.#store.drawnValue(root.dataset.library, this.isOwner)
        this.paginationManager.load(root, root.dataset.paginatedUrl ?? window.location.href)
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
        try {
            const typeSummary = await this.component.moveTitles(slugs, status)

            if (String(status) !== this.status) {
                this.removeItems(slugs, typeSummary)
            }
        } catch (error) {
            console.error('Updating the library failed:', error)
        }
    }

    /**
     * Takes titles that left the list off the page.
     *
     * @param {string[]} slugs
     * @param {string} typeSummary
     */
    removeItems(slugs, typeSummary) {
        for (const item of this.#items(slugs)) {
            item.remove()
        }

        this.root.querySelector('[data-library-types]').textContent = typeSummary
        this.#renderTotal(Math.max(0, Number(this.root.querySelector('[data-library-total]').dataset.libraryTotal) - slugs.length))

        if (!this.root.querySelector('[data-library-item]')) {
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
        if (!this.root || !this.isOwner) {
            return
        }

        const slugs = [...this.root.querySelectorAll('[data-library-item]')]
            .filter((item) => item.querySelector('a[data-catalog-item]')?.dataset.catalogStatus !== this.status)
            .map((item) => item.dataset.libraryItem)

        if (slugs.length > 0) {
            this.removeItems(slugs, await this.component.forgetTitles(slugs.length))
        }
    }

    // MARK: - Display
    saveDisplay(display) {
        const { root } = this

        this.#store.save(root.dataset.library, display.value, this.isOwner)
        root.dataset.libraryDisplay = this.#store.drawnValue(root.dataset.library, this.isOwner)
    }

    #changeColumns(change) {
        const { display } = this

        change(display)
        this.saveDisplay(display)
        display.apply(this.root.querySelector('[data-library-table]'))
        this.#renderColumnOptions(display)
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
        const items = this.#items(slugs)

        this.#renderState(items, state, isOn)

        try {
            await this.component[this.#methods[state]](slugs, isOn)
        } catch (error) {
            console.error('Updating the library failed:', error)
            this.#renderState(items, state, !isOn)
        }
    }

    #renderState(items, state, isOn) {
        for (const item of items) {
            if (state === 'hidden') {
                item.querySelector('a[data-catalog-item]').toggleAttribute('data-catalog-hidden', isOn)
            }

            for (const toggle of item.querySelectorAll(`[data-library-toggle="${state}"]`)) {
                toggle.setAttribute('aria-pressed', String(isOn))
                toggle.querySelector('[data-library-on]').hidden = !isOn
                toggle.querySelector('[data-library-off]').hidden = isOn
            }
        }
    }

    #renderVisibility() {
        for (const item of this.root?.querySelectorAll('[data-library-row]') ?? []) {
            this.#renderState([item], 'hidden', item.querySelector('a[data-catalog-item]').hasAttribute('data-catalog-hidden'))
        }
    }

    #renderPins() {
        for (const toggle of this.root?.querySelectorAll('[data-library-toggle="pin"]') ?? []) {
            const item = toggle.closest('[data-library-item]')
            const state = { target: item.querySelector('a[data-catalog-item]') }

            window.dispatchEvent(new CustomEvent('episode-pin-state', { detail: state }))
            this.#renderState([item], 'pin', state.isPinned === true)
            toggle.disabled = !state.isPinned && !state.isPinnable
        }
    }

    async #rate(stars, value) {
        const item = stars.closest('[data-library-item]')
        const previousRating = Number(stars.getAttribute('aria-valuenow'))
        const rating = Math.min(5, Math.max(0.5, value))

        this.#renderRating(item, rating)

        try {
            if (!await this.component.rateTitle(item.dataset.libraryItem, rating)) {
                this.#renderRating(item, previousRating)
            }
        } catch (error) {
            console.error('Rating the title failed:', error)
            this.#renderRating(item, previousRating)
        }
    }

    #renderRating(item, rating) {
        for (const stars of item.querySelectorAll('[data-library-stars]')) {
            stars.setAttribute('aria-valuenow', rating)
            stars.querySelector('[data-library-stars-fill]').style.width = `${rating * 20}%`
        }
    }

    #renderCountdowns() {
        for (const label of document.querySelectorAll('[data-library-countdown]')) {
            label.textContent = `(${Date.broadcastString(Number(label.dataset.libraryCountdown) * 1000, Number(label.dataset.libraryDuration))})`
        }
    }
}
