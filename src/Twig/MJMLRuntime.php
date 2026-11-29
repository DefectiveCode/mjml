<?php

declare(strict_types=1);

namespace DefectiveCode\MJML\Twig;

use DefectiveCode\MJML\MJML;
use Twig\Extension\RuntimeExtensionInterface;

class MJMLRuntime implements RuntimeExtensionInterface
{
    public function __construct(protected MJML $mjml) {}

    public function render(string $mjml): string
    {
        return $this->mjml->render($mjml);
    }
}
