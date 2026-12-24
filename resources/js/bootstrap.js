/**
 * Load custom extensions.
 */
import './extensions/index'
/**
 * Lazyloads images, iframes, and other embedded resources.
 */
import 'lazysizes'
import 'lazysizes/plugins/parent-fit/ls.parent-fit'

/**
 * Toggles the page viewport between zoom-locked and pinch-zoomable.
 */
window.allowZoom = function (allow) {
    const meta = document.getElementById('app-viewport')

    if (!meta) {
        return
    }

    meta.setAttribute(
        'content',
        allow
            ? 'width=device-width, initial-scale=1, viewport-fit=cover'
            : 'width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, viewport-fit=cover'
    )
}
