import EditHistory from './edit-history'

export default class CueTimeline {
    /**
     * The timed items in order, each with an id, a start and an end.
     *
     * @type {Object[]}
     */
    #cues = []

    /**
     * The id of the item being edited.
     *
     * @type {string|null}
     */
    #currentID = null

    /**
     * The ids of the selected items.
     *
     * @type {Set<string>}
     */
    #selectedIDs = new Set()

    /**
     * The id the selection extends from.
     *
     * @type {string|null}
     */
    #anchorID = null

    /**
     * The id of the item last started by a tap.
     *
     * @type {string|null}
     */
    #tappedID = null

    /**
     * The undo and redo steps.
     *
     * @type {EditHistory}
     */
    #history = new EditHistory()

    /**
     * Adjusts what belongs to an item after its times change.
     *
     * @type {Function}
     */
    #retime

    /**
     * Whether an item keeps its length when a tap moves it.
     *
     * @type {Function}
     */
    #keepsLength

    /**
     * Called after every change with what kind of change it was.
     *
     * @type {Function}
     */
    #onChange

    /**
     * The number used for the next new id.
     *
     * @type {number}
     */
    #nextID = 1

    /**
     * @param {Object} options
     * @param {Function} options.retime - called with an item, its previous start and end, and the kind of change
     * @param {Function} options.keepsLength - whether a tap moves the whole item
     * @param {Function} options.onChange - called with the kind of change
     */
    constructor({ retime = () => {}, keepsLength = () => false, onChange = () => {} } = {}) {
        this.#retime = retime
        this.#keepsLength = keepsLength
        this.#onChange = onChange
    }

    // MARK: - Accessors
    /**
     * The items in order.
     *
     * @returns {Object[]}
     */
    get cues() {
        return this.#cues
    }

    /**
     * The position of the item being edited.
     *
     * @returns {number}
     */
    get currentIndex() {
        return this.#cues.findIndex((cue) => cue.id === this.#currentID)
    }

    /**
     * The item being edited.
     *
     * @returns {Object|null}
     */
    get current() {
        return this.#cues.find((cue) => cue.id === this.#currentID) ?? null
    }

    /**
     * The positions of the selected items in order.
     *
     * @returns {number[]}
     */
    get selectedIndices() {
        const indices = this.#cues.flatMap((cue, index) => this.#selectedIDs.has(cue.id) ? [index] : [])

        return indices.length > 0 || this.currentIndex < 0 ? indices : [this.currentIndex]
    }

    /**
     * Whether there's an edit to undo.
     *
     * @returns {boolean}
     */
    get canUndo() {
        return this.#history.canUndo
    }

    /**
     * Whether there's an undone edit to redo.
     *
     * @returns {boolean}
     */
    get canRedo() {
        return this.#history.canRedo
    }

    /**
     * Whether the item is selected.
     *
     * @param {Object} cue - the item
     *
     * @returns {boolean}
     */
    isSelected(cue) {
        return this.#selectedIDs.has(cue.id)
    }

