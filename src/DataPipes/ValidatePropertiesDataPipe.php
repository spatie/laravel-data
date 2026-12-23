<?php

namespace Spatie\LaravelData\DataPipes;

use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Spatie\LaravelData\Support\Creation\CreationContext;
use Spatie\LaravelData\Support\Creation\ValidationStrategy;
use Spatie\LaravelData\Support\DataClass;
use Spatie\LaravelData\Support\DataContainer;
use Spatie\LaravelData\Support\DataProperty;

class ValidatePropertiesDataPipe implements DataPipe
{
    public function handle(
        mixed $payload,
        DataClass $class,
        array $properties,
        CreationContext $creationContext
    ): array {
        if ($creationContext->validationStrategy === ValidationStrategy::Disabled) {
            return $properties;
        }

        if ($creationContext->validationStrategy === ValidationStrategy::AlreadyRan) {
            return $creationContext->currentPath === []
                ? $properties
                : $this->removeUnmappedPropertyNames($class, $properties, $creationContext);
        }

        if ($creationContext->validationStrategy === ValidationStrategy::OnlyRequests && ! $payload instanceof Request) {
            return $properties;
        }

        $validator = DataContainer::get()->dataValidatorResolver()->execute(
            $class->name,
            $this->restoreInputNames($class, $properties, $creationContext),
            $creationContext->scenario,
        );

        DataContainer::get()->validatedPayloadResolver()->execute($class->name, $validator);

        $creationContext->validationStrategy = ValidationStrategy::AlreadyRan;

        return $this->removeUnmappedPropertyNames($class, $properties, $creationContext);
    }

    protected function removeUnmappedPropertyNames(
        DataClass $class,
        array $properties,
        CreationContext $creationContext
    ): array {
        if ($creationContext->mapPropertyNames === false) {
            return $properties;
        }

        $input = $this->restoreInputNames($class, $properties, $creationContext);

        $unmappedPropertyNames = $class->properties
            ->filter(fn (DataProperty $property) => $property->inputMappedName !== null)
            ->reject(fn (DataProperty $property) => $this->hasPath($input, $property->inputMappedName))
            ->map(fn (DataProperty $property) => $property->name)
            ->all();

        return array_diff_key($properties, array_flip($unmappedPropertyNames));
    }

    /**
     * Mapping writes values under property names. When such a name is also the input name of
     * another property, validation has to see what the payload had there.
     */
    protected function restoreInputNames(
        DataClass $class,
        array $properties,
        CreationContext $creationContext
    ): array {
        $original = $creationContext->propertiesBeforeMapping;

        if ($original === null) {
            return $properties;
        }

        foreach ($class->properties as $property) {
            if ($property->inputMappedName === null) {
                continue;
            }

            $key = explode('.', $property->inputMappedName)[0];

            $mappedName = $class->properties->get($key)?->inputMappedName;

            if ($mappedName === null || $mappedName === $key) {
                continue;
            }

            if (array_key_exists($key, $original)) {
                $properties[$key] = $original[$key];
            } else {
                unset($properties[$key]);
            }
        }

        return $properties;
    }

    protected function hasPath(array $properties, string $path): bool
    {
        $value = $properties;

        foreach (explode('.', $path) as $segment) {
            if (! Arr::accessible($value) || ! Arr::exists($value, $segment)) {
                return false;
            }

            $value = $value[$segment];
        }

        return true;
    }
}
