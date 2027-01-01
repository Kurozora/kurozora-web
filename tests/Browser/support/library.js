import { runCheck } from './check.js'
import { installPageHelpers } from './page.js'

export const profile = `/profile/${process.env.BROWSER_TEST_USER}`

export const Status = { InProgress: 0, Dropped: 1, Planning: 2, Completed: 3, OnHold: 4, Ignored: 5 }

export const Change = { Status: 0, Removal: 1, Favorite: 2, Reminder: 3, Visibility: 4, Rating: 5 }

export const openPage = '[data-library-page][data-is-open]'

export const guestTitles = [
    'naruto', 'one-piece', 'cowboy-bebop', 'trigun', 'death-note', 'bleach', 'monster', 'planetes', 'wolfs-rain',
    'witch-hunter-robin', 'samurai-champloo', 'yumeria', 'zombie-loan', 'clannad', 'toradora',
]

const backgroundRequests = /\/me\/library\/sync|\/me\/sidebar/

export const isSamePlace = (first, second) => first.title === second.title && Math.abs(first.top - second.top) <= 1.5

/** Runs a check of the library with helpers to open, read and change it. */
export function runLibraryCheck(options, work) {
    return runCheck(options, async (session) => {
        const { page, site, visit } = session
        await page.addInitScript(installPageHelpers)

        const ready = async () => {
            await page.waitForFunction(() => {
                const pages = window.testLibrary?.pages
                return pages?.isReady && document.contains(pages.element)
            }, null, { timeout: 30000 })
            await page.waitForFunction(() => {
                const sync = window.librarySync
                return !sync || sync.account === '' || (!sync.progress.isSyncing && sync.syncedAt !== null)
            }, null, { timeout: 30000 })
            await page.waitForTimeout(250)
        }

        await work({
            ...session,
            ready,
            openLibrary: async (path = `${profile}/anime?status=completed`) => {
                await visit(path, 100)
                await ready()
            },
            place: () => page.evaluate(() => window.testPage.place()),
            show: (status) => page.evaluate((status) => window.testPage.show(status), status),
            scroll: async (top) => {
                await page.evaluate((top) => scrollTo({ top, behavior: 'instant' }), top)
                await page.waitForTimeout(150)
            },
            click: async (selector, wait = 250) => {
                await page.evaluate((selector) => document.querySelector(selector).click(), selector)
                await page.waitForTimeout(wait)
            },
            text: (selector) => page.evaluate((selector) => document.querySelector(selector).textContent.trim(), selector),
            rows: () => page.evaluate(() => window.testPage.rows()),
            counts: () => page.evaluate(() => window.testPage.counts()),
            titles: (status) => page.evaluate((status) => window.testPage.titles(status), status),
            value: (title, field, target = page) => {
                return target.evaluate(([title, field]) => window.testLibrary.copy.value(title, field), [title, field])
            },
            queue: () => page.evaluate(() => window.testQueue.read()),
            sync: () => page.evaluate(() => window.librarySync.sync({ isForced: true })),
            requestsDuring: async (steps) => {
                const start = site.requests.length
                await steps()
                return site.requests.slice(start).filter((request) => !backgroundRequests.test(request))
            },
            waitForServer: () => {
                return page.waitForFunction(() => !window.testLibrary.library.searchesCopy, null, { timeout: 15000 })
            },
            waitForOfflineCopy: () => {
                return page.waitForFunction(() => JSON.parse(localStorage.libraryOffline ?? '{}').signature, null, { timeout: 50000 })
            },
        })
    })
}

/** Collects the library changes a page sends and answers them without reaching the server. */
export function collectChanges(site, answer = () => [200, { alert: null }]) {
    const changes = { sent: [], syncs: [], answer, answerSync: null }

    site.intercept = async (request, response, body, url) => {
        if (url.pathname === '/me/library/changes') {
            const change = JSON.parse(body)
            changes.sent.push(change)
            const [status, content, headers = {}] = changes.answer(change)
            response.writeHead(status, { 'Content-Type': 'application/json', ...headers }).end(JSON.stringify(content))
            return true
        }

        if (url.pathname === '/me/library/sync') {
            changes.syncs.push(url.search)
            const content = changes.answerSync?.(url) ?? null

            if (content !== null) {
                response.writeHead(200, { 'Content-Type': 'application/json' }).end(JSON.stringify(content))
                return true
            }
        }

        return false
    }

    return changes
}
