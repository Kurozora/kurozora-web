import DialogStack from './dialog-stack'
import Motion from './motion'
import AudioAnalysis from './timing-editor/audio-analysis'
import CueTimeline from './timing-editor/cue-timeline'
import FilePlayback from './timing-editor/file-playback'
import MusicKitPlayback from './timing-editor/music-kit-playback'
import Shortcuts from './timing-editor/shortcuts'
import TapCalibration from './timing-editor/tap-calibration'
import TimeFormat from './timing-editor/time-format'
import TimelineView from './timing-editor/timeline-view'
import WordSplitter from './timing-editor/word-splitter'

export default class LyricsEditor {
    // MARK: - Constants
    /**
     * The IndexedDB database holding unsent lyrics.
     *
     * @type {string}
     */
    static #databaseName = 'kurozora-lyrics-editor'

    /**
     * The IndexedDB store holding unsent lyrics.
     *
     * @type {string}
     */
    static #storeName = 'drafts'

    /**
     * The local storage key of the tap offset.
     *
     * @type {string}
     */
    static #tapOffsetKey = 'kurozora.lyrics-editor.tap-offset'

    /**
     * The step of a small nudge in milliseconds.
     *
     * @type {number}
     */
    static #nudgeMs = 10

    /**
     * The step of a large nudge in milliseconds.
     *
     * @type {number}
     */
    static #largeNudgeMs = 100

    /**
     * How much earlier a lead-in starts a line in milliseconds.
     *
     * @type {number}
     */
    static #leadInMs = 200

    /**
     * How much later a lead-out ends a line in milliseconds.
     *
     * @type {number}
     */
    static #leadOutMs = 300

    /**
     * The length of a short preview around a line's edges in milliseconds.
     *
     * @type {number}
     */
    static #edgeMs = 500

    /**
     * The shortest line that isn't flagged in milliseconds.
     *
     * @type {number}
     */
    static #shortestLineMs = 300

    /**
     * The most characters a second that read comfortably.
     *
     * @type {number}
     */
    static #fastestCharactersPerSecond = 20

    /**
     * The most two lengths of the same song can differ in milliseconds.
     *
     * @type {number}
     */
    static #versionToleranceMs = 2000

