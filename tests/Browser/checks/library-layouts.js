import { isSamePlace, openPage, profile, runLibraryCheck, Status } from '../support/library.js'

const library = `${profile}/anime`
const Layout = { Details: 0, Compact: 1, List: 2, Table: 3 }

await runLibraryCheck({}, async ({ page, navigate, verify, openLibrary, ready, place, show, scroll, click, requestsDuring }) => {
    const choose = (layout) => click(`[data-library-layout="${layout}"]`, 120)
    const measure = () => page.evaluate(() => {
        const { items, element } = window.testLibrary.list
        const count = (selector) => items.querySelectorAll(selector).length

        return {
            isTable: items.dataset.libraryTable !== undefined,
            grid: items.querySelector('[data-library-group]').dataset.libraryGrid ?? null,
            headers: count('[data-library-columns]'),
            rows: count('[data-library-item]'),
            tableRows: count('[data-library-row]'),
            titles: count('[data-library-field="title"]'),
            subtitles: count('[data-library-field="subtitle"]'),
            display: element.dataset.libraryDisplay,
            chosen: Number(document.querySelector('[data-library-layout][aria-checked="true"]').dataset.libraryLayout),
            options: [...document.querySelectorAll('[data-library-options]')]
                .filter((options) => !options.hidden)
                .map((options) => Number(options.dataset.libraryOptions)),
            isHeaderPinned: document.querySelector('[data-library]').hasAttribute('data-header-pinned'),
        }
    })
    const isTable = (state) => state.headers === 1 && state.tableRows === state.rows && state.rows > 5
    const changePage = (selector) => page.evaluate((selector) => new Promise((done) => {
        window.addEventListener('kurozora:page-changed', () => setTimeout(done, 200), { once: true })
        document.querySelector(selector).click()
    }), selector)

    await openLibrary()
    await scroll(2000)
    const { title } = await place()

    const requests = await requestsDuring(async () => {
        await choose(Layout.Table)
        let state = await measure()
        verify('Table', isTable(state) && state.grid === null && state.chosen === Layout.Table && state.options.includes(Layout.Table), state)

        const isVisible = await page.evaluate((selector) => {
            const box = document.querySelector(selector)?.getBoundingClientRect()
            return box !== undefined && box.bottom > 0 && box.top < innerHeight
        }, `${openPage} [data-library-item="${title}"]`)
        verify('the title on screen stays on screen', isVisible, title)

        await scroll(1200)
        const header = await page.evaluate(() => window.testLibrary.list.items.querySelector('[data-library-header]').getBoundingClientRect().top)
        state = await measure()
        verify('the column titles stay below the header', state.isHeaderPinned && Math.abs(header - 176) < 60, header)

        await show(Status.Planning)
        state = await measure()
        verify('another status keeps its own layout', !state.isTable && state.grid === 'wide' && state.chosen === Layout.Details && !state.isHeaderPinned, state)

        await choose(Layout.Compact)
        state = await measure()
        verify('Compact', state.grid === 'compact' && state.titles === state.rows && state.options.includes(Layout.Compact), state)

        await click('[data-library-titles="1"]', 120)
        state = await measure()
        verify('Compact without titles', state.titles === 0 && state.rows > 10, state)

        await click('[data-library-titles="2"]', 120)
        state = await measure()
        const missingPosters = await page.evaluate(() => {
            return window.testPage.rows().filter((title) => window.testLibrary.copy.value(title, 'poster') === null).length
        })
        verify('Compact with titles for missing posters', state.titles === missingPosters, { state, missingPosters })

        await click('[data-library-titles="0"]', 120)
        await choose(Layout.List)
        state = await measure()
        verify('List', state.grid === 'wide' && !state.isTable && state.subtitles > 0, state)

        await show(Status.Completed)
        state = await measure()
        verify('the table is still a table', isTable(state), state)

        const countColumns = () => page.evaluate(() => {
            const headers = window.testLibrary.list.items.querySelectorAll('[data-library-column-header]')
            return [...headers].filter((header) => header.offsetWidth > 0).length
        })
        const columns = await countColumns()
        await click('[data-library-column-toggle="1"]', 120)
        const fewerColumns = await countColumns()
        verify('a column can be hidden', fewerColumns === columns - 1, { columns, fewerColumns })
        await click('[data-library-reset]', 120)
        verify('resetting brings it back', await countColumns() === columns, columns)

        await page.setViewportSize({ width: 600, height: 900 })
        await page.waitForTimeout(300)
        state = await measure()
        verify('a narrow window shows a list', !state.isTable && state.tableRows === 0, state)

        await page.setViewportSize({ width: 1440, height: 900 })
        await page.waitForTimeout(300)
        verify('a wide one shows the table again', isTable(await measure()))
    })
    verify('layouts need no requests', requests.length === 0, requests)

    await changePage('[data-library-view-mode="1"]')
    await ready()
    const single = await page.evaluate(() => {
        const { pages, list } = window.testLibrary
        return {
            lists: pages.lists.length,
            sections: [...list.items.querySelectorAll('[data-library-section]')].filter((section) => !section.hidden).length,
            statusBar: getComputedStyle(document.querySelector('[data-library-status-bar]')).visibility,
            isSwipeable: pages.isSwipeable,
            search: location.search,
        }
    })
    verify('Single List', single.lists === 1 && single.sections >= 1 && single.statusBar === 'hidden' && !single.isSwipeable && !single.search.includes('status'), single)

    for (const [name, layout] of Object.entries(Layout).reverse()) {
        const requests = await requestsDuring(() => choose(layout))
        const state = await measure()
        const hasRows = state.rows > 0 && state.tableRows === (layout === Layout.Table ? state.rows : 0)
        verify(`Single List as ${name}`, requests.length === 0 && hasRows, { requests, state })
    }

    await scroll(3000)
    const left = await place()
    await navigate('/explore')
    await navigate(library)
    await ready()
    let now = await place()
    verify('Single List opens where it was left', isSamePlace(left, now), { left, now })

    await changePage('[data-library-view-mode="0"]')
    await ready()
    now = await place()
    verify('Pages come back', now.status !== null && now.rows === now.distinct, now)
})
