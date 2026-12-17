# Scenarios and layers

This spec replaces `specs/mapping-scopes.md`.

## Context

Data objects are used in many places: they are created from requests and models, stored in Eloquent casts, returned as responses and synced with Livewire. Today the same rules and the same property names apply everywhere. Users want to change that in two different ways:

1. **Per action.** A password is required when a user is stored, but optional when the user is updated. An import uses other property names than the API.
2. **Per layer.** A property is `display_name` in the database, but `displayName` in the API.

The old spec handled both with one `Scope` object that had a `key` (the layer) and a `context` (the action). That mixed two concerns: the layer is something the package can detect, the action is something only the user knows. When a user set a scope by hand, detection of the layer was turned off, so mapping used the wrong names.

This spec splits them into two independent concepts:

| | Scenario | Layer |
|---|---|---|
| Who sets it | The user | The package, automatically (the user can override it) |
| Values | Anything: a string or an enum | A fixed enum: `DataLayer::Eloquent`, `DataLayer::Http`, `DataLayer::Livewire` |
| Direction | Input and output | Input and output |
| Used for | Validation (built), mapping and output (later) | Mapping (later) |

Custom scopes from the old spec, like `new Scope('stripe')`, become scenarios. There is no `Scope` class anymore.

Both concepts are fully backwards compatible. When no scenario is set and no attribute uses a layer, everything works exactly like today.

## Concept 1: Scenario

A scenario is a name the user picks for what they are doing, for example `store`, `update`, `import` or `admin`. It is a string or an enum. A backed enum is compared by its value and a unit enum by its name, so `UserScenario::Store` and `'store'` are the same scenario. Only one scenario is active at a time.

### Input (built in phase 1)

```php
UserData::factory()->withScenario('store')->from($request);

public function store(#[DataScenario('store')] UserData $data) {}
```

The scenario lives on `CreationContext` and is passed to nested data objects and collections. The creation scenario is never carried over to output automatically, because an object created in one scenario is often returned in another.

### Output (phase 2)

```php
$data->transform(TransformationContextFactory::create()->withScenario('admin'));

return $data->withScenario('admin'); // stored in the DataContext, like includes and wrapping
```

The scenario lives on `TransformationContext` and is passed to nested data objects and collections.

## Concept 2: Layer

A layer describes where the data comes from or goes to. It is a small enum:

```php
enum DataLayer
{
    case Eloquent;
    case Http;
    case Livewire;
}
```

The attribute already decides the direction. `MapInputName` maps input, `MapOutputName` maps output and `MapName` maps both. So one enum is enough: `#[MapName(SnakeCaseMapper::class, layer: DataLayer::Eloquent)]` applies when reading from a model and when writing through the Eloquent cast.

Arrays, JSON strings, `Arrayable` objects and plain objects have no layer. They use the normal mapping, like today.

The list is fixed on purpose. Users who need something custom use a scenario. New layers, for example Inertia, can be added later without breaking anything.

### Detection

The package sets the layer automatically. A layer that is set explicitly with `withLayer()` always wins.

| Layer | Input | Output |
|---|---|---|
| `Eloquent` | `from($model)`, `DataEloquentCast::get()`, `DataCollectionEloquentCast::get()` | `DataEloquentCast::set()`, `DataCollectionEloquentCast::set()` |
| `Http` | `from($request)`, injection in a controller | `toResponse()`, the TypeScript transformer, `RequestQueryStringPartialsResolver` |
| `Livewire` | `fromLivewire()` | `toLivewire()` |
| none | arrays, JSON, `Arrayable`, objects | `toArray()`, `toJson()`, `transform()`, `jsonSerialize()` |

Notes:

* Detection looks at the payload type, not at the normalizer. A Laravel `Request` implements `Arrayable`, so by default `ArrayableNormalizer` handles it (`FormRequestNormalizer` is disabled in the config).
* With several payloads, like `from($model, $array)`, the first payload decides the layer.
* Nested data objects inherit the layer of their parent, because they share the creation or transformation context.
* The TypeScript transformer must use the `Http` output names, otherwise the generated types do not match the response.

