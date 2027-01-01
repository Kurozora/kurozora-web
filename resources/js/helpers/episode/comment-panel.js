import GlyphField from '../glyph-field'
import Glyphs from '../glyphs'

export default class CommentPanel {
    /**
     * The seconds in each unit an age is told in.
     *
     * @type {Object<string, number>}
     */
    static ageUnits = { year: 31536000, month: 2592000, week: 604800, day: 86400, hour: 3600, minute: 60 }

    /**
     * The number of comments up to which an episode loads them all at once.
     *
     * @type {number}
     */
    static smallCount = 100

    /**
     * The length of the part of an episode comments load for, in seconds.
     *
     * @type {number}
     */
    static segmentLength = 300

    /**
     * The number of seconds before a part starts that its comments load.
     *
     * @type {number}
     */
    static segmentLead = 60

    /**
     * The number of comments the list holds while it follows the video.
     *
     * @type {number}
     */
    static liveLimit = 200

    /**
     * The distance from the end of the list that loads more, in pixels.
     *
     * @type {number}
     */
    static loadDistance = 200

    /**
     * The element of the stage.
     *
     * @type {HTMLElement}
     */
    #element

    /**
     * The stage the panel belongs to.
     *
     * @type {EpisodeStage}
     */
    #stage

    /**
     * The loaded comments of the video, by moment.
     *
     * @type {Object[]}
     */
    #timeline = []

    /**
     * The comment each row shows.
     *
     * @type {WeakMap<HTMLElement, Object>}
     */
    #comments = new WeakMap()

    /**
     * The parts of the video that have loaded or are loading.
     *
     * @type {Set<number>}
     */
    #segments = new Set()

    /**
     * Whether comments belong to moments of the video.
     *
     * @type {boolean}
     */
    #isTimed = false

    /**
     * The name of the list on screen.
     *
     * @type {string}
     */
    #tab = 'live'

    /**
     * The comment whose replies are on screen.
     *
     * @type {?Object}
     */
    #thread = null

    /**
     * The comment being replied to from the list.
     *
     * @type {?Object}
     */
    #replying = null

    /**
     * The current second of the video.
     *
     * @type {number}
     */
    #position = 0

    /**
     * The second the text in the field was started at.
     *
     * @type {?number}
     */
    #draftPosition = null

    /**
     * The address of the next page of the list on screen.
     *
     * @type {?string}
     */
    #next = null

    /**
     * The number of the list on screen.
     *
     * @type {number}
     */
    #listing = 0

    /**
     * Whether the list on screen is loading a page.
     *
     * @type {boolean}
     */
    #isLoading = false

    /**
     * The comment the menu opened for.
     *
     * @type {?Object}
     */
    #menuComment = null

    /**
     * The field comments are written in.
     *
     * @type {?GlyphField}
     */
    #input = null

    /**
     * Writes how long ago comments were posted.
     *
     * @type {Intl.RelativeTimeFormat}
     */
    #ageFormat = new Intl.RelativeTimeFormat(document.documentElement.lang || undefined, { numeric: 'auto', style: 'narrow' })

    /**
     * Stops the panel's listeners.
     *
     * @type {AbortController}
     */
    #controller = new AbortController()

