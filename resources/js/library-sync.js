import LibraryOffline from './helpers/library/LibraryOffline'
import LibrarySync from './helpers/library/LibrarySync'
import LibrarySyncLabels from './helpers/library/LibrarySyncLabels'
import OfflineControls from './helpers/offline-controls'

window.librarySync = new LibrarySync()
new LibrarySyncLabels(window.librarySync)
new LibraryOffline(window.librarySync)
new OfflineControls()
