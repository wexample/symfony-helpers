<?php

namespace Wexample\SymfonyHelpers\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Wexample\SymfonyHelpers\Helper\RequestHelper;
use Wexample\SymfonyHelpers\Helper\TypesHelper;

class RequestHelperTest extends TestCase
{
    public function testAValueAskedAsTextStaysText(): void
    {
        $this->assertSame('411', RequestHelper::parseRequestValue('411', TypesHelper::STRING));
        $this->assertSame('007', RequestHelper::parseRequestValue('007', TypesHelper::STRING));
        $this->assertSame('true', RequestHelper::parseRequestValue('true', TypesHelper::STRING));
    }

    public function testOtherValuesAreRead(): void
    {
        $this->assertSame(411, RequestHelper::parseRequestValue('411', TypesHelper::INTEGER));
        $this->assertSame(1.5, RequestHelper::parseRequestValue('1.5'));
        $this->assertTrue(RequestHelper::parseRequestValue('1', TypesHelper::BOOLEAN));
    }

    public function testABooleanIsReadFromTheQueryString(): void
    {
        $this->assertTrue(RequestHelper::getQueryBoolean(new Request(['draft' => 'true']), 'draft'));
        $this->assertFalse(RequestHelper::getQueryBoolean(new Request(['draft' => 'false']), 'draft'));
        $this->assertFalse(RequestHelper::getQueryBoolean(new Request(), 'draft'));
    }

    public function testABooleanIsLookedForWhereTheRequestUsedToLook(): void
    {
        // A route parameter first, then the query string, then the posted
        // fields: the order Request::get() had.
        $this->assertTrue(RequestHelper::getQueryBoolean(new Request(request: ['draft' => 'true']), 'draft'));
        $this->assertFalse(RequestHelper::getQueryBoolean(
            new Request(query: ['draft' => 'true'], attributes: ['draft' => 'false']),
            'draft'
        ));
    }
}
