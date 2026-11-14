<?php

declare(strict_types=1);

namespace Wexample\SymfonyHelpers\Tests\Unit\Helper;

use PHPUnit\Framework\TestCase;
use Wexample\SymfonyHelpers\Helper\EntityHierarchyHelper;
use Wexample\SymfonyHelpers\Tests\Unit\Helper\EntityHierarchy\ClaudeSession;
use Wexample\SymfonyHelpers\Tests\Unit\Helper\EntityHierarchy\Note;
use Wexample\SymfonyHelpers\Tests\Unit\Helper\EntityHierarchy\Session;

class EntityHierarchyHelperTest extends TestCase
{
    public function testTheRootIsTheTopmostEntity(): void
    {
        $this->assertSame(Session::class, EntityHierarchyHelper::getRootClass(ClaudeSession::class));
        $this->assertSame(Session::class, EntityHierarchyHelper::getRootClass(new ClaudeSession()));
        $this->assertSame(Session::class, EntityHierarchyHelper::getRootClass(Session::class));
        // The abstract class above is no entity: the class stays its own root.
        $this->assertSame(Note::class, EntityHierarchyHelper::getRootClass(Note::class));
    }

    public function testTheRootIsTheSameWhenAskedAgain(): void
    {
        // The second answer comes from the memo: it must be the first one,
        // and the memo of one class must not answer for another.
        EntityHierarchyHelper::getRootClass(ClaudeSession::class);

        $this->assertSame(Session::class, EntityHierarchyHelper::getRootClass(ClaudeSession::class));
        $this->assertSame(Note::class, EntityHierarchyHelper::getRootClass(Note::class));
    }

    public function testTheHierarchyNamesItsRows(): void
    {
        $this->assertTrue(EntityHierarchyHelper::isInHierarchy(ClaudeSession::class));
        $this->assertSame('engine', EntityHierarchyHelper::getDiscriminatorName(ClaudeSession::class));
        $this->assertSame('claude', EntityHierarchyHelper::getDiscriminatorValue(ClaudeSession::class));
        $this->assertSame('session', EntityHierarchyHelper::getDiscriminatorValue(Session::class));
        $this->assertSame(
            ['session' => Session::class, 'claude' => ClaudeSession::class],
            EntityHierarchyHelper::buildDiscriminatorMap([Session::class, ClaudeSession::class])
        );
    }

    public function testAnEntityOutsideAHierarchyHasNoDiscriminator(): void
    {
        $this->assertFalse(EntityHierarchyHelper::isInHierarchy(Note::class));
        $this->assertNull(EntityHierarchyHelper::getDiscriminatorName(Note::class));
        $this->assertNull(EntityHierarchyHelper::getDiscriminatorValue(Note::class));
    }
}
