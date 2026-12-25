<?php

declare(strict_types=1);

namespace Wexample\SymfonyHelpers\Tests\Unit\Routing;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Routing\Attribute\Route;
use Wexample\SymfonyHelpers\Routing\Traits\RoutePathBuilderTrait;

/**
 * A route added beside a controller's own takes the path and the name its
 * Route attribute gives — read the same way whatever the symfony installed.
 */
class RoutePathBuilderTraitTest extends TestCase
{
    public function testARouteIsBuiltUnderThePathAndTheNameOfItsController(): void
    {
        $builder = new class () {
            use RoutePathBuilderTrait {
                buildRoutePathFromController as public;
                buildRouteNameFromController as public;
            }
        };
        $controller = new #[Route(path: '/account/', name: 'account_')] class {
        };

        $this->assertSame('/account/two-factor', $builder->buildRoutePathFromController($controller, 'twoFactor'));
        $this->assertSame('account_twoFactor', $builder->buildRouteNameFromController($controller, 'twoFactor'));
    }

    public function testAControllerWithoutARouteGivesNone(): void
    {
        $builder = new class () {
            use RoutePathBuilderTrait {
                buildRoutePathFromController as public;
                buildRouteNameFromController as public;
            }
        };

        $this->assertNull($builder->buildRoutePathFromController(new class () {
        }, 'index'));
        $this->assertNull($builder->buildRouteNameFromController(new class () {
        }, 'index'));
    }
}
