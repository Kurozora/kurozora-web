import { readFileSync } from 'node:fs'
import { placeholderImage } from '../support/paths.js'
import { lostConnection } from '../support/check.js'
import { openPage, profile, runLibraryCheck } from '../support/library.js'

await runLibraryCheck({ hasWorker: true, expectedProblems: lostConnection }, async (session) => {
    const { page, site, setOffline, verify, verifySame, openLibrary, waitForOfflineCopy } = session
    const image = readFileSync(placeholderImage)
    let failures = 0
    let isBroken = false

    site.artwork = (request, response) => {
        if (isBroken) {
            failures++
            response.writeHead(503, { 'Cache-Control': 'no-store' }).end()
            return
        }

        response.writeHead(200, { 'Content-Type': 'image/webp', 'Cache-Control': 'no-store' }).end(image)
    }

    const images = () => page.evaluate((openPage) => {
        const visible = [...document.querySelectorAll(`${openPage} [data-library-item] img`)].filter((image) => {
            const box = image.getBoundingClientRect()
            return box.width > 0 && box.top < innerHeight
        })
        const isMissing = (image) => image.complete && image.naturalWidth === 0
        return {
            total: visible.length,
            missing: visible.filter(isMissing).length,
            broken: visible.filter((image) => isMissing(image) && image.checkVisibility({ visibilityProperty: true })).length,
        }
    }, openPage)

    await openLibrary(`${profile}/anime`)
    await waitForOfflineCopy()
    await setOffline(true)
    await openLibrary('/')
    await page.waitForTimeout(900)
    const offline = await images()
    verify('images are missing offline', offline.missing > 4 && offline.broken === 0, offline)

    isBroken = true
    await setOffline(false)
    await page.waitForTimeout(700)
    const reconnecting = await images()
    verify('images that fail while reconnecting look missing', failures > 4 && reconnecting.broken === 0, { ...reconnecting, failures })

    isBroken = false
    await page.waitForTimeout(4000)
    const online = await images()
    verifySame('they load once the connection works', { missing: online.missing, broken: online.broken }, { missing: 0, broken: 0 })
})
