// Builds build/qrdecoder.tar.gz for the Nextcloud app store.
// Works on Windows 11 (built-in tar), Linux and macOS.
import { cpSync, existsSync, mkdirSync, rmSync } from 'node:fs'
import { execFileSync } from 'node:child_process'
import { dirname, join } from 'node:path'
import { fileURLToPath } from 'node:url'

const root = join(dirname(fileURLToPath(import.meta.url)), '..')
const build = join(root, 'build')
const stage = join(build, 'qrdecoder')

// Only these go into the release; sources, node_modules etc. stay out.
const include = ['appinfo', 'lib', 'js', 'img', 'README.md', 'LICENSE', 'CHANGELOG.md']

if (!existsSync(join(root, 'js', 'qrdecoder-main.js'))) {
	throw new Error('js/qrdecoder-main.js is missing. Run "npm run build" first.')
}

rmSync(build, { recursive: true, force: true })
mkdirSync(stage, { recursive: true })
for (const item of include) {
	const from = join(root, item)
	if (existsSync(from)) {
		cpSync(from, join(stage, item), { recursive: true })
	}
}

const tarball = join(build, 'qrdecoder.tar.gz')
execFileSync('tar', ['-czf', tarball, '-C', build, 'qrdecoder'], { stdio: 'inherit' })
console.log(`Created ${tarball}`)
