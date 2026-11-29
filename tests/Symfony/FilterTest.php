<?php

declare(strict_types=1);

namespace DefectiveCode\MJML\Tests\Symfony;

use Twig\Environment;
use PHPUnit\Framework\Attributes\Test;
use DefectiveCode\MJML\Tests\Symfony\Fixtures\FakeMJML;

class FilterTest extends TestCase
{
    #[Test]
    public function itConvertsTheFilteredMjmlWithoutEscapingTheHtml(): void
    {
        $twig = $this->boot([
            'email.html.twig' => '{% apply mjml_to_html %}<mjml>{{ name }}</mjml>{% endapply %}|{{ source|mjml_to_html }}',
        ])->getContainer()->get('twig');
        $this->assertInstanceOf(Environment::class, $twig);

        $html = $twig->render('email.html.twig', ['name' => '<&">', 'source' => '<mjml/>']);

        $this->assertSame('<html>converted:<mjml>&lt;&amp;&quot;&gt;</mjml></html>|<html>converted:<mjml/></html>', $html);
        $this->assertSame(['<mjml>&lt;&amp;&quot;&gt;</mjml>', '<mjml/>'], FakeMJML::$rendered);
    }
}
