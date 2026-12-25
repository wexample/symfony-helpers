<?php

declare(strict_types=1);

namespace Wexample\SymfonyHelpers\Tests\Unit\Repository;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query\Expr;
use Doctrine\ORM\QueryBuilder;
use PHPUnit\Framework\TestCase;
use Wexample\SymfonyHelpers\Repository\Traits\SearchableRepositoryTrait;

/**
 * A search narrows a list further: it never brings back what the list's own
 * filters had left out.
 */
class SearchableRepositoryTraitTest extends TestCase
{
    public function testASearchKeepsTheFiltersTheListAlreadyHad(): void
    {
        $builder = $this->builder()->andWhere('mail.recipient = :recipient');

        $this->repository()->querySearchLike($builder, ['subject', 'body'], 'invoice');

        $this->assertSame(
            'SELECT mail FROM Mail mail WHERE mail.recipient = :recipient AND (mail.subject LIKE :stringLike OR mail.body LIKE :stringLike)',
            $builder->getDQL()
        );
        $this->assertSame('%invoice%', $builder->getParameter('stringLike')->getValue());
    }

    public function testTheWaysToMatchOneSearchAreAlternatives(): void
    {
        $builder = $this->builder()->andWhere('mail.recipient = :recipient');
        $repository = $this->repository();

        // As a repository's querySearch() does: the text in these fields, or the number in that one.
        $repository->querySearchLike($builder, 'subject', '150');
        $repository->querySearchNumber($builder, 'amount', 150);

        $this->assertSame(
            'SELECT mail FROM Mail mail WHERE mail.recipient = :recipient AND (mail.subject LIKE :stringLike OR mail.amount = :stringEqual)',
            $builder->getDQL()
        );
    }

    public function testAFilterAddedAfterTheSearchHoldsToo(): void
    {
        $builder = $this->builder();

        $this->repository()->querySearchLike($builder, 'subject', 'invoice');
        $builder->andWhere('mail.archived = false');

        $this->assertSame(
            'SELECT mail FROM Mail mail WHERE mail.subject LIKE :stringLike AND mail.archived = false',
            $builder->getDQL()
        );
    }

    public function testASearchInNoFieldLeavesTheQueryAsItWas(): void
    {
        $builder = $this->builder()->andWhere('mail.recipient = :recipient');

        $this->repository()->querySearchLike($builder, [], 'invoice');

        $this->assertSame('SELECT mail FROM Mail mail WHERE mail.recipient = :recipient', $builder->getDQL());
    }

    private function builder(): QueryBuilder
    {
        $entityManager = $this->createStub(EntityManagerInterface::class);
        $entityManager->method('getExpressionBuilder')->willReturn(new Expr());

        return (new QueryBuilder($entityManager))->select('mail')->from('Mail', 'mail');
    }

    private function repository(): object
    {
        return new class () {
            use SearchableRepositoryTrait;

            public function querySearch(QueryBuilder $builder, string $string): void
            {
            }

            public function queryField(string $field): string
            {
                return 'mail.'.$field;
            }
        };
    }
}
