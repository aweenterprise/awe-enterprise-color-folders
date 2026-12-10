// SPDX-License-Identifier: AGPL-3.0-or-later
//
// Colors the folder icons of the file list (list and grid view) with one
// generated style sheet. This survives the list re-using rows while scrolling.
import { COLORS } from './colors.js'

export const COLOR_ATTRIBUTE = 'awe-foldercolors-color'

const colorByFileId = new Map()
let style = null
let scheduled = false

/** Take over the color of a node as delivered by the server */
export function remember(node) {
	const color = node?.attributes?.[COLOR_ATTRIBUTE]
	const fileId = Number(node?.fileid)
	// undefined: this node was loaded without our property, so we know nothing
	if (color === undefined || !Number.isInteger(fileId) || fileId <= 0) {
		return
	}
	if ((colorByFileId.get(fileId) ?? '') === color) {
		return
	}
	if (color) {
		colorByFileId.set(fileId, color)
	} else {
		colorByFileId.delete(fileId)
	}
	schedule()
}

function schedule() {
	if (!scheduled) {
		scheduled = true
		queueMicrotask(paint)
	}
}

function paint() {
	scheduled = false
	if (!style) {
		style = document.createElement('style')
		style.id = 'awe-foldercolors'
		document.head.appendChild(style)
	}
	style.textContent = COLORS.map(({ id, hex }) => {
		const selectors = []
		for (const [fileId, color] of colorByFileId) {
			if (color === id) {
				const row = `[data-cy-files-list-row-fileid="${fileId}"] .files-list__row-icon`
				selectors.push(`${row} > .folder-icon`, `${row} > .folder-open-icon`)
			}
		}
		return selectors.length ? `${selectors.join(',\n')} { color: ${hex} !important; }` : ''
	}).filter(Boolean).join('\n')
}
