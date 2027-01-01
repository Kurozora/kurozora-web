import Glyphs from './glyphs'

export default class Markdown {
    /**
     * Whether the text is parsed for viewing.
     *
     * @type {boolean}
     */
    #isForView = false

    constructor() {
    }

    /**
     * Parses a Markdown string into an array of tokens.
     *
     * @param text {string} The Markdown string.
     * @param chartLimit {number} The character limit for rendering.
     * @param charCountCallback {function(count: number)} A callback function to receive the character count.
     * @param forView {boolean} If true, the output is formatted for view.
     * @param candidateMentions {Object} Resolved candidate mentions keyed by lowercase slug.
     * @param glyphs {Object} Inline images keyed by shortcode name, each a {url, alt, staticUrl} entry.
     * @param hashtagIcons {Object} Icon URLs keyed by lowercase hashtag name.
     * @param covered {boolean} Whether the text for view is covered.
     *
     * @returns {Object<type:string, content:string>}
     */
    parse(text, chartLimit, charCountCallback = null, forView = false, candidateMentions = {}, glyphs = {}, hashtagIcons = {}, covered = false) {
        this.#isForView = forView

        if (forView) {
            return this.#formatView(this.#parseBlocks(text), candidateMentions, glyphs, hashtagIcons, covered)
        }

        const html = this.#formatEdit(this.#parse(text), chartLimit, charCountCallback, glyphs)

        if (text.trim() === '') {
            charCountCallback(0)
        }

        return html
    }

    /**
     * Parses a Markdown string into inline tokens, lists, tables and code blocks.
     *
     * @param text {string} The Markdown string.
     *
     * @returns {Object[]} The parsed tokens.
     */
    #parseBlocks(text) {
        const lines = text.replace(/\r\n?/g, '\n').split('\n')
        const tokens = []
        let paragraph = []
        let index = 0

        const flush = () => {
            tokens.push(...this.#parse(paragraph.join('\n')))
            paragraph = []
        }

        while (index < lines.length) {
            const block = this.#codeBlockAt(lines, index) ?? this.#tableAt(lines, index) ?? this.#listAt(lines, index)

            if (block === null) {
                paragraph.push(lines[index++])
                continue
            }

            while (paragraph.at(-1)?.trim() === '') {
                paragraph.pop()
            }

            flush()
            tokens.push(block.token)
            index = block.end

            while (index < lines.length && lines[index].trim() === '') {
                index++
            }
        }

        flush()

        return tokens
    }

    /**
     * Returns the fenced code block starting at the given line.
     *
     * @param lines {string[]} The lines of the text.
     * @param start {number} The index of the first line.
     *
     * @returns {{token: Object, end: number}|null}
     */
    #codeBlockAt(lines, start) {
        if (!/^```[\w+#-]*\s*$/.test(lines[start])) {
            return null
        }

        const end = lines.findIndex((line, index) => index > start && /^```\s*$/.test(line))

