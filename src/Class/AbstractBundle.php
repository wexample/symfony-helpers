<?php

namespace Wexample\SymfonyHelpers\Class;

use ReflectionClass;
use Symfony\Component\HttpKernel\Bundle\Bundle;
use Wexample\Helpers\Helper\ClassHelper;
use Wexample\SymfonyHelpers\Helper\BundleHelper;
use Wexample\SymfonyHelpers\Helper\FileHelper;

abstract class AbstractBundle extends Bundle
{
    public static function getTemplatePath(string $path): string
    {
        return BundleHelper::ALIAS_PREFIX
            .static::getAlias()
            .FileHelper::FOLDER_SEPARATOR
            .$path;
    }

    public static function getAlias(): string
    {
        return ClassHelper::getShortName(static::class);
    }

    /**
     * Where the bundle keeps its front files, under the alias they are imported
     * by: the `assets/` directory beside its `src/`, as every bundle of the
     * suite lays it. What LoaderBundleInterface asks — a bundle shipping front
     * files implements the interface and has nothing more to say, unless it
     * keeps them elsewhere.
     *
     * @return array<string, string>
     */
    public static function getLoaderFrontPaths(): array
    {
        return [
            BundleHelper::getBundleCssAlias(static::class) => static::getSourceDir().'/../assets/',
        ];
    }

    /** The directory holding the bundle class: the `src/` of its package. */
    protected static function getSourceDir(): string
    {
        return dirname((new ReflectionClass(static::class))->getFileName());
    }
}