    /**
     * Returns a new id for an item.
     *
     * @returns {string}
     */
    newID() {
        return 'cue-' + (this.#nextID++)
    }

    // MARK: - Editing
    /**
     * Replaces every item.
     *
     * @param {Object[]} cues - the new items, each with an id
     * @param {boolean} isUndoable - whether undo can bring the old items back
     */
    load(cues, isUndoable = true) {
        if (isUndoable) {
            this.#history.record(this.#snapshot())
        } else {
            this.#history.clear()
        }

        this.#cues = cues
        this.#currentID = cues[0]?.id ?? null
        this.#selectedIDs = new Set(this.#currentID ? [this.#currentID] : [])
        this.#anchorID = this.#currentID
        this.#tappedID = null
        this.#onChange('edit')
    }

    /**
     * Runs a change that undo can take back.
     *
     * @param {Function} mutation - changes the items
     * @param {string|null} group - changes of the same group in quick succession share one undo step
     */
    edit(mutation, group = null) {
        this.#history.record(this.#snapshot(), group)
        mutation(this.#cues)
        this.#keepSelectionValid()
        this.#onChange('edit')
    }

    /**
     * Goes back to the state before the last change.
     */
    undo() {
        this.#restore(this.#history.undo(this.#snapshot()))
    }

    /**
     * Goes forward to the last undone change.
     */
    redo() {
        this.#restore(this.#history.redo(this.#snapshot()))
    }

    // MARK: - Selection
    /**
     * Makes the item at the position the one being edited.
     *
     * @param {number} index - the position
     * @param {Object} options
     * @param {boolean} options.extend - whether to select every item from the anchor to here
     * @param {boolean} options.toggle - whether to add or remove the item from the selection
     */
    select(index, { extend = false, toggle = false } = {}) {
        const cue = this.#cues[Math.max(0, Math.min(index, this.#cues.length - 1))]

        if (!cue) {
            return
        }

        if (extend && this.#anchorID !== null) {
            const anchorIndex = Math.max(0, this.#cues.findIndex((item) => item.id === this.#anchorID))
            const [from, to] = [Math.min(anchorIndex, index), Math.max(anchorIndex, index)]
            this.#selectedIDs = new Set(this.#cues.slice(from, to + 1).map((item) => item.id))
        } else if (toggle) {
            if (this.#selectedIDs.has(cue.id) && this.#selectedIDs.size > 1) {
                this.#selectedIDs.delete(cue.id)
            } else {
                this.#selectedIDs.add(cue.id)
            }

            this.#anchorID = cue.id
        } else {
            this.#selectedIDs = new Set([cue.id])
            this.#anchorID = cue.id
        }

        this.#currentID = cue.id
        this.#onChange('selection')
    }

    /**
     * Moves to the item before or after the one being edited.
     *
     * @param {number} delta - how many items to move
     * @param {boolean} extend - whether to extend the selection
     */
    step(delta, extend = false) {
        if (this.#cues.length === 0) {
            return
        }

        this.select(Math.max(0, Math.min(this.#cues.length - 1, this.currentIndex + delta)), { extend })
    }

    /**
     * Selects every item.
     */
    selectAll() {
        this.#selectedIDs = new Set(this.#cues.map((cue) => cue.id))
        this.#onChange('selection')
    }

    // MARK: - Timing
    /**
     * Sets an item's start and end.
     *
     * @param {number} index - the item's position
     * @param {number|null} beginMs - the new start
     * @param {number|null} endMs - the new end
     * @param {string|null} group - the undo group
     */
    setTimes(index, beginMs, endMs, group = null) {
        const cue = this.#cues[index]

        if (!cue || (cue.beginMs === beginMs && cue.endMs === endMs)) {
            return
        }

        this.edit(() => this.#applyTimes(cue, beginMs, endMs), group)
    }

    /**
     * Moves the start of the selected items.
     *
     * @param {number} deltaMs - how far to move
     */
    moveStarts(deltaMs) {
        this.edit(() => {
            for (const cue of this.#selectedCues()) {
                if (cue.beginMs !== null) {
                    const beginMs = Math.max(0, cue.beginMs + deltaMs)
                    this.#applyTimes(cue, cue.endMs !== null ? Math.min(beginMs, cue.endMs - 1) : beginMs, cue.endMs)
                }
            }
        }, 'start')
    }

    /**
     * Moves the end of the selected items.
     *
     * @param {number} deltaMs - how far to move
     * @param {boolean} movesFollowing - whether the items after move along
     */
    moveEnds(deltaMs, movesFollowing = false) {
        this.edit(() => {
            const selected = this.#selectedCues()

            for (const cue of selected) {
                if (cue.endMs !== null) {
                    this.#applyTimes(cue, cue.beginMs, Math.max(cue.endMs + deltaMs, (cue.beginMs ?? -1) + 1))
                }
            }

            if (movesFollowing && selected.length > 0) {
                const lastIndex = this.#cues.indexOf(selected[selected.length - 1])
                this.#cues.slice(lastIndex + 1).forEach((cue) => this.#shiftCue(cue, deltaMs))
            }
        }, movesFollowing ? 'end-following' : 'end')
    }

    /**
     * Moves the chosen items by an amount.
     *
     * @param {number} deltaMs - how far to move
     * @param {string} scope - the items to move
     */
    shift(deltaMs, scope) {
        const firstIndex = this.selectedIndices[0] ?? 0
        const cues = scope === 'all'
            ? this.#cues
            : scope === 'onward' ? this.#cues.slice(firstIndex) : this.#selectedCues()

        this.edit(() => cues.forEach((cue) => this.#shiftCue(cue, deltaMs)))
    }

    /**
     * Joins items separated by a short gap.
     *
     * @param {number} maxGapMs - the longest gap that closes
     * @param {string} meet - where the items meet: end, middle or start
     * @param {string} scope - all, or the gaps after the selected items
     *
     * @returns {number} the number of gaps closed
     */
    closeGaps(maxGapMs, meet, scope) {
        const indices = scope === 'all' ? this.#cues.map((cue, index) => index) : this.selectedIndices
        const pairs = indices
            .map((index) => [this.#cues[index], this.#cues[index + 1]])
            .filter(([cue, next]) => next && cue.beginMs !== null && cue.endMs !== null && next.beginMs !== null && next.endMs !== null && next.beginMs > cue.beginMs)
            .filter(([cue, next]) => next.beginMs > cue.endMs && next.beginMs - cue.endMs <= maxGapMs)

        if (pairs.length > 0) {
            this.edit(() => {
                for (const [cue, next] of pairs) {
                    const meetMs = meet === 'start' ? cue.endMs : meet === 'middle' ? Math.round((cue.endMs + next.beginMs) / 2) : next.beginMs

                    this.#applyTimes(cue, cue.beginMs, meetMs, 'edges')
                    this.#applyTimes(next, meetMs, next.endMs, 'edges')
                }
            })
        }

        return pairs.length
    }

    /**
     * Starts the item being edited at the time and moves on to the next.
     *
     * @param {number} timeMs - the playback time of the tap
     */
    tap(timeMs) {
        const index = this.currentIndex
        const cue = this.#cues[index]

        if (!cue) {
            return
        }

        this.edit(() => {
            const time = Math.max(0, Math.round(timeMs))

            if (this.#keepsLength(cue) && cue.beginMs !== null && cue.endMs !== null) {
                this.#shiftCue(cue, time - cue.beginMs)
            } else {
                this.#applyTimes(cue, time, null)
            }

            const previous = this.#cues[index - 1]

            if (previous && previous.beginMs !== null && previous.beginMs < time && !this.#keepsLength(previous) && (previous.endMs === null || previous.endMs > time)) {
                this.#applyTimes(previous, previous.beginMs, time)
            }

            this.#tappedID = cue.id
        })

        if (index + 1 < this.#cues.length) {
            this.select(index + 1)
        }
    }

    /**
     * Ends the item started by the last tap, or the one being edited, at the time.
     *
     * @param {number} timeMs - the playback time
     */
    endAt(timeMs) {
        const cue = this.#cues.find((item) => item.id === this.#tappedID) ?? this.current
        const time = Math.round(timeMs)

        if (!cue || cue.beginMs === null || time <= cue.beginMs) {
            return
        }

        this.edit(() => this.#applyTimes(cue, cue.beginMs, time))
        this.#tappedID = null
    }

    /**
     * Sets the start of the item being edited to the time.
     *
     * @param {number} timeMs - the playback time
     */
    startCurrentAt(timeMs) {
        const cue = this.current
        const time = Math.max(0, Math.round(timeMs))

        if (cue) {
            this.edit(() => this.#applyTimes(cue, time, cue.endMs !== null && cue.endMs > time ? cue.endMs : null))
        }
    }

    // MARK: - Private
    /**
     * The selected items, or the one being edited when none is selected.
     *
     * @returns {Object[]}
     */
    #selectedCues() {
        return this.selectedIndices.map((index) => this.#cues[index])
    }

    /**
     * Sets an item's times and adjusts what belongs to it.
     *
     * @param {Object} cue - the item
     * @param {number|null} beginMs - the new start
     * @param {number|null} endMs - the new end
     * @param {string} change - scale to stretch everything with the item, edges to move only what touches its edges
     */
    #applyTimes(cue, beginMs, endMs, change = 'scale') {
        const [previousBeginMs, previousEndMs] = [cue.beginMs, cue.endMs]
        cue.beginMs = beginMs
        cue.endMs = endMs
        this.#retime(cue, previousBeginMs, previousEndMs, change)
    }

    /**
     * Moves an item's start and end by an amount.
     *
     * @param {Object} cue - the item
     * @param {number} deltaMs - how far to move
     */
    #shiftCue(cue, deltaMs) {
        if (cue.beginMs === null && cue.endMs === null) {
            return
        }

        const shift = Math.max(deltaMs, -Math.min(cue.beginMs ?? Infinity, cue.endMs ?? Infinity))
        this.#applyTimes(cue, cue.beginMs === null ? null : cue.beginMs + shift, cue.endMs === null ? null : cue.endMs + shift)
    }

    /**
     * Returns a copy of the items and selection.
     *
     * @returns {Object}
     */
    #snapshot() {
        return structuredClone({
            cues: this.#cues,
            currentID: this.#currentID,
            selectedIDs: [...this.#selectedIDs],
        })
    }

    /**
     * Puts back a copied state.
     *
     * @param {Object|null} state - the copy
     */
    #restore(state) {
        if (!state) {
            return
        }

        this.#cues = state.cues
        this.#currentID = state.currentID
        this.#selectedIDs = new Set(state.selectedIDs)
        this.#tappedID = null
        this.#keepSelectionValid()
        this.#onChange('edit')
    }

    /**
     * Drops selected ids that no longer exist.
     */
    #keepSelectionValid() {
        const ids = new Set(this.#cues.map((cue) => cue.id))
        this.#selectedIDs = new Set([...this.#selectedIDs].filter((id) => ids.has(id)))

        if (!ids.has(this.#currentID)) {
            this.#currentID = this.#cues[this.#cues.length - 1]?.id ?? null
        }

        if (this.#currentID !== null && this.#selectedIDs.size === 0) {
            this.#selectedIDs.add(this.#currentID)
        }
    }
}
