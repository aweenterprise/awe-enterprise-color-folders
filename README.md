# Folder Colors by Awe-Enterprise.de

Give your folders a color, so you and your team find the right one at a glance. Right-click a folder in Files, pick a color, done.

![Folders in different colors in grid view](screenshots/grid-view.jpg)

![Menu for choosing a folder color](screenshots/color-menu.jpg)

![Colored folders in list view](screenshots/list-view.jpg)

Made by [Awe-Enterprise.de](https://awe-enterprise.de) in Düsseldorf. We automate everyday processes for small and medium-sized businesses and run them on our own servers in Germany.

* Right-click a folder (or open its "..." menu), choose **Folder color**, pick red, orange, yellow, green, blue, purple or gray. **Remove color** restores the default.
* The color belongs to the folder: everyone who can see it sees the same color, including shared folders and Team folders.
* Only people who may edit the folder can change its color. This is enforced on the server.
* English and German.

Requires Nextcloud 35.

## Install

In Nextcloud, open **Apps** and search for "Folder Colors", or get it from the [Nextcloud App Store](https://apps.nextcloud.com/apps/awe_foldercolors).

Manual install: copy the folder `awe_foldercolors` (from `build/awe_foldercolors.tar.gz`) into `custom_apps/`, then:

```bash
occ app:enable awe_foldercolors
```

## Build

Requires Node.js 22 or newer.

```bash
npm ci
npm run package
```

The built script is written to `js/`, the installable archive to `build/`.

## API

OCS, authenticated, send the header `OCS-APIRequest: true`.

| Request | Effect |
|---|---|
| `PUT /ocs/v2.php/apps/awe_foldercolors/api/v1/folders/{fileId}` with `color=blue` | set the color |
| `DELETE /ocs/v2.php/apps/awe_foldercolors/api/v1/folders/{fileId}` | remove the color |

A folder you cannot access answers 404, a folder you may only read answers 403.

Colors are read through WebDAV with the properties `nc:awe-foldercolors-color` and `nc:awe-foldercolors-editable`.

## Limits

* Colors show in the Files app and in the "move or copy" dialog, not on public share pages or in the desktop and mobile clients.
* The icons are matched through attributes of the Files app's list. A future major version of the server may need an update of this app.

## Deutsch

Ordnern in der Dateien-App eine Farbe geben: Rechtsklick auf einen Ordner (oder das Menü "..."), **Ordnerfarbe** wählen, dann Rot, Orange, Gelb, Grün, Blau, Lila oder Grau. Mit **Farbe entfernen** sieht der Ordner wieder normal aus.

Alle mit Zugriff auf den Ordner sehen dieselbe Farbe, auch in Teamordnern. Ändern kann sie nur, wer den Ordner bearbeiten darf.

## Contact

[awe-enterprise.de](https://awe-enterprise.de) · [info@aweenterprise.de](mailto:info@aweenterprise.de) · [Book a free intro call](https://workspace.aweenterprise.de/apps/calendar/appointment/z8MSJMwWDtkR)

## License

AGPL-3.0-or-later
