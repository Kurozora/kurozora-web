import { lostConnection, runCheck } from '../support/check.js'
import { profile } from '../support/library.js'
import { measureSearchBar, verifyGrouped } from '../support/search-bar.js'

const options = { widths: [1440, 390], expectedProblems: lostConnection }

await runCheck(options, async ({ page, visit, verify }) => {
    for (const path of ['/anime/trailers', '/episodes', `${profile}/anime/reminders`]) {
        const response = await visit(path, 500)
        verify(`${path}: opens`, response.status() === 200, response.status())
        verifyGrouped(verify, path, await measureSearchBar(page))
    }
})

await runCheck({ ...options, name: 'overlay', isGuest: true }, async ({ page, visit, verify, capture }) => {
    await visit('/anime/trailers', 500)
    await page.evaluate(() => [...document.querySelectorAll('[data-search-open]')].find((element) => element.offsetParent).click())
    await page.waitForTimeout(500)
    await page.fill('[data-search-overlay-input]', 'naruto')
    await page.press('[data-search-overlay-input]', 'Enter')
    await page.waitForSelector('[data-search-view="results"] [data-search-order-trigger]', { timeout: 25000 })
    await page.waitForTimeout(900)
    verifyGrouped(verify, 'search overlay', await measureSearchBar(page))
    await capture('results')
})
