export default class WordSplitter {
    /**
     * Returns the words of a line.
     *
     * @param {string} text - the line's text
     * @param {string} mode - spaces, words or characters
     * @param {string} language - the language of the text
     *
     * @returns {Object[]}
     */
    static split(text, mode, language) {
        const segments = WordSplitter.#segments(text.trim(), mode, language)
        const words = []
        let prefix = ''
        let isInParentheses = false

        for (const segment of segments) {
            const last = words[words.length - 1]

            if (segment.trim() === '') {
                if (last && prefix === '') {
                    last.trailingSpace = true
                }
            } else if (WordSplitter.#hasLetter(segment)) {
                isInParentheses = isInParentheses || /[(（]/.test(prefix + segment)
                words.push({ beginMs: null, endMs: null, text: prefix + segment, background: isInParentheses, trailingSpace: false })
                prefix = ''
            } else if (/[(（]/.test(segment) || !last || last.trailingSpace) {
                prefix += segment
            } else {
                last.text += segment
            }

            if (/[)）]/.test(segment)) {
                isInParentheses = false
            }
        }

        if (prefix !== '') {
            if (words.length > 0) {
                words[words.length - 1].text += prefix
            } else {
                words.push({ beginMs: null, endMs: null, text: prefix, background: false, trailingSpace: false })
            }
        }

        if (words.length > 0) {
            words[words.length - 1].trailingSpace = false
        }

        return words
    }

    /**
     * Spreads words over a line's time by their length.
     *
     * @param {Object[]} words - the words
     * @param {number|null} beginMs - the line's start
     * @param {number|null} endMs - the line's end
     *
     * @returns {Object[]}
     */
    static distribute(words, beginMs, endMs) {
        if (beginMs === null || endMs === null || endMs <= beginMs || words.length === 0) {
            return words.map((word) => ({ ...word, beginMs: null, endMs: null }))
        }

        const weights = words.map((word) => Math.max(1, [...word.text].length))
        const total = weights.reduce((sum, weight) => sum + weight, 0)
        let elapsed = 0

        return words.map((word, index) => {
            const wordBeginMs = Math.round(beginMs + (endMs - beginMs) * elapsed / total)
            elapsed += weights[index]
            const wordEndMs = index === words.length - 1 ? endMs : Math.round(beginMs + (endMs - beginMs) * elapsed / total)

            return { ...word, beginMs: wordBeginMs, endMs: Math.max(wordEndMs, wordBeginMs + 1) }
        })
    }

    /**
     * Returns the pieces of a text in order, spaces included.
     *
     * @param {string} text - the text
     * @param {string} mode - spaces, words or characters
     * @param {string} language - the language of the text
     *
     * @returns {string[]}
     */
    static #segments(text, mode, language) {
        if (mode === 'spaces' || typeof Intl.Segmenter !== 'function') {
            return text.split(/(\s+)/).filter((segment) => segment !== '')
        }

        const segmenter = new Intl.Segmenter(language || undefined, { granularity: mode === 'characters' ? 'grapheme' : 'word' })

        return [...segmenter.segment(text)].map((segment) => segment.segment)
    }

    /**
     * Whether a piece of text has a letter or number.
     *
     * @param {string} segment - the piece of text
     *
     * @returns {boolean}
     */
    static #hasLetter(segment) {
        return /[\p{L}\p{N}]/u.test(segment)
    }
}