        return end === -1
            ? null
            : { token: { type: 'codeBlock', content: lines.slice(start + 1, end).join('\n') }, end: end + 1 }
    }

    /**
     * Returns the table starting at the given line.
     *
     * @param lines {string[]} The lines of the text.
     * @param start {number} The index of the first line.
     *
     * @returns {{token: Object, end: number}|null}
     */
    #tableAt(lines, start) {
        const separator = lines[start + 1] ?? ''

        if (!lines[start].includes('|') || !separator.includes('|') || !/^\s*\|?\s*:?-+:?\s*(\|\s*:?-+:?\s*)*\|?\s*$/.test(separator)) {
            return null
        }

        const cellsOf = (line) => line.trim().replace(/^\|/, '').replace(/(?<!\\)\|$/, '').split(/(?<!\\)\|/).map(cell => cell.trim())
        const header = cellsOf(lines[start])
        const alignments = cellsOf(separator).map(cell => {
            if (cell.endsWith(':')) {
                return cell.startsWith(':') ? 'center' : 'right'
            }

            return 'left'
        })

        if (header.length !== alignments.length) {
            return null
        }

        const rows = []
        let end = start + 2

        while (end < lines.length && lines[end].includes('|')) {
            const cells = cellsOf(lines[end++])
            rows.push(header.map((_, column) => this.#parse(cells[column] ?? '')))
        }

        return { token: { type: 'table', header: header.map(cell => this.#parse(cell)), alignments, rows }, end }
    }

    /**
     * Returns the list starting at the given line.
     *
     * @param lines {string[]} The lines of the text.
     * @param start {number} The index of the first line.
     *
     * @returns {{token: Object, end: number}|null}
     */
    #listAt(lines, start) {
        const itemOf = (line) => line?.match(/^ {0,3}(?:([-*•])|(\d{1,9})\.) +(\S.*)$/)
        const first = itemOf(lines[start])

        if (!first) {
            return null
        }

        const items = []
        let end = start

        for (let item = first; item && item[1] === first[1]; item = itemOf(lines[++end])) {
            const task = item[3].match(/^\[([ xX])\] +(.*)$/)

            items.push({
                checked: task ? task[1] !== ' ' : null,
                content: this.#parse(task ? task[2] : item[3]),
            })
        }

        return { token: { type: 'list', marker: first[1] ?? null, start: Number(first[2] ?? 1), items }, end }
    }

    /**
     * Escapes HTML special characters in a string.
     *
     * @param text {string} The text to escape.
     *
     * @returns {string} The escaped text.
     */
    #escapeHTML(text) {
        return text.replace(/"/g, "&quot;")
            .replace(/'/g, "&#39;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
    }

    /**
     * Parses a Markdown string into an array of tokens using a CommonMark subset.
     *
     * @param {string} input
     * @param {boolean} [asPlainText=false] If true, the input is treated as plain text without Markdown parsing.
     *
     * @returns {Array<{type: string, content: any}>} An array of tokens representing the parsed Markdown.
     */
    #parse(input, asPlainText = false) {
        const tokens = []
        let pos = 0

        const self = this // preserve context for matchPair

        function matchPair(str, start, open, close, type, parseInner) {
            if (str.startsWith(open, start)) {
                let end = str.indexOf(close, start + open.length)
                if (
                    end !== -1 &&
                    end > start + open.length &&
                    !str.slice(start + open.length, end).includes('\n')
                ) {
                    const parsed = parseInner(str.slice(start + open.length, end))
                    return {
                        token: self.#makeToken(type, {
                            prefix: open,
                            content: parsed
                        }),
                        len: end + close.length - start
                    }
                }
            }
            return null
        }

        while (pos < input.length) {
            if (input[pos] === '\\' && pos + 1 < input.length && !asPlainText) {
                const content = input[pos + 1]
                tokens.push(this.#makeToken('text', {content, isEscaped: true}))
                pos += 2
                continue
            }

            if (input[pos] === '`' && !asPlainText) {
                const end = input.indexOf('`', pos + 1)
                if (end !== -1 && !input.slice(pos + 1, end).includes('\n')) {
                    const content = this.#parse(input.slice(pos + 1, end), true)
                    tokens.push(this.#makeToken('code', {content}))
                    pos = end + 1
                    continue
                }
            }

            const pairTypes = [
                ['**', '**', 'bold'],
                ['*', '*', 'italic'],
                ['_', '_', 'italic'],
                ['__', '__', 'underline'],
                ['~~', '~~', 'strikethrough'],
                ['==', '==', 'highlight'],
                ['||', '||', 'spoiler'],
                ['^', '^', 'superscript'],
                ['~', '~', 'subscript']
            ]

            let matched = false
            for (const [open, close, type] of pairTypes) {
                const result = matchPair(input, pos, open, close, type, this.#parse.bind(this))
                if (result && !asPlainText) {
                    tokens.push(result.token)
                    pos += result.len
                    matched = true
                    break
                }
            }
            if (matched) continue

            if (input[pos] === ':' && input.indexOf(':', pos + 1) !== -1 && !asPlainText) {
                const end = input.indexOf(':', pos + 1)
                const name = input.slice(pos + 1, end)
                if (/^[\w+\-]+$/.test(name)) {
                    tokens.push(this.#makeToken('emoji', {name}))
                    pos = end + 1
                    continue
                }
            }

            const candidateMentionPairs = [
                ['[[', ']]'],
                ['『', '』'],
                ['《', '》']
            ]

            if (!asPlainText) {
                let candidateMatched = false

                for (const [open, close] of candidateMentionPairs) {
                    if (input.startsWith(open, pos)) {
                        const [content] = input.slice(pos + open.length).match(/^(?!\s)[^\[\]『』《》\n]{0,100}/) ?? [null]
                        const rest = input.slice(pos + open.length + (content?.length ?? 0))
                        const isClosed = content && rest.startsWith(close)
                        // An open bracket counts while its title is still being typed at the end of a line
                        const isTyping = content !== null && !this.#isForView && /^\]?(?:\n|$)/.test(rest)

                        if (isClosed || isTyping) {
                            const suffix = isClosed ? close : rest.startsWith(']') ? ']' : ''
                            tokens.push(this.#makeToken('candidateMention', {prefix: open, content, suffix}))
                            pos += open.length + content.length + suffix.length
                            candidateMatched = true
                            break
                        }
                    }
                }

                if (candidateMatched) continue
            }

            if (input[pos] === '[' && !asPlainText) {
                const endBracket = input.indexOf(']', pos)
                const startParen = input.indexOf('(', endBracket)
                const endParen = input.indexOf(')', startParen)
                if (
                    endBracket !== -1 &&
                    startParen === endBracket + 1 &&
                    endParen !== -1 &&
                    !input.slice(pos + 1, endBracket).includes('\n') &&
                    !input.slice(startParen + 1, endParen).includes('\n')
                ) {
                    const text = this.#parse(input.slice(pos + 1, endBracket))
                    const href = this.#parse(input.slice(startParen + 1, endParen))
                    tokens.push(this.#makeToken('link', {
                        prefix: '[]()',
                        content: text,
                        href
                    }))
                    pos = endParen + 1
                    continue
                }
            }

            if ((input.startsWith('http://', pos) || input.startsWith('https://', pos)) && !asPlainText) {
                const match = input.slice(pos).match(/^(https?:\/\/[^\s`<>\[\]()]*[^\s`<>\[\]().,!?;:'"*~|])/)
                if (match) {
                    const url = match[1]
                    const prefix = url.startsWith('https://') ? 'https://' : 'http://'
                    const content = this.#parse(url.slice(prefix.length), true)
                    tokens.push(this.#makeToken('url', {prefix, content}))
                    pos += url.length
                    continue
                }
            }

            if (input[pos] === '@' && !asPlainText) {
                const match = input.slice(pos).match(/^@([\w_]+)/)
                if (match) {
                    const content = this.#parse(match[1], true)
                    tokens.push(this.#makeToken('mention', {prefix: '@', content}))
                    pos += match[0].length
                    continue
                }
            }

            if (input[pos] === '#' && !asPlainText) {
                const match = input.slice(pos).match(/^#([\w-]+)/)
                if (match) {
                    const content = this.#parse(match[1], true)
                    tokens.push(this.#makeToken('hashtag', {prefix: '#', content}))
                    pos += match[0].length
                    continue
                }
            }

            // Default: consume as plain text
            let next = pos + 1

            while (
                next < input.length &&
                input[next] !== '\\' &&
                input[next] !== '`' &&
                input[next] !== '*' &&
                input[next] !== '_' &&
                input[next] !== '~' &&
                input[next] !== '^' &&
                input[next] !== '|' &&
                input[next] !== '=' &&
                input[next] !== '[' &&
                input[next] !== '『' &&
                input[next] !== '《' &&
                input[next] !== ':' &&
                input[next] !== '@' &&
                input[next] !== '#' &&
                !(input.startsWith('http://', next) || input.startsWith('https://', next))
                ) {
                next++
            }

            const content = input.slice(pos, next)
            tokens.push(this.#makeToken('text', {content}))
            pos = next
        }

        return tokens
    }

    /**
     * Creates a token.
     *
     * @param type {string} The type of the token.
     * @param fields {Object} The other fields of the token.
     *
     * @returns {Object} The token.
     */
    #makeToken(type, fields) {
        return {type, ...fields}
    }

    /**
     * Formats a Markdown AST into HTML, applying character limits.
     *
     * @param ast {Object<type: string, content: string>[]} The AST of the Markdown.
     * @param charLimit {number} The character limit for rendering.
     * @param charCountCallback {function(count: number)} A callback function to receive the character count.
     * @param glyphs {Object} Inline images keyed by shortcode name, each a {url, alt, staticUrl} entry.
     *
     * @returns {string} The formatted HTML string.
     */
    #formatEdit(ast, charLimit, charCountCallback, glyphs = {}) {
        const escapeHTML = this.#escapeHTML
        let count = 0
        charCountCallback(count)

        const renderToken = (token) => {
            return [...token.content].map(ch => {
                let render = this.#renderOverCharacterLimit(count, charLimit, escapeHTML(ch))
                    .replace(/\r\n|\r|\n/g, '<br>')
                charCountCallback(++count)
                return render
            }).join('')
        }

        const renderMarker = (marker) => `<span class="opacity-50">${renderToken({content: marker})}</span>`

        const renderAst = (ast) => {
            let output = []
            const renderPair = (token, open, close, marker = token.prefix) => renderMarker(marker) + open + renderAst(token.content) + close + renderMarker(marker)

            for (const token of ast) {
                switch (token.type) {
                    case 'text':
                        output.push((token.isEscaped ? renderMarker('\\') : '') + renderToken(token))
                        break
                    case 'bold':
                        output.push(renderPair(token, '<b>', '</b>'))
                        break
                    case 'italic':
                        output.push(renderPair(token, '<i>', '</i>'))
                        break
                    case 'underline':
                        output.push(renderPair(token, '<u>', '</u>'))
                        break
                    case 'strikethrough':
                        output.push(renderPair(token, '<s>', '</s>'))
                        break
                    case 'highlight':
                        output.push(renderPair(token, '<span class="bg-secondary">', '</span>'))
                        break
                    case 'superscript':
                        output.push(renderPair(token, '<sup>', '</sup>'))
                        break
                    case 'subscript':
                        output.push(renderPair(token, '<sub>', '</sub>'))
                        break
                    case 'spoiler':
                        output.push(renderPair(token, '<span class="spoiled">', '</span>'))
                        break
                    case 'code':
                        output.push(renderPair(token, '<code class="bg-secondary">', '</code>', '`'))
                        break
                    case 'emoji':
                        output.push(this.#renderOverCharacterLimit(count, charLimit, this.#renderEmoji(token.name, glyphs)))
                        count += token.name.length + 2
                        charCountCallback(count)
                        break
                    case 'mention':
                    case 'hashtag':
                    case 'url':
                        output.push(this.#wrapWithTint(renderToken({content: token.prefix}) + renderAst(token.content)))
                        break
                    case 'candidateMention':
                        output.push(this.#wrapWithTint(renderToken({content: token.prefix + token.content + token.suffix})))
                        break
                    case 'link':
                        output.push(`<span>${renderMarker('[')}${renderAst(token.content)}${renderMarker('](')}${renderAst(token.href)}${renderMarker(')')}</span>`)
                        break
                    default:
                        break
                }
            }
            return output.join('')
        }

        return renderAst(ast)
    }

    /**
     * Formats a Markdown AST into HTML for viewing.
     *
     * @param ast {Object<type: string, content: string>[]} The AST of the Markdown.
     * @param candidateMentions {Object} Resolved candidate mentions keyed by lowercase slug.
     * @param glyphs {Object} Inline images keyed by shortcode name, each a {url, alt, staticUrl} entry.
     * @param hashtagIcons {Object} Icon URLs keyed by lowercase hashtag name.
     * @param covered {boolean} Whether the text is covered.
     *
     * @returns {String} The formatted HTML string.
     */
    #formatView(ast, candidateMentions = {}, glyphs = {}, hashtagIcons = {}, covered = false) {
        const escapeHTML = this.#escapeHTML

        const renderToken = (token, asPlainText) => {
            return asPlainText
                ? escapeHTML(token.content)
                : `<span>${escapeHTML(token.content)}</span>`
        }

        const renderAst = (ast, asPlainText = false) => {
            let output = []
            const render = (token, html) => {
                const subAST = renderAst(token.content)
                return html.replace('%s', subAST)
            };

            for (const token of ast) {
                switch (token.type) {
                    case 'text':
                        output.push(renderToken(token, asPlainText))
                        break
                    case 'bold':
                        output.push(render(token, '<b>%s</b>'))
                        break
                    case 'italic':
                        output.push(render(token, '<i>%s</i>'))
                        break
                    case 'underline':
                        output.push(render(token, '<u>%s</u>'))
                        break
                    case 'strikethrough':
                        output.push(render(token, '<s>%s</s>'))
                        break
                    case 'highlight':
                        output.push(render(token, '<span class="bg-secondary">%s</span>'))
                        break
                    case 'superscript':
                        output.push(render(token, '<sup>%s</sup>'))
                        break
                    case 'subscript':
                        output.push(render(token, '<sub>%s</sub>'))
                        break
                    case 'spoiler':
                        output.push(render(token, `<span class="spoiler pointer-events-auto" x-on:click="$el.classList.replace('spoiler', 'spoiled')">%s</span>`))
                        break
                    case 'code':
                        output.push(`<code class="bg-secondary">${renderAst(token.content)}</code>`)
                        break
                    case 'emoji':
                        output.push(this.#renderEmoji(token.name, glyphs))
                        break
                    case 'mention':
                        const username = renderAst(token.content, true)
                        output.push(`<a href="/profile/${username}" class="text-tint pointer-events-auto" wire:navigate.hover>${'@' + username}</a>`)
                        break
                    case 'hashtag':
                        output.push(this.#renderHashtag(renderAst(token.content, true), hashtagIcons))
                        break
                    case 'url':
                        const url = renderAst(token.content, true)
                        const fullUrl = token.prefix + url

                        output.push(
                            asPlainText
                                ? fullUrl
                                : this.isImageUrl(fullUrl)
                                    ? `<img src="${this.gifDisplayUrl(fullUrl)}" class="mt-2 max-w-full rounded-lg pointer-events-none" alt="" draggable="false" oncontextmenu="return false">`
                                    : `<a href="${fullUrl}" target="_blank" class="text-tint pointer-events-auto">${url}</a>`
                        )
                        break
                    case 'gallery':
                        output.push(this.#renderGallery(token.urls))
                        break
                    case 'candidateMention':
                        output.push(this.#renderCandidateMention(token.prefix, token.content, token.suffix, candidateMentions[token.content.toLowerCase()]))
                        break
                    case 'link':
                        const href = renderAst(token.href, true)

                        output.push(
                            /^(https?:\/\/|mailto:|\/)/i.test(href)
                                ? `<a href="${href}" target="_blank" class="text-tint pointer-events-auto">${renderAst(token.content, true)}</a>`
                                : renderAst(token.content)
                        )
                        break
                    case 'list':
                        output.push(this.#renderList(token, renderAst))
                        break
                    case 'table':
                        output.push(this.#renderTable(token, renderAst))
                        break
                    case 'codeBlock':
                        output.push(`<pre class="mt-2 mb-2 p-3 rounded-lg bg-secondary text-sm overflow-x-auto pointer-events-auto"><code>${escapeHTML(token.content)}</code></pre>`)
                        break
                    default:
                        break
                }
            }
            return output.join('')
        }

        const urlOf = (token) => token.prefix + renderAst(token.content, true)
        const grouped = this.#groupImages(ast, urlOf)

        return covered ? this.#renderCovered(grouped, renderAst, urlOf) : renderAst(grouped)
    }

    /**
     * Renders tokens with a cover over the text.
     *
     * @param ast {Object[]} The tokens with their images combined.
     * @param renderAst {function(Object[]): string} Renders tokens as HTML.
     * @param urlOf {function(Object): string} Returns the full URL of a URL token.
     *
     * @returns {string} The rendered HTML string.
     */
    #renderCovered(ast, renderAst, urlOf) {
        const output = []
        let inlineTokens = []

        const cover = (tag, html) => `<${tag} class="spoiler pointer-events-auto" role="button" tabindex="0" data-text-cover x-on:click="revealText()" x-on:keydown.enter.self="revealText()">${html}</${tag}>`
        const coverInlineTokens = () => {
            const html = renderAst(inlineTokens)
            const isBlank = inlineTokens.every(token => token.type === 'text' && token.content.trim() === '')
            output.push(isBlank ? html : cover('span', html))
            inlineTokens = []
        }

        for (const token of ast) {
            const isImage = token.type === 'url' && this.isImageUrl(urlOf(token))

            if (token.type === 'gallery' || isImage) {
                coverInlineTokens()
                output.push(isImage ? `<div class="relative" style="width: fit-content;" data-post-image>${renderAst([token])}</div>` : renderAst([token]))
            } else if (['list', 'table', 'codeBlock'].includes(token.type)) {
                coverInlineTokens()
                output.push(cover('div', renderAst([token])))
            } else {
                inlineTokens.push(token)
            }
        }
        coverInlineTokens()

        return output.join('')
    }

    /**
     * Combines consecutive image URLs into a single gallery token.
     *
     * @param ast {Object<type: string, content: string>[]} The AST of the Markdown.
     * @param urlOf {function(Object): string} Returns the full URL of a URL token.
     *
     * @returns {Object[]} The AST with image runs combined.
     */
    #groupImages(ast, urlOf) {
        const isImage = (token) => token?.type === 'url' && this.isImageUrl(urlOf(token))
        const isBlank = (token) => token?.type === 'text' && token.content.trim() === ''
        const grouped = []
        let index = 0

        while (index < ast.length) {
            const urls = []
            let end = index
            let next = index

            while (urls.length < 20 && isImage(ast[next])) {
                urls.push(urlOf(ast[next]))
                end = ++next

                while (isBlank(ast[next])) {
                    next++
                }
            }

            if (urls.length > 1 || (urls.length === 1 && this.#imageSize(urls[0]) !== null)) {
                grouped.push({ type: 'gallery', urls })
                index = end
            } else {
                end = Math.max(end, index + 1)
                grouped.push(...ast.slice(index, end))
                index = end
            }
        }

        return grouped
    }

    /**
     * Returns the URL of an image with the image's size in it.
     *
     * @param image {{url: string, width: ?number, height: ?number}} The image.
     *
     * @returns {string} The URL that also tells the size.
     */
    sizedImageUrl({ url, width, height }) {
        return width && height && this.#imageSize(url) === null
            ? `${url}${url.includes('?') ? '&' : '?'}size=${width}x${height}`
            : url
    }

    /**
     * Returns the size in the URL of an image.
     *
     * @param url {string} The image URL.
     *
     * @returns {?{width: number, height: number}} The size of the image.
     */
    #imageSize(url) {
        const [, width, height] = (url.match(/[?&;]size=(\d{1,5})x(\d{1,5})/) ?? []).map(Number)

        return width > 0 && height > 0 ? { width, height } : null
    }

    /**
     * Returns the width of an image that is one unit high.
     *
     * @param url {string} The image URL.
     *
     * @returns {number} The aspect ratio of the image's tile.
     */
    #imageRatio(url) {
        const { width, height } = this.#imageSize(url) ?? { width: 16, height: 9 }

        return Math.round(Math.min(Math.max(width / height, 0.5), 2.5) * 1000) / 1000
    }

    /**
     * Returns the style of the row that shows the given images.
     *
     * @param urls {string[]} The image URLs.
     *
     * @returns {string} The inline style of the row.
     */
    galleryStyle(urls) {
        // One or two images fill the width and more of them scroll sideways
        const ratios = urls.map(url => this.#imageRatio(url))
        const total = ratios.reduce((sum, ratio) => sum + ratio, 0) || 1
        const scrolls = urls.length > 2
        const height = scrolls
            ? `min(66cqw, 85cqw / ${Math.min(Math.max(...ratios), 1.8)}, 20rem)`
            : `min((100cqw - ${(urls.length - 1) * 0.5}rem) / ${total}, 32rem)`

        return `gap: 0.5rem; height: ${height}; overflow-x: ${scrolls ? 'auto' : 'hidden'};`
    }

    /**
     * Returns the style of an image's tile in its row.
     *
     * @param url {string} The image URL.
     *
     * @returns {string} The inline style of the tile.
     */
    galleryTileStyle(url) {
        return `aspect-ratio: ${this.#imageRatio(url)}; max-width: 100cqw;`
    }

    /**
     * Renders images as a gallery.
     *
     * @param urls {string[]} The image URLs.
     *
     * @returns {string} The rendered HTML string.
     */
    #renderGallery(urls) {
        const images = urls.map(url => `<div class="relative shrink-0 h-full bg-secondary rounded-2xl overflow-hidden" style="${this.galleryTileStyle(url)}" data-post-image><img src="${this.gifDisplayUrl(url)}" class="w-full h-full object-cover pointer-events-none" alt="" loading="lazy" draggable="false"></div>`)
        const scrolling = urls.length > 2
            ? ` pointer-events-auto" onclick="this.closest('[role=article]')?.querySelector('[data-post-link]')?.click()" data-image-row="`
            : ''

        return `<div class="w-full mt-2" style="container-type: inline-size;"><div class="flex no-scrollbar${scrolling}" style="${this.galleryStyle(urls)}" oncontextmenu="return false">${images.join('')}</div></div>`
    }

    /**
     * Renders a list.
     *
     * @param token {Object} The list token.
     * @param renderAst {function(Object[]): string} Renders inline tokens.
     *
     * @returns {string} The rendered HTML string.
     */
    #renderList({ marker, start, items }, renderAst) {
        const renderedItems = items.map(({ checked, content }) => checked === null
            ? `<li>${renderAst(content)}</li>`
            : `<li class="list-none" style="margin-left: -1.25rem;"><label class="flex items-start gap-2"><input type="checkbox" class="form-checkbox shrink-0 h-4 w-4 mt-1 text-tint rounded-sm" ${checked ? 'checked' : ''} tabindex="-1" aria-readonly="true" onclick="return false"><span>${renderAst(content)}</span></label></li>`)

        return marker === null
            ? `<ol class="mt-2 mb-2 pl-5" style="margin-left: 0; list-style-type: decimal;" start="${start}">${renderedItems.join('')}</ol>`
            : `<ul class="mt-2 mb-2 pl-5" style="margin-left: 0; list-style-type: ${marker === '-' ? "'–  '" : 'disc'};">${renderedItems.join('')}</ul>`
    }

    /**
     * Renders a table.
     *
     * @param token {Object} The table token.
     * @param renderAst {function(Object[]): string} Renders inline tokens.
     *
     * @returns {string} The rendered HTML string.
     */
    #renderTable({ header, alignments, rows }, renderAst) {
        const headerCells = header.map((content, column) => `<th scope="col" class="pt-1 pb-1 pl-3 pr-3 border border-primary bg-secondary font-semibold" style="text-align: ${alignments[column]};">${renderAst(content)}</th>`)
        const bodyRows = rows.map(row => `<tr>${row.map((content, column) => `<td class="pt-1 pb-1 pl-3 pr-3 border border-primary" style="text-align: ${alignments[column]};">${renderAst(content)}</td>`).join('')}</tr>`)

        return `<div class="mt-2 mb-2 overflow-x-auto pointer-events-auto"><table class="text-sm"><thead><tr>${headerCells.join('')}</tr></thead><tbody>${bodyRows.join('')}</tbody></table></div>`
    }

    /**
     * Wraps the content with the tint color.
     *
     * @param html {string} The HTML content to wrap.
     *
     * @returns {string} The rendered HTML string.
     */
    #wrapWithTint(html) {
        return `<span class="text-tint">${html}</span>`
    }

    /**
     * Renders an emoji or sticker shortcode into its inline display.
     *
     * @param name {string} The shortcode name.
     * @param glyphs {Object} The stickers and custom emoji by shortcode name.
     *
     * @returns {*|string} The rendered HTML string.
     */
    #renderEmoji(name, glyphs = {}) {
        const glyph = Glyphs.find(name, glyphs)

        if (glyph !== null) {
            const effect = Glyphs.inlineEffects.includes(glyph.effect) ? ` data-sticker-effect="${glyph.effect}"` : ''
            const image = `<img src="${Glyphs.source(glyph)}" alt="${this.#escapeHTML(glyph.alt ?? '')}" data-emoji-token="${this.#escapeHTML(name)}"${effect} class="inline-block w-6 h-6 align-middle pointer-events-none" draggable="false" oncontextmenu="return false">`

            return this.#isForView
                ? `<span class="pointer-events-auto" role="button" tabindex="0" data-glyph="${this.#escapeHTML(name)}">${image}</span>\u200B`
                : `${image}\u200B`
        }

        const map = {smile: '😄', sad: '😢', fire: '🔥', heart: '❤️'}
        return map[name] ? map[name] : `:${name}:`
    }

    /**
     * Renders a hashtag token into an HTML anchor tag.
     *
     * @param name {string} The hashtag name.
     * @param hashtagIcons {Object} Icon URLs keyed by lowercase hashtag name.
     *
     * @returns {string} The rendered HTML string.
     */
    #renderHashtag(name, hashtagIcons = {}) {
        const iconUrl = hashtagIcons[name.toLowerCase()]
        const icon = iconUrl ? ` <img src="${iconUrl}" alt="" class="inline-block w-4 h-4 align-middle pointer-events-none" draggable="false" oncontextmenu="return false">` : ''

        return `<a href="/feed/tags/${encodeURIComponent(name.toLowerCase())}" class="text-tint pointer-events-auto" wire:navigate.hover>#${name}</a>${icon}`;
    }

    /**
     * Renders over character limit by wrapping the text in a span with a red background.
     *
     * @param currentCount {number} The current character count.
     * @param limit {number} The character limit.
     * @param html {string} The HTML content to render.
     *
     * @returns {*|string} The rendered HTML string, with text wrapped in a red background if over the limit.
     */
    #renderOverCharacterLimit(currentCount, limit, html) {
        const isOver = currentCount >= limit
        if (!isOver) {
            return html
        }

        const div = document.createElement('div')
        div.innerHTML = html

        // Recursively wrap the text content of child nodes
        const wrapTextNodes = node => {
            node.childNodes.forEach(child => {
                if (child.nodeType === Node.TEXT_NODE) {
                    const span = document.createElement('span')
                    span.className = 'bg-red-500'
                    span.textContent = child.textContent
                    node.replaceChild(span, child)
                } else if (child.nodeType === Node.ELEMENT_NODE) {
                    wrapTextNodes(child)
                }
            })
        }

        wrapTextNodes(div)

        return div.innerHTML
    }

    /**
     * Determines whether a URL points to an image file.
     *
     * @param url {string} The URL to check.
     *
     * @returns {boolean} Whether the URL points to an image file.
     */
    isImageUrl(url) {
        return /\.(gif|png|jpe?g|webp)(\?.*)?$/i.test(url)
    }

    /**
     * The hosts the GIF proxy will fetch from.
     *
     * @type {string[]}
     */
    #gifProviderHosts = ['nekos.best', 'cdn.gifukai.com']

    /**
     * Returns the URL to display an image through.
     *
     * @param url {string} The image URL.
     *
     * @returns {string} The URL to display.
     */
    gifDisplayUrl(url) {
        let host

        try {
            host = new URL(url).hostname
        } catch {
            return url
        }

        return this.#gifProviderHosts.includes(host)
            ? `/gif-proxy?url=${encodeURIComponent(url)}`
            : url
    }

    /**
     * Renders a candidate mention into an HTML anchor tag.
     *
     * @param prefix {string} The opening bracket.
     * @param slug {string} The candidate slug.
     * @param suffix {string} The closing bracket.
     * @param resolved {Object} The resolved candidate.
     *
     * @returns {string} The rendered HTML string.
     */
    #renderCandidateMention(prefix, slug, suffix, resolved) {
        if (!resolved) {
            return `<span class="text-tint">${prefix}${this.#escapeHTML(slug)}${suffix}</span>`
        }

        const mask = `url(/images/symbols/${resolved.icon}.svg) center / contain no-repeat`
        const icon = `<span class="inline-block shrink-0 w-3 h-3" style="background-color: currentColor; -webkit-mask: ${mask}; mask: ${mask};" aria-hidden="true"></span>`

        return `<a href="${resolved.url}" class="text-tint inline-flex items-center gap-1 pointer-events-auto" wire:navigate.hover>${icon}${this.#escapeHTML(resolved.title)}</a>`
    }
}
