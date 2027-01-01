import './emoji'
import './gif'
import './markdown'
import localLibrary from './db'
import EmojiNames from './helpers/emoji-names'
import FeedViewTracker from './helpers/feed-view-tracker'
import GlyphPreferences from './helpers/glyph-preferences'
import Glyphs from './helpers/glyphs'
import LibraryOutbox from './helpers/library/LibraryOutbox'
import Motion from './helpers/motion'
import Position from './helpers/position'

const feedViewTracker = new FeedViewTracker()

const EPISODE_WATCH_HOLD_DELAY = 450
const ARCHIVE_VISIT_STORAGE_KEY = 'kurozora:archiveVisitedAt'

let episodeWatchSliding = false

document.addEventListener('touchmove', (event) => {
    if (episodeWatchSliding) {
        event.preventDefault()
    }
}, { passive: false })

function markArchiveVisit() {
    if (!/^\/(anime|manga|games)\/seasons\/archive/.test(window.location.pathname)) {
        return
    }

    try {
        window.sessionStorage.setItem(ARCHIVE_VISIT_STORAGE_KEY, Date.now().toString())
    } catch {
    }
}

function hasVisitedArchive() {
    try {
        return window.sessionStorage.getItem(ARCHIVE_VISIT_STORAGE_KEY) !== null
    } catch {
        return false
    }
}

document.addEventListener('livewire:navigated', markArchiveVisit)
markArchiveVisit()

function predictVote(state, direction) {
    const tapped = direction === 'helpful'
    const predicted = state.helpful === tapped ? null : tapped
    let { helpfulCount, unhelpfulCount } = state

    if (state.helpful === true) {
        helpfulCount = Math.max(0, helpfulCount - 1)
    } else if (state.helpful === false) {
        unhelpfulCount = Math.max(0, unhelpfulCount - 1)
    }

    if (predicted === true) {
        helpfulCount++
    } else if (predicted === false) {
        unhelpfulCount++
    }

    return { helpful: predicted, helpfulCount, unhelpfulCount }
}

function helpfulnessLockup({ id, spoiler, storageKey, helpful, helpfulCount, unhelpfulCount, authenticated, signInUrl, event }) {
    return {
        isDisabled: false,
        helpful,
        helpfulCount,
        unhelpfulCount,
        deleted: false,
        busy: false,

        init() {
            this.isDisabled = spoiler && !sessionStorage.getItem(storageKey + id)
        },

        dismissSpoiler() {
            this.isDisabled = false
            sessionStorage.setItem(storageKey + id, '1')
        },

        signedIn() {
            if (authenticated) {
                return true
            }

            window.Livewire.navigate(signInUrl)

            return false
        },

        vote(direction) {
            if (!this.signedIn()) {
                return
            }

            Object.assign(this, predictVote(this, direction))
            this.busy = true
            window.Livewire.dispatch(event, { id, direction })
        },

        syncVote({ id: updatedId, helpful, helpfulCount, unhelpfulCount }) {
            if (updatedId !== id) {
                return
            }

            this.helpful = helpful
            this.helpfulCount = helpfulCount
            this.unhelpfulCount = unhelpfulCount
            this.busy = false
        },

        syncDelete({ id: updatedId }) {
            if (updatedId !== id) {
                return
            }

            this.deleted = true
        },
    }
}

function selection(property, rowValue = () => true) {
    const attribute = 'data-' + property.replace(/[A-Z]/g, (letter) => '-' + letter.toLowerCase())

    return {
        selectMode: false,
        selected: {},

        get selectedKeys() {
            return Object.keys(this.selected)
        },

        get hasSelection() {
            return this.selectedKeys.length > 0
        },

        get selectionCount() {
            return this.selectedKeys.length
        },

        get visibleRows() {
            return Array.from(this.$root.querySelectorAll('[' + attribute + ']'))
        },

        get allSelected() {
            const rows = this.visibleRows

            return rows.length > 0 && rows.every((row) => this.selected[row.dataset[property]] !== undefined)
        },

        isSelected(key) {
            return this.selected[key] !== undefined
        },

        toggleSelection(key, value = true) {
            if (this.selected[key] !== undefined) {
                delete this.selected[key]
            } else {
                this.selected[key] = value
            }
        },

        enterSelectMode() {
            this.selectMode = true
            this.selected = {}
        },

        exitSelectMode() {
            this.selectMode = false
            this.selected = {}
        },

        toggleSelectAll() {
            if (this.allSelected) {
                this.selected = {}
                return
            }

            this.visibleRows.forEach((row) => {
                this.selected[row.dataset[property]] = rowValue(row)
            })
        },
    }
}

