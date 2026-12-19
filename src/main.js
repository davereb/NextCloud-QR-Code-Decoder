/**
 * QR Code Decoder: adds a "QR code" tab to the Files sidebar.
 * Decoding happens on the Nextcloud server; see lib/Service/DecodeService.php.
 */
import { getSidebar } from '@nextcloud/files'
import axios from '@nextcloud/axios'
import { generateUrl } from '@nextcloud/router'
import { t } from '@nextcloud/l10n'

const APP_ID = 'qrdecoder'
const TAG_NAME = 'qrdecoder-files_sidebar_tab'

// Material Design Icons "qrcode" (Apache-2.0)
const ICON = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path fill="currentColor" d="M3,11H5V13H3V11M11,5H13V9H11V5M9,11H13V15H11V13H9V11M15,11H17V13H19V11H21V13H19V15H21V19H19V21H17V19H13V21H11V17H15V15H17V13H15V11M19,19V15H17V19H19M15,3H21V9H15V3M17,5V7H19V5H17M3,3H9V9H3V3M5,5V7H7V5H5M3,15H9V21H3V15M5,17V19H7V17H5Z"/></svg>'

const isSupported = (mime) => typeof mime === 'string'
	&& mime.startsWith('image/')
	&& mime !== 'image/svg+xml'

const isUrl = (text) => /^https?:\/\/\S+$/i.test(text.trim())

class QrDecoderTab extends HTMLElement {
	#node = null
	#active = undefined
	#loadedFor = null
	#requestId = 0

	// Properties set by the Files sidebar
	get node() { return this.#node }
	set node(value) { this.#node = value; this.#maybeLoad() }

	get active() { return this.#active }
	set active(value) { this.#active = Boolean(value); this.#maybeLoad() }

	folder = null
	view = null

	connectedCallback() {
		this.#maybeLoad()
	}

	#maybeLoad() {
		// Only decode when the tab is visible (or if the sidebar never tells us).
		if (!this.isConnected || !this.#node || this.#active === false) {
			return
		}
		const fileId = this.#node.fileid
		if (fileId === this.#loadedFor) {
			return
		}
		this.#loadedFor = fileId
		this.#load(fileId)
	}

	async #load(fileId) {
		const requestId = ++this.#requestId
		this.#renderMessage(t(APP_ID, 'Looking for QR codes…'))
		try {
			const { data } = await axios.get(generateUrl('/apps/qrdecoder/decode/{fileId}', { fileId }))
			if (requestId === this.#requestId) {
				this.#renderCodes(data.codes ?? [])
			}
		} catch (error) {
			if (requestId === this.#requestId) {
				this.#loadedFor = null // allow a retry next time the tab opens
				this.#renderMessage(error?.response?.data?.error ?? t(APP_ID, 'Decoding failed'), true)
			}
		}
	}

	#renderMessage(text, isError = false) {
		const p = document.createElement('p')
		p.className = isError ? 'qrdecoder-message qrdecoder-error' : 'qrdecoder-message'
		p.textContent = text
		this.replaceChildren(this.#style(), p)
	}

	#renderCodes(codes) {
		if (codes.length === 0) {
			this.#renderMessage(t(APP_ID, 'No QR code found in this image.'))
			return
		}

		const list = document.createElement('ul')
		list.className = 'qrdecoder-list'
		codes.forEach((code, index) => {
			const item = document.createElement('li')

			const heading = document.createElement('h3')
			heading.textContent = codes.length > 1
				? t(APP_ID, 'QR code {number}', { number: index + 1 })
				: t(APP_ID, 'QR code')
			item.append(heading)

			if (code.encoding === 'base64') {
				const note = document.createElement('p')
				note.className = 'qrdecoder-note'
				note.textContent = t(APP_ID, 'Binary data, shown as base64')
				item.append(note)
			}

			const pre = document.createElement('pre')
			pre.textContent = code.data
			item.append(pre)

			const actions = document.createElement('div')
			actions.className = 'qrdecoder-actions'

			const copy = document.createElement('button')
			copy.type = 'button'
			copy.textContent = t(APP_ID, 'Copy')
			copy.addEventListener('click', async () => {
				try {
					await navigator.clipboard.writeText(code.data)
					copy.textContent = t(APP_ID, 'Copied')
				} catch {
					copy.textContent = t(APP_ID, 'Copy failed')
				}
				setTimeout(() => { copy.textContent = t(APP_ID, 'Copy') }, 2000)
			})
			actions.append(copy)

			if (code.encoding === 'text' && isUrl(code.data)) {
				const link = document.createElement('a')
				link.href = code.data.trim()
				link.target = '_blank'
				link.rel = 'noopener noreferrer'
				link.className = 'button'
				link.textContent = t(APP_ID, 'Open link')
				actions.append(link)
			}

			item.append(actions)
			list.append(item)
		})

		this.replaceChildren(this.#style(), list)
	}

	#style() {
		const style = document.createElement('style')
		style.textContent = `
			${TAG_NAME} { display: block; padding: 8px 0; }
			${TAG_NAME} .qrdecoder-message { color: var(--color-text-maxcontrast); }
			${TAG_NAME} .qrdecoder-error { color: var(--color-error-text, var(--color-error)); }
			${TAG_NAME} .qrdecoder-list { list-style: none; margin: 0; padding: 0; }
			${TAG_NAME} .qrdecoder-list li + li { margin-top: 16px; }
			${TAG_NAME} h3 { font-weight: bold; margin: 0 0 4px; }
			${TAG_NAME} .qrdecoder-note { color: var(--color-text-maxcontrast); font-size: 0.9em; margin: 0 0 4px; }
			${TAG_NAME} pre {
				white-space: pre-wrap; word-break: break-word; user-select: text;
				background: var(--color-background-dark); border-radius: var(--border-radius);
				padding: 8px; margin: 0; max-height: 300px; overflow: auto;
			}
			${TAG_NAME} .qrdecoder-actions { display: flex; gap: 8px; margin-top: 8px; }
		`
		return style
	}
}

if (!customElements.get(TAG_NAME)) {
	customElements.define(TAG_NAME, QrDecoderTab)
}

getSidebar().registerTab({
	id: APP_ID,
	displayName: t(APP_ID, 'QR code'),
	iconSvgInline: ICON,
	order: 90,
	tagName: TAG_NAME,
	enabled({ node }) {
		return isSupported(node?.mime)
	},
})
