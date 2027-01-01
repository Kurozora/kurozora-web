import './echo'
import './bootstrap'
import './section-refresh'
import './pagination'
import './search-bar'
import './dialog'
import './alert'
import './unsaved-changes'
import './subscription-sheet'
import './nav-notification'
import './navigation'
import './sidebar'
import './library-copies'
import './page-header'
import './scroll-edge'
import './segmented-controls'
import './back-navigation'
import './search'
import './share'
import './recap-post'
import './glyph-picker'
import './minigames/kotodama'

document.addEventListener('livewire:init', () => {
    Livewire.hook('request', ({ options }) => {
        const socketId = options.headers?.['X-Socket-ID']

        if (!socketId || socketId === 'undefined' || socketId === 'null') {
            delete options.headers['X-Socket-ID']
        }
    })

    Livewire.hook('request', ({ fail }) => {
        fail(({ status, preventDefault }) => {
            if (status === 419) {
                location.reload()
                preventDefault()
            }
        })
    })
})
