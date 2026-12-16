---
name: laravel-data-development
description: Build and work with spatie/laravel-data data objects, including creating data from requests, arrays and models, validation, collections, nesting, name mapping, casts, transformers, lazy properties, Inertia props and TypeScript generation.
---

# Laravel Data Development

## When to use this skill

Use this skill when writing or changing code that uses `spatie/laravel-data`: classes extending `Spatie\LaravelData\Data`, `Dto` or `Resource`, calls to `::from()`, `::collect()` or `::validateAndCreate()`, or attributes from the `Spatie\LaravelData\Attributes` namespace.

This skill targets laravel-data v4. Search the project for existing data objects first and follow their style (folder, naming, property casing).

## Data objects

A data object extends `Data` and uses promoted constructor properties with explicit types.

```php
use Spatie\LaravelData\Data;

class SongData extends Data
{
    public function __construct(
        public string $title,
        public string $artist,
        public ?int $year,
    ) {
    }
}
```

Create a data object with `from()`. It accepts arrays, Eloquent models, requests, `Arrayable` objects, JSON strings and other data objects:

```php
SongData::from(['title' => 'Never Gonna Give You Up', 'artist' => 'Rick Astley', 'year' => 1987]);
SongData::from(Song::findOrFail($id));
SongData::optional($maybeNull); // returns null when null is given
```

Use `php artisan make:data SongData` to generate a new class.

Other base classes exist: `Dto` (creation and validation only) and `Resource` (transformation only). Use them when the project already does.

## Magic creation methods

Add a public static method starting with `from` to control how a data object is created from a specific type. The package picks it based on the parameter type, so keep calling `from()`:

```php
class SongData extends Data
{
    public function __construct(
        public string $title,
        public string $artist,
    ) {
    }

    public static function fromModel(Song $song): self
    {
        return new self("{$song->title} ({$song->year})", $song->artist);
    }
}

SongData::from($song); // calls fromModel()
SongData::collect(Song::all()); // calls fromModel() for each item
```

## Collections

`collect()` returns the same collection type you pass in, filled with data objects:

```php
SongData::collect($arrayOfArrays); // array of SongData
SongData::collect(Song::all()); // Eloquent collection of SongData
SongData::collect(Song::paginate()); // paginator of SongData
SongData::collect($array, Collection::class); // convert an array into a Laravel collection
```

Use `collect($items, DataCollection::class)` (or `PaginatedDataCollection::class`, `CursorPaginatedDataCollection::class`) only when you need collection level features like `wrap()`, `include()` or `only()` on the collection itself.

`SongData::collection()` is the v3 API. It is deprecated, do not use it in new code.

## Nesting

Type a property as another data class to nest it. For collections of data objects, always declare the item type with a docblock. The package reads it to know which data class to create:

```php
use Illuminate\Support\Collection;

class AlbumData extends Data
{
    public function __construct(
        public string $title,
        public ArtistData $artist,
        /** @var Collection<int, SongData> */
        public Collection $songs,
        /** @var array<int, SongData> */
        public array $bonusTracks,
    ) {
    }
}
```

Nested arrays are converted to data objects automatically when calling `AlbumData::from($payload)`.

## Requests and validation

Inject a data object in a controller method. The package fills it from the request and validates it first. A failed validation throws a normal `ValidationException`.

```php
public function store(SongData $data): RedirectResponse
{
    Song::create($data->toArray());

    return back();
}
```

By default only requests are validated. `SongData::from($array)` does not validate. Use these when you need validation outside a request:

```php
SongData::validate($payload); // returns the validated array
SongData::validateAndCreate($payload); // returns a SongData object
```

Rules are inferred from property types: a non nullable property gets `required`, `string` gets `string`, `?int` gets `nullable` and `integer`, nested data and collections are validated too. Add extra rules with validation attributes:

```php
use Spatie\LaravelData\Attributes\Validation\Email;
use Spatie\LaravelData\Attributes\Validation\Exists;
use Spatie\LaravelData\Attributes\Validation\Max;

class CreateUserData extends Data
{
    public function __construct(
        #[Max(255)]
        public string $name,
        #[Email, Max(255)]
        public string $email,
        #[Exists('teams', 'id')]
        public int $teamId,
    ) {
    }
}
```

Use a static `rules()` method only for rules that attributes cannot express. Rules in `rules()` replace all inferred rules for that property, so either write the full set or add `#[MergeValidationRules]` to the class:

```php
use App\Rules\Uppercase;

public static function rules(): array
{
    return [
        'name' => ['required', 'string', new Uppercase()],
    ];
}
```

Do not read `request()` inside `rules()`. Inject a `ValidationContext` instead. `$context->payload` holds the payload of the current data object, which is the nested part when this data object is nested. `$context->fullPayload` holds the whole payload:

```php
use Illuminate\Validation\Rule;
use Spatie\LaravelData\Support\Validation\ValidationContext;

public static function rules(ValidationContext $context): array
{
    return [
        'artist' => [Rule::requiredIf($context->payload['title'] !== 'Never Gonna Give You Up')],
    ];
}
```

Always use the array syntax for rules, not pipe separated strings.

To authorize a request data object, add a static `authorize()` method. When it returns `false`, an `AuthorizationException` is thrown:

```php
public static function authorize(): bool
{
    return Auth::user()->isAdmin();
}
```

### Optional properties

For partial updates, make a property `Optional`. When the key is missing from the input, the property is set to an `Optional` instance and is left out of `toArray()`:

