import GuestLibraryCopy from './GuestLibraryCopy'
import LibraryCopy from './LibraryCopy'
import LibraryDisplay from './LibraryDisplay'
import LibraryDisplayStore from './LibraryDisplayStore'
import LibraryDragging from './LibraryDragging'
import LibraryOfflineStore from './LibraryOfflineStore'
import LibraryOutbox from './LibraryOutbox'
import LibraryPages from './LibraryPages'
import LibraryPositions from './LibraryPositions'
import LibraryRow from './LibraryRow'
import LibrarySearch from './LibrarySearch'
import LibrarySelection from './LibrarySelection'
import LibraryStatusBar from './LibraryStatusBar'
import LibraryTable from './LibraryTable'

export default class LibraryManager {
    #store
    #selection
    #table
    #singleListMode = '1'

    /**
     * The lists of the open library.
     *
     * @type {?LibraryPages}
     */
    pages = null

    /**
     * The bar with the statuses.
     *
     * @type {LibraryStatusBar}
     */
    statusBar = new LibraryStatusBar(this)

    /**
     * The search of the titles the browser keeps.
     *
     * @type {LibrarySearch}
     */
    search

    /**
     * Whether the browser searches the open library.
     *
     * @type {boolean}
     */
    searchesCopy = false

    constructor(settings, paginationManager) {
        this.paginationManager = paginationManager
        this.search = new LibrarySearch(this, settings)
        this.#store = new LibraryDisplayStore(settings, () => this.#renderDisplays())
        this.#selection = new LibrarySelection(this)
        this.#table = new LibraryTable(this)
        new LibraryDragging(this, this.#selection)

        document.addEventListener('click', (event) => this.#onClick(event))
        document.addEventListener('keydown', (event) => this.#onKeydown(event))
        document.addEventListener('livewire:navigating', () => this.pages?.finish())
        document.addEventListener('livewire:navigated', () => {
            this.#connect()
            this.#applyViewMode()
        })
        document.addEventListener('kurozora:searching', (event) => this.#onSearching(event))
        window.addEventListener('kurozora:page-changed', () => this.#connect(true))
        window.addEventListener('online', () => window.librarySync.account === '' && this.#onServerReached())
        window.addEventListener('kurozora:library-server-reached', () => this.#onServerReached())
        window.addEventListener('local-library-changed', () => this.isGuest && this.pages?.refresh())
        window.addEventListener('storage', () => this.#renderPins())
        window.addEventListener('resize', () => this.pages?.draw())
        document.addEventListener('scroll', () => this.pages?.draw(), { passive: true })
        document.addEventListener('visibilitychange', () => document.hidden || this.pages?.refresh())
        window.addEventListener('kurozora:library-changed', ({ detail }) => this.#onLibraryChanged(detail))
        window.addEventListener('kurozora:library-sync-progressed', () => this.isOwner && this.#renderTotal())
        setInterval(() => this.#renderCountdowns(), 1000)

        this.#connect()
        new LibraryPositions(this)
        this.#applyViewMode()
    }

    // MARK: - List
    get root() {
        return document.querySelector('[data-library]')
    }

    get isOwner() {
        return this.root?.hasAttribute('data-is-owner') ?? false
    }

    /**
     * Whether the library is the one the browser keeps.
     *
     * @returns {boolean}
     */
    get isGuest() {
        const { root } = this

        return root !== null && !root.hasAttribute('data-library-titles-url')
    }

    get kind() {
        return Number(this.root.dataset.library.split('.')[0])
    }

    /**
     * The open list.
     *
     * @returns {?LibraryList}
     */
    get list() {
        return this.pages?.open ?? null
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
        return new LibraryDisplay(this.#store.value(this.#displayKey(this.list), this.isOwner), this.pages.rules)
    }

    #displayKey({ status }) {
        return status === null ? this.root.dataset.library : `${this.kind}.${status}`
    }

    /**
     * Returns the display a list is drawn in.
     *
     * @param {LibraryList} list
     * @returns {string}
     */
    displayValue(list) {
        return this.isGuest ? list.element.dataset.libraryDisplay : this.#store.drawnValue(this.#displayKey(list), this.isOwner)
    }

    #connect(isSamePage = false) {
        const { root } = this
        const element = root?.querySelector('[data-library-pages]') ?? null

        if (element !== (this.pages?.element ?? null)) {
            this.#connectPages(element, isSamePage)
        }

        if (!root) {
            return
        }

        this.statusBar.connect()
        this.titlesChanged()
        this.#selection.render()
        this.#renderMenu()
        this.#renderPins()
        this.#renderCountdowns()
    }

    #connectPages(element, isSamePage) {
        const { pages } = this

        this.searchesCopy = element?.hasAttribute('data-is-stored') ?? false

        if (this.searchesCopy) {
            this.search.prepare()
            element.removeAttribute('data-is-stored')
        }

        if (isSamePage && element && this.#continues(pages, element)) {
            pages.adopt(element)
        } else {
            pages?.disconnect()
            this.pages = null

            if (element) {
                this.#openPages(element)
            }
        }

        if (this.searchesCopy) {
            this.#renderStoredPage()
        }
    }

    #openPages(element) {
        const address = this.root.dataset.libraryTitlesUrl ?? String(this.kind)

        this.pages = new LibraryPages(this, element, this.#copyAt(address), address)
        this.pages.start()
    }

    /**
     * Shows what the address of a stored page asks for around the lists.
     */
    #renderStoredPage() {
        if (!this.pages.isSingleList) {
            this.#renderStatus()
        }

        this.search.render()
        window.dispatchEvent(new CustomEvent('kurozora:library-opened'))
    }

    /**
     * Whether a new page shows the library that is already drawn.
     *
     * @param {?LibraryPages} pages
     * @param {HTMLElement} element
     * @returns {boolean}
     */
    #continues(pages, element) {
        const isSingleList = element.querySelector('[data-library-page=""]') !== null

        return pages !== null && pages.copy.isLoaded && pages.isSingleList === isSingleList
            && pages.address === (this.root.dataset.libraryTitlesUrl ?? String(this.kind))
    }

    #copyAt(address) {
        if (this.isOwner) {
            return window.librarySync.copy(this.kind)
        }

        if (!this.isGuest) {
            return LibraryCopy.at(address)
        }

        const copy = GuestLibraryCopy.at(address)

        copy.fetchTitles = (slugs) => this.component.guestTitles(slugs)

        return copy
    }

    get #viewModeKey() {
        return `${this.kind}.view`
    }

    /**
     * Reloads the page when it was drawn in another view mode than the chosen one.
     */
    #applyViewMode() {
        if (!this.pages || this.isGuest) {
            return
        }

        if (this.pages.isSingleList !== (this.#store.value(this.#viewModeKey, true) === this.#singleListMode)) {
            this.paginationManager.load(this.root, this.url.href, { headers: this.#viewModeHeaders })
        }
    }

    /**
     * The headers that ask for the page in the chosen view mode.
     *
     * @returns {Object}
     */
    get #viewModeHeaders() {
        return { [LibraryOfflineStore.viewModeHeader]: this.#store.value(this.#viewModeKey, true) || '0' }
    }

    #changeViewMode(viewMode) {
        const { url } = this

        for (const name of [...url.searchParams.keys()]) {
            if (['page', 'perPage', 'status'].includes(name) || name.startsWith('order[')) {
                url.searchParams.delete(name)
            }
        }

        this.#store.save(this.#viewModeKey, viewMode === this.#singleListMode ? viewMode : '', true)
        this.paginationManager.load(this.root, url.href, { history: 'replace', headers: this.#viewModeHeaders })
    }

    /**
     * The address of the open page.
     *
     * @returns {URL}
     */
    get url() {
        return new URL(this.root.dataset.paginatedUrl ?? window.location.href)
    }

    set url(url) {
        const { root } = this

        root.dataset.paginatedUrl = url.href
        window.history.replaceState({ ...window.history.state, paginated: root.dataset.paginated }, '', url.href)
    }

    // MARK: - Offline
    /**
     * Searches in the browser when the server can't be reached.
     *
     * @param {CustomEvent} event
     */
    #onSearching(event) {
        if (navigator.onLine || !this.root?.contains(event.target) || !this.pages?.isReady) {
            return
        }

        event.preventDefault()
        window.dispatchEvent(new CustomEvent('kurozora:page-changing'))
        this.searchesCopy = true
        this.url = new URL(event.detail.url)
        this.search.apply()
        window.dispatchEvent(new CustomEvent('kurozora:page-changed'))
    }

    /**
     * Lets the server draw a page that the browser drew without it.
     */
    #onServerReached() {
        if (this.root && this.searchesCopy) {
            this.paginationManager.load(this.root, this.url.href, { headers: this.#viewModeHeaders })
        }
    }

    // MARK: - Status

    /**
     * Updates everything around the lists once another status opened.
     */
    pageOpened() {
        const { url } = this

        url.searchParams.set('status', this.#renderStatus())
        url.searchParams.delete('page')
        url.searchParams.delete('perPage')
        this.url = url

        this.statusBar.connect()
        this.#renderOrder()
        this.#renderMenu()
        this.titlesChanged()
        window.dispatchEvent(new CustomEvent('kurozora:library-opened'))
        this.pages.refresh()
    }

    /**
     * Shows the open status on the page and returns its name in addresses.
     *
     * @returns {string}
     */
    #renderStatus() {
        const { root, list } = this
        const { value } = root.querySelector(`[data-library-status="${list.status}"]`)

        root.dataset.library = this.#displayKey(list)
        root.querySelector('form[data-search-bar]').elements.status.value = value
        this.#renderLinks(value)

        return value
    }

    /**
     * Points the links to other libraries and to a random title at the open status.
     *
     * @param {string} value
     */
    #renderLinks(value) {
        const { root, list } = this
        const kinds = root.querySelector('[data-library-kinds]')
        const addresses = JSON.parse(kinds.dataset.libraryKinds)[list.status] ?? []
        const random = root.querySelector('[data-library-random]')

        for (const [index, segment] of kinds.querySelectorAll('[data-segment]').entries()) {
            segment.dataset.segment = addresses[index]
        }

        if (random) {
            const url = new URL(random.href)

            url.searchParams.set('status', value)
            random.href = url.href
        }
    }

    /**
     * Shows the order of the open status in the menu.
     */
    #renderOrder() {
        const { root, list } = this
        const template = root.querySelector(`template[data-library-order-menu="${list.status}"]`)

        if (template) {
            root.querySelector('[data-search-order]').replaceChildren(template.content.cloneNode(true))
        }

        if (this.searchesCopy) {
            this.search.renderOrder()
        }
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
        const { pages, list } = this

        this.#table.renderPinnedHeader()

        if (pages.copy.isLoaded) {
            this.root.querySelector('[data-library-total]').dataset.libraryTotal = pages.copy.count(list.status)
            this.#renderTotal()
            this.#selection.keepListed()
        }
    }

    /**
     * Shows the number of titles on the page or in a running sync.
     */
    #renderTotal() {
        const label = this.root.querySelector('[data-library-total]')
        const { libraryTotal, oneLabel, manyLabel, oneSyncLabel, manySyncLabel } = label.dataset
        const { isSyncing, count: syncedCount } = window.librarySync.progress
        const showsSync = this.isOwner && isSyncing && syncedCount > 0
        const count = showsSync ? syncedCount : Number(libraryTotal)
        const [one, many] = showsSync ? [oneSyncLabel, manySyncLabel] : [oneLabel, manyLabel]

        label.textContent = (count === 1 ? one : many).replace('__count__', count.toLocaleString())
    }

    #items(slugs) {
        const wanted = new Set(slugs)

        return [...this.root.querySelectorAll('[data-library-item]')].filter((item) => wanted.has(item.dataset.libraryItem))
    }

    // MARK: - Changes
    #change(name, slugs, value) {
        window.librarySync.change(LibraryOutbox.changes[name], this.kind, slugs, value)
    }

    /**
     * Shows what changed in a library.
     *
     * @param {Object} change
     */
    #onLibraryChanged({ kind, changed, operation }) {
        const { pages, isOwner } = this

        if (!pages || this.isGuest || kind !== this.kind) {
            return
        }

        if (operation !== null) {
            this.#renderChange(operation)
        }

        if (isOwner) {
            pages.update(operation === null ? changed : new Set())
        }
    }

    /**
     * Shows an own change in the rows.
     *
     * @param {Object} operation
     */
    #renderChange({ change, slugs, value }) {
        const { pages, isOwner } = this
        const { changes } = LibraryOutbox
        const name = Object.keys(changes).find((key) => changes[key] === change)
        const viewerFields = { status: 'viewerStatus', removal: 'viewerStatus', hidden: 'viewerHidden' }

        if (!isOwner && !viewerFields[name]) {
            return
        }

        if (!isOwner && pages.copy.isLoaded) {
            pages.copy.update(slugs, { [viewerFields[name]]: name === 'hidden' ? Number(value) : value })
        }

        for (const item of this.#items(slugs)) {
            if (name === 'status' || name === 'removal') {
                LibraryRow.renderStatus(item, value)
            } else if (name === 'rating') {
                LibraryRow.renderRating(item, value)
            } else {
                LibraryRow.renderState(item, name, value)
            }
        }
    }

    /**
     * Moves titles to a library status.
     *
     * @param {string[]} slugs
     * @param {number} status
     */
    moveTitles(slugs, status) {
        this.#change('status', this.titlesToMove(slugs, status), status)
    }

    /**
     * Returns the titles that aren't in a library status yet.
     *
     * @param {string[]} slugs
     * @param {number} status
     * @returns {string[]}
     */
    titlesToMove(slugs, status) {
        return slugs.filter((slug) => (this.pages.copy.value(slug, 'status') ?? this.list.status) !== status)
    }

    /**
     * Removes titles from the library.
     *
     * @param {string[]} slugs
     */
    removeTitles(slugs) {
        this.#change('removal', slugs)
    }

    // MARK: - Display
    saveDisplay(display) {
        const { list } = this

        this.#store.save(this.#displayKey(list), display.value, this.isOwner)
        list.element.dataset.libraryDisplay = this.displayValue(list)
        list.settle()
    }

    /**
     * Arranges the columns of the table.
     *
     * @param {LibraryDisplay} display
     */
    applyDisplay(display) {
        const { list } = this

        list.keepPosition(() => display.apply(list.items))
    }

    #changeColumns(change) {
        const { display } = this

        change(display)
        this.applyDisplay(display)
        this.saveDisplay(display)
        this.#renderColumnOptions(display)
    }

