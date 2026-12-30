export default class BoardCredit {
    /**
     * Names the author and the website on a board that is about to be shared.
     *
     * @param {HTMLElement} board
     * @param {string} background
     */
    static show(board, background = getComputedStyle(board).backgroundColor) {
        const site = board.querySelector('[data-board-site]')

        if (!site.classList.contains('hidden')) {
            return
        }

        const credit = board.querySelector('[data-board-credit]')
        credit.textContent = [credit.textContent, credit.dataset.boardCredit].filter(Boolean).join(' · ')
        site.classList.remove('hidden')
        board.style.setProperty('--card-base', background)
    }
}
