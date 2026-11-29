<?php

declare(strict_types=1);

namespace DefectiveCode\MJML\Tests\Symfony;

use Twig\Environment;
use Twig\Error\RuntimeError;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Process\Process;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Bridge\Twig\Mime\BodyRenderer;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Filesystem\Filesystem;
use DefectiveCode\MJML\Exceptions\RenderException;
use DefectiveCode\MJML\Tests\Symfony\Fixtures\FakeMJML;

class TemplateTest extends TestCase
{
    #[Test]
    public function itConvertsAnMjmlTemplate(): void
    {
        $twig = $this->twig(['email.mjml.twig' => '<mjml>{{ name }}</mjml>']);

        $this->assertSame('<html>converted:<mjml>Taylor</mjml></html>', $twig->render('email.mjml.twig', ['name' => 'Taylor']));
        $this->assertSame(['<mjml>Taylor</mjml>'], FakeMJML::$rendered);
    }

    #[Test]
    #[TestWith([false])]
    #[TestWith([true])]
    public function itConvertsTheWholeDocumentOfAChildTemplateOnce(bool $useYield): void
    {
        $twig = $this->twig([
            'layout.mjml.twig' => '<mjml>{% block content %}{% endblock %}</mjml>',
            'email.mjml.twig' => '{% extends "layout.mjml.twig" %}{% block content %}{% set greeting %}Hi {{ name }}{% endset %}{{ greeting }}{% include "partial.mjml.twig" %}{% endblock %}',
            'partial.mjml.twig' => '<mj-text/>',
        ], $useYield);

        $this->assertSame($useYield, $twig->useYield());

        $this->assertSame('<html>converted:<mjml>Hi Taylor<mj-text/></mjml></html>', $twig->render('email.mjml.twig', ['name' => 'Taylor']));
        $this->assertCount(1, FakeMJML::$rendered);
    }

    #[Test]
    public function itConvertsOnceWhenPartialsAreIncludedOrEmbedded(): void
    {
        $twig = $this->twig([
            'email.mjml.twig' => '<mjml>{% include "partial.mjml.twig" %}{{ include("partial.mjml.twig") }}{% embed "box.mjml.twig" %}{% block content %}c{% endblock %}{% endembed %}</mjml>',
            'partial.mjml.twig' => '<mj-text>{{ name }}</mj-text>',
            'box.mjml.twig' => '<mj-section>{% block content %}{% endblock %}</mj-section>',
        ]);

        $document = '<mjml><mj-text>a</mj-text><mj-text>a</mj-text><mj-section>c</mj-section></mjml>';

        $this->assertSame("<html>converted:{$document}</html>", $twig->render('email.mjml.twig', ['name' => 'a']));
        $this->assertSame([$document], FakeMJML::$rendered);
    }

    #[Test]
    public function itConvertsOnceWhenTheFilterIsUsedInsideAnMjmlTemplate(): void
    {
        $twig = $this->twig(['email.mjml.twig' => '<mjml>{% apply mjml_to_html %}<mj-text/>{% endapply %}</mjml>']);

        $this->assertSame('<html>converted:<mjml><mj-text/></mjml></html>', $twig->render('email.mjml.twig'));
        $this->assertCount(1, FakeMJML::$rendered);
    }

    #[Test]
    public function itLeavesOtherTemplatesUntouched(): void
    {
        $twig = $this->twig(['email.html.twig' => '<mjml/>']);

        $this->assertSame('<mjml/>', $twig->render('email.html.twig'));
        $this->assertSame([], FakeMJML::$rendered);
    }

    #[Test]
    public function itDoesNotConvertASingleBlock(): void
    {
        $twig = $this->twig(['email.mjml.twig' => '<mjml>{% block subject %}Welcome{% endblock %}</mjml>']);

        $this->assertSame('Welcome', $twig->load('email.mjml.twig')->renderBlock('subject'));
        $this->assertSame([], FakeMJML::$rendered);
    }

    #[Test]
    public function itEscapesVariablesOnce(): void
    {
        $twig = $this->twig(['email.mjml.twig' => '<mjml>{{ name }}|{{ name|raw }}</mjml>']);

        $this->assertSame('<html>converted:<mjml>&lt;&amp;&quot;|<&"</mjml></html>', $twig->render('email.mjml.twig', ['name' => '<&"']));
    }

    #[Test]
    public function itKeepsConvertingAfterARenderFailure(): void
    {
        $twig = $this->twig([
            'broken.mjml.twig' => '<mjml>explode</mjml>',
            'throws.mjml.twig' => '<mjml>{{ missing }}</mjml>',
            'email.mjml.twig' => '<mjml/>',
        ]);

        try {
            $twig->render('broken.mjml.twig');
            $this->fail('The MJML failure was not thrown.');
        } catch (RuntimeError $error) {
            $this->assertInstanceOf(RenderException::class, $error->getPrevious());
        }

        try {
            $twig->render('throws.mjml.twig');
            $this->fail('The template failure was not thrown.');
        } catch (RuntimeError $error) {
            $this->assertStringContainsString('missing', $error->getMessage());
        }

        $this->assertSame('<html>converted:<mjml/></html>', $twig->render('email.mjml.twig'));
    }

    #[Test]
    public function itConvertsFromAWarmTemplateCacheInAFreshProcess(): void
    {
        $directory = $this->boot(['email.mjml.twig' => '<mjml>first</mjml>'])->getProjectDir();
        $render = fn (): string => (new Process([PHP_BINARY, __DIR__.'/Fixtures/render.php', $directory]))->mustRun()->getOutput();

        $cold = $render();
        (new Filesystem)->dumpFile($directory.'/templates/email.mjml.twig', '<mjml>second</mjml>');
        $warm = $render();

        $this->assertSame(array_fill(0, 2, '<html>converted:<mjml>first</mjml></html>'), [$cold, $warm]);
    }

    #[Test]
    public function itRendersTheHtmlAndTextOfATemplatedEmail(): void
    {
        $twig = $this->twig(['email.mjml.twig' => '<mjml><mj-text>Hello {{ name }}</mj-text></mjml>']);
        $email = (new TemplatedEmail)->htmlTemplate('email.mjml.twig')->context(['name' => 'Taylor']);

        (new BodyRenderer($twig))->render($email);

        $this->assertSame('<html>converted:<mjml><mj-text>Hello Taylor</mj-text></mjml></html>', $email->getHtmlBody());
        $this->assertSame('converted:Hello Taylor', $email->getTextBody());
    }

    /** @param array<string, string> $templates */
    protected function twig(array $templates, bool $useYield = false): Environment
    {
        $twig = $this->boot($templates, useYield: $useYield)->getContainer()->get('twig');
        $this->assertInstanceOf(Environment::class, $twig);

        return $twig;
    }
}
