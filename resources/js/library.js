import LibraryManager from './helpers/library/LibraryManager'

const start = () => new LibraryManager(window.settings, window.paginationManager)

if (window.settings && window.paginationManager && window.librarySync && window.Livewire) {
    start()
} else {
    document.addEventListener('livewire:init', start, { once: true })
}
