<?php

declare(strict_types=1);

namespace DefectiveCode\MJML\Twig;

use Twig\TwigFilter;
use Twig\Extension\AbstractExtension;

class MJMLExtension extends AbstractExtension
{
    public function getFilters(): array
    {
        return [
            new TwigFilter('mjml_to_html', [MJMLRuntime::class, 'render'], ['is_safe' => ['html']]),
        ];
    }

    public function getNodeVisitors(): array
    {
        return [new MJMLNodeVisitor];
    }
}
