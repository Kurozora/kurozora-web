import {matchPrecache, precacheAndRoute} from 'workbox-precaching'
import {registerRoute, setCatchHandler} from 'workbox-routing'
import {NetworkFirst} from 'workbox-strategies'
import LibraryOfflineStore from './helpers/library/LibraryOfflineStore'
import LibraryOutbox from './helpers/library/LibraryOutbox'

const LIBRARY_SYNC = 'library-sync'
const CACHE_VERSION = 'v1'
const CACHE_NAME = 'general-cache-' + CACHE_VERSION
const OFFLINE_URL = '/offline.html'

precacheAndRoute(self.__WB_MANIFEST)

// Don't intercept these endpoints
const exemptEndpoints = [
    '/accounts/',
    '/embed/',
    '/forgot-password',
    '/me/library',
    '/merge-library',
    '/reset-password',
    '/sign-in',
    '/sign-out',
    '/sign-up',
    '/siwa',
    '/titles',
    '/two-factor-authentication',
]

// Network-first, fall back to the saved library and the runtime cache when the network is unavailable
registerRoute(
    ({ url, request }) =>
        url.origin === self.location.origin
        && !request.headers.has(LibraryOfflineStore.storingHeader)
        && !exemptEndpoints.some(path => url.pathname.includes(path)),
    new NetworkFirst({
        cacheName: CACHE_NAME,
        plugins: [{
            cachedResponseWillBeUsed: async ({ request, cachedResponse }) => await LibraryOfflineStore.page(request) ?? cachedResponse,
        }],
    })
)

// Saved artwork replaces the images of the library while offline
registerRoute(
    ({ url, request }) =>
        url.origin !== self.location.origin
        && request.destination === 'image'
        && !self.navigator.onLine,
    async ({ request }) => await LibraryOfflineStore.image(request) ?? fetch(request)
)

// When network and cache both miss, serve the precached offline page for navigations
setCatchHandler(async ({ request }) => {
    if (request.destination === 'document') {
        const offline = await matchPrecache(OFFLINE_URL)
        if (offline) return offline
    }
    return Response.error()
})

// Activate the new worker as soon as it is installed, replacing the previous version
self.addEventListener('install', () => {
    self.skipWaiting()
})

self.addEventListener('activate', (event) => {
    event.waitUntil(self.clients.claim())
})

self.addEventListener('message', (event) => {
    if (event.data && event.data.type === 'SKIP_WAITING') {
        self.skipWaiting()
    }
})

self.addEventListener('sync', (event) => {
    if (event.tag === LIBRARY_SYNC) {
        event.waitUntil(self.navigator.locks.request(LIBRARY_SYNC, sendLibraryChanges))
    }
})

async function sendLibraryChanges() {
    const outbox = new LibraryOutbox()

    for (const account of await outbox.accounts()) {
        await outbox.send(account, { isForced: true, keepsRefused: true })
    }

    if ((await outbox.accounts()).length > 0) {
        throw new Error('Some library changes are still waiting.')
    }
}

// Release reminders
self.addEventListener('push', (event) => {
    if (!event.data) {
        return
    }

    const { title, ...options } = event.data.json()

    event.waitUntil(self.registration.showNotification(title, options))
})

self.addEventListener('notificationclick', (event) => {
    const url = event.notification.data?.url

    event.notification.close()

    if (url) {
        event.waitUntil(showNotificationPage(url))
    }
})

// Shows the page in the open window
async function showNotificationPage(url) {
    const [windowClient] = await self.clients.matchAll({ type: 'window' })

    if (!windowClient) {
        await self.clients.openWindow(url)
        return
    }

    try {
        const focusedClient = await windowClient.focus()
        await focusedClient.navigate(url)
    } catch (error) {
        console.error('Showing the notification page in the open window failed:', error)
        await self.clients.openWindow(url)
    }
}
