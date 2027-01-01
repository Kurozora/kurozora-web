import { openPage, profile, runLibraryCheck, Status } from '../support/library.js'

const expectedProblems = /503|(Loading|Syncing) the library failed/

/** Keeps the server from drawing over changes it takes back. */
function holdTitles(site) {
    const hold = { isRefusing: true, gate: null }

    site.intercept = async (request, response, body, url) => {
        if (!url.pathname.endsWith('/titles')) {
            return false
        }

        await hold.gate

        if (hold.isRefusing) {
            response.writeHead(503).end()
        }

        return hold.isRefusing
    }

    return hold
}

async function answersDuring({ page, site }, steps) {
    const start = site.requests.length
    const answers = () => site.requests.slice(start)
        .filter((request) => request.startsWith('POST /me/library/changes'))
        .map((request) => request.split(' ')[2])
    await steps()

    for (let turn = 0; turn < 40 && answers().length === 0; turn++) {
        await page.waitForTimeout(100)
    }

    await page.waitForTimeout(200)
    return answers().join()
}

const selecting = runLibraryCheck({ name: 'selecting', saves: true, expectedProblems }, async (session) => {
    const { page, site, verify, verifySame, openLibrary, place, show, scroll, click, text, rows, counts, titles, sync } = session
    await openLibrary()
    const hold = holdTitles(site)
    const before = await counts()

    await scroll(1500)
    const left = await place()
    await click('[data-library-select]')
    const top = await page.evaluate((selector) => document.querySelector(selector).getBoundingClientRect().top, `${openPage} [data-library-item="${left.title}"]`)
    verify('editing keeps the titles in place', Math.abs(top - left.top) <= 1.5, { left, top })

    await click('[data-library-select-all]')
    verify('Select All takes the whole status', (await text('[data-library-count]')).startsWith(`${before[Status.Completed]} `), await text('[data-library-count]'))
    await click('[data-library-select-all]')

    const chosen = await page.evaluate(() => {
        return [...window.testLibrary.list.items.querySelectorAll('[data-library-item]')].filter((row) => {
            const box = row.getBoundingClientRect()
            return box.top > 150 && box.bottom < 800
        }).slice(0, 2).map((row) => row.dataset.libraryItem)
    })
    for (const title of chosen) {
        await click(`${openPage} [data-library-item="${title}"]`)
    }
    verify('two titles are selected', (await text('[data-library-count]')).startsWith('2 '), await text('[data-library-count]'))

    let answers = await answersDuring(session, () => click(`[data-library-move="${Status.Planning}"]`, 50))
    let after = await counts()
    let drawn = await rows()
    const didMove = after[Status.Planning] === before[Status.Planning] + 2 && after[Status.Completed] === before[Status.Completed] - 2
    verify('they move to Planning', answers === '200' && didMove && chosen.every((title) => !drawn.includes(title)), { answers, before, after })
    verify('the total follows', (await text('[data-library-total]')).startsWith(`${after[Status.Completed]} `), await text('[data-library-total]'))

    await show(Status.Planning)
    const planned = await titles(Status.Planning)
    verify('Planning lists them', chosen.every((title) => planned.includes(title)), chosen)

    await show(Status.InProgress)
    const watching = await titles(Status.InProgress)
    await click('[data-library-select]')
    await click('[data-library-select-all]')
    answers = await answersDuring(session, () => click(`[data-library-move="${Status.Ignored}"]`, 50))
    const emptied = await page.evaluate(() => ({
        isEmpty: window.testLibrary.list.isEmpty,
        text: window.testLibrary.list.element.querySelector('[data-library-blank]')?.innerText ?? '',
        total: document.querySelector('[data-library-total]').textContent,
        edit: getComputedStyle(document.querySelector('[data-library-edit]')).display,
        isEditing: document.querySelector('[data-library]').hasAttribute('data-selecting'),
    }))
    const saysSo = emptied.isEmpty && emptied.text.length > 5 && emptied.total.startsWith('0 ')
    verify('a status that runs empty says so', answers === '200' && saysSo && !emptied.isEditing && emptied.edit === 'none', { answers, emptied })

    await show(Status.Ignored)
    const ignored = await titles(Status.Ignored)
    const types = await page.evaluate(() => window.testLibrary.list.element.querySelector('[data-library-types]')?.textContent)
    verify('an empty status shows its new titles', watching.every((title) => ignored.includes(title)) && (await rows()).length > 0 && /\d/.test(types), types)

    await show(Status.Dropped)
    const [removed] = await rows()
    await click('[data-library-select]')
    await click(`${openPage} [data-library-item="${removed}"]`)
    answers = await answersDuring(session, () => click('[data-library-delete]', 50))
    after = await counts()
    drawn = await rows()
    verify('a title can be removed', answers === '200' && after[Status.Dropped] === before[Status.Dropped] - 1 && !drawn.includes(removed), { answers, after })

    hold.isRefusing = false
    await page.evaluate(() => {
        const state = JSON.parse(localStorage.librarySync)
        state.libraries[0].loadedAt = 0
        localStorage.librarySync = JSON.stringify(state)
    })
    await sync()
    await page.waitForTimeout(300)
    verifySame('the library follows the server again', await counts(), before)
})

