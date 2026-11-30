# Upgrade Guide

## Upgrading from 3.x to 4.x

This release raises the platform requirements. The MJML engine version is unchanged (5.4.1), but the formatter bundled with it changed to `js-beautify` 2.

1. PHP 8.5 or newer is required. PHP 8.4 is no longer supported.
2. Laravel 12 (`illuminate/support` 12.69.2 or newer) and Laravel 13 (13.32 or newer) are supported.
3. `isValid()` returns `false` only for MJML validation errors. Any other rendering failure, such as input MJML cannot parse
   or a missing binary, now throws instead of returning `true`.
4. The `maxPreserveNewline` beautify option is now `maxPreserveNewlines`, the name `js-beautify` reads. Rename it in a
   published `config/mjml.php` and in any `addBeautifyOption()` or `setBeautifyOptions()` calls. Its default of `0` now applies, so set it above `0` when you enable `preserveNewlines`.
5. Render failures throw `DefectiveCode\MJML\Exceptions\RenderException`, which extends `Exception`. The exception message
   is now `MJML failed to render with exit code {code}.` instead of the MJML binary's output. If your code reads that output
   from `getMessage()`, such as to look for `ValidationError`, use `getOutput()` instead.
6. The package sends templates to the MJML binary in a new way, so 4.x only works with the 4.x binaries. The `PullBinary`
   Composer hook downloads them on `composer update`. If you deploy with `composer install --no-scripts`, or copy or cache
   the `bin/` directory yourself, make sure the 4.x binaries replace the 3.x ones.
7. Rendering now uses `proc_open()` instead of `exec()`. If your server lists `proc_open` in PHP's `disable_functions`,
   remove it from that list.
8. The package no longer requires `illuminate/support`. Laravel applications already have it. If a project outside
   Laravel used Carbon, Collections or other Illuminate classes that this package used to install, require them directly.
9. Intel Macs (`darwin-x64`) are no longer supported. Remove `DefectiveCode\MJML\PullBinary::darwin-x64` from your
   `composer.json` scripts. Rendering on an Intel Mac now throws `MJML does not provide a binary for darwin-x64.`; render
   inside a Linux container such as Docker instead.
10. Each `MJML` facade call now starts from your configuration. In 3.x, a call such as `MJML::minify()` stayed applied to
    every later facade call in the same process, so in a queue worker one job's options changed every email sent after
    it.

    ```php
    MJML::minify()->removeComments()->render($receipt);
    MJML::render($newsletter);

    // 3.x: $newsletter is also minified with comments removed.
    // 4.x: $newsletter uses config/mjml.php; the options applied to $receipt only.
    ```

    Fluent options now apply to one chain. Use them for a one-off render, and set options you want on every render in
    the published `config/mjml.php`:

    ```php
    // 3.x: set once, for example in a service provider, and every later call inherited it.
    MJML::minify()->removeComments();

    // 4.x: config/mjml.php
    'minify' => true,
    'keep_comments' => false,
    ```

    To change the defaults while the application runs, update the config. Every later facade call reads it:

    ```php
    config(['mjml.minify' => true, 'mjml.keep_comments' => false]);
    ```

11. `MJML::exec()` now takes the template and the options JSON as two arguments, and the protected input-file methods
    (`writeLargeMjmlToInputFile()`, `createInputFile()`, `writeInputFile()` and `deleteInputFile()`) are removed. Update
    any subclass or test mock that overrides them.

## Upgrading from 3.0 to 3.1

This release upgrades the bundled MJML renderer from MJML 5.2.1 to MJML 5.4.1. No PHP API changes are required.

1. `mj-section` supports a `gutter` attribute for spacing between columns.
2. `mj-social-element` supports a `border` attribute.
3. Strict validation no longer crashes when an `mj-include` is denied; the denied include is skipped and the rest of the
   template renders.
4. Upstream dependency security fixes from MJML 5.3.0 and 5.4.1.

## Upgrading from 2.x to 3.x

### MJML 5

This release upgrades the bundled MJML renderer from MJML 4.18 to MJML 5.2.

MJML 5 includes several upstream breaking changes:

1. `mj-include` is ignored by default for security.
2. `filePath` is now the base include sandbox.
3. `includePath` explicitly allows additional include directories.
4. The generated outer HTML/body structure changed; `mj-body` now drives the `<body>` tag.
5. The old `html-minifier` dependency was removed upstream and replaced with `htmlnano`/`cssnano`.

### Include Changes

Includes are now ignored by default. If your templates use `mj-include`, enable includes and scope the allowed paths:

```php
$html = (new MJML)
    ->ignoreIncludes(false)
    ->filePath(resource_path('mail/templates'))
    ->includePath(resource_path('mail/partials'))
    ->render($mjml);
```

If you published `config/mjml.php`, update it to include:

```php
'ignore_includes' => true,
'file_path' => '.',
'include_path' => null,
```

Set `ignore_includes` to `false` only when includes are needed.

### Minification

This package continues to use the PHP minifier introduced in 2.x. MJML 5 no longer uses the old vulnerable
`html-minifier` dependency, but keeping the PHP minifier avoids changing the package's minified output shape in the same
release as the MJML major upgrade.

`minifyOptions` remains unavailable. The package minifier removes HTML comments when comments are disabled, preserves
Outlook conditionals, and collapses whitespace without removing word separators between inline tags.

### Build Changes

The old `uglify-js` and `clean-css` build stubs are removed. MJML 5 no longer installs those packages.

## Upgrading from 1.x to 2.x

### Migration to Bun Runtime

The package binaries are now built using [Bun](https://bun.sh) instead of Node.js with pkg. Bun is a modern JavaScript runtime built with Zig and JavaScriptCore, offering significantly faster startup times—ideal for CLI tools. The switch also simplifies our build process by using Bun's native single-executable compilation instead of third-party packaging tools.

This change is transparent to end users. The binaries work identically, but you may notice faster execution when rendering MJML templates.

### Minification Changes

At the time of the 2.0 release, MJML 4 used `html-minifier`, which had a known [ReDoS vulnerability (CVE-2022-37620)](https://nvd.nist.gov/vuln/detail/CVE-2022-37620) with no fix available. To avoid bundling vulnerable dependencies, we moved minification to a lightweight PHP-based implementation.

**Breaking changes:**

1. The `minifyOptions` configuration has been removed
2. Remove `minify_options` from your `config/mjml.php` file if published
3. Remove any calls to `addMinifyOption()`, `setMinifyOptions()`, or `removeMinifyOption()` in your code
4. Use `minify()` or `minify(false)` to enable/disable minification

The 2.x minifier removes HTML comments (preserving Outlook conditionals), collapses whitespace, and removes whitespace between tags. If you relied on MJML 4 `html-minifier` features like `minifyCSS` or `minifyJS`, these are no longer available.
