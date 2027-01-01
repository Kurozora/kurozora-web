import { address } from '../support/paths.js'
import { Change, collectChanges, openPage, profile, runLibraryCheck, Status } from '../support/library.js'

const library = `${profile}/anime?status=completed`
const isLibraryLoad = (request) => request.includes('/titles?')

const loading = runLibraryCheck({ name: 'loading' }, async ({ page, site, navigate, verify, verifySame, openLibrary, ready, titles, value, queue, text }) => {
    const changes = collectChanges(site)
    const loadsSince = (start) => site.requests.slice(start).filter(isLibraryLoad)
    const state = () => page.evaluate(() => JSON.parse(localStorage.librarySync ?? '{}'))

    await openLibrary()
    await page.waitForTimeout(300)

    const loads = loadsSince(0)
    verify('the open library loads first', loads[0].includes('/anime/'), loads)
    verify('every library loads once', new Set(loads).size === loads.length, loads)
    const { version, syncedAt, libraries } = await state()
    const areLoaded = Object.values(libraries).every(({ since, loadedAt }) => since > 0 && loadedAt > 0)
    verify('the state is complete', version > 0 && syncedAt > 0 && areLoaded, libraries)
    verifySame('the page says when it synced', await text(`${openPage} [data-library-sync-status]`), 'Synced just now')

    const start = site.requests.length
    await openLibrary(`${profile}/anime`)
    await page.waitForTimeout(700)
    await navigate(`${profile}/manga`)
    await ready()
    await page.waitForTimeout(500)
    verifySame('later visits load nothing again', loadsSince(start), [])

    await navigate(library)
    await ready()
    const syncs = changes.syncs.length
    const all = await titles(Status.Completed)
    const favorite = all[4]
    const wasFavorite = await value(favorite, 'favorite') === 1
    await page.evaluate(([title, isOn]) => window.testLibrary.library.setState('favorite', [title], isOn), [favorite, !wasFavorite])
    await page.waitForTimeout(800)
    const [sent] = changes.sent
    const isRight = sent?.change === Change.Favorite && sent.slugs.join() === favorite && sent.value === !wasFavorite && sent.kind === 0
    verify('a favorite is sent at once', changes.sent.length === 1 && isRight && /^[0-9a-f-]{36}$/.test(sent.account), changes.sent)
    verify('a sync follows it', changes.syncs.length === syncs + 1, changes.syncs.slice(syncs))
    verifySame('nothing waits afterwards', await queue(), [])
    verify('the library shows it', await value(favorite, 'favorite') === (wasFavorite ? 0 : 1))

    changes.sent.length = 0
    const moved = all.slice(0, 3)
    await page.evaluate(([titles, status]) => window.testLibrary.library.moveTitles(titles, status), [moved, Status.OnHold])
    await page.waitForTimeout(500)
    verifySame('titles move in one request', changes.sent.map(({ change, slugs, value }) => [change, slugs, value]), [[Change.Status, moved, Status.OnHold]])
    verify('they leave the list', !await page.evaluate((moved) => window.testPage.rows().some((title) => moved.includes(title)), moved))
})

