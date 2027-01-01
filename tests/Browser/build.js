import { execFileSync } from 'node:child_process'
import { existsSync } from 'node:fs'
import { copyFile, mkdir, readFile, symlink, writeFile } from 'node:fs/promises'
import { dirname, join } from 'node:path'
import { build } from 'vite'
import base from '../../vite.config.js'
import { address, assets, certificate, offlinePage, root, worker } from './support/paths.js'

const offlineFolder = join(dirname(offlinePage), '..')

/** Builds the website's assets into `.build/browser-tests`, apart from the ones in `public/build`. */
export async function buildAssets() {
    process.chdir(root)
    makeCertificate()

    await build({ configFile: join(import.meta.dirname, 'vite.config.js'), logLevel: 'error' })
    await buildOfflinePage()
    await buildWorker()
}

function makeCertificate() {
    if (existsSync(certificate.key)) {
        return
    }

    execFileSync('mkdir', ['-p', dirname(certificate.key)])
    execFileSync('openssl', [
        'req', '-x509', '-newkey', 'rsa:2048', '-nodes', '-days', '3650',
        '-subj', `/CN=${new URL(address).host}`,
        '-keyout', certificate.key,
        '-out', certificate.cert,
    ], { stdio: 'ignore' })
}

async function buildOfflinePage() {
    await mkdir(join(offlineFolder, 'public/build'), { recursive: true })
    await copyFile(join(assets, 'manifest.json'), join(offlineFolder, 'public/build/manifest.json'))

    for (const folder of ['resources', 'lang']) {
        if (!existsSync(join(offlineFolder, folder))) {
            await symlink(join(root, folder), join(offlineFolder, folder))
        }
    }

    // The plugin reads and writes below the current folder.
    process.chdir(offlineFolder)

    try {
        await base.plugins.flat(Infinity).find((plugin) => plugin?.name === 'kurozora:offline-html').closeBundle()
    } finally {
        process.chdir(root)
    }
}

async function buildWorker() {
    await build({
        configFile: false,
        root,
        logLevel: 'error',
        publicDir: false,
        define: { 'process.env.NODE_ENV': '"production"' },
        build: {
            minify: false,
            outDir: dirname(worker),
            emptyOutDir: true,
            lib: {
                entry: join(root, 'resources/js/service-worker.js'),
                formats: ['iife'],
                name: 'worker',
                fileName: () => 'service-worker.js',
            },
        },
    })

    const manifest = JSON.parse(await readFile(join(assets, 'manifest.json'), 'utf8'))
    const files = [
        { url: 'offline.html', revision: String(Date.now()) },
        { url: 'images/illustrations/no_signal.webp', revision: '1' },
        { url: `build/${manifest['resources/css/app.css'].file}`, revision: null },
    ]
    const offlineSwitch = `self.addEventListener('message', ({ data }) => {
    if ('isTestOffline' in (data ?? {})) {
        self.isTestOffline = data.isTestOffline
    }
})
Object.defineProperty(WorkerNavigator.prototype, 'onLine', { get: () => !self.isTestOffline });
`
    const script = await readFile(worker, 'utf8')
    await writeFile(worker, offlineSwitch + script.replace('self.__WB_MANIFEST', JSON.stringify(files)))
}
