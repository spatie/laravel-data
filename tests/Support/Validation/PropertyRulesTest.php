<?php

use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Prohibited;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Support\Validation\PropertyRules;

it('can add rules', function () {
    $collection = PropertyRules::create()
        ->add(new Required())
        ->add(new Prohibited(), new Min(0));

    expect($collection->all())->toMatchArray([
        new Required(), new Prohibited(), new Min(0),
    ]);
});

it('will keep rules of the same type with different parameters', function () {
    $collection = PropertyRules::create()
        ->add(new Min(10))
        ->add(new Min(314));

    expect($collection->all())->toEqual([new Min(10), new Min(314)]);
});

it('can remove rules by type', function () {
    $collection = PropertyRules::create()
        ->add(new Min(10))
        ->removeType(new Min(314));

    expect($collection->all())->toEqual([]);
});

it('can prepend multiple rules', function () {
    $collection = PropertyRules::create()
        ->add(new Min(10))
        ->prepend(new Required(), new Prohibited());

    expect($collection->all())->toMatchArray([
        new Required(), new Prohibited(), new Min(10),
    ]);
});

it('can remove rules by class', function () {
    $collection = PropertyRules::create()
        ->add(new Min(10))
        ->removeType(Min::class);

    expect($collection->all())->toEqual([]);
});

it('can remove specific rule instances', function () {
    $min = new Min(10);

    $collection = PropertyRules::create()
        ->add($min, new Min(10))
        ->remove($min);

    expect($collection->all())->toEqual([new Min(10)])
        ->and($collection->all()[0])->not->toBe($min);
});
