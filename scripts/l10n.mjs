// SPDX-License-Identifier: AGPL-3.0-or-later
// Writes l10n/<lang>.js and .json from the table below. English is the source language.
import { writeFileSync } from 'node:fs'

const german = {
	'Folder color': 'Ordnerfarbe',
	'Remove color': 'Farbe entfernen',
	'The folder color could not be saved': 'Die Ordnerfarbe konnte nicht gespeichert werden',
	Red: 'Rot',
	Orange: 'Orange',
	Yellow: 'Gelb',
	Green: 'Grün',
	Blue: 'Blau',
	Purple: 'Lila',
	Gray: 'Grau',
	'Folder Colors': 'Ordnerfarben',
}
const plural = 'nplurals=2; plural=(n != 1);'

for (const lang of ['de', 'de_DE']) {
	const body = JSON.stringify(german, null, 4)
	writeFileSync(`l10n/${lang}.json`, JSON.stringify({ translations: german, pluralForm: plural }, null, 4) + '\n')
	writeFileSync(`l10n/${lang}.js`, `OC.L10N.register(\n    "awe_foldercolors",\n    ${body},\n"${plural}");\n`)
}
