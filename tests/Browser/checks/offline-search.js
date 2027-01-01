import { lostConnection } from '../support/check.js'
import { Change, collectChanges, profile, runLibraryCheck, Status } from '../support/library.js'

const library = `${profile}/anime?status=completed`
const field = 'form[data-search-bar] input[name="q"]'

await runLibraryCheck({ hasWorker: true, expectedProblems: lostConnection }, async (session) => {
    const { page, site, setOffline, verify, verifySame } = session
    const { openLibrary, ready, show, rows, titles, value, queue, waitForServer, waitForOfflineCopy } = session
    const changes = collectChanges(site)

    const names = (titles) => page.evaluate((titles) => titles.map((title) => window.testLibrary.copy.value(title, 'title')), titles)
    const type = async (text) => {
        await page.fill(field, text)
        await page.waitForTimeout(750)
        return titles(Status.Completed)
    }
    const choose = async (name, choice) => {
        await page.evaluate(([name, choice]) => {
            document.querySelector(`[data-search-order] [data-search-choice="${name}"][value="${choice}"]`).click()
        }, [name, choice])
        await page.waitForTimeout(400)
    }
    const resetOrder = async () => {
        await page.evaluate(() => document.querySelector('[data-search-reset="order"]').click())
        await page.waitForTimeout(400)
    }
    const menu = () => page.evaluate(() => {
        const menu = document.querySelector('[data-search-order]')
        return {
            icon: menu.querySelector('[data-search-order-trigger] use').getAttribute('href').split('#')[1],
            canReset: !menu.querySelector('[data-search-ordering]').hidden,
            chosen: [...menu.querySelectorAll('[data-search-choice][aria-checked="true"]')].map((choice) => `${choice.dataset.searchChoice}=${choice.value}`),
            subtitles: [...menu.querySelectorAll('[data-submenu-trigger] [data-menu-subtitle]')].map((subtitle) => subtitle.textContent.trim()).filter(Boolean),
        }
    })

    await openLibrary()
    const plainMenu = await menu()
    await choose('order[title]', 'asc')
    await page.waitForTimeout(1500)
    await ready()
    const serverMenu = await menu()
    const serverOrder = await titles(Status.Completed)
    await resetOrder()
    await page.waitForTimeout(1500)
    await ready()
    await waitForOfflineCopy()

    const all = await titles(Status.Completed)
    const word = (await names(all)).flatMap((name) => name.split(/[^\p{L}]+/u)).find((word) => word.length >= 7)
    const typo = word.slice(0, 3) + word[4] + word[3] + word.slice(5)
    const hasWord = async (titles) => (await names(titles)).some((name) => name.includes(word))
    await setOffline(true)
    await page.waitForTimeout(200)

    for (const kind of ['open page', 'stored page']) {
        if (kind === 'stored page') {
            await openLibrary(library)
        }

        const found = await type(word)
        const isNarrowed = found.length > 0 && found.length < all.length && (await rows())[0] === found[0]
        verify(`${kind}: a word finds its titles`, isNarrowed && await hasWord(found) && decodeURIComponent(page.url()).includes(`q=${word}`), { word, found })
        verify(`${kind}: a typing mistake is fine`, await hasWord(await type(typo)), typo)

        await type('zzzzqqqq')
        verify(`${kind}: nothing found says so`, await page.evaluate(() => window.testLibrary.list.element.hasAttribute('data-is-empty')))
        verifySame(`${kind}: clearing brings all back`, await type(''), all)

        await choose('order[title]', 'asc')
        verifySame(`${kind}: sorting matches the server`, [await titles(Status.Completed), await menu()], [serverOrder, serverMenu])
        await resetOrder()
        verifySame(`${kind}: resetting the order works`, [await titles(Status.Completed), await menu()], [all, plainMenu])

        await choose('letter', 's')
        const withLetter = await names(await rows())
        verify(`${kind}: a letter narrows the list`, withLetter.length > 0 && withLetter.every((name) => /^s/i.test(name)), withLetter)
        await choose('letter', '')
    }

    const found = await type(word)
    await openLibrary(`${profile}/anime${new URL(page.url()).search}`)
    verifySame('a search stays after a reload', [await titles(Status.Completed), await page.inputValue(field)], [found, word])
    await show(Status.Planning)
    verify('it stays in the next status', decodeURIComponent(page.url()).includes(`q=${word}`), page.url())
    await openLibrary(library)

    const [moved, removed, favorite] = all
    const isFavorite = await value(favorite, 'favorite') === 1
    await page.evaluate(([moved, removed, favorite, isOn, status]) => {
        const { library } = window.testLibrary
        library.moveTitles([moved], status)
        library.removeTitles([removed])
        library.setState('favorite', [favorite], isOn)
    }, [moved, removed, favorite, !isFavorite, Status.OnHold])
    await page.waitForTimeout(700)
    const values = async () => [await value(moved, 'status'), await value(removed, 'status') ?? null, await value(favorite, 'favorite')]
    const expected = [Status.OnHold, null, Number(!isFavorite)]
    verifySame('changes show offline', [await values(), changes.sent], [expected, []])

    await openLibrary(library)
    verifySame('they stay after a reload', await values(), expected)

    const waiting = await queue()
    await page.evaluate(() => window.testQueue.clear())
    await openLibrary(library)
    verifySame('they stay once the worker sent them', [waiting.length, await values()], [3, expected])
    await page.evaluate((waiting) => window.testQueue.restore(waiting), waiting)

    await setOffline(false)
    await waitForServer()
    await page.waitForTimeout(500)
    verifySame('they are sent once back online', changes.sent.map(({ change, slugs }) => [change, slugs[0]]), [
        [Change.Status, moved], [Change.Removal, removed], [Change.Favorite, favorite],
    ])
})
