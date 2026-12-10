#!/bin/bash
# SPDX-License-Identifier: AGPL-3.0-or-later
# Builds build/awe_foldercolors.tar.gz with the files needed to run the app.
set -euo pipefail
cd "$(dirname "$0")/.."
APP=awe_foldercolors
rm -rf build
mkdir -p "build/$APP"
cp -R appinfo img js l10n lib LICENSES LICENSE README.md CHANGELOG.md "build/$APP/"
find build -name .DS_Store -delete
COPYFILE_DISABLE=1 tar --no-xattrs -C build -czf "build/$APP.tar.gz" "$APP"
echo "build/$APP.tar.gz"
