<?php

declare(strict_types=1);

namespace Wexample\SymfonyHelpers\Tests\Unit\Bundle\Fixtures\Front\src;

use Wexample\SymfonyHelpers\Class\AbstractBundle;
use Wexample\SymfonyHelpers\Interface\LoaderBundleInterface;

/** A bundle laid as the suite's are: `assets/` beside `src/`, nothing said. */
class FrontBundle extends AbstractBundle implements LoaderBundleInterface
{
}
