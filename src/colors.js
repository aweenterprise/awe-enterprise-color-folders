// SPDX-License-Identifier: AGPL-3.0-or-later
import { translate as t } from '@nextcloud/l10n'

// Ids must match ColorService::COLORS
export const COLORS = [
	{ id: 'red', hex: '#e5484d', label: () => t('awe_foldercolors', 'Red') },
	{ id: 'orange', hex: '#f47c20', label: () => t('awe_foldercolors', 'Orange') },
	{ id: 'yellow', hex: '#e9b900', label: () => t('awe_foldercolors', 'Yellow') },
	{ id: 'green', hex: '#30a14e', label: () => t('awe_foldercolors', 'Green') },
	{ id: 'blue', hex: '#2b7de0', label: () => t('awe_foldercolors', 'Blue') },
	{ id: 'purple', hex: '#9250c8', label: () => t('awe_foldercolors', 'Purple') },
	{ id: 'gray', hex: '#8b8d91', label: () => t('awe_foldercolors', 'Gray') },
]
