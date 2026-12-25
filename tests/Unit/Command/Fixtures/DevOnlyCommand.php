<?php

declare(strict_types=1);

namespace Wexample\SymfonyHelpers\Tests\Unit\Command\Fixtures;

use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;
use Wexample\SymfonyHelpers\Command\Traits\EnvironmentSpecificCommandTrait;

/** A command that only runs in dev, saying whether it would run here. */
class DevOnlyCommand
{
    use EnvironmentSpecificCommandTrait;

    public function wouldRun(): bool
    {
        return $this->isEnvironmentAllowed(new ArrayInput([]), new NullOutput());
    }

    protected function getSupportedEnvExecution(): array
    {
        return ['dev'];
    }
}
