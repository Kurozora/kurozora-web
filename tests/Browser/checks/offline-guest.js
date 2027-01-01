import { lostConnection } from '../support/check.js'
import { guestTitles, runLibraryCheck, Status } from '../support/library.js'

const statuses = [Status.InProgress, Status.Planning, Status.Completed]
const field = 'form[data-search-bar] input[name="q"]'

await runLibraryCheck({ isGuest: true, hasWorker: true, expectedProblems: lostConnection }, async (session) => {
    const { page, visit, navigate, setOffline, verify, verifySame } = session
    const { openLibrary, ready, show, rows, value, waitForServer, waitForOfflineCopy } = session
    const counts = () => page.evaluate((statuses) => statuses.map((status) => window.testLibrary.copy.count(status)), statuses)

    await visit('/animelist', 600)
    await page.evaluate(([titles, statuses]) => {
        titles.forEach((title, index) => window.localLibrary.save(0, title, statuses[index % statuses.length]))
    }, [guestTitles, statuses])
    await waitForOfflineCopy()
    const stored = await page.evaluate(async () => {
        const requests = await (await caches.open('library-offline')).keys()
        return requests.map(({ url }) => new URL(url).pathname)
    })
    verify('the pages are stored', ['/animelist', '/mangalist', '/profile/settings/library'].every((path) => stored.includes(path)), stored)

    const before = await counts()
    await setOffline(true)
    await openLibrary('/')
    verify('a cold start opens the library', new URL(page.url()).pathname === '/animelist' && (await rows()).length > 3, page.url())
    verifySame('it has every title', await counts(), before)

    await show(Status.Completed)
    verify('statuses switch', (await rows()).length > 3)
    await page.fill(field, 'cowboy')
    await page.waitForTimeout(800)
    verifySame('a search finds a title', await rows(), ['cowboy-bebop'])
    await page.fill(field, '')
    await page.waitForTimeout(700)

    await page.evaluate((status) => window.localLibrary.save(0, 'cowboy-bebop', status), Status.InProgress)
    await page.waitForTimeout(500)
    verifySame('changes show offline', await value('cowboy-bebop', 'status'), Status.InProgress)
    await openLibrary('/animelist')
    verifySame('they stay after a reload', await value('cowboy-bebop', 'status'), Status.InProgress)

    await navigate('/mangalist')
    await ready()
    verify('an empty library opens', await page.evaluate(() => window.testLibrary.list.element.hasAttribute('data-is-empty')))

    await navigate('/animelist')
    await ready()
    await setOffline(false)
    await waitForServer()
    await ready()
    verifySame('changes are kept online', await value('cowboy-bebop', 'status'), Status.InProgress)
})
