import { lostConnection } from '../support/check.js'
import { Change, collectChanges, runLibraryCheck, Status } from '../support/library.js'

const expectedProblems = new RegExp(`${lostConnection.source}|status of (4|5)\\d\\d`, 'i')
const select = 'select[x-on\\:change="update()"]'

await runLibraryCheck({ expectedProblems }, async ({ page, site, visit, navigate, verify, verifySame, openLibrary, titles, queue, sync }) => {
    const changes = collectChanges(site)
    const collect = site.intercept
    const saved = []
    site.intercept = async (request, response, body, url) => {
        const action = /livewire.*update/.test(url.pathname) && body.match(/library-update|title-favorite/)?.[0]

        if (action) {
            saved.push(action)
            response.writeHead(200, { 'Content-Type': 'application/json' }).end('{"components":[],"assets":[]}')
            return true
        }

        return collect(request, response, body, url)
    }
    const refuse = () => { changes.answer = () => [500, {}] }
    const accept = () => { changes.answer = () => [200, { alert: null }] }
    const change = (kind, library, title, value) => page.evaluate((values) => {
        const [kind, library, title, value] = values
        window.librarySync.change(kind, library, [title], value)
    }, [kind, library, title, value])
    const button = page.locator(select).locator('visible=true').first()
    const choose = async (status) => {
        await button.selectOption(String(status))
        await page.waitForTimeout(500)
    }

    await openLibrary()
    const title = (await titles(Status.Completed))[2]
    await navigate(`/anime/${title}`)
    await button.waitFor({ timeout: 20000 })
    await page.waitForTimeout(800)

    refuse()
    await change(Change.Status, 0, title, Status.OnHold)
    await page.waitForTimeout(400)
    await choose(Status.Dropped)
    let waiting = await queue()
    verify('a title page waits behind an older change', saved.length === 0 && waiting.length === 1 && waiting[0].value === Status.Dropped, { saved, waiting })
    verifySame('its button stays usable', [await button.isDisabled(), await button.inputValue()], [false, String(Status.Dropped)])

    accept()
    await sync()
    verify('the newest choice is sent last', (await queue()).length === 0 && changes.sent.at(-1).value === Status.Dropped, changes.sent)

    await choose(Status.Completed)
    verifySame('without a waiting change it is saved directly', [saved, await queue()], [['library-update'], []])

    refuse()
    await change(Change.Favorite, 0, title, true)
    await change(Change.Status, 1, 'one-piece', Status.Completed)
    await page.waitForTimeout(600)
    const before = await queue()
    await page.evaluate(() => window.Livewire.dispatch('library-deleted', { kind: 0 }))
    await page.waitForTimeout(500)
    waiting = await queue()
    verify('deleting a library forgets only its own changes', before.length === 2 && waiting.length === 1 && waiting[0].kind === 1, { before, waiting })

    accept()
    changes.sent.length = 0
    await page.evaluate(() => window.testQueue.setAttempts(0))
    await visit(`/anime/${title}`, 700)
    verify('a new page sends what waits', (await queue()).length === 0 && changes.sent.length === 1, changes.sent)
})