const moving = runLibraryCheck({ name: 'moving', saves: true, expectedProblems }, async (session) => {
    const { page, site, visit, verify, openLibrary, ready, place, show, text, rows, counts, titles, value, requestsDuring } = session

    const drag = (title, status) => page.evaluate(async ([title, status]) => {
        const pause = (milliseconds = 60) => new Promise((done) => setTimeout(done, milliseconds))
        const dataTransfer = new DataTransfer()
        const send = (target, name) => target.dispatchEvent(new DragEvent(name, { bubbles: true, cancelable: true, dataTransfer }))
        const library = document.querySelector('[data-library]')
        const row = document.querySelector(`[data-library-page][data-is-open] [data-library-item="${title}"]`)
        const target = document.querySelector(`[data-library-status-bar] [data-library-drop="${status}"]`)

        send(row.querySelector('a[data-catalog-item]') ?? row, 'dragstart')
        await pause()
        const isMoving = library.hasAttribute('data-moving-titles')
        send(target, 'dragover')
        await pause(200)
        const isMarked = target.hasAttribute('data-drop-target')
        const isSwipeable = window.testLibrary.pages.isSwipeable
        send(target, 'drop')
        send(row, 'dragend')
        await pause()

        return { isMoving, isMarked, isSwipeable, isStillMoving: library.hasAttribute('data-moving-titles') }
    }, [title, status])
    const choose = async (title, action) => {
        const row = `${openPage} [data-library-item="${title}"]`
        await page.evaluate((row) => document.querySelector(row).scrollIntoView({ block: 'center', behavior: 'instant' }), row)
        await page.waitForTimeout(150)
        await page.locator(`${row} a[data-catalog-item]`).first().click({ button: 'right' })
        await page.waitForTimeout(300)
        await page.evaluate((action) => {
            [...document.querySelectorAll(action)].find((option) => option.closest('[role="menu"]') && option.getClientRects().length > 0).click()
        }, action)
    }

    await openLibrary()
    const hold = holdTitles(site)
    const before = await counts()
    const [dragged, moved, hidden] = await rows()

    let state
    const answers = await answersDuring(session, async () => { state = await drag(dragged, Status.OnHold) })
    let after = await counts()
    const isDropped = answers === '200' && after[Status.OnHold] === before[Status.OnHold] + 1 && !(await rows()).includes(dragged)
    verify('dropping a title on a status moves it', isDropped && state.isMoving && state.isMarked, { state, answers, after })
    verify('dragging turns swiping off', !state.isSwipeable && !state.isStillMoving, state)
    verify('the open status stays open', (await place()).status === Status.Completed && (await text('[data-library-total]')).startsWith(`${before[Status.Completed] - 1} `))
    await show(Status.OnHold)
    verify('its new status lists it', (await titles(Status.OnHold)).includes(dragged), dragged)
    await show(Status.Completed)

    await choose(moved, '[data-sidebar-action="update-status"][data-sidebar-status="2"]')
    await page.waitForTimeout(2500)
    after = await counts()
    verify('the context menu moves a title', after[Status.Planning] === before[Status.Planning] + 1 && !(await rows()).includes(moved), after)

    await choose(hidden, '[data-sidebar-action="hide"]')
    await page.waitForTimeout(1500)
    verify('the context menu hides a title', await value(hidden, 'hidden') === 1, hidden)

    let release
    hold.isRefusing = false
    hold.gate = new Promise((done) => { release = done })
    await page.evaluate(() => new Promise((done) => {
        const removal = indexedDB.deleteDatabase('library-copies')
        removal.onsuccess = removal.onerror = removal.onblocked = done
    }))
    await visit(`${profile}/anime?status=completed`, 500)
    const [early] = await rows()
    const start = site.requests.length
    await drag(early, Status.Dropped)
    await page.waitForTimeout(400)
    verify('a title can move before the library loaded', !await page.evaluate(() => window.testLibrary.copy.isLoaded))

    hold.gate = null
    release()
    await ready()
    await page.waitForTimeout(2500)
    const sent = site.requests.slice(start).filter((request) => request.startsWith('POST /me/library/changes'))
    verify('it is sent once the library loaded', sent.length === 1 && await value(early, 'status') === Status.Dropped, sent)

    const requests = await requestsDuring(async () => {
        await show(Status.Planning)
        await show(Status.Completed)
    })
    verify('switching still needs no requests', requests.length === 0, requests)
})

await Promise.all([selecting, moving])
