import { profile, runLibraryCheck, Status } from '../support/library.js'

const flick = [2, 6, 14, 26, 34, 38, 34, 30, 27, 24, 21, 18, 16, 14, 12, 10, 9, 8, 7, 6, 5, 4, 4, 3, 3, 2, 2, 2, 1, 1, 1, 1, 1]
const secondFlick = [3, 8, 18, 30, 38, 34, 28, 24, 20, 16, 12, 9, 6, 4, 2, 1]

const line = (from, to, steps) => Array.from({ length: steps + 1 }, (_, index) => [from + (to - from) * index / steps, 0])

function installGestures() {
    const { pages } = window.testLibrary
    const pause = (milliseconds) => new Promise((done) => setTimeout(done, milliseconds))
    const y = 500
    Element.prototype.setPointerCapture = () => {}

    const offset = () => {
        const { element } = pages.open
        const part = element.querySelector(element.hasAttribute('data-is-empty') ? '[data-library-blank]' : '[data-library-groups]')
        return Math.round(new DOMMatrix(getComputedStyle(part).transform).m41)
    }

    window.testGestures = {
        state: () => ({
            status: pages.open.status,
            chosen: Number(document.querySelector('[data-library-status][aria-checked="true"]').dataset.libraryStatus),
            beside: document.querySelectorAll('[data-is-beside]').length,
            isMoving: pages.isMoving,
        }),

        async settled() {
            while (pages.isMoving) {
                await new Promise(requestAnimationFrame)
            }

            return this.state()
        },

        async drag(points, { hold = 0, type = 'touch', end = 'pointerup', step = 16 } = {}) {
            const target = document.elementFromPoint(points[0][0], y)
            const send = (name, [x, down]) => target.dispatchEvent(new PointerEvent(name, {
                pointerId: 7, pointerType: type, isPrimary: true, bubbles: true, cancelable: true,
                clientX: x, clientY: y + down, button: 0, buttons: 1,
            }))
            const offsets = []
            send('pointerdown', points[0])

            for (const point of points.slice(1)) {
                await pause(step)
                send('pointermove', point)
                offsets.push(offset())
            }

            await pause(hold)
            send(end, points.at(-1))
            return offsets
        },

        async wheel(moves) {
            let handled = 0

            for (const [deltaX, deltaY] of moves) {
                const event = new WheelEvent('wheel', { deltaX, deltaY, bubbles: true, cancelable: true, clientX: 200, clientY: y })
                document.elementFromPoint(200, y).dispatchEvent(event)
                handled += Number(event.defaultPrevented)
                await pause(16)
            }

            return handled
        },
    }
}

await runLibraryCheck({ widths: [390], height: 800, isTouch: true }, async ({ page, site, verify, openLibrary, click }) => {
    await openLibrary()
    await page.evaluate(installGestures)

    const settled = () => page.evaluate(() => window.testGestures.settled())
    const drag = async (points, options) => {
        const offsets = await page.evaluate(([points, options]) => window.testGestures.drag(points, options), [points, options])
        return { offsets, ...await settled() }
    }
    const wheel = async (moves) => {
        const handled = await page.evaluate((moves) => window.testGestures.wheel(moves), moves)
        return { handled, ...await settled() }
    }
    const sideways = (moves) => moves.map((move) => [move, 0])
    const open = async (status) => {
        await click(`[data-library-status="${status}"]`, 0)
        return settled()
    }

    let state = await drag(line(330, 90, 10))
    const isFollowing = state.offsets.every((offset, index) => index === 0 || offset <= state.offsets[index - 1])
    verify('the list follows the finger', state.offsets.at(-1) <= -200 && isFollowing, state)
    verify('swiping left opens the next status', state.status === Status.OnHold && state.chosen === Status.OnHold && state.beside === 0, state)

    state = await drag(line(90, 330, 10))
    verify('swiping right goes back', state.status === Status.Completed, state)

    state = await drag(line(300, 200, 10), { hold: 200 })
    verify('a short swipe that is held returns', state.status === Status.Completed && state.beside === 0, state)

    state = await drag(line(300, 240, 4), { step: 8 })
    verify('a short flick opens the next status', state.status === Status.OnHold, state)

    state = await drag(line(380, -500, 14), { hold: 200 })
    verify('one swipe opens one status', state.status === Status.Dropped, state)

    state = await drag(line(300, 250, 6), { end: 'pointercancel' })
    verify('an interrupted swipe returns', state.status === Status.Dropped, state)

    state = await drag([[300, 0], [297, 20], [290, 60], [200, 120]])
    verify('scrolling down does not swipe', state.offsets.every((offset) => offset === 0) && state.status === Status.Dropped, state)

    state = await drag(line(300, 100, 6), { type: 'mouse' })
    verify('dragging with the mouse does not swipe', state.status === Status.Dropped, state)

    await open(Status.Ignored)
    state = await drag(line(330, 30, 10), { hold: 150 })
    verify('the last status resists and returns', state.offsets.at(-1) > -150 && state.offsets.at(-1) < -40 && state.status === Status.Ignored, state)

    await open(Status.InProgress)
    state = await drag(line(30, 330, 10), { hold: 150 })
    verify('the first status resists and returns', state.offsets.at(-1) < 150 && state.offsets.at(-1) > 40 && state.status === Status.InProgress, state)

    state = await wheel(sideways(flick))
    verify('a trackpad flick opens one status', state.status === Status.Planning && state.handled === flick.length, state)

    await page.waitForTimeout(200)
    state = await wheel(sideways([...flick, ...secondFlick]))
    verify('two flicks open two', state.status === Status.OnHold, state)

    await page.waitForTimeout(200)
    await wheel(sideways(Array(12).fill(-4)))
    await page.waitForTimeout(200)
    state = await settled()
    verify('a slow nudge returns', state.status === Status.OnHold && state.beside === 0, state)

    state = await wheel(Array(20).fill([1, 12]))
    verify('scrolling down with a trackpad is left alone', state.handled === 0 && state.status === Status.OnHold, state)

    await page.waitForTimeout(200)
    state = await wheel(sideways(flick.map((move) => -move)))
    verify('a flick the other way goes back', state.status === Status.Completed, state)

    await page.waitForTimeout(200)
    await click('[data-library-status="5"]', 120)
    const caught = await page.evaluate(() => window.testGestures.state())
    state = await drag([[200, 0], [201, 0]], { hold: 200 })
    verify('a finger catches a moving list', caught.isMoving && !state.isMoving && state.beside === 0, { caught, state })

    await click('[data-library-status="5"]', 80)
    state = await open(Status.Completed)
    verify('another tap changes the direction', state.status === Status.Completed, state)

    await click('[data-library-select]', 150)
    state = await drag(line(330, 90, 10))
    verify('editing turns swiping off', state.status === Status.Completed && !state.isMoving, state)
    await click('[data-library-cancel]')

    const pageLoads = site.requests.filter((request) => request.startsWith(`GET ${profile}/anime?`))
    verify('switching loads no pages', pageLoads.length === 1, pageLoads)

    await page.touchscreen.tap(200, 500)
    await page.waitForURL((url) => !url.pathname.includes('/profile/'), { timeout: 15000 }).catch(() => null)
    verify('a tap still opens a title', !page.url().includes('/profile/'), page.url())
})
