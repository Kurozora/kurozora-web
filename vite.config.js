import { defineConfig } from 'vite'
import laravel from 'laravel-vite-plugin'
import { VitePWA } from 'vite-plugin-pwa'
import { copyFile, access, unlink, readdir, readFile, writeFile } from 'node:fs/promises'
import { resolve } from 'node:path'

function minifyHtml(html) {
    return html
        .replace(/<!--[\s\S]*?-->/g, '')
        .replace(/>\s+</g, '><')
        .replace(/\s{2,}/g, ' ')
        .trim()
}

async function offlineTexts() {
    const keys = { title: 'You\'re Offline', message: 'Connect to the internet to see this.', retry: 'Try Again', library: 'Library' }
    const files = (await readdir(resolve('lang'))).filter((file) => file.endsWith('.json'))
    const texts = await Promise.all(files.map(async (file) => {
        const translations = JSON.parse(await readFile(resolve('lang', file), 'utf8'))

        return [file.slice(0, -5), Object.fromEntries(Object.entries(keys).map(([name, key]) => [name, translations[key] ?? key]))]
    }))

    return JSON.stringify(Object.fromEntries(texts)).replaceAll('<', '\\u003c')
}

function generateOfflineHtml() {
    return {
        name: 'kurozora:offline-html',
        apply: 'build',
        async closeBundle() {
            const manifestPath = resolve('public/build/manifest.json')
            const sourcePath = resolve('resources/offline.html')
            const outputPath = resolve('public/offline.html')

            try {
                await access(manifestPath)
            } catch {
                return
            }

            const manifest = JSON.parse(await readFile(manifestPath, 'utf8'))
            const appCss = manifest['resources/css/app.css']?.file
            if (!appCss) return

            const source = await readFile(sourcePath, 'utf8')
            const savedThemeScript = await readFile(resolve('resources/views/components/saved-theme.blade.php'), 'utf8')
            const texts = await offlineTexts()
            const output = minifyHtml(source
                .replaceAll('__APP_CSS__', `/build/${appCss}`)
                .replaceAll('__SAVED_THEME_SCRIPT__', () => savedThemeScript)
                .replaceAll('__OFFLINE_TEXTS__', () => texts))
            await writeFile(outputPath, output)
        },
    }
}

function generateIconSprite() {
    const sets = [
        ['symbols', ''],
        ['brands', 'brands-'],
        ['badges', 'badges-'],
    ]

    function symbolFor(name, source) {
        const root = source.match(/<svg\b([^>]*)>([\s\S]*)<\/svg>/)
        if (!root) return null

        const viewBox = root[1].match(/viewBox="([^"]*)"/)
        if (!viewBox) return null

        const inner = root[2]
            .replace(/\bid="([^"]+)"/g, (_, id) => `id="${name}__${id}"`)
            .replace(/url\(#([^)]+)\)/g, (_, id) => `url(#${name}__${id})`)
            .replace(/\b(xlink:href|href)="#([^"]+)"/g, (_, attribute, id) => `${attribute}="#${name}__${id}"`)
            .trim()

        return `<symbol id="${name}" viewBox="${viewBox[1]}">${inner}</symbol>`
    }

    let isBuild = false

    return {
        name: 'kurozora:icon-sprite',
        configResolved(config) {
            isBuild = config.command === 'build'
        },
        async buildStart() {
            const symbols = new Map()

            for (const [directory, prefix] of sets) {
                const source = resolve('public/images', directory)

                let entries
                try {
                    entries = await readdir(source)
                } catch {
                    continue
                }

                for (const entry of entries.filter((entry) => entry.endsWith('.svg'))) {
                    const name = prefix + entry.slice(0, -4)
                    const symbol = symbolFor(name, await readFile(resolve(source, entry), 'utf8'))

                    if (symbol) symbols.set(name, symbol)
                }
            }

            const sprite = '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink">'
                + [...symbols.keys()].sort().map((name) => symbols.get(name)).join('')
                + '</svg>'

            await writeFile(resolve('public/images/sprite.svg'), sprite)

            if (isBuild) {
                this.emitFile({ type: 'asset', name: 'sprite.svg', originalFileName: 'public/images/sprite.svg', source: sprite })
            }
        },
    }
}

function relocateServiceWorker() {
    const files = ['service-worker.js', 'service-worker.js.map']

    return {
        name: 'kurozora:relocate-sw',
        apply: 'build',
        enforce: 'post',
        async closeBundle() {
            for (const name of files) {
                const from = resolve('public/build', name)
                const to = resolve('public', name)

                try {
                    await access(from)
                } catch {
                    continue
                }

                await copyFile(from, to)
                await unlink(from)
            }
        },
    }
}

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/api-docs.css',
                'resources/css/app.css',
                'resources/css/chat.css',
                'resources/css/episode.css',
                'resources/css/library.css',
                'resources/css/trailer.css',
                'resources/css/watch.css',
                'resources/js/app.js',
                'resources/js/apple-identity-callback.js',
                'resources/js/apple-identity.js',
                'resources/js/charts.js',
                'resources/js/chat.js',
                'resources/js/column-chart.js',
                'resources/js/compare.js',
                'resources/js/db.js',
                'resources/js/debug.js',
                'resources/js/dropdown.js',
                'resources/js/emoji.js',
                'resources/js/episode.js',
                'resources/js/feed.js',
                'resources/js/gif.js',
                'resources/js/glyphs-db.js',
                'resources/js/history.js',
                'resources/js/identity-confirmation.js',
                'resources/js/image-picker.js',
                'resources/js/journal.js',
                'resources/js/leaderboard.js',
                'resources/js/library-embed.js',
                'resources/js/library.js',
                'resources/js/listen.js',
                'resources/js/livewire.js',
                'resources/js/lyrics-editor.js',
                'resources/js/lyrics.js',
                'resources/js/markdown.js',
                'resources/js/museum.js',
                'resources/js/notice.js',
                'resources/js/online-now.js',
                'resources/js/passkeys.js',
                'resources/js/recap-share.js',
                'resources/js/room.js',
                'resources/js/sessions-map.js',
                'resources/js/settings.js',
                'resources/js/submenu.js',
                'resources/js/theme-creator.js',
                'resources/js/title-editor.js',
                'resources/js/user-actions.js',
                'resources/js/trailer-hero.js',
                'resources/js/watch.js',
                'resources/js/worker.js',
            ],
            refresh: true,
        }),
        generateIconSprite(),
        generateOfflineHtml(),
        VitePWA({
            strategies: 'injectManifest',
            srcDir: 'resources/js',
            filename: 'service-worker.js',
            injectRegister: false,
            manifest: false,
            injectManifest: {
                globDirectory: 'public',
                globPatterns: [
                    'offline.html',
                    'images/illustrations/no_signal.webp',
                    'build/assets/*.css',
                ],
                maximumFileSizeToCacheInBytes: 5 * 1024 * 1024,
            },
            devOptions: {
                enabled: false,
                type: 'module',
            },
        }),
        relocateServiceWorker(),
    ],
    build: {
        sourcemap: true,
    },
})
