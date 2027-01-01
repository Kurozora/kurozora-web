import { address } from '../support/paths.js'
import { lostConnection } from '../support/check.js'
import { Change, collectChanges, openPage, profile, runLibraryCheck, Status } from '../support/library.js'

const library = `${profile}/anime?status=completed`
const expectedProblems = new RegExp(`${lostConnection.source}|status of (4|5)\\d\\d|QuotaExceeded|Saving a library change failed`, 'i')
const accepted = () => [200, { alert: null }]
const refused = (status, headers = {}) => () => [status, {}, headers]

function editor(page) {
    return {
        move: (titles, status) => page.evaluate(([titles, status]) => window.testLibrary.library.moveTitles(titles, status), [titles, status]),
        set: (name, title, isOn) => page.evaluate(([name, title, isOn]) => window.testLibrary.library.setState(name, [title], isOn), [name, title, isOn]),
        setAttempts: (attempts) => page.evaluate((attempts) => window.testQueue.setAttempts(attempts), attempts),
        dismissAlert: () => page.evaluate(() => document.querySelector('[role="alertdialog"] button, dialog[open] button')?.click()),
        collectAlerts: () => page.evaluate(() => {
            window.alerts = []
            window.addEventListener('present-alert', ({ detail }) => window.alerts.push(detail))
        }),
        alerts: () => page.evaluate(() => window.alerts.splice(0)),
    }
}

