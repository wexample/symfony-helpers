<?php

declare(strict_types=1);

namespace Wexample\SymfonyHelpers\Tests\Unit\Helper;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\Uuid;
use Wexample\SymfonyHelpers\Entity\AbstractEntity;
use Wexample\SymfonyHelpers\Helper\EntityHelper;

class EntityHelperTest extends TestCase
{
    public function testTheIdOfAnEntityIsRead(): void
    {
        $entity = new class () extends AbstractEntity {
        };

        $this->assertSame($entity->getId(), EntityHelper::getId($entity));
    }

    public function testAnIdOrNothingComesBackAsGiven(): void
    {
        $id = Uuid::v7();

        $this->assertSame($id, EntityHelper::getId($id));
        $this->assertNull(EntityHelper::getId(null));
    }
}
