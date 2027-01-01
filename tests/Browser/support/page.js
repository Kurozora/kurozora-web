/** Adds the helpers of the library checks to a page. */
export function installPageHelpers() {
    const round = (number) => Math.round(number * 10) / 10

    const useQueue = (mode, work) => new Promise((done, fail) => {
        const opening = indexedDB.open('library-copies')
        opening.onerror = () => fail(opening.error)
        opening.onsuccess = () => {
            const transaction = opening.result.transaction('operations', mode)
            const operations = transaction.objectStore('operations')
            const reading = operations.getAll()
            reading.onsuccess = () => work?.(operations, reading.result)
            transaction.oncomplete = () => {
                opening.result.close()
                done(reading.result)
            }
        }
    })

    window.testQueue = {
        read: () => useQueue('readonly'),
        clear: () => useQueue('readwrite', (operations) => operations.clear()),
        restore: (saved) => useQueue('readwrite', (operations) => saved.forEach((operation) => operations.put(operation))),
        setAttempts: (attempts) => useQueue('readwrite', (operations, all) => {
            all.forEach((operation) => operations.put({ ...operation, attempts, triedAt: 0 }))
        }),
        makeOlder: (seconds) => useQueue('readwrite', (operations, all) => {
            all.forEach((operation) => operations.put({ ...operation, time: operation.time - seconds }))
        }),
    }

    window.testPage = {
        rows() {
            return [...window.testLibrary.list.items.querySelectorAll('[data-library-item]')].map((row) => row.dataset.libraryItem)
        },

        titles(status) {
            const { copy, list, pages } = window.testLibrary
            return copy.arrange(list.order, pages.matches ?? null).get(status) ?? []
        },

        counts() {
            const { copy, pages } = window.testLibrary
            return Object.fromEntries(pages.lists.map(({ status }) => [status, copy.count(status)]))
        },

        /** The first title below the header and its position. */
        place() {
            const { list, pages } = window.testLibrary
            const header = document.querySelector('[data-page-header]').getBoundingClientRect().bottom
            const row = [...list.items.querySelectorAll('[data-library-item]')].find((row) => {
                const box = row.getBoundingClientRect()
                return box.height > 0 && box.bottom > header
            })
            const titles = this.rows()

            return {
                status: list.status,
                title: row?.dataset.libraryItem,
                top: round(row?.getBoundingClientRect().top ?? 0),
                scrolled: Math.round(scrollY),
                start: pages.startOffset,
                rows: titles.length,
                distinct: new Set(titles).size,
                url: location.pathname + location.search,
                total: document.querySelector('[data-library-total]').textContent,
            }
        },

        /** Opens a status and measures every frame of the slide. */
        show(status) {
            const { pages } = window.testLibrary
            const fixed = ['[data-page-header] h1', '[data-search-bar]', '[data-library-status-bar]']
                .map((selector) => document.querySelector(selector))
            const frames = []

            const measure = () => {
                const list = pages.lists.find((list) => list.status === status)
                const isDrawn = list.element.matches('[data-is-beside], [data-is-open]')
                const rows = isDrawn ? [...list.items.querySelectorAll('[data-library-item]')] : []
                const visible = rows
                    .map((row) => [row.dataset.libraryItem, row.getBoundingClientRect()])
                    .filter(([, box]) => box.height > 0 && box.bottom > 0 && box.top < innerHeight)

                frames.push({
                    isMoving: pages.isMoving,
                    tops: Object.fromEntries(visible.map(([title, box]) => [title, box.top])),
                    fixed: fixed.map((element) => round(element.getBoundingClientRect().top)).join(),
                    width: document.documentElement.scrollWidth,
                })
            }

            document.querySelector(`[data-library-status="${status}"]`).click()

            return new Promise((done) => {
                const step = () => {
                    measure()

                    if (pages.isMoving || frames.length < 3) {
                        requestAnimationFrame(step)
                        return
                    }

                    const last = frames.findLast((frame) => frame.isMoving)
                    const end = frames.at(-1)
                    const jumps = Object.entries(last?.tops ?? {})
                        .filter(([title]) => title in end.tops)
                        .map(([title, top]) => Math.abs(end.tops[title] - top))

                    done({
                        frames: frames.length,
                        compared: jumps.length,
                        jump: round(Math.max(0, ...jumps)),
                        positions: new Set(frames.map((frame) => frame.fixed)).size,
                        widths: new Set(frames.map((frame) => frame.width)).size,
                    })
                }

                requestAnimationFrame(step)
            })
        },
    }
}
