<?php

namespace Spatie\LaravelData\Support;

use Illuminate\Http\Request;
use Spatie\LaravelData\DataPipes\AuthorizedDataPipe;
use Spatie\LaravelData\DataPipes\DataPipe;
use Spatie\LaravelData\DataPipes\ValidatePropertiesDataPipe;
use Spatie\LaravelData\Exceptions\CannotCreateData;
use Spatie\LaravelData\Normalizers\Normalized\Normalized;
use Spatie\LaravelData\Normalizers\Normalized\UnknownProperty;
use Spatie\LaravelData\Normalizers\Normalizer;
use Spatie\LaravelData\Support\Creation\CreationContext;
use Spatie\LaravelData\Support\Creation\ValidationStrategy;

class ResolvedDataPipeline
{
    /**
     * @param array<Normalizer> $normalizers
     * @param array<DataPipe> $pipes
     */
    public function __construct(
        protected array $normalizers,
        protected array $pipes,
        protected DataClass $dataClass,
    ) {
    }

    public function execute(mixed $value, CreationContext $creationContext): array
    {
        $normalizedValue = $this->normalize($value);

        $normalizedValue = $this->transformNormalizedToArray(
            $normalizedValue,
            $creationContext,
        );

        return $this->runPipelineOnNormalizedValue($value, $normalizedValue, $creationContext);
    }

    public function normalize(mixed $value): array|Normalized
    {
        $properties = null;

        foreach ($this->normalizers as $normalizer) {
            $properties = $normalizer->normalize($value);

            if ($properties !== null) {
                break;
            }
        }

        if ($properties === null) {
            throw CannotCreateData::noNormalizerFound($this->dataClass->name, $value);
        }

        return $properties;
    }

    public function runPipelineOnNormalizedValue(
        mixed $value,
        array|Normalized $normalizedValue,
        CreationContext $creationContext
    ): array {
        $properties = ($this->dataClass->name)::prepareForPipeline(
            $this->transformNormalizedToArray($normalizedValue, $creationContext)
        );

        foreach ($this->pipes as $pipe) {
            $piped = $pipe->handle($value, $this->dataClass, $properties, $creationContext);

            $properties = $piped;
        }

        return $properties;
    }

    public function runValidationPipesOnNormalizedValue(
        mixed $value,
        array|Normalized $normalizedValue,
        CreationContext $creationContext,
    ): void {
        $shouldValidate = $creationContext->validationStrategy === ValidationStrategy::Always
            || ($creationContext->validationStrategy === ValidationStrategy::OnlyRequests && $value instanceof Request);

        $lastRelevantPipeIndex = null;

        foreach ($this->pipes as $index => $pipe) {
            if ($value instanceof Request && $pipe instanceof AuthorizedDataPipe) {
                $lastRelevantPipeIndex = $index;
            }

            if ($shouldValidate && $pipe instanceof ValidatePropertiesDataPipe) {
                $lastRelevantPipeIndex = $index;
            }
        }

        if ($lastRelevantPipeIndex === null) {
            return;
        }

        $properties = ($this->dataClass->name)::prepareForPipeline(
            $this->transformNormalizedToArray($normalizedValue, $creationContext)
        );

        for ($i = 0; $i <= $lastRelevantPipeIndex; $i++) {
            $properties = $this->pipes[$i]->handle($value, $this->dataClass, $properties, $creationContext);
        }
    }

    public function transformNormalizedToArray(
        Normalized|array $normalized,
        CreationContext $creationContext,
    ): array {
        if (! $normalized instanceof Normalized) {
            return $normalized;
        }

        $properties = [];

        $dataClassToNormalize = $creationContext->dataClass !== $this->dataClass->name
            ? app(DataConfig::class)->getDataClass($creationContext->dataClass)
            : $this->dataClass;

        foreach ($dataClassToNormalize->properties as $property) {
            $name = $creationContext->mapPropertyNames && $property->inputMappedName
                ? $property->inputMappedName
                : $property->name;

            $value = $normalized->getProperty($name, $property);

            if ($value === UnknownProperty::create()) {
                continue;
            }

            $properties[$name] = $value;
        }

        return $properties;
    }
}
