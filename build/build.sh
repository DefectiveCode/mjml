#!/bin/bash

set -e

targets=(darwin-arm64 linux-arm64 linux-x64 linux-arm64-musl linux-x64-musl)

prompt_version() {
    read -p "Enter version for this release: " VERSION
    if [ -z "$VERSION" ]; then
        echo "Error: Version cannot be empty"
        exit 1
    fi
    echo "$VERSION" > ./VERSION
    echo "Version set to: $VERSION"
}

build() {
    local image="oven/bun:$(bun -e "console.log((await Bun.file('package.json').json()).packageManager.split('@')[1])")"
    echo "Building binaries in $image..."
    docker run --rm -v "$(pwd)":/host:ro -v "$(pwd)/bin":/host/bin "$image" sh -c "
        set -e
        cp -r /host/package.json /host/bun.lock /host/build /tmp
        cd /tmp
        bun install --frozen-lockfile
        sh ./build/compile.sh /host/bin ${targets[*]}
    "
}

sign_macos() {
    echo "Signing macOS ARM64 binary..."
    local binary="./bin/mjml-darwin-arm64"
    codesign --remove-signature "$binary"
    codesign --sign "$MAC_DEVELOPER_KEY" --timestamp --options runtime --entitlements ./build/entitlements.plist "$binary"
    zip "$binary".zip "$binary"
    xcrun notarytool submit "$binary".zip --keychain-profile "$MACOS_NOTARIZATION" --wait
    rm "$binary".zip
}

upload() {
    echo "Uploading to Cloudflare R2..."
    export CLOUDFLARE_ACCOUNT_ID CLOUDFLARE_API_TOKEN
    for target in "${targets[@]}"
    do
        local binary="mjml-$target"
        bun run --bun wrangler r2 object put "defectivecode-packages/packages/mjml/$VERSION/$binary" \
            --remote --file "./bin/$binary" \
            --content-type "$(file -b --mime-type "./bin/$binary")" \
            --cache-control "public, max-age=604800, no-transform"
    done
}

cleanup() {
    echo "Cleaning up..."
    find ./bin ! -name '.gitkeep' -type f -delete
    rm -f .*.bun-build
}

# Main
source .env
: "${CLOUDFLARE_ACCOUNT_ID:?}" "${CLOUDFLARE_API_TOKEN:?}"
bun run --bun wrangler --version
prompt_version
build
sign_macos
upload
cleanup
