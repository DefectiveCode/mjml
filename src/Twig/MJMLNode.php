<?php

declare(strict_types=1);

namespace DefectiveCode\MJML\Twig;

use Twig\Compiler;
use Twig\Node\Node;
use Twig\Node\CaptureNode;
use Twig\Attribute\YieldReady;

#[YieldReady]
class MJMLNode extends Node
{
    public function __construct(Node $body)
    {
        $capture = new CaptureNode($body, $body->getTemplateLine());
        $capture->setAttribute('raw', true);

        parent::__construct(['capture' => $capture], [], $body->getTemplateLine());
    }

    public function compile(Compiler $compiler): void
    {
        $compiler
            ->write('yield $this->env->getRuntime(')
            ->string(MJMLRuntime::class)
            ->raw(")->renderTemplate(function () use (&\$context, \$macros, \$blocks) {\n")
            ->indent()
            ->write('return ')
            ->subcompile($this->getNode('capture'))
            ->raw("\n")
            ->outdent()
            ->write("});\n");
    }
}
