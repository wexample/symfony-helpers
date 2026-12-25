<?php

namespace Wexample\SymfonyHelpers\DependencyInjection;

use ReflectionClass;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Extension\PrependExtensionInterface;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;
use Wexample\Helpers\Helper\ClassHelper;

abstract class AbstractWexampleSymfonyExtension extends Extension implements PrependExtensionInterface
{
    /**
     * What an extension with nothing of its own to configure does: load the
     * `Resources/config/services.yaml` of its bundle. One reading a
     * configuration writes its own `load()`, and calls `loadConfig()` from it.
     */
    public function load(
        array $configs,
        ContainerBuilder $container
    ): void {
        $this->loadConfig(
            $this->getExtensionDir(),
            $container
        );
    }

    public function prepend(ContainerBuilder $container): void
    {
        $entityDir = $this->getExtensionDir().'/../Entity';

        if (! is_dir($entityDir)) {
            return;
        }

        $entityDir = realpath($entityDir);

        $alias = str_replace('Extension', '', ClassHelper::getShortName(static::class));
        $entityNamespace = str_replace(
            '\\DependencyInjection',
            '\\Entity',
            substr(static::class, 0, strrpos(static::class, '\\'))
        );

        $container->prependExtensionConfig('doctrine', [
            'orm' => [
                'mappings' => [
                    $alias => [
                        'type' => 'attribute',
                        'dir' => $entityDir,
                        'prefix' => $entityNamespace,
                        'alias' => $alias,
                        'is_bundle' => false,
                    ],
                ],
            ],
        ]);
    }

    /**
     * The directory of the concrete extension, not of this abstract parent:
     * the `DependencyInjection/` of its bundle.
     */
    protected function getExtensionDir(): string
    {
        return dirname((new ReflectionClass(static::class))->getFileName());
    }

    protected function loadConfig(
        $callingDir,
        ContainerBuilder $container,
        $fileName = 'services.yaml'
    ): YamlFileLoader {
        $loader = new YamlFileLoader($container, new FileLocator($callingDir.'/../Resources/config'));
        $loader->load($fileName);

        return $loader;
    }
}
