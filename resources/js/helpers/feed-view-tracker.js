// feed-view-tracker.js

export default class FeedViewTracker {
    #ids = new WeakMap()
    #seen = new Set()
    #timer = null
    #observer = new IntersectionObserver((entries) => this.#onIntersect(entries), { threshold: [0.1, 0.5] })

    constructor() {
        document.addEventListener('visibilitychange', () => {
            if (document.hidden) {
                this.#send()
            }
        })
    }

    observe(element, id) {
        this.#ids.set(element, id)
        this.#observer.observe(element)
    }

    unobserve(element) {
        this.#observer.unobserve(element)
    }

    #onIntersect(entries) {
        entries.forEach(({ target, isIntersecting, intersectionRatio, intersectionRect }) => {
            const isSeen = intersectionRatio >= 0.5 || intersectionRect.height >= window.innerHeight / 2

            if (!isIntersecting || !isSeen) {
                return
            }

            this.#seen.add(this.#ids.get(target))
            this.#observer.unobserve(target)
            this.#timer ??= window.setTimeout(() => this.#send(), 5000)
        })
    }

    #send() {
        window.clearTimeout(this.#timer)
        this.#timer = null

        const ids = [...this.#seen].slice(0, 100)

        if (ids.length === 0) {
            return
        }

        ids.forEach((id) => this.#seen.delete(id))

        fetch('/feed/views', {
            method: 'POST',
            keepalive: true,
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
            },
            body: JSON.stringify({ ids }),
        }).catch((error) => console.warn('Views were not counted.', error))

        if (this.#seen.size > 0) {
            this.#timer = window.setTimeout(() => this.#send(), 5000)
        }
    }
}
