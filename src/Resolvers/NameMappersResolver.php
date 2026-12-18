<?php

namespace Spatie\LaravelData\Resolvers;

use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\MapOutputName;
use Spatie\LaravelData\Mappers\NameMapper;
use Spatie\LaravelData\Mappers\ProvidedNameMapper;
use Spatie\LaravelData\Support\DataAttributesCollection;

class NameMappersResolver
{
    /** @var array<class-string<NameMapper>, NameMapper> */
    protected array $resolvedMappers = [];

    /**
     * @return array{
     *     inputNameMapper: ?NameMapper,
     *     outputNameMapper: ?NameMapper,
     * }
     */
    public function execute(
        DataAttributesCollection $propertyAttributes,
        ?DataAttributesCollection $classAttributes = null,
    ): array {
        return [
            'inputNameMapper' => $this->resolveNameMapper(
                MapInputName::class,
                'input',
                $propertyAttributes,
                $classAttributes,
                config('data.name_mapping_strategy.input'),
            ),
            'outputNameMapper' => $this->resolveNameMapper(
                MapOutputName::class,
                'output',
                $propertyAttributes,
                $classAttributes,
                config('data.name_mapping_strategy.output'),
            ),
        ];
    }

    /**
     * @param class-string<MapInputName|MapOutputName> $attributeClass
     * @param 'input'|'output' $direction
     * @param DataAttributesCollection $propertyAttributes
     * @param ?DataAttributesCollection $classAttributes
     * @param ?string $globalMapper
     */
    protected function resolveNameMapper(
        string $attributeClass,
        string $direction,
        DataAttributesCollection $propertyAttributes,
        ?DataAttributesCollection $classAttributes,
        ?string $globalMapper,
    ): ?NameMapper {
        $propertyAttribute = $propertyAttributes->first($attributeClass)
            ?? $propertyAttributes->first(MapName::class);

        if ($propertyAttribute !== null) {
            return $this->resolveMapper($propertyAttribute->{$direction});
        }

        $classAttribute = $classAttributes?->first($attributeClass)
            ?? $classAttributes?->first(MapName::class);

        if ($classAttribute !== null) {
            return $this->resolveMapper($classAttribute->{$direction});
        }

        if ($globalMapper === null) {
            return null;
        }

        return $this->resolveMapper($globalMapper);
    }

    protected function resolveMapper(int|string|NameMapper $value): NameMapper
    {
        if (is_int($value)) {
            return new ProvidedNameMapper($value);
        }

        if ($value instanceof NameMapper) {
            return $value;
        }

        if (is_a($value, NameMapper::class, true)) {
            return $this->resolvedMappers[$value] ??= resolve($value);
        }

        return new ProvidedNameMapper($value);
    }
}
