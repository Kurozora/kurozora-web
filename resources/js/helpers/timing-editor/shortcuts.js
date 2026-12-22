export default class Shortcuts {
    /**
     * Whether the device is a Mac.
     *
     * @type {boolean}
     */
    static isMac = /Mac|iPhone|iPad/.test(navigator.platform || navigator.userAgent)

    /**
     * The actions of keys on the number pad from Aegisub's Always context.
     *
     * @type {Object}
     */
    static #numberPadActions = {
        Numpad5: 'play-selection',
        Numpad1: 'play-before',
        Numpad3: 'play-after',
        Numpad8: 'stop',
        Numpad0: 'previous',
        Numpad2: 'next',
        NumpadEnter: 'commit',
        Numpad4: 'start-earlier',
        Numpad6: 'start-later',
        Numpad7: 'end-earlier',
        Numpad9: 'end-later',
        NumpadSubtract: 'end-earlier',
        NumpadAdd: 'end-later',
    }

    /**
     * The actions of letter keys from Aegisub's Audio context.
     *
     * @type {Object}
     */
    static #letterActions = {
        s: 'play-selection',
        r: 'play-line',
        b: 'toggle',
        h: 'stop',
        q: 'play-before',
        w: 'play-after',
        e: 'play-begin',
        d: 'play-end',
        t: 'play-to-end',
        z: 'previous',
        x: 'next',
        g: 'commit',
        c: 'lead-in',
        v: 'lead-out',
        j: 'tap',
        k: 'end-here',
    }

    /**
     * Returns the action of a key press.
     *
     * @param {KeyboardEvent} event - the key press
     * @param {boolean} isTyping - whether a text field has focus
     *
     * @returns {string|null}
     */
    static actionFor(event, isTyping) {
        const hasCommand = Shortcuts.isMac ? event.metaKey : event.ctrlKey
        const key = event.key.length === 1 ? event.key.toLowerCase() : event.key

        if (event.key === 'F1') {
            return 'help'
        }

        if (event.key === 'F8') {
            return 'preview'
        }

        if (hasCommand && key === 's') {
            return 'save'
        }

        if ((hasCommand && key === 'f') || (!Shortcuts.isMac && event.ctrlKey && key === 'h')) {
            return 'find'
        }

        if (isTyping) {
            if (event.key === 'Escape') {
                return 'leave-field'
            }

            if (event.key === 'Enter' && !event.isComposing && !hasCommand && !event.altKey) {
                return event.shiftKey ? 'insert-after' : 'commit-text'
            }

            return null
        }

        if (hasCommand) {
            return Shortcuts.#commandAction(event, key)
        }

        if (event.altKey) {
            return Shortcuts.#optionAction(event)
        }

        if (Shortcuts.#numberPadActions[event.code]) {
            const action = Shortcuts.#numberPadActions[event.code]

            if (event.shiftKey && (event.code === 'NumpadSubtract' || event.code === 'NumpadAdd')) {
                return action + '-following'
            }

            return action
        }

        switch (event.code) {
            case 'BracketLeft':
                return event.shiftKey ? 'start-earlier-more' : 'start-earlier'
            case 'BracketRight':
                return event.shiftKey ? 'start-later-more' : 'start-later'
            case 'Comma':
                return event.shiftKey ? 'end-earlier-more' : 'end-earlier'
            case 'Period':
                return event.shiftKey ? 'end-later-more' : 'end-later'
            case 'Space':
                return 'play-selection'
        }

        switch (event.key) {
            case 'ArrowLeft':
                return 'previous'
            case 'ArrowRight':
                return 'next'
            case 'ArrowUp':
                return event.shiftKey ? 'select-previous' : 'previous'
            case 'ArrowDown':
                return event.shiftKey ? 'select-next' : 'next'
            case 'Enter':
                return 'commit'
            case '?':
                return 'help'
        }

        if (event.shiftKey) {
            return null
        }

        return Shortcuts.#letterActions[key] ?? null
    }

    /**
     * Returns the action of a key pressed with Command or Control.
     *
     * @param {KeyboardEvent} event - the key press
     * @param {string} key - the pressed key in lowercase
     *
     * @returns {string|null}
     */
    static #commandAction(event, key) {
        if (key === 'z') {
            return event.shiftKey ? 'redo' : 'undo'
        }

        switch (key) {
            case 'y':
                return 'redo'
            case 'i':
                return 'shift-times'
            case 'd':
                return 'duplicate'
            case 'a':
                return 'select-all'
            case 'Delete':
            case 'Backspace':
                return 'delete'
        }

        return null
    }

    /**
     * Returns the action of a key pressed with Option or Alt.
     *
     * @param {KeyboardEvent} event - the key press
     *
     * @returns {string|null}
     */
    static #optionAction(event) {
        switch (event.code) {
            case 'Digit3':
                return 'set-start'
            case 'Digit4':
                return 'set-end'
            case 'ArrowUp':
                return 'move-up'
            case 'ArrowDown':
                return 'move-down'
            case 'ArrowLeft':
                return 'previous-word'
            case 'ArrowRight':
                return 'next-word'
        }

        return null
    }

    /**
     * Whether a key release ends holding for a word.
     *
     * @param {KeyboardEvent} event - the key release
     *
     * @returns {boolean}
     */
    static isHoldRelease(event) {
        return event.code === 'KeyJ'
    }
}
