<?php

use function PHPStan\Testing\assertType;

use Spatie\LaravelData\Attributes\InjectsPropertyValue;
use Spatie\LaravelData\Casts\Cast;
use Spatie\LaravelData\Casts\IterableItemCast;
use Spatie\LaravelData\DataPipes\DataPipe;
use Spatie\LaravelData\Support\Creation\CreationContext;
use Spatie\LaravelData\Support\DataClass;
use Spatie\LaravelData\Support\DataProperty;

// An implementation without a docblock gets the types of the interface

$cast = new class () implements Cast, IterableItemCast {
    public function cast(DataProperty $property, mixed $value, array $properties, CreationContext $context): mixed
    {
        assertType(CreationContext::class.'<*>', $context);

        return $value;
    }

    public function castIterableItem(DataProperty $property, mixed $value, array $properties, CreationContext $context): mixed
    {
        assertType(CreationContext::class.'<*>', $context);

        return $value;
    }
};

$pipe = new class () implements DataPipe {
    public function handle(mixed $payload, DataClass $class, array $properties, CreationContext $creationContext): array
    {
        assertType(CreationContext::class.'<*>', $creationContext);

        return $properties;
    }
};

$attribute = new class () implements InjectsPropertyValue {
    public function resolve(DataProperty $dataProperty, mixed $payload, array $properties, CreationContext $creationContext): mixed
    {
        assertType(CreationContext::class.'<*>', $creationContext);

        return $payload;
    }

    public function shouldBeReplacedWhenPresentInPayload(): bool
    {
        return true;
    }
};
