<?php

declare(strict_types=1);

namespace Wexample\SymfonyHelpers\Tests\Unit\Repository\Fixtures;

use Wexample\SymfonyHelpers\Repository\AbstractRepository;
use Wexample\SymfonyHelpers\Repository\Traits\DateRepositoryTrait;

class OrderRepository extends AbstractRepository
{
    use DateRepositoryTrait;

    public static function getEntityClassName(): string
    {
        return Order::class;
    }
}
