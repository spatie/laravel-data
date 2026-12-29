<?php

use Illuminate\Support\Collection;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\Transformation\TransformationContextFactory;
use Spatie\LaravelData\Tests\Factories\FakeDataStructureFactory;
use Spatie\LaravelData\Transformers\ArrayableTransformer;

it('can transform an arrayable', function () {
    $transformer = new ArrayableTransformer();

    $class = new class (new Collection(['A', 'B'])) extends Data {
        public function __construct(
            public Collection $arrayable,
        ) {
        }
    };

    expect(
        $transformer->transform(
            FakeDataStructureFactory::property($class, 'arrayable'),
            $class->arrayable,
            TransformationContextFactory::create()->get($class)
        )
    )->toEqual(['A', 'B']);
});

it('transforms dates inside a collection when iterable transformation is enabled', function () {
    config()->set('data.features.cast_and_transform_iterables', true);
    config()->set('data.date_format', '!d/m/Y');

    $class = new class (new Collection([CarbonImmutable::parse('2026-01-05')])) extends Data {
        public function __construct(
            /** @var Collection<int, CarbonImmutable> */
            public Collection $dates,
        ) {
        }
    };

    expect($class->toArray()['dates'])->toBe(['05/01/2026']);
});
