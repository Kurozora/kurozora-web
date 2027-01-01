// sidebar.js

import localLibrary from '../db'
import LibraryOutbox from './library/LibraryOutbox'

export default class SidebarManager {
    #url = '/me/sidebar'
    #pinsURL = '/me/sidebar/pins'
    #storageKey = 'sidebar'
    #customizingKey = 'sidebarCustomizing'
    #cookieName = 'sidebar_account'
    #cookieLifetime = 34560000
    #syncInterval = 60 * 1000
    #retryInterval = 60 * 1000
    #maximumPinCount = 100
    #pressDelay = 500
    #pressTolerance = 10
    #planningStatus = 2
    #userKind = 6
    #libraryKind = 7
    #songKind = 8
    #episodeKind = 9
    #recapKind = 12
    #trackableKinds = [0, 1, 2, 14]
    #libraryKinds = { 0: 0, 1: 1, 2: 2, 14: 3 }
    #namedKinds = [3, 4, 5, 6]
    #copyableKinds = [0, 1, 2, 3, 4, 5, 6, 8, 14]
    #menuTargetSelector = '[data-sidebar-heading], [data-sidebar-pin], [data-catalog-item]'
    #catalogLinkSelector = 'a[data-catalog-item]'

    /**
     * The last opened menu with the element and item it belongs to.
     *
     * @type {?{menu: HTMLElement, target: HTMLElement, item: ?Object}}
     */
    #openMenu = null

    /**
     * The touch being held on a row.
     *
     * @type {?{timer: number, x: number, y: number}}
     */
    #press = null

    /**
     * Whether the click that ends a held touch is ignored.
     *
     * @type {boolean}
     */
    #ignoresClick = false

    /**
     * The pin being dragged.
     *
     * @type {?HTMLElement}
     */
    #draggedPin = null

    /**
     * The catalog item being dragged to the sidebar.
     *
     * @type {?{link: HTMLElement, item: Object, marker: ?HTMLElement, place: ?{identifier: ?string, isAfter: boolean}}}
     */
    #draggedItem = null

    /**
     * The number of changes made to the pins on this page.
     *
     * @type {number}
     */
    #changeCount = 0

    /**
     * Whether the pins are being uploaded.
     *
     * @type {boolean}
     */
    #isUploading = false

    /**
     * The last time an upload failed.
     *
     * @type {number}
     */
    #failedAt = 0

