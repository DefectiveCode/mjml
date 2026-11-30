#!/bin/sh

set -e

outdir="$1"
shift

for target in "$@"
do
    bun build --compile --bytecode --minify-whitespace --minify-syntax \
        --no-compile-autoload-dotenv --no-compile-autoload-bunfig \
        --target="bun-$target" ./build/mjml.ts --outfile="$outdir/mjml-$target"
done
