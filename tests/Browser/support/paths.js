import { join, resolve } from 'node:path'

export const address = 'https://kurozora.test'

export const artworkHost = 'cdn.kurozora.test'

export const root = resolve(import.meta.dirname, '../../..')

export const output = join(root, '.build/browser-tests')

export const assets = join(output, 'assets')

export const worker = join(output, 'worker/service-worker.js')

export const offlinePage = join(output, 'offline-page/public/offline.html')

export const certificate = { cert: join(output, 'certificate/cert.pem'), key: join(output, 'certificate/key.pem') }

export const screenshots = join(output, 'screenshots')

export const placeholderImage = join(root, 'public/images/illustrations/no_signal.webp')
