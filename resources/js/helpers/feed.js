// feed.js

export default class FeedManager {
    #lists = []
    #pending = new WeakMap()
    #timer = null

    constructor() {
        document.addEventListener('livewire:navigated', () => this.#setup())
        document.addEventListener('click', (event) => this.#onClick(event))
        window.addEventListener('postSubmitted', () => this.#lists.forEach((list) => this.#showNewer(list)))
        window.addEventListener('focus', () => this.#startPolling())
        window.addEventListener('blur', () => this.#stopPolling())
    }

    get #visibleList() {
        return this.#lists.find((list) => !list.hidden)
    }

    #setup() {
        this.#stopPolling()
        this.#lists = [...document.querySelectorAll('[data-feed-list]')]

        if (document.hasFocus()) {
            this.#startPolling()
        }
    }

    #onClick(event) {
        const newer = event.target.closest('[data-feed-show-newer]')

        if (newer) {
            this.#showNewer(newer.closest('[data-feed-list]'))
            return
        }

        const tab = event.target.closest('[data-feed-tab]')

        if (tab && !event.metaKey && !event.ctrlKey && !event.shiftKey) {
            event.preventDefault()
            this.#switchTo(tab)
        }
    }

    #switchTo(selected) {
        document.querySelectorAll('[data-feed-tab]').forEach((tab) => {
            const isSelected = tab === selected

            if (isSelected) {
                tab.setAttribute('aria-current', 'page')
            } else {
                tab.removeAttribute('aria-current')
            }

            tab.classList.toggle('border-tint', isSelected)
            tab.classList.toggle('text-tint', isSelected)
            tab.classList.toggle('border-transparent', !isSelected)
            tab.classList.toggle('text-secondary', !isSelected)
        })

        this.#lists.forEach((list) => {
            list.hidden = list.dataset.feedList !== selected.dataset.feedTab
        })

        window.history.replaceState(window.history.state, '', selected.href)
        this.#poll()
    }

    #startPolling() {
        if (this.#lists.length === 0 || this.#timer !== null) {
            return
        }

        this.#timer = window.setInterval(() => this.#poll(), 30000)
    }

    #stopPolling() {
        window.clearInterval(this.#timer)
        this.#timer = null
    }

    async #poll() {
        const list = this.#visibleList
        const messages = list?.querySelector('[data-feed-messages]')

        if (!messages) {
            return
        }

        const response = await fetch(this.#url(list, messages), { headers: { Accept: 'application/json' } })

        if (!response.ok) {
            return
        }

        const { count } = await response.json()

        this.#renderNewerButton(list, count)
    }

    #renderNewerButton(list, count) {
        this.#pending.set(list, count)

        const template = count === 1 ? list.dataset.feedLabelOne : list.dataset.feedLabelMany

        list.querySelector('[data-feed-newer]').hidden = count === 0
        list.querySelector('[data-feed-show-newer]').textContent = template.replace(':x', count)
    }

    async #showNewer(list) {
        const messages = list.querySelector('[data-feed-messages]')

        if (!messages) {
            return
        }

        const response = await fetch(this.#url(list, messages), { headers: { Accept: 'text/html' } })

        if (!response.ok) {
            return
        }

        const page = document.createRange().createContextualFragment(await response.text()).querySelector('[data-feed-page]')

        if (page?.children.length) {
            list.querySelector('[data-feed-empty]')?.remove()
            messages.dataset.feedLatest = page.dataset.feedLatest
            messages.prepend(...page.children)
        }

        this.#renderNewerButton(list, 0)
    }

    #url(list, messages) {
        const url = new URL(list.dataset.feedUrl, window.location.origin)

        if (messages.dataset.feedLatest) {
            url.searchParams.set('after', messages.dataset.feedLatest)
        }

        return url
    }
}
