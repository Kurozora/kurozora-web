import { lostConnection, runCheck } from '../support/check.js'
import { profile } from '../support/library.js'
import { measureSearchBar, verifyGrouped } from '../support/search-bar.js'

const library = `${profile}/anime`
const options = { widths: [1440, 390], expectedProblems: lostConnection }

async function settle(page) {
    await page.waitForTimeout(350)
    await page.waitForFunction(() => {
        return [...document.querySelectorAll('[data-loading]')].every((element) => element.hidden)
    }, null, { timeout: 30000 })
    await page.waitForTimeout(400)
}

/** Adds a filter to a page, removes it again and measures the search bar every time. */
async function checkFilterChip({ page, width, visit, verify, verifySame, capture }, path) {
    const press = (selector) => page.locator(selector).locator('visible=true').first().click()
    await visit(path, 900)
    const before = await measureSearchBar(page)
    verifyGrouped(verify, path, before)

    await press('[data-search-filters-open]')
    await page.waitForTimeout(450)
    await press('[data-search-filters] [data-filter-option]')
    const sides = await page.evaluate(() => {
        const button = [...document.querySelectorAll('[data-search-filters-apply]')].find((element) => element.offsetParent)
        const { left, right } = button.closest('[role="dialog"], [data-search-filters]').getBoundingClientRect()
        return [Math.round(left), Math.round(right)]
    })
    verify(`${path}: the filters stay on screen`, sides[0] >= 0 && sides[1] <= width, sides)
    await press('[data-search-filters-apply]')
    await page.waitForSelector('[data-search-chip]', { timeout: 20000 })
    await settle(page)

    const filtered = await measureSearchBar(page)
    verifyGrouped(verify, `${path} with a chip`, filtered)
    verify(`${path}: the chips stay clear of the buttons`, filtered.chips[2] <= filtered.actions[0] || filtered.chips[1] >= filtered.actions[3] - 1, filtered)

    const parts = ['title', 'field', 'sort', 'filter', 'random', 'header', ...(path === library ? ['list', 'fade'] : [])]
    const place = (bar) => Object.fromEntries(parts.map((part) => [part, bar[part]]))
    verifySame(`${path}: a chip moves nothing`, place(filtered), place(before))
    await capture(`filtered${path.replaceAll('/', '-')}`)

    await press('[data-search-chip]')
    await page.waitForFunction(() => !location.search.includes('filter'), null, { timeout: 20000 })
    await settle(page)
    const cleared = await measureSearchBar(page)
    verifySame(`${path}: removing the chip moves nothing`, { ...place(cleared), chip: cleared.chip }, { ...place(before), chip: null })
}

const signedIn = runCheck(options, async (session) => {
    for (const path of ['/anime', library, '/studios', `${profile}/ratings`]) {
        await checkFilterChip(session, path)
    }
})

const signedOut = runCheck({ ...options, name: 'signed out', isGuest: true }, async (session) => {
    const { page, visit, verifySame } = session
    await checkFilterChip(session, '/anime')

    await visit('/search', 900)
    const idle = await measureSearchBar(page)
    await page.locator('[data-paginated] input[name="q"]').first().fill('naruto')
    await page.waitForSelector('[data-search-order-trigger]', { timeout: 20000 })
    await settle(page)
    const typed = await measureSearchBar(page)
    verifySame('/search: typing moves nothing', [typed.field, typed.header, typed.scope], [idle.field, idle.header, idle.scope])
})

await Promise.all([signedIn, signedOut])
