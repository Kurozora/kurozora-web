export default class LibraryRow {
    static #columnFields = {
        0: 'title',
        1: 'type',
        2: 'airing',
        7: 'genres',
        8: 'start',
        9: 'studio',
        10: 'tvRating',
        11: 'episodes',
        12: 'chapters',
        13: 'volumes',
        14: 'editions',
    }
    static #yearColumn = 8

    #source
    #isOwner

    /**
     * Creates rows from a template.
     *
     * @param {HTMLTemplateElement} template
     * @param {boolean} isOwner
     */
    constructor(template, isOwner) {
        this.#source = template.content.firstElementChild.cloneNode(true)
        this.#isOwner = isOwner
        this.#removeWhitespace(this.#source)
    }

    #removeWhitespace(element) {
        for (const node of [...element.childNodes]) {
            if (node.nodeType === Node.COMMENT_NODE || (node.nodeType === Node.TEXT_NODE && node.data.trim() === '')) {
                node.remove()
            } else {
                this.#removeWhitespace(node)
            }
        }
    }

    /**
     * Returns the text of a title in a column.
     *
     * @param {Object} title
     * @param {number} column
     * @returns {string}
     */
    static text(title, column) {
        const text = String(title[this.#columnFields[column]] ?? '')

        return column === this.#yearColumn ? text.slice(0, 4) : text
    }

    // MARK: - Rendering
    /**
     * Returns a new row for a title.
     *
     * @param {Object} title
     * @param {Object} images
     * @param {number} titleVisibility
     * @returns {HTMLElement}
     */
    create(title, images, titleVisibility) {
        const row = this.#source.cloneNode(true)

        row.dataset.libraryItem = title.slug
        row.setAttribute('role', 'listitem')
        this.#fillLink(row, title)
        this.#fillImages(row, title, images)
        this.#fillTexts(row, title)
        this.#fillCompactTitle(row, title, titleVisibility)
        this.#fillCountdown(row, title)
        LibraryRow.renderRating(row, title.rating)

        for (const state of ['favorite', 'reminder', 'hidden']) {
            if (title[state] !== undefined) {
                LibraryRow.renderState(row, state, title[state] === 1)
            }
        }

        return row
    }

    #fillLink(row, title) {
        const link = LibraryRow.link(row)

        for (const attribute of ['href', 'data-catalog-item']) {
            link.setAttribute(attribute, link.getAttribute(attribute).replace('__slug__', () => title.slug))
        }

        link.setAttribute('aria-label', title.title)
        link.dataset.catalogTitle = title.title
        LibraryRow.renderStatus(row, this.#isOwner ? title.status : title.viewerStatus)

        if (!this.#isOwner) {
            link.toggleAttribute('data-catalog-hidden', title.viewerHidden === 1)
        }
    }

    #fillImages(row, title, images) {
        for (const image of row.querySelectorAll('img')) {
            const isBanner = image.dataset.libraryImage === 'banner'
            const usesBanner = isBanner && title.banner !== null
            const media = usesBanner ? title.banner : title.poster

            for (const attribute of ['alt', 'title']) {
                if (image.hasAttribute(attribute)) {
                    image.setAttribute(attribute, image.getAttribute(attribute).replace('__title__', () => title.title))
                }
            }

            if (media !== null) {
                this.#fillImage(image, media, usesBanner ? images.banner : images.poster)
            }
        }
    }

    /**
     * Returns the address of an image that follows a pattern.
     *
     * @param {Array} media
     * @param {string} pattern
     * @returns {string}
     */
    static imageAddress([path, version], pattern) {
        const [directory, file] = path.split('/')
        const extensionStart = file.lastIndexOf('.')

        return pattern
            .replace('__directory__', () => directory)
            .replace('__name__', () => file.slice(0, extensionStart))
            .replace('__extension__', () => file.slice(extensionStart + 1))
            .replace('__version__', () => version)
    }

    #fillImage(image, media, addresses) {
        const [, , color, wideColor, width, copies] = media
        const sources = copies
            .map((copyWidth, index) => copyWidth > 0 ? `${LibraryRow.imageAddress(media, addresses.copies[index])} ${copyWidth}w` : null)
            .filter((source) => source !== null)

        image.dataset.src = LibraryRow.imageAddress(media, addresses.full)

        if (sources.length > 0) {
            image.dataset.srcset = [...sources, `${image.dataset.src} ${width}w`].join(', ')
        }

        const cover = image.closest('svg')
        const surface = cover?.querySelector('rect') ?? image.parentElement

        for (const value of [color, wideColor].filter((value) => value !== null)) {
            surface.style.setProperty(cover ? 'fill' : 'background-color', value)
        }
    }

    #fillTexts(row, title) {
        const texts = {
            title: title.title,
            subtitle: title.tagline?.trim() ? title.tagline : title.genres,
            information: [title.type, title.rating > 0 ? `☆ ${title.rating.toFixed(1)}` : null].filter(Boolean).join(' · '),
        }

        for (const label of row.querySelectorAll('[data-library-field]')) {
            label.textContent = texts[label.dataset.libraryField]

            if (label.hasAttribute('title')) {
                label.title = label.textContent
            }
        }

        for (const label of row.querySelectorAll('[data-library-text]')) {
            label.textContent = LibraryRow.text(title, Number(label.closest('[data-column]').dataset.column))
        }
    }

    #fillCompactTitle(row, title, titleVisibility) {
        const label = row.querySelector('[data-shown-with]')

        if (!label) {
            return
        }

        const isShown = JSON.parse(label.dataset.shownWith)[titleVisibility][Number(title.poster !== null)]

        delete label.dataset.shownWith
        LibraryRow.link(row).toggleAttribute('title', !isShown)

        if (!isShown) {
            LibraryRow.link(row).title = title.title
            label.remove()
        }
    }

    #fillCountdown(row, title) {
        const label = row.querySelector('[data-library-countdown]')

        if (!label) {
            return
        }

        if (title.schedule === null) {
            label.remove()
            return
        }

        label.dataset.libraryCountdown = title.schedule
        label.dataset.libraryDuration = title.duration
    }

    // MARK: - States
    static link(row) {
        return row.querySelector('a[data-catalog-item]')
    }

    /**
     * Shows the library status of a title.
     *
     * @param {HTMLElement} row
     * @param {?number} status
     */
    static renderStatus(row, status) {
        const { dataset } = this.link(row)

        if (status === null || status === undefined) {
            delete dataset.catalogStatus
        } else {
            dataset.catalogStatus = status
        }
    }

    /**
     * Shows a state of a title.
     *
     * @param {HTMLElement} row
     * @param {string} state
     * @param {boolean} isOn
     */
    static renderState(row, state, isOn) {
        if (state === 'hidden') {
            this.link(row).toggleAttribute('data-catalog-hidden', isOn)
        }

        for (const toggle of row.querySelectorAll(`[data-library-toggle="${state}"], [data-library-mark="${state}"]`)) {
            if (toggle.hasAttribute('aria-pressed')) {
                toggle.setAttribute('aria-pressed', String(isOn))
            }

            toggle.querySelector('[data-library-on]').hidden = !isOn
            toggle.querySelector('[data-library-off]').hidden = isOn
        }
    }

    /**
     * Shows the rating of a title.
     *
     * @param {HTMLElement} row
     * @param {number} rating
     */
    static renderRating(row, rating) {
        for (const stars of row.querySelectorAll('[data-library-stars]')) {
            if (stars.hasAttribute('data-library-rate')) {
                stars.setAttribute('aria-valuenow', rating)
            } else {
                stars.setAttribute('aria-label', stars.getAttribute('aria-label').replace(/[\d.]+$/, rating))
            }

            stars.querySelector('[data-library-stars-fill]').style.width = `${rating * 20}%`
        }
    }
}