    constructor() {
        document.addEventListener('contextmenu', (event) => this.#onContextMenu(event))
        document.addEventListener('mousedown', (event) => this.#onMouseDown(event), true)
        document.addEventListener('click', (event) => this.#onClick(event), true)
        document.addEventListener('change', (event) => this.#onChange(event))
        document.addEventListener('keydown', (event) => this.#onKeydown(event))
        document.addEventListener('pointerdown', (event) => this.#onPointerDown(event), true)
        document.addEventListener('pointermove', (event) => this.#onPointerMove(event), { passive: true })
        document.addEventListener('pointerup', () => this.#endPress())
        document.addEventListener('pointercancel', () => this.#endPress())
        document.addEventListener('dragstart', (event) => this.#onDragStart(event))
        document.addEventListener('dragover', (event) => this.#onDragOver(event))
        document.addEventListener('drop', (event) => this.#onDrop(event))
        document.addEventListener('dragend', () => this.#onDragEnd())
        document.addEventListener('visibilitychange', () => this.#onVisibilityChange())
        document.addEventListener('livewire:navigated', () => this.#onNavigated())
        window.addEventListener('kurozora:library-synced', () => this.#sync({ isForced: true }))
        window.addEventListener('episode-pin-state', ({ detail }) => this.#describePin(detail))
        window.addEventListener('episode-pin-toggled', ({ detail }) => this.#togglePin(this.#item(detail.target)))
        window.addEventListener('episode-watched', ({ detail }) => this.#updateEpisode(detail))
        window.addEventListener('online', () => this.#sync())
        window.addEventListener('storage', (event) => this.#onStorage(event))
        window.addEventListener('kurozora:page-changed', () => this.render())
        window.addEventListener('kurozora:library-opened', () => this.render())
        window.addEventListener('local-library-changed', () => this.#updateFromLocalLibrary())
    }

    // MARK: - Rendering
    /**
     * Draws the saved sidebar.
     */
    render() {
        this.#dispatchRender()
        this.#renderPinButtons()
    }

    #dispatchRender(detail = {}) {
        this.#script?.dispatchEvent(new CustomEvent('sidebar-render', { detail }))
    }

    #renderPinButtons() {
        const pins = this.#pins

        for (const button of document.querySelectorAll('[data-sidebar-pin-button]')) {
            const isPinned = this.#isPinned(this.#identifier(JSON.parse(button.dataset.sidebarPinButton)))
            const label = isPinned ? button.dataset.sidebarUnpinLabel : button.dataset.sidebarPinLabel

            button.title = label
            button.setAttribute('aria-label', label)
            button.setAttribute('aria-pressed', String(isPinned))
            button.disabled = !isPinned && pins.length >= this.#maximumPinCount
            button.querySelector('[data-sidebar-pinned-icon]').hidden = !isPinned
            button.querySelector('[data-sidebar-unpinned-icon]').hidden = isPinned
        }
    }

    // MARK: - Storage
    get #script() {
        return document.querySelector('[data-sidebar-script]')
    }

    get #account() {
        return this.#script?.dataset.sidebarAccount ?? ''
    }

    get #storage() {
        try {
            return JSON.parse(localStorage.getItem(this.#storageKey)) ?? {}
        } catch {
            return {}
        }
    }

    get #accountStorage() {
        return this.#storage.accounts?.[this.#account] ?? {}
    }

    get #pins() {
        return this.#accountStorage.pins ?? []
    }

    get #isCustomizing() {
        return sessionStorage.getItem(this.#customizingKey) === 'true'
    }

    #save(changes) {
        try {
            localStorage.setItem(this.#storageKey, JSON.stringify({ ...this.#storage, ...changes }))
        } catch (error) {
            console.error('Saving the sidebar failed:', error)
        }
    }

    #saveAccount(account, changes) {
        const accounts = this.#storage.accounts ?? {}

        this.#save({ accounts: { ...accounts, [account]: { ...accounts[account], ...changes } } })
    }

    // MARK: - Pins
    #identifier(pin) {
        return `${pin.kind}.${pin.key}`
    }

    #isPinned(identifier) {
        return this.#pins.some((pin) => this.#identifier(pin) === identifier)
    }

    #togglePin(pin) {
        const identifier = this.#identifier(pin)

        this.#replacePins(this.#isPinned(identifier)
            ? this.#pins.filter((pinned) => this.#identifier(pinned) !== identifier)
            : [...this.#pins, { ...pin, status: this.#status(pin) }])
    }

    /**
     * Fills in whether an episode is pinned and can be pinned.
     */
    #describePin(state) {
        const item = this.#item(state.target)

        state.isPinned = item !== null && this.#isPinned(this.#identifier(item))
        state.isPinnable = item !== null && this.#pins.length < this.#maximumPinCount
    }

    #updateEpisode({ id, watched, count }) {
        if (!this.#pins.some((pin) => pin.episode?.id === id)) {
            return
        }

        this.#saveAccount(this.#account, {
            pins: this.#pins.map((pin) => pin.episode?.id === id
                ? { ...pin, episode: { ...pin.episode, count: count ?? Number(watched) } }
                : pin),
        })
    }

    #replacePins(pins) {
        this.#changeCount += 1
        this.#saveAccount(this.#account, { pins, isPending: this.#account !== '' })
        this.render()
        this.#uploadPins()
    }

    // MARK: - Syncing
    async #sync({ isForced = false } = {}) {
        const account = this.#account

        if (!account || !navigator.onLine || Date.now() - this.#failedAt < this.#retryInterval) {
            return
        }

        if (this.#accountStorage.isPending) {
            await this.#uploadPins()
        }

        if (!isForced && Date.now() - (this.#accountStorage.syncedAt ?? 0) < this.#syncInterval) {
            return
        }

        this.#saveAccount(account, { syncedAt: Date.now() })

        const changeCount = this.#changeCount
        const showsCounts = this.#storage.showsCounts === true
        const result = await this.#request(`${this.#url}?counts=${Number(showsCounts)}`)

        if (!result) {
            this.#failedAt = Date.now()
            return
        }

        if (result.counts) {
            this.#saveAccount(account, { counts: result.counts })
            this.#dispatchRender({ onlyCounts: true })
        }

        if (changeCount === this.#changeCount && !this.#storage.accounts?.[account]?.isPending) {
            this.#saveSyncedPins(account, result.pins)

            if (isForced) {
                this.render()
            }
        }

        this.#writeCookie(account)
    }

    #saveSyncedPins(account, pins) {
        if (pins !== null) {
            this.#saveAccount(account, { pins })
        } else if (this.#storage.accounts?.[account]?.pins?.length) {
            this.#saveAccount(account, { isPending: true })
            this.#uploadPins()
        }
    }

    async #uploadPins() {
        const account = this.#account

        if (this.#isUploading || !account || !navigator.onLine) {
            return
        }

        this.#isUploading = true

        while (this.#accountStorage.isPending && account === this.#account) {
            const changeCount = this.#changeCount
            const pins = this.#pins.map(({ kind, key, imageURL }) => ({
                kind,
                key,
                imageURL: kind === this.#songKind ? imageURL : undefined,
            }))
            const result = await this.#request(this.#pinsURL, { method: 'PUT', body: JSON.stringify({ pins }) })

            if (!result) {
                this.#failedAt = Date.now()
                break
            }

            if (changeCount === this.#changeCount) {
                this.#saveAccount(account, { isPending: false, pins: result.pins })
                this.render()
            }
        }

        this.#isUploading = false
    }

    async #request(url, options = {}) {
        try {
            const response = await fetch(url, {
                ...options,
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                },
            })

            if (!response.ok) {
                throw new Error(`The server answered with ${response.status}`)
            }

            return await response.json()
        } catch (error) {
            console.error('Syncing the sidebar failed:', error)
            return null
        }
    }

    #writeCookie(account) {
        document.cookie = `${this.#cookieName}=${encodeURIComponent(account)}; Path=/; Max-Age=${this.#cookieLifetime}; SameSite=Lax; Secure`
    }

