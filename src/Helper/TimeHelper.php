<?php

namespace Wexample\SymfonyHelpers\Helper;

use DateTimeInterface;
use InvalidArgumentException;

class TimeHelper
{
    public static function calcMicroTime(DateTimeInterface $dateTime): float
    {
        return floatval($dateTime->format('U.u'));
    }

    public static function formatMicroTimeDiff(float $timeDiff): string
    {
        if ($timeDiff <= 0) {
            throw new InvalidArgumentException('Time difference must be greater than 0');
        }

        // Counted in whole microseconds from the start: a float handed to
        // bcmul() is written as `5.0E-5` once small enough, which it refuses,
        // and rounding once keeps the float noise of a subtraction (0.1 read
        // as 0.0999999) from showing in the last digit.
        $microTime = (int) round($timeDiff * 1_000_000);

        $hours = intdiv($microTime, 3_600_000_000);
        $microTime -= $hours * 3_600_000_000;

        $minutes = intdiv($microTime, 60_000_000);
        $microTime -= $minutes * 60_000_000;

        $seconds = intdiv($microTime, 1_000_000);
        $microSeconds = $microTime - $seconds * 1_000_000;

        return sprintf("%02d:%02d:%02d.%06d", $hours, $minutes, $seconds, $microSeconds);
    }

    public static function getMicroTimeDiff(
        DateTimeInterface $dateStart,
        DateTimeInterface $dateEnd
    ): string {
        if ($dateStart > $dateEnd) {
            throw new InvalidArgumentException('$dateStart must be earlier than $dateEnd');
        }

        $microTimeA = self::calcMicroTime($dateStart);
        $microTimeB = self::calcMicroTime($dateEnd);

        return self::formatMicroTimeDiff(
            $microTimeB - $microTimeA
        );
    }
}