    #renderDisplays() {
        if (this.pages && !this.isGuest) {
            this.pages.renderDisplays()
            this.#renderMenu()
        }
    }

    /**
     * Returns the distinct texts of every title in a column.
     *
     * @param {number} column
     * @returns {Promise<string[]>}
     */
    async columnTexts(column) {
        const { pages, list } = this

        await pages.loading

        return list.texts(column)
    }

    /**
     * Shows the display of the open list in the menu.
     */
    #renderMenu() {
        const menu = this.root.querySelector('[data-library-menu]')

        if (!menu) {
            return
        }

        const { display } = this

        for (const option of menu.querySelectorAll('[data-library-layout]')) {
            this.#setChecked(option, Number(option.dataset.libraryLayout) === display.layout)
        }

        for (const option of menu.querySelectorAll('[data-library-titles]')) {
            this.#setChecked(option, Number(option.dataset.libraryTitles) === display.titles)
        }

        for (const options of menu.querySelectorAll('[data-library-options]')) {
            options.hidden = !options.dataset.libraryOptions.split(' ').includes(String(display.layout))
        }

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
            setTimeout(() => this.#renderPins())
            return
        }

        const status = target.closest('[data-library-status]')

        if (status && !this.pages.isSingleList) {
            this.pages.show(Number(status.dataset.libraryStatus))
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
            this.#store.save(this.#displayKey(this.list), display.value, this.isOwner)
            this.#renderDisplays()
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
    setState(state, slugs, isOn) {
        this.#change(state, slugs, isOn)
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

    #rate(stars, value) {
        this.#change('rating', [stars.closest('[data-library-item]').dataset.libraryItem], Math.min(5, Math.max(0.5, value)))
    }

    #renderCountdowns(items = [document]) {
        for (const label of items.flatMap((item) => [...item.querySelectorAll('[data-library-countdown]')])) {
            label.textContent = `(${Date.broadcastString(Number(label.dataset.libraryCountdown) * 1000, Number(label.dataset.libraryDuration))})`
        }
    }
}
