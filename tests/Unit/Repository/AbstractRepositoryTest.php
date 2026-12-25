<?php

declare(strict_types=1);

namespace Wexample\SymfonyHelpers\Tests\Unit\Repository;

use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Query\Parameter;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use PHPUnit\Framework\TestCase;
use Wexample\SymfonyHelpers\Tests\Unit\Repository\Fixtures\Customer;
use Wexample\SymfonyHelpers\Tests\Unit\Repository\Fixtures\Order;
use Wexample\SymfonyHelpers\Tests\Unit\Repository\Fixtures\OrderRepository;

/**
 * The query helpers add to a builder they are handed: what one of them
 * filters on must still be there once the next one has been called.
 */
class AbstractRepositoryTest extends TestCase
{
    public function testALowerAndAnUpperBoundOnOneDateFieldAreBothKept(): void
    {
        $repository = $this->repository();
        $builder = $repository->createOrGetQueryBuilder();

        $repository->queryDateAfter('dateCreated', new DateTimeImmutable('2026-01-01 00:00:00'), $builder);
        $repository->queryDateBefore('dateCreated', new DateTimeImmutable('2026-01-31 23:59:59'), $builder);

        $this->assertSame(
            ['2026-01-01 00:00:00', '2026-01-31 23:59:59'],
            $this->boundValues($builder)
        );

        $field = $repository->queryField('dateCreated');
        $this->assertStringContainsString($field.' >= :dateCreatedDateStart', $builder->getDQL());
        $this->assertStringContainsString($field.' <= :dateCreatedDateEnd', $builder->getDQL());
    }

    public function testAFieldOfAJoinedEntityDoesNotTakeTheValueOfTheRootFieldOfTheSameName(): void
    {
        $repository = $this->repository();
        $builder = $repository->createOrGetQueryBuilder();

        $repository->queryByField('status', 'open', builder: $builder);
        $repository->queryByField('status', 'solvent', entityName: Customer::class, builder: $builder);

        $this->assertSame(['open', 'solvent'], $this->boundValues($builder));

        // The root's field keeps the name it always had.
        $this->assertStringContainsString(
            $repository->queryField('status').' = :statusValue',
            $builder->getDQL()
        );
    }

    /**
     * @return list<mixed> the values the builder binds, in the order they were given
     */
    private function boundValues(QueryBuilder $builder): array
    {
        return array_values(array_map(
            static fn (Parameter $parameter): mixed => $parameter->getValue(),
            $builder->getParameters()->toArray()
        ));
    }

    private function repository(): OrderRepository
    {
        $entityManager = $this->createStub(EntityManagerInterface::class);
        $entityManager->method('getClassMetadata')->willReturn(new ClassMetadata(Order::class));
        $entityManager->method('createQueryBuilder')->willReturnCallback(
            static fn (): QueryBuilder => new QueryBuilder($entityManager)
        );

        $registry = $this->createStub(ManagerRegistry::class);
        $registry->method('getManagerForClass')->willReturn($entityManager);

        return new OrderRepository($registry);
    }
}