const failing = runLibraryCheck({ name: 'failing', expectedProblems }, async (session) => {
    const { page, context, site, verify, verifySame, openLibrary, rows, titles, value, queue, sync } = session
    const { move, set, setAttempts, dismissAlert, collectAlerts, alerts } = editor(page)
    const changes = collectChanges(site)
    await openLibrary()
    const [first, second, third, title, rated] = (await titles(Status.Completed)).slice(5)

    await context.setOffline(true)
    await page.waitForFunction(() => !navigator.onLine)
    const syncs = changes.syncs.length
    await move([first, second], Status.OnHold)
    await set('favorite', third, true)
    await set('favorite', third, false)
    await set('hidden', third, true)
    await page.waitForTimeout(300)
    let waiting = await queue()
    const ofThird = waiting.filter(({ slug }) => slug === third)
    verify('changes made offline wait', changes.sent.length === 0 && waiting.length === 4 && ofThird.length === 2, waiting)
    verify('the library shows them at once', await value(first, 'status') === Status.OnHold && await value(third, 'hidden') === 1 && !(await rows()).includes(first))
    verify('nothing is requested offline', changes.syncs.length === syncs)

    await context.setOffline(false)
    await page.waitForTimeout(1200)
    verifySame('they are sent once back online', [await queue(), changes.sent.map(({ change, slugs, value }) => [change, slugs, value])], [[], [
        [Change.Status, [first, second], Status.OnHold],
        [Change.Favorite, [third], false],
        [Change.Visibility, [third], true],
    ]])

    changes.answer = refused(403, { 'Content-Type': 'text/html' })
    await move([title], Status.InProgress)
    await page.waitForTimeout(500)
    await setAttempts(20)
    await sync()
    waiting = await queue()
    verify('a blocked request never drops a change', waiting.length === 1 && waiting[0].attempts === 21 && await value(title, 'status') === Status.InProgress, waiting)

    const pulls = changes.syncs.length
    await sync()
    verify('a blocked change doesn\'t stop the sync', changes.syncs.length > pulls && await value(title, 'status') === Status.InProgress)

    changes.answer = refused(500)
    await sync()
    verify('a server error doesn\'t drop it either', (await queue()).length === 1)

    changes.answer = refused(422)
    await setAttempts(0)
    await sync()
    waiting = await queue()
    verify('a refused change is tried again', waiting.length === 1 && waiting[0].attempts === 1 && await value(title, 'status') === Status.InProgress, waiting)

    const start = site.requests.length
    await setAttempts(4)
    await sync()
    await page.waitForTimeout(1200)
    const didReload = site.requests.slice(start).some((request) => request.includes('/anime/titles?part='))
    verify('after five times the server decides', (await queue()).length === 0 && await value(title, 'status') === Status.Completed && didReload, await queue())

    await collectAlerts()
    await page.evaluate(() => {
        const { add } = IDBObjectStore.prototype
        window.restoreStorage = () => { IDBObjectStore.prototype.add = add }
        IDBObjectStore.prototype.add = () => { throw new DOMException('full', 'QuotaExceededError') }
    })
    await move([title], Status.InProgress)
    await page.waitForTimeout(1500)
    let shown = await alerts()
    verify('a change that can\'t be stored is taken back', await value(title, 'status') === Status.Completed && shown.length === 1 && shown[0].message.length > 5, shown)
    await page.evaluate(() => window.restoreStorage())
    await dismissAlert()

    changes.answer = refused(500)
    await set('favorite', title, true)
    await page.waitForTimeout(500)
    await page.evaluate(() => {
        const form = document.createElement('form')
        form.action = '/sign-out'
        form.append(Object.assign(document.createElement('button'), { type: 'submit' }))
        form.addEventListener('submit', (event) => event.preventDefault())
        document.body.append(form)
        form.querySelector('button').click()
        form.remove()
    })
    await page.waitForTimeout(300)
    verify('signing out keeps unsent changes', (await queue()).length === 1)
    changes.answer = accepted
    await sync()
    verify('they are sent later', (await queue()).length === 0)
    await set('favorite', title, false)
    await page.waitForTimeout(700)

    changes.answer = () => [200, { alert: { title: 'Rating Failed', message: 'Because' } }]
    await page.evaluate(([change, title]) => window.librarySync.change(change, 0, [title], 4), [Change.Rating, rated])
    await page.waitForTimeout(1500)
    shown = await alerts()
    verify('a rating the server refuses says why', shown.length === 1 && shown[0].message === 'Because' && (await queue()).length === 0, shown)
    await dismissAlert()

    changes.sent.length = 0
    let failures = 1
    changes.answer = () => failures-- > 0 ? [500, {}] : accepted()
    await set('favorite', title, true)
    await page.waitForTimeout(600)
    waiting = await queue()
    verify('a server error keeps the change', waiting.length === 1 && waiting[0].attempts === 1 && await value(title, 'favorite') === 1, waiting)
    await page.waitForTimeout(2600)
    verify('it is tried again by itself', (await queue()).length === 0 && changes.sent.length === 2, changes.sent)

    changes.sent.length = 0
    changes.answer = refused(429, { 'Retry-After': '2' })
    await set('favorite', title, false)
    await page.waitForTimeout(700)
    changes.answer = accepted
    waiting = await queue()
    verify('a busy server is left alone', changes.sent.length === 1 && waiting.length === 1 && waiting[0].attempts === 0, waiting)
    await page.waitForTimeout(2600)
    verify('until it may be asked again', (await queue()).length === 0 && changes.sent.length === 2, changes.sent)

    changes.sent.length = 0
    changes.answer = refused(419)
    await set('favorite', title, true)
    await page.waitForTimeout(500)
    waiting = await queue()
    verify('an ended session keeps the change', waiting.length === 1 && waiting[0].attempts === 0, waiting)
    changes.answer = accepted
    await sync()
    verify('Sync Now sends it', (await queue()).length === 0 && changes.sent.length === 2, changes.sent)
})

