import { lostConnection, runCheck } from '../support/check.js'

const episodeButton = '[x-data^="episodeWatchButton"]'
const seasonButton = '[x-data^="seasonWatchButton"]'

await runCheck({ expectedProblems: lostConnection }, async ({ page, visit, navigate, verify, verifySame, capture }) => {
    const fire = (name, detail) => page.evaluate(([name, detail]) => window.dispatchEvent(new CustomEvent(name, { detail })), [name, detail])
    const isOpen = (id) => page.evaluate((id) => {
        const dialog = document.getElementById(id)
        return dialog !== null && getComputedStyle(dialog).display !== 'none'
    }, id)
    const asked = () => page.evaluate(() => {
        return window.dispatched.splice(0).map(([name, values]) => [name, values.watched ?? null, values.knownCount ?? null])
    })
    const press = async (dialog, action) => {
        await page.locator(`#${dialog} button[x-on\\:click="${action}"]`).locator('visible=true').first().click()
        await page.waitForTimeout(400)
    }

    await visit('/anime/one-piece/seasons')
    const episodes = await page.evaluate(() => {
        return [...document.querySelectorAll('a[href*="/episodes"]')]
            .map((link) => link.pathname)
            .find((path) => /seasons\/[^/]+\/episodes$/.test(path))
    })
    await navigate(episodes)
    await page.waitForSelector(episodeButton, { state: 'attached', timeout: 25000 })
    await page.waitForTimeout(700)
    await page.evaluate(() => {
        window.dispatched = []
        window.Livewire.dispatch = (...event) => window.dispatched.push(event)
    })

    const id = await page.evaluate((button) => JSON.parse(document.querySelector(button).dataset.episode).id, episodeButton)
    const setViewings = (count) => fire('episode-watched', { id, watched: count > 0, count, firstWatchedNumber: 1, firstUnwatchedNumber: 2 })
    const tapEpisode = async () => {
        await page.evaluate((button) => window.Alpine.$data(document.querySelector(button)).tap(), episodeButton)
        await page.waitForTimeout(250)
    }

    await setViewings(0)
    await tapEpisode()
    verifySame('an unwatched episode is marked as watched', await asked(), [['episode-watch', true, null]])

    await setViewings(1)
    await tapEpisode()
    verifySame('one viewing goes without a question', [await asked(), await isOpen('episode-viewing-unwatch')], [[['episode-watch', false, null]], false])

    await setViewings(3)
    await fire('episode-unwatch-confirm', { id })
    await page.waitForTimeout(350)
    const question = await page.evaluate(() => document.getElementById('episode-viewing-unwatch').innerText)
    verify('several viewings ask first', await isOpen('episode-viewing-unwatch') && question.includes('3'), question)
    await press('episode-viewing-unwatch', 'confirmUnwatch()')
    verifySame('the answer names the viewings', [await asked(), await isOpen('episode-viewing-unwatch')], [[['episode-watch', false, 3]], false])

    const setSeason = async (isWatched) => {
        await page.evaluate(([button, isWatched]) => {
            Object.assign(window.Alpine.$data(document.querySelector(button)), { watched: isWatched, busy: false })
        }, [seasonButton, isWatched])
        await page.waitForTimeout(150)
    }
    const tapSeason = async () => {
        await page.click(`${seasonButton} button`)
        await page.waitForTimeout(400)
    }
    const places = () => page.evaluate((button) => {
        return [...document.querySelectorAll(`${button}, [data-episode-lockup]`)].slice(0, 8).map((element) => {
            const box = element.getBoundingClientRect()
            return [box.x, box.y, box.width, box.height].map(Math.round)
        })
    }, seasonButton)

    await setSeason(false)
    await tapSeason()
    verifySame('a season is marked as watched without a question', [await asked(), await isOpen('season-unwatch')], [[['season-watch', true, null]], false])

    await setSeason(true)
    const before = await places()
    await tapSeason()
    verifySame('unwatching a season asks first', [await asked(), await isOpen('season-unwatch')], [[], true])
    verifySame('the question moves nothing', await places(), before)
    await capture('season')

    await press('season-unwatch', 'close()')
    verifySame('Cancel changes nothing', [await asked(), await isOpen('season-unwatch')], [[], false])

    await tapSeason()
    await press('season-unwatch', 'confirm()')
    verifySame('confirming unwatches the season', await asked(), [['season-watch', false, null]])
})
