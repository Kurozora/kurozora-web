import base from '../../vite.config.js'
import { assets, root } from './support/paths.js'

const skippedPlugins = ['kurozora:offline-html', 'kurozora:relocate-sw']
const plugins = base.plugins.flat(Infinity).filter((plugin) => {
    return plugin && !skippedPlugins.includes(plugin.name) && !plugin.name.startsWith('vite-plugin-pwa')
})

const start = 'this.open.start()\n'
const hook = `window.testLibrary = {
            get copy() { return this.pages.copy },
            get list() { return this.pages.open },
            pages: this,
            library: this.library,
        }
        `

export default {
    ...base,
    root,
    plugins: [
        {
            name: 'browser-tests:library',
            enforce: 'pre',
            transform(code, id) {
                if (!id.endsWith('LibraryPages.js')) {
                    return null
                }

                if (!code.includes(start)) {
                    this.error(`The library checks need "${start.trim()}" in LibraryPages.js.`)
                }

                return code.replace(start, hook + start)
            },
        },
        ...plugins,
    ],
    build: { ...base.build, sourcemap: false, outDir: assets, emptyOutDir: true },
}
