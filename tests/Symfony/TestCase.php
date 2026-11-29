<?php

declare(strict_types=1);

namespace DefectiveCode\MJML\Tests\Symfony;

use Illuminate\Support\Str;
use Symfony\Component\Filesystem\Filesystem;
use PHPUnit\Framework\TestCase as BaseTestCase;
use DefectiveCode\MJML\Tests\Symfony\Fixtures\Kernel;
use DefectiveCode\MJML\Tests\Symfony\Fixtures\FakeMJML;

abstract class TestCase extends BaseTestCase
{
    protected ?Kernel $kernel = null;

    protected function setUp(): void
    {
        parent::setUp();

        FakeMJML::$rendered = [];
    }

    protected function tearDown(): void
    {
        $this->kernel?->remove();

        parent::tearDown();
    }

    /**
     * @param  array<string, string>  $templates
     * @param  array<string, mixed>  $mjml
     * @param  array<string, mixed>  $twig
     */
    protected function boot(array $templates = [], array $mjml = [], array $twig = [], bool $useYield = false): Kernel
    {
        $directory = realpath(sys_get_temp_dir()).'/mjml-symfony-'.Str::random(16);
        $filesystem = new Filesystem;
        $filesystem->mkdir($directory.'/templates');

        foreach ($templates as $name => $source) {
            $filesystem->dumpFile($directory.'/templates/'.$name, $source);
        }

        $this->kernel = new Kernel($directory, ['minify' => false, ...$mjml], $twig, $useYield);
        $this->kernel->boot();

        return $this->kernel;
    }
}
