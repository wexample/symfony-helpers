<?php

declare(strict_types=1);

namespace Wexample\SymfonyHelpers\Tests\Unit\Validator;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Validation;
use Wexample\SymfonyHelpers\Validator\Constraints\File;

class FileValidatorTest extends TestCase
{
    public function testAFileThatIsNotThereIsLeftAlone(): void
    {
        // Symfony's own constraint would say the file could not be found.
        self::assertCount(0, Validation::createValidator()->validate('/nowhere/picture.png', new File()));
    }

    public function testAFileThatIsThereIsCheckedAsSymfonyChecksIt(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'file-validator');
        file_put_contents($path, str_repeat('a', 2048));

        try {
            self::assertCount(1, Validation::createValidator()->validate($path, new File(maxSize: '1k')));
            self::assertCount(0, Validation::createValidator()->validate($path, new File(maxSize: '4k')));
        } finally {
            unlink($path);
        }
    }
}
