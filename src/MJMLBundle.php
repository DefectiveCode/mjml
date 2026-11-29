<?php

declare(strict_types=1);

namespace DefectiveCode\MJML;

use Twig\Environment;
use Illuminate\Support\Arr;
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
        $defaults = new Config;

        $definition->rootNode()
            ->children()
            ->arrayNode('fonts')
            ->useAttributeAsKey('name')
            ->normalizeKeys(false)
            ->defaultValue($defaults->fonts)
            ->scalarPrototype()->end()
            ->end()
            ->booleanNode('keep_comments')->defaultValue($defaults->keepComments)->end()
            ->booleanNode('ignore_includes')->defaultValue($defaults->ignoreIncludes)->end()
            ->booleanNode('beautify')->defaultValue($defaults->beautify)->end()
            ->arrayNode('beautify_options')
            ->useAttributeAsKey('name')
            ->normalizeKeys(false)
            ->defaultValue($defaults->beautifyOptions)
            ->variablePrototype()->end()
            ->end()
            ->booleanNode('minify')->defaultTrue()->end()
            ->enumNode('validation_level')
            ->values(array_column(ValidationLevel::cases(), 'value'))
            ->defaultValue($defaults->validationLevel->value)
            ->end()
            ->scalarNode('file_path')->defaultValue('%kernel.project_dir%')->end()
            ->variableNode('include_path')->defaultValue($defaults->includePath)->end()
            ->arrayNode('juice_options')
            ->useAttributeAsKey('name')
            ->normalizeKeys(false)
            ->variablePrototype()->end()
            ->end()
            ->arrayNode('juice_preserve_tags')
            ->useAttributeAsKey('name')
            ->normalizeKeys(false)
            ->variablePrototype()->end()
            ->end()
            ->end();
    }

    /** @param array<string, mixed> $config */
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $config['validation_level'] = ValidationLevel::from(Arr::string($config, 'validation_level'));

        $services = $container->services();

        $services->set('mjml', MJML::class)
            ->args([inline_service(Config::class)->args([$config])])
            ->share(false);

        $services->alias(MJML::class, 'mjml')->public();

        if (class_exists(Environment::class)) {
            $services->set('mjml.twig.extension', MJMLExtension::class)->tag('twig.extension');
            $services->set('mjml.twig.runtime', MJMLRuntime::class)->args([new Reference('mjml')])->tag('twig.runtime');
        }
    }
}