document.addEventListener('alpine:init', () => {
    const Alpine = window.Alpine

    Alpine.data('libraryButton', ({ type, id, slug, kind, status, authenticated }) => ({
        status: String(status),
        busy: false,

        init() {
            this.readLocal()
        },

        readLocal() {
            if (!authenticated) {
                this.status = String(localLibrary.status(kind, slug) ?? -1)
            }
        },

        readSynced({ kind: changedKind, changed }) {
            const copy = window.librarySync.copy(kind)

            if (authenticated && !this.busy && changedKind === kind && changed.has(slug) && copy.isLoaded) {
                this.status = String(copy.value(slug, 'status') ?? -1)
            }
        },

        async update() {
            const status = Number(this.status)

            if (!authenticated) {
                localLibrary.save(kind, slug, status)
                return
            }

            this.busy = true

            if (!navigator.onLine || await window.librarySync.isWaiting(kind, slug)) {
                const { status: statusChange, removal } = LibraryOutbox.changes

                window.librarySync.change(status < 0 ? removal : statusChange, kind, [slug], status < 0 ? null : status)
                window.dispatchEvent(new CustomEvent('library-updated', { detail: { type, id, status } }))
                return
            }

            window.Livewire.dispatch('library-update', { type, id, status, fromArchive: hasVisitedArchive() })
        },

        sync({ type: updatedType, id: updatedId, status }) {
            if (updatedType !== type || updatedId !== id) {
                return
            }

            this.status = String(status)
            this.busy = false
        },
    }))

    Alpine.data('guestLibrary', (kind) => ({
        async init() {
            if (!this.$wire.isLoaded) {
                this.$wire.load(await localLibrary.slugs(kind))
            }
        },
    }))

    // Opens rating dialogs from what the page already knows, without waiting for the server.
    Alpine.data('ratingDialogs', () => ({
        matches({ type, id }) {
            return (type ?? this.$wire.modelType) === this.$wire.modelType && String(id) === String(this.$wire.modelID)
        },

        presentRestriction() {
            if (!this.$wire.ratingRestriction) {
                return false
            }

            this.$wire.showingRatingRestriction = true

            return true
        },

        confirmRemoval() {
            if (this.$wire.hasReview) {
                this.$wire.confirmingRemoval = true
            }
        },

        showReviewBox({ id }) {
            if (id !== this.$wire.reviewBoxID || this.presentRestriction()) {
                return
            }

            if (this.$wire.hasLoadedReview) {
                this.$wire.showPopup = true
            }
        },

        forgetRestriction(detail) {
            if (this.matches(detail)) {
                this.$wire.ratingRestriction = null
            }
        },

        learnReview(detail) {
            if (this.matches(detail)) {
                this.$wire.hasReview = detail.hasReview
            }
        },
    }))

    Alpine.store('episodeSeasonRanges', {})

    Alpine.data('episodeWatchButton', ({ id, count, number, title, link, shareItem, editUrl, season, knowsWatchedRange, firstWatchedNumber, firstUnwatchedNumber, viewingsUrl, countTemplate, showsRange, rangeTemplate, authenticated, signInUrl }) => ({
        count,
        watched: count > 0,
        seasonKey: season ?? `episode-${id}`,
        menuTitle: title,
        showsRange,
        busy: false,
        menuOpen: false,
        menuTrigger: null,
        stopFollowing: null,
        pinned: false,
        pinnable: false,
        holdTimer: null,
        pendingTap: false,
        held: false,
        pressing: false,
        highlighted: null,
        startX: 0,
        startY: 0,
        openedAt: 0,
        releasedAt: 0,

        get countLabel() {
            return countTemplate.replace(':count', this.count)
        },

        get rangeLabel() {
            return rangeTemplate.replace(':number', number)
        },

        get rangeHasWatched() {
            return this.watched || this.rangeIncludes('firstWatchedNumber')
        },

        get rangeHasUnwatched() {
            return !this.watched || this.rangeIncludes('firstUnwatchedNumber')
        },

        rangeIncludes(key) {
            const range = Alpine.store('episodeSeasonRanges')[this.seasonKey]

            if (range === undefined) {
                return true
            }

            return range[key] !== null && range[key] <= number
        },

        init() {
            if (knowsWatchedRange) {
                Alpine.store('episodeSeasonRanges')[this.seasonKey] = { firstWatchedNumber, firstUnwatchedNumber }
            }

            this.$watch('menuOpen', (isOpen) => {
                this.setExpanded(this.menuTrigger, isOpen)

                if (!isOpen) {
                    this.stopFollowing?.()
                }
            })
        },

        destroy() {
            this.stopFollowing?.()
        },

        tap() {
            if (!authenticated) {
                window.Livewire.navigate(signInUrl)
                return
            }

            if (this.count > 1) {
                this.openDialog('unwatch')
                return
            }

            this.markWatched(this.count === 0)
        },

        markWatched(isWatched) {
            this.busy = true
            window.Livewire.dispatch('episode-watch', { id, watched: isWatched })
        },

        confirmUnwatch({ id: unwatchedId }) {
            if (unwatchedId === id) {
                this.openDialog('unwatch')
            }
        },

        press(event) {
            if (event.button !== 0) {
                return
            }

            this.pendingTap = true
            this.held = false
            this.pressing = true
            this.startX = event.clientX
            this.startY = event.clientY
            event.currentTarget.setPointerCapture?.(event.pointerId)

            this.holdTimer = setTimeout(() => {
                this.holdTimer = null
                this.pendingTap = false
                this.held = true
                episodeWatchSliding = this.pressing
                navigator.vibrate?.(10)
                this.openMenu()
            }, EPISODE_WATCH_HOLD_DELAY)
        },

        move(event) {
            if (this.pendingTap && (Math.abs(event.clientX - this.startX) > 8 || Math.abs(event.clientY - this.startY) > 8)) {
                this.cancel()
                return
            }

            if (this.held && this.pressing) {
                this.highlight(this.itemAt(event))
            }
        },

        release(event) {
            if (event.button !== 0) {
                return
            }

            const shouldTap = this.pendingTap
            this.cancel()
            this.pressing = false
            episodeWatchSliding = false

            if (shouldTap) {
                this.tap()
                return
            }

            if (this.held) {
                this.releasedAt = Date.now()
                const item = this.itemAt(event)
                this.highlight(null)
                item?.click()
            }
        },

        cancel() {
            clearTimeout(this.holdTimer)
            this.holdTimer = null
            this.pendingTap = false
        },

        abort() {
            this.cancel()
            this.pressing = false
            this.highlight(null)
            episodeWatchSliding = false
        },

        context(event) {
            event.preventDefault()

            this.cancel()
            this.held = true
            this.openMenu()
        },

        itemAt(event) {
            const item = document.elementFromPoint(event.clientX, event.clientY)?.closest('[data-menu-item]')

            return item && this.$refs.panel?.contains(item) ? item : null
        },

        highlight(item) {
            if (item === this.highlighted) {
                return
            }

            this.highlighted?.classList.remove('bg-tint', 'btn-text-tinted')
            item?.classList.add('bg-tint', 'btn-text-tinted')
            this.highlighted = item
        },

        ensurePanel() {
            if (this.$refs.panel) {
                return
            }

            const panel = document.getElementById('episode-watch-menu')?.content.firstElementChild?.cloneNode(true)

            if (panel) {
                this.$root.append(panel)
                Alpine.initTree(panel)
            }
        },

        openMenu(trigger = this.$refs.trigger, point = null) {
            this.ensurePanel()

            const isKeyboard = trigger.matches(':focus-visible')

            if (this.menuTrigger !== trigger) {
                this.setExpanded(this.menuTrigger, false)
            }

            this.menuTrigger = trigger
            this.updatePinState()
            this.menuOpen = true
            this.openedAt = Date.now()
            this.setExpanded(trigger, true)
            window.dispatchEvent(new CustomEvent('menu-opened', { detail: { source: this.$root } }))
            this.$nextTick(() => {
                this.stopFollowing?.()
                this.stopFollowing = Position.follow(this.$refs.panel, trigger, point)

                if (isKeyboard) {
                    this.menuItems()[0]?.focus()
                }
            })
        },

        pinTarget() {
            return this.menuTrigger.matches('[data-sidebar-pin]')
                ? this.menuTrigger
                : this.$root.closest('[data-episode-lockup]')?.querySelector('[data-catalog-item^="9."]') ?? null
        },

        updatePinState() {
            const state = { target: this.pinTarget(), isPinned: false, isPinnable: false }

            if (state.target) {
                window.dispatchEvent(new CustomEvent('episode-pin-state', { detail: state }))
            }

            this.pinned = state.isPinned
            this.pinnable = state.isPinnable
        },

        toggleMenuFrom({ trigger, point = null, host = null }) {
            const lockup = this.$root.closest('[data-episode-lockup]')
            const isOwnTrigger = host === null
                ? lockup !== null && trigger?.closest('[data-episode-lockup]') === lockup
                : host === this.$root

            if (!isOwnTrigger) {
                return
            }

            if (this.menuOpen && this.menuTrigger === trigger && !point) {
                this.closeMenu()
                return
            }

            this.openMenu(trigger, point)
        },

        closeMenu(restoresFocus = false) {
            if (!this.menuOpen) {
                return
            }

            this.menuOpen = false

            if (restoresFocus) {
                this.menuTrigger?.focus()
            }
        },

        setExpanded(trigger, isExpanded) {
            if (trigger?.hasAttribute('aria-expanded')) {
                trigger.setAttribute('aria-expanded', String(isExpanded))
            }
        },

        menuItems(flyout = null) {
            const items = [...(flyout ?? this.$refs.panel).querySelectorAll('[role="menuitem"]')]

            return flyout ? items : items.filter((item) => !item.closest('[data-submenu-flyout]'))
        },

        navigateMenu(event) {
            const item = event.target.closest('[role="menuitem"]')
            const flyout = item?.closest('[data-submenu-flyout]') ?? null
            const items = this.menuItems(flyout)
            const index = items.indexOf(item)
            const opensSubmenu = item?.hasAttribute('data-submenu-trigger') ?? false
            const forwardKey = Position.isRTL() ? 'ArrowLeft' : 'ArrowRight'
            const backwardKey = Position.isRTL() ? 'ArrowRight' : 'ArrowLeft'

            if (event.key === 'ArrowDown') {
                items[(index + 1) % items.length]?.focus()
            } else if (event.key === 'ArrowUp') {
                items[index <= 0 ? items.length - 1 : index - 1]?.focus()
            } else if (event.key === 'Home') {
                items[0]?.focus()
            } else if (event.key === 'End') {
                items[items.length - 1]?.focus()
            } else if (opensSubmenu && [forwardKey, 'Enter', ' '].includes(event.key)) {
                this.menuItems(item.closest('[data-submenu]').querySelector('[data-submenu-flyout]'))[0]?.focus()
            } else if (flyout && event.key === backwardKey) {
                flyout.closest('[data-submenu]').querySelector('[data-submenu-trigger]')?.focus()
            } else {
                if (event.key === 'Tab') {
                    this.closeMenu()
                }

                return
            }

            event.preventDefault()
        },

        closeMenuUnless(event) {
            if (event.detail?.source !== this.$root) {
                this.menuOpen = false
            }
        },

        closeMenuFromOutside() {
            if (Date.now() - this.openedAt > 400 && Date.now() - this.releasedAt > 300) {
                this.menuOpen = false
            }
        },

        menuAction(action) {
            this.closeMenu(this.$refs.panel.contains(document.activeElement))

            switch (action) {
                case 'copy-title':
                    navigator.clipboard?.writeText(title)
                    break
                case 'copy-link':
                    navigator.clipboard?.writeText(link)
                    break
                case 'posts':
                    window.Livewire.navigate(`${link}/posts`)
                    break
                case 'share':
                    window.dispatchEvent(new CustomEvent('share', { detail: { item: shareItem, url: link, title } }))
                    break
                case 'edit':
                    window.Livewire.navigate(editUrl)
                    break
                case 'watch':
                    this.markWatched(true)
                    break
                case 'again':
                    this.busy = true
                    window.Livewire.dispatch('episode-watch-again', { id })
                    break
                case 'through-watched':
                    window.Livewire.dispatch('episodes-watch-through', { id, watched: true })
                    break
                case 'unwatch':
                    this.tap()
                    break
                case 'pin':
                    window.dispatchEvent(new CustomEvent('episode-pin-toggled', { detail: { target: this.pinTarget() } }))
                    break
                default:
                    this.openDialog(action)
            }
        },

        openDialog(name) {
            window.dispatchEvent(new CustomEvent('episode-viewing-dialog', {
                detail: { name, id, number, title, viewingsUrl, count: this.count },
            }))
        },

        sync({ id: updatedId, watched, count: updatedCount, firstWatchedNumber: updatedFirstWatchedNumber, firstUnwatchedNumber: updatedFirstUnwatchedNumber }) {
            if (updatedId !== id) {
                return
            }

            if (knowsWatchedRange && updatedFirstWatchedNumber !== undefined && updatedFirstUnwatchedNumber !== undefined) {
                Alpine.store('episodeSeasonRanges')[this.seasonKey] = {
                    firstWatchedNumber: updatedFirstWatchedNumber,
                    firstUnwatchedNumber: updatedFirstUnwatchedNumber,
                }
            }

            this.watched = watched
            this.count = updatedCount ?? (watched ? Math.max(this.count, 1) : 0)
            this.busy = false
            this.$root.dataset.episode = JSON.stringify({ ...JSON.parse(this.$root.dataset.episode), count: this.count })
            this.$dispatch('episode-synced', { id })
        },
    }))

    Alpine.data('upNextList', () => ({
        replacing: {},

        async replace(event) {
            const id = event.detail.id
            const row = event.target.closest('[data-episode-lockup]')

            if (!row || this.replacing[id]) {
                return
            }

            this.replacing[id] = true

            try {
                const template = document.createElement('template')
                template.innerHTML = (await this.$wire.nextEpisodeRow(id)).trim()
                row.replaceWith(...template.content.childNodes)
            } finally {
                delete this.replacing[id]
            }
        },
    }))

    Alpine.data('episodeViewingDialogs', ({ subtitleTemplate, unwatchTemplate, throughTemplate }) => ({
        episode: null,
        historyHTML: '',
        past: { when: 'date', date: '', time: '', times: 1 },
        edit: { viewing: null, when: 'date', date: '', time: '' },

        get subtitle() {
            return this.episode ? subtitleTemplate.replace(':number', this.episode.number).replace(':title', this.episode.title) : ''
        },

        get unwatchMessage() {
            return unwatchTemplate.replace(':count', this.episode?.count ?? 0)
        },

        get throughMessage() {
            return throughTemplate.replace(':number', this.episode?.number ?? 1)
        },

        open({ name, ...episode }) {
            this.episode = episode

            for (const dialog of ['history', 'past', 'edit', 'unwatch', 'through-unwatched']) {
                if (dialog !== name) {
                    this.$dispatch('close-modal', { id: `episode-viewing-${dialog}` })
                }
            }

            if (name === 'past') {
                this.past = { when: 'date', date: this.localToday(), time: '', times: 1 }
            } else if (name === 'history') {
                this.historyHTML = ''
                this.loadHistory()
            }

            this.$dispatch('open-modal', { id: `episode-viewing-${name}` })
        },

        loadHistory() {
            if (!this.episode?.viewingsUrl) {
                return
            }

            fetch(this.episode.viewingsUrl, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then((response) => response.ok ? response.text() : '')
                .then((html) => this.historyHTML = html)
        },

        refresh({ id }) {
            if (this.episode?.id === id) {
                this.loadHistory()
            }
        },

        removeViewing(viewing) {
            window.dispatchEvent(new CustomEvent('episode-viewing-remove-modal', {
                detail: { id: this.episode.id, viewing },
            }))
        },

        editViewing(values) {
            this.edit = { ...values }
            this.$dispatch('open-modal', { id: 'episode-viewing-edit' })
        },

        saveViewing() {
            window.Livewire.dispatch('episode-viewing-update', {
                id: this.episode.id,
                viewing: this.edit.viewing,
                ...this.viewingMoment(this.edit),
            })
            this.$dispatch('close-modal', { id: 'episode-viewing-edit' })
        },

        addPastViewing() {
            window.Livewire.dispatch('episode-viewings-add', {
                id: this.episode.id,
                ...this.viewingMoment(this.past),
                times: Math.min(99, Math.max(1, Number(this.past.times) || 1)),
            })
            this.$dispatch('close-modal', { id: 'episode-viewing-past' })
        },

        viewingMoment({ when, date, time }) {
            const isDated = when === 'date' && date !== ''

            return {
                date: isDated ? date : null,
                time: isDated && time !== '' ? time : null,
            }
        },

        confirmUnwatch() {
            window.Livewire.dispatch('episode-watch', { id: this.episode.id, watched: false, knownCount: this.episode.count })
            this.$dispatch('close-modal', { id: 'episode-viewing-unwatch' })
        },

        confirmThroughUnwatch() {
            window.Livewire.dispatch('episodes-watch-through', { id: this.episode.id, watched: false })
            this.$dispatch('close-modal', { id: 'episode-viewing-through-unwatched' })
        },

        localToday() {
            const now = new Date()

            return new Date(now.getTime() - now.getTimezoneOffset() * 60000).toISOString().slice(0, 10)
        },
    }))

    Alpine.data('seasonWatchButton', ({ id, watched, authenticated, signInUrl }) => ({
        watched,
        busy: false,

        toggle() {
            if (!authenticated) {
                window.Livewire.navigate(signInUrl)
                return
            }

            if (this.watched) {
                window.dispatchEvent(new CustomEvent('season-unwatch-modal', { detail: { id, watched: false } }))
                return
            }

            this.busy = true
            window.Livewire.dispatch('season-watch', { id, watched: true })
        },

        sync({ id: updatedId, watched }) {
            if (updatedId !== id) {
                return
            }

            this.watched = watched
            this.busy = false
        },
    }))

    Alpine.data('reminderButton', ({ type, id, reminded, authenticated, signUpUrl }) => ({
        reminded,
        busy: false,

        remind() {
            if (this.reminded) {
                return
            }

            if (!authenticated) {
                window.Livewire.navigate(signUpUrl)
                return
            }

            this.busy = true
            window.dispatchEvent(new CustomEvent('kurozora:reminder-turned-on'))
            window.Livewire.dispatch('title-remind', { type, id })
        },

        sync({ type: updatedType, id: updatedId, reminded }) {
            if (updatedType !== type || updatedId !== id) {
                return
            }

            this.reminded = reminded
            this.busy = false
        },
    }))

    Alpine.data('titleActions', ({ type, id, slug, kind, tracking, favorited, reminded }) => ({
        tracking,
        favorited,
        reminded,
        busy: false,

        async favorite() {
            this.busy = true

            if (!navigator.onLine || await window.librarySync.isWaiting(kind, slug)) {
                this.favorited = !this.favorited
                this.busy = false
                window.librarySync.change(LibraryOutbox.changes.favorite, kind, [slug], this.favorited)
                return
            }

            window.Livewire.dispatch('title-favorite', { type, id })
        },

        async remind() {
            if (!this.reminded) {
                window.dispatchEvent(new CustomEvent('kurozora:reminder-turned-on'))
            }

            this.busy = true

            if (!navigator.onLine || await window.librarySync.isWaiting(kind, slug)) {
                this.reminded = !this.reminded
                this.busy = false
                window.librarySync.change(LibraryOutbox.changes.reminder, kind, [slug], this.reminded)
                return
            }

            window.Livewire.dispatch('title-remind', { type, id })
        },

        readSynced({ kind: changedKind, changed }) {
            const copy = window.librarySync.copy(kind)

            if (this.busy || changedKind !== kind || !changed.has(slug) || !copy.isLoaded) {
                return
            }

            this.tracking = copy.has(slug)
            this.favorited = copy.value(slug, 'favorite') === 1
            this.reminded = copy.value(slug, 'reminder') === 1
        },

        syncLibrary({ type: updatedType, id: updatedId, status }) {
            if (updatedType !== type || updatedId !== id) {
                return
            }

            this.tracking = Number(status) >= 0

            if (!this.tracking) {
                this.favorited = false
                this.reminded = false
            }
        },

        syncFavorite({ type: updatedType, id: updatedId, favorited }) {
            if (updatedType !== type || updatedId !== id) {
                return
            }

            this.favorited = favorited
            this.busy = false
        },

        syncReminder({ type: updatedType, id: updatedId, reminded }) {
            if (updatedType !== type || updatedId !== id) {
                return
            }

            this.reminded = reminded
            this.busy = false
        },
    }))

    Alpine.data('addToLibraryPrompt', ({ type, id, status }) => ({
        busy: false,

        add() {
            this.busy = true
            window.Livewire.dispatch('library-update', { type, id, status, fromArchive: hasVisitedArchive() })
        },

        dismiss() {
            const url = new URL(window.location.href)

            url.searchParams.delete('add_to_library')
            window.history.replaceState(window.history.state, '', url)

            this.$dispatch('close')
        },

        sync({ type: updatedType, id: updatedId }) {
            if (updatedType !== type || updatedId !== id) {
                return
            }

            this.busy = false
            this.dismiss()
        },
    }))

    Alpine.data('profileActions', ({ id, blocked, muted, followersCount }) => ({
        blocked,
        muted,
        followersCount,
        showBlockedPosts: false,
        busy: false,

        toggleBlock() {
            this.busy = true
            window.Livewire.dispatch('user-block', { id })
        },

        syncBlock({ id: updatedId, blocked }) {
            if (updatedId !== id) {
                return
            }

            this.blocked = blocked
            this.showBlockedPosts = false
            this.busy = false
            this.$dispatch('close-modal', { id: 'block-user' })
        },

        toggleMute() {
            this.busy = true
            window.Livewire.dispatch('user-mute', { id })
        },

        syncMute({ id: updatedId, muted }) {
            if (updatedId !== id) {
                return
            }

            this.muted = muted
            this.busy = false
        },

        syncFollowers({ userID, followersCount }) {
            if (userID !== id) {
                return
            }

            this.followersCount += followersCount
        },

        get followersLabel() {
            if (this.followersCount === 0) {
                return '0'
            }

            const suffixes = ['', 'K', 'M', 'B', 'T']
            const index = Math.max(0, Math.min(suffixes.length - 1, Math.floor(Math.log(Math.abs(this.followersCount)) / Math.log(1000))))

            return (this.followersCount / 1000 ** index).toLocaleString(undefined, { maximumFractionDigits: 0 }) + suffixes[index]
        },
    }))

    Alpine.data('profilePosts', ({ filter, sort, showsHighlights }) => ({
        filter: 'showcase',
        sort,
        showsHighlights,
        postsFilter: filter,
        listedFilter: filter,
        listedSort: sort,
        loading: false,
        profile: null,

        init() {
            this.profile = this.$root
        },

        get showsPosts() {
            return this.filter === this.postsFilter
        },

        get showsShowcase() {
            return this.filter === 'showcase'
        },

        async show(filter, sort = this.sort) {
            this.holdHeight()
            this.filter = filter
            this.sort = sort

            if (['all', 'posts'].includes(filter)) {
                this.postsFilter = filter
            }

            if (this.showsShowcase || (filter === this.listedFilter && sort === this.listedSort)) {
                return
            }

            this.listedFilter = filter
            this.listedSort = sort
            await this.reload()
        },

        async reload() {
            this.holdHeight()
            this.loading = true

            try {
                await this.$wire.$island('posts').showPosts(this.listedFilter, this.sort)
            } finally {
                this.loading = false
            }
        },

        async syncHighlight({ highlighted }) {
            this.showsHighlights = this.showsHighlights || highlighted

            if (this.filter === 'highlights') {
                await this.reload()
            }
        },

        // Keeps the tabs in place when the next tab is shorter.
        holdHeight() {
            this.profile.style.minHeight = `${Math.max(0, window.innerHeight - this.profile.getBoundingClientRect().top)}px`
        },
    }))

    Alpine.data('postReplies', ({ sort }) => ({
        sort,
        loading: false,

        async show(sort) {
            if (sort === this.sort) {
                return
            }

            this.sort = sort
            this.loading = true

            try {
                await this.$wire.$island('posts').sortReplies(sort)
            } finally {
                this.loading = false
            }
        },
    }))

    Alpine.data('postLockup', ({ id, content, mentions, glyphs, hashtagIcons, hasLinkPreview, covered, roomLink, hearted, hearts, reposted, reposts, own, pinned, highlighted, bookmarked, bookmarks, muted, author, detailsUrl, shareTitle, authenticated, signInUrl }) => ({
        displayContent: '',
        displayImages: '',
        sticker: null,
        hasLargeGlyphs: false,
        isTextCut: false,
        isExpanded: false,
        namesText: false,
        isTextRevealed: false,
        author,
        pinned,
        highlighted,
        bookmarked,
        bookmarks,
        muted,
        hearted,
        hearts,
        reposted,
        reposts,
        deleted: false,
        busy: false,
        bursting: false,
        pendingHeartBump: null,
        burstIcon: Object.values(hashtagIcons || {})[0] ?? null,
        post: null,

        init() {
            this.post = this.$root
            this.render(content)

            this.selectionListener = () => this.syncGlyphSelection()
            document.addEventListener('selectionchange', this.selectionListener)
            feedViewTracker.observe(this.$root, id)

            this.$nextTick(() => {
                const text = this.$refs.text

                if (!text) return

                this.textObserver = new ResizeObserver(() => this.measureText(text))
                this.textObserver.observe(text)
            })
        },

        destroy() {
            document.removeEventListener('selectionchange', this.selectionListener)
            feedViewTracker.unobserve(this.$root)
            this.textObserver?.disconnect()
        },

        measureText(text) {
            if (!this.isExpanded && text.isConnected) {
                this.isTextCut = !this.hasLargeGlyphs && text.scrollHeight > text.clientHeight + 1
            }
        },

        render(text) {
            content = text
            const trimmed = text.replace(/\/?\s*$/, '')
            const written = roomLink !== null && trimmed.endsWith(roomLink) ? trimmed.slice(0, -roomLink.length) : text
            const stripped = written.replace(/(?<!\]\()(?:https?|http):\/\/[\n\S]+$/, (match) => (window.markdown.isImageUrl(match) || !hasLinkPreview) ? match : '')
            const attached = stripped.match(Glyphs.attachedPattern)
            const sticker = attached === null ? null : Glyphs.find(attached[1], glyphs)
            const words = sticker === null ? stripped : stripped.replace(attached[0], '')
            const html = window.markdown.parse(words.trim(), 0, null, true, mentions, glyphs, hashtagIcons, covered)

            Object.assign(this, this.splitImages(html))
            this.sticker = sticker === null ? null : { ...sticker, name: attached[1], image: Glyphs.source(sticker) }

            if (covered) {
                this.isTextRevealed = false
                this.$nextTick(() => this.nameCovers())
            }
        },

        // Separates the images at the end from the text.
        splitImages(html) {
            const text = document.createElement('template')
            const images = document.createElement('div')
            const isImage = node => node instanceof Element && (node.matches('img.rounded-lg:not([data-emoji-token]), [data-post-image]') || node.querySelector('[data-post-image]') !== null)
            const isBlank = node => node instanceof Text && node.data.trim() === ''

            text.innerHTML = html

            for (let last = text.content.lastChild; isImage(last) || isBlank(last); last = text.content.lastChild) {
                if (isImage(last)) {
                    images.prepend(last)
                } else {
                    last.remove()
                }
            }

            Glyphs.separateEmoji(text.content)

            return { displayContent: text.innerHTML, displayImages: images.innerHTML, hasLargeGlyphs: Glyphs.areAlone(text.content) }
        },

        showGlyph(event) {
            const element = event.target.closest('[data-glyph]')

            if (!element || element.closest('.spoiler, a')) {
                return
            }

            const name = element.dataset.glyph
            const glyph = Glyphs.find(name, glyphs)

            event.preventDefault()
            window.dispatchEvent(new CustomEvent('glyph-info', {
                detail: { anchor: element, glyph: glyph === null ? { token: name, character: name } : { ...glyph, token: name.split('+')[0] } },
            }))
        },

        // Only the first cover names what's below it.
        nameCovers() {
            this.post.querySelectorAll('[data-content-warning] [data-text-cover]').forEach(cover => {
                cover.title = cover.closest('[data-content-warning]').dataset.contentWarning
            })
            this.post.querySelectorAll('[data-post-image]:not(:has([data-post-cover]))').forEach(image => image.append(this.$refs.imageCover.content.cloneNode(true)))

            const covers = [...this.post.querySelectorAll('[data-post-cover]')]
            covers.forEach((cover, index) => cover.querySelectorAll('[data-post-cover-label]').forEach(label => {
                label.style.display = index === 0 ? '' : 'none'
            }))
            this.namesText = covers.length === 0
        },

        revealText() {
            this.isTextRevealed = true
            this.post.querySelectorAll('[data-content-warning] [data-text-cover]').forEach(cover => {
                cover.classList.replace('spoiler', 'spoiled')
                cover.classList.remove('pointer-events-auto')
                ;['role', 'tabindex', 'title'].forEach(name => cover.removeAttribute(name))
            })
        },

        syncGlyphSelection() {
            const images = this.$root.querySelectorAll('img[data-emoji-token]')
            const sel = window.getSelection()

            if (!sel.rangeCount || sel.isCollapsed) {
                images.forEach(img => { img.style.outline = '' })
                return
            }

            const range = sel.getRangeAt(0)
            images.forEach(img => {
                img.style.outline = range.intersectsNode(img) ? '2px solid var(--tint-color)' : ''
            })
        },

        signedIn() {
            if (authenticated) {
                return true
            }

            window.Livewire.navigate(signInUrl)

            return false
        },

        heart() {
            if (!this.signedIn()) {
                return
            }

            if (!this.hearted) {
                this.hearted = true
                this.bursting = true
                this.pendingHeartBump = () => { this.hearts = (this.hearts || 0) + 1 }
                setTimeout(() => {
                    this.pendingHeartBump?.()
                    this.pendingHeartBump = null
                }, 280)
                setTimeout(() => { this.bursting = false }, 1050)
            } else {
                this.hearted = false
                this.hearts = Math.max(0, (this.hearts || 0) - 1)
                this.pendingHeartBump = null
            }

            this.busy = true
            window.Livewire.dispatch('post-heart', { id })
        },

        repost() {
            if (!this.signedIn()) {
                return
            }

            this.busy = true
            window.Livewire.dispatch('post-repost', { id })
        },

        bookmark() {
            if (!this.signedIn()) {
                return
            }

            this.countBookmark(!this.bookmarked)
            window.Livewire.dispatch('post-bookmark', { id })
        },

        highlight() {
            if (!this.signedIn()) {
                return
            }

            this.busy = true
            window.Livewire.dispatch('post-highlight', { id })
        },

        mute() {
            if (!this.signedIn()) {
                return
            }

            this.busy = true
            window.Livewire.dispatch('post-mute', { id, muted: !this.muted })
        },

        muteAuthor() {
            if (!this.signedIn()) {
                return
            }

            this.busy = true
            window.Livewire.dispatch('user-mute', { id: this.author.id })
        },

        reply() {
            const openReply = () => window.dispatchEvent(new CustomEvent('compose-reply'))

            if (new URL(detailsUrl).pathname === window.location.pathname) {
                openReply()
                return
            }

            document.addEventListener('livewire:navigated', () => setTimeout(openReply), { once: true })
            window.Livewire.navigate(detailsUrl)
        },

        // Dropdowns inside the lockup have an `open` property of their own.
        openModal(type) {
            if (!this.signedIn()) {
                return
            }

            this.$dispatch('post-modal', { type, id, content, author: { ...this.author } })
        },

        report() {
            if (!this.signedIn()) {
                return
            }

            this.$dispatch('post-report-modal', { id })
        },

        markAsSpam() {
            if (!this.signedIn()) {
                return
            }

            this.busy = true
            window.Livewire.dispatch('post-mark-as-spam', { id })
        },

        share() {
            this.$dispatch('share', { url: detailsUrl, title: shareTitle, board: this.post.querySelector('[data-board]') })
        },

        makeBoard(board, feedUrl) {
            if (!this.signedIn()) {
                return
            }

            sessionStorage.setItem('shared-board', JSON.stringify(board))

            // The feed's composer takes the board when it's already on the page.
            if (window.dispatchEvent(new CustomEvent('board-shared', { cancelable: true }))) {
                window.Livewire.navigate(feedUrl)
            }
        },

        copyLink() {
            navigator.clipboard?.writeText(detailsUrl)
        },

        follow() {
            if (!this.signedIn()) {
                return
            }

            this.busy = true
            window.Livewire.dispatch('user-follow', { id: this.author.id })
        },

        syncFollow({ id: userID, followed }) {
            if (userID === this.author.id) {
                this.author.followed = followed
                this.busy = false
            }
        },

        syncBlock({ id: userID, blocked }) {
            if (userID === this.author.id) {
                this.author.blocked = blocked
            }
        },

        syncAuthorMute({ id: userID, muted }) {
            if (userID === this.author.id) {
                this.author.muted = muted
                this.busy = false
            }
        },

        syncMute({ id: updatedId, muted }) {
            if (updatedId === id) {
                this.muted = muted
                this.busy = false
            }
        },

        syncBookmark({ id: updatedId, bookmarked }) {
            if (updatedId === id) {
                this.countBookmark(bookmarked)
            }
        },

        countBookmark(bookmarked) {
            if (bookmarked !== this.bookmarked) {
                this.bookmarked = bookmarked
                this.bookmarks = Math.max(0, this.bookmarks + (bookmarked ? 1 : -1))
            }
        },

        syncHeart({ id: updatedId, hearted, count }) {
            if (updatedId !== id) {
                return
            }

            this.pendingHeartBump = null
            this.hearted = hearted
            this.hearts = count
            this.busy = false
        },

        syncRepost({ id: updatedId, reposted, count }) {
            if (updatedId !== id) {
                return
            }

            this.reposted = reposted
            this.reposts = count
            this.busy = false
        },

        syncPin({ id: updatedId, pinned }) {
            if (updatedId === id) {
                this.pinned = pinned
            } else if (own && pinned) {
                this.pinned = false
            }
        },

        syncHighlight({ id: updatedId, highlighted }) {
            if (updatedId === id) {
                this.highlighted = highlighted
                this.busy = false
            }
        },

        syncEdit({ id: updatedId, content: text }) {
            if (updatedId !== id) {
                return
            }

            this.render(text)
        },

        syncDelete({ id: updatedId }) {
            if (updatedId === id) {
                this.deleted = true
            }
        },
    }))

    Alpine.data('postPoll', ({ id, poll, authenticated, signInUrl }) => ({
        poll,
        busy: false,

        vote(index) {
            if (this.busy || this.showsResults) {
                return
            }

            if (!authenticated) {
                window.Livewire.navigate(signInUrl)
                return
            }

            this.busy = true
            window.Livewire.dispatch('post-poll-vote', { id, optionID: Number(this.poll.options[index].id) })
        },

        sync({ id: updatedId, poll }) {
            if (updatedId !== id) {
                return
            }

            this.poll = poll
            this.busy = false
        },

        percentage(index) {
            return this.poll.voteCount === 0 ? 0 : Math.round(this.poll.options[index].voteCount / this.poll.voteCount * 100)
        },

        voteLabel(singular, plural) {
            return (this.poll.voteCount === 1 ? singular : plural).replace(':x', () => this.poll.voteCount.toLocaleString())
        },

        get showsResults() {
            return this.poll.showsResults
        },

        get votedOptionID() {
            return this.poll.votedOptionID
        },
    }))

    Alpine.data('mutedWords', (words) => ({
        words,
        word: '',
        busy: false,

        add() {
            this.set(this.word, true)
        },

        toggle(entry) {
            this.set(entry.word, !entry.muted)
        },

        set(word, muted) {
            this.busy = true
            window.Livewire.dispatch('word-mute', { word, muted })
        },

        sync({ word, muted }) {
            const entry = this.words.find((entry) => entry.word === word)

            if (entry) {
                entry.muted = muted
            } else if (muted) {
                this.words.unshift({ word, muted })
            }

            if (muted) {
                this.word = ''
            }

            this.busy = false
        },
    }))

    Alpine.data('glyphInfo', ({ signInUrl, hasPremium, premium, feedUrl }) => ({
        anchor: null,
        glyph: null,
        title: '',
        others: [],
        favorites: GlyphPreferences.saved.favorites,

        get isLocked() {
            return this.glyph?.isPremium === true && !hasPremium
        },

        get isFavorite() {
            return signInUrl === null && this.favorites.includes(this.glyph?.token)
        },

        async present({ anchor, glyph }) {
            if (glyph.character) {
                await EmojiNames.load()
            }

            this.anchor = anchor
            this.glyph = glyph
            this.title = glyph.character ? `:${EmojiNames.nameFor(glyph.character) ?? 'emoji'}:` : glyph.name
            this.others = []
            this.$dispatch('open-modal', { id: 'glyph-info' })

            if (glyph.isSticker) {
                this.loadOthers(glyph)
            }
        },

        async loadOthers(glyph) {
            const response = await fetch('/feed/glyphs', { headers: { Accept: 'application/json' } }).catch(() => null)
            const stickers = response?.ok ? await response.json() : []

            if (this.glyph.token === glyph.token) {
                this.others = stickers.filter(({ packName, token }) => packName === glyph.packName && token !== glyph.token).slice(0, 5)
            }
        },

        source(glyph) {
            return Glyphs.source(glyph)
        },

        close() {
            this.$dispatch('close-modal', { id: 'glyph-info' })
        },

        toggleFavorite() {
            if (signInUrl === null) {
                GlyphPreferences.toggleFavorite(this.glyph.token)
            } else {
                window.Livewire.navigate(signInUrl)
            }
        },

        getPremium() {
            this.close()
            this.$dispatch('present-subscription-sheet', premium)
        },

        viewAll() {
            this.close()

            // A composer on the page takes the event.
            if (window.dispatchEvent(new CustomEvent('show-stickers', { cancelable: true }))) {
                sessionStorage.setItem('shows-stickers', '')
                window.Livewire.navigate(feedUrl)
            }
        },
    }))

    Alpine.data('postModals', () => ({
        type: null,
        id: null,
        content: '',
        author: { id: null, name: '', blocked: false },
        busy: false,

        open({ type, id, content, author }) {
            this.type = type
            this.id = id
            this.author = author
            this.content = type === 'edit' ? content : ''
            this.busy = false

            if (this.$refs.quoteAuthor) {
                this.$refs.quoteAuthor.selectedIndex = 0
            }

            this.$dispatch('open-modal', { id: 'post-' + type })
        },

        close() {
            if (this.type === null) {
                return
            }

            this.$dispatch('close-modal', { id: 'post-' + this.type })
            this.type = null
        },

        confirmEdit() {
            this.busy = true
            window.Livewire.dispatch('post-edit', { id: this.id, content: this.content })
        },

        confirmDelete() {
            this.busy = true
            window.Livewire.dispatch('post-delete', { id: this.id })
        },

        confirmBlock() {
            this.busy = true
            window.Livewire.dispatch('user-block', { id: this.author.id })
        },

        settleBlock({ id: userID }) {
            if (this.type === 'block' && userID === this.author.id) {
                this.settle({ id: this.id })
            }
        },

        confirmPin() {
            this.busy = true
            window.Livewire.dispatch('post-pin', { id: this.id })
        },

        confirmQuote() {
            this.busy = true
            window.Livewire.dispatch('post-quote', { id: this.id, content: this.content, author: this.$refs.quoteAuthor?.value ?? null })
        },

        settle({ id: updatedId }) {
            if (updatedId !== this.id) {
                return
            }

            this.busy = false
            this.close()
        },
    }))

    Alpine.data('presenceStatus', ({ id, status, labels }) => ({
        status,

        init() {
            if (!window.Echo) {
                return
            }

            window.Echo.channel('user-status.' + id).listen('.user.status.changed', ({ id: changedId, status }) => {
                if (changedId === id) {
                    this.status = status
                }
            })
        },

        destroy() {
            window.Echo?.leave('user-status.' + id)
        },

        get label() {
            return labels[this.status]
        },
    }))

    Alpine.data('followButton', ({ id, followed, authenticated, signInUrl }) => ({
        followed,
        busy: false,

        toggle() {
            if (!authenticated) {
                window.Livewire.navigate(signInUrl)
                return
            }

            this.busy = true
            window.Livewire.dispatch('user-follow', { id })
        },

        sync({ id: updatedId, followed }) {
            if (updatedId !== id) {
                return
            }

            this.followed = followed
            this.busy = false
        },
    }))

    Alpine.data('themeGetButton', function ({ id, name, slot, embed, embedThemeID }) {
        return {
            currentThemeID: embed === null ? window.settings.themeID(slot) : String(embedThemeID),
            busy: false,

            async get() {
                if (embed !== null) {
                    this.busy = true
                    window.Livewire.dispatch('theme-get', { id, slot, embed })
                    return
                }

                const defaultTheme = window.settings.defaultTheme(id)

                if (!defaultTheme && window.subscriptionSheetManager.presentIfRequired(this.$root)) {
                    return
                }

                if (slot === null && !(await window.settings.confirmThemeUse(id, name))) {
                    return
                }

                if (defaultTheme) {
                    window.settings.useTheme(defaultTheme, slot)
                    return
                }

                this.busy = true
                window.Livewire.dispatch('theme-get', { id, slot })
            },

            sync({ id: themeId, slot: themeSlot = null, embed: themeEmbed = null }) {
                if (themeSlot !== slot || themeEmbed !== embed) {
                    return
                }

                this.currentThemeID = String(themeId)
                this.busy = false
            },
        }
    })

    Alpine.data('badgeShelf', () => ({
        icon: null,
        text: null,
        tooltipOpen: false,

        updateTooltip(element) {
            const isOpen = element.innerHTML !== this.icon ? true : !this.tooltipOpen
            this.icon = element.innerHTML
            this.text = element.attributes['title'].value

            this.calculateTooltipPosition(this.tooltipOpen && !isOpen)
            this.tooltipOpen = isOpen
        },

        calculateTooltipPosition(resetPosition) {
            const tooltip = this.$refs.badgeTooltip
            tooltip.style.top = ''
            tooltip.style.right = ''
            tooltip.style.bottom = ''
            tooltip.style.left = ''
            tooltip.style.transform = ''

            if (resetPosition) {
                return
            }

            const tooltipRect = tooltip.getBoundingClientRect()
            const viewportWidth = window.innerWidth || document.documentElement.clientWidth
            const viewportHeight = window.innerHeight || document.documentElement.clientHeight
            const tooltipWidth = tooltipRect.width
            const tooltipHeight = tooltipRect.height
            const space = {
                top: tooltipRect.top,
                right: viewportWidth - tooltipRect.right,
                bottom: viewportHeight - tooltipRect.bottom,
                left: tooltipRect.left,
            }

            let [top, bottom, left, right, transform] = ['', '', '', '', '']

            if (space.top >= tooltipHeight && space.top >= space.bottom && space.top >= space.left && space.top >= space.right) {
                bottom = '100%'
                left = '50%'
                transform = 'translateX(-50%)'
            } else if (space.bottom >= tooltipHeight && space.bottom >= space.top && space.bottom >= space.left && space.bottom >= space.right) {
                top = '100%'
                left = '50%'
                transform = 'translateX(-50%)'
            } else if (space.left >= tooltipWidth && space.left >= space.top && space.left >= space.bottom && space.left >= space.right) {
                top = '50%'
                right = '100%'
                transform = 'translateY(-50%)'
            } else if (space.right >= tooltipWidth && space.right >= space.top && space.right >= space.bottom && space.right >= space.left) {
                top = '50%'
                left = '100%'
                transform = 'translateY(-50%)'
            }

            tooltip.style.top = top
            tooltip.style.right = right
            tooltip.style.bottom = bottom
            tooltip.style.left = left
            tooltip.style.transform = transform
        },
    }))

    Alpine.data('reviewLockup', (lockup) => Object.assign(helpfulnessLockup({ ...lockup, storageKey: 'review-spoiler-dismissed-', event: 'review-vote' }), {
        elevated: lockup.elevated,

        elevate() {
            this.busy = true
            window.Livewire.dispatch('review-elevate', { id: lockup.id })
        },

        remove() {
            this.busy = true
            window.Livewire.dispatch('review-delete', { id: lockup.id })
        },

        report() {
            if (!this.signedIn()) {
                return
            }

            this.$dispatch('review-report-modal', { id: lockup.id })
        },

        update() {
            window.Livewire.dispatch('show-review-box', { id: lockup.reviewBoxId })
        },

        syncElevate({ id, elevated }) {
            if (id === lockup.id) {
                this.elevated = elevated
                this.busy = false
                return
            }

            if (elevated) {
                this.elevated = false
            }
        },
    }))

    Alpine.data('parentalGuideEntryLockup', (lockup) => Object.assign(helpfulnessLockup({ ...lockup, storageKey: 'pg-spoiler-dismissed-', event: 'parental-guide-vote' }), {
        edit() {
            window.Livewire.dispatch('parental-guide-box-open', { entry: lockup.id })
        },

        remove() {
            this.$dispatch('parental-guide-delete-modal', { id: lockup.id })
        },

        report() {
            if (!this.signedIn()) {
                return
            }

            this.$dispatch('parental-guide-report-modal', { id: lockup.id })
        },
    }))

    Alpine.data('revertModal', ({ modal, event }) => ({
        id: null,
        note: '',
        error: null,
        busy: false,

        open({ id }) {
            this.id = id
            this.note = ''
            this.error = null
            this.busy = false
            this.$dispatch('open-modal', { id: modal })
        },

        close() {
            this.$dispatch('close-modal', { id: modal })
        },

        submit() {
            this.busy = true
            this.error = null
            window.Livewire.dispatch(event, { id: this.id, note: this.note })
        },

        settle({ id }) {
            if (id !== this.id) {
                return
            }

            this.busy = false
            this.close()
        },

        fail({ id, message }) {
            if (id !== this.id) {
                return
            }

            this.busy = false
            this.error = message
        },
    }))

    Alpine.data('suggestionLockup', ({ id }) => ({
        busy: false,

        accept() {
            this.busy = true
            window.Livewire.dispatch('suggestion-accept', { id })
        },

        dismiss() {
            this.busy = true
            window.Livewire.dispatch('suggestion-dismiss', { id })
        },
    }))

    Alpine.data('reportModal', ({ modal, event, reason: defaultReason, otherReason }) => ({
        id: null,
        reason: defaultReason,
        details: '',
        error: null,
        busy: false,

        open({ id }) {
            this.id = id
            this.reason = defaultReason
            this.details = ''
            this.error = null
            this.busy = false
            this.$dispatch('open-modal', { id: modal })
        },

        close() {
            this.$dispatch('close-modal', { id: modal })
        },

        get requiresDetails() {
            return this.reason === otherReason
        },

        submit() {
            this.busy = true
            this.error = null
            window.Livewire.dispatch(event, { id: this.id, reason: this.reason, details: this.details })
        },

        settle({ id }) {
            if (id !== this.id) {
                return
            }

            this.busy = false
            this.close()
        },

        fail({ id, message }) {
            if (id !== this.id) {
                return
            }

            this.busy = false
            this.error = message
        },
    }))

    Alpine.data('confirmModal', ({ modal, event }) => ({
        payload: null,
        busy: false,

        open(payload) {
            this.payload = payload
            this.busy = false
            this.$dispatch('open-modal', { id: modal })
        },

        close() {
            this.$dispatch('close-modal', { id: modal })
        },

        confirm() {
            this.busy = true
            window.Livewire.dispatch(event, this.payload)
        },

        settle() {
            if (this.payload === null) {
                return
            }

            this.payload = null
            this.busy = false
            this.close()
        },
    }))

    Alpine.data('appIconButton', function ({ name, url, premium }) {
        return {
            currentAppIconName: this.$persist('Kurozora').as('currentAppIconName'),
            busy: false,

            get selected() {
                return this.currentAppIconName.toLowerCase() === name.toLowerCase()
            },

            select() {
                if (!premium) {
                    window.Livewire.dispatch('app-icon-changed', { appIcon: { name, url } })
                    return
                }

                if (window.subscriptionSheetManager.presentIfRequired(this.$root)) {
                    return
                }

                this.busy = true
                window.Livewire.dispatch('app-icon-set', { name })
            },

            sync({ appIcon }) {
                this.currentAppIconName = appIcon.name
                this.busy = false
            },
        }
    })

    Alpine.data('appIconRotation', (imageCount) => ({
        currentIndex: 0,
        timer: null,

        init() {
            this.timer = setInterval(() => {
                if (!Motion.isReduced) {
                    this.currentIndex = (this.currentIndex + 1) % imageCount
                }
            }, 2500)
        },

        destroy() {
            clearInterval(this.timer)
        },
    }))

    Alpine.data('notificationsPage', ({ userId, url, labels }) => Object.assign(selection('notificationId', (row) => row.dataset.unread === '1'), {
        busy: false,
        listeners: {},

        init() {
            const channel = window.Echo?.private('users.' + userId)

            if (!channel) {
                return
            }

            this.listeners = {
                '.notification.created': () => this.reload(),
                '.notification.read': () => this.refresh(),
                '.notification.deleted': () => this.reload(),
            }

            for (const [name, listener] of Object.entries(this.listeners)) {
                channel.listen(name, listener)
            }
        },

        destroy() {
            const channel = window.Echo?.private('users.' + userId)

            for (const [name, listener] of Object.entries(this.listeners)) {
                channel?.stopListening(name, listener)
            }
        },

        list() {
            return this.$root.querySelector('[data-paginated]')
        },

        refresh() {
            const list = this.list()

            window.paginationManager.load(list, list.dataset.paginatedUrl ?? window.location.href)
        },

        reload() {
            window.paginationManager.load(this.list(), url, { history: 'replace' })
        },

        anySelectedUnread() {
            return Object.values(this.selected).some((isUnread) => isUnread)
        },

        markActionLabel() {
            return this.anySelectedUnread() ? labels.markRead : labels.markUnread
        },

        countLabel() {
            return this.hasSelection ? labels.selected.replace(':count', this.selectionCount) : labels.select
        },

        setRead(ids, read) {
            this.busy = true
            window.Livewire.dispatch('notifications-read', { ids, read })
        },

        confirmDelete(ids) {
            this.$dispatch('notifications-delete-modal', { ids })
        },

        batchMark() {
            if (!this.hasSelection) {
                return
            }

            this.setRead(this.selectedKeys, this.anySelectedUnread())
        },

        batchDelete() {
            if (!this.hasSelection) {
                return
            }

            this.confirmDelete(this.selectedKeys)
        },

        settle() {
            this.busy = false
            this.exitSelectMode()
        },
    }))

    Alpine.data('sessionsPage', ({ labels }) => Object.assign(selection('sessionKey'), {
        keys: [],
        all: false,
        password: '',
        error: null,
        busy: false,

        countLabel() {
            return this.hasSelection ? labels.selected.replace(':count', this.selectionCount) : labels.select
        },

        confirm(keys, all = false) {
            this.keys = keys
            this.all = all
            this.password = ''
            this.error = null
            this.busy = false
            this.$dispatch('open-modal', { id: 'sessions-sign-out' })
        },

        close() {
            this.$dispatch('close-modal', { id: 'sessions-sign-out' })
        },

        signOut() {
            window.identityConfirmation.confirm(this.$root.querySelector('[data-identity-confirmation]'), () => this.requestSignOut())
        },

        requestSignOut() {
            this.busy = true
            this.error = null
            window.Livewire.dispatch('sessions-sign-out', { keys: this.keys, all: this.all, password: this.password })
        },

        batchSignOut() {
            if (!this.hasSelection) {
                return
            }

            this.confirm(this.selectedKeys)
        },

        settle() {
            this.busy = false
            this.close()
            this.exitSelectMode()
        },

        fail({ message }) {
            this.busy = false
            this.error = message
        },
    }))
})

document.addEventListener('livewire:init', () => {
    window.Livewire.hook('commit', ({ component, fail }) => {
        if (!['user-actions', 'theme-store'].includes(component.name)) {
            return
        }

        fail(() => window.dispatchEvent(new CustomEvent('user-actions-failed')))
    })
})
