// title-editor.js

export default class TitleEditor {
    /**
     * The edit form's root element.
     *
     * @type {?HTMLElement}
     */
    #root = null

    /**
     * The key of the section marked in the sidebar.
     *
     * @type {?string}
     */
    #sectionKey = null

    /**
     * The key of the section a click or a link scrolled to, kept marked until the person scrolls.
     *
     * @type {?string}
     */
    #heldSectionKey = null

    /**
     * Whether the held section's scroll animates.
     *
     * @type {boolean}
     */
    #isHeldScrollAnimated = false

    /**
     * Whether a scroll check waits for the next frame.
     *
     * @type {boolean}
     */
    #isCheckQueued = false

    /**
     * The observer that keeps the held section in place while sections finish loading.
     *
     * @type {ResizeObserver}
     */
    #resizeObserver = new ResizeObserver(() => this.#onResize())

    /**
     * Wires up the form after every navigation.
     */
    constructor() {
        document.addEventListener('click', (event) => this.#onClick(event))
        document.addEventListener('input', (event) => this.#onInput(event))
        document.addEventListener('livewire:navigated', () => this.#mount())
        window.addEventListener('scroll', () => this.#queueCheck(), { passive: true })
        window.addEventListener('resize', () => this.#queueCheck(), { passive: true })

        for (const type of ['wheel', 'touchmove', 'keydown', 'pointerdown']) {
            window.addEventListener(type, () => this.#heldSectionKey = null, { passive: true })
        }
    }

    /**
     * Finds the form on the page and shows the section its address names.
     */
    #mount() {
        const firstRow = document.querySelector('[data-edit-section]')

        this.#resizeObserver.disconnect()
        this.#root = firstRow?.closest('[wire\\:id]') ?? null
        this.#sectionKey = null
        this.#heldSectionKey = null

        if (!this.#root) {
            return
        }

        this.#resizeObserver.observe(this.#root)

        const markedRow = this.#root.querySelector('[data-edit-section][data-selected]')
        this.#sectionKey = markedRow?.dataset.editSection ?? null
        this.#component()?.$watch('section', (sectionKey) => this.#onSectionChange(sectionKey))

        requestAnimationFrame(() => {
            if (this.#sectionKey !== null && this.#sectionKey !== firstRow.dataset.editSection && window.scrollY === 0) {
                this.#showSection(this.#sectionKey, false)
                return
            }

            this.#check()
        })
    }

    #onClick(event) {
        const sectionRow = event.target.closest('[data-edit-section]')

        if (sectionRow) {
            this.#showSection(sectionRow.dataset.editSection, true)
            return
        }

        const localeChip = event.target.closest('[data-edit-locale]')

        if (localeChip) {
            this.#selectLocale(localeChip)
        }
    }

    #onInput(event) {
        const search = event.target.closest('[data-edit-language-search]')

        if (!search) {
            return
        }

        const query = search.value.trim().toLocaleLowerCase()

        for (const option of search.closest('details').querySelectorAll('[data-edit-language-option]')) {
            option.hidden = query !== '' && !option.textContent.toLocaleLowerCase().includes(query)
        }
    }

    /**
     * Scrolls to the section the server picked.
     *
     * @param {string} sectionKey
     */
    #onSectionChange(sectionKey) {
        if (sectionKey !== this.#sectionKey) {
            this.#showSection(sectionKey, true)
        }
    }

    /**
     * Scrolls to a section and marks it in the sidebar.
     *
     * @param {string} sectionKey
     * @param {boolean} isAnimated
     */
    #showSection(sectionKey, isAnimated) {
        const panel = this.#root?.querySelector(`[data-edit-section-panel="${CSS.escape(sectionKey)}"]`)

        if (!panel) {
            return
        }

        this.#heldSectionKey = sectionKey
        this.#isHeldScrollAnimated = isAnimated && !window.matchMedia('(prefers-reduced-motion: reduce)').matches
        this.#mark(sectionKey)
        panel.scrollIntoView({ behavior: this.#isHeldScrollAnimated ? 'smooth' : 'instant', block: 'start' })
    }

    /**
     * Scrolls back to the held section after the sections above it change height.
     */
    #onResize() {
        if (this.#heldSectionKey !== null) {
            this.#showSection(this.#heldSectionKey, this.#isHeldScrollAnimated)
        }
    }

    #queueCheck() {
        if (this.#isCheckQueued || !this.#root) {
            return
        }

        this.#isCheckQueued = true
        requestAnimationFrame(() => {
            this.#isCheckQueued = false
            this.#check()
        })
    }

    /**
     * Marks the section at the top of the window.
     */
    #check() {
        if (!this.#root?.isConnected || this.#heldSectionKey !== null) {
            return
        }

        const panels = [...this.#root.querySelectorAll('[data-edit-section-panel]')].filter((panel) => panel.offsetParent !== null)

        if (panels.length === 0) {
            return
        }

        const topLine = parseFloat(getComputedStyle(panels[0]).scrollMarginTop) + 2
        const isAtBottom = window.scrollY > 0 && window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 2
        let currentPanel = panels[0]

        for (const panel of panels) {
            if (isAtBottom || panel.getBoundingClientRect().top <= topLine) {
                currentPanel = panel
            }
        }

        this.#mark(currentPanel.dataset.editSectionPanel)
    }

    /**
     * Marks a section's row in the sidebar and remembers it for the address and the server.
     *
     * @param {string} sectionKey
     */
    #mark(sectionKey) {
        if (sectionKey === this.#sectionKey) {
            return
        }

        this.#sectionKey = sectionKey

        for (const row of this.#root.querySelectorAll('[data-edit-section]')) {
            row.toggleAttribute('data-selected', row.dataset.editSection === sectionKey)
        }

        this.#component()?.$set('section', sectionKey, false)
    }

    /**
     * Shows the title and description in the chip's language.
     *
     * @param {HTMLElement} localeChip
     */
    #selectLocale(localeChip) {
        const root = localeChip.closest('[wire\\:id]')

        if (!root) {
            return
        }

        const locale = localeChip.dataset.editLocale

        for (const element of root.querySelectorAll('[data-edit-locale], [data-edit-locale-panel]')) {
            element.toggleAttribute('data-selected', (element.dataset.editLocale ?? element.dataset.editLocalePanel) === locale)
        }

        window.Livewire.find(root.getAttribute('wire:id'))?.$set('locale', locale, false)
    }

    /**
     * The form's Livewire component.
     *
     * @returns {?Object}
     */
    #component() {
        return this.#root ? window.Livewire?.find(this.#root.getAttribute('wire:id')) ?? null : null
    }
}