    /**
     * The actions that don't change the lyrics.
     *
     * @type {Set<string>}
     */
    static #readOnlyActions = new Set([
        'play-selection', 'play-line', 'toggle', 'stop', 'play-before', 'play-after', 'play-begin', 'play-end', 'play-to-end',
        'previous', 'next', 'commit', 'select-previous', 'select-next', 'select-all', 'leave-field', 'help', 'preview', 'pick-audio', 'search',
        'previous-word', 'next-word', 'zoom-in', 'zoom-out', 'find', 'find-next', 'calibrate', 'calibrate-start', 'calibrate-use',
    ])

    /**
     * How far a tap snaps to an onset in milliseconds.
     *
     * @type {number}
     */
    static #onsetSnapMs = 150

    /**
     * The longest press that counts as a tap in milliseconds.
     *
     * @type {number}
     */
    static #holdTapMs = 150

    /**
     * The nudge actions with the edge they move and their direction.
     *
     * @type {Object}
     */
    static #wordNudges = {
        'start-earlier': ['beginMs', -1, false],
        'start-later': ['beginMs', 1, false],
        'start-earlier-more': ['beginMs', -1, true],
        'start-later-more': ['beginMs', 1, true],
        'end-earlier': ['endMs', -1, false],
        'end-later': ['endMs', 1, false],
        'end-earlier-more': ['endMs', -1, true],
        'end-later-more': ['endMs', 1, true],
    }

    // MARK: - Properties
    /**
     * Whether the timing keys sync lines or words.
     *
     * @type {string}
     */
    #syncMode = 'lines'

    /**
     * The position of the selected word in the line being edited.
     *
     * @type {number}
     */
    #wordIndex = 0

    /**
     * The line the selected word belongs to.
     *
     * @type {string|null}
     */
    #wordLineID = null

    /**
     * The word being held and when the hold started.
     *
     * @type {Object|null}
     */
    #holding = null

    /**
     * The last word synced by a tap.
     *
     * @type {Object|null}
     */
    #tappedWord = null

    /**
     * The position of the word shown as sung.
     *
     * @type {number}
     */
    #sungWord = -1

    /**
     * The waveform and line blocks of the audio file.
     *
     * @type {TimelineView|null}
     */
    #timelineView = null

    /**
     * The analysis of the audio file.
     *
     * @type {AudioAnalysis|null}
     */
    #audioAnalysis = null

    /**
     * Whether the audio file is being read, read or unreadable.
     *
     * @type {string}
     */
    #analysisState = 'none'

    /**
     * The translations and romanizations being typed.
     *
     * @type {Object[]}
     */
    #tracks = []

    /**
     * Whether the lyrics are shown for review without editing.
     *
     * @type {boolean}
     */
    #isReadOnly = false

    /**
     * The editor's root element.
     *
     * @type {HTMLElement|null}
     */
    #root = null

    /**
     * The localized phrases keyed by name.
     *
     * @type {Object}
     */
    #labels = {}

    /**
     * The lines with their timing and undo steps.
     *
     * @type {CueTimeline}
     */
    #timeline

    /**
     * The player of a file from the device.
     *
     * @type {FilePlayback}
     */
    #filePlayback = new FilePlayback()

    /**
     * The test that measures how late taps land.
     *
     * @type {TapCalibration}
     */
    #calibration = new TapCalibration()

    /**
     * The tap offset the last calibration measured.
     *
     * @type {number|null}
     */
    #calibratedMs = null

    /**
     * The player of Apple Music.
     *
     * @type {MusicKitPlayback}
     */
    #musicPlayback = new MusicKitPlayback()

    /**
     * Where the audio comes from.
     *
     * @type {string}
     */
    #source = 'apple-music'

    /**
     * The language of the lyrics.
     *
     * @type {string}
     */
    #language = ''

    /**
     * The singers named in the lyrics.
     *
     * @type {Object[]}
     */
    #agents = []

    /**
     * The silence before the song starts in the original file.
     *
     * @type {number|null}
     */
    #leadingSilenceMs = null

    /**
     * The Apple Music song linked to the song.
     *
     * @type {Object|null}
     */
    #linkedTrack = null

    /**
     * The Apple Music ID the song had when the page loaded.
     *
     * @type {string}
     */
    #savedAppleMusicID = ''

    /**
     * The songs the last search found.
     *
     * @type {Object[]}
     */
    #searchResults = []

    /**
     * The last note about the audio file.
     *
     * @type {string}
     */
    #audioNote = ''

    /**
     * The problems found in the lyrics.
     *
     * @type {Object}
     */
    #checks = { errors: [], warnings: [] }

    /**
     * The row element of each line keyed by the line's id.
     *
     * @type {Map}
     */
    #rows = new Map()

    /**
     * The ids of the lines being sung.
     *
     * @type {Set<string>}
     */
    #sungIDs = new Set()

    /**
     * The draft waiting to be restored.
     *
     * @type {Object|null}
     */
    #pendingDraft = null

    /**
     * The timer saving the draft.
     *
     * @type {number}
     */
    #saveTimer = 0

    /**
     * The timer keeping the draft on the server.
     *
     * @type {number}
     */
    #serverSaveTimer = 0

    /**
     * The draft last sent to the server.
     *
     * @type {string|null}
     */
    #serverDraftPayload = null

    /**
     * When the server last kept the draft, in milliseconds.
     *
     * @type {number}
     */
    #serverSavedAt = 0

    /**
     * The latest request changing the draft on the server.
     *
     * @type {Promise<*>}
     */
    #serverDraftRequest = Promise.resolve()

    /**
     * The timer searching Apple Music.
     *
     * @type {number}
     */
    #searchTimer = 0

    /**
     * The number of the latest search.
     *
     * @type {number}
     */
    #searchNumber = 0

    /**
     * The playback loop's animation frame handle.
     *
     * @type {number}
     */
    #frame = 0

    /**
     * Whether the lines changed since they were loaded.
     *
     * @type {boolean}
     */
    #hasEdits = false

    /**
     * Whether the lines are being loaded.
     *
     * @type {boolean}
     */
    #isLoading = false

    /**
     * The bound handlers removed when the editor goes away.
     *
     * @type {Object}
     */
    #handlers = {}

    // MARK: - Initializers
    constructor() {
        this.#timeline = new CueTimeline({
            retime: (line, previousBeginMs, previousEndMs, change) => this.#retime(line, previousBeginMs, previousEndMs, change),
            keepsLength: (line) => line.words.length > 0,
            onChange: (kind) => this.#onTimelineChange(kind),
        })

        this.#filePlayback.onChange(() => this.#onPlaybackChange())
        this.#musicPlayback.onChange(() => this.#onPlaybackChange())

        window.addEventListener('lyrics-file-read', (event) => this.#root && this.#loadDocument(event.detail?.document ?? null))
        window.addEventListener('lyrics-file-failed', (event) => this.#root && this.#showStartError(event.detail?.message ?? ''))
        window.addEventListener('lyrics-sent', () => this.#root && this.#deleteDraft())
        document.addEventListener('livewire:navigated', () => this.#mount())
        document.addEventListener('livewire:navigating', () => this.#unmount())

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => this.#mount(), { once: true })
        } else {
            this.#mount()
        }
    }

    // MARK: - Accessors
    /**
     * The Livewire component the editor sends to.
     *
     * @returns {Object|null}
     */
    get #wire() {
        const element = this.#root?.closest('[wire\\:id]')

        return element ? window.Livewire?.find(element.getAttribute('wire:id')) ?? null : null
    }

    /**
     * Waits for the Livewire component the editor sends to.
     *
     * @returns {Promise<Object|null>}
     */
    async #readyWire() {
        for (let attempt = 0; attempt < 50 && this.#root && !this.#wire; attempt++) {
            await new Promise((resolve) => setTimeout(resolve, 100))
        }

        return this.#wire
    }

    /**
     * The player of the picked source.
     *
     * @returns {FilePlayback|MusicKitPlayback}
     */
    get #playback() {
        return this.#source === 'file' ? this.#filePlayback : this.#musicPlayback
    }

    /**
     * The lines in order.
     *
     * @returns {Object[]}
     */
    get #lines() {
        return this.#timeline.cues
    }

    /**
     * The tap offset in milliseconds.
     *
     * @returns {number}
     */
    get #tapOffsetMs() {
        return Math.max(0, Math.min(1000, parseInt(localStorage.getItem(LyricsEditor.#tapOffsetKey) ?? '0', 10) || 0))
    }

    /**
     * The length of the audio the lyrics are timed against.
     *
     * @returns {number|null}
     */
    get #audioDurationMs() {
        if (this.#source === 'file') {
            return this.#filePlayback.durationMs
        }

        if (this.#musicPlayback.isPreview) {
            return this.#linkedTrack?.durationMs ?? null
        }

        return this.#musicPlayback.durationMs ?? this.#linkedTrack?.durationMs ?? null
    }

    /**
     * The key of this song's draft.
     *
     * @returns {string}
     */
    get #draftKey() {
        return location.pathname
    }

    // MARK: - Lifecycle
    /**
     * Binds to the editor on the page.
     */
    #mount() {
        const root = document.querySelector('[data-lyrics-editor]')

        if (!root || root === this.#root) {
            return
        }

        this.#unmount()
        this.#root = root

        try {
            this.#labels = JSON.parse(root.querySelector('[data-lyrics-editor-labels]')?.textContent || '{}')
        } catch {
            this.#labels = {}
        }

        this.#isReadOnly = false
        this.#savedAppleMusicID = root.dataset.appleMusicId || ''
        this.#musicPlayback.songID = this.#savedAppleMusicID
        this.#linkedTrack = null
        this.#source = 'apple-music'
        this.#language = ''
        this.#agents = []
        this.#leadingSilenceMs = null
        this.#syncMode = 'lines'
        this.#wordIndex = 0
        this.#wordLineID = null
        this.#holding = null
        this.#tappedWord = null
        this.#audioAnalysis = null
        this.#analysisState = 'none'
        this.#tracks = []
        this.#timelineView = this.#makeTimelineView()
        this.#rows = new Map()
        this.#sungIDs = new Set()
        this.#quietly(() => this.#timeline.load([], false))
        this.#element('[data-lyrics-editor-tap-offset]').value = String(this.#tapOffsetMs)

        if (Shortcuts.isMac) {
            root.querySelectorAll('[data-lyrics-editor-key="control"]').forEach((key) => key.textContent = '⌘')
            root.querySelectorAll('[data-lyrics-editor-key="alt"]').forEach((key) => key.textContent = '⌥')
        }

        this.#bindEvents()
        this.#loadLinkedTrack()
        this.#computeChecks()
        this.#renderAll()
        this.#restoreOrStart()
    }

    /**
     * Lets go of the editor when the page changes.
     */
    #unmount() {
        if (!this.#root) {
            return
        }

        this.#saveDraftNow(true)
        this.#filePlayback.unload()
        this.#musicPlayback.stop()
        this.#timelineView?.destroy()
        this.#timelineView = null
        this.#audioAnalysis = null
        cancelAnimationFrame(this.#frame)
        clearTimeout(this.#searchTimer)
        window.removeEventListener('keydown', this.#handlers.keydown)
        window.removeEventListener('keyup', this.#handlers.keyup)
        window.removeEventListener('blur', this.#handlers.blur)
        window.removeEventListener('pagehide', this.#handlers.pagehide)
        document.removeEventListener('visibilitychange', this.#handlers.visibilitychange)
        this.#handlers = {}
        this.#root = null
    }

    /**
     * Listens to the editor's controls and the keyboard.
     */
    #bindEvents() {
        const root = this.#root

        root.addEventListener('click', (event) => this.#onClick(event))
        root.addEventListener('dblclick', (event) => this.#onDoubleClick(event))
        root.addEventListener('input', (event) => this.#onInput(event))
        root.addEventListener('change', (event) => this.#onFieldChange(event))
        root.addEventListener('focusin', (event) => this.#onFocusIn(event))
        root.addEventListener('pointerdown', (event) => this.#onHoldButton(event, true))
        root.addEventListener('pointerup', (event) => this.#onHoldButton(event, false))
        root.addEventListener('pointercancel', (event) => this.#onHoldButton(event, false))

        this.#handlers = {
            keydown: (event) => this.#onKeyDown(event),
            keyup: (event) => this.#holding && Shortcuts.isHoldRelease(event) && this.#holdEnd(),
            blur: () => this.#holding && this.#holdEnd(),
            pagehide: () => this.#saveDraftNow(true),
            visibilitychange: () => document.visibilityState === 'hidden' && this.#saveDraftNow(true),
        }

        window.addEventListener('keyup', this.#handlers.keyup)
        window.addEventListener('blur', this.#handlers.blur)
        window.addEventListener('keydown', this.#handlers.keydown)
        window.addEventListener('pagehide', this.#handlers.pagehide)
        document.addEventListener('visibilitychange', this.#handlers.visibilitychange)
    }

    /**
     * Runs changes that come from loading without counting them as edits.
     *
     * @param {Function} change - the change
     */
    #quietly(change) {
        this.#isLoading = true

        try {
            change()
        } finally {
            this.#isLoading = false
        }
    }

    // MARK: - Events
    /**
     * Handles clicks on buttons, rows, options and results.
     *
     * @param {MouseEvent} event - the click
     */
    #onClick(event) {
        const row = event.target.closest('[data-lyrics-editor-row]')

        if (row) {
            const index = this.#lines.findIndex((line) => this.#rows.get(line.id) === row)
            this.#timeline.select(index, { extend: event.shiftKey, toggle: Shortcuts.isMac ? event.metaKey : event.ctrlKey })
            this.#element('[data-lyrics-editor-rows]').focus({ preventScroll: true })
            return
        }

        const segment = event.target.closest('[data-segment]')

        if (segment) {
            this.#onSegment(segment)
            return
        }

        const check = event.target.closest('[data-check-index]')

        if (check) {
            this.#timeline.select(parseInt(check.dataset.checkIndex, 10))
            this.#element('[data-lyrics-editor-rows]').focus({ preventScroll: true })
            return
        }

        const start = event.target.closest('[data-lyrics-editor-start]')

        if (start) {
            this.#startFrom(start)
            return
        }

        const chip = event.target.closest('[data-word-chip]')

        if (chip) {
            this.#selectWord(parseInt(chip.dataset.wordIndex, 10))
            return
        }

        const copySource = event.target.closest('[data-lyrics-editor-copy-from]')

        if (copySource) {
            this.#copyTimesFrom(copySource.dataset.language)
            return
        }

        const result = event.target.closest('[data-result-index]')

        if (result) {
            this.#linkTrack(this.#searchResults[parseInt(result.dataset.resultIndex, 10)])
            return
        }

        const removeTrack = event.target.closest('[data-track-remove]')

        if (removeTrack) {
            const track = removeTrack.closest('[data-track]')
            this.#removeTrack(track.dataset.trackKind, track.dataset.trackLanguage)
            return
        }

        const removeAgent = event.target.closest('[data-agent-remove]')

        if (removeAgent) {
            this.#removeAgent(removeAgent.closest('[data-agent-key]').dataset.agentKey)
            return
        }

        const action = event.target.closest('[data-lyrics-editor-action]')

        if (action && !action.disabled) {
            this.#perform(action.dataset.lyricsEditorAction)
        }
    }

    /**
     * Plays a line when its row is double-clicked.
     *
     * @param {MouseEvent} event - the double click
     */
    #onDoubleClick(event) {
        if (event.target.closest('[data-lyrics-editor-row]')) {
            this.#perform('play-line')
        }
    }

    /**
     * Applies typing as it happens.
     *
     * @param {InputEvent} event - the input
     */
    #onInput(event) {
        const field = event.target

        if (field.matches('[data-lyrics-editor-field="text"]')) {
            this.#setText(field.value)
        } else if (field.matches('[data-lyrics-editor-search-input]')) {
            clearTimeout(this.#searchTimer)
            this.#searchTimer = setTimeout(() => this.#search(field.value), 350)
        } else if (field.matches('[data-lyrics-editor-seek]') && this.#source === 'file') {
            this.#playback.seek(Number(field.value))
        } else if (field.matches('[data-agent-name]')) {
            this.#renameAgent(field.closest('[data-agent-key]').dataset.agentKey, field.value)
        } else if (field.matches('[data-track-input]')) {
            const track = field.closest('[data-track]')
            this.#setTrackText(track.dataset.trackKind, track.dataset.trackLanguage, field.value)
        } else if (field.matches('[data-lyrics-editor-find-query]')) {
            this.#renderFindActions()
        }
    }

    /**
     * Enables the Find and Replace actions once there's something to find.
     */
    #renderFindActions() {
        const isEmpty = this.#element('[data-lyrics-editor-find-query]').value === ''
        this.#element('[data-lyrics-editor-action="find-next"]').disabled = isEmpty
        this.#element('[data-lyrics-editor-action="replace"]').disabled = isEmpty || this.#isReadOnly
        this.#element('[data-lyrics-editor-action="replace-all"]').disabled = isEmpty || this.#isReadOnly
    }

    /**
     * Applies a changed field.
     *
     * @param {Event} event - the change
     */
    #onFieldChange(event) {
        const field = event.target

        if (field.matches('[data-lyrics-editor-field="begin"], [data-lyrics-editor-field="end"]')) {
            this.#setTimeFromField(field)
        } else if (field.matches('[data-lyrics-editor-field="agent"], [data-lyrics-editor-field="songPart"]')) {
            this.#setLineValue(field.dataset.lyricsEditorField, field.value || null)
        } else if (field.matches('[data-lyrics-editor-language]')) {
            this.#language = field.value
            this.#onEdited()
        } else if (field.matches('[data-lyrics-editor-seek]')) {
            this.#playback.seek(Number(field.value))
        } else if (field.matches('[data-lyrics-editor-rate]')) {
            this.#filePlayback.rate = Number(field.value) || 1
        } else if (field.matches('[data-lyrics-editor-tap-offset]')) {
            const offset = Math.max(0, Math.min(1000, parseInt(field.value, 10) || 0))
            localStorage.setItem(LyricsEditor.#tapOffsetKey, String(offset))
            field.value = String(offset)
        } else if (field.matches('[data-lyrics-editor-audio-input]')) {
            this.#loadAudioFile(field.files?.[0] ?? null)
            field.value = ''
        } else if (field.matches('[data-lyrics-editor-import-input]')) {
            this.#importFile(field.files?.[0] ?? null)
            field.value = ''
        } else if (field.matches('[data-agent-type]')) {
            this.#setAgentType(field.closest('[data-agent-key]').dataset.agentKey, field.value)
        } else if (field.matches('[data-agent-artist]')) {
            this.#linkAgentArtist(field)
        } else if (field.matches('[data-lyrics-editor-word-background]')) {
            this.#setWordValue('background', field.checked)
        } else if (field.matches('[data-lyrics-editor-jump]')) {
            this.#jumpToPart(field.value)
            field.value = ''
        }
    }

    /**
     * Starts or ends holding the Hold for Each Word button.
     *
     * @param {PointerEvent} event - the press or release
     * @param {boolean} isPress - whether the button was pressed
     */
    #onHoldButton(event, isPress) {
        if (isPress && event.target.closest('[data-lyrics-editor-calibrate-tap]') && this.#calibration.isRunning) {
            event.preventDefault()
            this.#calibration.tap()
            return
        }

        const button = event.target.closest('[data-lyrics-editor-hold]')

        if (!button || button.disabled) {
            return
        }

        event.preventDefault()

        if (isPress) {
            button.setPointerCapture(event.pointerId)
            this.#holdBegin()
        } else if (this.#holding) {
            this.#holdEnd()
        }
    }

    /**
     * Clears a time field's warning once it gets focus.
     *
     * @param {FocusEvent} event - the focus
     */
    #onFocusIn(event) {
        if (event.target.matches('[data-lyrics-editor-field="begin"], [data-lyrics-editor-field="end"]')) {
            event.target.setCustomValidity('')
        }
    }

    /**
     * Runs the shortcut of a key press.
     *
     * @param {KeyboardEvent} event - the key press
     */
    #onKeyDown(event) {
        if (!this.#root?.isConnected || event.defaultPrevented) {
            return
        }

        if (document.querySelector('[data-lyrics-root] [data-lyrics]')) {
            if (event.code === 'Space') {
                event.preventDefault()
                this.#playback.toggle()
            } else if (event.key === 'F8') {
                event.preventDefault()
                document.querySelector('[data-lyrics-close]')?.click()
            }

            return
        }

        if (this.#calibration.isRunning && (event.key.toLowerCase() === 'j' || event.code === 'Space')) {
            event.preventDefault()

            if (!event.repeat) {
                this.#calibration.tap()
            }

            return
        }

        if (event.key === 'Enter' && !event.isComposing && event.target instanceof HTMLElement && event.target.matches('[data-lyrics-editor-find-query], [data-lyrics-editor-find-replacement]')) {
            event.preventDefault()
            this.#findNext()
            return
        }

        if (DialogStack.isOpen) {
            return
        }

        const target = event.target
        const isInEditor = target === document.body || this.#root.contains(target)
        const isTyping = target instanceof HTMLElement && target.matches('input, textarea, select, [contenteditable]')

        if (!isInEditor) {
            return
        }

        const action = Shortcuts.actionFor(event, isTyping)

        if (action === null) {
            return
        }

        event.preventDefault()

        if (this.#syncMode === 'words' && action === 'tap') {
            if (!event.repeat && !this.#holding) {
                this.#holdBegin()
            }

            return
        }

        this.#perform(action, target)
    }

    /**
     * Picks a segment of a segmented control.
     *
     * @param {HTMLElement} segment - the clicked segment
     */
    #onSegment(segment) {
        const control = segment.closest('[role="radiogroup"]')
        control.querySelectorAll('[data-segment]').forEach((button) => button.setAttribute('aria-checked', button === segment ? 'true' : 'false'))

        if (control.matches('[data-lyrics-editor-source]')) {
            this.#playback.stop()
            this.#source = segment.dataset.segment
            this.#renderAudio()
            this.#renderTimeline()
        } else if (control.matches('[data-lyrics-editor-timeline-mode]')) {
            this.#timelineView?.setMode(segment.dataset.segment)
        } else if (control.matches('[data-lyrics-editor-mode]')) {
            this.#syncMode = segment.dataset.segment
            this.#renderWords()
        }
    }

    /**
     * Updates everything that shows the lines.
     *
     * @param {string} kind - the kind of change
     */
    #onTimelineChange(kind) {
        if (!this.#root) {
            return
        }

        if (kind === 'edit') {
            this.#onEdited()
            return
        }

        this.#renderRows()
        this.#renderEditBox()
        this.#scrollToCurrent()
        this.#timelineView?.reveal(this.#timeline.current)
    }

    /**
     * Updates the editor after the lyrics change.
     */
    #onEdited() {
        this.#computeChecks()
        this.#renderAll()
        this.#scrollToCurrent()

        if (!this.#isLoading) {
            this.#markEdited()
        }
    }

    /**
     * Marks the lyrics as changed and saves the draft soon.
     */
    #markEdited() {
        this.#hasEdits = true
        this.#renderReviewButton()
        clearTimeout(this.#saveTimer)
        this.#saveTimer = setTimeout(() => this.#saveDraftNow(), 1000)
    }

    /**
     * Enables Review Changes once there are changed lines without errors.
     */
    #renderReviewButton() {
        this.#element('[data-lyrics-editor-action="review"]').disabled = !this.#canReview
    }

    /**
     * Whether there are changed lines without errors to review.
     *
     * @returns {boolean}
     */
    get #canReview() {
        return !this.#isReadOnly && this.#hasEdits && this.#lines.length > 0 && this.#checks.errors.length === 0
    }

    /**
     * Updates the transport after playback changes.
     */
    #onPlaybackChange() {
        if (!this.#root) {
            return
        }

        this.#renderAudio()
        cancelAnimationFrame(this.#frame)

        const tick = () => {
            this.#renderPosition()

            if (this.#playback.isPlaying) {
                this.#frame = requestAnimationFrame(tick)
            }
        }

        tick()
    }

    // MARK: - Actions
    /**
     * Runs an action from a button or shortcut.
     *
     * @param {string} action - the action's name
     * @param {HTMLElement|null} target - the focused element
     */
    #perform(action, target = null) {
        if (this.#isReadOnly && !LyricsEditor.#readOnlyActions.has(action)) {
            return
        }

        const current = this.#timeline.current
        const time = () => Math.max(0, this.#playback.positionMs() - (this.#playback.isPlaying ? this.#tapOffsetMs : 0))
        const nudge = (isLarge) => isLarge ? LyricsEditor.#largeNudgeMs : LyricsEditor.#nudgeMs
        const wordNudge = LyricsEditor.#wordNudges[action]

        if (this.#syncMode === 'words' && wordNudge && current?.words.length > 0) {
            return this.#nudgeWord(wordNudge[0], wordNudge[1] * nudge(wordNudge[2]))
        }

        switch (action) {
            case 'previous-word':
                return this.#selectWord(this.#wordIndex - 1)
            case 'next-word':
                return this.#selectWord(this.#wordIndex + 1)
            case 'split-spaces':
                return this.#splitWords('spaces')
            case 'split-words':
                return this.#splitWords('words')
            case 'split-characters':
                return this.#splitWords('characters')
            case 'clear-words':
                return this.#clearWords()
            case 'merge-word':
                return this.#mergeWord()
            case 'split-word':
                return this.#splitWord()
            case 'copy-times':
                this.#element('[data-lyrics-editor-copy-error]').textContent = ''
                return this.#openDialog('lyrics-editor-copy')
            case 'add-track':
                return this.#addTrack()
            case 'play-selection':
                return this.#playback.isPlaying ? this.#playback.stop() : this.#playSelection()
            case 'play-line':
                return current?.beginMs != null && this.#playback.playRange(current.beginMs, current.endMs)
            case 'toggle':
                return this.#playback.toggle()
            case 'stop':
                return this.#playback.stop()
            case 'play-before':
                return current?.beginMs != null && this.#playback.playRange(current.beginMs - LyricsEditor.#edgeMs, current.beginMs)
            case 'play-after':
                return current?.endMs != null && this.#playback.playRange(current.endMs, current.endMs + LyricsEditor.#edgeMs)
            case 'play-begin':
                return current?.beginMs != null && this.#playback.playRange(current.beginMs, Math.min(current.beginMs + LyricsEditor.#edgeMs, current.endMs ?? Infinity))
            case 'play-end':
                return current?.endMs != null && this.#playback.playRange(Math.max(current.endMs - LyricsEditor.#edgeMs, current.beginMs ?? 0), current.endMs)
            case 'play-to-end':
                return this.#playback.playRange(current?.beginMs ?? this.#playback.positionMs(), null)
            case 'previous':
                return this.#timeline.step(-1)
            case 'next':
            case 'commit':
                return this.#timeline.step(1)
            case 'select-previous':
                return this.#timeline.step(-1, true)
            case 'select-next':
                return this.#timeline.step(1, true)
            case 'select-all':
                return this.#timeline.selectAll()
            case 'commit-text':
                return this.#commitField(target)
            case 'insert-after':
                return this.#insertLine(1)
            case 'insert-before':
                return this.#insertLine(0)
            case 'leave-field':
                target?.blur()
                return this.#element('[data-lyrics-editor-rows]').focus({ preventScroll: true })
            case 'lead-in':
                return this.#timeline.moveStarts(-LyricsEditor.#leadInMs)
            case 'lead-out':
                return this.#timeline.moveEnds(LyricsEditor.#leadOutMs)
            case 'start-earlier':
            case 'start-earlier-more':
                return this.#timeline.moveStarts(-nudge(action.endsWith('more')))
            case 'start-later':
            case 'start-later-more':
                return this.#timeline.moveStarts(nudge(action.endsWith('more')))
            case 'end-earlier':
            case 'end-earlier-more':
                return this.#timeline.moveEnds(-nudge(action.endsWith('more')))
            case 'end-later':
            case 'end-later-more':
                return this.#timeline.moveEnds(nudge(action.endsWith('more')))
            case 'end-earlier-following':
                return this.#timeline.moveEnds(-LyricsEditor.#nudgeMs, true)
            case 'end-later-following':
                return this.#timeline.moveEnds(LyricsEditor.#nudgeMs, true)
            case 'tap':
                return this.#playback.isReady && this.#timeline.tap(this.#snapStart(time()))
            case 'end-here':
                return this.#playback.isReady && this.#timeline.endAt(time())
            case 'set-start':
                return this.#playback.isReady && this.#timeline.startCurrentAt(this.#snapStart(time()))
            case 'zoom-in':
                return this.#timelineView?.zoom(1.5)
            case 'zoom-out':
                return this.#timelineView?.zoom(1 / 1.5)
            case 'set-end':
                return this.#playback.isReady && current?.beginMs != null && time() > current.beginMs && this.#timeline.setTimes(this.#timeline.currentIndex, current.beginMs, time())
            case 'undo':
                return this.#timeline.undo()
            case 'redo':
                return this.#timeline.redo()
            case 'delete':
                return this.#deleteLines()
            case 'duplicate':
                return this.#duplicateLine()
            case 'move-up':
                return this.#moveLine(-1)
            case 'move-down':
                return this.#moveLine(1)
            case 'split':
                return this.#splitLine()
            case 'merge':
                return this.#joinLine()
            case 'save':
                return this.#saveDraftNow(true)
            case 'help':
                return this.#openDialog('lyrics-editor-shortcuts')
            case 'preview':
                return this.#openPreview()
            case 'start':
                this.#showStartError('')
                return this.#openDialog('lyrics-editor-start')
            case 'shift-times':
                this.#element('[data-lyrics-editor-shift-error]').textContent = ''
                return this.#openDialog('lyrics-editor-shift')
            case 'apply-shift':
                return this.#applyShift()
            case 'close-gaps':
                this.#element('[data-lyrics-editor-gaps-error]').textContent = ''
                return this.#openDialog('lyrics-editor-gaps')
            case 'apply-gaps':
                return this.#applyCloseGaps()
            case 'calibrate':
                this.#calibration.stop()
                this.#calibratedMs = null
                this.#element('[data-lyrics-editor-calibrate-status]').textContent = ''
                this.#element('[data-lyrics-editor-calibrate-tap]').disabled = true
                this.#element('[data-lyrics-editor-action="calibrate-use"]').disabled = true
                return this.#openDialog('lyrics-editor-calibrate')
            case 'calibrate-start':
                return this.#startCalibration()
            case 'calibrate-use':
                return this.#useCalibration()
            case 'find':
                this.#element('[data-lyrics-editor-find-status]').textContent = ''
                this.#renderFindActions()
                this.#openDialog('lyrics-editor-find')
                return requestAnimationFrame(() => this.#element('[data-lyrics-editor-find-query]')?.select())
            case 'find-next':
                return this.#findNext()
            case 'replace':
                return this.#replaceCurrent()
            case 'replace-all':
                return this.#replaceAll()
            case 'use-pasted':
                return this.#usePastedText()
            case 'search':
                return this.#openSearch()
            case 'pick-audio':
                return this.#element('[data-lyrics-editor-audio-input]').click()
            case 'add-agent':
                return this.#addAgent()
            case 'restore-draft':
                return this.#restoreDraft()
            case 'discard-draft':
                return this.#discardDraft()
            case 'review':
                return this.#canReview && this.#review()
        }
    }

    /**
     * Plays from the first selected line's start to the last one's end.
     */
    #playSelection() {
        const timed = this.#timeline.selectedIndices.map((index) => this.#lines[index]).filter((line) => line.beginMs !== null && line.endMs !== null)

        if (timed.length === 0) {
            this.#playback.toggle()
            return
        }

        this.#playback.playRange(Math.min(...timed.map((line) => line.beginMs)), Math.max(...timed.map((line) => line.endMs)))
    }

    /**
     * Applies the focused field and goes to the next line.
     *
     * @param {HTMLElement|null} field - the focused field
     */
    #commitField(field) {
        if (field?.matches('[data-lyrics-editor-new-agent]')) {
            this.#addAgent()
            return
        }

        if (field?.matches('[data-track-input]')) {
            const track = field.closest('[data-track]')
            field.blur()
            this.#timeline.step(1)
            const next = this.#element(`[data-track][data-track-kind="${track.dataset.trackKind}"][data-track-language="${CSS.escape(track.dataset.trackLanguage)}"] [data-track-input]`)
            next?.focus()
            next?.select()
            return
        }

        if (!field?.matches('[data-lyrics-editor-field]')) {
            return
        }

        if (field.matches('[data-lyrics-editor-field="begin"], [data-lyrics-editor-field="end"]') && !this.#setTimeFromField(field)) {
            return
        }

        field.blur()

        if (this.#timeline.currentIndex === this.#lines.length - 1) {
            this.#insertLine(1)
        } else {
            this.#timeline.step(1)
        }

        field.focus()
        field.select?.()
    }

    // MARK: - Lines
    /**
     * Returns a new empty line.
     *
     * @param {Object} values - the values to start with
     *
     * @returns {Object}
     */
    #newLine(values = {}) {
        return {
            id: this.#timeline.newID(),
            beginMs: null,
            endMs: null,
            text: '',
            agent: null,
            songPart: null,
            words: [],
            translations: [],
            transliterations: [],
            wordsDropped: false,
            ...values,
        }
    }

    /**
     * Adds an empty line before or after the one being edited and types in it.
     *
     * @param {number} offset - 0 for before and 1 for after
     */
    #insertLine(offset) {
        const current = this.#timeline.current
        const line = this.#newLine({ agent: current?.agent ?? null, songPart: current?.songPart ?? null })
        const index = current ? this.#timeline.currentIndex + offset : this.#lines.length

        this.#timeline.edit((lines) => lines.splice(index, 0, line))
        this.#timeline.select(index)
        this.#element('[data-lyrics-editor-field="text"]').focus()
    }

    /**
     * Deletes the selected lines.
     */
    #deleteLines() {
        const indices = this.#timeline.selectedIndices

        if (indices.length === 0) {
            return
        }

        const ids = new Set(indices.map((index) => this.#lines[index].id))
        this.#timeline.edit((lines) => {
            for (let index = lines.length - 1; index >= 0; index--) {
                if (ids.has(lines[index].id)) {
                    lines.splice(index, 1)
                }
            }
        })

        if (this.#lines.length > 0) {
            this.#timeline.select(Math.min(indices[0], this.#lines.length - 1))
        }
    }

    /**
     * Adds a copy of the line being edited after it.
     */
    #duplicateLine() {
        const current = this.#timeline.current

        if (!current) {
            return
        }

        const index = this.#timeline.currentIndex + 1
        this.#timeline.edit((lines) => lines.splice(index, 0, { ...structuredClone(current), id: this.#timeline.newID() }))
        this.#timeline.select(index)
    }

    /**
     * Moves the line being edited up or down.
     *
     * @param {number} delta - -1 for up and 1 for down
     */
    #moveLine(delta) {
        const index = this.#timeline.currentIndex
        const target = index + delta

        if (index < 0 || target < 0 || target >= this.#lines.length) {
            return
        }

        this.#timeline.edit((lines) => lines.splice(target, 0, lines.splice(index, 1)[0]))
        this.#timeline.select(target)
    }

    /**
     * Splits the line being edited at the text cursor.
     */
    #splitLine() {
        const current = this.#timeline.current
        const field = this.#element('[data-lyrics-editor-field="text"]')

        if (!current) {
            return
        }

        const cursor = document.activeElement === field ? field.selectionStart ?? current.text.length : Math.ceil(current.text.length / 2)
        const [first, second] = [current.text.slice(0, cursor).trim(), current.text.slice(cursor).trim()]

        if (first === '' || second === '') {
            return
        }

        const index = this.#timeline.currentIndex
        const middleMs = current.beginMs !== null && current.endMs !== null
            ? Math.round(current.beginMs + (current.endMs - current.beginMs) * (first.length / (first.length + second.length)))
            : null

        this.#timeline.edit((lines) => {
            const line = lines[index]
            const rest = this.#newLine({ text: second, agent: line.agent, songPart: line.songPart, beginMs: middleMs, endMs: middleMs === null ? null : line.endMs })
            line.text = first
            line.endMs = middleMs === null ? line.endMs : middleMs
            line.wordsDropped = line.wordsDropped || line.words.length > 0
            line.words = []
            line.transliterations = line.transliterations.map((track) => ({ ...track, words: [] }))
            lines.splice(index + 1, 0, rest)
        })
        this.#timeline.select(index + 1)
    }

    /**
     * Joins the line being edited with the line after it.
     */
    #joinLine() {
        const index = this.#timeline.currentIndex
        const next = this.#lines[index + 1]

        if (index < 0 || !next) {
            return
        }

        this.#timeline.edit((lines) => {
            const line = lines[index]
            line.text = (line.text + ' ' + next.text).trim()
            line.endMs = next.endMs ?? line.endMs
            line.beginMs = line.beginMs ?? next.beginMs
            line.wordsDropped = line.wordsDropped || line.words.length > 0 || next.words.length > 0
            line.words = []
            line.transliterations = []
            line.translations = []
            lines.splice(index + 1, 1)
        })
    }

    /**
     * Sets the text of the line being edited as it's typed.
     *
     * @param {string} text - the typed text
     */
    #setText(text) {
        const current = this.#timeline.current

        if (!current) {
            return
        }

        this.#timeline.edit(() => {
            if (current.words.length > 0 && text !== current.text) {
                current.words = []
                current.transliterations = current.transliterations.map((track) => ({ ...track, words: [] }))
                current.wordsDropped = true
            }

            current.text = text
        }, 'text-' + current.id)
    }

    /**
     * Sets a value of the line being edited.
     *
     * @param {string} key - the line's property
     * @param {*} value - the new value
     */
    #setLineValue(key, value) {
        const selected = this.#timeline.selectedIndices.map((index) => this.#lines[index]).filter(Boolean)
        const lines = selected.length > 1 ? selected : [this.#timeline.current].filter(Boolean)

        if (lines.some((line) => line[key] !== value)) {
            this.#timeline.edit(() => lines.forEach((line) => line[key] = value))
        }
    }

    /**
     * Selects the next line of a part of the song.
     *
     * @param {string} songPart - the part
     */
    #jumpToPart(songPart) {
        const currentIndex = this.#timeline.currentIndex
        const isStartOfPart = (line, index) => line.songPart === songPart && this.#lines[index - 1]?.songPart !== songPart
        const after = this.#lines.findIndex((line, index) => index > currentIndex && isStartOfPart(line, index))
        const index = after >= 0 ? after : this.#lines.findIndex(isStartOfPart)

        if (index >= 0) {
            this.#timeline.select(index)
            this.#element('[data-lyrics-editor-rows]').focus({ preventScroll: true })
        }
    }

    // MARK: - Translations
    /**
     * The list of a line that holds a kind of track.
     *
     * @param {string} kind - translation or transliteration
     *
     * @returns {string}
     */
    #trackList(kind) {
        return kind === 'transliteration' ? 'transliterations' : 'translations'
    }

    /**
     * Adds the translation or romanization picked above the tracks.
     */
    #addTrack() {
        const kind = this.#element('[data-lyrics-editor-track-kind]').value
        const picked = this.#element('[data-lyrics-editor-track-language]').value
        const language = kind === 'transliteration' ? picked + '-Latn' : picked

        if (!picked || this.#tracks.some((track) => track.kind === kind && track.language === language)) {
            return
        }

        this.#tracks = [...this.#tracks, { kind, language }]
        this.#renderTracks()
        this.#element(`[data-track][data-track-kind="${kind}"][data-track-language="${CSS.escape(language)}"] [data-track-input]`)?.focus()
    }

    /**
     * Removes a translation or romanization from every line.
     *
     * @param {string} kind - translation or transliteration
     * @param {string} language - the track's language
     */
    #removeTrack(kind, language) {
        const list = this.#trackList(kind)
        this.#tracks = this.#tracks.filter((track) => track.kind !== kind || track.language !== language)

        if (this.#lines.some((line) => line[list].some((track) => track.language === language))) {
            this.#timeline.edit((lines) => lines.forEach((line) => line[list] = line[list].filter((track) => track.language !== language)))
        } else {
            this.#renderTracks()
        }
    }

    /**
     * Sets the text of a track on the line being edited.
     *
     * @param {string} kind - translation or transliteration
     * @param {string} language - the track's language
     * @param {string} text - the typed text
     */
    #setTrackText(kind, language, text) {
        const current = this.#timeline.current

        if (!current) {
            return
        }

        const list = this.#trackList(kind)

        this.#timeline.edit(() => {
            const others = current[list].filter((track) => track.language !== language)
            const existing = current[list].find((track) => track.language === language)
            const words = existing && existing.text === text ? existing.words ?? [] : []
            const track = kind === 'transliteration' ? { language, text, words } : { language, text }
            current[list] = text === '' ? others : [...others, track]
        }, `track-${current.id}-${kind}-${language}`)
    }

    /**
     * Updates the fields of the tracks.
     */
    #renderTracks() {
        const container = this.#element('[data-lyrics-editor-tracks]')

        if (!container) {
            return
        }

        const current = this.#timeline.current
        const present = this.#lines.flatMap((line) => [
            ...line.translations.map((track) => ({ kind: 'translation', language: track.language })),
            ...line.transliterations.map((track) => ({ kind: 'transliteration', language: track.language })),
        ])

        for (const track of present) {
            if (!this.#tracks.some((known) => known.kind === track.kind && known.language === track.language)) {
                this.#tracks = [...this.#tracks, track]
            }
        }

        const languageName = (language) => {
            const base = language.replace(/-Latn$/, '')
            return this.#element(`[data-lyrics-editor-track-language] option[value="${CSS.escape(base)}"]`)?.textContent ?? language
        }
        const existing = new Map([...container.querySelectorAll('[data-track]')].map((row) => [row.dataset.trackKind + '|' + row.dataset.trackLanguage, row]))
        const rows = this.#tracks.map((track) => {
            const key = track.kind + '|' + track.language
            const row = existing.get(key) ?? this.#clone('[data-lyrics-editor-track-template]')
            const input = row.querySelector('[data-track-input]')
            const text = current?.[this.#trackList(track.kind)].find((item) => item.language === track.language)?.text ?? ''
            row.dataset.trackKind = track.kind
            row.dataset.trackLanguage = track.language
            input.lang = track.language
            row.querySelector('[data-track-label]').textContent = (this.#labels[track.kind === 'transliteration' ? 'trackRomanization' : 'trackTranslation'] ?? '').replace(':language', languageName(track.language))
            input.disabled = !current || this.#isReadOnly
            row.querySelector('[data-track-remove]').disabled = this.#isReadOnly

            if (document.activeElement !== input && input.value !== text) {
                input.value = text
            }

            return row
        })
        const empty = this.#element('[data-lyrics-editor-tracks-empty]')
        empty.hidden = rows.length > 0

        if (rows.some((row, index) => container.children[index + 1] !== row) || container.children.length !== rows.length + 1) {
            container.replaceChildren(empty, ...rows)
        }

        this.#element('[data-lyrics-editor-action="add-track"]').disabled = this.#isReadOnly
    }

    /**
     * Enables the parts the lines have in the Jump to Part menu.
     */
    #renderJumpOptions() {
        const select = this.#element('[data-lyrics-editor-jump]')

        if (!select) {
            return
        }

        const parts = new Set(this.#lines.map((line) => line.songPart).filter(Boolean))
        select.querySelectorAll('option[value]:not([value=""])').forEach((option) => option.disabled = !parts.has(option.value))
        select.disabled = parts.size === 0
    }

    /**
     * Applies a typed start or end time.
     *
     * @param {HTMLInputElement} field - the time field
     *
     * @returns {boolean}
     */
    #setTimeFromField(field) {
        const current = this.#timeline.current

        if (!current) {
            return false
        }

        const value = field.value.trim() === '' ? null : TimeFormat.parse(field.value)

        if (field.value.trim() !== '' && value === null) {
            field.setCustomValidity(this.#labels.badTime ?? '')
            field.reportValidity()
            return false
        }

        field.setCustomValidity('')
        const isStart = field.dataset.lyricsEditorField === 'begin'
        this.#timeline.setTimes(this.#timeline.currentIndex, isStart ? value : current.beginMs, isStart ? current.endMs : value)

        return true
    }

    /**
     * Moves or stretches a line's words with its times.
     *
     * @param {Object} line - the line
     * @param {number|null} previousBeginMs - the start before the change
     * @param {number|null} previousEndMs - the end before the change
     * @param {string} change - scale to stretch every word, edges to move only the words at the line's start and end
     */
    #retime(line, previousBeginMs, previousEndMs, change = 'scale') {
        if (![line.words, ...line.transliterations.map((track) => track.words)].some((words) => words.length > 0)) {
            return
        }

        if (line.beginMs === null || line.endMs === null) {
            line.words = []
            line.transliterations = line.transliterations.map((track) => ({ ...track, words: [] }))
            line.wordsDropped = true
            return
        }

        if (change === 'edges') {
            const moveEdges = (words) => words.map((word) => ({
                ...word,
                beginMs: word.beginMs === previousBeginMs ? line.beginMs : word.beginMs,
                endMs: word.endMs === previousEndMs ? line.endMs : word.endMs,
            }))

            line.words = moveEdges(line.words)
            line.transliterations = line.transliterations.map((track) => ({ ...track, words: moveEdges(track.words) }))
            return
        }

        const hadRange = previousBeginMs !== null && previousEndMs !== null && previousEndMs > previousBeginMs
        const scale = (time) => hadRange
            ? Math.round(line.beginMs + (time - previousBeginMs) * (line.endMs - line.beginMs) / (previousEndMs - previousBeginMs))
            : time
        const adjust = (words) => words.map((word) => {
            if (word.beginMs === null || word.endMs === null) {
                return word
            }

            const beginMs = Math.max(line.beginMs, Math.min(scale(word.beginMs), line.endMs - 1))

            return { ...word, beginMs, endMs: Math.min(line.endMs, Math.max(scale(word.endMs), beginMs + 1)) }
        })

        line.words = adjust(line.words)
        line.transliterations = line.transliterations.map((track) => ({ ...track, words: adjust(track.words) }))
    }

    /**
     * Shifts the lines by the amount in the Shift Times dialog.
     */
    #applyShift() {
        const amount = TimeFormat.parse(this.#element('[data-lyrics-editor-shift-amount]').value)
        const direction = this.#element('[data-lyrics-editor-shift-direction] [aria-checked="true"]')?.dataset.segment ?? 'later'
        const scope = this.#element('[data-lyrics-editor-shift-lines] [aria-checked="true"]')?.dataset.segment ?? 'all'

        if (amount === null) {
            this.#element('[data-lyrics-editor-shift-error]').textContent = this.#labels.badTime ?? ''
            return
        }

        this.#timeline.shift(direction === 'earlier' ? -amount : amount, scope)
        this.#closeDialog('lyrics-editor-shift')
    }

    /**
     * Closes the gaps the Close Gaps dialog describes.
     */
    #applyCloseGaps() {
        const amountField = this.#element('[data-lyrics-editor-gaps-amount]')
        const amount = TimeFormat.parse(amountField.value)
        const meet = this.#element('[data-lyrics-editor-gaps-meet] [aria-checked="true"]')?.dataset.segment ?? 'end'
        const scope = this.#element('[data-lyrics-editor-gaps-lines] [aria-checked="true"]')?.dataset.segment ?? 'all'
        const error = this.#element('[data-lyrics-editor-gaps-error]')

        if (amount === null || amount <= 0) {
            error.textContent = this.#labels.badTime ?? ''
            return
        }

        if (this.#timeline.closeGaps(amount, meet, scope) === 0) {
            error.textContent = (this.#labels.noGaps ?? '').replace(':time', TimeFormat.format(amount))
            return
        }

        this.#closeDialog('lyrics-editor-gaps')
    }

    // MARK: - Tap Calibration
    /**
     * Plays the calibration clicks and shows how late the taps landed.
     */
    async #startCalibration() {
        const status = this.#element('[data-lyrics-editor-calibrate-status]')
        const tapButton = this.#element('[data-lyrics-editor-calibrate-tap]')
        const useButton = this.#element('[data-lyrics-editor-action="calibrate-use"]')

        this.#playback.pause()
        this.#calibratedMs = null
        useButton.disabled = true
        tapButton.disabled = false
        status.textContent = this.#labels.calibrateListen ?? ''

        await this.#calibration.start((delayMs) => {
            tapButton.disabled = true

            if (delayMs === null) {
                status.textContent = this.#labels.calibrateFailed ?? ''
                return
            }

            this.#calibratedMs = Math.max(0, Math.min(1000, delayMs))
            status.textContent = (delayMs < 0 ? this.#labels.calibrateEarly ?? '' : this.#labels.calibrateResult ?? '').replace(':ms', String(Math.abs(delayMs)))
            useButton.disabled = false
        })
    }

    /**
     * Saves the measured tap offset for this device.
     */
    #useCalibration() {
        if (this.#calibratedMs === null) {
            return
        }

        localStorage.setItem(LyricsEditor.#tapOffsetKey, String(this.#calibratedMs))
        this.#element('[data-lyrics-editor-tap-offset]').value = String(this.#calibratedMs)
        this.#closeDialog('lyrics-editor-calibrate')
    }

    // MARK: - Find and Replace
    /**
     * Returns what the Find and Replace dialog looks for, or null when nothing is typed.
     *
     * @returns {{pattern: RegExp, replacement: string, scope: string}|null}
     */
    #findOptions() {
        const query = this.#element('[data-lyrics-editor-find-query]').value
        const status = this.#element('[data-lyrics-editor-find-status]')

        if (query === '') {
            status.textContent = this.#labels.findEmpty ?? ''
            return null
        }

        const matchCase = this.#element('[data-lyrics-editor-find-case]').checked

        return {
            pattern: new RegExp(query.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'), matchCase ? 'gu' : 'giu'),
            replacement: this.#element('[data-lyrics-editor-find-replacement]').value,
            scope: this.#element('[data-lyrics-editor-find-in] [aria-checked="true"]')?.dataset.segment ?? 'lines',
        }
    }

    /**
     * Returns the texts of a line that a search reads.
     *
     * @param {Object} line - the line
     * @param {string} scope - lines, translations or transliterations
     *
     * @returns {string[]}
     */
    #searchedTexts(line, scope) {
        return scope === 'lines' ? [line.text] : line[scope].map((track) => track.text)
    }

    /**
     * Whether a line contains what the dialog looks for.
     *
     * @param {Object} line - the line
     * @param {Object} options - the dialog's options
     *
     * @returns {boolean}
     */
    #lineMatches(line, options) {
        return this.#searchedTexts(line, options.scope).some((text) => {
            options.pattern.lastIndex = 0
            return options.pattern.test(text)
        })
    }

    /**
     * Replaces every match in a text.
     *
     * @param {string} text - the text
     * @param {Object} options - the dialog's options
     *
     * @returns {{text: string, count: number}}
     */
    #replacedText(text, options) {
        let count = 0
        const replaced = text.replace(options.pattern, () => {
            count++
            return options.replacement
        })

        return { text: replaced, count }
    }

    /**
     * Replaces matches in a text and in its timed words.
     *
     * @param {string} text - the text
     * @param {Object[]} words - the text's timed words
     * @param {Object} options - the dialog's options
     *
     * @returns {{text: string, words: Object[]|null, count: number}} words is null when the timing can't be kept
     */
    #replacedWithWords(text, words, options) {
        const { text: replaced, count } = this.#replacedText(text, options)

        if (count === 0 || words.length === 0) {
            return { text: replaced, words, count }
        }

        const owners = []
        const joined = words.map((word, index) => {
            const wordText = word.text + (word.trailingSpace ? ' ' : '')
            owners.push(...Array.from({ length: wordText.length }, () => index))
            return wordText
        }).join('')
        const texts = words.map(() => '')
        let position = 0

        options.pattern.lastIndex = 0

        for (const match of joined.matchAll(options.pattern)) {
            for (; position < match.index; position++) {
                texts[owners[position]] += joined[position]
            }

            texts[owners[match.index] ?? words.length - 1] += options.replacement
            position = match.index + match[0].length
        }

        for (; position < joined.length; position++) {
            texts[owners[position]] += joined[position]
        }

        const timedWords = words.map((word) => ({ ...word }))
        const replacedWords = []

        timedWords.forEach((word, index) => {
            const wordText = texts[index]

            if (wordText.trim() === '') {
                const previous = replacedWords.at(-1)

                if (previous) {
                    previous.endMs = word.endMs
                    previous.trailingSpace = previous.trailingSpace || wordText.endsWith(' ')
                } else if (timedWords[index + 1]) {
                    timedWords[index + 1].beginMs = word.beginMs
                }

                return
            }

            replacedWords.push({ ...word, text: wordText.trimEnd(), trailingSpace: wordText.endsWith(' ') })
        })

        return { text: replaced, words: replacedWords.length > 0 ? replacedWords : null, count }
    }

    /**
     * Replaces the matches in a line.
     *
     * @param {Object} line - the line
     * @param {Object} options - the dialog's options
     *
     * @returns {number} the number of replacements
     */
    #replaceInLine(line, options) {
        const dropWords = () => {
            line.words = []
            line.transliterations = line.transliterations.map((track) => ({ ...track, words: [] }))
            line.wordsDropped = true
        }

        if (options.scope === 'lines') {
            const result = this.#replacedWithWords(line.text, line.words, options)

            if (result.count > 0) {
                line.text = result.text

                if (result.words === null) {
                    dropWords()
                } else {
                    line.words = result.words
                }
            }

            return result.count
        }

        let total = 0

        line[options.scope] = line[options.scope].map((track) => {
            const result = this.#replacedWithWords(track.text, track.words ?? [], options)
            total += result.count

            if (result.count === 0) {
                return track
            }

            return options.scope === 'transliterations' ? { ...track, text: result.text, words: result.words ?? [] } : { ...track, text: result.text }
        }).filter((track) => track.text.trim() !== '')

        return total
    }

    /**
     * Selects the next line containing what the dialog looks for.
     *
     * @returns {boolean} whether a line was found
     */
    #findNext() {
        const options = this.#findOptions()
        const status = this.#element('[data-lyrics-editor-find-status]')
        const lines = this.#lines

        if (options === null) {
            return false
        }

        const start = this.#timeline.currentIndex ?? -1

        for (let step = 1; step <= lines.length; step++) {
            const index = (start + step) % lines.length

            if (this.#lineMatches(lines[index], options)) {
                this.#timeline.select(index)
                this.#scrollToCurrent()
                status.textContent = (this.#labels.findFound ?? '').replace(':number', String(index + 1))
                return true
            }
        }

        status.textContent = this.#labels.findNoMatch ?? ''
        return false
    }

    /**
     * Replaces the matches in the line being edited and moves on to the next match.
     */
    #replaceCurrent() {
        const options = this.#findOptions()
        const current = this.#timeline.current

        if (options === null) {
            return
        }

        if (!current || !this.#lineMatches(current, options)) {
            this.#findNext()
            return
        }

        this.#timeline.edit(() => this.#replaceInLine(current, options))
        this.#findNext()
    }

    /**
     * Replaces every match in the lyrics.
     */
    #replaceAll() {
        const options = this.#findOptions()
        const status = this.#element('[data-lyrics-editor-find-status]')

        if (options === null) {
            return
        }

        const matching = this.#lines.filter((line) => this.#lineMatches(line, options))

        if (matching.length === 0) {
            status.textContent = this.#labels.findNoMatch ?? ''
            return
        }

        let total = 0
        this.#timeline.edit(() => matching.forEach((line) => total += this.#replaceInLine(line, options)))
        status.textContent = total === 1 ? this.#labels.replacedOne ?? '' : (this.#labels.replacedMany ?? '').replace(':count', String(total))
    }

    // MARK: - Words
    /**
     * Returns the playback time a tap stands for.
     *
     * @returns {number}
     */
    #tapTimeMs() {
        return Math.max(0, this.#playback.positionMs() - (this.#playback.isPlaying ? this.#tapOffsetMs : 0))
    }

    /**
     * Switches between syncing lines and words.
     *
     * @param {string} mode - lines or words
     */
    #setSyncMode(mode) {
        this.#syncMode = mode
        this.#element('[data-lyrics-editor-mode]')?.querySelectorAll('[data-segment]').forEach((button) => button.setAttribute('aria-checked', button.dataset.segment === mode ? 'true' : 'false'))
        this.#renderWords()
    }

    /**
     * Picks the first word to sync when the line being edited changes.
     */
    #syncWordState() {
        const current = this.#timeline.current

        if (current?.id === this.#wordLineID) {
            return
        }

        this.#wordLineID = current?.id ?? null
        this.#wordIndex = Math.max(0, current?.words.findIndex((word) => word.beginMs === null) ?? 0)
        this.#tappedWord = null
    }

    /**
     * Selects a word of the line being edited.
     *
     * @param {number} index - the position of the word
     */
    #selectWord(index) {
        const words = this.#timeline.current?.words ?? []

        if (words.length === 0) {
            return
        }

        this.#syncWordState()
        this.#wordIndex = Math.max(0, Math.min(index, words.length - 1))
        this.#tappedWord = null
        this.#renderWords()
    }

    /**
     * Splits the line being edited into words.
     *
     * @param {string} mode - spaces, words or characters
     */
    #splitWords(mode) {
        const current = this.#timeline.current

        if (!current || current.text.trim() === '') {
            return
        }

        const words = WordSplitter.distribute(WordSplitter.split(current.text, mode, this.#language), current.beginMs, current.endMs)
        this.#wordLineID = current.id
        this.#wordIndex = 0
        this.#tappedWord = null
        this.#timeline.edit(() => {
            current.words = words
            current.wordsDropped = false
        })

        if (this.#syncMode !== 'words') {
            this.#setSyncMode('words')
        }
    }

    /**
     * Removes the word timing of the line being edited.
     */
    #clearWords() {
        const current = this.#timeline.current

        if (current?.words.length > 0) {
            this.#timeline.edit(() => {
                current.words = []
                current.wordsDropped = false
            })
        }
    }

    /**
     * Grows a line to hold its words.
     *
     * @param {Object} line - the line
     */
    #fitLine(line) {
        const timed = line.words.filter((word) => word.beginMs !== null && word.endMs !== null)

        if (timed.length === 0) {
            return
        }

        const firstMs = Math.min(...timed.map((word) => word.beginMs))
        const lastMs = Math.max(...timed.map((word) => word.endMs))
        line.beginMs = line.beginMs === null ? firstMs : Math.min(line.beginMs, firstMs)
        line.endMs = line.endMs === null ? lastMs : Math.max(line.endMs, lastMs)
    }

    /**
     * Starts the selected word at the playback time.
     */
    #holdBegin() {
        const current = this.#timeline.current

        if (this.#isReadOnly || !current || current.words.length === 0 || !this.#playback.isReady) {
            return
        }

        this.#syncWordState()

        const index = Math.min(this.#wordIndex, current.words.length - 1)
        const timeMs = this.#snapStart(this.#tapTimeMs())
        const tapped = this.#tappedWord?.lineID === current.id && this.#tappedWord.index === index - 1

        this.#holding = { lineID: current.id, index, pressedAt: performance.now() }
        this.#tappedWord = null
        this.#timeline.edit(() => {
            const word = current.words[index]

            if (tapped) {
                const previous = current.words[index - 1]
                previous.endMs = Math.max(previous.beginMs + 1, timeMs)
            }

            word.beginMs = timeMs
            word.endMs = Math.max(word.endMs ?? 0, timeMs + 1)
            this.#fitLine(current)
        }, `hold-${current.id}-${index}`)
    }

    /**
     * Ends the held word at the playback time and moves to the next one.
     */
    #holdEnd() {
        const holding = this.#holding
        const current = this.#timeline.current
        this.#holding = null

        if (!holding || current?.id !== holding.lineID || !current.words[holding.index]) {
            return
        }

        const isTap = performance.now() - holding.pressedAt < LyricsEditor.#holdTapMs
        const isLast = holding.index === current.words.length - 1
        const timeMs = this.#tapTimeMs()

        this.#timeline.edit(() => {
            const word = current.words[holding.index]
            const lineEndMs = current.endMs !== null && current.endMs > word.beginMs + 1 ? current.endMs : null
            word.endMs = isTap && isLast && lineEndMs !== null ? lineEndMs : Math.max(word.beginMs + 1, timeMs)
            this.#fitLine(current)
        }, `hold-${current.id}-${holding.index}`)

        if (isLast) {
            this.#timeline.step(1)
            return
        }

        this.#tappedWord = isTap ? { lineID: current.id, index: holding.index } : null
        this.#wordIndex = holding.index + 1
        this.#renderWords()
    }

    /**
     * Moves the start or end of the selected word.
     *
     * @param {string} edge - beginMs or endMs
     * @param {number} delta - the change in milliseconds
     */
    #nudgeWord(edge, delta) {
        const current = this.#timeline.current
        this.#syncWordState()
        const index = this.#wordIndex
        const word = current?.words[index]

        if (!word || word.beginMs === null || word.endMs === null) {
            return
        }

        this.#timeline.edit(() => {
            word[edge] = Math.max(0, word[edge] + delta)

            if (word.endMs <= word.beginMs) {
                if (edge === 'beginMs') {
                    word.beginMs = word.endMs - 1
                } else {
                    word.endMs = word.beginMs + 1
                }
            }

            this.#fitLine(current)
        }, `word-${current.id}-${index}-${edge}`)
    }

    /**
     * Sets a value of the selected word.
     *
     * @param {string} key - the word's property
     * @param {*} value - the new value
     */
    #setWordValue(key, value) {
        const current = this.#timeline.current
        const word = current?.words[this.#wordIndex]

        if (word && word[key] !== value) {
            this.#timeline.edit(() => word[key] = value)
        }
    }

    /**
     * Joins the selected word with the word after it.
     */
    #mergeWord() {
        const current = this.#timeline.current
        const index = this.#wordIndex
        const next = current?.words[index + 1]

        if (!next) {
            return
        }

        this.#timeline.edit(() => {
            const word = current.words[index]
            word.text = word.text + (word.trailingSpace ? ' ' : '') + next.text
            word.trailingSpace = next.trailingSpace
            word.beginMs = word.beginMs ?? next.beginMs
            word.endMs = next.endMs ?? word.endMs
            word.background = word.background && next.background
            current.words.splice(index + 1, 1)
        })
    }

    /**
     * Splits the selected word in two.
     */
    #splitWord() {
        const current = this.#timeline.current
        const index = this.#wordIndex
        const word = current?.words[index]
        const graphemes = word ? WordSplitter.split(word.text, 'characters', this.#language).map((piece) => piece.text) : []

        if (graphemes.length < 2) {
            return
        }

        const half = Math.ceil(graphemes.length / 2)
        const middleMs = word.beginMs !== null && word.endMs !== null && word.endMs - word.beginMs > 1
            ? Math.round(word.beginMs + (word.endMs - word.beginMs) * half / graphemes.length)
            : null

        this.#timeline.edit(() => current.words.splice(index, 1,
            { ...word, text: graphemes.slice(0, half).join(''), endMs: middleMs ?? word.endMs, trailingSpace: false },
            { ...word, text: graphemes.slice(half).join(''), beginMs: middleMs ?? word.beginMs },
        ))
    }

    /**
     * Copies the line times of shown lyrics with the same number of lines.
     *
     * @param {string} language - the language of the shown lyrics
     */
    async #copyTimesFrom(language) {
        const response = await this.#wire?.lyricsDocument(language)
        const source = response?.document ?? null

        if (!source || !Array.isArray(source.lines)) {
            return
        }

        if (source.lines.length !== this.#lines.length) {
            this.#element('[data-lyrics-editor-copy-error]').textContent = (this.#labels.differentLineCount ?? '')
                .replace(':count', String(source.lines.length))
                .replace(':current', String(this.#lines.length))
            return
        }

        const offset = Number(source.lyricOffsetMs) || 0
        const move = (time) => time === null || time === undefined ? null : Math.max(0, time + offset)

        this.#timeline.edit((lines) => lines.forEach((line, index) => {
            const sourceLine = source.lines[index]
            const previousBeginMs = line.beginMs
            const previousEndMs = line.endMs
            line.beginMs = move(sourceLine.beginMs)
            line.endMs = move(sourceLine.endMs)
            this.#retime(line, previousBeginMs, previousEndMs)

            if ((sourceLine.words ?? []).length > 0 && sourceLine.text === line.text) {
                line.words = sourceLine.words.map((word) => ({ ...word, beginMs: move(word.beginMs), endMs: move(word.endMs) }))
                line.wordsDropped = false
            }
        }))
        this.#closeDialog('lyrics-editor-copy')
    }

    // MARK: - Singers
    /**
     * Adds a singer with the typed name.
     */
    #addAgent() {
        const field = this.#element('[data-lyrics-editor-new-agent]')
        const name = field.value.trim().slice(0, 100)
        let number = this.#agents.length + 1

        while (this.#agents.some((agent) => agent.key === 'v' + number)) {
            number++
        }

        this.#agents = [...this.#agents, { key: 'v' + number, type: 'person', ...(name === '' ? {} : { name }) }]
        field.value = ''
        this.#onEdited()
    }

    /**
     * Renames a singer.
     *
     * @param {string} key - the singer's key
     * @param {string} name - the new name
     */
    #renameAgent(key, name) {
        this.#agents = this.#agents.map((agent) => agent.key === key ? { ...agent, name: name.slice(0, 100) } : agent)
        this.#renderAgentOptions()
        this.#renderRows()
        this.#markEdited()
    }

    /**
     * Changes the kind of a singer.
     *
     * @param {string} key - the singer's key
     * @param {string} type - the new kind
     */
    #setAgentType(key, type) {
        this.#agents = this.#agents.map((agent) => agent.key === key ? { ...agent, type } : agent)
        this.#onEdited()
    }

    /**
     * Links a singer to one of the song's artists, or unlinks them.
     *
     * @param {HTMLSelectElement} field - the artist menu of the singer
     */
    #linkAgentArtist(field) {
        const row = field.closest('[data-agent-key]')
        const option = field.selectedOptions[0]
        const artist = parseInt(field.value, 10)

        this.#agents = this.#agents.map((agent) => {
            if (agent.key !== row.dataset.agentKey) {
                return agent
            }

            const { artist: _, ...singer } = agent

            if (Number.isNaN(artist)) {
                return singer
            }

            const name = singer.name || option.dataset.artistName || ''

            return { ...singer, artist, type: option.dataset.artistType || singer.type, ...(name === '' ? {} : { name: name.slice(0, 100) }) }
        })

        const agent = this.#agents.find((candidate) => candidate.key === row.dataset.agentKey)
        row.querySelector('[data-agent-name]').value = agent?.name ?? ''
        row.querySelector('[data-agent-type]').value = agent?.type ?? 'person'
        this.#onEdited()
    }

    /**
     * Removes a singer and takes them off their lines.
     *
     * @param {string} key - the singer's key
     */
    #removeAgent(key) {
        this.#agents = this.#agents.filter((agent) => agent.key !== key)
        this.#timeline.edit((lines) => lines.forEach((line) => line.agent = line.agent === key ? null : line.agent))
    }

    /**
     * The name a singer shows with.
     *
     * @param {string|null} key - the singer's key
     *
     * @returns {string}
     */
    #agentName(key) {
        const index = this.#agents.findIndex((agent) => agent.key === key)

        if (index < 0) {
            return ''
        }

        return this.#agents[index].name || (this.#labels.singer ?? '').replace(':number', String(index + 1))
    }

    // MARK: - Documents
    /**
     * Replaces the lines with the lyrics of a document.
     *
     * @param {Object|null} lyricsDocument - the lyrics
     */
    #loadDocument(lyricsDocument) {
        if (!lyricsDocument || !Array.isArray(lyricsDocument.lines)) {
            return
        }

        const offset = Number(lyricsDocument.lyricOffsetMs) || 0
        const move = (time) => time === null || time === undefined ? null : Math.max(0, time + offset)
        const words = (list) => (list ?? []).map((word) => ({ ...word, beginMs: move(word.beginMs), endMs: move(word.endMs) }))

        this.#language = lyricsDocument.language || this.#language
        this.#tracks = []
        this.#agents = (lyricsDocument.agents ?? []).map((agent) => ({ key: agent.key, type: agent.type || 'person', ...(agent.name ? { name: agent.name } : {}), ...(Number.isInteger(agent.artist) ? { artist: agent.artist } : {}) }))
        this.#leadingSilenceMs = lyricsDocument.leadingSilenceMs ?? null
        this.#timeline.load(lyricsDocument.lines.map((line) => this.#newLine({
            beginMs: move(line.beginMs),
            endMs: move(line.endMs),
            text: line.text ?? '',
            agent: line.agent ?? null,
            songPart: line.songPart ?? null,
            words: words(line.words),
            translations: (line.translations ?? []).map((track) => ({ language: track.language, text: track.text })),
            transliterations: (line.transliterations ?? []).map((track) => ({ language: track.language, text: track.text, words: words(track.words) })),
        })))
        this.#closeDialog('lyrics-editor-start')
        this.#element('[data-lyrics-editor-rows]').focus({ preventScroll: true })
    }

    /**
     * Replaces the lines with unsynced lines of text.
     *
     * @param {string} text - the lyrics with a line per row
     */
    #loadText(text) {
        const lines = String(text).split(/\r\n|\r|\n/).map((line) => line.trim()).filter((line) => line !== '')

        if (lines.length > 0) {
            this.#tracks = []
            this.#timeline.load(lines.map((line) => this.#newLine({ text: line })))
            this.#element('[data-lyrics-editor-rows]').focus({ preventScroll: true })
        }
    }

    /**
     * Returns the lyrics as the document the server checks.
     *
     * @returns {Object}
     */
    #document() {
        const durationMs = this.#audioDurationMs
        const agentKeys = new Set(this.#agents.map((agent) => agent.key))

        return {
            language: this.#language,
            agents: this.#agents,
            leadingSilenceMs: this.#leadingSilenceMs,
            lyricOffsetMs: null,
            durationMs: durationMs && durationMs > 0 ? durationMs : null,
            lines: this.#lines.map((line) => ({
                beginMs: line.beginMs,
                endMs: line.endMs,
                text: line.text.trim(),
                agent: agentKeys.has(line.agent) ? line.agent : null,
                songPart: line.songPart,
                words: line.words,
                translations: line.translations.filter((track) => track.text.trim() !== '').map((track) => ({ ...track, text: track.text.trim() })),
                transliterations: line.transliterations.filter((track) => track.text.trim() !== '').map((track) => ({ ...track, text: track.text.trim() })),
            })),
        }
    }

    /**
     * Opens one of the starting points from the Start From dialog.
     *
     * @param {HTMLElement} option - the picked option
     */
    async #startFrom(option) {
        this.#showStartError('')

        try {
            switch (option.dataset.lyricsEditorStart) {
                case 'shown': {
                    const response = await this.#wire?.lyricsDocument(option.dataset.language)
                    this.#loadDocument(response?.document ?? null)
                    break
                }
                case 'plain': {
                    const response = await this.#wire?.plainLyricsText(option.dataset.key)

                    if (response?.text) {
                        this.#language = this.#language || response.language || ''
                        this.#loadText(response.text)
                        this.#closeDialog('lyrics-editor-start')
                    }

                    break
                }
                case 'paste':
                    this.#closeDialog('lyrics-editor-start')
                    this.#element('[data-lyrics-editor-paste-text]').value = ''
                    this.#openDialog('lyrics-editor-paste')
                    break
                case 'file':
                    this.#element('[data-lyrics-editor-import-input]').click()
                    break
            }
        } catch (error) {
            this.#showStartError(error?.message ?? '')
        }
    }

    /**
     * Uses the pasted text as the lines.
     */
    #usePastedText() {
        this.#loadText(this.#element('[data-lyrics-editor-paste-text]').value)
        this.#closeDialog('lyrics-editor-paste')
    }

    /**
     * Sends a TTML, LRC, SRT or ASS file to be read.
     *
     * @param {File|null} file - the picked file
     */
    async #importFile(file) {
        const wire = this.#wire

        if (!file || !wire) {
            return
        }

        const needsLanguage = /\.(lrc|srt|ass|ssa)$/i.test(file.name)

        if (needsLanguage && !this.#language) {
            this.#showStartError(this.#labels.noLanguage ?? '')
            return
        }

        this.#showStartError(this.#labels.fileReading ?? '', false)
        await wire.$set('lyricsLanguage', needsLanguage ? this.#language : '')
        wire.$upload('newLyricsFile', file, () => {}, () => this.#showStartError(this.#labels.fileUnplayable ?? ''))
    }

    /**
     * Shows a message under the Start From options.
     *
     * @param {string} message - the message
     * @param {boolean} isError - whether it's an error
     */
    #showStartError(message, isError = true) {
        const element = this.#element('[data-lyrics-editor-start-error]')

        if (element) {
            element.textContent = message
            element.classList.toggle('text-red-500', isError)
            element.classList.toggle('text-secondary', !isError)
        }

        if (message !== '' && isError) {
            this.#openDialog('lyrics-editor-start')
        }
    }

    // MARK: - Audio
    /**
     * Loads a file from the device into the player.
     *
     * @param {File|null} file - the picked file
     */
    async #loadAudioFile(file) {
        if (!file) {
            return
        }

        try {
            await this.#filePlayback.load(file)
            this.#filePlayback.rate = Number(this.#element('[data-lyrics-editor-rate]').value) || 1
            this.#audioNote = ''
        } catch {
            this.#audioNote = this.#labels.fileUnplayable ?? ''
            this.#audioAnalysis = null
            this.#analysisState = 'none'
            this.#computeChecks()
            this.#renderAll()
            return
        }

        this.#audioAnalysis = null
        this.#analysisState = 'reading'
        this.#computeChecks()
        this.#renderAll()

        try {
            const analysis = await AudioAnalysis.fromFile(file)

            if (this.#filePlayback.fileName === file.name) {
                this.#audioAnalysis = analysis
                this.#analysisState = 'ready'
            }
        } catch {
            this.#analysisState = 'failed'
        }

        this.#renderTimeline()
    }

    // MARK: - Timeline
    /**
     * Creates the timeline of the audio file.
     *
     * @returns {TimelineView|null}
     */
    #makeTimelineView() {
        const canvas = this.#element('[data-lyrics-editor-timeline]')

        if (!canvas) {
            return null
        }

        const color = (name) => getComputedStyle(this.#element(`[data-timeline-color="${name}"]`)).color

        return new TimelineView(canvas, { tint: color('tint'), primary: color('primary'), secondary: color('secondary') }, {
            onSelect: (index) => this.#timeline.select(index),
            onSeek: (timeMs) => this.#source === 'file' && this.#filePlayback.seek(timeMs),
            onEdgeChange: (index, edge, timeMs) => {
                const line = this.#lines[index]

                if (line && !this.#isReadOnly) {
                    this.#timeline.setTimes(index, edge === 'beginMs' ? timeMs : line.beginMs, edge === 'endMs' ? timeMs : line.endMs)
                }
            },
        })
    }

    /**
     * Returns a start time moved to the nearest onset when snapping is on.
     *
     * @param {number} timeMs - the time
     *
     * @returns {number}
     */
    #snapStart(timeMs) {
        const isSnapping = this.#element('[data-lyrics-editor-snap]')?.checked && this.#source === 'file' && this.#audioAnalysis

        return isSnapping ? this.#audioAnalysis.nearestOnset(timeMs, LyricsEditor.#onsetSnapMs) ?? timeMs : timeMs
    }

    /**
     * Updates the timeline's audio, lines and note.
     */
    #renderTimeline() {
        if (!this.#root || !this.#timelineView) {
            return
        }

        const isFile = this.#source === 'file'
        const isReady = isFile && this.#analysisState === 'ready'
        const notes = {
            none: this.#labels.timelineNoFile,
            reading: this.#labels.timelineReading,
            failed: this.#labels.timelineFailed,
            ready: '',
        }

        if ((this.#timelineView.analysis !== null) !== isReady || (isReady && this.#timelineView.analysis !== this.#audioAnalysis)) {
            this.#timelineView.setAnalysis(isReady ? this.#audioAnalysis : null)
        }

        this.#element('[data-lyrics-editor-timeline-note]').textContent = isFile ? notes[this.#analysisState] ?? '' : this.#labels.timelineNeedsFile ?? ''
        this.#element('[data-lyrics-editor-snap]').disabled = !isReady
        this.#element('[data-lyrics-editor-action="zoom-in"]').disabled = !isReady
        this.#element('[data-lyrics-editor-action="zoom-out"]').disabled = !isReady
        this.#timelineView.setCues(this.#lines, this.#timeline.current?.id ?? null)
    }

    /**
     * Loads the details of the linked Apple Music song once MusicKit is ready.
     *
     * @param {number} attempt - how many times MusicKit wasn't ready yet
     */
    #loadLinkedTrack(attempt = 0) {
        const songID = this.#musicPlayback.songID

        if (!songID || this.#linkedTrack?.id === songID || !this.#root) {
            return
        }

        if (!this.#musicPlayback.isAvailable) {
            if (attempt < 60) {
                setTimeout(() => this.#loadLinkedTrack(attempt + 1), 500)
            }

            return
        }

        this.#musicPlayback.song(songID)
            .then((song) => {
                if (song && this.#musicPlayback.songID === songID) {
                    this.#linkedTrack = this.#trackDetails(song)
                    this.#renderAudio()
                }
            })
            .catch(() => this.#renderAudio())
    }

    /**
     * Returns the details shown for an Apple Music song.
     *
     * @param {Object} song - the song from Apple Music
     *
     * @returns {Object}
     */
    #trackDetails(song) {
        const attributes = song.attributes ?? {}

        return {
            id: String(song.id),
            name: attributes.name ?? '',
            artistName: attributes.artistName ?? '',
            albumName: attributes.albumName ?? '',
            durationMs: attributes.durationInMillis ?? null,
            isExplicit: attributes.contentRating === 'explicit',
            artworkURL: attributes.artwork?.url ? attributes.artwork.url.replace('{w}', '120').replace('{h}', '120') : '',
        }
    }

    /**
     * Opens the Apple Music search with the song's name.
     */
    #openSearch() {
        const field = this.#element('[data-lyrics-editor-search-input]')

        if (field.value.trim() === '') {
            field.value = document.querySelector('[data-back-link-label]')?.textContent.trim() ?? ''
        }

        this.#openDialog('lyrics-editor-search')
        this.#search(field.value)
        setTimeout(() => field.focus(), 100)
    }

    /**
     * Searches Apple Music and lists the songs found.
     *
     * @param {string} term - what to search for
     */
    async #search(term) {
        const status = this.#element('[data-lyrics-editor-search-status]')
        const list = this.#element('[data-lyrics-editor-search-results]')
        const number = ++this.#searchNumber

        if (term.trim() === '') {
            status.textContent = ''
            list.replaceChildren()
            return
        }

        if (!this.#musicPlayback.isAvailable) {
            status.textContent = this.#labels.musicLoading ?? ''
            return
        }

        status.textContent = this.#labels.searching ?? ''

        try {
            const songs = await this.#musicPlayback.search(term.trim())

            if (number !== this.#searchNumber) {
                return
            }

            this.#searchResults = songs.map((song) => this.#trackDetails(song))
            status.textContent = this.#searchResults.length === 0 ? this.#labels.noResults ?? '' : ''
            list.replaceChildren(...this.#searchResults.map((track, index) => this.#resultElement(track, index)))
        } catch {
            if (number === this.#searchNumber) {
                status.textContent = this.#labels.searchFailed ?? ''
            }
        }
    }

    /**
     * Returns the list item of a found song.
     *
     * @param {Object} track - the song's details
     * @param {number} index - its place in the results
     *
     * @returns {HTMLElement}
     */
    #resultElement(track, index) {
        const element = this.#clone('[data-lyrics-editor-result-template]')
        const artwork = element.querySelector('[data-result-artwork]')
        element.querySelector('button').dataset.resultIndex = String(index)
        element.querySelector('[data-result-name]').textContent = track.name
        element.querySelector('[data-result-detail]').textContent = [track.artistName, track.albumName].filter(Boolean).join(' · ')
        element.querySelector('[data-result-duration]').textContent = track.durationMs ? this.#clockTime(track.durationMs) : ''
        element.querySelector('[data-result-explicit]').hidden = !track.isExplicit

        if (track.artworkURL) {
            artwork.src = track.artworkURL
        } else {
            artwork.hidden = true
        }

        return element
    }

    /**
     * Links a found Apple Music song and plays it in the editor.
     *
     * @param {Object|undefined} track - the song's details
     */
    #linkTrack(track) {
        if (!track) {
            return
        }

        this.#linkedTrack = track
        this.#musicPlayback.songID = track.id
        this.#closeDialog('lyrics-editor-search')
        this.#onEdited()
    }

    // MARK: - Checks
    /**
     * Finds the problems in the lyrics.
     */
    #computeChecks() {
        const errors = []
        const warnings = []
        const durationMs = this.#audioDurationMs
        const hasTimedLines = this.#lines.some((line) => line.beginMs !== null)
        const lastEndByAgent = new Map()
        const message = (key, index) => (this.#labels[key] ?? key).replace(':number', String(index + 1))

        if (!this.#language) {
            errors.push({ index: null, message: this.#labels.noLanguage ?? '' })
        }

        if (this.#lines.length === 0) {
            errors.push({ index: null, message: this.#labels.noLines ?? '' })
        }

        this.#lines.forEach((line, index) => {
            if (line.text.trim() === '') {
                errors.push({ index, message: message('noText', index) })
            }

            if ((line.beginMs === null) !== (line.endMs === null)) {
                errors.push({ index, message: message('halfTimed', index) })
            } else if (line.beginMs !== null) {
                const lengthMs = line.endMs - line.beginMs
                const agentKey = line.agent ?? ''
                const previousEndMs = lastEndByAgent.get(agentKey)

                if (lengthMs <= 0) {
                    errors.push({ index, message: message('endsBeforeStart', index) })
                } else if (lengthMs < LyricsEditor.#shortestLineMs) {
                    warnings.push({ index, message: message('tooShort', index) })
                } else if (line.text.trim().length / (lengthMs / 1000) > LyricsEditor.#fastestCharactersPerSecond) {
                    warnings.push({ index, message: message('tooFast', index) })
                }

                if ([line.words, ...line.transliterations.map((track) => track.words)].some((words) => words.some((word) => word.beginMs !== null && word.endMs !== null && (word.beginMs < line.beginMs || word.endMs > line.endMs || word.endMs <= word.beginMs)))) {
                    errors.push({ index, message: message('wordOutside', index) })
                }

                if (durationMs && line.endMs > durationMs + 100) {
                    warnings.push({ index, message: message('pastEnd', index) })
                }

                if (previousEndMs !== undefined && line.beginMs < previousEndMs) {
                    warnings.push({ index, message: message('overlaps', index) })
                }

                lastEndByAgent.set(agentKey, Math.max(previousEndMs ?? 0, line.endMs))
            } else if (hasTimedLines) {
                warnings.push({ index, message: message('notSynced', index) })
            }

            if (line.words.some((word) => word.beginMs === null || word.endMs === null)) {
                errors.push({ index, message: message('wordNotSynced', index) })
            }

            if (line.wordsDropped) {
                warnings.push({ index, message: message('wordsDropped', index) })
            }
        })

        this.#checks = { errors, warnings }
    }

    // MARK: - Review
    /**
     * Sends the lyrics for review once nothing blocks them.
     */
    async #review() {
        this.#computeChecks()
        this.#renderChecks()

        if (this.#checks.errors.length > 0) {
            this.#element('[data-lyrics-editor-checks]').scrollIntoView({ behavior: Motion.scrollBehavior, block: 'center' })
            return
        }

        this.#saveDraftNow()

        const linkedID = this.#linkedTrack?.id ?? this.#musicPlayback.songID
        const response = await this.#wire?.reviewLyrics(this.#document(), linkedID && linkedID !== this.#savedAppleMusicID ? linkedID : null, this.#musicPlayback.storefront || null)

        if (response?.error) {
            this.#checks.errors.unshift({ index: null, message: response.error })
            this.#renderChecks()
            this.#element('[data-lyrics-editor-checks]').scrollIntoView({ behavior: Motion.scrollBehavior, block: 'center' })
        }
    }

    /**
     * Shows the lyrics in the lyrics view.
     */
    async #openPreview() {
        const root = document.querySelector('[data-lyrics-root]')

        if (!root || this.#lines.length === 0) {
            return
        }

        const response = await this.#wire?.previewMarkup(this.#document())

        if (!response?.html) {
            this.#checks.errors.unshift({ index: null, message: response?.error ?? '' })
            this.#renderChecks()
            return
        }

        root.innerHTML = response.html
        window.dispatchEvent(new CustomEvent('lyrics-opened', { detail: { clock: this.#playback } }))
    }

    // MARK: - Drafts
    /**
     * Opens the drafts database.
     *
     * @returns {Promise<IDBDatabase>}
     */
    #openDatabase() {
        return new Promise((resolve, reject) => {
            const request = indexedDB.open(LyricsEditor.#databaseName, 1)
            request.onupgradeneeded = () => request.result.createObjectStore(LyricsEditor.#storeName)
            request.onsuccess = () => resolve(request.result)
            request.onerror = () => reject(request.error)
        })
    }

    /**
     * Runs a request on the drafts store.
     *
     * @param {string} mode - the transaction mode
     * @param {Function} makeRequest - returns the request from the store
     *
     * @returns {Promise<*>}
     */
    async #draftRequest(mode, makeRequest) {
        const database = await this.#openDatabase()

        return new Promise((resolve, reject) => {
            const transaction = database.transaction(LyricsEditor.#storeName, mode)
            const request = makeRequest(transaction.objectStore(LyricsEditor.#storeName))
            transaction.oncomplete = () => {
                database.close()
                resolve(request.result)
            }
            transaction.onerror = () => {
                database.close()
                reject(transaction.error)
            }
        })
    }

    /**
     * Saves the lyrics on the device right away and on the server soon after.
     *
     * @param {boolean} syncsRightAway - whether the server copy is kept without waiting
     */
    #saveDraftNow(syncsRightAway = false) {
        clearTimeout(this.#saveTimer)

        if (!this.#root || !this.#hasEdits || this.#pendingDraft !== null || this.#isReadOnly) {
            return
        }

        if (this.#lines.length === 0) {
            this.#deleteDraft()
            return
        }

        const draft = {
            savedAt: Date.now(),
            syncedAt: this.#serverSavedAt,
            language: this.#language,
            agents: this.#agents,
            leadingSilenceMs: this.#leadingSilenceMs,
            lines: this.#lines,
            linkedTrack: this.#linkedTrack,
        }

        this.#draftRequest('readwrite', (store) => store.put(draft, this.#draftKey))
            .then(() => {
                const element = this.#element('[data-lyrics-editor-saved]')

                if (element) {
                    element.textContent = this.#labels.saved ?? ''
                }
            })
            .catch(() => {})

        clearTimeout(this.#serverSaveTimer)

        if (syncsRightAway) {
            this.#keepServerDraft()
        } else {
            this.#serverSaveTimer = setTimeout(() => this.#keepServerDraft(), 4000)
        }
    }

    /**
     * Keeps the lyrics on the server for the person's other devices.
     */
    async #keepServerDraft() {
        clearTimeout(this.#serverSaveTimer)

        if (!this.#root || !this.#hasEdits || this.#pendingDraft !== null || this.#isReadOnly || this.#lines.length === 0) {
            return
        }

        const lyricsDocument = this.#document()
        const appleMusicID = this.#linkedTrack?.id ?? this.#musicPlayback.songID ?? null
        const payload = JSON.stringify([lyricsDocument, appleMusicID])

        if (payload === this.#serverDraftPayload) {
            return
        }

        this.#serverDraftPayload = payload
        const request = this.#serverDraftRequest.then(() => this.#wire?.keepSyncedLyricsDraft(lyricsDocument, appleMusicID)).catch(() => null)
        this.#serverDraftRequest = request
        const response = await request

        if (!response?.savedAt) {
            this.#serverDraftPayload = null
            return
        }

        this.#serverSavedAt = response.savedAt
        this.#draftRequest('readwrite', (store) => {
            const request = store.get(this.#draftKey)
            request.onsuccess = () => request.result && store.put({ ...request.result, syncedAt: response.savedAt }, this.#draftKey)
            return request
        }).catch(() => {})
    }

    /**
     * Deletes this song's draft from the device and the server.
     */
    #deleteDraft() {
        this.#hasEdits = false
        this.#root && this.#renderReviewButton()
        this.#serverDraftPayload = null
        clearTimeout(this.#saveTimer)
        clearTimeout(this.#serverSaveTimer)
        this.#draftRequest('readwrite', (store) => store.delete(this.#draftKey)).catch(() => {})
        this.#serverDraftRequest = this.#serverDraftRequest.then(() => this.#wire?.deleteSyncedLyricsDraft()).catch(() => null)
    }

    /**
     * Returns the newer of the drafts on the device and on the server.
     *
     * @param {Object|null} localDraft - the draft on the device
     * @param {Object|null} serverDraft - the draft on the server
     *
     * @returns {Object|null}
     */
    #newerDraft(localDraft, serverDraft) {
        const local = Array.isArray(localDraft?.lines) && localDraft.lines.length > 0 ? localDraft : null
        const server = Array.isArray(serverDraft?.document?.lines) && serverDraft.document.lines.length > 0 ? { ...serverDraft, isServer: true } : null

        if (!local || !server) {
            return local ?? server
        }

        return server.savedAt <= (local.syncedAt ?? 0) || local.savedAt >= server.savedAt ? local : server
    }

    /**
     * Offers to restore a draft or opens the lyrics the page asked for.
     */
    async #restoreOrStart() {
        const parameters = new URLSearchParams(location.search)
        const changeID = parseInt(parameters.get('change') ?? '', 10)
        const wire = await this.#readyWire()

        if (changeID > 0) {
            const response = await wire?.suggestedLyricsDocument(changeID)

            if (response?.document) {
                this.#isReadOnly = true
                this.#quietly(() => this.#loadDocument(response.document))
            }

            return
        }

        const [localDraft, serverResponse] = await Promise.all([
            this.#draftRequest('readonly', (store) => store.get(this.#draftKey)).catch(() => null),
            wire?.syncedLyricsDraft().catch(() => null),
        ])
        const draft = this.#newerDraft(localDraft, serverResponse?.draft ?? null)

        if (draft) {
            this.#pendingDraft = draft
            this.#element('[data-lyrics-editor-restore-detail]').textContent = (this.#labels.savedAt ?? '').replace(':time', new Date(draft.savedAt).toLocaleString())
            this.#openDialog('lyrics-editor-restore')
            return
        }

        const language = parameters.get('language')

        if (language) {
            const response = await wire?.lyricsDocument(language)
            this.#quietly(() => this.#loadDocument(response?.document ?? null))
        }
    }

    /**
     * Puts back the lines of the draft.
     */
    #restoreDraft() {
        const draft = this.#pendingDraft
        this.#pendingDraft = null
        this.#closeDialog('lyrics-editor-restore')

        if (!draft) {
            return
        }

        if (draft.isServer) {
            this.#serverSavedAt = draft.savedAt
            this.#quietly(() => this.#loadDocument(draft.document))

            if (draft.appleMusicID) {
                this.#musicPlayback.songID = draft.appleMusicID
                this.#loadLinkedTrack()
            }

            this.#hasEdits = true
            this.#renderReviewButton()
            return
        }

        this.#serverSavedAt = draft.syncedAt ?? 0
        this.#language = draft.language ?? ''
        this.#agents = draft.agents ?? []
        this.#leadingSilenceMs = draft.leadingSilenceMs ?? null

        if (draft.linkedTrack?.id) {
            this.#linkedTrack = draft.linkedTrack
            this.#musicPlayback.songID = draft.linkedTrack.id
        }

        this.#quietly(() => this.#timeline.load(draft.lines.map((line) => ({ ...this.#newLine(), ...line, id: this.#timeline.newID() })), false))
        this.#hasEdits = true
        this.#renderReviewButton()
    }

    /**
     * Throws the draft away and starts over.
     */
    #discardDraft() {
        this.#pendingDraft = null
        this.#closeDialog('lyrics-editor-restore')
        this.#deleteDraft()
    }

    // MARK: - Rendering
    /**
     * Updates every part of the editor.
     */
    #renderAll() {
        this.#renderRows()
        this.#renderEditBox()
        this.#renderChecks()
        this.#renderAgents()
        this.#renderAudio()
    }

    /**
     * Updates the undo and redo buttons and the language.
     */
    #renderToolbar() {
        const language = this.#element('[data-lyrics-editor-language]')
        this.#element('[data-lyrics-editor-action="undo"]').disabled = !this.#timeline.canUndo || this.#isReadOnly
        this.#element('[data-lyrics-editor-action="redo"]').disabled = !this.#timeline.canRedo || this.#isReadOnly
        language.disabled = this.#isReadOnly
        this.#root.querySelectorAll('[data-lyrics-editor-action="start"], [data-lyrics-editor-action="shift-times"], [data-lyrics-editor-action="close-gaps"], [data-lyrics-editor-action="copy-times"], [data-lyrics-editor-action="add-agent"], [data-lyrics-editor-new-agent], [data-lyrics-editor-track-kind], [data-lyrics-editor-track-language]').forEach((control) => control.disabled = this.#isReadOnly)
        this.#renderReviewButton()

        if (this.#isReadOnly) {
            this.#element('[data-lyrics-editor-saved]').textContent = this.#labels.readOnly ?? ''
        }

        if (language.value !== this.#language) {
            language.value = this.#language
        }
    }

    /**
     * Updates the rows of the lines.
     */
    #renderRows() {
        const empty = this.#element('[data-lyrics-editor-empty]')
        const currentID = this.#timeline.current?.id
        const ids = new Set(this.#lines.map((line) => line.id))
        let previous = empty

        empty.hidden = this.#lines.length > 0

        for (const [id, row] of this.#rows) {
            if (!ids.has(id)) {
                row.remove()
                this.#rows.delete(id)
            }
        }

        this.#renderTimeline()
        this.#renderJumpOptions()
        this.#lines.forEach((line, index) => {
            let row = this.#rows.get(line.id)

            if (!row) {
                row = this.#clone('[data-lyrics-editor-row-template]')
                this.#rows.set(line.id, row)
            }

            if (previous.nextElementSibling !== row) {
                previous.after(row)
            }

            previous = row

            const isSelected = this.#timeline.isSelected(line) || line.id === currentID
            row.setAttribute('aria-selected', isSelected ? 'true' : 'false')
            row.classList.toggle('bg-tertiary', isSelected)
            row.toggleAttribute('aria-current', line.id === currentID)
            this.#setCell(row, 'number', String(index + 1))
            this.#setCell(row, 'begin', TimeFormat.format(line.beginMs))
            this.#setCell(row, 'end', TimeFormat.format(line.endMs))
            this.#setCell(row, 'duration', line.beginMs !== null && line.endMs !== null ? TimeFormat.formatLength(line.endMs - line.beginMs) : '')
            this.#setCell(row, 'agent', this.#agentName(line.agent))
            this.#setCell(row, 'songPart', this.#songPartName(line.songPart))
            this.#setCell(row, 'text', line.text)
            this.#paintNumber(line)
        })

        this.#renderMarks()
    }

    /**
     * Sets the text of a row's cell when it changed.
     *
     * @param {HTMLElement} row - the row
     * @param {string} cell - the cell's name
     * @param {string} text - the text
     */
    #setCell(row, cell, text) {
        const element = row.querySelector(`[data-cell="${cell}"]`)

        if (element.textContent !== text) {
            element.textContent = text
        }
    }

    /**
     * Colors a line's number.
     *
     * @param {Object} line - the line
     */
    #paintNumber(line) {
        const number = this.#rows.get(line.id)?.querySelector('[data-cell="number"]')

        if (!number) {
            return
        }

        const isSung = this.#sungIDs.has(line.id)
        const isCurrent = line.id === this.#timeline.current?.id
        number.classList.toggle('text-tint', isSung)
        number.classList.toggle('text-primary', !isSung && isCurrent)
        number.classList.toggle('text-secondary', !isSung && !isCurrent)
    }

    /**
     * The name a song part shows with.
     *
     * @param {string|null} songPart - the song part
     *
     * @returns {string}
     */
    #songPartName(songPart) {
        if (!songPart) {
            return ''
        }

        return this.#element(`[data-lyrics-editor-field="songPart"] option[value="${CSS.escape(songPart)}"]`)?.textContent ?? songPart
    }

    /**
     * Updates the problem marks on the rows.
     */
    #renderMarks() {
        const marks = new Map()
        this.#checks.warnings.forEach((check) => check.index !== null && marks.set(check.index, 'warning'))
        this.#checks.errors.forEach((check) => check.index !== null && marks.set(check.index, 'error'))

        this.#lines.forEach((line, index) => {
            const row = this.#rows.get(line.id)

            if (row) {
                row.querySelector('[data-mark="error"]').classList.toggle('invisible', marks.get(index) !== 'error')
                row.querySelector('[data-mark="warning"]').classList.toggle('invisible', marks.get(index) !== 'warning')
            }
        })
    }

    /**
     * Updates the fields of the line being edited.
     */
    #renderEditBox() {
        const current = this.#timeline.current
        const index = this.#timeline.currentIndex
        const field = (name) => this.#element(`[data-lyrics-editor-field="${name}"]`)
        const setValue = (element, value) => {
            if (document.activeElement !== element && element.value !== value) {
                element.value = value
            }
        }

        this.#element('[data-lyrics-editor-line-label]').textContent = current ? (this.#labels.line ?? '').replace(':number', String(index + 1)) : this.#labels.noLine ?? ''
        setValue(field('begin'), current ? TimeFormat.format(current.beginMs) : '')
        setValue(field('end'), current ? TimeFormat.format(current.endMs) : '')
        setValue(field('text'), current?.text ?? '')
        field('text').lang = this.#language
        field('duration').textContent = current && current.beginMs !== null && current.endMs !== null ? TimeFormat.formatLength(current.endMs - current.beginMs) : ''
        this.#renderAgentOptions()
        field('songPart').value = current?.songPart ?? ''
        this.#element('[data-lyrics-editor-word-note]').textContent = current?.words.length > 0 ? this.#labels.wordTimed ?? '' : current?.wordsDropped ? this.#labels.wordsRemoved ?? '' : ''

        for (const name of ['begin', 'end', 'text', 'agent', 'songPart']) {
            field(name).disabled = !current || this.#isReadOnly
        }

        for (const action of ['split', 'merge', 'delete', 'insert-before', 'insert-after']) {
            this.#element(`[data-lyrics-editor-action="${action}"]`).disabled = (!current && action !== 'insert-after') || this.#isReadOnly
        }

        if (this.#timeline.selectedIndices.length > 1) {
            this.#element('[data-lyrics-editor-line-label]').textContent = (this.#labels.selectedLines ?? '').replace(':count', String(this.#timeline.selectedIndices.length))
        }

        this.#renderWords()
        this.#renderTracks()
        this.#renderToolbar()
    }

    /**
     * Updates the words of the line being edited.
     */
    #renderWords() {
        if (!this.#root) {
            return
        }

        this.#syncWordState()

        const current = this.#timeline.current
        const words = current?.words ?? []
        const word = words[this.#wordIndex] ?? null
        const canEdit = Boolean(current) && !this.#isReadOnly
        const empty = this.#element('[data-lyrics-editor-words-empty]')
        const sungIndex = this.#currentSungWord()

        empty.hidden = words.length > 0
        this.#sungWord = sungIndex
        this.#element('[data-lyrics-editor-words]').replaceChildren(empty, ...words.map((item, index) => {
            const chip = this.#clone('[data-lyrics-editor-word-template]')
            chip.textContent = item.text
            chip.dataset.wordIndex = String(index)
            chip.title = item.beginMs !== null && item.endMs !== null ? TimeFormat.format(item.beginMs) + ' → ' + TimeFormat.format(item.endMs) : ''
            chip.style.marginRight = item.trailingSpace ? '0.5rem' : ''
            chip.classList.toggle('ring-2', index === this.#wordIndex)
            chip.classList.toggle('ring-tint', index === this.#wordIndex)
            chip.classList.toggle('underline', item.background)
            this.#paintWord(chip, item, index === sungIndex)
            return chip
        }))

        this.#element('[data-lyrics-editor-word-detail]').textContent = word && word.beginMs !== null && word.endMs !== null
            ? (this.#labels.wordDetail ?? '').replace(':number', String(this.#wordIndex + 1)).replace(':start', TimeFormat.format(word.beginMs)).replace(':end', TimeFormat.format(word.endMs))
            : ''

        const background = this.#element('[data-lyrics-editor-word-background]')
        background.checked = word?.background ?? false
        background.disabled = !canEdit || !word

        for (const action of ['split-spaces', 'split-words', 'split-characters']) {
            this.#element(`[data-lyrics-editor-action="${action}"]`).disabled = !canEdit || current.text.trim() === ''
        }

        this.#element('[data-lyrics-editor-action="clear-words"]').disabled = !canEdit || words.length === 0
        this.#element('[data-lyrics-editor-action="merge-word"]').disabled = !canEdit || !words[this.#wordIndex + 1]
        this.#element('[data-lyrics-editor-action="split-word"]').disabled = !canEdit || !word || [...word.text].length < 2
        this.#renderHoldButton()
    }

    /**
     * Enables the Hold for Each Word button when a word can be synced.
     */
    #renderHoldButton() {
        const button = this.#element('[data-lyrics-editor-hold]')

        if (button) {
            button.disabled = this.#isReadOnly || this.#syncMode !== 'words' || !this.#playback.isReady || !(this.#timeline.current?.words.length > 0)
        }
    }

    /**
     * Colors a word by its state.
     *
     * @param {HTMLElement} chip - the word's button
     * @param {Object} word - the word
     * @param {boolean} isSung - whether the word is being sung
     */
    #paintWord(chip, word, isSung) {
        const isSynced = word.beginMs !== null && word.endMs !== null
        chip.classList.toggle('text-tint', isSung)
        chip.classList.toggle('text-primary', !isSung && isSynced)
        chip.classList.toggle('text-secondary', !isSung && !isSynced)
    }

    /**
     * Returns the position of the word being sung in the line being edited.
     *
     * @returns {number}
     */
    #currentSungWord() {
        const words = this.#timeline.current?.words ?? []

        if (!this.#playback.isPlaying || words.length === 0) {
            return -1
        }

        const positionMs = this.#playback.positionMs()

        return words.findIndex((word) => word.beginMs !== null && word.endMs !== null && positionMs >= word.beginMs && positionMs < word.endMs)
    }

    /**
     * Updates the singers in the Singer menu.
     */
    #renderAgentOptions() {
        const select = this.#element('[data-lyrics-editor-field="agent"]')
        const noneOption = select.querySelector('option[value=""]')
        const options = this.#agents.map((agent) => {
            const option = document.createElement('option')
            option.value = agent.key
            option.textContent = this.#agentName(agent.key)
            return option
        })

        select.replaceChildren(noneOption, ...options)
        select.value = this.#timeline.current?.agent ?? ''
    }

    /**
     * Updates the list of problems.
     */
    #renderChecks() {
        this.#renderReviewButton()

        const items = [
            ...this.#checks.errors.map((check) => ({ ...check, kind: 'error' })),
            ...this.#checks.warnings.map((check) => ({ ...check, kind: 'warning' })),
        ]

        if (items.length === 0) {
            items.push({ index: null, message: this.#labels.allGood ?? '', kind: 'ok' })
        }

        this.#element('[data-lyrics-editor-checks]').replaceChildren(...items.map((item) => {
            const element = this.#clone('[data-lyrics-editor-check-template]')
            const button = element.querySelector('button')
            element.querySelector('[data-check-message]').textContent = item.message
            element.querySelector(`[data-mark="${item.kind}"]`).classList.remove('invisible')

            if (item.index !== null) {
                button.dataset.checkIndex = String(item.index)
            } else {
                button.disabled = true
                button.classList.remove('cursor-pointer', 'hover:bg-tertiary')
            }

            return element
        }))

        this.#renderMarks()
    }

    /**
     * Updates the list of singers.
     */
    #renderAgents() {
        const focusedKey = document.activeElement?.closest?.('[data-agent-key]')?.dataset.agentKey

        if (focusedKey && this.#agents.some((agent) => agent.key === focusedKey)) {
            return
        }

        this.#element('[data-lyrics-editor-agents]').replaceChildren(...this.#agents.map((agent, index) => {
            const element = this.#clone('[data-lyrics-editor-agent-template]')
            element.dataset.agentKey = agent.key
            element.querySelector('[data-agent-name]').value = agent.name ?? ''
            element.querySelector('[data-agent-name]').placeholder = (this.#labels.singer ?? '').replace(':number', String(index + 1))
            element.querySelector('[data-agent-type]').value = agent.type
            const artistField = element.querySelector('[data-agent-artist]')

            if (artistField) {
                artistField.value = agent.artist ? String(agent.artist) : ''
            }

            element.querySelectorAll('input, select, button').forEach((control) => control.disabled = this.#isReadOnly)
            return element
        }))
    }

    /**
     * Updates the audio source, transport and notes.
     */
    #renderAudio() {
        if (!this.#root) {
            return
        }

        const playback = this.#playback
        const isFile = this.#source === 'file'
        const track = this.#linkedTrack
        const artwork = this.#element('[data-lyrics-editor-track-artwork]')
        const toggle = this.#element('[data-lyrics-editor-action="toggle"]')
        const seek = this.#element('[data-lyrics-editor-seek]')
        const durationMs = playback.durationMs ?? 0
        const fileDurationMs = this.#filePlayback.durationMs
        let note = isFile ? this.#audioNote : ''

        this.#element('[data-lyrics-editor-source-panel="apple-music"]').hidden = isFile
        this.#element('[data-lyrics-editor-source-panel="file"]').hidden = !isFile
        this.#element('[data-lyrics-editor-track-name]').textContent = track?.name || (this.#musicPlayback.songID ? '' : this.#labels.notLinked ?? '')
        this.#element('[data-lyrics-editor-track-detail]').textContent = track ? [track.artistName, track.durationMs ? this.#clockTime(track.durationMs) : ''].filter(Boolean).join(' · ') : ''
        artwork.hidden = !track?.artworkURL

        if (track?.artworkURL && artwork.getAttribute('src') !== track.artworkURL) {
            artwork.src = track.artworkURL
        }

        this.#element('[data-lyrics-editor-file-name]').textContent = this.#filePlayback.fileName || this.#labels.noFile || ''
        toggle.disabled = !playback.isReady
        toggle.setAttribute('aria-label', playback.isPlaying ? this.#labels.pause ?? '' : this.#labels.play ?? '')
        this.#element('[data-lyrics-editor-play-icon]').classList.toggle('invisible', playback.isPlaying)
        this.#element('[data-lyrics-editor-pause-icon]').classList.toggle('invisible', !playback.isPlaying)
        this.#element('[data-lyrics-editor-duration]').textContent = TimeFormat.format(durationMs)
        seek.disabled = !playback.isReady || durationMs === 0
        seek.max = String(durationMs)
        this.#element('[data-lyrics-editor-rate]').disabled = !isFile || !this.#filePlayback.isReady

        if (!isFile && this.#musicPlayback.isReady && (this.#musicPlayback.isPreview || (this.#musicPlayback.durationMs && track?.durationMs && this.#musicPlayback.durationMs < track.durationMs - 5000))) {
            note = this.#labels.previewOnly ?? ''
        } else if (isFile && fileDurationMs && track?.durationMs && Math.abs(fileDurationMs - track.durationMs) > LyricsEditor.#versionToleranceMs) {
            note = (this.#labels.versionMismatch ?? '').replace(':file', this.#clockTime(fileDurationMs)).replace(':song', this.#clockTime(track.durationMs))
        }

        this.#element('[data-lyrics-editor-audio-note]').textContent = note
        this.#renderHoldButton()
        this.#renderPosition()
    }

    /**
     * Updates the playback time, the seek bar and the lines being sung.
     */
    #renderPosition() {
        if (!this.#root) {
            return
        }

        const positionMs = this.#playback.positionMs()
        const seek = this.#element('[data-lyrics-editor-seek]')
        const sungIDs = new Set(this.#playback.isPlaying
            ? this.#lines.filter((line) => line.beginMs !== null && line.endMs !== null && positionMs >= line.beginMs && positionMs < line.endMs).map((line) => line.id)
            : [])
        const changedIDs = new Set([...sungIDs, ...this.#sungIDs].filter((id) => sungIDs.has(id) !== this.#sungIDs.has(id)))

        this.#element('[data-lyrics-editor-position]').textContent = TimeFormat.format(positionMs)
        this.#timelineView?.setPlayhead(positionMs, this.#playback.isPlaying && this.#source === 'file')

        if (document.activeElement !== seek) {
            seek.value = String(positionMs)
        }

        this.#sungIDs = sungIDs
        this.#lines.forEach((line) => changedIDs.has(line.id) && this.#paintNumber(line))

        const sungWord = this.#currentSungWord()

        if (sungWord !== this.#sungWord) {
            const words = this.#timeline.current?.words ?? []
            const chips = this.#root.querySelectorAll('[data-word-chip]')
            const repaint = (index) => chips[index] && words[index] && this.#paintWord(chips[index], words[index], index === sungWord)
            repaint(this.#sungWord)
            repaint(sungWord)
            this.#sungWord = sungWord
        }
    }

    /**
     * Scrolls the line being edited into view.
     */
    #scrollToCurrent() {
        const row = this.#rows.get(this.#timeline.current?.id)
        const container = this.#element('[data-lyrics-editor-rows]')

        if (!row || !container) {
            return
        }

        const rowTop = row.offsetTop
        const rowBottom = rowTop + row.offsetHeight

        if (rowTop < container.scrollTop) {
            container.scrollTop = rowTop
        } else if (rowBottom > container.scrollTop + container.clientHeight) {
            container.scrollTop = rowBottom - container.clientHeight
        }
    }

    // MARK: - Helpers
    /**
     * Formats a length as minutes and seconds.
     *
     * @param {number} milliseconds - the length
     *
     * @returns {string}
     */
    #clockTime(milliseconds) {
        return TimeFormat.format(milliseconds).replace(/\.\d+$/, '')
    }

    /**
     * Returns the first element in the editor matching the selector.
     *
     * @param {string} selector - the selector
     *
     * @returns {HTMLElement|null}
     */
    #element(selector) {
        return this.#root?.querySelector(selector) ?? null
    }

    /**
     * Returns a copy of a template's first element.
     *
     * @param {string} selector - the template's selector
     *
     * @returns {HTMLElement}
     */
    #clone(selector) {
        return this.#element(selector).content.firstElementChild.cloneNode(true)
    }

    /**
     * Opens one of the site's dialogs.
     *
     * @param {string} id - the dialog's id
     */
    #openDialog(id) {
        window.dispatchEvent(new CustomEvent('open-modal', { detail: { id } }))
    }

    /**
     * Closes one of the site's dialogs.
     *
     * @param {string} id - the dialog's id
     */
    #closeDialog(id) {
        window.dispatchEvent(new CustomEvent('close-modal', { detail: { id } }))
    }
}
