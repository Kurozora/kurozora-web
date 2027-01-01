import { createReadStream, existsSync, readFileSync, statSync } from 'node:fs'
import http from 'node:http'
import https from 'node:https'
import net from 'node:net'
import { extname, join } from 'node:path'
import { address, artworkHost, assets, certificate, offlinePage, root, worker } from './paths.js'

const types = {
    css: 'text/css',
    gif: 'image/gif',
    html: 'text/html; charset=utf-8',
    ico: 'image/x-icon',
    jpg: 'image/jpeg',
    js: 'text/javascript',
    json: 'application/json',
    png: 'image/png',
    svg: 'image/svg+xml',
    webp: 'image/webp',
    woff2: 'font/woff2',
}

/** Where artwork comes from, in the cloud or in the local storage folder. */
const artworkAddresses = /cdn\.kurozora\.app|kurozora\.test\\?\/storage(?=\\?\/)/g

const listen = (server) => new Promise((done) => server.listen(0, '127.0.0.1', () => done(server.address().port)))

const isFile = (path) => existsSync(path) && statSync(path).isFile()

/** The website as a test browser reaches it. */
export class Site {
    requests = []
    problems = []
    failedRequests = []
    isGuest = false

    /** The handler that may answer a request before the server. */
    intercept = null

    /** The handler that answers requests for artwork. */
    artwork = null

    #phpPort
    #server
    #proxy
    #sockets = new Set()
    #isOffline = false

    constructor(phpPort, isGuest) {
        this.#phpPort = phpPort
        this.isGuest = isGuest
    }

    async start() {
        const keys = { cert: readFileSync(certificate.cert), key: readFileSync(certificate.key) }
        this.#server = https.createServer(keys, (request, response) => this.#answer(request, response))
        const sitePort = await listen(this.#server)

        this.#proxy = http.createServer((request, response) => response.writeHead(502).end())
        this.#proxy.on('connect', (request, socket, head) => this.#connect(request, socket, head, sitePort))

        return `http://127.0.0.1:${await listen(this.#proxy)}`
    }

    stop() {
        this.#dropConnections()
        this.#proxy.close()
        this.#server.close()
        this.#server.closeAllConnections()
    }

    set isOffline(isOffline) {
        this.#isOffline = isOffline

        if (isOffline) {
            this.#dropConnections()
        }
    }

    #dropConnections() {
        this.#sockets.forEach((socket) => socket.destroy())
    }

    #connect(request, socket, head, sitePort) {
        if (this.#isOffline) {
            socket.destroy()
            return
        }

        const [host, port] = request.url.split(':')
        const isLocal = host === new URL(address).host || (this.artwork !== null && host === artworkHost)
        const target = net.connect(isLocal ? sitePort : Number(port), isLocal ? '127.0.0.1' : host, () => {
            socket.write('HTTP/1.1 200 OK\r\n\r\n')
            target.write(head)
            target.pipe(socket)
            socket.pipe(target)
        })

        this.#sockets.add(socket)
        socket.on('close', () => {
            this.#sockets.delete(socket)
            target.destroy()
        })
        socket.on('error', () => target.destroy())
        target.on('error', () => socket.destroy())
    }

    async #answer(request, response) {
        const url = new URL(request.url, address)

        if (request.headers.host === artworkHost) {
            this.artwork(request, response)
            return
        }

        const file = this.#file(url.pathname)

        if (file !== null) {
            this.#sendFile(response, file, url.pathname.startsWith('/build/'))
            return
        }

        const chunks = []
        for await (const chunk of request) {
            chunks.push(chunk)
        }
        const body = Buffer.concat(chunks)

        if (this.intercept !== null && await this.intercept(request, response, body.toString(), url)) {
            return
        }

        this.#forward(request, response, body)
    }

    #file(pathname) {
        if (pathname === '/service-worker.js') {
            return worker
        }

        if (pathname === '/offline.html') {
            return offlinePage
        }

        if (pathname.startsWith('/build/')) {
            return join(assets, pathname.slice('/build/'.length))
        }

        const publicFile = join(root, 'public', decodeURIComponent(pathname))
        return pathname !== '/' && isFile(publicFile) ? publicFile : null
    }

    #sendFile(response, file, isPermanent) {
        if (!isFile(file)) {
            response.writeHead(404).end()
            return
        }

        response.writeHead(200, {
            'Content-Type': types[extname(file).slice(1)] ?? 'application/octet-stream',
            'Cache-Control': isPermanent ? 'public, max-age=31536000, immutable' : 'public, max-age=3600',
        })
        createReadStream(file).pipe(response)
    }

    #forward(request, response, body) {
        const headers = { ...request.headers, ...(this.isGuest ? { 'x-test-guest': '1' } : {}) }
        delete headers['accept-encoding']
        delete headers.host

        const options = { host: '127.0.0.1', port: this.#phpPort, path: request.url, method: request.method, headers }
        const forwarded = http.request(options, async (answer) => {
            const chunks = []
            for await (const chunk of answer) {
                chunks.push(chunk)
            }

            this.#finish(request, response, answer, Buffer.concat(chunks))
        })
        forwarded.on('error', () => response.writeHead(502).end())
        forwarded.end(body)
    }

    #finish(request, response, answer, received) {
        const body = this.artwork === null
            ? received
            : Buffer.from(received.toString().replaceAll(artworkAddresses, artworkHost))
        const headers = { ...answer.headers, 'content-length': body.length }
        delete headers['transfer-encoding']
        delete headers.connection

        this.requests.push(`${request.method} ${request.url} ${answer.statusCode}`)

        if (answer.statusCode >= 400) {
            this.problems.push(`${answer.statusCode} ${request.url} ${headers['x-test-error'] ?? ''}`)
        }

        response.writeHead(answer.statusCode, headers).end(body)
    }
}
