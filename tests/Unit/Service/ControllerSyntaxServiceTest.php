<?php

declare(strict_types=1);

namespace Wexample\SymfonyHelpers\Tests\Unit\Service;

use PHPUnit\Framework\TestCase;
use Wexample\SymfonyHelpers\Service\Syntax\ControllerSyntaxService;

/**
 * Where the test of a controller is expected, read off the entity's class.
 */
class ControllerSyntaxServiceTest extends TestCase
{
    public function testTheTestOfAControllerIsFoundUnderItsRole(): void
    {
        $this->assertSame(
            'App\\Tests\\Integration\\Role\\Admin\\Controller\\InvoiceTest',
            ControllerSyntaxService::buildControllerTestPath('App\\Entity\\Invoice', 'Admin')
        );
    }

    public function testASubDirectoryAndTheEntitysOwnAreKept(): void
    {
        $this->assertSame(
            'App\\Tests\\Integration\\Role\\User\\Api\\Controller\\Sub\\InvoiceTest',
            ControllerSyntaxService::buildControllerTestPath('App\\Entity\\Sub\\Invoice', 'User', 'Api')
        );
    }
}
