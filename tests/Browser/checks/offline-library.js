import { readFileSync } from 'node:fs'
import { placeholderImage } from '../support/paths.js'
import { lostConnection } from '../support/check.js'
import { openPage, profile, runLibraryCheck, Status } from '../support/library.js'

const library = `${profile}/anime`

await runLibraryCheck({ hasWorker: true, expectedProblems: lostConnection }, async (session) => {
    const { page, site, navigate, setOffline, verify, verifySame, capture } = session
    const { openLibrary, ready, place, show, rows, click, titles, waitForServer, waitForOfflineCopy } = session
    site.artwork = (request, response) => {
        response.writeHead(200, { 'Content-Type': 'image/webp', 'Cache-Control': 'no-store' }).end(readFileSync(placeholderImage))
    }

    const places = () => page.evaluate(() => {
        const controls = '[data-navigation-link], [data-needs-connection], [data-search-bar] button, [data-library-status], [data-library-item]'
        return [...document.querySelectorAll(controls)].map((element) => {
            const box = element.getBoundingClientRect()
            return [box.left, box.top, box.width, box.height].map(Math.round).join()
        })
    })
    const state = () => page.evaluate((openPage) => {
        const { library, list } = window.testLibrary
        return {
            path: location.pathname,
            isStored: library.searchesCopy,
            status: list.status,
            isEmpty: list.element.hasAttribute('data-is-empty'),
            titles: window.testPage.rows().slice(0, 5).join(),
            total: document.querySelector('[data-library-total]').textContent,
            types: document.querySelector(`${openPage} [data-library-types]`)?.textContent,
            sync: document.querySelector(`${openPage} [data-library-sync-status]`)?.textContent,
            chosen: document.querySelector('[data-library-status][aria-checked="true"]')?.value,
            field: document.querySelector('form[data-search-bar]').elements.status?.value,
        }
    }, openPage)

    await openLibrary(library)
    await waitForOfflineCopy()
    const online = await state()
    const before = await places()
    await setOffline(true)
    await page.waitForTimeout(500)
    verifySame('losing the connection moves nothing', await places(), before)

    const links = await page.evaluate(() => {
        return Object.fromEntries([...document.querySelectorAll('[data-navigation-link]')].map((link) => [new URL(link.href).pathname, link.inert]))
    })
    const areOn = [library, `${profile}/manga`, '/profile/settings'].every((path) => links[path] === false)
    verify('the sidebar keeps the libraries and settings', links['/'] === true && areOn, links)
    verify('filters, random and sharing are off', await page.evaluate(() => {
        const controls = document.querySelectorAll('[data-search-filters-open], [data-library-random], [data-library-share]')
        return [...controls].every((control) => control.inert && getComputedStyle(control).opacity === '0.5')
    }))

    await openLibrary('/')
    let now = await state()
    const isSame = ['titles', 'total', 'types'].every((part) => now[part] === online[part])
    verify('a cold start opens the library', now.path === library && now.isStored && isSame && /synced/i.test(now.sync), { now, online })

    await page.waitForTimeout(500)
    const images = await page.evaluate(() => ({
        isPinOff: document.querySelector('a[data-navigation-link][href$="/anime/one-piece"]')?.inert,
        hidden: document.querySelectorAll('[data-library-item] [data-is-missing]').length,
        broken: [...document.images].filter((image) => {
            return image.checkVisibility({ visibilityProperty: true }) && image.complete && image.currentSrc && image.naturalWidth === 0
        }).map((image) => image.currentSrc),
    }))
    verify('pins are off and no image looks broken', images.isPinOff && images.broken.length === 0 && images.hidden > 4, images)
    await capture('cold start')

    await openLibrary('/library')
    verifySame('the short address works', (await state()).path, library)

    await openLibrary(`${library}?status=planning`)
    now = await state()
    const planned = (await titles(Status.Planning)).slice(0, 5).join()
    verifySame('the address picks the status', [now.status, now.chosen, now.field, now.titles], [Status.Planning, 'planning', 'planning', planned])

    const slide = await show(Status.Completed)
    const isSmooth = slide.positions === 1 && slide.jump <= 1.5
    verify('statuses switch', isSmooth && (await place()).url === `${library}?status=completed`, slide)

    await navigate(`${profile}/manga`)
    await ready()
    now = await state()
    verify('another library opens', now.isStored && now.titles !== '' && now.path === `${profile}/manga`, now)

    await navigate(`${profile}/live-action`)
    await ready()
    now = await state()
    verify('an empty library opens', now.isEmpty && now.titles === '' && now.total.startsWith('0 '), now)

    await navigate(library)
    await ready()
    verifySame('the library returns to its last status', (await state()).status, Status.Completed)

    const chooseMode = async (isSingleList) => {
        await click(`[data-library-view-mode="${Number(isSingleList)}"]`)
        await page.waitForFunction((isSingleList) => {
            const { pages } = window.testLibrary
            return pages.isSingleList === isSingleList && pages.isReady
        }, isSingleList, { timeout: 10000 })
        await page.waitForTimeout(300)
    }
    await chooseMode(true)
    verify('Single List opens', await page.evaluate(() => {
        return document.querySelectorAll('[data-library-page] [data-library-section]:not([hidden])').length > 2
    }) && (await rows()).length > 5)
    await openLibrary('/')
    verify('it stays after a reload', await page.evaluate(() => window.testLibrary.pages.isSingleList) && (await rows()).length > 5)
    await chooseMode(false)

    const isTable = () => page.evaluate(() => window.testLibrary.list.items.hasAttribute('data-library-table'))
    await click('[data-library-layout="3"]', 400)
    verify('layouts change', await isTable() && (await rows()).length > 5)
    await openLibrary('/')
    verify('they stay after a reload', await isTable())
    await click('[data-library-layout="0"]')

    await click('nav [data-settings-open]')
    await page.waitForSelector('[data-settings-sidebar]', { timeout: 10000 })
    await page.waitForTimeout(500)
    await click('[data-settings-sidebar] [data-settings-row="library"]')
    await page.waitForSelector('[data-library-sync-now]', { timeout: 10000 })
    await page.waitForTimeout(500)
    const settings = await page.evaluate(() => Object.fromEntries(
        [...document.querySelectorAll('a[data-navigation-link][href*="/settings/"]')]
            .map((link) => [new URL(link.href).pathname.split('/settings/')[1], link.inert]),
    ))
    const isOff = ['library/tracking', 'library/import', 'library/delete', 'account'].every((page) => settings[page] === true)
    const isOn = ['library', 'display', 'theme'].every((page) => settings[page] === false)
    verify('settings that work offline stay on', isOff && isOn, settings)
    verify('Sync Now is off', await page.locator('[data-library-sync-now]').isDisabled())

    const icons = await page.evaluate(async () => {
        const urls = [...document.querySelectorAll('[style*="images/icons"]')]
            .filter((element) => element.checkVisibility())
            .map((element) => element.style.backgroundImage.slice(5, -2))
        const answers = await Promise.all([...new Set(urls)].map((url) => fetch(url).then(({ ok }) => ok, () => false)))
        return { found: urls.length, missing: answers.filter((isFound) => !isFound).length }
    })
    verify('the settings icons show', icons.found > 5 && icons.missing === 0, icons)

    await page.goto(new URL('/schedule', page.url()).href, { waitUntil: 'load' })
    await page.waitForTimeout(300)
    const text = await page.locator('main').innerText()
    verify('other pages say that they need a connection', await page.title() === 'You\'re Offline' && /Connect to the internet/.test(text), text)
    await capture('other page')
    await page.click('main a')
    await ready()
    verifySame('their button opens the library', (await state()).path, library)

    await page.locator('[data-library-item] a[data-catalog-item]').first().evaluate((link) => link.click())
    await page.waitForFunction(() => document.title === 'You\'re Offline', null, { timeout: 10000 })
    verify('a title says so too', /\/anime\//.test(page.url()), page.url())
    await page.goBack({ waitUntil: 'load' })
    await ready()

    await setOffline(false)
    await waitForServer()
    await ready()
    await page.waitForTimeout(3000)
    const missing = await page.evaluate((openPage) => {
        return [...document.querySelectorAll(`${openPage} [data-library-item] img`)].filter((image) => {
            const box = image.getBoundingClientRect()
            return box.width > 0 && box.top < innerHeight && (image.hasAttribute('data-is-missing') || image.naturalWidth === 0)
        }).map((image) => ({ address: image.currentSrc, isHidden: image.hasAttribute('data-is-missing'), isComplete: image.complete }))
    }, openPage)
    verifySame('the images come back online', missing, [])
    verify('every control works again', await page.evaluate(() => {
        return [...document.querySelectorAll('[data-navigation-link], [data-needs-connection]')].every((control) => !control.inert)
    }))
})
