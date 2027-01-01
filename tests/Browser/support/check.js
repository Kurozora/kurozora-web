import { mkdirSync } from 'node:fs'
import { basename, join } from 'node:path'
import { openBrowser } from './browser.js'
import { screenshots } from './paths.js'

const [, script, engine = 'firefox', port = '0', savingPort = '0', width = ''] = process.argv

const harmless = /status of 40[34]|ResizeObserver loop|browser-logs|Failed to send logs|youtube|Error: 0\s+at .*\/plyr-/i

/** What a browser logs when a page loses its connection. */
export const lostConnection = new RegExp([
    'Failed to (load|fetch)',
    'NetworkError',
    'offline',
    'Load failed',
    'ERR_',
    'internal error',
    'network connection',
    'access control',
    'CORS request did not succeed',
    'preconnect',
    'served by service worker is an error',
    'Cannot load',
    'Syncing the (library|sidebar) failed',
    'Background Sync is disabled',
].join('|'), 'i')

/** Runs a check in a new browser for every width. */
export async function runCheck({ name = '', widths = [1440], expectedProblems = null, saves = false, ...options }, work) {
    const runs = (width === '' ? widths : [Number(width)]).map((width) => {
        return runAt(width, { name, expectedProblems, port: Number(saves ? savingPort : port), ...options }, work)
    })

    await Promise.all(runs)
}

async function runAt(width, { name, expectedProblems, ...options }, work) {
    const title = [basename(script, '.js'), name, engine, width].filter(Boolean).join(' ')
    const session = await openBrowser({ engine, width, ...options })

    const verify = (what, passes, details = '') => {
        console.log(passes ? 'ok  ' : 'FAIL', `${title}: ${what}`, passes ? '' : JSON.stringify(details)?.slice(0, 700))

        if (!passes) {
            process.exitCode = 1
        }
    }
    const verifySame = (what, actual, expected) => {
        verify(what, JSON.stringify(actual) === JSON.stringify(expected), { actual, expected })
    }
    const capture = (label) => {
        mkdirSync(screenshots, { recursive: true })
        return session.page.screenshot({ path: join(screenshots, `${title} ${label}.png`.replaceAll(' ', '-')) })
    }

    try {
        await work({ ...session, engine, width, verify, verifySame, capture })

        const problems = session.site.problems.filter((problem) => !harmless.test(problem) && !expectedProblems?.test(problem))
        verify('no errors', problems.length === 0, problems)
    } catch (error) {
        verify('runs to the end', false, error.stack)
        await capture('failed').catch(() => null)
    } finally {
        await session.close()
    }
}
