<?php

declare(strict_types=1);

namespace Wexample\SymfonyHelpers\Tests\Unit\Helper;

use PHPUnit\Framework\TestCase;
use Wexample\SymfonyHelpers\Helper\NumberHelper;

class NumberHelperTest extends TestCase
{
    public function testTextThatIsNoNumberIsNoWholeNumber(): void
    {
        $this->assertFalse(NumberHelper::isWholeNumber('abc'));
        $this->assertFalse(NumberHelper::isWholeNumber(''));
        $this->assertFalse(NumberHelper::isWholeNumber('12abc'));
    }

    public function testAWholeNumberIsToldFromOneWithDecimals(): void
    {
        $this->assertTrue(NumberHelper::isWholeNumber(12));
        $this->assertTrue(NumberHelper::isWholeNumber(12.0));
        $this->assertTrue(NumberHelper::isWholeNumber('12'));
        $this->assertTrue(NumberHelper::isWholeNumber('12.0'));
        $this->assertTrue(NumberHelper::isWholeNumber('-3'));
        $this->assertFalse(NumberHelper::isWholeNumber(12.5));
        $this->assertFalse(NumberHelper::isWholeNumber('12.5'));
    }
}
