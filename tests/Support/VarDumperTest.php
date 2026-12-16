<?php

use Spatie\LaravelData\DataCollection;
use Spatie\LaravelData\Support\VarDumper\VarDumperManager;
use Spatie\LaravelData\Tests\Fakes\SimpleData;
use Spatie\LaravelData\Tests\Fakes\SimpleDto;
use Symfony\Component\VarDumper\Cloner\AbstractCloner;
use Symfony\Component\VarDumper\Cloner\VarCloner;
use Symfony\Component\VarDumper\Dumper\CliDumper;

beforeEach(function () {
    $this->defaultCasters = AbstractCloner::$defaultCasters;

    (new VarDumperManager())->initialize();
});

afterEach(function () {
    AbstractCloner::$defaultCasters = $this->defaultCasters;
});

function dumpToString(mixed $value): string
{
    $dumper = new CliDumper();
    $dumper->setColors(false);

    return $dumper->dump((new VarCloner())->cloneVar($value), true);
}

it('dumps a data object as its properties', function () {
    expect(dumpToString(SimpleData::from('Hello')))
        ->toContain('+string: "Hello"')
        ->not->toContain('items');
});

it('dumps a data collection with its items', function () {
    $collection = new DataCollection(SimpleData::class, ['Hello']);

    expect(dumpToString($collection))
        ->toContain('+items: array:1')
        ->toContain('+string: "Hello"');
});

it('can dump a dto', function () {
    expect(dumpToString(new SimpleDto('Hello')))
        ->toContain('+string: "Hello"');
});
