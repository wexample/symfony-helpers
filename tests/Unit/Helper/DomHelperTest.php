<?php

declare(strict_types=1);

namespace Wexample\SymfonyHelpers\Tests\Unit\Helper;

use PHPUnit\Framework\TestCase;
use Wexample\SymfonyHelpers\Helper\DomHelper;

class DomHelperTest extends TestCase
{
    public function testTheRulesOfAStyleArrayAreSeparated(): void
    {
        $this->assertSame(
            'style="color:red;font-size:12px"',
            DomHelper::arrayToAttributes(['style' => ['color' => 'red', 'font-size' => 12.0]])
        );
    }

    public function testASingleRuleIsWrittenAlone(): void
    {
        $this->assertSame(
            'style="color:red"',
            DomHelper::arrayToAttributes(['style' => ['color' => 'red']])
        );
    }
}
