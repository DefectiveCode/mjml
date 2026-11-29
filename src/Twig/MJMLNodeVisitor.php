<?php

declare(strict_types=1);

namespace DefectiveCode\MJML\Twig;

use Twig\Node\Node;
use Twig\Environment;
use Twig\Node\BodyNode;
use Twig\Node\ModuleNode;
use Twig\NodeVisitor\NodeVisitorInterface;

class MJMLNodeVisitor implements NodeVisitorInterface
{
    public function enterNode(Node $node, Environment $env): Node
    {
        return $node;
    }

    public function leaveNode(Node $node, Environment $env): Node
    {
        if ($node instanceof ModuleNode && ! $node->hasNode('parent') && str_ends_with((string) $node->getTemplateName(), '.mjml.twig')) {
            $node->setNode('body', new BodyNode([new MJMLNode($node->getNode('body'))]));
        }

        return $node;
    }

    public function getPriority(): int
    {
        return 0;
    }
}
