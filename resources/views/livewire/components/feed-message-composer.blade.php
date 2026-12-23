<div
    x-data="composer({
        charLimit: @js($charLimit),
        content: @entangle('content').defer
    })"
    x-init="init()"
    class="space-y-4"
    x-on:keydown="handleShortcuts($event)"
    x-on:post-submitted.camel="clear()"
>
    <div
        id="comment-box-message-box"
        class="w-full rounded-sm whitespace-pre-wrap wrap-break-word focus:ring-0 focus:ring-offset-0"
        style="min-height: 100px"
        role="textbox"
        aria-multiline="true"
        placeholder="{{ $this->isReply ? __('Post your reply') : __('What’s happening?') }}"
        contenteditable
        x-ref="editor"
        x-on:input="onInput"
        x-on:paste.prevent="onPaste($event)"
    ></div>

    <input type="hidden" x-model="content">

    <div
        class="flex gap-4 justify-between overflow-x-scroll no-scrollbar"
        x-bind:class="{'hidden': attachments.length === 0}"
    >
        <template x-for="(file, i) in attachments" :key="file.previewUrl">
            <div class="relative inline-block mr-2">
                <div class="rounded-lg overflow-hidden">
                    <img :src="file.previewUrl" class="object-cover max-w-2xl" />
                </div>

                <x-tinted-pill-button color="glass" class="absolute top-0 left-0 mt-2 ml-2" tabindex="0">
                    {{ __('Edit') }}
                </x-tinted-pill-button>

                <x-circle-button color="glass" class="absolute top-0 right-0 mt-2 mr-2" tabindex="0" x-on:click="remove($wire, i)">
                    @svg('xmark', 'fill-current', ['width' => '20'])
                </x-circle-button>

                <div class="mt-4 text-xs">
                    <div>
                        <x-checkbox x-on:change="$wire.toggleMeta(i, 'spoiler')">{{ __('Spoiler') }}</x-checkbox>

                        <x-checkbox x-on:change="$wire.toggleMeta(i, 'nsfw')">{{ __('NSFW') }}</x-checkbox>
                    </div>

                    <div class="mt-4">
                        <x-input class="w-full" x-on:input="$wire.updatedMeta(i, 'alt', $event.target.value)" placeholder="{{ __('Alt text') }}" />
                    </div>
                </div>
            </div>
        </template>
    </div>

    <div
        class="flex justify-between pt-2"
        @if(!$this->isReply)
            x-bind:class="'border-t ' + (charCount !== 0 ? 'border-primary' : 'border-transparent')"
        @endif
    >
        <div class="flex gap-2">
{{--            <div>--}}
{{--                <x-circle-button tabindex="0" title="{{ __('Add media') }}" x-ref="filesButton" x-on:click="$refs.files.click()">--}}
{{--                    @svg('photo_on_rectangle_angled', 'fill-current', ['width' => '24'])--}}
{{--                </x-circle-button>--}}