const elsewhere = runLibraryCheck({ name: 'elsewhere', expectedProblems }, async (session) => {
    const { page, context, site, navigate, verify, openLibrary, ready, titles, counts, value, text } = session
    const { move } = editor(page)
    const changes = collectChanges(site)
    await openLibrary()
    const [moved, removed, other] = (await titles(Status.Completed)).slice(5)
    await move([moved], Status.OnHold)
    await page.waitForTimeout(900)

    const announce = (stateVersion) => page.evaluate((stateVersion) => {
        window.dispatchEvent(new CustomEvent('kurozora:state-changed', { detail: { stateVersion } }))
    }, stateVersion)
    const { version, total, title, images } = await page.evaluate((moved) => {
        const { copy } = window.testLibrary
        return { version: JSON.parse(localStorage.librarySync).version, total: copy.total, title: copy.title(moved), images: copy.images }
    }, moved)
    changes.answerSync = () => {
        const syncedAt = Math.floor(Date.now() / 1000)
        const titles = Object.fromEntries(Object.entries({ ...title, status: Status.Completed }).map(([field, value]) => [field, [value]]))
        return { syncedAt, stateVersion: version + 1, libraries: { 0: { total: total - 1, parts: 1, syncedAt, images, titles, removed: [removed] } } }
    }

    const syncs = changes.syncs.length
    await announce(version)
    await page.waitForTimeout(300)
    verify('a version it knows asks for nothing', changes.syncs.length === syncs)

    await announce(version + 1)
    await page.waitForTimeout(900)
    const didArrive = await value(moved, 'status') === Status.Completed && await value(removed, 'status') === undefined
    verify('a change on another device arrives at once', changes.syncs.length === syncs + 1 && didArrive)
    verify('the total follows it', (await text('[data-library-total]')).startsWith(`${(await counts())[Status.Completed]} `))
    changes.answerSync = null

    const tab = await context.newPage()
    await tab.goto(address + library)
    await tab.waitForFunction(() => window.testLibrary?.pages.isReady, null, { timeout: 20000 })
    await tab.waitForTimeout(700)
    await editor(tab).move([other], Status.InProgress)
    await page.waitForTimeout(900)
    verify('another tab follows', await value(other, 'status') === Status.InProgress && await value(other, 'status', tab) === Status.InProgress)
    verify('only one tab sends', changes.sent.filter(({ slugs }) => slugs[0] === other).length === 1, changes.sent)
    await tab.close()

    await navigate('/profile/settings/library')
    await navigate(library)
    await ready()
    verify('it stays after a visit elsewhere', await value(other, 'status') === Status.InProgress)
    verify('it stays out of the list', !await page.locator(`${openPage} [data-library-item="${other}"]`).count())
})

const late = runLibraryCheck({ name: 'late', expectedProblems }, async (session) => {
    const { page, context, site, verifySame, openLibrary, titles, queue } = session
    const changes = collectChanges(site)
    const change = async (kind, titles, value = null) => {
        await page.evaluate(([kind, titles, value]) => { window.librarySync.change(kind, 0, titles, value) }, [kind, titles, value])
        await page.waitForTimeout(120)
    }
    const sent = () => changes.sent.map(({ change, slugs, value, age }) => [change, slugs, value, Math.floor(age / 60)])

    await openLibrary()
    const [first, second, third, removed, rated] = (await titles(Status.Completed)).slice(3)

    await change(Change.Status, [first, second], Status.OnHold)
    await page.waitForTimeout(500)
    verifySame('a change made online is new', sent(), [[Change.Status, [first, second], Status.OnHold, 0]])

    changes.sent.length = 0
    await context.setOffline(true)
    await page.waitForFunction(() => !navigator.onLine)
    await change(Change.Status, [first], Status.InProgress)
    await change(Change.Status, [third], Status.Dropped)
    await change(Change.Removal, [removed])
    await change(Change.Rating, [rated], 4)
    await page.evaluate(() => window.testQueue.makeOlder(3700))

    await context.setOffline(false)
    await page.waitForTimeout(1500)
    verifySame('late changes are sent with their age', sent(), [
        [Change.Status, [first], Status.InProgress, 61],
        [Change.Status, [third], Status.Dropped, 61],
        [Change.Removal, [removed], null, 61],
        [Change.Rating, [rated], 4, 61],
    ])
    verifySame('nothing waits afterwards', await queue(), [])
})

await Promise.all([failing, elsewhere, late])
