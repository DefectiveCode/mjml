<?php

declare(strict_types=1);

namespace DefectiveCode\MJML;

use Twig\Environment;
use DefectiveCode\MJML\Twig\MJMLRuntime;
use DefectiveCode\MJML\Twig\MJMLExtension;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

use function Symfony\Component\DependencyInjection\Loader\Configurator\inline_service;

class MJMLBundle extends AbstractBundle
{
    public function configure(DefinitionConfigurator $definition): void
    {
        $defaults = (array) require __DIR__.'/config/mjml.php';

        $definition->rootNode()
            ->children()
            ->arrayNode('fonts')
            ->useAttributeAsKey('name')
            ->normalizeKeys(false)
            ->defaultValue($defaults['fonts'])
            ->scalarPrototype()->end()
            ->end()
            ->booleanNode('keep_comments')->defaultValue($defaults['keep_comments'])->end()
            ->booleanNode('ignore_includes')->defaultValue($defaults['ignore_includes'])->end()
            ->booleanNode('beautify')->defaultValue($defaults['beautify'])->end()
            ->arrayNode('beautify_options')
            ->useAttributeAsKey('name')
            ->normalizeKeys(false)
            ->defaultValue($defaults['beautify_options'])
            ->variablePrototype()->end()
            ->end()
            ->booleanNode('minify')->defaultValue($defaults['minify'])->end()
            ->enumNode('validation_level')
            ->enumFqcn(ValidationLevel::class)
            ->defaultValue($defaults['validation_level'])
            ->end()
            ->stringNode('file_path')->defaultValue('%kernel.project_dir%')->end()
            ->variableNode('include_path')
            ->defaultValue($defaults['include_path'])
            ->validate()
            ->ifTrue(static fn (mixed $path): bool => $path !== null && ! is_string($path) && ! (is_array($path) && array_is_list($path) && array_all($path, static fn (mixed $item): bool => is_string($item))))
            ->thenInvalid('Expected null, a string, or a list of strings, got %s.')
            ->end()
            ->end()
            ->arrayNode('juice_options')
            ->useAttributeAsKey('name')
            ->normalizeKeys(false)
            ->defaultValue($defaults['juice_options'])
            ->variablePrototype()->end()
            ->end()
            ->arrayNode('juice_preserve_tags')
            ->useAttributeAsKey('name')
            ->normalizeKeys(false)
            ->defaultValue($defaults['juice_preserve_tags'])
            ->variablePrototype()->end()
            ->end()
            ->end();
    }

    /** @param array<string, mixed> $config */
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $services = $container->services();

        $services->set('mjml', MJML::class)
            ->args([inline_service(Config::class)->args([$config])])
            ->share(false)
            ->public();

        $services->alias(MJML::class, 'mjml')->public();

        if (class_exists(Environment::class)) {
            $services->set('mjml.twig.extension', MJMLExtension::class)->tag('twig.extension');
            $services->set('mjml.twig.runtime', MJMLRuntime::class)->args([new Reference('mjml')])->tag('twig.runtime');
        }
    }
}
