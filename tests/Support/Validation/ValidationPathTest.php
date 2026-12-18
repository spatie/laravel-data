<?php

use Spatie\LaravelData\Support\Validation\ValidationPath;

it('expands glob segments in validation paths', function () {
    $payload = [
        'list_items' => [
            ['title' => 'First'],
            ['title' => 'Second'],
        ],
    ];

    $path = ValidationPath::create('list_items.*.title');
    $matches = $path->matchingWildcardPayloadValidationPaths($payload);

    $matchStrings = array_map(fn (ValidationPath $p) => (string) $p, $matches);

    expect($matchStrings)->toEqual([
        'list_items.0.title',
        'list_items.1.title',
    ]);
});

it('expands trailing glob segments in validation paths', function () {
    $payload = [
        'list_items' => [
            'First',
            'Second',
        ],
    ];

    $path = ValidationPath::create('list_items.*');
    $matches = $path->matchingWildcardPayloadValidationPaths($payload);

    $matchStrings = array_map(fn (ValidationPath $p) => (string) $p, $matches);

    expect($matchStrings)->toEqual([
        'list_items.0',
        'list_items.1',
    ]);
});

it('expands deeply nested glob segments in validation paths', function () {
    $payload = [
        'sections' => [
            [
                'items' => [
                    ['name' => 'A'],
                    ['name' => 'B'],
                ],
            ],
            [
                'items' => [
                    ['name' => 'C'],
                ],
            ],
        ],
    ];

    $path = ValidationPath::create('sections.*.items.*.name');
    $matches = $path->matchingWildcardPayloadValidationPaths($payload);

    $matchStrings = array_map(fn (ValidationPath $p) => (string) $p, $matches);

    expect($matchStrings)->toEqual([
        'sections.0.items.0.name',
        'sections.0.items.1.name',
        'sections.1.items.0.name',
    ]);
});

it('treats dots in a property as nesting', function () {
    $path = ValidationPath::create('items')->property('meta.title');

    expect($path->get())->toBe('items.meta.title');
    expect($path->equals('items.meta.title'))->toBeTrue();
    expect($path->valueIn(['items' => ['meta' => ['title' => 'Hello']]]))->toBe('Hello');
});

it('treats dots in a key as part of the key', function () {
    $path = ValidationPath::create('items')->key('en.greeting')->property('title');

    expect($path->get())->toBe('items.en\.greeting.title');
    expect($path->get(escaped: false))->toBe('items.en.greeting.title');
    expect($path->valueIn(['items' => ['en.greeting' => ['title' => 'Hello']]]))->toBe('Hello');
    expect($path->valueIn(['items' => ['en' => ['greeting' => ['title' => 'Hello']]]]))->toBeNull();
});

it('can find values in a payload', function () {
    $payload = ['items' => [3 => ['title' => null]]];

    expect(ValidationPath::create()->valueIn($payload))->toBe($payload);
    expect(ValidationPath::create('items')->key(3)->valueIn($payload))->toBe(['title' => null]);
    expect(ValidationPath::create('items.3.title')->valueIn($payload, 'default'))->toBeNull();
    expect(ValidationPath::create('items.3.missing')->valueIn($payload, 'default'))->toBe('default');
    expect(ValidationPath::create('items.3.title.deeper')->valueIn($payload, 'default'))->toBe('default');

    expect(ValidationPath::create()->existsIn($payload))->toBeTrue();
    expect(ValidationPath::create('items.3.title')->existsIn($payload))->toBeTrue();
    expect(ValidationPath::create('items.3.missing')->existsIn($payload))->toBeFalse();
    expect(ValidationPath::create('items.3.title.deeper')->existsIn($payload))->toBeFalse();
});

it('can find values in objects with array access in a payload', function () {
    $payload = ['items' => collect(['a' => ['title' => 'Hello']])];

    expect(ValidationPath::create('items.a.title')->valueIn($payload))->toBe('Hello');
    expect(ValidationPath::create('items.a.title')->existsIn($payload))->toBeTrue();
    expect(ValidationPath::create('items.b')->existsIn($payload))->toBeFalse();
});
