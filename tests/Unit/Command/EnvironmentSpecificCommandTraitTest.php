<?php

declare(strict_types=1);

namespace Wexample\SymfonyHelpers\Tests\Unit\Command;

use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBag;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Wexample\SymfonyHelpers\Tests\Unit\Command\Fixtures\DevOnlyCommand;

class EnvironmentSpecificCommandTraitTest extends TestCase
{
    public function testAnAutowiredCommandKnowsTheEnvironmentItRunsIn(): void
    {
        $this->assertTrue($this->autowiredCommand('dev')->wouldRun());
        $this->assertFalse($this->autowiredCommand('prod')->wouldRun());
    }

    /**
     * The command as a container builds it, nothing said but `autowire`: the
     * parameters reach it through the setter the trait brings.
     */
    private function autowiredCommand(string $environment): DevOnlyCommand
    {
        $container = new ContainerBuilder();
        $container->register(ParameterBagInterface::class, ParameterBag::class)
            ->setArguments([['kernel.environment' => $environment]]);
        $container->register(DevOnlyCommand::class)
            ->setAutowired(true)
            ->setPublic(true);
        $container->compile();

        return $container->get(DevOnlyCommand::class);
    }
}