{{--                <x-input-file class="hidden" x-ref="files" multiple accept="image/*,video/gif" x-on:change="Array.from($event.target.files).forEach(file => addAttachment($wire, file))" />--}}
{{--            </div>--}}

            <x-circle-button type="button" tabindex="0" title="{{ __('Bold') }}" x-on:mousedown.prevent="insertWrappedText('**')">
                <span class="font-bold text-sm">B</span>
            </x-circle-button>

            <x-circle-button type="button" tabindex="0" title="{{ __('Italic') }}" x-on:mousedown.prevent="insertWrappedText('_')">
                <span class="italic text-sm">I</span>
            </x-circle-button>

            <x-dropdown id="composer-link" align="top" width="64">
                <x-slot:trigger>
                    <x-circle-button type="button" tabindex="0" title="{{ __('Link') }}" x-on:mousedown.prevent="saveSelection()">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M8.5 15.5L15.5 8.5M10.5 6.5L11.5 5.5C13.1569 3.84315 15.8431 3.84315 17.5 5.5C19.1569 7.15685 19.1569 9.84315 17.5 11.5L16.5 12.5M13.5 17.5L12.5 18.5C10.8431 20.1569 8.15685 20.1569 6.5 18.5C4.84315 16.8431 4.84315 14.1569 6.5 12.5L7.5 11.5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </x-circle-button>
                </x-slot:trigger>

                <x-slot:content>
                    <div class="p-3 space-y-2" x-data="{ linkUrl: '' }">
                        <x-input
                            type="url"
                            class="w-full text-sm"
                            placeholder="{{ __('Paste a link') }}"
                            x-model="linkUrl"
                            x-on:keydown.enter.prevent="insertLink(linkUrl); linkUrl = ''; $dispatch('close')"
                        />

                        <x-button
                            type="button"
                            class="w-full"
                            x-on:click="insertLink(linkUrl); linkUrl = ''; $dispatch('close')"
                        >{{ __('Add link') }}</x-button>
                    </div>
                </x-slot:content>
            </x-dropdown>
        </div>

        <div class="flex gap-4 items-center">
            <div class="text-sm" :class="charCount > charLimit ? 'text-red-600' : 'text-secondary'" x-text="`${charLimit - charCount}`">
                {{ $charLimit }}</div>

            <div class="h-full border-e border-primary"></div>

            <x-button
                x-on:click="$wire.set('content', content); $wire.submit()"
                x-bind:disabled="charCount == 0 || charCount > charLimit"
            >{{ __('Post') }}</x-button>
        </div>
    </div>

    <script>
        function composer({ charLimit, content }) {
            return {
                content: content || '',
                displayContent: '',
                charLimit: charLimit,
                attachments: [],
                lastSelection: null,
                history: [],
                historyIndex: -1,
                isComposing: false,
                lastInputTime: 0,
                charCount: 0,

                get draftKey() {
                    const parentID = this.$wire.parentID

                    return parentID ? `_x_feed_message_composer_draft_${parentID}` : '_x_feed_message_composer_draft'
                },

                initializeComponent() {
                    console.log('calling this one')
                },

                init() {
                    // Restore draft from localStorage if available and `content` is empty
                    const saved = localStorage.getItem(this.draftKey)
                    if (saved && !this.content) {
                        this.content = saved;
                    }

                    if (this.content) {
                        this.renderEditMode()
                    }
                    // Initialize history stack
                    this.pushHistory(this.content)
                },
                onInput() {
                    this.saveSelection()
                    this.content = this.extractTextFromEditor()

                    // Save draft to localStorage
                    if (this.content) {
                        localStorage.setItem(this.draftKey, this.content)
                    } else {
                        localStorage.removeItem(this.draftKey)
                    }

                    // Only push to history if not undo/redo
                    if (!this.isComposing) {
                        this.pushHistory(this.content)
                    }

                    const formatted = markdown.parse(this.content, this.charLimit, this.charCountCallback.bind(this))
                    this.renderToEditor(formatted)
                    this.restoreSelection()
                },
                renderToEditor(html) {
                    // Morphs the editor's markup.
                    if (this.displayContent === html) return

                    this.displayContent = html

                    const editor = this.$refs.editor
                    const attributes = Array.from(editor.attributes)
                        .map(attribute => `${attribute.name}="${attribute.value.replace(/"/g, '&quot;')}"`)
                        .join(' ')

                    Alpine.morph(editor, `<div ${attributes}>${html}</div>`)
                },
                charCountCallback(newCount) {
                    this.charCount = newCount
                },
                clear() {
                    this.content = ''
                    this.renderToEditor('')
                    this.charCount = 0
                    this.lastSelection = null
                    this.history = ['']
                    this.historyIndex = 0
                    localStorage.removeItem(this.draftKey)
                },
                onPaste(e) {
                    const text = (e.clipboardData || window.clipboardData).getData('text')

                    if (text === this.content) {
                        return
                    }

                    document.execCommand('insertText', false, text)
                },
                extractTextFromEditor() {
                    if (this.$refs.editor.innerText.trim() === '') {
                        return ''
                    }

                    // Remove zero-width space
                    return this.$refs.editor.innerText.replace(/\u200B/g, '')
                },
                saveSelection() {
                    const sel = window.getSelection()
                    if (!sel.rangeCount) return;
                    const range = sel.getRangeAt(0)
                    // Only save if selection is inside the editor
                    if (this.$refs.editor.contains(range.startContainer)) {
                        this.lastSelection = {
                            start: this.getTextOffset(range.startContainer, range.startOffset),
                            end: this.getTextOffset(range.endContainer, range.endOffset)
                        };
                    }
                },
                restoreSelection() {
                    if (!this.lastSelection) return;
                    // Only restore if editor is focused
                    if (document.activeElement !== this.$refs.editor) return;

                    const start = this.getPositionFromOffset(this.lastSelection.start)
                    const end = this.getPositionFromOffset(this.lastSelection.end)

                    const range = document.createRange()
                    range.setStart(start.node, start.offset)
                    range.setEnd(end.node, end.offset)

                    const sel = window.getSelection()
                    sel.removeAllRanges()
                    sel.addRange(range)
                },
                getTextOffset(node, nodeOffset) {
                    // Returns the plain-text character count from the editor's start to this position
                    const preRange = document.createRange()
                    preRange.selectNodeContents(this.$refs.editor)
                    preRange.setEnd(node, nodeOffset)
                    return preRange.toString().length
                },
                getPositionFromOffset(offset) {
                    // Returns the node and in-node offset at the given plain-text character count
                    const walker = document.createTreeWalker(this.$refs.editor, NodeFilter.SHOW_TEXT)
                    let node, charCount = 0

                    while ((node = walker.nextNode())) {
                        const nextCharCount = charCount + node.textContent.length

                        if (offset <= nextCharCount) {
                            return { node, offset: offset - charCount }
                        }

                        charCount = nextCharCount
                    }

                    return { node: this.$refs.editor, offset: this.$refs.editor.childNodes.length }
                },
                renderEditMode() {
                    this.renderToEditor(markdown.parse(this.content, this.charLimit, this.charCountCallback.bind(this)))
                },
                handleShortcuts(e) {
                    if (!e.metaKey) {
                        return
                    }

                    // Undo/Redo support
                    if (e.metaKey && e.key.toLowerCase() === 'z') {
                        if (e.shiftKey) {
                            // Redo (Cmd/Ctrl+Shift+Z)
                            e.preventDefault()
                            this.redo()
                        } else {
                            // Undo (Cmd/Ctrl+Z)
                            e.preventDefault()
                            this.undo()
                        }
                        return;
                    }

                    const shortcuts = {
                        'b': '**', // bold
                        'i': '_',  // italic
                        'u': '__', // underline
                        '`': '`',  // code
                        's': '~~', // strikethrough
                        '=': '==', // highlight
                        '~': '~',  // subscript
                        '^': '^',  // superscript
                    };

                    const key = e.key.toLowerCase()
                    if (!(key in shortcuts)) {
                        return
                    }

                    e.preventDefault()
                    const marker = shortcuts[key]
                    this.insertWrappedText(marker)
                },
                insertWrappedText(marker) {
                    this.saveSelection()
                    const sel = window.getSelection()
                    if (!sel.rangeCount) return;

                    const range = sel.getRangeAt(0)
                    const selectedText = range.toString()
                    const before = marker;
                    const after = marker;

                    const newNode = document.createTextNode(before + selectedText + after)
                    range.deleteContents()
                    range.insertNode(newNode)

                    // Move cursor to end of newNode
                    const newRange = document.createRange()
                    newRange.setStart(newNode, newNode.length)
                    newRange.setEnd(newNode, newNode.length)
                    sel.removeAllRanges()
                    sel.addRange(newRange)

                    // Force update
                    this.onInput()
                },
                insertLink(url) {
                    if (!url) return

                    this.$refs.editor.focus()
                    this.restoreSelection()

                    const sel = window.getSelection()
                    if (!sel.rangeCount) {
                        this.placeCaretAtEnd()
                    }

                    const range = window.getSelection().getRangeAt(0)
                    const selectedText = range.toString() || url
                    const newNode = document.createTextNode(`[${selectedText}](${url})`)
                    range.deleteContents()
                    range.insertNode(newNode)

                    const newRange = document.createRange()
                    newRange.setStart(newNode, newNode.length)
                    newRange.setEnd(newNode, newNode.length)
                    sel.removeAllRanges()
                    sel.addRange(newRange)

                    this.onInput()
                },
                pushHistory(value) {
                    // Prevent duplicate consecutive entries
                    if (this.history.length && this.history[this.historyIndex] === value) return;
                    // Remove redo stack if new input after undo
                    if (this.historyIndex < this.history.length - 1) {
                        this.history = this.history.slice(0, this.historyIndex + 1)
                    }
                    this.history.push(value)
                    this.historyIndex = this.history.length - 1;
                },
                undo() {
                    if (this.historyIndex > 0) {
                        this.isComposing = true;
                        this.historyIndex--;
                        this.content = this.history[this.historyIndex]
                        this.renderEditMode()
                        this.placeCaretAtEnd()
                        this.isComposing = false;
                    }
                },
                redo() {
                    console.log('redo')
                    if (this.historyIndex < this.history.length - 1) {
                        console.log(this.historyIndex, this.history.length, this.history.length - 1)

                        this.isComposing = true;
                        this.historyIndex++;
                        this.content = this.history[this.historyIndex]
                        this.renderEditMode()
                        this.placeCaretAtEnd()
                        this.isComposing = false;
                    }
                },
                placeCaretAtEnd() {
                    // Place caret at end of contenteditable
                    const el = this.$refs.editor;
                    el.focus()
                    const range = document.createRange()
                    range.selectNodeContents(el)
                    range.collapse(false)
                    const sel = window.getSelection()
                    sel.removeAllRanges()
                    sel.addRange(range)
                },
                addAttachment($wire, file) {
                    const reader = new FileReader()
                    reader.onload = e => {
                        this.attachments.push({ file, previewUrl: e.target.result })
                        $wire.call('addAttachment', file)
                    };
                    reader.readAsDataURL(file)
                },
                remove($wire, index) {
                    this.attachments.splice(index, 1)
                    $wire.call('removeAttachment', index)
                    if (this.attachments.length < 4) {
                        $wire.$refs.filesButton.removeClass
                    }
                    // // Unselect files from the file input
                    // const fileInputs = this.$refs.files
                    // console.log(fileInputs)
                    // fileInputs.forEach(input => { input.value = ''; })
                }
            }
        }
    </script>

    <style>
        [contenteditable]:empty:before {
            content: attr(placeholder);
            color: var(--bg-tertiary-color);
        }
        .spoiler {
            background-color: var(--bg-tertiary-color);
            color: transparent;
            cursor: pointer;
            transition: color 0.2s ease;
        }
        .spoiled {
            color: var(--primary-text-color);
            background: var(--bg-secondary-color);
            transition: color 0.2s ease;
        }
    </style>
</div>
