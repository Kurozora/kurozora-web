(function() {
    initializeGlyphsDatabase()

    function initializeGlyphsDatabase() {
        let request = indexedDB.open('glyphs', 1)

        request.onupgradeneeded = function(event) {
            let glyphsDB = event.target.result
            glyphsDB.createObjectStore('glyphData', { keyPath: 'token' })
        }

        request.onsuccess = function(event) {
            window.glyphsDB = event.target.result
            window.dispatchEvent(new Event('glyphsdbloaded'))
        }.bind(this)

        request.onerror = function(event) {
            console.error('Error opening IndexedDB for glyphs database:', event.target.error)
        }
    }
})()