    /**
     * @param {HTMLElement} element
     * @param {EpisodeStage} stage
     */
    constructor(element, stage) {
        this.#element = element
        this.#stage = stage

        const { signal } = this.#controller

        element.addEventListener('click', (event) => this.#onClick(event), { signal })
        this.#list.addEventListener('scroll', () => this.#onScroll(), { passive: true, signal })
        document.addEventListener('keydown', (event) => this.#onKeydown(event), { capture: true, signal })
        window.addEventListener('comment-report', (event) => this.#report(event.detail), { signal })
        window.addEventListener('comment-delete', (event) => this.#delete(event.detail), { signal })

        const input = this.#field.querySelector('[data-watch-input]')

        if (input) {
            this.#input = new GlyphField(input, { signal, onInput: () => this.#onInput(), onSubmit: () => this.#field.requestSubmit() })
            this.#field.addEventListener('submit', (event) => this.#onSubmit(event), { signal })
            element.addEventListener('glyph-picked', (event) => this.#input.insert(event.detail), { signal })
            element.addEventListener('glyph-completed', (event) => this.#input.complete(event.detail), { signal })
        }
    }

    // MARK: - Player
    /**
     * Loads the comments again.
     *
     * @param {boolean} isTimed
     */
    reload(isTimed) {
        this.#isTimed = isTimed
        this.#timeline = []
        this.#segments = new Set()
        this.#show()
    }

    /**
     * Follows the video to a second.
     *
     * @param {number} position
     *
     * @returns {Object[]} the comments made since the previous second
     */
    advance(position) {
        const previous = this.#position

        this.#position = position
        this.#updateChip()
        this.#loadSegments()

        const comments = this.#timeline.filter(({ moment, isPosted }) => !isPosted && moment > previous && moment <= position)

        if (this.#isFollowing && comments.length > 0) {
            this.#renderLive()
        }

        return comments
    }

    /**
     * Moves to another second of the video.
     *
     * @param {number} position
     */
    jump(position) {
        this.#position = position
        this.#timeline.forEach((comment) => comment.isPosted = false)
        this.#updateChip()
        this.#loadSegments()

        if (this.#isFollowing) {
            this.#renderLive()
        }
    }

    /**
     * Stops the panel.
     */
    destroy() {
        this.#controller.abort()
    }

    // MARK: - Elements
    get #list() {
        return this.#element.querySelector('[data-watch-list]')
    }

    get #field() {
        return this.#element.querySelector('[data-watch-field]')
    }

    /**
     * The state of the comments' menu.
     *
     * @returns {?Object}
     */
    get #menu() {
        return this.#menuComment === null ? null : window.Alpine.$data(this.#element.querySelector('[data-comment-menu]'))
    }

    /**
     * The comment a new comment replies to.
     *
     * @returns {?Object}
     */
    get #parent() {
        return this.#replying ?? this.#thread
    }

    get #rows() {
        return [...this.#list.children]
    }

    /**
     * The address of the episode's comments.
     *
     * @returns {string}
     */
    get #url() {
        return this.#element.dataset.commentsUrl
    }

    /**
     * Whether the list on screen follows the video.
     *
     * @returns {boolean}
     */
    get #isFollowing() {
        return this.#isTimed && this.#tab === 'live' && this.#thread === null
    }

    /**
     * The number of comments on the episode.
     *
     * @returns {number}
     */
    get #total() {
        return Number(this.#element.dataset.commentCount)
    }

