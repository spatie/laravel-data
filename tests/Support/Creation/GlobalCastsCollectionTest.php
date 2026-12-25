<?php

use Spatie\LaravelData\Support\Creation\GlobalCastsCollection;
use Spatie\LaravelData\Tests\Factories\FakeDataStructureFactory;
use Spatie\LaravelData\Tests\Fakes\Casts\MeaningOfLifeCast;
use Spatie\LaravelData\Tests\Fakes\Casts\StringToUpperCast;

it('finds casts for the type itself before casts for its base types', function () {
    $property = FakeDataStructureFactory::property(new class () {
        public ArrayObject $property;
    }, 'property');

    $casts = new GlobalCastsCollection([
        Countable::class => $baseTypeCast = new StringToUpperCast(),
        ArrayObject::class => $typeCast = new MeaningOfLifeCast(),
    ]);

    expect(iterator_to_array($casts->findCastsForValue($property)))->toBe([$typeCast, $baseTypeCast]);
});
