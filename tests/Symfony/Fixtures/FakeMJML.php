<?php

declare(strict_types=1);

namespace DefectiveCode\MJML\Tests\Symfony\Fixtures;

use DefectiveCode\MJML\MJML;

class FakeMJML extends MJML
{
    /** @var array<string> */
    public static array $rendered = [];

    protected function exec(string $mjml, string $options): array
    {
        static::$rendered[] = $mjml;

        return str_contains($mjml, 'explode') ? ['ValidationError', 1] : ["<html>converted:{$mjml}</html>", 0];
    }
}
