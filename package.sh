#!/bin/bash
set -eu
mkdir -p dist
out=dist/Plandalf-1.0.0.zip
rm -f "$out"
stage=$(mktemp -d)
trap 'rm -rf "$stage"' EXIT
mkdir "$stage/Plandalf"
cp Plandalf/*.php README.md LICENSE CHANGELOG.md logo.png "$stage/Plandalf/"
file="$PWD/$out"
(cd "$stage" && zip -Xq "$file" Plandalf/*)
