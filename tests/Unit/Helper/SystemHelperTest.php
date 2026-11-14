<?php

declare(strict_types=1);

namespace Wexample\SymfonyHelpers\Tests\Unit\Helper;

use PHPUnit\Framework\TestCase;
use Wexample\SymfonyHelpers\Helper\SystemHelper;

class SystemHelperTest extends TestCase
{
    public function testEachArgumentReachesTheProgramAsGiven(): void
    {
        // Quoted, a `;` is text: it does not start a second command.
        $this->assertSame(
            "it's; echo injected",
            SystemHelper::exec(['printf', '%s', "it's; echo injected"])
        );
    }

    public function testTheWorkingDirectoryIsEntered(): void
    {
        $dir = sys_get_temp_dir().'/system helper '.uniqid();
        mkdir($dir);

        try {
            $this->assertSame(realpath($dir), SystemHelper::exec(['pwd', '-P'], $dir));
        } finally {
            rmdir($dir);
        }
    }

    public function testACommandPrintingNothingGivesAnEmptyString(): void
    {
        $this->assertSame('', SystemHelper::exec(['true']));
    }

    public function testTheOwnerOfAFileIsNamed(): void
    {
        $this->assertNotSame('', SystemHelper::getFileOwner(__FILE__));
        $this->assertSame('', SystemHelper::getFileOwner(__DIR__.'/missing-'.uniqid()));
    }
}