```php
UserData::factory()->withLayer(DataLayer::Http)->from($request->all());

TransformationContextFactory::create()->withLayer(DataLayer::Http);
```

## Features

### Validation per scenario (phase 1, built)

Already implemented on the branch for PR #1149:

```php
#[RulesWhenScenario('store', new Required(), 'min:8')]
#[RulesWhenScenario([UserScenario::Store, UserScenario::Import], new Required())]
public ?string $password = null;

public static function rules(ValidationContext $context): array
{
    return $context->scenario === UserScenario::Store
        ? ['password' => ['required']]
        : [];
}
```

* `RulesWhenScenario` accepts the same rules as the `Rule` attribute: validation attributes, strings, arrays and Laravel rule objects.
* `ValidationContext->scenario` holds the scenario exactly as it was set, so it can be compared with an enum case.
* A property with a default value that is missing from the payload is normally skipped. When a `RulesWhenScenario` for the active scenario exists on it, only the rules of that attribute are added. Inferred rules and other attributes stay skipped.
* `validate()`, `validateAndCreate()` and `getValidationRules()` did not get a scenario parameter, so overrides keep working. A scenario is set through the factory or the controller attribute.
* `#[DataScenario]` is a Laravel contextual attribute and needs Laravel 13.15 or higher.

### Mapping per scenario and per layer (phase 3)

The mapping attributes become repeatable and get two optional parameters: `scenario` and `layer`. Both accept a single value or an array.

```php
#[MapName(SnakeCaseMapper::class, layer: DataLayer::Eloquent)]
class UserData extends Data
{
    public function __construct(
        #[MapInputName('displayName', layer: DataLayer::Http)]
        #[MapInputName('name', scenario: UserScenario::Import)]
        #[MapOutputName('label', scenario: 'public', layer: DataLayer::Http)]
        public string $displayName,
    ) {
    }
}
```

Signatures:

```php
MapInputName::__construct(string|int $input, string|UnitEnum|array|null $scenario = null, DataLayer|array|null $layer = null)
MapOutputName::__construct(string|int $output, string|UnitEnum|array|null $scenario = null, DataLayer|array|null $layer = null)
MapName::__construct(string|int|NameMapper $input, string|int|NameMapper|null $output = null, string|UnitEnum|array|null $scenario = null, DataLayer|array|null $layer = null)
```

Config gets a default mapper per layer:

```php
'name_mapping_strategy' => [
    'input' => null,
    'output' => null,
    'layers' => [
        // 'eloquent' => [
        //     'input' => SnakeCaseMapper::class,
        //     'output' => SnakeCaseMapper::class,
        // ],
    ],
],
```

#### Resolution order

For every property and direction, the first match wins:

1. A property attribute that matches both the scenario and the layer.
2. A property attribute that matches the scenario.
3. A property attribute that matches the layer.
4. A property attribute without scenario and layer.
5. Steps 1 to 4 for class attributes.
6. The config mapper for the layer.
7. The global config mapper.

So property attributes always beat class attributes and config, as they do today. Within one level, a scenario beats a layer, because the user chose it explicitly. When several attributes match the same step, the first declared one wins, which matches today's `$attributes->first()` behaviour.

#### Storage and performance

* Everything is resolved when the `DataClass` is built, so it is part of the structure cache. Nothing is resolved with reflection at runtime.
* `DataProperty` keeps `inputMappedName` and `outputMappedName` for the default case. Two new arrays hold the scoped names, keyed by a bucket like `scenario:store|layer:http`, `scenario:store`, `layer:http`.
* A property without scoped names takes the existing fast path. When neither a scenario nor a layer is set, the runtime cost is zero.
* All consumers of the mapped names move to two methods, `DataProperty::resolveInputMappedName(?string $scenario, ?DataLayer $layer)` and `resolveOutputMappedName(...)`.
* Scenarios are compared as strings. The conversion from enum to string moves out of `RulesWhenScenario` into one shared internal helper.

