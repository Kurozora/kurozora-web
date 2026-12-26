export default class Markdown {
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
     *
     * @returns {Object<type:string, content:string>}
     */
    parse(text, chartLimit, charCountCallback = null, forView = false, candidateMentions = {}, glyphs = {}, hashtagIcons = {}) {
        if (forView) {
            return this.#formatView(this.#parseBlocks(text), candidateMentions, glyphs, hashtagIcons)
        } else {
            return this.#formatEdit(this.#parse(text), chartLimit, charCountCallback, glyphs)
        }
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
        const itemOf = (line) => line?.match(/^ {0,3}(?:[-*]|(\d{1,9})\.) +(\S.*)$/)
        const first = itemOf(lines[start])

        if (!first) {
            return null
        }

        const isOrdered = first[1] !== undefined
        const items = []
        let end = start

        for (let item = first; item && (item[1] !== undefined) === isOrdered; item = itemOf(lines[++end])) {
            const task = item[2].match(/^\[([ xX])\] +(.*)$/)

            items.push({
                checked: task ? task[1] !== ' ' : null,
                content: this.#parse(task ? task[2] : item[2]),
            })
        }

        return { token: { type: 'list', isOrdered, start: Number(first[1] ?? 1), items }, end }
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
     * Calculates the character count in a Markdown AST.
     *
     * @param ast {Object<type: string, content: string>[]} The AST of the Markdown.
     *
     * @returns {number} The character count of the Markdown AST.
     */
    #calculateCharCount(ast) {
        let count = 0

        for (const token of ast) {
            switch (token.type) {
                case 'text':
                case 'mention':
                case 'hashtag':
                case 'candidateMention':
                    count += [...token.content.replace(/\r\n|\r|\n/g, '')].length
                    break
                case 'emoji':
                    count += 1
                    break
                case 'code':
                case 'url':
                case 'bold':
                case 'italic':
                case 'underline':
                case 'strikethrough':
                case 'highlight':
                case 'superscript':
                case 'subscript':
                case 'spoiler':
                case 'link':
                    count += this.#calculateCharCount(token.content)
                    break
                default:
                    break
            }
        }

        return count
    }

    /**
     * Parses a Markdown string into an array of tokens using a CommonMark subset.
     *
     * @param {string} input
     * @param {boolean} [asPlainText=false] If true, the input is treated as plain text without Markdown parsing.
     *
     * @returns {Array<{type: string, content: any, charCount: number}>} An array of tokens representing the parsed Markdown.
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
                        token: self.#tokenWithCount(type, {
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
                tokens.push(this.#tokenWithCount('text', {content, isEscaped: true}))
                pos += 2
                continue
            }

            if (input[pos] === '`' && !asPlainText) {
                const end = input.indexOf('`', pos + 1)
                if (end !== -1 && !input.slice(pos + 1, end).includes('\n')) {
                    const content = this.#parse(input.slice(pos + 1, end), true)
                    tokens.push(this.#tokenWithCount('code', {content}))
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
                    tokens.push(this.#tokenWithCount('emoji', {name}))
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
                        const match = input.slice(pos + open.length).match(/^([A-Za-z0-9\-_ ]{1,100})/)

                        if (match) {
                            const hasClose = input.startsWith(close, pos + open.length + match[0].length)
                            tokens.push(this.#tokenWithCount('candidateMention', {prefix: open, content: match[1], suffix: hasClose ? close : ''}))
                            pos += open.length + match[0].length + (hasClose ? close.length : 0)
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
                    tokens.push(this.#tokenWithCount('link', {
                        prefix: '[]()',
                        content: text,
                        href
                    }))
                    pos = endParen + 1
                    continue
                }
            }

            if ((input.startsWith('http://', pos) || input.startsWith('https://', pos)) && !asPlainText) {
                const match = input.slice(pos).match(/^(https?:\/\/[^\s`<>\[\]()]+)/)
                if (match) {
                    const url = match[1]
                    const prefix = url.startsWith('https://') ? 'https://' : 'http://'
                    const content = this.#parse(url.slice(prefix.length))
                    tokens.push(this.#tokenWithCount('url', {prefix, content}))
                    pos += url.length
                    continue
                }
            }

            if (input[pos] === '@' && !asPlainText) {
                const match = input.slice(pos).match(/^@([\w_]+)/)
                if (match) {
                    const content = this.#parse(match[1])
                    tokens.push(this.#tokenWithCount('mention', {prefix: '@', content}))
                    pos += match[0].length
                    continue
                }
            }

            if (input[pos] === '#' && !asPlainText) {
                const match = input.slice(pos).match(/^#([\w-]+)/)
                if (match) {
                    const content = this.#parse(match[1])
                    tokens.push(this.#tokenWithCount('hashtag', {prefix: '#', content}))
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
            tokens.push(this.#tokenWithCount('text', {content}))
            pos = next
        }

        return tokens
    }

    /**
     * Creates a token with a character count.
     *
     * @param type {string} The type of the token.
     * @param data {Object<content>} Additional data for the token, typically containing content.
     *
     * @returns {Object<type: string, content: string, charCount: number>}
     */
    #tokenWithCount(type, data = {}) {
        if (Array.isArray(data.content)) {
            return {type, ...data, charCount: this.#calculateCharCount(data.content)}
        } else if (typeof data.content === 'string') {
            /** @type {Object<type: string, content: string, charCount: number>} */
            let ast = {type: type, ...data, charCount: 0}
            ast.charCount = this.#calculateCharCount([ast])
            return ast
        } else {
            return {type, ...data, charCount: 0} // fallback for empty or unexpected content
        }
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
                count += ch.replace(/\r\n|\r|\n/g, '').length
                charCountCallback(count)
                return render
            }).join('')
        }

        const renderAst = (ast) => {
            let output = []
            const render = (token, html) => {
                const subAST = renderAst(token.content)
                return html.replace('%s', subAST)
            };

            for (const token of ast) {
                switch (token.type) {
                    case 'text':
                        output.push((token.isEscaped ? '<span class="opacity-75">\\</span>' : '') + renderToken(token))
                        break
                    case 'bold':
                        output.push(render(token, '<b>' + this.#wrapWithOpacity(token.prefix, '%s', count, charLimit) + '</b>'))
                        break
                    case 'italic':
                        output.push(render(token, '<i>' + this.#wrapWithOpacity(token.prefix, '%s', count, charLimit) + '</i>'))
                        break
                    case 'underline':
                        output.push(render(token, '<u>' + this.#wrapWithOpacity(token.prefix, '%s', count, charLimit) + '</u>'))
                        break
                    case 'strikethrough':
                        output.push(render(token, '<s>' + this.#wrapWithOpacity(token.prefix, '%s', count, charLimit) + '</s>'))
                        break
                    case 'highlight':
                        output.push(render(token, '<span class="bg-secondary">' + this.#wrapWithOpacity(token.prefix, '%s', count, charLimit) + '</span>'))
                        break
                    case 'superscript':
                        output.push(render(token, '<sup>' + this.#wrapWithOpacity(token.prefix, '%s', count, charLimit) + '</sup>'))
                        break
                    case 'subscript':
                        output.push(render(token, '<sub>' + this.#wrapWithOpacity(token.prefix, '%s', count, charLimit) + '</sub>'))
                        break
                    case 'spoiler':
                        output.push(render(token, '<span class="spoiled">' + this.#wrapWithOpacity(token.prefix, '%s', count, charLimit) + '</span>'))
                        break
                    case 'code':
                        output.push(this.#renderOverCharacterLimit(count, charLimit, `<code class="bg-secondary">\`${renderAst(token.content)}\`</code>`))
                        break
                    case 'emoji':
                        output.push(this.#renderOverCharacterLimit(count, charLimit, this.#renderEmoji(token.name, glyphs)))
                        charCountCallback(++count)
                        break
                    case 'mention':
                        output.push(this.#renderMention(renderAst(token.content)))
                        break
                    case 'hashtag':
                        output.push(this.#renderHashtag(renderAst(token.content)))
                        break
                    case 'url':
                        output.push(this.#renderURL(token.prefix, renderAst(token.content)))
                        break
                    case 'candidateMention':
                        output.push(this.#renderCandidateMentionEdit(token.prefix, token.content, token.suffix))
                        break
                    case 'link':
                        output.push(`<span>[${renderAst(token.content)}](${renderAst(token.href)})</span>`)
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
     *
     * @returns {String} The formatted HTML string.
     */
    #formatView(ast, candidateMentions = {}, glyphs = {}, hashtagIcons = {}) {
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
                        output.push(render(token, `<span class="spoiler" x-on:click="$el.classList.replace('spoiler', 'spoiled')">%s</span>`))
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

        return renderAst(this.#groupImages(ast, (token) => token.prefix + renderAst(token.content, true)))
    }

    /**
     * Combines two to four consecutive image URLs into a single gallery token.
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

            while (isImage(ast[next])) {
                urls.push(urlOf(ast[next]))
                end = ++next

                while (isBlank(ast[next])) {
                    next++
                }
            }

            if (urls.length >= 2 && urls.length <= 4) {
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
     * Returns the placement of an image in a gallery of one to four images.
     *
     * @param index {number} The position of the image.
     * @param count {number} The number of images in the gallery.
     *
     * @returns {string} The inline style of the image's tile.
     */
    galleryTileStyle(index, count) {
        const half = 'calc(50% - 1px)'
        const isTall = count <= 2 || (count === 3 && index === 0)
        const isRight = count === 3 ? index > 0 : index % 2 === 1
        const isBottom = !isTall && index >= 2

        return `position: absolute; ${isRight ? 'right' : 'left'}: 0; ${isBottom ? 'bottom' : 'top'}: 0; width: ${count === 1 ? '100%' : half}; height: ${isTall ? '100%' : half};`
    }

    /**
     * Renders two to four images as a gallery.
     *
     * @param urls {string[]} The image URLs.
     *
     * @returns {string} The rendered HTML string.
     */
    #renderGallery(urls) {
        const images = urls.map((url, index) => `<img src="${this.gifDisplayUrl(url)}" class="object-cover pointer-events-none" style="${this.galleryTileStyle(index, urls.length)}" alt="" draggable="false" oncontextmenu="return false">`)

        return `<div class="relative w-full aspect-video mt-2 rounded-2xl overflow-hidden">${images.join('')}</div>`
    }

    /**
     * Renders a list.
     *
     * @param token {Object} The list token.
     * @param renderAst {function(Object[]): string} Renders inline tokens.
     *
     * @returns {string} The rendered HTML string.
     */
    #renderList({ isOrdered, start, items }, renderAst) {
        const renderedItems = items.map(({ checked, content }) => checked === null
            ? `<li>${renderAst(content)}</li>`
            : `<li class="list-none" style="margin-left: -1.25rem;"><label class="flex items-start gap-2"><input type="checkbox" class="form-checkbox shrink-0 h-4 w-4 mt-1 text-tint rounded-sm" ${checked ? 'checked' : ''} tabindex="-1" aria-readonly="true" onclick="return false"><span>${renderAst(content)}</span></label></li>`)

        return isOrdered
            ? `<ol class="mt-2 mb-2 pl-5" style="margin-left: 0; list-style-type: decimal;" start="${start}">${renderedItems.join('')}</ol>`
            : `<ul class="mt-2 mb-2 pl-5 list-disc" style="margin-left: 0;">${renderedItems.join('')}</ul>`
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

    #wrapWithTint(marker, content) {
        return `<span class="text-tint">${marker}${content}</span>`
    }

    /**
     * Wraps the content with opacity for character limit indication.
     *
     * @param marker The marker to wrap around the content.
     * @param content The content to be wrapped.
     * @param count The current character count.
     * @param charLimit The character limit to check against.
     *
     * @returns {string}
     */
    #wrapWithOpacity(marker, content, count, charLimit) {
        return `<span class="opacity-75">${this.#renderOverCharacterLimit(count, charLimit, marker)}</span>${content}<span class="opacity-75">${this.#renderOverCharacterLimit(count, charLimit, marker)}</span>`
    }

    /**
     * Renders an emoji or sticker shortcode into its inline display.
     *
     * @param name {string} The shortcode name.
     * @param glyphs {Object} Inline images keyed by shortcode name, each a {url, alt, staticUrl} entry.
     *
     * @returns {*|string} The rendered HTML string.
     */
    #renderEmoji(name, glyphs = {}) {
        if (glyphs[name]) {
            const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches
            const src = reduceMotion && glyphs[name].staticUrl ? glyphs[name].staticUrl : glyphs[name].url

            return `<img src="${src}" alt="${this.#escapeHTML(glyphs[name].alt ?? '')}" data-emoji-token="${this.#escapeHTML(name)}" class="inline-block w-6 h-6 align-middle pointer-events-none" draggable="false" oncontextmenu="return false">\u200B`
        }

        const map = {smile: '😄', sad: '😢', fire: '🔥', heart: '❤️'}
        return map[name] ? map[name] : `:${name}:`
    }

    /**
     * Renders a URL token into an HTML anchor tag.
     *
     * @param name {string} The username.
     *
     * @returns {string} The rendered HTML string.
     */
    #renderMention(name) {
        return `<span class="text-tint">@${name}</span>`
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
     * Renders a URL token into an HTML span with a specific scheme.
     *
     * @param scheme {string} The URL scheme (e.g., 'http://', 'https://').
     * @param url {string} The URL to render.
     *
     * @returns {string} The rendered HTML string.
     */
    #renderURL(scheme, url) {
        return `<span class="text-tint">${scheme}${url}</span>`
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
     * Renders a candidate mention for the editor preview.
     *
     * @param prefix {string} The opening bracket.
     * @param slug {string} The candidate slug.
     * @param suffix {string} The closing bracket.
     *
     * @returns {string} The rendered HTML string.
     */
    #renderCandidateMentionEdit(prefix, slug, suffix) {
        return `<span class="text-tint">${prefix}${this.#escapeHTML(slug)}${suffix}</span>`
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
