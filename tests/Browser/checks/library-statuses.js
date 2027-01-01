import { isSamePlace, profile, runLibraryCheck, Status } from '../support/library.js'

const library = `${profile}/anime`

for (const layout of ['details', 'table']) {
    await runLibraryCheck({ name: layout }, async ({ page, navigate, verify, openLibrary, ready, place, show, scroll, click, requestsDuring }) => {
        await openLibrary()

        if (layout === 'table') {
            for (const status of [Status.Completed, Status.Planning, Status.Dropped]) {
                await show(status)
                await click('[data-library-layout="3"]')
            }
            await show(Status.Completed)
        }

        const requests = await requestsDuring(async () => {
            await scroll(2400)
            const completed = await place()

            let slide = await show(Status.Planning)
            let now = await place()
            verify('a new status starts below the header', now.scrolled === now.start && slide.jump <= 1, { now, slide })
            verify('nothing around the list moves', slide.positions === 1 && slide.widths === 1, slide)
            verify('the list slides', slide.compared > 0, slide)

            await scroll(700)
            const planning = await place()
            slide = await show(Status.Completed)
            now = await place()
            verify('a status opens where it was left', isSamePlace(completed, now) && slide.jump <= 1 && slide.compared > 0, { completed, now, slide })

            slide = await show(Status.Planning)
            now = await place()
            verify('the other status does too', isSamePlace(planning, now) && slide.jump <= 1, { planning, now, slide })

            await show(Status.Dropped)
            await show(Status.Completed)
            now = await place()
            verify('passing a status in between keeps the place', isSamePlace(completed, now), { completed, now })

            await scroll(40)
            await show(Status.Planning)
            now = await place()
            verify('a status opens deep from the top', isSamePlace(planning, now), { planning, now })

            slide = await show(Status.Completed)
            now = await place()
            verify('a status left at the top opens at the top', now.scrolled === now.start && slide.jump <= 1, { now, slide })

            await scroll(0)
            await show(Status.Dropped)
            now = await place()
            verify('the top of the page stays the top', now.scrolled === 0, now)

            await show(Status.Ignored)
            const empty = await page.evaluate(() => {
                const { list } = window.testLibrary
                const message = list.element.querySelector('[data-library-blank]')
                const edit = getComputedStyle(document.querySelector('[data-library-edit]')).display
                return { isEmpty: list.isEmpty, text: message.innerText, height: message.offsetHeight, edit }
            })
            verify('an empty status says so', empty.isEmpty && empty.text.length > 5 && empty.height > 100 && empty.edit === 'none', empty)

            await show(Status.Completed)
            await scroll(2400)
        })
        verify('switching needs no requests', requests.length === 0, requests)

        const left = await place()
        verify('every title is drawn once', left.rows === left.distinct, left)

        await navigate('/explore')
        await navigate(library)
        await ready()
        let now = await place()
        verify('the library opens where it was left', isSamePlace(left, now) && now.status === Status.Completed, { left, now })

        await show(Status.Planning)
        now = await place()
        verify('the other status keeps its place too', now.scrolled > now.start, now)

        await show(Status.Completed)
        await navigate('/explore')
        await page.goBack()
        await ready()
        await page.waitForTimeout(1200)
        now = await place()
        verify('going back returns to the place', isSamePlace(left, now) && now.status === Status.Completed, { left, now })

        await show(Status.Planning)
        await show(Status.Completed)
        now = await place()
        verify('switching still works afterwards', isSamePlace(left, now), { left, now })

        await page.setViewportSize({ width: 700, height: 900 })
        await page.waitForTimeout(300)
        await show(Status.Planning)
        now = await place()
        verify('a narrower window keeps the place', now.scrolled > now.start && now.rows === now.distinct, now)
    })
}
