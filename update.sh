#!/bin/sh
set -eu
if ! command -v git >/dev/null 2>&1; then echo 'Install git first.' >&2; exit 1; fi
TEMP=$(mktemp -d)
trap 'rm -rf "$TEMP"' EXIT HUP INT TERM
REPO=${IP_TRACKER_REPO:-https://github.com/Mraprguild/IP-Tracker-.git}
git clone --depth 1 "$REPO" "$TEMP/repo"
cd "$TEMP/repo"
sh ./install
