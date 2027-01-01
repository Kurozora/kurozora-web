import { runCheck } from '../support/check.js'

const composer = '[data-composer="inline"]'
const field = '[data-watch-input]'

/** Keeps the favorites and effects in memory. */
function keepPreferences(site) {
    const kept = new Map()

    site.intercept = async (request, response, body, url) => {
        if (url.pathname === '/feed/views') {
            response.writeHead(204).end()
            return true
        }

        if (url.pathname !== '/feed/glyphs/preferences') {
            return false
        }

        if (request.method === 'POST') {
            const { token, ...change } = JSON.parse(body)
            kept.set(token, { ...kept.get(token), ...change })
        }

        const entries = [...kept]
        response.writeHead(200, { 'Content-Type': 'application/json' }).end(JSON.stringify({
            favorites: entries.filter(([, { isFavorite }]) => isFavorite).map(([token]) => token),
            effects: entries.filter(([, { effect }]) => effect && effect !== 'original').map(([token, { effect }]) => ({ token, effect })),
        }))

        return true
    }

    return kept
}

const composing = runCheck({ name: 'composer', widths: [1440, 390] }, async ({ page, site, visit, verify, verifySame, capture }) => {
    const kept = keepPreferences(site)
    const state = (expression) => page.locator(composer).evaluate((root, expression) => new Function('data', `return ${expression}`)(window.Alpine.$data(root)), expression)
    const suggestions = page.locator(`${composer} [data-composer-mentions] button`)
    const type = async (text) => {
        await page.keyboard.type(text, { delay: 30 })
        await page.waitForTimeout(500)
    }

    await visit('/feed', 1000)
    const longFilters = await page.locator('filter[id^="sticker-"]').evaluateAll((filters) => filters
        .filter((filter) => filter.children.length > 64)
        .map((filter) => `${filter.id} ${filter.children.length}`))
    verifySame('Firefox draws every sticker effect', longFilters, [])
    await state('data.openSheet()')
    await page.waitForTimeout(400)

    await type(':sm')
    verify('two letters suggest emoji', await suggestions.count() > 3)
    await capture('suggestions')
    await page.keyboard.press('Enter')
    verify('Enter picks the first one', !(await state('data.content')).includes(':'), await state('data.content'))

    await type(':apple:')
    verify('a finished name becomes its emoji', (await state('data.content')).endsWith('🍎'), await state('data.content'))

    await type(' at 12:30 https://kurozora.app')
    verify('times and links suggest nothing', !(await state('data.mentionDropdownOpen')))

    const places = () => page.locator(`${composer} [data-sticker-preview] button`).evaluateAll((buttons) => buttons
        .filter((button) => button.offsetParent !== null)
        .map((button) => {
            const { x, y, width, height } = button.getBoundingClientRect()
            return [x, y, width, height].map(Math.round).join(' ')
        }))
    await state('data.openPicker("stickers", data.root.querySelector("[data-composer-stickers]"))')
    await page.waitForTimeout(500)
    await state('data.previewSticker(data.stickers[0])')
    await page.waitForTimeout(500)
    const before = await places()
    await state('data.setStickerEffect("puffy")')
    await state('data.toggleFavoriteGlyph(data.stickers[0].token)')
    await page.waitForTimeout(400)
    await capture('sticker')
    verifySame('effects and favorites move nothing', await places(), before)
    verifySame('both are saved', [...kept.values()], [{ effect: 'puffy', isFavorite: true }])

    await state('data.addSticker(data.stickers[0])')
    await page.waitForTimeout(300)
    verify('a puffy sticker is attached', /\n:[\w-]+\+puffy\+large:$/.test(await state('data.payload(data.activePost()).content')), await state('data.payload(data.activePost()).content'))

    const attached = page.locator(`${composer} [role="group"]:has(> [data-sticker-large])`)
    await attached.getByRole('button').click()
    await page.waitForTimeout(300)
    verify('the x takes the sticker off', await attached.count() === 0)

    await state('data.openPicker("stickers", data.root.querySelector("[data-composer-stickers]"))')
    await page.waitForTimeout(500)
    await page.locator(`${composer} [data-glyph-picker] button:has([data-sticker-large]):visible`).first().click()
    await page.waitForTimeout(300)
    verify('a tapped sticker shows in the post', await attached.isVisible())
})

const commenting = runCheck({ name: 'comments', widths: [1440, 390] }, async ({ page, site, visit, verify, capture }) => {
    keepPreferences(site)
    const suggestions = page.locator('[data-glyph-suggestions] button')
    const input = page.locator(field)
    const type = async (text) => {
        await page.keyboard.type(text, { delay: 30 })
        await page.waitForTimeout(500)
    }

    await visit('/episodes/1', 1000)
    await input.focus()
    await type('Hi :sm')
    verify('two letters suggest emoji', await suggestions.count() > 3)
    await capture('suggestions')
    await page.keyboard.press('Enter')
    await page.waitForTimeout(200)
    verify('Enter picks without sending', /^Hi [^:]+$/.test(await input.innerText()), await input.innerText())
    verify('the suggestions close', await suggestions.count() === 0)

    await type(':apple:')
    verify('a finished name becomes its emoji', (await input.innerText()).includes('🍎'), await input.innerText())

    await type(' :angr')
    await page.locator('[data-glyph-suggestions] button', { hasText: 'kurochan-angry' }).dispatchEvent('mousedown')
    await page.waitForTimeout(200)
    verify('a sticker goes in the text', await input.locator('img[data-emoji-token="kurochan-angry"]').count() === 1, await input.innerHTML())
})

await Promise.all([composing, commenting])
