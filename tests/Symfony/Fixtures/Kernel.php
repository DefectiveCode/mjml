<?php

declare(strict_types=1);

namespace DefectiveCode\MJML\Tests\Symfony\Fixtures;

use DefectiveCode\MJML\MJMLBundle;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\HttpKernel\Kernel as BaseKernel;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;

class Kernel extends BaseKernel implements CompilerPassInterface
{
    /**
     * @param  array<string, mixed>  $mjml
     * @param  array<string, mixed>  $twig
     */
    public function __construct(protected string $directory, protected array $mjml = [], protected array $twig = [], protected bool $useYield = false)
    {
        parent::__construct('test', true);
    }

    public function registerBundles(): iterable
    {
        return [new TwigBundle, new MJMLBundle];
    }

    public function registerContainerConfiguration(LoaderInterface $loader): void
    {
        $loader->load(function (ContainerBuilder $container): void {
            $container->setParameter('kernel.enabled_locales', []);
            $container->loadFromExtension('mjml', $this->mjml);
            $container->loadFromExtension('twig', ['default_path' => $this->directory.'/templates', 'strict_variables' => true, ...$this->twig]);
        });
    }

    public function process(ContainerBuilder $container): void
    {
        $container->removeDefinition('twig.error_renderer.html');
        $container->getDefinition('mjml')->setClass(FakeMJML::class);
        $container->getDefinition('twig.loader.native_filesystem')->replaceArgument(1, '/');
        $twig = $container->getDefinition('twig')->setPublic(true);
        $twig->replaceArgument(1, [...(array) $twig->getArgument(1), 'use_yield' => $this->useYield]);
    }

    protected function getContainerClass(): string
    {
        return 'MJMLContainer'.hash('xxh128', $this->directory);
    }

    public function getProjectDir(): string
    {
        return $this->directory;
    }

    public function getCacheDir(): string
    {
        return $this->directory.'/cache';
    }

    public function getLogDir(): string
    {
        return $this->directory.'/log';
    }

    public function remove(): void
    {
        $this->shutdown();

        (new Filesystem)->remove($this->directory);
    }
}