const texts = runLibraryCheck({ name: 'texts', expectedProblems: /503|Syncing the library failed/ }, async ({ page, site, navigate, verify, verifySame, capture }) => {
    let failures = 0
    let gate = null
    let release = null
    const hold = () => { gate = new Promise((done) => { release = done }) }
    const letGo = () => {
        release()
        gate = null
    }
    site.intercept = async (request, response, body, url) => {
        if (url.pathname.endsWith('/manga/titles')) {
            await gate
        }

        if (url.pathname === '/me/library/sync' && failures > 0) {
            failures--
            response.writeHead(503).end()
            return true
        }

        return false
    }

    const places = () => page.evaluate((openPage) => [
        '[data-page-header] h1', '[data-search-bar]', '[data-library-total]', '[data-library-status-bar]',
        `${openPage} [data-library-types]`, `${openPage} [data-library-sync-status]`, `${openPage} [data-library-item]`,
    ].map((selector) => {
        const box = document.querySelector(selector).getBoundingClientRect()
        return [selector, Math.round(box.top), Math.round(box.height)]
    }), openPage)
    const labels = () => page.evaluate((openPage) => {
        const sidebar = document.querySelector('[data-library-sync-label]')
        return {
            total: document.querySelector('[data-library-total]').textContent.trim(),
            status: document.querySelector(`${openPage} [data-library-sync-status]`).textContent.trim(),
            sidebar: sidebar.hidden ? null : sidebar.textContent.trim(),
        }
    }, openPage)

    hold()
    await page.goto(address + library, { waitUntil: 'load' })
    await page.waitForFunction(() => /Syncing/.test(document.querySelector('[data-library-total]').textContent), null, { timeout: 20000 })
    const placesDuring = await places()
    const during = await labels()
    verify('the page says that it syncs', /^Syncing \d+ Items…$/.test(during.total) && during.status === 'Syncing…' && during.sidebar === 'Syncing…', during)

    letGo()
    await page.waitForFunction(() => {
        return JSON.parse(localStorage.librarySync ?? '{}').syncedAt > 0 && document.querySelector('[data-library-sync-label]').hidden
    }, null, { timeout: 20000 })
    const after = await labels()
    verify('the page says that it synced', /^\d+ Items$/.test(after.total) && after.status === 'Synced just now' && after.sidebar === null, after)
    verifySame('syncing moves nothing', placesDuring, await places())

    const statusAfter = async (minutes) => {
        await page.evaluate((minutes) => {
            const state = JSON.parse(localStorage.librarySync)
            state.syncedAt = Date.now() - minutes * 60000
            localStorage.librarySync = JSON.stringify(state)
            window.dispatchEvent(new StorageEvent('storage', { key: 'librarySync' }))
        }, minutes)
        await page.waitForTimeout(60)
        return (await labels()).status
    }
    verifySame('after 9 minutes', await statusAfter(9), 'Synced just now')
    verifySame('after 12 minutes', await statusAfter(12), 'Last synced 12 minutes ago')
    verifySame('after an hour', await statusAfter(61), 'Last synced 1 hour ago')
    verifySame('after two hours', await statusAfter(125), 'Last synced 2 hours ago')
    const date = await statusAfter(60 * 50)
    verify('after two days', /^Last synced on \w+ \d+, \d{4}$/.test(date), date)

    const button = '[data-library-sync-now]'
    const row = () => page.evaluate((button) => {
        const element = document.querySelector(button)
        const box = element.getBoundingClientRect()
        return {
            date: document.querySelector('[data-library-sync-date]').textContent.trim(),
            isDisabled: element.disabled,
            place: [box.top, box.height].map(Math.round).join(),
        }
    }, button)
    const waitForButton = (isDisabled) => page.waitForFunction(([button, isDisabled]) => {
        return document.querySelector(button).disabled === isDisabled
    }, [button, isDisabled], { timeout: 15000 })

    await navigate('/profile/settings/library')
    await page.waitForTimeout(900)
    const idle = await row()
    verify('the settings show the last sync', !idle.isDisabled && idle.date.length > 0, idle)
    await capture('settings')

    hold()
    await page.evaluate(() => {
        const state = JSON.parse(localStorage.librarySync)
        state.libraries[1].loadedAt = 0
        localStorage.librarySync = JSON.stringify(state)
    })
    await page.reload()
    await page.waitForTimeout(700)
    await page.click(button)
    await waitForButton(true)
    verifySame('Sync Now stays in place while it syncs', (await row()).place, idle.place)

    letGo()
    await waitForButton(false)
    const synced = await row()
    verifySame('Sync Now stays in place afterwards', [synced.date, synced.place], ['Synced just now', idle.place])

    failures = 1
    await page.click(button)
    await page.waitForTimeout(700)
    verify('Sync Now can be pressed again after a failure', !(await row()).isDisabled)
})

await Promise.all([loading, texts])
