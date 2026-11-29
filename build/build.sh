#!/bin/bash

set -e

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
        bun build ./build/mjml.ts --outfile=/tmp/mjml-bundled.js --target=bun --format=iife --packages=bundle --minify-whitespace --minify-syntax
        for target in darwin-arm64 linux-arm64 linux-x64 linux-arm64-musl linux-x64-musl
        do
            bun build --compile --minify-whitespace --minify-syntax --target=bun-\$target /tmp/mjml-bundled.js --outfile=/host/bin/mjml-\$target
        done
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
    echo "Uploading to DigitalOcean Spaces..."
    s3cmd --host https://nyc3.digitaloceanspaces.com \
        --host-bucket "defectivecode-packages.nyc3.digitaloceanspaces.com" \
        --acl-public \
        --access_key "$SPACES_KEY" \
        --secret_key "$SPACES_SECRET" \
        sync ./bin/mjml* s3://defectivecode-packages/packages/mjml/"$VERSION"/
}

cleanup() {
    echo "Cleaning up..."
    find ./bin ! -name '.gitkeep' -type f -delete
    rm -f .*.bun-build
}

# Main
prompt_version
source .env
build
sign_macos
upload
cleanup
