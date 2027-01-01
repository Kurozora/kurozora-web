import { lostConnection } from '../support/check.js'
import { guestTitles, runLibraryCheck, Status } from '../support/library.js'

const statuses = [Status.InProgress, Status.Planning, Status.Completed]

await runLibraryCheck({ isGuest: true, expectedProblems: lostConnection }, async ({ page, site, visit, navigate, verify, ready, place, show, rows, value, requestsDuring }) => {
    const save = async (title, status, wait = 600) => {
        await page.evaluate(([title, status]) => window.localLibrary.save(0, title, status), [title, status])
        await page.waitForTimeout(wait)
    }
    const matches = () => page.evaluate(() => [...(window.testLibrary.pages.matches ?? [])].join())

    await visit('/animelist', 600)
    const blank = await page.evaluate(() => ({
        isEmpty: window.testLibrary.list.isEmpty,
        text: window.testLibrary.list.element.querySelector('[data-library-blank]').innerText,
        total: document.querySelector('[data-library-total]').textContent,
    }))
    verify('an empty library offers signing in', blank.isEmpty && blank.text.length > 20 && blank.total.startsWith('0 '), blank)

    await page.evaluate(([titles, statuses]) => {
        titles.forEach((title, index) => window.localLibrary.save(0, title, statuses[index % statuses.length]))
    }, [[...guestTitles, 'not-a-real-title'], statuses])
    await page.waitForTimeout(3500)
    const counts = await page.evaluate((statuses) => statuses.map((status) => window.testLibrary.copy.count(status)), statuses)
    const added = counts.reduce((sum, count) => sum + count, 0)
    verify('added titles show without a reload', (await rows()).length === counts[0] && counts[0] >= 4 && added <= guestTitles.length, counts)

    const requests = await requestsDuring(async () => {
        await show(Status.Planning)
        await show(Status.Completed)
        await show(Status.InProgress)
    })
    verify('switching needs no requests', requests.length === 0, requests)
    const types = await page.evaluate(() => window.testLibrary.list.element.querySelector('[data-library-types]').textContent)
    verify('the types are counted', /\d/.test(types), types)

    await save('naruto', Status.Completed)
    verify('a moved title leaves the list', !(await rows()).includes('naruto') && await value('naruto', 'status') === Status.Completed)
    await save('naruto', -1)
    verify('a removed title is gone', await page.evaluate(() => !window.testLibrary.copy.has('naruto')))
    await save('not-a-real-title', -1, 300)

    await page.reload()
    await ready()
    const start = site.requests.length
    await page.waitForTimeout(500)
    const later = site.requests.slice(start).filter((request) => request.includes('livewire'))
    verify('a reload draws the saved library', (await place()).rows === counts[0] - 1 && later.length === 0, later)

    await page.fill('[data-search-bar] input[name="q"]', 'zombie')
    await page.waitForFunction(() => window.testLibrary.pages.matches?.size === 1, null, { timeout: 15000 }).catch(() => null)
    verify('a search finds a title', await matches() === 'zombie-loan', await matches())
    await visit('/animelist?status=watching&q=death', 1500)
    await page.waitForFunction(() => window.testLibrary?.pages.isReady, null, { timeout: 15000 })
    verify('a link to a search does too', await matches() === 'death-note', await matches())

    await page.evaluate(() => document.querySelector('[data-search-bar] svg[aria-labelledby^="random"]').closest('button').click())
    await page.waitForURL(/\/anime\/[a-z]/, { timeout: 15000 }).catch(() => null)
    verify('a random title opens', /\/anime\/[a-z]/.test(page.url()), page.url())

    await navigate('/search?scope=library&type=anime&q=trigun')
    await page.waitForTimeout(3000)
    verify('the search page finds the library', await page.locator('a[href*="/anime/trigun"]').count() > 0, page.url())
})
