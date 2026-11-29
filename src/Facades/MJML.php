<?php

declare(strict_types=1);

namespace DefectiveCode\MJML\Facades;

use DefectiveCode\MJML\Config;
use DefectiveCode\MJML\ValidationLevel;
use DefectiveCode\MJML\MJML as Renderer;
use Illuminate\Support\Facades\Facade as LaravelFacade;

/**
 * @method static bool isValid(string $mjml)
 * @method static string render(string $mjml)
 * @method static Config getConfig()
 * @method static Renderer setConfig(Config $config)
 * @method static Renderer addFont(string $font, string $url)
 * @method static Renderer removeFont(string $font)
 * @method static Renderer setFonts(array<string, string> $fonts)
 * @method static Renderer addBeautifyOption(string $option, mixed $value)
 * @method static Renderer removeBeautifyOption(string $option)
 * @method static Renderer setBeautifyOptions(array<string, mixed> $options)
 * @method static Renderer addJuiceOption(string $option, mixed $value)
 * @method static Renderer removeJuiceOption(string $option)
 * @method static Renderer setJuiceOptions(array<string, mixed> $options)
 * @method static Renderer addJuicePreserveTag(string $tag, mixed $value)
 * @method static Renderer removeJuicePreserveTag(string $tag)
 * @method static Renderer setJuicePreserveTags(array<string, mixed> $tags)
 * @method static Renderer keepComments()
 * @method static Renderer removeComments()
 * @method static Renderer ignoreIncludes(bool $ignoreIncludes = true)
 * @method static Renderer beautify(bool $beautify = true)
 * @method static Renderer minify(bool $minify = true)
 * @method static Renderer validationLevel(ValidationLevel $validationLevel)
 * @method static Renderer filePath(string $filePath = '.')
 * @method static Renderer includePath(string|array<string>|null $includePath = null)
 */
class MJML extends LaravelFacade
{
    protected static $cached = false;

    protected static function getFacadeAccessor(): string
    {
        return Renderer::class;
    }
}
