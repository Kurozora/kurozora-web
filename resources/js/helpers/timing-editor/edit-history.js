export default class EditHistory {
    /**
     * The time in which edits of the same group join one undo step, in milliseconds.
     *
     * @type {number}
     */
    static #groupWindowMs = 800

    /**
     * The states to go back to, oldest first.
     *
     * @type {Array}
     */
    #undoStates = []

    /**
     * The states to go forward to, most recently undone last.
     *
     * @type {Array}
     */
    #redoStates = []

    /**
     * The most undo steps kept.
     *
     * @type {number}
     */
    #limit

    /**
     * The group of the last recorded edit.
     *
     * @type {string|null}
     */
    #lastGroup = null

    /**
     * When the last edit of the group was recorded.
     *
     * @type {number}
     */
    #lastGroupTime = 0

    /**
     * @param {number} limit - the most undo steps kept
     */
    constructor(limit = 300) {
        this.#limit = limit
    }

    /**
     * Whether there's an edit to undo.
     *
     * @returns {boolean}
     */
    get canUndo() {
        return this.#undoStates.length > 0
    }

    /**
     * Whether there's an undone edit to redo.
     *
     * @returns {boolean}
     */
    get canRedo() {
        return this.#redoStates.length > 0
    }

    /**
     * Keeps the state from before an edit.
     *
     * @param {*} state - the state before the edit
     * @param {string|null} group - edits of the same group in quick succession share one step
     */
    record(state, group = null) {
        const now = performance.now()

        if (group !== null && group === this.#lastGroup && now - this.#lastGroupTime < EditHistory.#groupWindowMs) {
            this.#lastGroupTime = now
            return
        }

        this.#undoStates.push(state)

        if (this.#undoStates.length > this.#limit) {
            this.#undoStates.shift()
        }

        this.#redoStates = []
        this.#lastGroup = group
        this.#lastGroupTime = now
    }

    /**
     * Returns the state before the last edit.
     *
     * @param {*} currentState - the state now
     *
     * @returns {*|null}
     */
    undo(currentState) {
        if (!this.canUndo) {
            return null
        }

        this.#redoStates.push(currentState)
        this.#lastGroup = null

        return this.#undoStates.pop()
    }

    /**
     * Returns the state of the last undone edit.
     *
     * @param {*} currentState - the state now
     *
     * @returns {*|null}
     */
    redo(currentState) {
        if (!this.canRedo) {
            return null
        }

        this.#undoStates.push(currentState)
        this.#lastGroup = null

        return this.#redoStates.pop()
    }

    /**
     * Forgets every step.
     */
    clear() {
        this.#undoStates = []
        this.#redoStates = []
        this.#lastGroup = null
    }
}
