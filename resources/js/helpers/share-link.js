export default class ShareLink {
    /**
     * Runs an action while its button shows progress and the result.
     *
     * @param {HTMLElement} button
     * @param {Function} action
     */
    static async perform(button, action) {
        if (button.getAttribute('aria-busy') === 'true') {
            return
        }

        let result = null
        button.setAttribute('aria-busy', 'true')

        try {
            await action()
            result = 'done'
        } catch (error) {
            if (error.name !== 'AbortError') {
                console.error(error)
                result = 'failed'
            }
        } finally {
            button.removeAttribute('aria-busy')
        }

        const mark = button.querySelector(`[data-share-result="${result}"]`)

        if (mark) {
            mark.hidden = false
            setTimeout(() => {
                mark.hidden = true
            }, 1500)
        }
    }

    /**
     * Saves the given file.
     *
     * @param {File} file
     */
    static save(file) {
        const url = URL.createObjectURL(file)
        const link = document.createElement('a')
        link.href = url
        link.download = file.name
        link.click()
        setTimeout(() => URL.revokeObjectURL(url), 1000)
    }
}
