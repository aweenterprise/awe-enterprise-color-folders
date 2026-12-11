// SPDX-License-Identifier: AGPL-3.0-or-later
import axios from '@nextcloud/axios'
import { emit, subscribe } from '@nextcloud/event-bus'
import { FileType, registerFileAction } from '@nextcloud/files'
import { registerDavProperty } from '@nextcloud/files/dav'
import { translate as t } from '@nextcloud/l10n'
import { generateOcsUrl } from '@nextcloud/router'
import { COLORS } from './colors.js'
import { COLOR_ATTRIBUTE, remember, watchFilePicker } from './paint.js'

const EDITABLE_ATTRIBUTE = 'awe-foldercolors-editable'
const MENU_ID = 'awe-foldercolors'
const FOLDER_PATH = 'M10,4H4C2.89,4 2,4.89 2,6V18A2,2 0 0,0 4,20H20A2,2 0 0,0 22,18V8C22,6.89 21.1,6 20,6H12L10,4Z'
const FOLDER_OUTLINE_PATH = 'M20,18H4V8H20M20,6H12L10,4H4C2.89,4 2,4.89 2,6V18A2,2 0 0,0 4,20H20A2,2 0 0,0 22,18V8C22,6.89 21.1,6 20,6Z'

const icon = (path, hex) => `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="${path}"${hex ? ` style="fill:${hex}"` : ''}/></svg>`

registerDavProperty(`nc:${COLOR_ATTRIBUTE}`)
registerDavProperty(`nc:${EDITABLE_ATTRIBUTE}`)

if (document.body) {
	watchFilePicker()
} else {
	document.addEventListener('DOMContentLoaded', watchFilePicker)
}

subscribe('files:list:updated', ({ folder, contents }) => {
	remember(folder)
	contents?.forEach(remember)
})
subscribe('files:node:created', remember)
subscribe('files:node:updated', remember)

/** The server decides who may edit, it also checks again when saving */
function canEdit({ nodes }) {
	const node = nodes.length === 1 ? nodes[0] : null
	return node?.type === FileType.Folder
		&& String(node.attributes?.[EDITABLE_ATTRIBUTE]) === '1'
}

async function save(node, color) {
	const url = generateOcsUrl('apps/awe_foldercolors/api/v1/folders/{fileId}', { fileId: node.fileid })
	try {
		if (color) {
			await axios.put(url, { color })
		} else {
			await axios.delete(url)
		}
	} catch (error) {
		console.error('awe_foldercolors: could not save the folder color', error)
		window.OCP?.Toast?.error(t('awe_foldercolors', 'The folder color could not be saved'))
		return false
	}
	node.attributes[COLOR_ATTRIBUTE] = color
	remember(node)
	emit('files:node:updated', node)
	// null: no additional success message
	return null
}

registerFileAction({
	id: MENU_ID,
	order: 55,
	displayName: () => t('awe_foldercolors', 'Folder color'),
	iconSvgInline: () => icon(FOLDER_PATH),
	enabled(context) {
		// called for every row that gets rendered, also in views that load files on their own
		context.nodes.forEach(remember)
		return canEdit(context)
	},
	// only opens the submenu
	exec: async () => null,
})

COLORS.forEach(({ id, hex, label }, index) => {
	registerFileAction({
		id: `${MENU_ID}-${id}`,
		parent: MENU_ID,
		order: 56 + index,
		displayName: ({ nodes }) => nodes[0]?.attributes?.[COLOR_ATTRIBUTE] === id ? `${label()} ✓` : label(),
		iconSvgInline: () => icon(FOLDER_PATH, hex),
		enabled: canEdit,
		exec: ({ nodes }) => save(nodes[0], id),
	})
})

registerFileAction({
	id: `${MENU_ID}-remove`,
	parent: MENU_ID,
	order: 56 + COLORS.length,
	displayName: () => t('awe_foldercolors', 'Remove color'),
	iconSvgInline: () => icon(FOLDER_OUTLINE_PATH),
	enabled: (context) => canEdit(context) && Boolean(context.nodes[0].attributes?.[COLOR_ATTRIBUTE]),
	exec: ({ nodes }) => save(nodes[0], ''),
})
