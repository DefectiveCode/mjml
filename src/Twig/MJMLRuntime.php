<?php

declare(strict_types=1);

namespace DefectiveCode\MJML\Twig;

use Closure;
use DefectiveCode\MJML\MJML;
use Twig\Extension\RuntimeExtensionInterface;

class MJMLRuntime implements RuntimeExtensionInterface
{
    protected int $depth = 0;

    public function __construct(protected MJML $mjml) {}

    public function render(string $mjml): string
    {
        return $this->depth === 0 ? $this->mjml->render($mjml) : $mjml;
    }

    /** @param Closure(): string $template */
    public function renderTemplate(Closure $template): string
    {
        $this->depth++;

        try {
            $mjml = $template();
        } finally {
            $this->depth--;
        }

        return $this->render($mjml);
    }
}
