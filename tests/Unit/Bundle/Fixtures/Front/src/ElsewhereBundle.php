<?php

declare(strict_types=1);

namespace Wexample\SymfonyHelpers\Tests\Unit\Bundle\Fixtures\Front\src;

use Wexample\SymfonyHelpers\Class\AbstractBundle;
use Wexample\SymfonyHelpers\Interface\LoaderBundleInterface;

/** A bundle keeping its front files somewhere of its own says where. */
class ElsewhereBundle extends AbstractBundle implements LoaderBundleInterface
{
    public static function getLoaderFrontPaths(): array
    {
        return ['@elsewhere' => '/somewhere/else/'];
    }
}
