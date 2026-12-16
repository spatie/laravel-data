<?php

use Livewire\Livewire;
use Livewire\LivewireServiceProvider;
use Livewire\Mechanisms\HandleComponents\ComponentContext;

use function Pest\Livewire\livewire;

use Spatie\LaravelData\Concerns\WireableData;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Optional;
use Spatie\LaravelData\Support\Lazy\LivewireLostLazy;
use Spatie\LaravelData\Support\Livewire\LivewireDataCollectionSynth;
use Spatie\LaravelData\Support\Livewire\LivewireDataSynth;
use Spatie\LaravelData\Tests\Fakes\Livewire\ComputedDataComponent;
use Spatie\LaravelData\Tests\Fakes\Livewire\DataCollectionComponent;
use Spatie\LaravelData\Tests\Fakes\Livewire\MappedDataComponent;
use Spatie\LaravelData\Tests\Fakes\Livewire\NestedDataComponent;
use Spatie\LaravelData\Tests\Fakes\Livewire\SimpleDataComponent;
use Spatie\LaravelData\Tests\Fakes\SimpleData;

uses()->group('livewire');

it('works with livewire', function () {
    $class = new class ('') extends Data {
        use WireableData;

        public function __construct(
            public string $name,
        ) {
        }
    };

    $data = $class::fromLivewire(['name' => 'Freek']);

    expect($data)->toEqual(new $class('Freek'));

    expect($data->toLivewire())->toEqual(['name' => 'Freek']);
});

describe('synth tests', function () {
    beforeEach(function () {
        app()->register(LivewireServiceProvider::class);

        Livewire::propertySynthesizer(LivewireDataSynth::class);
        Livewire::propertySynthesizer(LivewireDataCollectionSynth::class);
    });

    it('can initialize a data object', function () {
        livewire(SimpleDataComponent::class, ['name' => 'Hello World'])
            ->assertSet('data.name', 'Hello World');
    });

    it('can set a data object property', function () {
        livewire(SimpleDataComponent::class, ['name' => 'Hello World'])
            ->set('data.name', 'Hello World from Livewire')
            ->assertSet('data.name', 'Hello World from Livewire')
            ->assertSee('Hello World from Livewire');
    });

    it('will not send lazy data to the front when not included', function () {
        livewire(SimpleDataComponent::class, ['name' => Lazy::create(fn () => 'Hello World')])
            ->assertDontSee('Hello World');
    });

    it('is possible to set included lazy data', function () {
        livewire(SimpleDataComponent::class, ['name' => Lazy::create(fn () => 'Hello World'), 'includes' => ['name']])
            ->assertDontSee('Hello World')
            ->set('data.name', 'Hello World from Livewire')
            ->assertSet('data.name', 'Hello World from Livewire')
            ->assertSee('Hello World from Livewire');
    });

    it('can initialize a nested data object', function () {
        livewire(NestedDataComponent::class, ['nested' => new SimpleData('Hello World')])
            ->assertSet('data.simple.string', 'Hello World');
    });

    it('can set a nested data object property', function () {
        livewire(NestedDataComponent::class, ['nested' => new SimpleData('Hello World')])
            ->set('data.simple.string', 'Hello World from Livewire')
            ->assertSet('data.simple.string', 'Hello World from Livewire')
            ->assertSee('Hello World from Livewire');
    });

    it('will not map property names', function () {
        livewire(MappedDataComponent::class)
            ->set('data.string', 'Hello World from Livewire')
            ->assertSet('data.string', 'Hello World from Livewire')
            ->assertSee('Hello World from Livewire');
    });

    it('can use computed properties', function () {
        livewire(ComputedDataComponent::class)
            ->set('data.first_name', 'Ruben')
            ->assertSet('data.first_name', 'Ruben')
            ->assertSet('data.name', ' ') // Computed properties only rerender after constructor calls
            ->assertSee(' ')
            ->set('data.last_name', 'Van Assche')
            ->assertSet('data.last_name', 'Van Assche')
            ->call('save');
    });

    it('can use data collections', function () {
        livewire(DataCollectionComponent::class)
            ->assertSee('a')
            ->assertSee('b')
            ->assertSee('c')
            ->set('collection.0.string', 'Hello World')
            ->assertSet('collection.0.string', 'Hello World')
            ->assertSee('Hello World')
            ->call('save');
    });

    it('can hydrate a snapshot with missing properties', function () {
        $dataClass = new class () extends Data {
            public string $name;

            public string $withDefault = 'default';

            public ?string $nullable;

            public string|Optional $optional;

            public Lazy|string $lazy;
        };

        $synth = new LivewireDataSynth(Mockery::mock(ComponentContext::class), 'data');

        $data = $synth->hydrate(
            ['name' => 'Ruben'],
            ['morph' => $dataClass::class, 'context' => encrypt($dataClass->getDataContext())],
            fn ($name, $value) => $value,
        );

        expect($data)
            ->name->toBe('Ruben')
            ->withDefault->toBe('default')
            ->nullable->toBeNull()
            ->optional->toBeInstanceOf(Optional::class)
            ->lazy->toBeInstanceOf(LivewireLostLazy::class);
    });
});