```php
use Spatie\LaravelData\Optional;

class UpdateSongData extends Data
{
    public function __construct(
        public string|Optional $title,
        public string|Optional $artist,
    ) {
    }
}
```

## Enums

Type a property as a backed enum. The package does the rest: input values are cast to the enum, an `Enum` validation rule is inferred, and the output is the enum's value. No cast, transformer or `In` rule is needed:

```php
enum SongGenre: string
{
    case Pop = 'pop';
    case Rock = 'rock';
}

class SongData extends Data
{
    public function __construct(
        public string $title,
        public SongGenre $genre,
    ) {
    }
}

SongData::from(['title' => 'Never Gonna Give You Up', 'genre' => 'pop'])->genre; // SongGenre::Pop
```

## Name mapping

Map property names when the input or output uses a different name or casing:

```php
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\MapOutputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)] // camelCase properties, snake_case input and output
class SongData extends Data
{
    public function __construct(
        public string $releaseDate,
        #[MapInputName('record_company')]
        public string $label,
        #[MapOutputName('artist_name')]
        public string $artist,
    ) {
    }
}
```

A global strategy can be set with the `name_mapping_strategy` key in `config/data.php`.

## Casts, transformers and dates

Casts convert input values into property types. Transformers convert properties into output values. Dates, enums and data objects are handled by default. The default date format is the `date_format` key in `config/data.php`.

Override the format for a single property:

```php
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Casts\DateTimeInterfaceCast;
use Spatie\LaravelData\Transformers\DateTimeInterfaceTransformer;

class EventData extends Data
{
    public function __construct(
        #[WithCast(DateTimeInterfaceCast::class, format: 'Y-m-d')]
        #[WithTransformer(DateTimeInterfaceTransformer::class, format: 'Y-m-d')]
        public CarbonImmutable $date,
    ) {
    }
}
```

Use `#[WithCastAndTransformer]` with a class that implements both `Cast` and `Transformer` to do both in one attribute.

## Output

```php
$song->toArray();
$song->toJson();

return SongData::from($song); // a data object is a response, it returns JSON
return SongData::collect(Song::paginate()); // paginated JSON with meta and links
```

Use `#[Hidden]` to leave a property out of the output, and `#[Computed]` on a non constructor property whose value is calculated in the constructor.

### Lazy properties

Lazy properties are only resolved and included when asked for:

```php
use Spatie\LaravelData\Lazy;

class AlbumData extends Data
{
    public function __construct(
        public string $title,
        /** @var Collection<int, SongData> */
        public Lazy|Collection $songs,
    ) {
    }

    public static function fromModel(Album $album): self
    {
        return new self(
            $album->title,
            Lazy::whenLoaded('songs', $album, fn () => SongData::collect($album->songs)),
        );
    }
}

AlbumData::from($album)->include('songs');
```

Available lazy types: `Lazy::create()` (only when included), `Lazy::when($condition, $value)`, and `Lazy::whenLoaded($relation, $model, $value)` (included when the relation is loaded).

Control the output with `include()`, `exclude()`, `only()` and `except()`. These support nested paths like `songs.title`.

## Inertia

Pass a data object directly as props:

```php
return Inertia::render('Albums/Show', AlbumData::from($album));
```

Inertia specific lazy types: `Lazy::inertia()` (never on first visit, only on partial reloads), `Lazy::closure()` (on first visit and partial reloads) and `Lazy::inertiaDeferred($value, $group)` (deferred props). The `#[AutoInertiaLazy]`, `#[AutoClosureLazy]` and `#[AutoInertiaDeferred]` attributes do the same without a custom `from` method.

## TypeScript

TypeScript types are generated with `spatie/laravel-typescript-transformer` v3. Install it and create its service provider:

```bash
composer require spatie/laravel-typescript-transformer
php artisan typescript:install
```

Register the laravel-data extension in the generated `app/Providers/TypeScriptTransformerServiceProvider.php`:

```php
use Spatie\LaravelTypeScriptTransformer\LaravelData\LaravelDataTypeScriptTransformerExtension;

protected function configure(TypeScriptTransformerConfigFactory $config): void
{
    $config->extension(new LaravelDataTypeScriptTransformerExtension());
}
```

Generate the types with `php artisan typescript:transform`, or `php artisan typescript:transform --watch` during development.

Every data class in the configured directories is transformed, no attribute is needed. The extension understands the package:

- `Lazy` and `Optional` properties become optional TypeScript properties.
- `#[Hidden]` properties are left out.
- `#[MapName]` and `#[MapOutputName]` output names are used.
- Docblock collection types like `Collection<int, SongData>` become typed arrays.

Do not write TypeScript types for data objects by hand. Regenerate them after changing a data class.

The `DataTypeScriptTransformer` and `DataTypeScriptCollector` classes in this package and the `config/typescript-transformer.php` file belong to typescript-transformer v2. Do not use them in new code.

## Things to avoid

- Do not use `spatie/data-transfer-object`. It is a different, abandoned package.
- Do not call `SongData::collection()`. Use `SongData::collect()`.
- Do not use `#[DataCollectionOf]`. Use a docblock type like `/** @var Collection<int, SongData> */` instead.
- Do not persist models inside data objects. Keep that in controllers or actions.
- Do not access relations in a `from` method that are not loaded, it causes N+1 queries. Use `Lazy::whenLoaded()` or eager load first.

## Documentation

Full documentation: https://spatie.be/docs/laravel-data/v4/introduction
