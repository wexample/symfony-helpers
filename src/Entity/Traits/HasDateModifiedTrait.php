<?php

namespace Wexample\SymfonyHelpers\Entity\Traits;

use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Event\PreUpdateEventArgs;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Clock\Clock;

/**
 * When an entity was last changed, as schema.org's `dateModified` reads it:
 * none until its first change, then the moment of each save that changes it
 * — Symfony's clock, which a test moves.
 *
 * A date set by hand in the same save wins: an import bringing a date of its
 * own keeps it, run once or again.
 *
 * Doctrine calls an entity's callbacks only when the class says it has some:
 * the entity carries `#[ORM\HasLifecycleCallbacks]`, a trait having no say on
 * its class.
 */
trait HasDateModifiedTrait
{
    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    protected ?DateTimeImmutable $dateModified = null;

    public function getDateModified(): ?DateTimeImmutable
    {
        return $this->dateModified;
    }

    public function setDateModified(?DateTimeImmutable $dateModified): static
    {
        $this->dateModified = $dateModified;

        return $this;
    }

    #[ORM\PreUpdate]
    public function updateDateModified(PreUpdateEventArgs $event): void
    {
        if ($event->hasChangedField('dateModified')) {
            return;
        }

        $this->dateModified = DateTimeImmutable::createFromInterface(Clock::get()->now());
    }
}
