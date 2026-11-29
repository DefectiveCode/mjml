<?php

declare(strict_types=1);

namespace DefectiveCode\MJML\Tests\Symfony;

use DefectiveCode\MJML\MJML;
use DefectiveCode\MJML\Config;
use PHPUnit\Framework\Attributes\Test;
use DefectiveCode\MJML\ValidationLevel;

class BundleTest extends TestCase
{
    #[Test]
    public function itBuildsTheServiceWithTheDefaultConfig(): void
    {
        $kernel = $this->boot(mjml: ['minify' => true]);
        $mjml = $kernel->getContainer()->get(MJML::class);

        $this->assertInstanceOf(MJML::class, $mjml);
        $this->assertEquals(
            (new Config)->minify()->filePath($kernel->getProjectDir()),
            $mjml->getConfig()
        );
    }

    #[Test]
    public function itPassesTheBundleConfigToTheService(): void
    {
        $config = [
            'fonts' => ['My-Font Name' => 'https://example.com/font.css'],
            'keep_comments' => false,
            'ignore_includes' => false,
            'beautify' => true,
            'beautify_options' => ['indentSize' => 4],
            'minify' => false,
            'validation_level' => 'strict',
            'file_path' => '/srv/emails',
            'include_path' => ['/srv/partials'],
            'juice_options' => ['preserveImportant' => true],
            'juice_preserve_tags' => ['custom' => ['start' => '<%', 'end' => '>']],
        ];

        $mjml = $this->boot(mjml: $config)->getContainer()->get(MJML::class);

        $this->assertInstanceOf(MJML::class, $mjml);
        $this->assertEquals(
            new Config([...$config, 'validation_level' => ValidationLevel::strict]),
            $mjml->getConfig()
        );
    }

    #[Test]
    public function itReturnsANewInstanceEveryTime(): void
    {
        $container = $this->boot()->getContainer();
        $first = $container->get(MJML::class);

        $this->assertInstanceOf(MJML::class, $first);
        $first->validationLevel(ValidationLevel::skip);
        $second = $container->get(MJML::class);

        $this->assertInstanceOf(MJML::class, $second);
        $this->assertNotSame($first, $second);
        $this->assertSame(ValidationLevel::soft, $second->getConfig()->validationLevel);
    }
}