    set #total(total) {
        this.#element.dataset.commentCount = String(Math.max(0, total))
        this.#element.querySelector('[data-watch-count]').textContent = this.#total.toLocaleString(document.documentElement.lang)
    }

    // MARK: - Lists
    /**
     * Shows the selected list from its start.
     */
    #show() {
        this.#listing++
        this.#next = null
        this.#isLoading = false
        this.#closeMenu()
        this.#list.replaceChildren()
        this.#list.scrollTop = 0
        this.#list.toggleAttribute('data-follows', this.#isFollowing)
        this.#element.toggleAttribute('data-thread', this.#thread !== null)
        this.#element.querySelectorAll('[data-watch-head] [data-segment]').forEach((segment) => {
            segment.setAttribute('aria-checked', String(segment.dataset.segment === this.#tab))
        })
        this.#updateField()

        if (this.#thread !== null) {
            this.#list.append(this.#row(this.#thread))
            this.#updateEmpty()

            if (this.#thread.replies > 0) {
                this.#loadPage(`/comments/${this.#thread.id}/replies`)
            }
        } else if (this.#isFollowing) {
            this.#loadSegments()
            this.#renderLive()
        } else if (this.#total > 0) {
            this.#loadPage(`${this.#url}?sort=${this.#tab === 'top' ? 'likes' : 'recent'}`)
        } else {
            this.#updateEmpty()
        }
    }

    /**
     * Adds a page to the end of the list on screen.
     *
     * @param {string} url
     */
    async #loadPage(url) {
        const listing = this.#listing

        this.#isLoading = true
        this.#updateEmpty()

        try {
            const { data, next } = await this.#request(url)

            if (listing !== this.#listing) {
                return
            }

            const shown = new Set(this.#rows.map((row) => this.#comments.get(row).id))

            this.#next = next
            this.#list.append(...data
                .filter(({ id }) => !shown.has(id))
                .map((resource) => this.#row(this.#prepare(resource))))
        } catch (error) {
            console.error(error)
        } finally {
            if (listing === this.#listing) {
                this.#isLoading = false
                this.#updateEmpty()
            }
        }
    }

    /**
     * Loads the comments around the current second.
     */
    #loadSegments() {
        if (!this.#isTimed || this.#total === 0) {
            return
        }

        if (this.#total <= CommentPanel.smallCount) {
            this.#loadSegment(0)

            return
        }

        const segment = Math.floor(this.#position / CommentPanel.segmentLength)

        this.#loadSegment(segment)

        if (segment > 0) {
            this.#loadSegment(segment - 1)
        }

        if (this.#position + CommentPanel.segmentLead >= (segment + 1) * CommentPanel.segmentLength) {
            this.#loadSegment(segment + 1)
        }
    }

    /**
     * Loads the comments of one part of the video.
     *
     * @param {number} segment
     */
    async #loadSegment(segment) {
        const segments = this.#segments

        if (segments.has(segment)) {
            return
        }

        segments.add(segment)

        const parameters = new URLSearchParams({ sort: 'position', limit: '100' })

        if (this.#total > CommentPanel.smallCount) {
            parameters.set('from', String(segment * CommentPanel.segmentLength))
            parameters.set('to', String((segment + 1) * CommentPanel.segmentLength))
        }

        try {
            let url = `${this.#url}?${parameters}`

            while (url) {
                const { data, next } = await this.#request(url)

                if (segments !== this.#segments || this.#controller.signal.aborted) {
                    return
                }

                this.#addToTimeline(data.map((resource) => this.#prepare(resource)))
                url = next
            }
        } catch (error) {
            console.error(error)
        }
    }

    /**
     * Files comments under their moments.
     *
     * @param {Object[]} comments
     */
    #addToTimeline(comments) {
        const known = new Set(this.#timeline.map(({ id }) => id))

        this.#timeline.push(...comments.filter(({ id }) => !known.has(id)))
        this.#timeline.sort((first, second) => first.position - second.position || Number(first.id) - Number(second.id))
        this.#spreadMoments()

        if (this.#isFollowing) {
            this.#renderLive()
        }
    }

    /**
     * Spreads the comments made in the same second over that second.
     */
    #spreadMoments() {
        const counts = new Map()

        this.#timeline.forEach(({ position }) => counts.set(position, (counts.get(position) ?? 0) + 1))

        let previous = null
        let index = 0

        for (const comment of this.#timeline) {
            index = comment.position === previous ? index + 1 : 0
            previous = comment.position
            comment.moment = comment.position === 0 ? 0 : comment.position + index / counts.get(comment.position)
        }
    }

    /**
     * Shows the comments made up to the current second.
     */
    #renderLive() {
        const rows = new Map(this.#rows.map((row) => [this.#comments.get(row), row]))
        const comments = this.#timeline
            .filter(({ moment, isPosted }) => isPosted || moment <= this.#position)
            .slice(-CommentPanel.liveLimit)
            .reverse()
        const { scrollTop, scrollHeight } = this.#list

        this.#reconcile(comments.map((comment) => rows.get(comment) ?? this.#row(comment)))

        if (Math.abs(scrollTop) > 4) {
            this.#list.scrollTop = scrollTop + Math.sign(scrollTop) * (this.#list.scrollHeight - scrollHeight)
        }

        this.#updateEmpty()
    }

    /**
     * Changes the list to the given rows.
     *
     * @param {HTMLElement[]} rows
     */
    #reconcile(rows) {
        const kept = new Set(rows)

        this.#rows.filter((row) => !kept.has(row)).forEach((row) => row.remove())
        rows.forEach((row, index) => {
            if (this.#list.children[index] !== row) {
                this.#list.insertBefore(row, this.#list.children[index] ?? null)
            }
        })
    }

    /**
     * Shows why the list on screen is empty.
     */
    #updateEmpty() {
        const isEmpty = this.#rows.length === 0 && !this.#isLoading
        let reason = null

        if (isEmpty) {
            reason = this.#total === 0 ? 'none' : 'waiting'
        }

        this.#element.querySelectorAll('[data-watch-empty]').forEach((message) => {
            message.hidden = message.dataset.watchEmpty !== reason
        })
    }

    #onScroll() {
        this.#closeMenu()

        const { scrollTop, clientHeight, scrollHeight } = this.#list

        if (this.#next === null || this.#isLoading || scrollHeight - clientHeight - scrollTop > CommentPanel.loadDistance) {
            return
        }

        this.#loadPage(this.#next)
    }

    // MARK: - Rows
    /**
     * Returns a comment in the shape the panel works with.
     *
     * @param {Object} resource
     *
     * @returns {Object}
     */
    #prepare({ id, attributes, relationships }) {
        const user = relationships.users.data[0].attributes

        return {
            id,
            text: attributes.content,
            html: attributes.contentHTML,
            glyphs: attributes.glyphs,
            createdAt: attributes.createdAt,
            position: attributes.position,
            moment: attributes.position,
            hearts: attributes.metrics.heartCount,
            replies: attributes.metrics.replyCount,
            isHearted: attributes.isHearted ?? false,
            isCovered: attributes.isSpoiler || attributes.isNSFW,
            isSpoiler: attributes.isSpoiler,
            isNSFW: attributes.isNSFW,
            isWellLiked: attributes.isWellLiked,
            isLocked: attributes.isLocked,
            isPosted: false,
            slug: user.slug,
            username: user.username,
            image: user.profile?.url ?? '',
            isOwn: user.slug === this.#element.dataset.userSlug,
        }
    }

    /**
     * Builds the row of a comment.
     *
     * @param {Object} comment
     *
     * @returns {HTMLElement}
     */
    #row(comment) {
        const row = this.#element.querySelector('template[data-comment-template]').content.firstElementChild.cloneNode(true)

        this.#comments.set(row, comment)
        this.#fill(row, comment)

        return row
    }

    /**
     * Writes a comment into its row.
     *
     * @param {HTMLElement} row
     * @param {Object} comment
     */
    #fill(row, comment) {
        const find = (name) => row.querySelector(`[data-comment-${name}]`)
        const url = `/profile/${encodeURIComponent(comment.slug)}`
        const time = find('time')

        row.toggleAttribute('data-own', comment.isOwn)
        row.toggleAttribute('data-replying', comment === this.#replying)
        row.toggleAttribute('data-well-liked', comment.isWellLiked)
        row.toggleAttribute('data-covered', comment.isCovered)
        row.querySelectorAll('[data-comment-profile]').forEach((link) => link.setAttribute('href', url))
        find('avatar').src = comment.image
        find('avatar').alt = comment.username
        find('name').textContent = comment.username
        find('content').innerHTML = comment.html
        Glyphs.draw(find('content'), comment.glyphs)
        find('content').toggleAttribute('data-large-glyphs', Glyphs.areAlone(find('content')))
        this.#cover(find('content'), comment)
        find('well-liked').hidden = !comment.isWellLiked
        time.hidden = !this.#isTimed || this.#thread !== null || comment.position === 0
        time.textContent = CommentPanel.clock(comment.position)
        find('age').hidden = !time.hidden
        find('age').textContent = this.#age(comment.createdAt)
        find('replies').hidden = comment.replies === 0 || this.#thread !== null
        find('reply-count').textContent = String(comment.replies)
        find('heart').setAttribute('aria-pressed', String(comment.isHearted))
        find('heart-count').textContent = comment.hearts > 0 ? String(comment.hearts) : ''
    }

    /**
     * Covers the lines of a sensitive comment.
     *
     * @param {HTMLElement} content
     * @param {Object} comment
     */
    #cover(content, { isCovered, isSpoiler, isNSFW }) {
        if (!isSpoiler && !isNSFW) {
            return
        }

        const { nsfw, spoilers, nsfwSpoilers } = content.dataset
        const paragraphs = content.querySelectorAll('p')

        for (const paragraph of paragraphs.length > 0 ? paragraphs : [content]) {
            const cover = document.createElement('span')
            const text = document.createElement('span')
            cover.className = isCovered ? 'spoiler' : 'spoiled'

            if (isCovered) {
                cover.title = isSpoiler && isNSFW ? nsfwSpoilers : (isNSFW ? nsfw : spoilers)
                cover.role = 'button'
                cover.tabIndex = 0
                cover.addEventListener('keydown', ({ key }) => key === 'Enter' && cover.click())
            }

            text.append(...paragraph.childNodes)
            cover.append(text)
            paragraph.append(cover)
        }
    }

    /**
     * Writes a changed comment into its row.
     *
     * @param {Object} comment
     */
    #refresh(comment) {
        this.#rows.filter((row) => this.#comments.get(row) === comment).forEach((row) => this.#fill(row, comment))
    }

    /**
     * How long ago a comment was posted.
     *
     * @param {number} timestamp
     *
     * @returns {string}
     */
    #age(timestamp) {
        const seconds = Math.max(0, Date.now() / 1000 - timestamp)
        const [unit, length] = Object.entries(CommentPanel.ageUnits).find(([, length]) => seconds >= length) ?? ['second', seconds + 1]

        return this.#ageFormat.format(-Math.floor(seconds / length), unit)
    }

    /**
     * The time of a second in the video.
     *
     * @param {number} position
     *
     * @returns {string}
     */
    static clock(position) {
        const seconds = Math.floor(position)
        const hours = Math.floor(seconds / 3600)
        const parts = [Math.floor(seconds / 60) % 60, seconds % 60].map((part) => String(part).padStart(2, '0'))

        return hours > 0 ? `${hours}:${parts.join(':')}` : parts.join(':')
    }

    // MARK: - Pressing
    #onClick(event) {
        const segment = event.target.closest('[data-watch-head] [data-segment]')

        if (segment) {
            this.#tab = segment.dataset.segment
            this.#show()

            return
        }

        if (event.target.closest('[data-watch-back]')) {
            this.#openThread(null)

            return
        }

        if (event.target.closest('[data-watch-cancel]')) {
            this.#reply(null)
            this.#input.focus()

            return
        }

        const spoiler = event.target.closest('[data-watch-spoiler]')

        if (spoiler) {
            spoiler.setAttribute('aria-pressed', String(spoiler.getAttribute('aria-pressed') !== 'true'))

            return
        }

        const action = event.target.closest('[data-comment-action]')

        if (action) {
            this.#perform(action.dataset.commentAction)

            return
        }

        const row = event.target.closest('[data-comment]')

        if (row) {
            this.#pressRow(row, event)
        }
    }

    /**
     * Performs what was pressed in a comment's row.
     *
     * @param {HTMLElement} row
     * @param {MouseEvent} event
     */
    #pressRow(row, { target, detail }) {
        const comment = this.#comments.get(row)

        if (comment.isCovered && target.closest('.spoiler')) {
            comment.isCovered = false
            this.#refresh(comment)
        } else if (target.closest('[data-comment-time]')) {
            this.#stage.seek(comment.position)
        } else if (target.closest('[data-comment-heart]')) {
            this.#heart(comment)
        } else if (target.closest('[data-comment-replies]')) {
            this.#openThread(comment)
        } else if (target.closest('[data-comment-more]')) {
            this.#toggleMenu(comment, target.closest('[data-comment-more]'), detail === 0)
        }
    }

    #onKeydown(event) {
        const isMenuOpen = this.#menu?.open ?? false

        if (event.key !== 'Escape' || (!isMenuOpen && this.#replying === null)) {
            return
        }

        event.stopPropagation()

        if (isMenuOpen) {
            this.#menu.anchor.focus()
            this.#closeMenu()
        } else {
            this.#reply(null)
        }
    }

    /**
     * Sends guests to sign in.
     *
     * @returns {boolean} whether someone is signed in
     */
    #requireAccount() {
        if (this.#element.dataset.userSlug) {
            return true
        }

        window.Livewire.navigate(this.#element.dataset.signInUrl)

        return false
    }

    // MARK: - Menu
    /**
     * Opens the menu of a comment, or closes it.
     *
     * @param {Object} comment
     * @param {HTMLElement} button
     * @param {boolean} isKeyboard
     */
    #toggleMenu(comment, button, isKeyboard) {
        if (this.#menu?.open && this.#menu.anchor === button) {
            this.#closeMenu()

            return
        }

        const items = [...this.#element.querySelectorAll('[data-comment-action]')]
        const availability = {
            reply: this.#thread === null && !comment.isLocked,
            report: !comment.isOwn,
            delete: comment.isOwn || this.#element.hasAttribute('data-moderates'),
        }

        items.forEach((item) => item.hidden = !availability[item.dataset.commentAction])
        this.#menuComment = comment
        this.#menu.openAt(button)

        if (isKeyboard) {
            window.Alpine.nextTick(() => items.find((item) => !item.hidden).focus({ preventScroll: true }))
        }
    }

    #closeMenu() {
        if (this.#menu !== null) {
            this.#menu.open = false
        }
    }

    /**
     * Performs an item of the menu.
     *
     * @param {string} action
     */
    #perform(action) {
        const comment = this.#menuComment

        this.#closeMenu()

        if (!this.#requireAccount()) {
            return
        }

        switch (action) {
            case 'reply':
                this.#reply(comment)
                this.#input.focus()
                break
            case 'report':
            case 'delete':
                this.#stage.leaveFullscreen()
                window.dispatchEvent(new CustomEvent(`comment-${action}-modal`, { detail: { id: comment.id } }))
                break
        }
    }

    /**
     * Shows the replies to a comment, or every comment.
     *
     * @param {?Object} comment
     */
    #openThread(comment) {
        this.#reply(null)
        this.#thread = comment
        this.#show()
    }

    // MARK: - Field
    get #isSpoiler() {
        return this.#field.querySelector('[data-watch-spoiler]').getAttribute('aria-pressed') === 'true'
    }

    set #isSpoiler(isSpoiler) {
        this.#field.querySelector('[data-watch-spoiler]').setAttribute('aria-pressed', String(isSpoiler))
    }

    /**
     * Shows why a comment wasn't posted.
     *
     * @param {string} message
     */
    #showError(message) {
        const error = this.#field.querySelector('[data-watch-error]')

        error.textContent = message
        error.hidden = message === ''
    }

    #onInput() {
        this.#showError('')

        if (this.#input.value.trim() === '') {
            this.#draftPosition = null
        } else {
            this.#draftPosition ??= Math.floor(this.#position)
        }

        this.#updateField()
    }

    /**
     * Matches the field to what it writes.
     */
    #updateField() {
        if (!this.#input) {
            return
        }

        const chip = this.#field.querySelector('[data-watch-chip]')
        const { dataset } = this.#field.querySelector('[data-watch-input]')

        dataset.placeholder = this.#parent === null ? dataset.placeholderComment : dataset.placeholderReply
        this.#field.querySelector('[data-watch-send]').disabled = this.#input.value.trim() === ''
        chip.hidden = !this.#isTimed
        this.#updateChip()
    }

    /**
     * Turns the field into a reply to a comment, or back into a new comment.
     *
     * @param {?Object} comment
     */
    #reply(comment) {
        if (!this.#input) {
            return
        }

        const header = this.#field.querySelector('[data-watch-reply]')

        this.#replying = comment
        this.#rows.forEach((row) => row.toggleAttribute('data-replying', this.#comments.get(row) === comment))
        header.hidden = comment === null
        header.querySelector('span').textContent = comment?.username ?? ''
        this.#updateField()
    }

    #updateChip() {
        const chip = this.#field.querySelector('[data-watch-chip]')

        if (!chip || chip.hidden) {
            return
        }

        const position = this.#parent?.position
        const label = CommentPanel.clock(position ?? this.#draftPosition ?? this.#position)

        chip.style.visibility = position === 0 ? 'hidden' : ''

        if (chip.textContent !== label) {
            chip.textContent = label
        }
    }

    #clearField() {
        this.#draftPosition = null
        this.#isSpoiler = false
        this.#input.fill('')
        this.#showError('')
        this.#reply(null)
    }

    async #onSubmit(event) {
        event.preventDefault()

        const content = this.#input.value.trim()

        if (content === '') {
            return
        }

        const replying = this.#replying
        const parent = this.#parent
        const isSpoiler = this.#isSpoiler
        const draftPosition = this.#draftPosition
        const parameters = { content, is_spoiler: isSpoiler }

        if (parent === null) {
            parameters.position = this.#isTimed ? draftPosition ?? Math.floor(this.#position) : 0
        } else {
            parameters.parent_id = parent.id
        }

        this.#clearField()

        try {
            const { data } = await this.#request(this.#url, parameters)
            const comment = { ...this.#prepare(data[0]), isPosted: true }

            if (parent === null) {
                this.#addComment(comment)
            } else {
                this.#addReply(parent, comment)
            }
        } catch (error) {
            if (this.#input.value !== '') {
                return
            }

            this.#draftPosition = draftPosition
            this.#isSpoiler = isSpoiler
            this.#input.fill(content)
            this.#reply(replying)
            this.#showError(error.message)
        }
    }

    #addComment(comment) {
        this.#total++

        if (this.#isTimed) {
            this.#addToTimeline([comment])
            this.#stage.fly(comment)
        }

        if (!this.#isFollowing && this.#thread === null) {
            this.#list.prepend(this.#row(comment))
        }

        if (this.#thread === null) {
            this.#list.scrollTop = 0
        }

        this.#updateEmpty()
    }

    #addReply(parent, comment) {
        parent.replies++

        if (this.#thread === null && this.#input.value === '') {
            this.#openThread(parent)
        } else if (this.#thread === parent && this.#next === null) {
            this.#list.append(this.#row(comment))
            this.#list.scrollTop = this.#list.scrollHeight
        } else {
            this.#refresh(parent)
        }
    }

    // MARK: - Actions
    async #heart(comment) {
        if (!this.#requireAccount()) {
            return
        }

        const setHearted = (isHearted) => {
            if (comment.isHearted !== isHearted) {
                comment.isHearted = isHearted
                comment.hearts += isHearted ? 1 : -1
                this.#refresh(comment)
            }
        }
        const wasHearted = comment.isHearted

        setHearted(!wasHearted)

        try {
            const { data } = await this.#request(`/comments/${comment.id}/heart`, {})

            setHearted(data.isHearted)
        } catch (error) {
            setHearted(wasHearted)
            console.error(error)
        }
    }

    async #report({ id, reason, details }) {
        try {
            await this.#request(`/comments/${id}/report`, { reason_key: reason, details })
            window.dispatchEvent(new CustomEvent('comment-reported', { detail: { id } }))
        } catch (error) {
            window.dispatchEvent(new CustomEvent('comment-report-failed', { detail: { id, message: error.message } }))
        }
    }

    async #delete({ id }) {
        try {
            await this.#request(`/comments/${id}/delete`, {})
        } catch (error) {
            window.dispatchEvent(new CustomEvent('comment-delete-failed'))
            console.error(error)

            return
        }

        window.dispatchEvent(new CustomEvent('comment-deleted'))

        if (this.#replying?.id === id) {
            this.#reply(null)
        }

        if (this.#thread !== null && this.#thread.id !== id) {
            this.#thread.replies--
            this.#removeRow(id)

            return
        }

        this.#timeline = this.#timeline.filter((comment) => comment.id !== id)
        this.#total--

        if (this.#thread !== null) {
            this.#openThread(null)

            return
        }

        this.#removeRow(id)
        this.#updateEmpty()
    }

    #removeRow(id) {
        this.#rows.filter((row) => this.#comments.get(row).id === id).forEach((row) => row.remove())
    }

    /**
     * Reads comments from the server, or sends it a change.
     *
     * @param {string} url
     * @param {?Object} parameters
     *
     * @returns {Promise<Object>}
     */
    async #request(url, parameters = null) {
        const response = await fetch(url, parameters === null ? { headers: { Accept: 'application/json' } } : {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
            },
            body: JSON.stringify(parameters),
        })
        const result = await response.json().catch(() => ({}))

        if (!response.ok) {
            throw new Error(result.errors?.[0]?.detail || result.message || this.#element.dataset.errorMessage)
        }

        return result
    }
}
