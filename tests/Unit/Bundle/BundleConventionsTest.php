<?php

declare(strict_types=1);

namespace Wexample\SymfonyHelpers\Tests\Unit\Bundle;

use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Wexample\SymfonyHelpers\Tests\Unit\Bundle\Fixtures\Bare\DependencyInjection\BareExtension;
use Wexample\SymfonyHelpers\Tests\Unit\Bundle\Fixtures\Front\src\ElsewhereBundle;
use Wexample\SymfonyHelpers\Tests\Unit\Bundle\Fixtures\Front\src\FrontBundle;
use Wexample\SymfonyHelpers\Tests\Unit\Bundle\Fixtures\Plain\DependencyInjection\PlainExtension;

/**
 * What a bundle of the suite gets by being laid as the others are, without a
 * line of its own.
 */
class BundleConventionsTest extends TestCase
{
    public function testABundleHandsTheLoaderTheAssetsBesideItsSources(): void
    {
        $paths = FrontBundle::getLoaderFrontPaths();

        // The alias comes from the class' vendor and package, as its styles import it.
        self::assertSame(['@wexample/symfony-helpers'], array_keys($paths));
        self::assertSame(
            realpath(__DIR__.'/Fixtures/Front/assets'),
            realpath($paths['@wexample/symfony-helpers'])
        );
    }

    public function testABundleKeepingItsFrontFilesElsewhereSaysWhere(): void
    {
        self::assertSame(['@elsewhere' => '/somewhere/else/'], ElsewhereBundle::getLoaderFrontPaths());
    }

    public function testAnExtensionWithNothingToConfigureLoadsItsServices(): void
    {
        $container = new ContainerBuilder();

        (new PlainExtension())->load([], $container);

        self::assertTrue($container->getParameter('plain.loaded'));
    }

    public function testAnExtensionMapsTheEntitiesBesideIt(): void
    {
        $container = new ContainerBuilder();

        (new PlainExtension())->prepend($container);

        self::assertSame(
            [
                [
                    'orm' => [
                        'mappings' => [
                            'Plain' => [
                                'type' => 'attribute',
                                'dir' => realpath(__DIR__.'/Fixtures/Plain/Entity'),
                                'prefix' => 'Wexample\\SymfonyHelpers\\Tests\\Unit\\Bundle\\Fixtures\\Plain\\Entity',
                                'alias' => 'Plain',
                                'is_bundle' => false,
                            ],
                        ],
                    ],
                ],
            ],
            $container->getExtensionConfig('doctrine')
        );
    }

    public function testAnExtensionWithoutEntitiesMapsNothing(): void
    {
        $container = new ContainerBuilder();

        (new BareExtension())->prepend($container);

        self::assertSame([], $container->getExtensionConfig('doctrine'));
    }
}
