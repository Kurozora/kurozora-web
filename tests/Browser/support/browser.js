import playwright from 'playwright-core'
import { address } from './paths.js'
import { Site } from './site.js'

const pause = (milliseconds) => new Promise((done) => setTimeout(done, milliseconds))

/** Opens a page of the website in a new test browser. */
export async function openBrowser({ engine, port, width, height = 900, isTouch = false, isGuest = false, hasWorker = false }) {
    const site = new Site(port, isGuest)
    const proxy = await site.start()
    const browser = await playwright[engine].launch({
        proxy: { server: proxy },
        args: engine === 'chromium' && hasWorker ? ['--ignore-certificate-errors'] : [],
    })
    const context = await browser.newContext({
        ignoreHTTPSErrors: true,
        viewport: { width, height },
        hasTouch: isTouch,
        colorScheme: 'dark',
        serviceWorkers: hasWorker ? 'allow' : 'block',
    })

    if (hasWorker) {
        await context.addInitScript(() => Object.defineProperty(Navigator.prototype, 'onLine', {
            get: () => {
                try {
                    return !localStorage.isTestOffline
                } catch {
                    return true
                }
            },
        }))
    }

    const page = await context.newPage()
    page.on('pageerror', (error) => site.problems.push(`Error: ${String(error.stack || error).slice(0, 400)}`))
    page.on('requestfailed', (request) => site.failedRequests.push(request.url()))
    page.on('console', (message) => {
        if (message.type() === 'error' && !/wss:|WebSocket/.test(message.text())) {
            site.problems.push(`Console: ${message.text().slice(0, 300)}`)
        }
    })

    const visit = async (path, wait = 300) => {
        const response = await page.goto(address + path, { waitUntil: 'load', timeout: 60000 })
        await page.waitForTimeout(wait)
        return response
    }

    const navigate = async (path) => {
        await page.evaluate((path) => {
            window.hasNavigated = false
            document.addEventListener('livewire:navigated', () => { window.hasNavigated = true }, { once: true })
            window.Livewire.navigate(path)
        }, path)
        await page.waitForFunction(() => window.hasNavigated, null, { timeout: 30000 })
        await page.waitForTimeout(200)
    }

    return {
        browser,
        context,
        page,
        site,
        visit,
        navigate,
        setOffline: (isOffline) => setOffline({ engine, context, site }, isOffline),
        close: async () => {
            await browser.close()
            site.stop()
        },
    }
}

async function setOffline({ engine, context, site }, isOffline) {
    const event = isOffline ? 'offline' : 'online'
    const pages = context.pages()
    site.isOffline = isOffline

    for (const page of pages) {
        await page.evaluate(([isOffline, event]) => {
            localStorage.isTestOffline = isOffline ? '1' : ''
            navigator.serviceWorker?.controller?.postMessage({ isTestOffline: isOffline })
            window.didConnectionChange = false
            window.addEventListener(event, () => { window.didConnectionChange = true }, { once: true })
        }, [isOffline, event])
    }

    // WebKit loses its service worker when Playwright takes it offline.
    if (engine !== 'webkit') {
        await context.setOffline(isOffline)
    }

    await pause(150)

    for (const page of pages) {
        await page.evaluate((event) => window.didConnectionChange || window.dispatchEvent(new Event(event)), event)
    }
}
