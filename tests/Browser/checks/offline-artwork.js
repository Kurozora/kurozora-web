import { readFileSync } from 'node:fs'
import { artworkHost, placeholderImage } from '../support/paths.js'
import { lostConnection } from '../support/check.js'
import { openPage, profile, runLibraryCheck } from '../support/library.js'

await runLibraryCheck({ hasWorker: true, expectedProblems: lostConnection }, async (session) => {
    const { page, context, site, visit, setOffline, verify, verifySame, openLibrary, ready, waitForServer } = session
    const image = readFileSync(placeholderImage)
    const stored = []
    let open = 0
    let most = 0

    site.artwork = (request, response) => {
        const { origin, 'sec-fetch-dest': destination = origin ? 'empty' : '' } = request.headers
        const isStoring = destination === 'empty'

        if (isStoring) {
            stored.push(request.url)
            open++
            most = Math.max(most, open)
        }

        setTimeout(() => {
            open -= Number(isStoring)
            response.writeHead(200, {
                'Content-Type': 'image/webp',
                'Cache-Control': 'no-store',
                Vary: 'Origin',
                ...(origin ? { 'Access-Control-Allow-Origin': origin } : {}),
            }).end(image)
        }, 4)
    }

    // Artwork is only stored for the installed app.
    await context.addInitScript(() => Object.defineProperty(navigator, 'standalone', { get: () => true }))

    const waitForArtwork = () => {
        return page.waitForFunction(() => JSON.parse(localStorage.libraryOffline ?? '{}').artwork, null, { timeout: 60000 })
    }
    const count = () => page.evaluate(async () => (await (await caches.open('library-artwork')).keys()).length)

    await openLibrary(`${profile}/anime`)
    await waitForArtwork()
    const total = await count()
    const expected = await page.evaluate(() => {
        const { copy } = window.testLibrary
        return ['poster', 'banner'].reduce((sum, field) => sum + copy.slugs.filter((title) => copy.value(title, field)).length, 0)
    })
    verify('the artwork of the libraries is stored', total >= expected && stored.length === total, { total, expected, stored: stored.length })
    verify('at most four load at a time', most > 1 && most <= 4, most)
    const sizes = [...new Set(stored.map((url) => url.match(/\d+x\d+(?=bb\.)/)?.[0] ?? 'original'))]
    verify('other sizes are not stored', !sizes.includes('240x360') && !sizes.includes('1280x720'), sizes)

    await setOffline(true)
    await openLibrary('/')
    await page.waitForTimeout(900)
    const shown = await page.evaluate(([openPage, artworkHost]) => {
        return [...document.querySelectorAll(`${openPage} [data-library-item] img`)].filter((image) => {
            const box = image.getBoundingClientRect()
            return box.width > 0 && box.top < innerHeight && (image.currentSrc || image.src).includes(artworkHost)
        }).map((image) => image.complete && image.naturalWidth > 0)
    }, [openPage, artworkHost])
    verify('it shows offline', shown.length > 4 && shown.every(Boolean), shown)

    await setOffline(false)
    await waitForServer()
    await ready()
    await page.evaluate(async (artworkHost) => {
        await (await caches.open('library-artwork')).put(`https://${artworkHost}/1/?v=1`, new Response('old'))
        localStorage.libraryOffline = JSON.stringify({ ...JSON.parse(localStorage.libraryOffline), artwork: '' })
    }, artworkHost)
    const before = stored.length
    await page.reload()
    await ready()
    await waitForArtwork()
    verifySame('old artwork goes and the rest is kept', [await count(), stored.length], [total, before])

    site.isGuest = true
    await visit('/schedule', 1500)
    const left = await page.evaluate(async (profile) => {
        const names = await caches.keys()
        const requests = await Promise.all(names.map(async (name) => (await caches.open(name)).keys()))
        return {
            names: names.filter((name) => ['library-artwork', 'library-offline'].includes(name)),
            pages: requests.flat().map(({ url }) => url).filter((url) => url.includes(profile)),
        }
    }, profile)
    verifySame('signing out removes everything', left, { names: [], pages: [] })
})
