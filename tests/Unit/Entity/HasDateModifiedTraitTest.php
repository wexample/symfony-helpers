<?php

namespace Wexample\SymfonyHelpers\Tests\Unit\Entity;

use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\PreUpdateEventArgs;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\Clock;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Clock\NativeClock;
use Wexample\SymfonyHelpers\Entity\Traits\HasDateModifiedTrait;

class HasDateModifiedTraitTest extends TestCase
{
    protected function setUp(): void
    {
        Clock::set(new MockClock('2026-12-23 10:00:00'));
    }

    protected function tearDown(): void
    {
        Clock::set(new NativeClock());
    }

    public function testNeverChangedItHasNone(): void
    {
        $this->assertNull($this->entity()->getDateModified());
    }

    public function testASaveChangingItDatesIt(): void
    {
        $entity = $this->entity();

        $entity->updateDateModified($this->event($entity, ['title' => ['Old', 'New']]));

        $this->assertEquals(new DateTimeImmutable('2026-12-23 10:00:00'), $entity->getDateModified());
    }

    public function testADateSetInTheSameSaveWins(): void
    {
        $entity = $this->entity()->setDateModified(new DateTimeImmutable('2025-06-01 08:00:00'));

        $entity->updateDateModified($this->event($entity, [
            'title' => ['Old', 'New'],
            'dateModified' => [null, new DateTimeImmutable('2025-06-01 08:00:00')],
        ]));

        $this->assertEquals(new DateTimeImmutable('2025-06-01 08:00:00'), $entity->getDateModified());
    }

    private function entity(): object
    {
        return new class () {
            use HasDateModifiedTrait;
        };
    }

    /**
     * @param array<string, array{mixed, mixed}> $changes
     */
    private function event(
        object $entity,
        array $changes
    ): PreUpdateEventArgs {
        $changeSet = $changes;

        return new PreUpdateEventArgs($entity, $this->createStub(EntityManagerInterface::class), $changeSet);
    }
}
