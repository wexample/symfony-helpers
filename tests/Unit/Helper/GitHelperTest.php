<?php

declare(strict_types=1);

namespace Wexample\SymfonyHelpers\Tests\Unit\Helper;

use DateTime;
use PHPUnit\Framework\TestCase;
use Wexample\SymfonyHelpers\Helper\GitHelper;
use Wexample\SymfonyHelpers\Helper\SystemHelper;

class GitHelperTest extends TestCase
{
    private string $repository;

    protected function setUp(): void
    {
        $this->repository = sys_get_temp_dir().'/git helper '.uniqid();
        mkdir($this->repository);
        $this->git(['init', '--quiet']);

        foreach (['first' => '2026-01-01', 'second' => '2026-01-02', 'third' => '2026-01-03'] as $message => $day) {
            $this->git([
                '-c', 'user.name=Test', '-c', 'user.email=test@example.com',
                'commit', '--quiet', '--allow-empty', '--date='.$day.' 10:00:00', '-m', $message,
            ]);
        }
    }

    protected function tearDown(): void
    {
        SystemHelper::exec(['rm', '-rf', $this->repository]);
    }

    public function testEveryCommitOfAShortHistoryIsRead(): void
    {
        // Fewer commits than the limit: the oldest one closes the list.
        $this->assertSame(['third', 'second', 'first'], $this->messages(GitHelper::readLog($this->repository)));
        $this->assertSame(['third', 'second', 'first'], $this->messages(GitHelper::readLog($this->repository, null)));
    }

    public function testNoMoreCommitsThanTheLimitAreRead(): void
    {
        $this->assertSame(['third', 'second'], $this->messages(GitHelper::readLog($this->repository, 2)));
        $this->assertSame(['third', 'second', 'first'], $this->messages(GitHelper::readLog($this->repository, 3)));
    }

    public function testCommitsAreReadBackToADate(): void
    {
        $this->assertSame(
            ['third', 'second'],
            $this->messages(GitHelper::readLog($this->repository, new DateTime('2026-01-02 00:00:00')))
        );
        // A date before the first commit takes them all.
        $this->assertSame(
            ['third', 'second', 'first'],
            $this->messages(GitHelper::readLog($this->repository, new DateTime('2025-12-31 00:00:00')))
        );
    }

    /**
     * @param object[] $history
     *
     * @return string[]
     */
    private function messages(array $history): array
    {
        return array_map(static fn (object $commit): string => $commit->message, $history);
    }

    private function git(array $arguments): void
    {
        SystemHelper::exec(['git', '-C', $this->repository, ...$arguments]);
    }
}
