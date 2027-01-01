import { isSamePlace, openPage, profile, runLibraryCheck, Status } from '../support/library.js'

await runLibraryCheck({}, async ({ page, navigate, verify, openLibrary, place, show, scroll, rows, counts, requestsDuring }) => {
    const changeAfter = (work, value) => page.evaluate(([work, value]) => new Promise((done) => {
        window.addEventListener('kurozora:page-changed', () => requestAnimationFrame(done), { once: true })

        if (work === 'type') {
            const field = document.querySelector('[data-search-bar] input[name="q"]')
            field.value = value
            field.dispatchEvent(new Event('input', { bubbles: true }))
        } else {
            document.querySelector(value).click()
        }
    }), [work, value])
    const order = () => page.evaluate(() => window.testLibrary.list.order)
    const links = () => page.evaluate(() => ({
        random: document.querySelector('[data-library-random]').href,
        libraries: [...document.querySelectorAll('[data-library-kinds] [data-segment]')].map((segment) => segment.dataset.segment).join(),
        status: document.querySelector('[data-search-bar]').elements.status.value,
    }))

    await openLibrary()
    const total = (await counts())[Status.Completed]
    await page.evaluate((selector) => {
        window.isSamePage = true
        window.firstPages = window.testLibrary.pages
        window.firstRow = document.querySelector(selector)
    }, `${openPage} [data-library-item="naruto"]`)

    await changeAfter('type', 'naruto')
    const found = await rows()
    let now = await place()
    verify('a search leaves the matches', found.length > 0 && found.every((title) => title.includes('naruto')), found)
    verify('the list stays on the page', await page.evaluate(() => {
        return window.testLibrary.pages === window.firstPages && document.contains(window.firstRow)
    }))
    verify('the total still counts the whole status', now.total.startsWith(`${total} `), now.total)

    let requests = await requestsDuring(async () => {
        await show(Status.Planning)
        await show(Status.Dropped)
        await show(Status.Completed)
    })
    now = await place()
    verify('switching keeps the search without requests', requests.length === 0 && now.url.includes('q=naruto'), { requests, now })

    await page.click(`${openPage} [data-library-item="naruto"] a[data-catalog-item]`)
    await page.waitForURL(/anime\/naruto/, { timeout: 20000 })
    verify('a title opens without a full page load', await page.evaluate(() => window.isSamePage === true))

    await navigate(`${profile}/anime?status=completed`)
    await page.waitForTimeout(300)
    await scroll(1500)
    const left = await place()
    await changeAfter('click', '[data-search-order] [data-search-choice="order[title]"][value="asc"]')
    now = await place()
    verify('sorting starts at the top', now.scrolled === 0 && await order() === 'title:asc' && now.url.includes('order'), now)

    const names = await page.evaluate(() => {
        return window.testPage.rows().slice(0, 20).map((title) => window.testLibrary.copy.value(title, 'title'))
    })
    const sorted = [...names].sort(new Intl.Collator('en', { numeric: true, sensitivity: 'base' }).compare)
    verify('the titles are in order', names.join() === sorted.join(), names)

    const completedLinks = await links()
    requests = await requestsDuring(() => show(Status.Planning))
    verify('the other statuses follow the order', await order() === 'title:asc' && requests.length === 0, requests)

    const planningLinks = await links()
    const areUpdated = completedLinks.random.endsWith('status=completed')
        && planningLinks.random.endsWith('status=planning')
        && planningLinks.status === 'planning'
        && planningLinks.libraries !== completedLinks.libraries
    verify('the links follow the status', areUpdated, { completedLinks, planningLinks })

    await show(Status.Completed)
    await changeAfter('click', '[data-search-order] [data-search-reset="order"]')
    now = await place()
    verify('resetting the order returns to the old place', isSamePlace(left, now), { left, now })
})
