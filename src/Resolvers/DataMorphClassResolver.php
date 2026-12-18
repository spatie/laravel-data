<?php

namespace Spatie\LaravelData\Resolvers;

use BackedEnum;
use Spatie\LaravelData\Contracts\PropertyMorphableData;
use Spatie\LaravelData\Support\DataClass;
use Spatie\LaravelData\Support\DataConfig;
use Spatie\LaravelData\Support\DataProperty;
use Stringable;
use UnitEnum;

class DataMorphClassResolver
{
    public function __construct(
        protected DataConfig $dataConfig,
    ) {
    }

    /**
     * @param array<int, mixed> $normalizedPayloads
     */
    public function execute(
        DataClass $dataClass,
        array $normalizedPayloads,
    ): ?string {
        if ($dataClass->isAbstract === false || $dataClass->propertyMorphable === false) {
            return null;
        }

        $dataProperties = $dataClass
            ->properties
            ->filter(fn (DataProperty $property) => $property->morphable)
            ->all();

        $morphProperties = [];

        foreach ($dataProperties as $dataProperty) {
            $found = false;

            foreach ($normalizedPayloads as $normalizedPayload) {
                if (! is_array($normalizedPayload)) {
                    continue;
                }

                if (array_key_exists($dataProperty->name, $normalizedPayload)) {
                    $morphProperties[$dataProperty->name] = $this->normalizeValue(
                        $dataProperty,
                        $normalizedPayload[$dataProperty->name],
                    );

                    $found = true;

                    break;
                }

                if (array_key_exists($dataProperty->inputMappedName, $normalizedPayload)) {
                    $morphProperties[$dataProperty->name] = $this->normalizeValue(
                        $dataProperty,
                        $normalizedPayload[$dataProperty->inputMappedName],
                    );

                    $found = true;

                    break;
                }
            }

            if ($found === false && $dataProperty->hasDefaultValue) {
                $morphProperties[$dataProperty->name] = $this->normalizeValue(
                    $dataProperty,
                    $dataProperty->defaultValue,
                );

                $found = true;
            }

            if ($found === false) {
                return null;
            }
        }

        /** @var class-string<PropertyMorphableData> $baseClass */
        $baseClass = $dataClass->name;

        return $baseClass::morph($morphProperties);
    }

    protected function normalizeValue(
        DataProperty $property,
        mixed $value,
    ): string|int|null|BackedEnum|UnitEnum {
        if ($value instanceof Stringable) {
            $value = (string) $value;
        }

        if ($value === null || is_array($value)) {
            return null;
        }

        if (is_object($value) && ! $value instanceof UnitEnum) {
            return null;
        }

        if (
            (is_string($value) || is_numeric($value))
            && $enumClass = $property->type->findAcceptedTypeForBaseType(BackedEnum::class)
        ) {
            return $this->normalizeEnum($enumClass, $value);
        }

        return $value;
    }

    /**
     * @param class-string<BackedEnum> $enumClass
     */
    protected function normalizeEnum(string $enumClass, string|int|float $value): ?BackedEnum
    {
        foreach ($enumClass::cases() as $case) {
            if ((string) $case->value === (string) $value) {
                return $case;
            }
        }

        return null;
    }
}
