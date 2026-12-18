<?php

use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\MapOutputName;
use Spatie\LaravelData\Mappers\CamelCaseMapper;
use Spatie\LaravelData\Mappers\ProvidedNameMapper;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Mappers\StudlyCaseMapper;
use Spatie\LaravelData\Resolvers\NameMappersResolver;
use Spatie\LaravelData\Support\DataAttributesCollection;
use Spatie\LaravelData\Support\Factories\DataAttributesCollectionFactory;

function getAttributes(object $class): DataAttributesCollection
{
    return DataAttributesCollectionFactory::buildFromReflectionProperty((new ReflectionProperty($class, 'property')));
}

function getClassAttributes(object $class): DataAttributesCollection
{
    return DataAttributesCollectionFactory::buildFromReflectionClass(new ReflectionClass($class));
}

beforeEach(function () {
    $this->resolver = new NameMappersResolver();
});

it('can get an input and output mapper', function () {
    $attributes = getAttributes(new class () {
        #[MapInputName('input'), MapOutputName('output')]
        public $property;
    });

    expect($this->resolver->execute($attributes))->toMatchArray([
        'inputNameMapper' => new ProvidedNameMapper('input'),
        'outputNameMapper' => new ProvidedNameMapper('output'),
    ]);
});

it('can have no mappers', function () {
    $attributes = getAttributes(new class () {
        public $property;
    });

    expect($this->resolver->execute($attributes))->toMatchArray([
        'inputNameMapper' => null,
        'outputNameMapper' => null,
    ]);
});

it('can have a single map attribute', function () {
    $attributes = getAttributes(new class () {
        #[MapName('input', 'output')]
        public $property;
    });

    expect($this->resolver->execute($attributes))->toMatchArray([
        'inputNameMapper' => new ProvidedNameMapper('input'),
        'outputNameMapper' => new ProvidedNameMapper('output'),
    ]);
});

it('can overwrite a general map attribute', function () {
    $attributes = getAttributes(new class () {
        #[MapName('input', 'output'), MapInputName('input_overwritten')]
        public $property;
    });

    expect($this->resolver->execute($attributes))->toMatchArray([
        'inputNameMapper' => new ProvidedNameMapper('input_overwritten'),
        'outputNameMapper' => new ProvidedNameMapper('output'),
    ]);
});

it('can map an int', function () {
    $attributes = getAttributes(new class () {
        #[MapName(0, 3)]
        public $property;
    });

    expect($this->resolver->execute($attributes))->toMatchArray([
        'inputNameMapper' => new ProvidedNameMapper(0),
        'outputNameMapper' => new ProvidedNameMapper(3),
    ]);
});

it('can map a string', function () {
    $attributes = getAttributes(new class () {
        #[MapName('hello', 'world')]
        public $property;
    });

    expect($this->resolver->execute($attributes))->toMatchArray([
        'inputNameMapper' => new ProvidedNameMapper('hello'),
        'outputNameMapper' => new ProvidedNameMapper('world'),
    ]);
});

it('can map a mapper class', function () {
    $attributes = getAttributes(new class () {
        #[MapName(CamelCaseMapper::class, SnakeCaseMapper::class)]
        public $property;
    });

    expect($this->resolver->execute($attributes))->toMatchArray([
        'inputNameMapper' => new CamelCaseMapper(),
        'outputNameMapper' => new SnakeCaseMapper(),
    ]);
});

it('can have default mappers', function () {
    config()->set('data.name_mapping_strategy.input', CamelCaseMapper::class);
    config()->set('data.name_mapping_strategy.output', SnakeCaseMapper::class);

    $attributes = getAttributes(new class () {
        public $property;
    });

    expect($this->resolver->execute($attributes))->toMatchArray([
        'inputNameMapper' => new CamelCaseMapper(),
        'outputNameMapper' => new SnakeCaseMapper(),
    ]);
});

it('input name mappers only work when no mappers are specified', function () {
    config()->set('data.name_mapping_strategy.input', CamelCaseMapper::class);
    config()->set('data.name_mapping_strategy.output', SnakeCaseMapper::class);

    $attributes = getAttributes(new class () {
        #[MapInputName(StudlyCaseMapper::class)]
        public $property;
    });

    expect($this->resolver->execute($attributes))->toMatchArray([
        'inputNameMapper' => new StudlyCaseMapper(),
        'outputNameMapper' => new SnakeCaseMapper(),
    ]);
});

it('output name mappers only work when no mappers are specified', function () {
    config()->set('data.name_mapping_strategy.input', CamelCaseMapper::class);
    config()->set('data.name_mapping_strategy.output', SnakeCaseMapper::class);

    $attributes = getAttributes(new class () {
        #[MapOutputName(StudlyCaseMapper::class)]
        public $property;
    });

    expect($this->resolver->execute($attributes))->toMatchArray([
        'inputNameMapper' => new CamelCaseMapper(),
        'outputNameMapper' => new StudlyCaseMapper(),
    ]);
});

it('uses a class mapper when the property has no mapper', function () {
    $class = new #[MapName(CamelCaseMapper::class)] class () {
        public $property;
    };

    expect($this->resolver->execute(getAttributes($class), getClassAttributes($class)))->toMatchArray([
        'inputNameMapper' => new CamelCaseMapper(),
        'outputNameMapper' => new CamelCaseMapper(),
    ]);
});

it('prefers a property mapper over a class mapper', function () {
    $class = new #[MapName(CamelCaseMapper::class)] class () {
        #[MapInputName(StudlyCaseMapper::class)]
        public $property;
    };

    expect($this->resolver->execute(getAttributes($class), getClassAttributes($class)))->toMatchArray([
        'inputNameMapper' => new StudlyCaseMapper(),
        'outputNameMapper' => new CamelCaseMapper(),
    ]);
});

it('prefers a class mapper over the default mappers', function () {
    config()->set('data.name_mapping_strategy.input', SnakeCaseMapper::class);
    config()->set('data.name_mapping_strategy.output', SnakeCaseMapper::class);

    $class = new #[MapOutputName(CamelCaseMapper::class)] class () {
        public $property;
    };

    expect($this->resolver->execute(getAttributes($class), getClassAttributes($class)))->toMatchArray([
        'inputNameMapper' => new SnakeCaseMapper(),
        'outputNameMapper' => new CamelCaseMapper(),
    ]);
});

it('resolves a mapper class from the container only once', function () {
    $resolved = 0;

    app()->bind(SnakeCaseMapper::class, function () use (&$resolved) {
        $resolved++;

        return new SnakeCaseMapper();
    });

    $classAttributes = getClassAttributes(new #[MapName(SnakeCaseMapper::class)] class () {
        public $property;
    });

    foreach (range(1, 3) as $i) {
        $attributes = getAttributes(new class () {
            public $property;
        });

        expect($this->resolver->execute($attributes, $classAttributes))->toMatchArray([
            'inputNameMapper' => new SnakeCaseMapper(),
            'outputNameMapper' => new SnakeCaseMapper(),
        ]);
    }

    expect($resolved)->toBe(1);
});
