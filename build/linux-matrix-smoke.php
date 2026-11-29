<?php

declare(strict_types=1);

use DefectiveCode\MJML\MJML;
use DefectiveCode\MJML\PullBinary;

set_error_handler(
    fn (int $severity, string $message, string $file, int $line) => throw new ErrorException($message, 0, $severity, $file, $line),
    E_WARNING
);

require '/project/vendor/autoload.php';

[, $expectedBinary, $mjml] = $argv;

$binary = basename(PullBinary::resolveBinaryPath(php_uname('s'), php_uname('m')));

echo "Resolved binary: {$binary}\n";

if ($binary !== $expectedBinary) {
    echo "Expected binary: {$expectedBinary}\n";
    exit(1);
}

echo (new MJML)->render($mjml);
