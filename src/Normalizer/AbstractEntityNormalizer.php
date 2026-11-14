<?php

namespace Wexample\SymfonyHelpers\Normalizer;

use ArrayObject;
use Doctrine\Common\Collections\Collection;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Serializer\Normalizer\DateTimeNormalizer;
use Symfony\Component\Serializer\Normalizer\NormalizerAwareInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerAwareTrait;
use Symfony\Contracts\Service\Attribute\Required;
use Wexample\Helpers\Helper\ClassHelper;
use Wexample\PhpDate\Helper\DateHelper;
use Wexample\SymfonyHelpers\Attribute\WorkerSafe;
use Wexample\SymfonyHelpers\Entity\AbstractEntity;
use Wexample\SymfonyHelpers\Entity\Traits\Manipulator\EntityManipulatorTrait;
use Wexample\SymfonyHelpers\Helper\EntityHelper;
use Wexample\SymfonyHelpers\Helper\EntityHierarchyHelper;
use Wexample\SymfonyHelpers\Helper\VariableHelper;
use Wexample\SymfonyHelpers\Interface\HeadStructuredDataProviderInterface;
use Wexample\SymfonyHelpers\Interface\NormalizableDataInterface;

abstract class AbstractEntityNormalizer extends AbstractNormalizer implements NormalizerAwareInterface
{
    use EntityManipulatorTrait;
    use NormalizerAwareTrait;

    #[WorkerSafe('A setting of the normalizer class, never changed at runtime.')]
    public bool $isEntrypoint = true;

    /**
     * Null where the normalizer is built outside the container — a test —:
     * it then answers for its own class alone.
     */
    #[WorkerSafe('The registry of the normalizers, the same for every request.')]
    protected ?EntityNormalizerRegistry $entityNormalizerRegistry = null;

    /**
     * Built at the first date normalized and kept: it holds nothing but its
     * defaults, the format of each call being passed with the call.
     */
    #[WorkerSafe('A stateless DateTimeNormalizer, the context being given at each call.')]
    private ?DateTimeNormalizer $dateTimeNormalizer = null;

    #[Required]
    public function setEntityNormalizerRegistry(
        #[Autowire(service: EntityNormalizerRegistry::class)]
        ?EntityNormalizerRegistry $registry
    ): void {
        $this->entityNormalizerRegistry = $registry;
    }

    /**
     * @param AbstractEntity $data
     * @param string|null $format
     * @param array $context
     * @return array|string|int|float|bool|ArrayObject|null
     */
    public function normalize(
        mixed $data,
        ?string $format = null,
        array $context = []
    ): array|string|int|float|bool|ArrayObject|null {
        // A subclass with a normalizer of its own goes to it, whichever one
        // the caller holds: a listing of sessions is normalized through the
        // session normalizer and still says what each row turns out to be.
        $nearest = $this->delegates() ? $this->entityNormalizerRegistry?->findFor($data) : null;

        if ($nearest && $nearest !== $this) {
            return $nearest->normalize($data, $format, $context);
        }

        $entity = $this->normalizeEntity(
            entity: $data,
            format: $format,
            context: $context
        );

        if ($entity instanceof NormalizableDataInterface) {
            $entity = $entity->toArray();
        }

        // What the row turns out to be, under the name the root gave the
        // column: the one word the browser reads to tell the kinds apart.
        if (is_array($entity) && null !== $discriminator = EntityHierarchyHelper::getDiscriminatorName($data)) {
            $entity[$discriminator] = EntityHierarchyHelper::getDiscriminatorValue($data);
        }

        $relationships = $this->normalizeRelationships(
            entity: $data,
            format: $format,
            context: $context
        );

        $metadata = $this->normalizeMetadata(
            entity: $data,
            format: $format,
            context: $context
        );

        $autoRelationships = [];

        if (is_array($entity)) {
            $autoRelationships = $this->collectRelationshipsFromEntityData(
                $entity,
                $format,
                $context
            );
        }

        if (is_array($metadata)) {
            $autoRelationships = $autoRelationships + $this->collectRelationshipsFromEntityData(
                $metadata,
                $format,
                $context
            );
        }

        $relationships = $relationships + $autoRelationships;

        return [
            // The hierarchy's name: a subclass is one more kind of the same entity.
            'type' => ClassHelper::getFieldName(EntityHierarchyHelper::getRootClass($data)),
            'entity' => $entity,
            'metadata' => $metadata,
            'relationships' => $relationships,
        ];
    }

    /**
     * Whether an entity whose class has a nearer normalizer goes to it. A
     * normalizer that is a view of its own — one shape whatever the subclass,
     * called by name — answers false and normalizes every row itself.
     */
    protected function delegates(): bool
    {
        return true;
    }

    protected function normalizeRelationships(
        AbstractEntity $entity,
        ?string $format = null,
        array $context = []
    ): array|string|int|float|bool|ArrayObject|null {
        return [];
    }

