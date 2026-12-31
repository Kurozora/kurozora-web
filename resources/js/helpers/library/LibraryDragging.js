export default class LibraryDragging {
    #library
    #selection

    /**
     * The titles being dragged and the status under them.
     *
     * @type {?{slugs: string[], target: ?HTMLElement}}
     */
    #drag = null

    constructor(library, selection) {
        this.#library = library
        this.#selection = selection

        document.addEventListener('mousedown', (event) => this.#onMouseDown(event), true)
        document.addEventListener('dragstart', (event) => this.#onDragStart(event))
        document.addEventListener('dragover', (event) => this.#onDragOver(event))
        document.addEventListener('drop', (event) => this.#onDrop(event))
        document.addEventListener('dragend', () => this.#end())
    }

    #item(event) {
        const item = event.target.closest?.('[data-library-item]')

        return item && this.#library.isOwner && this.#library.root.contains(item) ? item : null
    }

    #onMouseDown(event) {
        if (this.#item(event) && event.target.closest('a[data-catalog-item]')) {
            // Livewire's own link handling cancels dragging.
            event.preventDefault = () => {}
        }
    }

    #onDragStart(event) {
        const item = this.#item(event)

        if (!item) {
            return
        }

        const slugs = this.#selection.isActive ? this.#selection.slugs : [item.dataset.libraryItem]

        if (this.#selection.isActive) {
            event.dataTransfer.effectAllowed = 'move'
            event.dataTransfer.setData('text/plain', slugs.join('\n'))
        }

        this.#drag = { slugs, target: null }
        this.#library.singleList?.hold(item)
        // Chrome cancels a drag when the page changes while it starts.
        setTimeout(() => this.#library.statusBar.setMoving(this.#drag !== null))
    }

    #onDragOver(event) {
        if (!this.#drag) {
            return
        }

        const status = event.target.closest?.('[data-library-drop]') ?? null
        const target = status && this.#library.titlesToMove(this.#drag.slugs, Number(status.dataset.libraryDrop)).length > 0 ? status : null

        this.#mark(target)

        if (target) {
            event.preventDefault()
            event.dataTransfer.dropEffect = 'move'
        }
    }

    #onDrop(event) {
        if (!this.#drag?.target) {
            return
        }

        event.preventDefault()

        const { slugs, target } = this.#drag

        this.#end()

        if (this.#selection.isActive) {
            this.#selection.end()
        }

        this.#library.moveTitles(slugs, Number(target.dataset.libraryDrop))
    }

    #end() {
        if (this.#drag) {
            this.#mark(null)
            this.#drag = null
            this.#library.singleList?.hold(null)
            this.#library.statusBar.setMoving(false)
        }
    }

    #mark(target) {
        if (this.#drag.target === target) {
            return
        }

        this.#drag.target?.removeAttribute('data-drop-target')
        this.#drag.target = target

        if (target) {
            target.setAttribute('data-drop-target', '')
            this.#library.statusBar.reveal(target)
        }
    }
}
