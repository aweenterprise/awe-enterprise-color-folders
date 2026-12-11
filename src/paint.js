// SPDX-License-Identifier: AGPL-3.0-or-later
//
// Colors the folder icons of the file list (list and grid view) and of the
// "move or copy" dialog with one generated style sheet. This survives the list
// re-using rows while scrolling.
import { COLORS } from './colors.js'

export const COLOR_ATTRIBUTE = 'awe-foldercolors-color'

const PICKER_ROW = 'tr.file-picker__row[data-filename]'
const PICKER_ATTRIBUTE = 'data-awe-foldercolor'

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
		selectors.push(`tr.file-picker__row[${PICKER_ATTRIBUTE}="${id}"] .folder-icon`)
		return `${selectors.join(',\n')} { color: ${hex} !important; }`
	}).join('\n')
}

/**
 * The rows of the file picker carry no file id in the DOM, so the node of each
 * row is looked up in the Vue component tree. If Vue ever changes this, the
 * dialog simply keeps the default folder color.
 */
function findPickerNodes() {
	const nodes = new Map()
	const walk = (vnode) => {
		if (Array.isArray(vnode)) {
			vnode.forEach(walk)
			return
		}
		if (!vnode || typeof vnode !== 'object') {
			return
		}
		const component = vnode.component
		if (component) {
			const element = component.subTree?.el
			if (component.props?.node && element?.matches?.(PICKER_ROW)) {
				nodes.set(element, component.props.node)
			}
			walk(component.subTree)
		}
		walk(vnode.suspense?.activeBranch)
		if (Array.isArray(vnode.children)) {
			walk(vnode.children)
		}
	}
	// every Vue app remembers what it rendered on the element it is mounted on
	for (const element of document.querySelectorAll('body *')) {
		if (element.__vue_app__) {
			walk(element._vnode)
		}
	}
	return nodes
}

function markPickerRows() {
	const nodes = findPickerNodes()
	for (const row of document.querySelectorAll(PICKER_ROW)) {
		const node = nodes.get(row)
		const color = node?.attributes?.[COLOR_ATTRIBUTE] ?? colorByFileId.get(Number(node?.fileid)) ?? ''
		if ((row.getAttribute(PICKER_ATTRIBUTE) ?? '') !== color) {
			row.setAttribute(PICKER_ATTRIBUTE, color)
		}
	}
}

/** The file picker is added to the page on demand, so watch for its rows */
export function watchFilePicker() {
	let pending = false
	new MutationObserver(() => {
		if (pending) {
			return
		}
		pending = true
		requestAnimationFrame(() => {
			pending = false
			if (document.querySelector(PICKER_ROW)) {
				if (!style) {
					paint()
				}
				markPickerRows()
			}
		})
	}).observe(document.body, { childList: true, subtree: true, attributes: true, attributeFilter: ['data-filename'] })
}
