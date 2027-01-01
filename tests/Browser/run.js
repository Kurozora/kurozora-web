import { spawn, spawnSync } from 'node:child_process'
import { readdirSync } from 'node:fs'
import net from 'node:net'
import { cpus } from 'node:os'
import { join } from 'node:path'
import { buildAssets } from './build.js'
import { root } from './support/paths.js'

const folder = join(import.meta.dirname, 'checks')
const files = readdirSync(folder)
const jobsAtOnce = Math.min(6, cpus().length)
const timeLimit = 150_000
const phpParts = 4

const freePort = () => new Promise((done) => {
    const server = net.createServer().listen(0, '127.0.0.1', () => {
        const { port } = server.address()
        server.close(() => done(port))
    })
})

const answers = (port) => new Promise((done) => {
    const socket = net.connect(port, '127.0.0.1', () => done(true) && socket.destroy())
    socket.on('error', () => done(false))
})

/** The profile name of the account the tests sign in. */
function findAccount() {
    const script = `require '${join(import.meta.dirname, 'server/boot.php')}'; echo $user->slug;`
    const { status, stdout } = spawnSync('php', ['-r', script], { cwd: root, encoding: 'utf8' })

    if (status !== 0) {
        console.error(stdout.trim())
        process.exit(1)
    }

    return stdout.trim()
}

/** Starts a PHP server that only reads, or one that takes back everything it saves. */
async function startServer(savesChanges) {
    const port = await freePort()
    const options = ['-d', 'memory_limit=512M', '-S', `127.0.0.1:${port}`, join(import.meta.dirname, 'server/router.php')]
    const server = spawn('php', options, {
        cwd: root,
        detached: true,
        stdio: 'ignore',
        env: { ...process.env, PHP_CLI_SERVER_WORKERS: '4', BROWSER_TEST_SAVES: savesChanges ? '1' : '0' },
    })

    while (!await answers(port)) {
        await new Promise((done) => setTimeout(done, 100))
    }

    return { port, stop: () => process.kill(-server.pid) }
}

/** Turns `name:engine:width` into the commands to run. */
function commands(job, engineByDefault) {
    const [name, engine = engineByDefault, width = ''] = job.split(':')

    if (files.includes(`${name}.php`)) {
        return Array.from({ length: phpParts }, (_, index) => ({
            label: `${name} ${index + 1}/${phpParts}`,
            start: () => ['php', [join(folder, `${name}.php`), `${index + 1}/${phpParts}`]],
        }))
    }

    if (!files.includes(`${name}.js`)) {
        throw new Error(`There is no check named "${name}".`)
    }

    return [{
        label: [name, engine, width].filter(Boolean).join(' '),
        start: (port, savingPort) => ['node', [join(folder, `${name}.js`), engine, port, savingPort, width]],
    }]
}

function run({ label, start }, ports) {
    return new Promise((done) => {
        const [program, options] = start(...ports)
        const child = spawn(program, options, { cwd: root, timeout: timeLimit })
        let printed = ''
        child.stdout.on('data', (text) => { printed += text })
        child.stderr.on('data', (text) => { printed += text })
        child.on('close', (code, signal) => {
            const lines = printed.split('\n').filter(Boolean)

            if (signal !== null) {
                lines.push(`FAIL stopped after ${timeLimit / 1000} seconds`)
            }

            const passed = lines.filter((line) => line.startsWith('ok')).length
            console.log(`${code === 0 ? 'ok  ' : 'FAIL'} ${label}: ${passed} passed`)
            lines.filter((line) => !line.startsWith('ok')).forEach((line) => console.log(`     ${line}`))
            done(code === 0)
        })
    })
}

const engineOption = process.argv.find((argument) => argument.startsWith('--engine='))
const engine = engineOption?.slice('--engine='.length) ?? 'firefox'
const names = process.argv.slice(2).filter((argument) => !argument.startsWith('--'))
const every = files.map((file) => file.replace(/\.(js|php)$/, ''))
const waiting = (names.length > 0 ? names : every).flatMap((job) => commands(job, engine))

process.env.BROWSER_TEST_USER = findAccount()
await buildAssets()

const servers = await Promise.all([false, false, false, true].map(startServer))
const [savingServer] = servers.slice(-1)
let areAllGood = true
let count = 0

process.on('SIGINT', () => process.exit(1))
process.on('exit', () => servers.forEach((server) => server.stop()))

await Promise.all(Array.from({ length: jobsAtOnce }, async () => {
    while (waiting.length > 0) {
        const server = servers[count++ % (servers.length - 1)]
        areAllGood = await run(waiting.shift(), [server.port, savingServer.port]) && areAllGood
    }
}))

process.exit(areAllGood ? 0 : 1)