#### Consumers that must use the resolved names

Input side, all with the scenario and layer from `CreationContext`:

* `ResolvedDataPipeline::transformNormalizedToArray()`
* `MapPropertiesDataPipe`, including `_mappings`
* `InjectPropertyValuesPipe` and `FillRouteParameterPropertiesDataPipe`
* `ValidatePropertiesDataPipe::removeUnmappedPropertyNames()`
* `DataValidationRulesResolver` and `DataValidationMessagesAndAttributesResolver`. Validation must use the same names as creation, otherwise rules are generated for keys that are not in the payload.
* `DataMorphClassResolver`

Output side, all with the scenario and layer from `TransformationContext`:

* `TransformedDataResolver`
* `DataClass::$outputMappedProperties` and `RequestQueryStringPartialsResolver` (always `Http`)
* `DataTypeScriptTransformer` (always `Http`, no scenario)
* `EmptyDataResolver` keeps the default names.

`DataValidationRulesResolver` passes the scenario through about ten protected methods today. Before adding the layer, bundle both into one small readonly object so the signatures change only once.

### Output per scenario (phase 4, optional)

Once the scenario reaches `TransformationContext`, other output features can use it. Possible candidates, each as a separate pull request:

* Hiding a property in a scenario, for example `#[Hidden(scenario: 'public')]`.
* Including lazy properties by default in a scenario.

Casts and transformers per scenario are not planned. `factory()->withCast()` and `TransformationContextFactory::withTransformer()` already cover those cases.

## Phases

1. **Validation scenarios.** Built on the branch for PR #1149. Can ship in a 4.x minor.
2. **Scenario on output.** `TransformationContext::$scenario`, `TransformationContextFactory::withScenario()` and a fluent method on data objects. Small and additive.
3. **Layers and mapping.** `DataLayer`, detection, `withLayer()`, the mapping attribute parameters, config and all consumers. This is the largest phase.
4. **Optional output features** per scenario.

## Backwards compatibility

* All new parameters are optional and placed last.
* Mappings without scenario and layer apply everywhere, exactly like today.
* Returning a data object from a controller now runs with the `Http` layer. That only changes anything when an attribute uses `layer: DataLayer::Http`.
* `DataProperty` gets new constructor parameters. Users of `php artisan data:cache-structures` must rebuild the cache after upgrading. Mention this in the changelog.
* `ResolvedDataPipeline::normalize()` does not need to change, because detection looks at the payload type.

## Open questions

1. **Fluent method on data objects for the output scenario.** `withScenario()` sits next to the existing `with()`, which means something else. Alternatives: `scenario()` or `transformScenario()`.
2. **`response()->json($data)`** uses `jsonSerialize()`, so it has no layer, while returning `$data` directly uses `Http`. Should `jsonSerialize()` use `Http` too, or should the docs explain the difference?
3. **A config default per scenario.** Scenarios are application specific, so probably not. Class attributes cover it.
4. **Name of the layer concept.** `layer` and `DataLayer`, or something like `channel`.

## Tests

* Phase 1: done in `tests/ValidationTest.php`, describe `scenarios`.
* Phase 2: scenario on `transform()`, nested objects and collections, the fluent method on data objects, and that the creation scenario is not carried over.
* Phase 3: in `tests/MappingTest.php`:
  * every resolution step
  * detection for each layer on input and output
  * `withLayer()` overriding detection
  * several payloads
  * nested data
  * validation with mapped names
  * the Eloquent casts
  * Livewire
  * the TypeScript transformer
  * query string partials
  * a structure cache round trip

## Documentation

* Phase 1: `docs/validation/scenarios.md` (done).
* Phase 2 and later: move scenarios to their own section, for example `docs/advanced-usage/scenarios.md`, with validation as one of the features.
* Phase 3: a page about layers, and updates to `docs/as-a-data-transfer-object/mapping-property-names.md` and `docs/as-a-resource/mapping-property-names.md`.