    #onNavigated() {
        this.#openMenu = null
        this.render()
        this.#sync()
    }

    #onVisibilityChange() {
        if (!document.hidden) {
            this.#sync()
        }
    }

    #onStorage(event) {
        if (event.key === this.#storageKey) {
            this.render()
        }
    }

    // MARK: - Customizing
    #setCustomizing(isCustomizing) {
        if (isCustomizing) {
            sessionStorage.setItem(this.#customizingKey, 'true')
        } else {
            sessionStorage.removeItem(this.#customizingKey)
        }

        this.render()
    }

    #toggleCounts() {
        const showsCounts = this.#storage.showsCounts !== true

        this.#save({ showsCounts })
        this.render()

        if (showsCounts) {
            this.#sync({ isForced: true })
        }
    }

    #onChange(event) {
        const sections = event.target.closest('[data-sidebar-checkbox]')?.closest('[data-sidebar-sections]')

        if (!sections) {
            return
        }

        const hiddenRows = [...sections.querySelectorAll('[data-sidebar-row]')]
            .filter((row) => !row.querySelector('[data-sidebar-checkbox]').checked)
            .map((row) => row.dataset.sidebarRow)

        this.#save({ hiddenRows })
        this.render()
    }

    /**
     * Updates the counts and pins of a guest with the library kept in the browser.
     */
    #updateFromLocalLibrary() {
        if (!this.#account) {
            this.#saveAccount('', {
                counts: localLibrary.counts(),
                pins: this.#pins.map((pin) => ({ ...pin, status: this.#status(pin) })),
            })
            this.render()
        }
    }

    // MARK: - Menus
    /**
     * Returns the element whose menu opens at the pointer.
     */
    #menuTarget({ target, clientX, clientY }) {
        if (target.closest(`${this.#menuTargetSelector}, a, button, label, input, select, textarea`)) {
            return target.closest(this.#menuTargetSelector)
        }

        return document.elementsFromPoint(clientX, clientY)
            .find((element) => element.matches(this.#catalogLinkSelector) && element.offsetParent?.contains(target))
    }

    #onContextMenu(event) {
        const target = this.#menuTarget(event)

        if (!target) {
            this.#closeMenu()
            return
        }

        event.preventDefault()
        this.#endPress()

        const isKeyboard = event.button !== 2 && event.pointerType !== 'touch'

        this.#showMenu(target, isKeyboard ? null : { x: event.clientX, y: event.clientY })

        if (isKeyboard) {
            window.Alpine.nextTick(() => this.#focusFirstOption())
        }
    }

    #focusFirstOption() {
        if (this.#isMenuOpen) {
            [...this.#openMenu.menu.querySelectorAll('[data-menu-item]')]
                .find((option) => option.checkVisibility())
                ?.focus()
        }
    }

    /**
     * Opens the menu of an element at a point, or beside the element.
     */
    #showMenu(target, point = null) {
        const item = this.#item(target)

        if (item?.kind === this.#episodeKind) {
            this.#showEpisodeMenu(target, item, point)
            return
        }

        const menu = document.querySelector(`[data-sidebar-menu="${item ? 'item' : 'heading'}"]`)

        if (!menu) {
            return
        }

        if (item) {
            this.#prepareItemMenu(menu, item, target)
        } else {
            this.#prepareHeadingMenu(menu)
        }

        this.#openMenu = { menu, target, item }
        window.Alpine.$data(menu).openAt(target, point)
    }

    /**
     * Opens the menu of an episode in its lockup or for its pin.
     */
    #showEpisodeMenu(target, item, point) {
        const isPin = target.hasAttribute('data-sidebar-pin')

        window.dispatchEvent(new CustomEvent('episode-menu-requested', {
            detail: { trigger: target, point, host: isPin ? this.#makeEpisodeMenuHost(item) : null },
        }))
    }

    #makeEpisodeMenuHost(item) {
        const template = document.querySelector('template[data-episode-menu-host]')
        const host = template.content.firstElementChild.cloneNode(true)

        document.querySelector('[data-sidebar-episode-host]')?.remove()
        host.dataset.sidebarEpisodeHost = ''
        host.dataset.episode = JSON.stringify(item.episode)
        document.body.append(host)
        window.Alpine.initTree(host)

        return host
    }

    #prepareHeadingMenu(menu) {
        const isCustomizing = this.#isCustomizing
        const showsCounts = this.#storage.showsCounts === true
        const item = (action) => menu.querySelector(`[data-sidebar-action="${action}"]`)

        item('customize').hidden = isCustomizing
        item('toggle-counts').hidden = isCustomizing
        item('reset').hidden = !isCustomizing
        item('done').hidden = !isCustomizing
        this.#setChecked(item('toggle-counts'), showsCounts)
    }

    #prepareItemMenu(menu, item, target) {
        const conditions = this.#menuConditions(item, target)
        const currentStatus = this.#status(item)

        for (const element of menu.querySelectorAll('[data-sidebar-kind], [data-sidebar-when]')) {
            const { sidebarKind, sidebarWhen } = element.dataset

            element.hidden = (sidebarKind !== undefined && sidebarKind !== String(item.kind))
                || (sidebarWhen !== undefined && !conditions[sidebarWhen])
        }

        for (const element of menu.querySelectorAll('[data-sidebar-action="pin"]')) {
            element.disabled = this.#pins.length >= this.#maximumPinCount
        }

        for (const element of menu.querySelectorAll('[role="menuitemradio"]')) {
            this.#setChecked(element, Number(element.dataset.sidebarStatus) === currentStatus)
        }

        if (item.kind === this.#songKind) {
            window.dispatchEvent(new CustomEvent('music-menu-requested', {
                detail: { menu, url: this.#link(item), key: item.key, ...JSON.parse(target.dataset.catalogMusic) },
            }))
        }
    }

    /**
     * Returns which conditions of the menu's options an item meets.
     */
    #menuConditions(item, target) {
        const identifier = this.#identifier(item)
        const isPinned = this.#isPinned(identifier)
        const isTracked = this.#trackableKinds.includes(item.kind) && this.#status(item) !== null
        const isNamed = this.#namedKinds.includes(item.kind)
        const isCopyable = this.#copyableKinds.includes(item.kind)
        const { catalogMuted, catalogBlocked, catalogMusic } = target.dataset

        return {
            tracked: isTracked,
            untracked: !isTracked,
            visible: isTracked && !item.isHidden,
            concealed: isTracked && item.isHidden,
            pinned: isPinned,
            unpinned: !isPinned,
            own: item.kind === this.#userKind && item.key === this.#account,
            audible: catalogMuted === 'false',
            muted: catalogMuted === 'true',
            unblocked: catalogBlocked === 'false',
            blocked: catalogBlocked === 'true',
            copyable: isCopyable,
            titled: isCopyable && !isNamed,
            named: isNamed,
            shareable: ![this.#libraryKind, this.#recapKind].includes(item.kind),
            playable: catalogMusic !== undefined && JSON.parse(catalogMusic).amID !== null,
            elsewhere: item.url !== window.location.pathname,
        }
    }

    #setChecked(item, isChecked) {
        item.setAttribute('aria-checked', String(isChecked))
        item.querySelector('[data-sidebar-check]').classList.toggle('invisible', !isChecked)
    }

    get #isMenuOpen() {
        return this.#openMenu !== null && window.Alpine.$data(this.#openMenu.menu).open
    }

    #closeMenu() {
        if (this.#isMenuOpen) {
            window.Alpine.$data(this.#openMenu.menu).open = false
        }
    }

    #toggleMoreMenu(button) {
        if (this.#isMenuOpen && this.#openMenu.target === button) {
            this.#closeMenu()
        } else {
            this.#showMenu(button)
        }
    }

    #pin(target) {
        return this.#pins.find((pin) => this.#identifier(pin) === target.dataset.sidebarPin) ?? null
    }

    /**
     * Returns the item an element stands for.
     */
    #item(target) {
        if (target.hasAttribute('data-sidebar-pin')) {
            return this.#pin(target)
        }

        if (!target.hasAttribute('data-catalog-item')) {
            return null
        }

        const { catalogItem, catalogTitle, catalogImage, catalogUrl, catalogLibraryKind, catalogStatus, catalogHidden, catalogMusic, catalogArtwork } = target.dataset
        const separator = catalogItem.indexOf('.')
        const lockup = target.closest('[data-episode-lockup]') ?? target.parentElement
        const image = target.querySelector('img') ?? lockup?.querySelector('img')
        const episode = lockup?.querySelector('[data-episode]')?.dataset.episode

        return {
            kind: Number(catalogItem.slice(0, separator)),
            key: catalogItem.slice(separator + 1),
            title: catalogTitle,
            imageURL: this.#artworkURL(catalogImage ?? image?.currentSrc),
            url: catalogUrl ?? target.pathname + target.search,
            libraryKind: catalogLibraryKind && Number(catalogLibraryKind),
            status: catalogStatus === undefined ? null : Number(catalogStatus),
            isHidden: catalogHidden !== undefined,
            artwork: catalogArtwork && JSON.parse(catalogArtwork),
            music: catalogMusic && JSON.parse(catalogMusic),
            episode: episode && JSON.parse(episode),
        }
    }

    /**
     * Returns the address of an image that isn't a placeholder.
     */
    #artworkURL(url) {
        return /^https?:/.test(url) && !/\/images\/(placeholders|logos)\//.test(url) ? url : null
    }

    #librarySelect(identifier) {
        return document.querySelector(`[data-library-button="${CSS.escape(identifier)}"] select`)
    }

    #status(item) {
        if (!this.#account && this.#trackableKinds.includes(item.kind)) {
            return localLibrary.status(item.libraryKind ?? item.kind, item.key)
        }

        const select = this.#librarySelect(this.#identifier(item))

        if (!select) {
            return item.status
        }

        return select.value === '' || Number(select.value) < 0 ? null : Number(select.value)
    }

    #perform(element) {
        const pin = this.#openMenu?.item

        switch (element.dataset.sidebarAction) {
            case 'customize':
                this.#setCustomizing(true)
                break
            case 'toggle-counts':
                this.#toggleCounts()
                break
            case 'reset':
                this.#save({ hiddenRows: undefined })
                this.render()
                break
            case 'done':
                this.#setCustomizing(false)
                break
            case 'copy-title':
                navigator.clipboard?.writeText(pin.title)
                break
            case 'copy-link':
                navigator.clipboard?.writeText(this.#link(pin))
                break
            case 'share':
                window.dispatchEvent(new CustomEvent('share', {
                    detail: { item: this.#identifier(pin), url: this.#link(pin), title: pin.title },
                }))
                break
            case 'hide':
            case 'show':
                this.#updateVisibility(pin, element.dataset.sidebarAction === 'hide')
                break
            case 'open':
                window.Livewire.navigate(element.dataset.catalogDestination.replace('__key__', encodeURIComponent(pin.key)))
                break
            case 'mute':
                window.dispatchEvent(new CustomEvent('catalog-mute'))
                break
            case 'block':
                this.#presentModal('block-user')
                break
            case 'update-status':
                this.#updateStatus(pin, Number(element.dataset.sidebarStatus))
                break
            case 'pin':
            case 'unpin':
                this.#togglePin(pin)
                break
        }
    }

    #link(pin) {
        return new URL(pin.url, window.location.origin).href
    }

    #presentModal(id) {
        window.dispatchEvent(new CustomEvent('open-modal', { detail: { id } }))
    }

    #updateVisibility(pin, isHidden) {
        const identifier = this.#identifier(pin)

        if (this.#isPinned(identifier)) {
            this.#saveAccount(this.#account, {
                pins: this.#pins.map((pinned) => this.#identifier(pinned) === identifier ? { ...pinned, isHidden } : pinned),
            })
        }

        for (const element of this.#itemElements(identifier)) {
            element.toggleAttribute('data-catalog-hidden', isHidden)
        }

        this.#changeTitle(pin, LibraryOutbox.changes.hidden, isHidden)
    }

    /**
     * Changes a title in the own library.
     */
    #changeTitle(pin, change, value) {
        const kind = pin.libraryKind ?? this.#libraryKinds[pin.kind]

        window.librarySync.change(change, kind, [pin.key], value)
    }

    #itemElements(identifier) {
        return document.querySelectorAll(`[data-catalog-item="${CSS.escape(identifier)}"]`)
    }

    #updateStatus(pin, status) {
        if (!this.#account) {
            localLibrary.save(pin.libraryKind ?? pin.kind, pin.key, status)
            return
        }

        const identifier = this.#identifier(pin)
        const select = this.#librarySelect(identifier)

        this.#saveStatus(identifier, status)

        if (select) {
            select.value = status < 0 ? '-2' : String(status)
            select.dispatchEvent(new Event('change', { bubbles: true }))
        } else if (status < 0) {
            this.#changeTitle(pin, LibraryOutbox.changes.removal, null)
        } else {
            this.#changeTitle(pin, LibraryOutbox.changes.status, status)
        }
    }

    #saveStatus(identifier, status) {
        if (this.#isPinned(identifier)) {
            this.#saveAccount(this.#account, {
                pins: this.#pins.map((pinned) => this.#identifier(pinned) === identifier
                    ? { ...pinned, status: status < 0 ? null : status }
                    : pinned),
            })
            this.render()
        }

        for (const element of this.#itemElements(identifier)) {
            if (status < 0) {
                delete element.dataset.catalogStatus
            } else {
                element.dataset.catalogStatus = status
            }
        }
    }

    // MARK: - Pointer
    #onMouseDown(event) {
        if (this.#ignoresClick) {
            event.stopPropagation()
        } else if (event.target.closest(this.#catalogLinkSelector) && this.#hasVisibleSidebar) {
            // Livewire's own link handling cancels dragging.
            event.preventDefault = () => {}
        }
    }

    get #hasVisibleSidebar() {
        return [...document.querySelectorAll('[data-sidebar-sections]')].some((sections) => sections.checkVisibility())
    }

    #onClick(event) {
        if (this.#ignoresClick) {
            this.#ignoresClick = false
            event.preventDefault()
            event.stopPropagation()
            return
        }

        const item = event.target.closest('[data-sidebar-action]')

        if (item) {
            this.#perform(item)
            return
        }

        const moreButton = event.target.closest('[data-catalog-more]')

        if (moreButton) {
            this.#toggleMoreMenu(moreButton)
            return
        }

        const link = event.target.closest('[data-sidebar-pin]')

        if (link) {
            this.#open(link, event)
            return
        }

        if (event.target.closest('[data-sidebar-done]')) {
            this.#setCustomizing(false)
            return
        }

        const pinsToggle = event.target.closest('[data-sidebar-pins-toggle]')

        if (pinsToggle) {
            this.#toggleCollapsed(pinsToggle.closest('[data-sidebar-pins]').dataset.sidebarPins)
            return
        }

        const pinButton = event.target.closest('[data-sidebar-pin-button]')

        if (pinButton) {
            this.#togglePin(JSON.parse(pinButton.dataset.sidebarPinButton))
        }
    }

    #toggleCollapsed(group) {
        const collapsedPins = this.#storage.collapsedPins ?? []

        this.#save({
            collapsedPins: collapsedPins.includes(group)
                ? collapsedPins.filter((name) => name !== group)
                : [...collapsedPins, group],
        })
        this.render()
    }

    // Livewire's own link handling cancels dragging.
    #open(link, event) {
        if (event.altKey || event.ctrlKey || event.metaKey || event.shiftKey) {
            return
        }

        event.preventDefault()
        window.Livewire.navigate(link.href)
    }

    #onKeydown(event) {
        if (event.key === 'Escape' && this.#isMenuOpen) {
            const { menu, target } = this.#openMenu

            if (menu.contains(document.activeElement)) {
                target.focus()
            }

            this.#closeMenu()
        }
    }

    #onPointerDown(event) {
        this.#ignoresClick = false

        const target = this.#menuTarget(event)

        // iPhone and iPad have no context menu event.
        if (!target || event.pointerType !== 'touch') {
            return
        }

        const { clientX: x, clientY: y } = event

        this.#press = {
            x,
            y,
            timer: setTimeout(() => {
                this.#ignoresClick = true
                this.#showMenu(target, { x, y })
            }, this.#pressDelay),
        }
    }

    #onPointerMove(event) {
        if (this.#press && Math.hypot(event.clientX - this.#press.x, event.clientY - this.#press.y) > this.#pressTolerance) {
            this.#endPress()
        }
    }

    #endPress() {
        clearTimeout(this.#press?.timer)
        this.#press = null
    }

    // MARK: - Dragging
    #onDragStart(event) {
        const link = event.target.closest?.(this.#catalogLinkSelector)

        if (link) {
            this.#startDraggingItem(link, event)
            return
        }

        const pin = event.target.closest?.('[data-sidebar-pin]')

        if (!pin) {
            return
        }

        this.#draggedPin = pin
        this.#endPress()
        this.#closeMenu()
        event.dataTransfer.effectAllowed = 'move'
    }

    #startDraggingItem(link, event) {
        const image = link.querySelector('img') ?? link.parentElement.querySelector('img')

        this.#draggedItem = { link, item: this.#item(link), marker: null, place: null }
        this.#endPress()
        this.#closeMenu()
        event.dataTransfer.effectAllowed = 'all'

        if (image) {
            event.dataTransfer.setDragImage(image, image.clientWidth / 2, image.clientHeight / 2)
        }
    }

    /**
     * Marks where the dragged item lands in the sidebar.
     */
    #markDropPlace(event) {
        const sections = event.target.closest?.('[data-sidebar-sections]')
        const { item } = this.#draggedItem

        this.#clearDropPlace()

        const libraryRow = this.#libraryDropRow(event.target, sections)

        if (libraryRow) {
            event.preventDefault()
            event.dataTransfer.dropEffect = 'copy'
            libraryRow.style.boxShadow = 'inset 0 0 0 2px var(--tint-color)'
            this.#draggedItem.marker = libraryRow
            this.#draggedItem.place = { isLibrary: true }
            return
        }

        if (!sections || (this.#pins.length >= this.#maximumPinCount && !this.#isPinned(this.#identifier(item)))) {
            return
        }

        const group = sections.querySelector(`[data-sidebar-pins="${this.#status(item) === null ? 'pages' : 'library'}"]`)
        const list = group.querySelector('[data-sidebar-pins-list]')
        const hoveredPin = [...list.children].find((pin) => pin.contains(event.target)) ?? null
        const pin = hoveredPin ?? (list.hidden ? null : list.lastElementChild)
        const marker = pin ?? (group.hidden ? this.#rowBefore(group) : group.querySelector('[data-sidebar-pins-toggle]'))

        if (!marker.checkVisibility()) {
            return
        }

        const rect = marker.getBoundingClientRect()
        const isAfter = !hoveredPin || event.clientY > rect.top + rect.height / 2

        event.preventDefault()
        event.dataTransfer.dropEffect = 'copy'
        marker.style.boxShadow = `inset 0 ${isAfter ? -2 : 2}px 0 var(--tint-color)`
        this.#draggedItem.marker = marker
        this.#draggedItem.place = { identifier: pin?.dataset.sidebarPin ?? null, isAfter }
    }

    #rowBefore(group) {
        const previous = group.previousElementSibling

        return previous.matches('section') ? previous.lastElementChild : previous
    }

    /**
     * Returns the row that adds the dragged title to the library.
     */
    #libraryDropRow(target, sections) {
        const { item } = this.#draggedItem
        const kindSelector = `[data-sidebar-library="${item.kind}"]`

        if (!sections?.querySelector(kindSelector) || this.#status(item) !== null) {
            return null
        }

        return target.closest(`[data-sidebar-heading], ${kindSelector}`)
    }

    #clearDropPlace() {
        this.#draggedItem.marker?.style.removeProperty('box-shadow')
        this.#draggedItem.marker = null
        this.#draggedItem.place = null
    }

    #dropItem() {
        const { item, place } = this.#draggedItem
        const identifier = this.#identifier(item)

        if (place?.isLibrary) {
            this.#updateStatus(item, this.#planningStatus)
            return
        }

        if (!place || place.identifier === identifier) {
            return
        }

        const pinnedItem = this.#pins.find((pin) => this.#identifier(pin) === identifier)
        const pins = this.#pins.filter((pin) => pin !== pinnedItem && this.#identifier(pin) !== identifier)
        const index = pins.findIndex((pin) => this.#identifier(pin) === place.identifier)

        pins.splice(index < 0 ? pins.length : index + Number(place.isAfter), 0, pinnedItem ?? { ...item, status: this.#status(item) })
        this.#replacePins(pins)
    }

    /**
     * Ends the drag of a catalog item.
     */
    #finishDraggingItem() {
        const { link } = this.#draggedItem

        this.#clearDropPlace()
        this.#draggedItem = null
        // Livewire still waits for the mouse to be released on the old element.
        link.replaceWith(link.cloneNode(true))
    }

    #onDragOver(event) {
        if (this.#draggedItem) {
            this.#markDropPlace(event)
            return
        }

        const list = this.#draggedPin?.parentElement

        if (!list || event.target.closest?.('[data-sidebar-pins-list]') !== list) {
            return
        }

        event.preventDefault()

        const pin = event.target.closest('[data-sidebar-pin]')

        if (!pin || pin === this.#draggedPin) {
            return
        }

        const rect = pin.getBoundingClientRect()

        if (event.clientY > rect.top + rect.height / 2) {
            pin.after(this.#draggedPin)
        } else {
            pin.before(this.#draggedPin)
        }
    }

    #onDrop(event) {
        if (this.#draggedItem) {
            event.preventDefault()
            this.#dropItem()
        } else if (this.#draggedPin) {
            event.preventDefault()
        }
    }

    #onDragEnd() {
        if (this.#draggedItem) {
            this.#finishDraggingItem()
            return
        }

        const list = this.#draggedPin?.parentElement

        this.#draggedPin = null

        if (!list) {
            return
        }

        const pins = this.#pins
        const identifiers = [...list.children].map((element) => element.dataset.sidebarPin)
        const movedPins = identifiers
            .map((identifier) => pins.find((pin) => this.#identifier(pin) === identifier))
            .filter((pin) => pin !== undefined)
            .values()
        const sortedPins = pins.map((pin) => identifiers.includes(this.#identifier(pin)) ? movedPins.next().value : pin)

        if (JSON.stringify(sortedPins) !== JSON.stringify(pins)) {
            this.#replacePins(sortedPins)
        }
    }
}
