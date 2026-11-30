export default class LibrarySettings {
    #settings
    #storageKey = 'librarySortTypes'
    #cookieName = 'library_sort'
    #cookieLifetime = 34560000

    constructor(settings) {
        this.#settings = settings
        this.#writeCookie()

        document.addEventListener('click', (event) => this.#onClick(event))
        document.addEventListener('change', (event) => this.#onChange(event))
        document.addEventListener('livewire:navigated', () => this.#render())
        document.addEventListener('kurozora:settings-pane-loaded', () => this.#render())
    }

    #sortTypes() {
        return this.#settings.value(this.#storageKey) ?? {}
    }

    #onClick(event) {
        const segment = event.target.closest('[data-library-kind] [data-segment]')

        if (!segment) {
            return
        }

        for (const option of segment.parentElement.querySelectorAll('[data-segment]')) {
            option.setAttribute('aria-checked', String(option === segment))
        }

        this.#showKind(segment.closest('[data-library-settings]'), segment.dataset.segment)
    }

    #onChange(event) {
        const select = event.target

        if (!select.matches('[data-library-sort-kind]')) {
            return
        }

        const sortTypes = this.#sortTypes()
        const kind = select.dataset.librarySortKind
        const kindSortTypes = { ...(sortTypes[kind] ?? {}) }

        if (select.value) {
            kindSortTypes[select.dataset.librarySortStatus] = select.value
        } else {
            delete kindSortTypes[select.dataset.librarySortStatus]
        }

        this.#settings.save(this.#storageKey, { ...sortTypes, [kind]: kindSortTypes })
        this.#writeCookie()
        this.#showValue(select)
    }

    #render() {
        const sortTypes = this.#sortTypes()

        for (const container of document.querySelectorAll('[data-library-settings]')) {
            const checkedSegment = container.querySelector('[data-library-kind] [aria-checked="true"]')
            this.#showKind(container, checkedSegment?.dataset.segment)

            for (const select of container.querySelectorAll('[data-library-sort-kind]')) {
                select.value = sortTypes[select.dataset.librarySortKind]?.[select.dataset.librarySortStatus] ?? ''

                if (select.selectedIndex === -1) {
                    select.value = ''
                }

                this.#showValue(select)
            }
        }
    }

    #showKind(container, kind) {
        for (const statuses of container.querySelectorAll('[data-library-kind-statuses]')) {
            statuses.classList.toggle('hidden', statuses.dataset.libraryKindStatuses !== kind)
        }
    }

    #showValue(select) {
        select.parentElement.querySelector('[data-library-sort-value]').textContent = select.selectedOptions[0]?.textContent ?? ''
    }

    #writeCookie() {
        const sortTypes = this.#sortTypes()
        const hasSortTypes = Object.values(sortTypes).some((kindSortTypes) => Object.keys(kindSortTypes).length > 0)
        const value = hasSortTypes ? encodeURIComponent(JSON.stringify(sortTypes)) : ''

        document.cookie = `${this.#cookieName}=${value}; Path=/profile; Max-Age=${hasSortTypes ? this.#cookieLifetime : 0}; SameSite=Lax; Secure`
    }
}
