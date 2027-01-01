/** Measures the search bar that is on screen. */
export function measureSearchBar(page) {
    return page.evaluate(() => {
        const bar = [...document.querySelectorAll('form[data-search-bar]')].find((form) => form.offsetParent)
        const root = bar.closest('[data-paginated]') ?? document
        const round = (box) => box && [box.left, box.top, box.right, box.bottom].map(Math.round)
        const box = (selector) => round([...root.querySelectorAll(selector)]
            .filter((element) => element.offsetParent)
            .map((element) => element.getBoundingClientRect())
            .find((box) => box.width > 0)) ?? null
        const header = root.querySelector('[data-page-header]') ?? bar.parentElement

        return {
            title: box('h1'),
            field: box('input[name="q"]'),
            sort: box('[data-search-order-trigger]'),
            filter: box('[data-search-filters-open]'),
            random: box('a[href*="random"], [data-library-random]'),
            scope: box('select[name="scope"]'),
            actions: box('[data-search-bar-actions]'),
            chips: box('[data-search-chips]'),
            chip: box('[data-search-chip]'),
            list: box('[data-library-pages]'),
            right: Math.round(bar.getBoundingClientRect().right),
            header: Math.round(header.getBoundingClientRect().bottom),
            fade: box('[data-library-header-edge] > *'),
            sideways: document.documentElement.scrollWidth - innerWidth,
        }
    })
}

/** Verifies that sort, filter and random sit side by side at the right edge. */
export function verifyGrouped(verify, label, bar) {
    const buttons = [bar.sort, bar.filter, bar.random].filter(Boolean)
    const others = [bar.field, bar.title].filter(Boolean)

    verify(`${label}: the buttons share a line`, buttons.every(([, top]) => Math.abs(top - buttons[0][1]) <= 1), bar)
    verify(`${label}: the buttons sit side by side`, buttons.slice(1).every(([left], index) => {
        const gap = left - buttons[index][2]
        return gap >= 0 && gap <= 8
    }), bar)
    verify(`${label}: the buttons are at the right edge`, Math.abs(bar.actions[2] - bar.right) <= 1, bar)
    verify(`${label}: the buttons cover nothing`, others.every(([, top, right, bottom]) => {
        return right <= bar.actions[0] || bottom <= bar.actions[1] + 1 || top >= bar.actions[3] - 1
    }), bar)
    verify(`${label}: the page doesn't scroll sideways`, bar.sideways <= 0, bar.sideways)
}
