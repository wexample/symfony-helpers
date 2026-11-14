<?php

declare(strict_types=1);

namespace Wexample\SymfonyHelpers\Tests\Unit\Helper\EntityHierarchy;

use Doctrine\ORM\Mapping as ORM;

/**
 * An entity of its own, in no hierarchy.
 */
#[ORM\Entity]
class Note extends AbstractRecord
{
}
