<?php

namespace Spatie\LaravelData\Attributes;

use Attribute;
use Closure;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\DataProperty;
use Spatie\LaravelData\Support\Lazy\ConditionalLazy;

#[Attribute(Attribute::TARGET_PROPERTY)]
class AutoWhenLoadedLazy extends AutoLazy
{
    public function __construct(
        protected ?string $relation = null,
    ) {
    }

    public function build(Closure $castValue, mixed $payload, DataProperty $property, mixed $value): ConditionalLazy
    {
        $relation = $this->forRelation($property);

        return Lazy::when(fn () => $payload->relationLoaded($relation), function () use ($castValue, $payload, $property, $relation) {
            $related = $payload->getRelation($relation);

            if ($related === null && $property->type->isNullable) {
                return null;
            }

            return $castValue($related);
        });
    }

    public function forRelation(DataProperty $property): ?string
    {
        return $this->relation ?? $property->name;
    }
}
