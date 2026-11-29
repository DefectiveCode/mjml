<?php

declare(strict_types=1);

namespace DefectiveCode\MJML;

use TypeError;
use RuntimeException;
use Symfony\Component\Process\Process;
use Illuminate\Support\Traits\ForwardsCalls;
use DefectiveCode\MJML\Exceptions\RenderException;

/**
 * @method MJML addFont(string $font, string $url)
 * @method MJML removeFont(string $font)
 * @method MJML setFonts(array<string, string> $fonts)
 * @method MJML addBeautifyOption(string $option, mixed $value)
 * @method MJML removeBeautifyOption(string $option)
 * @method MJML setBeautifyOptions(array<string, mixed> $options)
 * @method MJML addJuiceOption(string $option, mixed $value)
 * @method MJML removeJuiceOption(string $option)
 * @method MJML setJuiceOptions(array<string, mixed> $options)
 * @method MJML addJuicePreserveTag(string $tag, mixed $value)
 * @method MJML removeJuicePreserveTag(string $tag)
 * @method MJML setJuicePreserveTags(array<string, mixed> $tags)
 * @method MJML keepComments()
 * @method MJML removeComments()
 * @method MJML ignoreIncludes(bool $ignoreIncludes = true)
 * @method MJML beautify(bool $beautify = true)
 * @method MJML minify(bool $minify = true)
 * @method MJML validationLevel(ValidationLevel $validationLevel)
 * @method MJML filePath(string $filePath = '.')
 * @method MJML includePath(string|array<string>|null $includePath = null)
 */
class MJML
{
    use ForwardsCalls;

    protected Config $config;

    public function __construct(?Config $config = null)
    {
        $this->config = $config ?? new Config;
    }

    public function isValid(string $mjml): bool
    {
        $currentValidationLevel = $this->config->validationLevel;

        try {
            $this->validationLevel(ValidationLevel::strict);
            $this->render($mjml);

            return true;
        } catch (RenderException $exception) {
            if (str_contains($exception->getOutput(), 'ValidationError')) {
                return false;
            }

            throw $exception;
        } finally {
            $this->validationLevel($currentValidationLevel);
        }
    }

    public function render(string $mjml): string
    {
        [$output, $code] = $this->exec($mjml, $this->config->toJson());

        if ($code !== 0) {
            throw new RenderException($output, $code);
        }

        if ($this->config->minify) {
            $output = $this->minifyHtml($output, $this->config->keepComments);
        }

        return $output;
    }

    protected function minifyHtml(string $html, bool $keepComments = true): string
    {
        if (! $keepComments) {
            $html = preg_replace('/(?:<!--\[if[^\]]*\]>(?:<!--(?:\s*-->|>))?|<!--<!\[endif\]-->)(*SKIP)(*FAIL)|<!--.*?-->/s', '', $html)
                ?? throw new RuntimeException(preg_last_error_msg());
        }

        $html = preg_replace('/\s+/', ' ', $html) ?? throw new RuntimeException(preg_last_error_msg());

        return trim($html);
    }

    public function getConfig(): Config
    {
        return $this->config;
    }

    public function setConfig(Config $config): self
    {
        $this->config = $config;

        return $this;
    }

    /** @param array<mixed> $parameters */
    public function __call(string $method, array $parameters): self
    {
        $result = $this->forwardDecoratedCallTo($this->config, $method, $parameters);

        return $result instanceof self ? $result : throw new TypeError("Method {$method} is not chainable.");
    }

    /**
     * @return array{string, int}
     */
    protected function exec(string $mjml, string $options): array
    {
        $binary = PullBinary::resolveBinaryPath(php_uname('s'), php_uname('m'));

        $process = new Process([$binary, $options], cwd: dirname($binary), input: $mjml);
        $code = $process->run();

        return [$code === 0 ? $process->getOutput() : $process->getOutput().$process->getErrorOutput(), $code];
    }
}
