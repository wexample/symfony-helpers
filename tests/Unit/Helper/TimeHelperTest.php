<?php

declare(strict_types=1);

namespace Wexample\SymfonyHelpers\Tests\Unit\Helper;

use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Wexample\SymfonyHelpers\Helper\TimeHelper;

class TimeHelperTest extends TestCase
{
    public static function diffProvider(): array
    {
        return [
            // Small enough for PHP to write the float as `5.0E-5`, which
            // bcmul() refused with a ValueError.
            'tiny' => [0.00005, '00:00:00.000050'],
            'one microsecond' => [0.000001, '00:00:00.000001'],
            'half a second' => [0.5, '00:00:00.500000'],
            'float noise' => [1.1 - 1.0, '00:00:00.100000'],
            'minutes' => [125.25, '00:02:05.250000'],
            'hours' => [3 * 3600 + 4 * 60 + 5.000006, '03:04:05.000006'],
            'over a day' => [26 * 3600.0, '26:00:00.000000'],
        ];
    }

    #[DataProvider('diffProvider')]
    public function testFormatMicroTimeDiff(float $diff, string $expected): void
    {
        $this->assertSame($expected, TimeHelper::formatMicroTimeDiff($diff));
    }

    public function testFormatMicroTimeDiffRefusesWhatIsNoDuration(): void
    {
        $this->expectException(InvalidArgumentException::class);

        TimeHelper::formatMicroTimeDiff(0.0);
    }

    public function testGetMicroTimeDiff(): void
    {
        $this->assertSame(
            '01:00:00.000250',
            TimeHelper::getMicroTimeDiff(
                new DateTimeImmutable('2026-01-01 10:00:00.000000'),
                new DateTimeImmutable('2026-01-01 11:00:00.000250')
            )
        );
    }

    public function testGetMicroTimeDiffRefusesAnEndBeforeTheStart(): void
    {
        $this->expectException(InvalidArgumentException::class);

        TimeHelper::getMicroTimeDiff(
            new DateTimeImmutable('2026-01-01 11:00:00'),
            new DateTimeImmutable('2026-01-01 10:00:00')
        );
    }
}
