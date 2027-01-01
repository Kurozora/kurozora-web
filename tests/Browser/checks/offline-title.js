import { lostConnection } from '../support/check.js'
import { Change, collectChanges, runLibraryCheck, Status } from '../support/library.js'

const titlePage = '/anime/one-piece'

await runLibraryCheck({ height: 1000, hasWorker: true, saves: true, expectedProblems: lostConnection }, async (session) => {
    const { page, site, visit, navigate, setOffline, verify, verifySame } = session
    const { openLibrary, value, waitForServer, waitForOfflineCopy } = session
    const changes = collectChanges(site)
    const sent = () => changes.sent.splice(0).map(({ change, slugs, value }) => [change, slugs.join(), value])

    const buttons = () => page.evaluate(() => {
        const { tracking, favorited, reminded, busy } = window.Alpine.$data(document.querySelector('[x-data^="titleActions"]'))
        return { status: Number(document.querySelector('[data-library-button] select').value), tracking, favorited, reminded, busy }
    })
    const press = (action) => page.evaluate((action) => {
        [...document.querySelectorAll('[x-data^="titleActions"] button')].find((button) => button.getAttribute('x-on:click') === action).click()
    }, action)
    const chooseStatus = (status) => page.evaluate((status) => {
        const select = document.querySelector('[data-library-button] select')
        select.value = status
        select.dispatchEvent(new Event('change', { bubbles: true }))
    }, String(status))
    const chooseInMenu = async (action) => {
        const pin = page.locator('a[data-navigation-link][href$="/anime/one-piece"]').locator('visible=true').first()
        await pin.evaluate((link) => {
            const { left, top } = link.getBoundingClientRect()
            link.dispatchEvent(new MouseEvent('contextmenu', { bubbles: true, cancelable: true, clientX: left + 20, clientY: top + 8 }))
        })
        await page.waitForTimeout(400)
        await page.evaluate((action) => document.querySelector(`[data-sidebar-menu="item"] ${action}`).click(), action)
        await page.waitForTimeout(700)
    }

    await visit(titlePage)
    await page.waitForFunction(() => {
        return window.librarySync?.account && document.querySelector('[data-library-button] select') && navigator.serviceWorker.controller
    }, null, { timeout: 20000 })
    await page.waitForTimeout(2500)
    const first = await buttons()
    await press('favorite()')
    await page.waitForTimeout(1200)
    const flipped = await buttons()
    verify('a title page works online', first.tracking && flipped.favorited !== first.favorited && !flipped.busy, { first, flipped })

    await visit(titlePage, 2500)
    const before = await buttons()
    await chooseInMenu('[data-sidebar-action="hide"]')
    await chooseInMenu('[data-sidebar-action="show"]')
    verifySame('the sidebar menu hides and shows a title', sent(), [[Change.Visibility, 'one-piece', true], [Change.Visibility, 'one-piece', false]])

    await chooseInMenu(`[data-sidebar-status="${Status.OnHold}"]`)
    await page.waitForTimeout(900)
    const moved = await buttons()
    verify('its status reaches the title page', moved.status === Status.OnHold && !moved.busy, moved)

    await visit(titlePage, 2000)
    sent()
    await navigate('/kotodama')
    await page.waitForTimeout(1500)
    await chooseInMenu(`[data-sidebar-status="${Status.OnHold}"]`)
    await chooseInMenu(`[data-sidebar-status="${Status.InProgress}"]`)
    verifySame('it works from other pages', sent(), [[Change.Status, 'one-piece', Status.OnHold], [Change.Status, 'one-piece', Status.InProgress]])

    await visit(titlePage, 1500)
    await waitForOfflineCopy()
    await visit(titlePage, 1200)
    sent()
    await setOffline(true)
    await page.waitForTimeout(300)
    await press('favorite()')
    await press('remind()')
    await chooseStatus(Status.OnHold)
    await page.waitForTimeout(500)
    const offline = await buttons()
    const areChanged = offline.favorited !== before.favorited && offline.reminded !== before.reminded && offline.status === Status.OnHold
    verify('a title page works offline', areChanged && !offline.busy && changes.sent.length === 0, { before, offline })

    await openLibrary('/')
    verifySame(
        'the library has the changes',
        [await value('one-piece', 'status'), await value('one-piece', 'favorite') === 1, await value('one-piece', 'reminder') === 1],
        [Status.OnHold, offline.favorited, offline.reminded],
    )

    const hasSmallTitles = () => page.evaluate(() => document.documentElement.hasAttribute('data-small-titles'))
    await visit(`/profile/settings/display`, 600)
    const hadSmallTitles = await hasSmallTitles()
    await page.evaluate(() => {
        const row = document.querySelector('[data-large-titles]')
        const control = row.matches('input') ? row : row.querySelector('input') ?? row
        control.click()
    })
    await page.waitForTimeout(500)
    verify('a display setting works', await hasSmallTitles() !== hadSmallTitles)
    await openLibrary('/')
    verify('it stays after a reload', await hasSmallTitles() !== hadSmallTitles)

    const areOff = (selector) => page.evaluate((selector) => [...document.querySelectorAll(selector)].map((button) => button.inert), selector)
    await visit(`/profile/settings/theme`, 800)
    const themes = await areOff('[x-data^="themeGetButton"]')
    verify('store themes are off and the default ones on', themes.includes(true) && themes.includes(false), themes)
    await visit(`/profile/settings/icon`, 800)
    const icons = await page.evaluate(() => {
        return [...document.querySelectorAll('[x-data^="appIconButton"]')].map((button) => {
            return [/premium[^,}]*true/.test(button.getAttribute('x-data')), button.inert]
        })
    })
    verify('only paid icons are off', icons.length > 5 && icons.every(([isPaid, isOff]) => isPaid === isOff), icons)

    await openLibrary('/')
    await setOffline(false)
    await waitForServer()
    await page.waitForTimeout(500)
    const changed = sent().map(([change]) => change).sort()
    verifySame('all changes are sent once back online', changed, [Change.Status, Change.Favorite, Change.Reminder])
})
