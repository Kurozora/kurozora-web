import Glyphs from './glyphs'

export default class GlyphField {
    /**
     * The editable element.
     *
     * @type {HTMLElement}
     */
    #element

    /**
     * The largest number of characters the field takes.
     *
     * @type {number}
     */
    #limit

    /**
     * Where the caret was last.
     *
     * @type {?Range}
     */
    #caret = null

    /**
     * The stickers and emoji the field has seen, by token.
     *
     * @type {Map<string, Object>}
     */
    #glyphs = new Map()

    /**
     * @param {HTMLElement} element
     * @param {Object} options
     * @param {AbortSignal} options.signal
     * @param {() => void} options.onInput
     * @param {() => void} options.onSubmit
     */
    constructor(element, { signal, onInput, onSubmit }) {
        this.#element = element
        this.#limit = Number(element.dataset.limit)

        element.addEventListener('beforeinput', (event) => this.#onBeforeInput(event), { signal })
        element.addEventListener('paste', (event) => this.#onPaste(event), { signal })
        element.addEventListener('drop', (event) => event.preventDefault(), { signal })
        element.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' && !event.isComposing) {
                event.preventDefault()
                onSubmit()
            }
        }, { signal })
        element.addEventListener('input', (event) => {
            if (!event.isComposing) {
                this.#clean()
            }

            onInput()
            this.#rememberCaret()
            this.#announceTyping()
        }, { signal })
        document.addEventListener('selectionchange', () => this.#rememberCaret(), { signal })
    }

    /**
     * The text of the field, with shortcodes in place of its images.
     *
     * @returns {string}
     */
    get value() {
        return GlyphField.#text(this.#element).replace(/\u00a0/g, ' ')
    }

    /**
     * Fills the field.
     *
     * @param {string} text
     */
    fill(text) {
        this.#element.textContent = text
        this.#caret = null
        Glyphs.draw(this.#element, [...this.#glyphs.values()])
    }

    /**
     * Moves the keyboard to the end of the field.
     */
    focus() {
        this.#element.focus({ preventScroll: true })
        window.getSelection().selectAllChildren(this.#element)
        window.getSelection().collapseToEnd()
    }

    /**
     * Adds a character, sticker or emoji where the caret was last.
     *
     * @param {string|Object} glyph
     */
    insert(glyph) {
        const node = typeof glyph === 'string' ? document.createTextNode(glyph) : Glyphs.image(glyph)

        if (this.value.length + GlyphField.#text(node).length > this.#limit) {
            return
        }

        if (typeof glyph !== 'string') {
            this.#glyphs.set(glyph.token, glyph)
        }

        const caret = this.#caret ?? document.createRange()

        if (this.#caret === null) {
            caret.selectNodeContents(this.#element)
            caret.collapse(false)
        }

        caret.deleteContents()
        caret.insertNode(node)
        caret.setStartAfter(node)
        caret.collapse(true)
        this.#caret = caret

        if (document.activeElement === this.#element) {
            window.getSelection().removeAllRanges()
            window.getSelection().addRange(caret)
        }

        this.#element.dispatchEvent(new InputEvent('input', { bubbles: true }))
    }

    /**
     * Replaces the name before the caret with its sticker or emoji.
     *
     * @param {string|Object} glyph
     */
    complete(glyph) {
        const typed = this.#typed

        if (typed === null) {
            return
        }

        this.#caret.setStart(this.#caret.startContainer, this.#caret.startOffset - typed.name.length - (typed.isFinished ? 2 : 1))
        this.insert(glyph)
    }

    /**
     * The name of a sticker or emoji before the caret.
     *
     * @returns {?Object}
     */
    get #typed() {
        const { startContainer, startOffset, collapsed } = this.#caret ?? {}

        return collapsed && startContainer.nodeType === Node.TEXT_NODE && this.#element.contains(startContainer)
            ? Glyphs.typedIn(startContainer.data.slice(0, startOffset))
            : null
    }

    #announceTyping() {
        const typed = this.#typed
        const character = typed?.isFinished ? Glyphs.characterFor(typed.name) : null

        if (character !== null) {
            this.complete(character)
            return
        }

        this.#element.dispatchEvent(new CustomEvent('glyph-typed', { bubbles: true, detail: typed === null || typed.isFinished ? null : typed.name }))
    }

    #onBeforeInput(event) {
        const isFormatting = event.inputType.startsWith('format') || ['insertParagraph', 'insertLineBreak'].includes(event.inputType)
        const selected = window.getSelection().toString().length
        const isTooLong = event.inputType.startsWith('insert') && !event.isComposing && this.value.length - selected + (event.data?.length ?? 0) > this.#limit

        if (isFormatting || isTooLong) {
            event.preventDefault()
        }
    }

    #onPaste(event) {
        event.preventDefault()

        const room = this.#limit - this.value.length + window.getSelection().toString().length
        const text = event.clipboardData.getData('text/plain').replace(/\s+/g, ' ').slice(0, Math.max(0, room))

        document.execCommand('insertText', false, text)
    }

    /**
     * Removes the line break browsers leave in an emptied field.
     */
    #clean() {
        if (this.#element.childNodes.length > 0 && this.value === '') {
            this.#element.replaceChildren()
        }
    }

    #rememberCaret() {
        const selection = window.getSelection()

        if (selection.rangeCount > 0 && this.#element.contains(selection.getRangeAt(0).commonAncestorContainer)) {
            this.#caret = selection.getRangeAt(0).cloneRange()
        }
    }

    /**
     * The text of a node, with shortcodes in place of its images.
     *
     * @param {Node} node
     *
     * @returns {string}
     */
    static #text(node) {
        if (node instanceof HTMLImageElement) {
            return `:${node.dataset.emojiToken}:`
        }

        return node.nodeType === Node.TEXT_NODE ? node.data : [...node.childNodes].map((child) => GlyphField.#text(child)).join('')
    }
}