    protected function normalizeMetadata(
        AbstractEntity $entity,
        ?string $format = null,
        array $context = []
    ): array|string|int|float|bool|ArrayObject|null {
        return [];
    }

    protected function normalizeEntity(
        AbstractEntity $entity,
        ?string $format = null,
        array $context = []
    ): array|string|int|float|bool|ArrayObject|NormalizableDataInterface|null {
        return [
            $this->buildIdKey() => $this->buildIdValue($entity, $context),
        ];
    }

    protected function shouldAutoRelationships(array $context = []): bool
    {
        return ($context['auto_relationships'] ?? true) === true;
    }

    /**
     * Replaces every related entity found in $entityData by its id.
     *
     * The related items themselves are collected only for the entrypoint item:
     * nested items reference their own relations by id only, so a single
     * response never cascades through the whole entity graph.
     */
    protected function collectRelationshipsFromEntityData(
        array &$entityData,
        ?string $format = null,
        array $context = []
    ): array {
        $relationships = [];

        foreach ($entityData as $key => $value) {
            $entityData[$key] = $this->extractRelationshipsFromValue(
                $value,
                $relationships,
                $format,
                $context
            );
        }

        return $relationships;
    }

    protected function extractRelationshipsFromValue(
        mixed $value,
        array &$relationships,
        ?string $format = null,
        array $context = []
    ): mixed {
        if ($value instanceof AbstractEntity) {
            $id = (string) $value->getId();

            if ($this->shouldAutoRelationships($context) && isset($this->normalizer)) {
                $nestedContext = $context;
                $nestedContext['auto_relationships'] = false;

                $relationships[$id] = $this->normalizer->normalize(
                    $value,
                    $format,
                    $nestedContext
                );
            }

            return $id;
        }

        if ($value instanceof Collection) {
            $normalized = [];
            foreach ($value as $item) {
                $normalized[] = $this->extractRelationshipsFromValue(
                    $item,
                    $relationships,
                    $format,
                    $context
                );
            }

            return $normalized;
        }

        if (is_array($value)) {
            foreach ($value as $index => $item) {
                $value[$index] = $this->extractRelationshipsFromValue(
                    $item,
                    $relationships,
                    $format,
                    $context
                );
            }

            return $value;
        }

        return $value;
    }

    protected function buildIdKey(): string
    {
        return VariableHelper::ID;
    }

    protected function buildIdValue(
        AbstractEntity $object,
        array $context = []
    ): string {
        return (string) $object->getId();
    }

    public function getSupportedTypes(?string $format): array
    {
        $types = [static::getEntityClassName() => true];

        // A class of a hierarchy answers for subclasses it cannot list, those
        // living in other packages: the serializer is to ask each time.
        if (EntityHierarchyHelper::isInHierarchy(static::getEntityClassName())) {
            $types['object'] = false;
        }

        return $types;
    }

    public function supportsNormalization(
        mixed $data,
        ?string $format = null,
        array $context = []
    ): bool {
        // The schema.org description of an entity has a shape of its own.
        if (! $this->isEntrypoint || HeadStructuredDataProviderInterface::FORMAT_SCHEMA_ORG === $format) {
            return false;
        }

        // Its own class, and the subclasses no other normalizer is nearer to.
        return $this->entityNormalizerRegistry
            ? $this->entityNormalizerRegistry->findFor($data) === $this
            : ClassHelper::isClassPath($data, static::getEntityClassName());
    }

    protected function normalizeDateTimeOrNull(
        \DateTimeInterface|null $dateTime,
        array $context = []
    ): ?string {
        return $dateTime ? $this->normalizeDateTime($dateTime, $context) : null;
    }

    protected function normalizeDateTime(
        \DateTimeInterface $dateTime,
        array $context = []
    ): string {
        if ($dateTimeFormat = $this->getDefaultDateTimeSerializationFormat()) {
            $context[DateTimeNormalizer::FORMAT_KEY] = $dateTimeFormat;
        }

        $this->dateTimeNormalizer ??= new DateTimeNormalizer();

        return $this->dateTimeNormalizer->normalize($dateTime, null, $context);
    }

    protected function getDefaultDateTimeSerializationFormat(): ?string
    {
        // Use this popular format for apis.
        return DateHelper::DATE_PATTERN_TIME_ZULU;
    }

    /**
     * @param array<AbstractEntity>|Collection<AbstractEntity> $entities
     * @param string|null $format
     * @param array $context
     * @return array
     */
    public function normalizeEntitiesCollection(
        array|Collection $entities,
        ?string $format = null,
        array $context = []
    ): array {
        return $this->normalizeCollection(
            // Sort entities to maintain a constant order across exports.
            EntityHelper::sortById($entities),
            $format,
            $context
        );
    }
}
