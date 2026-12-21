# Changelog

All notable changes to `laravel-data` will be documented in this file.

## 4.24.1 - 2026-12-21

### Resolve each name mapper class once (#1239)

Since #1213, analysing a data class with a class level `#[MapName]` was about 20% slower. The mapper class was resolved from the container once for every property (for both input and output) instead of once per class. So a class with eight properties built its mapper 16 times. A mapper set in `data.name_mapping_strategy` had the same cost.

`NameMappersResolver` now keeps every mapper class it has resolved, so the container builds each mapper class only once per process. This only affects class analysis. With structure caching enabled, nothing changes at runtime.

Thanks @rubenvanassche.

### What's Changed

* Rebuild the benchmark suite by @rubenvanassche in https://github.com/spatie/laravel-data/pull/1238
* Resolve each name mapper class once by @rubenvanassche in https://github.com/spatie/laravel-data/pull/1239

**Full Changelog**: https://github.com/spatie/laravel-data/compare/4.24.0...4.24.1

## 4.24.0 - 2026-12-18

A big release for the end of the year with validation scenarios, `withResponseStatus()`, readonly property support and a Laravel Boost skill, plus a long round of validation, mapping and wrapping fixes (several of them change behaviour, so check the notes below before upgrading).

### Add validation scenarios (#1237)

A validation rule on a data object applied to every action, so one `UserData` could not require a password on store but not on update. You can now wrap rules in `#[RulesWhenScenario]`, and they only apply when that scenario is active. A scenario is a string or an enum. It reaches nested data and collections, and `rules(ValidationContext $context)` and rule inferrers can read it through `$context->scenario`.

```php
class UserData extends Data
{
    public function __construct(
        public string $name,
        #[RulesWhenScenario('store', new Required(), new Min(8))]
        public Optional|string $password,
    ) {}
}

UserData::factory()->withScenario('store')->from($request);

// or in a controller (Laravel 13.15 or higher)
public function store(#[DataScenario('store')] UserData $data) {}
```
A property with a default value is still skipped when it is missing from the payload, so use `Optional` for fields that are required in some scenarios. One behaviour change: creating a validated data object no longer calls the static `validate()` method on your data class. If you override `validate()`, that override now only runs when you call it directly. Read more in the new [scenarios docs](https://spatie.be/docs/laravel-data/v4/validation/scenarios).

Thanks @CWAscend for the original idea in #1149.

### Add chainable `withResponseStatus` method (#1200)

A data object returned from a controller always got a 201 for POST requests and a 200 otherwise. Any other status code meant turning it into a response yourself. You can now set the status code on the data object or collection:

```php
return SongData::from($song)->withResponseStatus(202);
```
Thanks @raphaelbcunha.

### Add support to deserialize readonly properties (#1197)

A `readonly` property that was not promoted in the constructor was skipped during creation. Creating the object worked, but reading the property threw "must not be accessed before initialization". These properties are now filled from the payload. When the constructor already set a value, that value is kept.

```php
class SongData extends Data
{
    public readonly string $title;
}

SongData::from(['title' => 'Never gonna give you up'])->title; // works now
```
Thanks @agustingomes.

### Add Laravel Boost guideline and skill (#1190)

The package now ships a Laravel Boost guideline and a `laravel-data-development` skill. Run `php artisan boost:install` and your AI agent gets pointed to a v4 reference whenever it works with data objects, instead of falling back to old APIs like `SongData::collection()`.

Thanks @herovish143.

### Restore support for PHP 8.2 and 8.3 and Laravel 10 to 12 (#1236)

This release requires PHP 8.2 or higher and supports Laravel 10, 11, 12 and 13. Compared to 4.23.1, PHP 8.1 is no longer supported, since it no longer gets security fixes. The Laravel minimums are now 10.48.29, 11.44.1 and 12.1.1, because the fix for dots in collection keys (#1206) needs the dot placeholder these releases share across validators. On an older setup, Composer keeps you on 4.23.1.

The test suite now also runs on PHP 8.5 and 8.6 with Pest 5 (#1224). Thanks @freekmurze and @rubenvanassche.

### Ignore original names for validated mapped input (#1192)

Validated creation could be bypassed by sending a value under a property's PHP name instead of its mapped input name. Rules only ran on the mapped name, but the PHP name was still used as a fallback when the object was filled (#1019). After validation, the PHP name is now dropped whenever nothing exists at the mapped path. This also covers nested data, data collections and literal dotted keys.

```php
class PageData extends Data
{
    public function __construct(
        #[MapInputName('page.size'), Between(1, 200)]
        public int $size = 10,
    ) {}
}

PageData::validateAndCreate(['size' => 300])->size; // before: 300, now: 10
```
This is a behaviour change. A client that sends an optional mapped property under its PHP name (for example camelCase keys to a class with `SnakeCaseMapper`) now sees that value ignored. Unvalidated `from()` calls keep the fallback. Injected values with a dotted mapped name, like `#[MapInputName('song.id')]`, are now written to their nested path and validated too.

Thanks @ibobgunardi, and @gsmeira for testing the nested cases.

### Allow multiple conditional requiring rules (#1191)

A property could only keep one requiring rule. Combining `#[RequiredUnless(...)]` with `#[RequiredWith(...)]` silently dropped the first one (#647). Rules of the same kind now stack, and an attribute rule only replaces the rule laravel-data inferred itself.

```php
#[RequiredUnless('requires_a', false), RequiredWith('b')]
public string $a;

// before: ['string', 'required_with:b']
// now:    ['string', 'required_unless:requires_a,false', 'required_with:b']
```
If you wrote a custom rule inferrer, check it. `PropertyRules::add()` no longer replaces a rule of the same class, so call `removeType()` first when you want to replace one (also `removeType(Required::class)` before adding a conditional requiring rule). The new `remove()` method removes specific rule instances.

Thanks @ibobgunardi.

### Allow bool values in `RequiredIf`, `RequiredUnless`, `ProhibitedIf` and `ProhibitedUnless` (#1235)

These attributes did not accept `bool` values. PHP cast `false` to an empty string, so `#[RequiredUnless('is_required', false)]` became `required_unless:is_required,` and the field was always required. They now accept `int`, `float` and `bool`, like `ExcludeIf` and `AcceptedIf` already did.

`true` now renders as `true` instead of `1`. If the referenced field has no `boolean` rule (for example a `string` property that receives `'1'` from a form), write `RequiredIf('terms', '1')` to keep the old behaviour. Thanks @rubenvanassche.

### Escape dots in keyed collection array keys before building validation paths (#1206)

A keyed collection with a dot in an array key, like `'en.greeting'`, failed validation with a wrong "required" error, and values below such a key were not validated at all when the class had a `rules()` method (#1198). Dots in collection keys are now escaped in the generated rules, and error messages keep the original key names. Collections no longer use `Rule::forEach`, so `getValidationRules()` returns one rule key per item instead of `NestedRules`.

Laravel cannot express a collection key that contains `*` or ends with a backslash, so items with such a key now always fail validation instead of slipping through unchecked:

```php
AlbumData::validate(['songs' => ['side*a' => [...]]]);
// 'songs.side*a' => ['The songs.side*a key must not contain an asterisk or end with a backslash.']
```
Thanks @cativo23, and @lazerg for the same initial fix in #1199.

### Validate unresolved property-morphable data and non-array nested payloads (#1230)

Invalid input for an abstract property-morphable data class crashed with a `TypeError` or `CannotCreateAbstractClass` instead of failing validation. This happened with a discriminator sent as an array, a non-numeric string for an int-backed enum, a nested morphable property sent as a string, or an unknown discriminator. All of these now return a normal validation error (#1229), and your class's own messages and `authorize()` apply.

Without validation, casts now run before the morph check, so `from(['variant' => 'c'])` with an enum discriminator throws `CannotCastEnum` instead of `CannotCreateAbstractClass`. The docs now also explain that validation does not support union types like `SongData|int`.

Thanks @hemreduru, and @alexrififi for the discriminator fix in #1210.

### Let class level name mappers take precedence over the configured default (#1213)

A mapping attribute on the class, like `#[MapOutputName(CamelCaseMapper::class)]`, was ignored whenever `name_mapping_strategy` was set in the config. laravel-typescript-transformer did use it, so the generated types and the real payload had different keys (#1211). The order is now: attribute on the property, then attribute on the class, then the config default.

If you combine a class mapping attribute with a configured strategy, your output and validation keys change with this release. Rebuild cached structures with `php artisan data:cache-structures`. Thanks @evan-burrell.

### Fix wrapping nested data collections (#1208)

Since 4.3.0, a `DataCollection` property inside a nested object (for example an item of a root collection) was no longer wrapped in a response, and a custom `->wrap()` key on it was ignored (#1209). Nested data collections are wrapped again, as the docs describe and as they were up to 4.2.

If you use a wrap key and started on 4.3 or later, check your API clients: `songs` changes from `[...]` to `{"data": [...]}`. Thanks @romalytvynenko.

### Fix creating data from nested data followed by a model (#1233)

Since 4.16.0, passing nested data followed by a model to `from()` lost the model's attributes. `CustomerData::from(['address' => [...]], $user)` threw "Parameters missing: name", or silently left properties like `phone` as `null`. The creation context now switches back to the parent class after building nested data, so the last payload wins for every property again. Custom casts that read `$context->dataClass` also see the correct class again (#1103).

Thanks @skybleak333.

### Fix nested request partials when the property name is mapped (#1232)

`?include=main_artist` worked for a property with a mapped output name, but `?include=main_artist.birth_place` returned a 500 saying the field `main_artist` did not exist. Nested segments are now mapped back to the property name too, for `include`, `exclude`, `only` and `except`. This brings back the v3 behaviour (#387).

Thanks @skybleak333.

### Use the running constructor's defaults for properties promoted in a parent (#1202)

A child data class that redeclared a parent's promoted property as a plain constructor parameter with a default lost that default, so validation marked the property as required. Since 4.22.0 this also hit `bool` properties (#1188). The default is now read from the constructor that actually runs.

```php
abstract class BaseData extends Data
{
    public function __construct(public bool $flag = true) {}
}

class ChildData extends BaseData
{
    public function __construct(bool $flag = true)
    {
        parent::__construct($flag);
    }
}

ChildData::validate([]); // no longer fails with "The flag field is required."
```
Thanks @Bosun18, and @bentleyo for the report and the first version in #1189.

### Handle missing data properties in Livewire snapshots (#1207)

A Livewire component crashed with `Undefined array key` when the browser's snapshot was missing a data property, for example after a deploy added a property while the old page was still open. The same happened for `Optional` and `#[Hidden]` properties. Missing properties are now skipped and get their default value, `Optional` or `null`. Hidden properties are never sent to the browser, so they also come back as their default after a round trip.

Thanks @mrtimp.

### Fix VarDumper casters and several small type issues (#1203)

`dump()` and `dd()` showed a data object's properties wrapped in a stray `items` key, because the collection caster overwrote the data object caster. Data objects now dump as their properties, and collections keep their `items`.

Assigning a data object of another class to a `DataCollection` (`$collection[] = $otherData`) used to store it unchanged. It is now converted with the collection's `from()`, like the constructor does, and throws `CannotCreateData` when that fails. `PropertyRules::prepend()` now also accepts several rules at once. Thanks @alexqem.

### What's Changed

* Add Laravel Boost guideline and skill by @herovish143 in https://github.com/spatie/laravel-data/pull/1190
* Allow multiple conditional requiring rules by @ibobgunardi in https://github.com/spatie/laravel-data/pull/1191
* Ignore original names for validated mapped input by @ibobgunardi in https://github.com/spatie/laravel-data/pull/1192
* Add support to deserialize readonly properties by @agustingomes in https://github.com/spatie/laravel-data/pull/1197
* Add chainable withResponseStatus method by @raphaelbcunha in https://github.com/spatie/laravel-data/pull/1200
* Use the running constructor's defaults for properties promoted in a parent by @Bosun18 in https://github.com/spatie/laravel-data/pull/1202
* Fix VarDumper casters and several small type issues by @alexqem in https://github.com/spatie/laravel-data/pull/1203
* fix: escape dots in keyed collection array keys before building validation paths by @cativo23 in https://github.com/spatie/laravel-data/pull/1206
* Handle missing data properties in Livewire snapshots by @mrtimp in https://github.com/spatie/laravel-data/pull/1207
* Fix wrapping nested data collections by @romalytvynenko in https://github.com/spatie/laravel-data/pull/1208
* Let class level name mappers take precedence over the configured default by @evan-burrell in https://github.com/spatie/laravel-data/pull/1213
* Test PHP 8.5 and 8.6 with the current Pest stack by @freekmurze in https://github.com/spatie/laravel-data/pull/1224
* Validate unresolved property-morphable data and non-array nested payloads by @hemreduru in https://github.com/spatie/laravel-data/pull/1230
* Fix nested request partials when the property name is mapped by @skybleak333 in https://github.com/spatie/laravel-data/pull/1232
* Fix creating data from nested data followed by a model by @skybleak333 in https://github.com/spatie/laravel-data/pull/1233
* Fix PHPStan errors after PHPStan 2.4 update by @rubenvanassche in https://github.com/spatie/laravel-data/pull/1234
* Allow bool values in RequiredIf, RequiredUnless, ProhibitedIf and ProhibitedUnless by @rubenvanassche in https://github.com/spatie/laravel-data/pull/1235
* Restore support for PHP 8.2 and 8.3 and Laravel 10 to 12 by @rubenvanassche in https://github.com/spatie/laravel-data/pull/1236
* Add validation scenarios by @rubenvanassche in https://github.com/spatie/laravel-data/pull/1237

**Full Changelog**: https://github.com/spatie/laravel-data/compare/4.23.1...4.24.0

## 4.23.1 - 2026-10-26

A new `allowedClasses` option for `UnserializeCast`, and a round of PHPStan fixes.

### Add `allowedClasses` option to `UnserializeCast` (#1220)

`UnserializeCast` called `unserialize()` without any restrictions, so every class in your application could be created from the serialized value. You can now limit which classes are allowed with the new `allowedClasses` option, which is passed to `unserialize()` as `allowed_classes`:

```php
class SongData extends Data
{
    public function __construct(
        public string $title,
        #[WithCast(UnserializeCast::class, allowedClasses: [SongMetadata::class])]
        public SongMetadata $metadata,
    ) {
    }
}

```
Classes outside the list become a `__PHP_Incomplete_Class` object, and passing `false` only allows scalar values and arrays. The default stays `true`, so existing casts keep working as before. The cast is now also documented, including a note not to use it on user input.

Thanks @rubenvanassche.

### Fix PHPStan errors after PHPStan 2.3 update (#1221)

PHPStan 2.3 stopped reporting a few errors that were in the baseline, which made the PHPStan workflow fail. The baseline is regenerated, a redundant check in `DataMethod` is removed, and the type assertion for cursor paginators is updated. There are no behaviour changes.

Thanks @rubenvanassche.

### What's Changed

* Add allowedClasses option to UnserializeCast by @rubenvanassche in https://github.com/spatie/laravel-data/pull/1220
* Fix PHPStan errors after PHPStan 2.3 update by @rubenvanassche in https://github.com/spatie/laravel-data/pull/1221

**Full Changelog**: https://github.com/spatie/laravel-data/compare/4.23.0...4.23.1

## 4.23.0 - 2026-05-08

A round of bug fixes for validation rules, install resolution, and rule overrides.

### Run `rules()` overrides regardless of property defaults (#1187)

Properties with a default value were silently dropping rules declared in the `rules()` method when the property was missing from the payload, so conditional rules like `required`, `required_if`, and `prohibited_if` never fired. The skip in `DataValidationRulesResolver` was originally there to stop auto-generated rules from rejecting empty payloads on all-default data classes (#441), but it also short-circuited explicit overrides.

Overrides are now resolved upfront, and the default-value skip only applies when no override exists for that property. `#[WithoutValidation]` no longer suppresses an override for the same key. If you wrote `rules()`, you own them. Thanks @rubenvanassche.

### Fix install conflict on PHP 8.4 with Pest installed (#1186)

`composer require spatie/laravel-data` failed when Pest was already installed, because Pest's chain pulls `phpdocumentor/reflection-docblock 6.0.3` while the `phpdocumentor/reflection ^6.0` meta package hard-pinned `reflection-docblock ^5`. The meta package is now dropped in favour of direct dependencies on the three sub-packages we use, with widened constraints:

```diff
-        "phpdocumentor/reflection" : "^6.0",
+        "phpdocumentor/type-resolver" : "^1.7 || ^2.0",
+        "phpdocumentor/reflection-common" : "^2.2",
+        "phpdocumentor/reflection-docblock" : "^5.3 || ^6.0",


```
The phpDocumentor APIs we call are identical across both majors, so no code changes are required. Thanks @rubenvanassche.

### Allow float values for `Min`, `Max` and `Size` validation attributes (#1185)

The constructors typed their value as `int|ExternalReference`, and because those classes don't declare strict types, PHP silently coerced floats to int. `#[Min(0.01)]` became `min:0`, letting `0` pass validation, even though Laravel's validator accepts floats for these rules. Types are now widened to `int|float|ExternalReference`, mirroring `MultipleOf`:

```php
#[Min(0.01), Max(99.99)]
public float $price;


```
Digit-count rules (`Digits`, `MinDigits`, `MaxDigits`, `DigitsBetween`) and `Password` length stay `int`. Thanks @rubenvanassche.

### What's Changed

* Allow float values for Min, Max and Size validation attributes by @rubenvanassche in https://github.com/spatie/laravel-data/pull/1185
* Fix install conflict on PHP 8.4 with Pest installed by @rubenvanassche in https://github.com/spatie/laravel-data/pull/1186
* Run rules() overrides regardless of property defaults by @rubenvanassche in https://github.com/spatie/laravel-data/pull/1187

**Full Changelog**: https://github.com/spatie/laravel-data/compare/4.22.1...4.23.0

## 4.22.1 - 2026-04-27

### What's Changed

* Support Inertia v3 by falling back to OptionalProp by @jessegall in https://github.com/spatie/laravel-data/pull/1181

**Full Changelog**: https://github.com/spatie/laravel-data/compare/4.22.0...4.22.1

## 4.22.0 - 2026-04-16

### What's Changed

* Add support for custom validation messages and attributes when using property morphable by @bentleyo in https://github.com/spatie/laravel-data/pull/1055
* \[feat\] Add database constraints for validation annotations by @Klaas058 in https://github.com/spatie/laravel-data/pull/1085
* Revert validateAndCreate change that broke prepareForPipeline by @rubenvanassche in https://github.com/spatie/laravel-data/pull/1175
* Inline data specific rules and fix wildcard collection rule overrides by @rubenvanassche in https://github.com/spatie/laravel-data/pull/1176
* Add required validation rule to bool properties by @rubenvanassche in https://github.com/spatie/laravel-data/pull/1177
* Include lazy properties when storing data via Eloquent casts by @rubenvanassche in https://github.com/spatie/laravel-data/pull/1178
* Fix CannotSetComputedValue for optional computed properties by @rubenvanassche in https://github.com/spatie/laravel-data/pull/1179

**Full Changelog**: https://github.com/spatie/laravel-data/compare/4.21.0...4.22.0

## 4.21.0 - 2026-04-02

### What's Changed

* Bump dependabot/fetch-metadata from 2.5.0 to 3.0.0 by @dependabot\[bot\] in https://github.com/spatie/laravel-data/pull/1167
* fix: truncate nanoseconds for dates with timezone offsets by @ralphjsmit in https://github.com/spatie/laravel-data/pull/1160
* Fix NormalizedModel not resolving non-snake-cased model attributes by @isaackaara in https://github.com/spatie/laravel-data/pull/1159
* fix(EmptyDataResolver): allow null overwrites by @vaishnavyogesh in https://github.com/spatie/laravel-data/pull/1161
* Fix deprecation warning for 'SplObjectStorage::attach' by @jelledruut in https://github.com/spatie/laravel-data/pull/1145
* Improve virtual property support by @jivanf in https://github.com/spatie/laravel-data/pull/1164
* fix DataTypeScriptTransformer cursor paginator properties by @UltraWelfare in https://github.com/spatie/laravel-data/pull/1098

**Full Changelog**: https://github.com/spatie/laravel-data/compare/4.20.1...4.21.0

## 4.20.1 - 2026-03-18

- Fix an issue where the reflection dependency could not be resolved correctly

## 4.20.0 - 2026-02-25

- Laravel 13 support
- Livewire 4 support
- Dropped PHP 8.1 support

## 4.19.1 - 2026-01-28

### What's Changed

* Fix deprecation warning for ReflectionProperty::getDefaultValue() by @evan-burrell in https://github.com/spatie/laravel-data/pull/1142
* Fix: Deprication warning for symfony/http-foundation 7.4 by @GameBear64 in https://github.com/spatie/laravel-data/pull/1140

**Full Changelog**: https://github.com/spatie/laravel-data/compare/4.19.0...4.19.1

## 4.19.0 - 2026-01-19

### What's Changed

* \[fix\] DataMorphClassResolver: skip default value applying if morph property was resolved by @litvintroll in https://github.com/spatie/laravel-data/pull/1101
* Fix dependency issue by @rubenvanassche in https://github.com/spatie/laravel-data/pull/1136

**Full Changelog**: https://github.com/spatie/laravel-data/compare/4.18.0...4.19.0

## 4.18.0 - 2025-10-16

### What's Changed

* Update issue template by @AlexVanderbist in https://github.com/spatie/laravel-data/pull/1080
* Improve validate performance by @cyppe in https://github.com/spatie/laravel-data/pull/1043
* can get the data class for a data collection by annotation with unicode characters by @it4need in https://github.com/spatie/laravel-data/pull/1048
* Allow re-encrypting attributes when app uses previous keys by @JaZo in https://github.com/spatie/laravel-data/pull/1049
* \[feat\] Added group to Inertia defer by @giusepetroso in https://github.com/spatie/laravel-data/pull/1056
* Add KebabCaseMapper by @hrsa in https://github.com/spatie/laravel-data/pull/1060
* feat: support BackedEnum to BackedEnum casting in EnumCast by @gigerIT in https://github.com/spatie/laravel-data/pull/1067
* feat(validation): add protocol support to Url attribute by @wouter90 in https://github.com/spatie/laravel-data/pull/1068
* Fix TransformableData docblocks by @cosmastech in https://github.com/spatie/laravel-data/pull/1069
* Bump actions/checkout from 4 to 5 by @dependabot\[bot\] in https://github.com/spatie/laravel-data/pull/1074
* Bump stefanzweifel/git-auto-commit-action from 6 to 7 by @dependabot\[bot\] in https://github.com/spatie/laravel-data/pull/1093
* FIX Inconsistency between documentation and PHPDoc for rules()  by @davidoskay in https://github.com/spatie/laravel-data/pull/1075
* BuiltinTypeCast true and false strings to bool by @Chemaclass in https://github.com/spatie/laravel-data/pull/1092
* fix: clone transformation context instead of creating a new one by @iamrgroot in https://github.com/spatie/laravel-data/pull/1091
* Fix #1057 by @rubenvanassche in https://github.com/spatie/laravel-data/pull/1095
* Fix 1058 by @rubenvanassche in https://github.com/spatie/laravel-data/pull/1096

**Full Changelog**: https://github.com/spatie/laravel-data/compare/4.17.1...4.18.0

## 4.17.1 - 2025-09-04

### What's Changed

* Fix issue where toArray() is called on null collections by @oddvalue in https://github.com/spatie/laravel-data/pull/1054
* Update the annotations in the Eloquent casts

**Full Changelog**: https://github.com/spatie/laravel-data/compare/4.17.0...4.17.1

## 4.17.0 - 2025-06-25

### What's Changed

* Add support for external validation attribute references by @rubenvanassche in https://github.com/spatie/laravel-data/pull/1051

### Breaking changes

- While technically not breaking, some changes were made inside the validation attributes. You can check it here: https://github.com/spatie/laravel-data/pull/1051 in the headsup section.

**Full Changelog**: https://github.com/spatie/laravel-data/compare/4.16.1...4.17.0

## 4.16.1 - 2025-06-24

### What's Changed

* Fix issue where toArray() is called on null by @mdietger in https://github.com/spatie/laravel-data/pull/1046

**Full Changelog**: https://github.com/spatie/laravel-data/compare/4.16.0...4.16.1

## 4.16.0 - 2025-06-20

### What's Changed

* Add return type annotations to TransformableData trait by @cyppe in https://github.com/spatie/laravel-data/pull/1000
* Add the possibibilty to except key for empty data generation by @thoresuenert in https://github.com/spatie/laravel-data/pull/1035
* Enhance CannotCastEnum exception message to include property name by @rajmundtoth0 in https://github.com/spatie/laravel-data/pull/1039
* Fix issue in pr 1007 by @rubenvanassche in https://github.com/spatie/laravel-data/pull/1041
* Implement the compare method on the eloquent casts to improve the isDirty check  by @SanderSander in https://github.com/spatie/laravel-data/pull/1033
* Add support for default values on properties for morph by @bentleyo in https://github.com/spatie/laravel-data/pull/1017
* Fix problem with dynamic properties

**Full Changelog**: https://github.com/spatie/laravel-data/compare/4.15.3...4.16.0

## 4.15.3 - 2025-06-19

- Add support for only and except in enum rule

**Full Changelog**: https://github.com/spatie/laravel-data/compare/4.15.2...4.15.3

## 4.15.2 - 2025-06-12

- Fix: CannotCreateData exception when AutoWhenLoadedLazy relationship is not loaded  (#1009)
- Fix: Inertia deferred properties not being that flexible

**Full Changelog**: https://github.com/spatie/laravel-data/compare/4.15.1...4.15.2

## 4.15.1 - 2025-04-10

### What's Changed

* Fix #997 by @bentleyo in https://github.com/spatie/laravel-data/pull/998

**Full Changelog**: https://github.com/spatie/laravel-data/compare/4.15.0...4.15.1

## 4.15.0 - 2025-04-09

### What's Changed

* Add test and doc changes by @rubenvanassche in https://github.com/spatie/laravel-data/pull/996
* Add support for inertia deferred props by @matthiasweiss in https://github.com/spatie/laravel-data/pull/939
* Add EmptyString support for Formik compatibility by @igorleszczynski in https://github.com/spatie/laravel-data/pull/955
* Update ide.json by @Yi-pixel in https://github.com/spatie/laravel-data/pull/990
* feature property morphable by @bentleyo  in https://github.com/spatie/laravel-data/pull/995

**Full Changelog**: https://github.com/spatie/laravel-data/compare/4.14.1...4.15.0

## 4.14.1 - 2025-03-17

### What's Changed

* fix: Model with method name matching attribute names are not retrieved by @Tofandel in https://github.com/spatie/laravel-data/pull/979

**Full Changelog**: https://github.com/spatie/laravel-data/compare/4.14.0...4.14.1

## 4.14.0 - 2025-03-14

If you're using cached versions of your data objects and don't clear this cache on deploy, now is the time since we've updated some internal structures.

- Fix an issue where data classes could not be cached (a7d117e1224258a05c2d8e101928b6740a680a69)
- Fix retrieval of property to work for Astrotomic/translatable (#883)
- Refactored some internals for storing attribute information
- Add dataClass to normalize exception message (#968)
- Add Macroable Trait to Data Collection Classes (#971)

## 4.13.2 - 2025-03-03

### What's Changed

* Fix an issue where specific Lazy classes won't be recognized

**Full Changelog**: https://github.com/spatie/laravel-data/compare/4.13.1...4.13.2

## 4.13.1 - 2025-02-14

Allow Laravel 12

### What's Changed

* Bump dependabot/fetch-metadata from 2.2.0 to 2.3.0 by @dependabot in https://github.com/spatie/laravel-data/pull/940
* Add "laravel-data-json-schemas" to third party packages by @BasilLangevin in https://github.com/spatie/laravel-data/pull/943

### New Contributors

* @BasilLangevin made their first contribution in https://github.com/spatie/laravel-data/pull/943

**Full Changelog**: https://github.com/spatie/laravel-data/compare/4.13.0...4.13.1

## 4.13.0 - 2025-01-24

### What's Changed

* Auto lazy by @rubenvanassche in https://github.com/spatie/laravel-data/pull/831

**Full Changelog**: https://github.com/spatie/laravel-data/compare/4.12.0...4.13.0

## 4.12.0 - 2025-01-24

What a release! Probably to biggest minor release we've ever done!

Some cool highlights:

#### Disabling optional values

Optional values are great, but sometimes a `null` value is desirable from now on you can do the following:

```php
class SongData extends Data {
    public function __construct(
        public string $title,
        public string $artist,
        public Optional|null|string $album,
    ) {
    }
}

SongData::factory()
    ->withoutOptionalValues()
    ->from(['title' => 'Never gonna give you up', 'artist' => 'Rick Astley']); // album will `null` instead of `Optional`
























```
#### Injecting property values

It was already possible to inject a Laravel route parameter when creating a data object, we've now extended this functionality quite a bit and also allow injecting dependencies from the container and the authenticated user.

```php
class SongData extends Data {
    #[FromAuthenticatedUser]
    public UserData $user;
}
























```
#### Merging manual rules

In the past when the validation rules of a property were manually defined, the automatic validation rules for that property were omitted. From now on, you can define manual validation rules and merge them with the automatically generated validation rules:

```php
```php
#[MergeValidationRules]
class SongData extends Data
{
    public function __construct(
        public string $title,
        public string $artist,
    ) {
    }

    public static function rules(): array
    {
        return [
            'title' => ['max:20'],
            'artist' => ['max:20'],
        ];
    }
}
























```
#### New property mappers:

We now ship by default a `Uppercase` and `Lowercase` mapper for mapping property names.

### All changes:

* Fix GitHub action fail by @rust17 in https://github.com/spatie/laravel-data/pull/918
* Point to the right problem on ArgumentCountError exception by @nsvetozarevic in https://github.com/spatie/laravel-data/pull/884
* Fix an issue where anonymous classes in castables were serialized (#903) by @rubenvanassche in https://github.com/spatie/laravel-data/pull/923
* Add the ability to optionally merge automatically inferred rules with manual rules by @CWAscend in https://github.com/spatie/laravel-data/pull/848
* Implement enum json serialization by @dont-know-php in https://github.com/spatie/laravel-data/pull/896
* Use comments instead of docblocks in configuration file. by @edwinvdpol in https://github.com/spatie/laravel-data/pull/904
* Casting DateTimeInterface: Truncate nanoseconds to microseconds (first 6 digits) / with Tests by @yob-yob in https://github.com/spatie/laravel-data/pull/908
* Use container to call `Data::authorize()` to allow for dependencies by @cosmastech in https://github.com/spatie/laravel-data/pull/910
* Improve type for CreationContextFactory::alwaysValidate by @sanfair in https://github.com/spatie/laravel-data/pull/925
* Removed comma character from Data Rule stub by @andrey-helldar in https://github.com/spatie/laravel-data/pull/926
* Use BaseData contract i/o Data concrete in CollectionAnnotation by @riesjart in https://github.com/spatie/laravel-data/pull/928
* New mappers added: `LowerCaseMapper` and `UpperCaseMapper` by @andrey-helldar in https://github.com/spatie/laravel-data/pull/927
* Allow disabling default Optional values in CreationContext by @ragulka in https://github.com/spatie/laravel-data/pull/931
* Fix introduction.md by @pikant in https://github.com/spatie/laravel-data/pull/937
* General code health improvements by @xHeaven in https://github.com/spatie/laravel-data/pull/920
* Filling properties from current user by @c-v-c-v in https://github.com/spatie/laravel-data/pull/879

**Full Changelog**: https://github.com/spatie/laravel-data/compare/4.11.1...4.12.0

## 4.11.1 - 2024-10-23

- Fix an issue where the cache structures command did not work if the directory did not exist (#892)

## 4.11.0 - 2024-10-22

### What's Changed

* feat: support "null to optional" by @innocenzi in https://github.com/spatie/laravel-data/pull/881
* Register optimize commands by @erikgaal in https://github.com/spatie/laravel-data/pull/880

**Full Changelog**: https://github.com/spatie/laravel-data/compare/4.10.1...4.11.0

## 4.10.1 - 2024-10-07

- Fix an issue where optional default values would disable validation

## 4.10.0 - 2024-10-04

It has been a fews weeks, a mostly bugfix release with one new feature, enjoy!

- Fix an issue where required rules could not be combined with optional (#844)
- Fix Livewire return type to make sure it can return everything in the data object (#836)
- Fix issue where validation messages where ignored by collections nested in collections (#867)
- Fix Resource to include Contextable data inteface (#868)
- Stop NormalizedModel from initializing itself and try to lazy load properties when required (#870)
- Passing an enum to caster handle without an error (#841)
- Passing date objects to caster handle without an error (#842)
- Allow setting a default mapping strategy  (#846)

## 4.9.0 - 2024-09-10

- Move some interfaces around in order to avoid a circular chaos

## 4.8.2 - 2024-08-30

- Remove a circular dependency

## 4.81 - 2024-08-13

- Fix a missing dependency

## 4.8.0 - 2024-08-13

### What's Changed

* Detect data from collection by @clementbirkle in https://github.com/spatie/laravel-data/pull/812
* Fix an issue where dd or dump did not work

**Full Changelog**: https://github.com/spatie/laravel-data/compare/4.7.2...4.8.0

## 4.7.2 - 2024-07-25

- Fix issue where an exception was not always thrown while it should (#809)
- Solve an issue where an empty container with an iterable cast won't be cast (#810)
- Fix Parsing of Optional Types Annotations in DataIterableAnnotation (#808)
- Support TypeScript Hidden Properties (#820)
- Fix issue where abstract eloquent casts were not encrypted(#828)

## 4.7.1 - 2024-06-25

### What's Changed

* Fix some typos in docs by @Klaas058 in https://github.com/spatie/laravel-data/pull/794
* Provide a default timezone for casting date by @PhilippeThouvenot in https://github.com/spatie/laravel-data/pull/799
* Remove object rule caching
* Fix an issue where a normalized model attribute fetching a relation would not use the loaded relation

### New Contributors

* @PhilippeThouvenot made their first contribution in https://github.com/spatie/laravel-data/pull/799

**Full Changelog**: https://github.com/spatie/laravel-data/compare/4.7.0...4.7.1

## 4.7.0 - 2024-06-13

### What's Changed

* Fix typo in docs by @DvDty in https://github.com/spatie/laravel-data/pull/769
* Update wrapping.md by @kimulisiraj in https://github.com/spatie/laravel-data/pull/770
* Fix typos on "Use with Livewire" page by @vkarchevskyi in https://github.com/spatie/laravel-data/pull/777
* Fix dataCastUsing method signature by @shankhadevpadam in https://github.com/spatie/laravel-data/pull/781
* Avoid loading already loaded relations and allow loading non studly relation names by @Tofandel in https://github.com/spatie/laravel-data/pull/773
* Fix routing parameters filled in incorrectly using mapping property names by @guiqibusixin in https://github.com/spatie/laravel-data/pull/775
* Feature: add ability to store eloquent casts as an encrypted string by @eugen-stranz in https://github.com/spatie/laravel-data/pull/723

### New Contributors

* @DvDty made their first contribution in https://github.com/spatie/laravel-data/pull/769
* @vkarchevskyi made their first contribution in https://github.com/spatie/laravel-data/pull/777
* @shankhadevpadam made their first contribution in https://github.com/spatie/laravel-data/pull/781
* @guiqibusixin made their first contribution in https://github.com/spatie/laravel-data/pull/775
* @eugen-stranz made their first contribution in https://github.com/spatie/laravel-data/pull/723
* @yob-yob made their first contribution in https://github.com/spatie/laravel-data/pull/776

**Full Changelog**: https://github.com/spatie/laravel-data/compare/4.6.0...4.7.0

## 4.6.0 - 2024-05-03

### What's Changed

- Add initial support for casting union types
- Fix an issue with paginator includes not working
- Fix consistency of After, AfterOrEqual, Before, BeforeOrEquals rules
- Fix creation context issue (#749)
- Fix an performance issue where when creating a data object from models, the attributes were always called
- Add a #\[LoadRelation\] attribute which allows loading model relations when creating data objects on the fly

**Full Changelog**: https://github.com/spatie/laravel-data/compare/4.5.1...4.6.0

## 3.12.0 - 2024-04-24

### What's Changed

* Backport cache fix to v3 by @jameshulse in https://github.com/spatie/laravel-data/pull/671
* fix: adds environment variable to disable structure caching by @jaydublu2002 in https://github.com/spatie/laravel-data/pull/645
* v3 support for Laravel 11 by @jameshulse in https://github.com/spatie/laravel-data/pull/739

**Full Changelog**: https://github.com/spatie/laravel-data/compare/4.5.1...3.12.0

## 4.5.1 - 2024-04-10

### What's Changed

* Abstract data object as collection by @onursimsek in https://github.com/spatie/laravel-data/pull/741

**Full Changelog**: https://github.com/spatie/laravel-data/compare/4.5.0...4.5.1

## 4.5.0 - 2024-04-04

### What's Changed

* Cast value to string for createFromFormat by @kylekatarnls in https://github.com/spatie/laravel-data/pull/707
* fix: avoid mutation during `DataCollectable` transformation by @innocenzi in https://github.com/spatie/laravel-data/pull/696
* Add new section to the docs for package testing by @adam-code-labx in https://github.com/spatie/laravel-data/pull/711
* Change default cache variable by @Elnadrion in https://github.com/spatie/laravel-data/pull/717
* Improve performance of CastPropertiesDataPipe by using hash lookups instead of ->first by @LauJosefsen in https://github.com/spatie/laravel-data/pull/721
* Change method of creating object without magic methods by @daveroverts in https://github.com/spatie/laravel-data/pull/725
* Upgrade to inertia 1.0 by @kimulisiraj in https://github.com/spatie/laravel-data/pull/726
* Allow to pass multiple formats to Laravel's `date_format` rule by @riesjart in https://github.com/spatie/laravel-data/pull/727
* Add attribute for Laravel's `list` validation rule by @riesjart in https://github.com/spatie/laravel-data/pull/728
* chore(deps): bump dependabot/fetch-metadata from 1.6.0 to 2.0.0 by @dependabot in https://github.com/spatie/laravel-data/pull/718
* Update creating-a-cast.md by @AlexRegenbogen in https://github.com/spatie/laravel-data/pull/724
* Fix wrong link to using attributes page by @BernhardK91 in https://github.com/spatie/laravel-data/pull/733
* Add better support for serializing data by @rubenvanassche in https://github.com/spatie/laravel-data/pull/735
* Fix for the use of built-in class names in Collection annotations by @27pchrisl in https://github.com/spatie/laravel-data/pull/736
* Adds a config option to silently ignore when a Computed Property is being set by @erikaraujo in https://github.com/spatie/laravel-data/pull/714

**Full Changelog**: https://github.com/spatie/laravel-data/compare/4.4.1...4.5.0

## 4.4.1 - 2024-03-20

### What's Changed

* fix issue where DataCollection keys were missing in TypeScript by @rubenvanassche

**Full Changelog**: https://github.com/spatie/laravel-data/compare/4.4.0...4.4.1

## 4.4.0 - 2024-03-13

### What's Changed

* Add support for transformation max depths by @rubenvanassche in https://github.com/spatie/laravel-data/pull/699

**Full Changelog**: https://github.com/spatie/laravel-data/compare/4.3.2...4.4.0

## 4.3.2 - 2024-03-12

### What's Changed

* Provide fallbacks for config values by @sebastiandedeyne in https://github.com/spatie/laravel-data/pull/695

**Full Changelog**: https://github.com/spatie/laravel-data/compare/4.3.1...4.3.2

## 4.3.1 - 2024-03-12

### What's Changed

* Support duration in cache configuration by @sebastiandedeyne in https://github.com/spatie/laravel-data/pull/694
* Handle `null` for `fieldContext` within `resolvePotentialPartialArray` by @faustbrian in https://github.com/spatie/laravel-data/pull/693

**Full Changelog**: https://github.com/spatie/laravel-data/compare/4.3.0...4.3.1

## 4.3.0 - 2024-03-11

### What's Changed

* Update wrapping.md to clarify collections and paginated collections case by @santigarcor in https://github.com/spatie/laravel-data/pull/675
* Feature/cast and transformer iterables by @rubenvanassche in https://github.com/spatie/laravel-data/pull/686
* Add support for passing on partials when not transforming values by @rubenvanassche in https://github.com/spatie/laravel-data/pull/688
* chore(deps): bump ramsey/composer-install from 2 to 3 by @dependabot in https://github.com/spatie/laravel-data/pull/678
* Allow data context to be set to null by @sebastiandedeyne in https://github.com/spatie/laravel-data/pull/691
* Fix iterable casts when there's a global and local cast specified by @sebastiandedeyne in https://github.com/spatie/laravel-data/pull/690
* Fix iterable values with union types by @sebastiandedeyne in https://github.com/spatie/laravel-data/pull/692

**Full Changelog**: https://github.com/spatie/laravel-data/compare/4.2.0...4.3.0

## 4.2.0 - 2024-03-01

### What's Changed

* Add experimental support for Livewire synths @rubenvanassche in https://github.com/spatie/laravel-data/pull/669
* Add DataCollectionSynth by @edalzell in https://github.com/spatie/laravel-data/pull/591

**Full Changelog**: https://github.com/spatie/laravel-data/compare/4.1.0...4.2.0

## 3.11.2 - 2024-02-22

- fix: adds environment variable to disable structure caching (#645)

## 3.11.1 - 2024-02-20

### What's Changed

* Backport cache fix to v3 by @jameshulse in https://github.com/spatie/laravel-data/pull/671

**Full Changelog**: https://github.com/spatie/laravel-data/compare/3.11.0...3.11.1

## 4.1.0 - 2024-02-16

- Fix an issue where the cache was queried too much
- Move the creation process of object rules from constructor to `getRule` to fix issues with caching and typescript transformer
- Laravel 11 support

## 4.0.2 - 2024-02-14

- Fixes issue where casts could not return `null` or an empty array
- Prevent out of memory with multiple requests in a test (#665)
- Allow passing `null` to `collect` and return an empty version of the defined output type
- Fix templates for Laravel Idea plugin support (#666)
- Fix an issue where the cache could not be disabled

## 4.0.1 - 2024-02-09

Laravel-data 4.0.0 was released 5 hours ago, time for an update!

- Add support for a collection cast
- Make sure we check wether a value is Uncastable
- Fix issue where creating a data object from multiple payloads wasn't always consistent
- Allow disabling cache
- Refactor `PropertyRules`
- Fix issue where install on windows was impossible
- Fix types for map and through (#640)

## 4.0.0

- Allow arrays, Collections, Paginators, ... to be used as DataCollections
- Add support for magically creating data collections
- Rewritten transformation system with respect to includeable properties
- Addition of collect method
- Removal of collection method
- Add support for using Laravel Model attributes as data properties
- Allow creating data objects using `from` without parameters
- Add support for a Dto and Resource object
- It is now a lot easier to validate all the payloads added to laravel-data
- Added contexts to the creation and transformation process
- Allow creating a data object or collection using a factory
- Speed up the process of creating and transforming data objects
- Add support for BNF syntax
- Laravel 10 requirement
- Rewritten docs

**Some more "internal" changes**

- Restructured tests for the future we have ahead
- The Type system was completely rewritten, allowing for a better performance and more flexibility in the future
- Benchmarks added to make data even faster

## 3.11.0 - 2023-12-21

- Add support for data structure caching #622

## 3.10.1 - 2023-12-04

- Make ValidationPath Stringable
- Fix PHPStan
- Improve performance when optional property exists (#612)

## 3.10.0 - 2023-12-01

A fresh release after a month of vacation, enjoy!

- Add ExcludeWith validation rule (#584)
- Add DoesntEndWith and DoesntStartWith validation rules (#585)
- Add MinDigits and MaxDigits validation rules (#586)
- Add DataCollection reject() method (#593)
- Add generic type for WithData trait (#597)
- Fix issue where non set optional values were transformed (#602)
- Fix issue where parameters passed to Laravel Collection methods would sometimes provide alternative results (issue: #607)

## 1.5.3 - 2023-12-01

- MimeTypes validation fix on v1 (#596)

## 3.9.2 - 2023-10-20

- Fix breaking compatibility #590

## 3.9.1 - 2023-10-12

- Add Declined and DeclinedIf validation attributes (#572)
- Add MacAddress validation attribute (#573)
- Add RequiredArrayKeys validation attribute (#574)
- Support Arrayable when casting to DataCollection (#577)
- Fetch attributes from parent classes to allow reusability (#581)
- Fix issue where non-set optional values would be transformed

## 3.9.0 - 2023-09-15

- Fix an issue where computed values could not be set as null
- Fix for no rules created on optional|nullable Data object and Collection (#532)
- Add `CustomValidationAttribute`'s
- Copy partial trees when using array access on a collection

## 3.8.1 - 2023-08-11

- fix abstract json cast format

## 3.8.0 - 2023-08-09

- Add Hidden Attribute (#505)
- Add Null value support for RequiredUnless Validation (#525)
- Add abstract eloquent casts (#526)

## 3.7.1 - 2023-08-04

- fix target namespace when creating files with Laravel Idea (#497)
- allow collection to be created passing null (#507)
- add Ulid validation rule (#510)
  -add TARGET_PARAMETER to Attribute for improved Validation (#523)

## 3.7.0 - 2023-07-05

- Add support for better exception messages when parameters are missing
- Fix default properties generating validation rules when not provided
- Add last() method on DataCollection (#486)
- Add new manual written present attribute rule always overwrites a generated required rule
- Added the ability to create data files, casts, transformers and rules using Laravel Idea plugin #485

## 3.6.0 - 2023-06-02

- Add some config options to the `make:data` command (#449, #335)

## 1.5.2 - 2023-05-31

- Add laravel v10 support

## 3.5.1 - 2023-05-12

- Add ability to instantiate an eloquent cast when null value using null database values (#425)
- Revert only use validated data (https://github.com/spatie/laravel-data/pull/438) -> see #432

## 3.5.0 - 2023-05-05

- Add support for computed values
- Add merge method to Data Collections (#419)
- Allow field references in same validation attribute
- Generic return type of toResponse function (#437)
- Only use validated data (#438)
- Add missing constructor parameters to error message (#433)

## 3.4.4 - 2023-04-14

- Make Lazy Macroable

## 3.4.3 - 2023-04-12

- Update TypeScript Transformer with new closure lazy type

## 3.4.2 - 2023-04-12

- Add support for Lazy Closures which can be used with inertia

## 3.4.1 - 2023-04-07

- reverted the reverted #393 branch

## 3.4.0 - 2023-04-07

- Allow to fetch Lazy data properties in unified way (#403)

## 3.3.3 - 2023-04-03

- revert: Fix usage of properties' mapped output names in 'only', 'except', 'includes', and 'excludes' operations (https://github.com/spatie/laravel-data/pull/393)

## 3.2.2 - 2023-03-30

- Fix issue when validating and creating a data object was impossible to use magic creation methods
- Fix usage of properties' mapped output names in 'only', 'except', 'includes', and 'excludes' operations (#393)
- Add some extra documentation

## 3.2.1 - 2023-03-24

- Introduce FormRequestNormalizer (#380)
- Add support for models without all columns (#385)

## 3.2.0 - 2023-03-17

- Add benchmarks for testing data performance
- Add some performance improvements for data creation and transformation

## 3.1.3 - 2023-03-16

- Performance improvements

## 3.1.2 - 2023-03-10

- Fix issue where promoted protected constructor parameters were seen as possible property canidates
- Allow using closures within the with method (#372)
- Add support for Validation Rule Contract in Rule rule (#362)
- Allow laravel-data validation rules to be used in Laravel validator (#375)

## 3.1.1 - 2023-03-02

- Add WithCastable attribute (#349)
- Quote non-standard object keys when transforming to Typescript (#367)

## 3.1.0 - 2023-02-10

- Allow filling props from route parameters (#341)
- Better handing of custom regex validation rules(#342)
- Fix types (#348)
- Improve validation when strings are passed for nested data objects
- Add FieldReference to Before and After Validation attribute (#345)

## 3.0.0 - 2023-02-01

- The validation logic is completely rewritten
- Add support for nested nullable and optional data objects
- Allow referencing other fields in validation attributes when the data is nested
- Allow referencing url parameters (and even model properties) in validation attributes
- Allow circular dependencies when validating data
- Add support for nested validation messages and attributes
- Package specific properties are renamed to avoid conflicts
- Serialization logic updated to only serialize your properties
- Prevent fatal error when passing a string containing only an integer to JSON Normalizer (#322)
- Ignore leading ! in DateTimeInterfaceTransformer (#325)
- Extend the make:data command to be more flexible (#335)

## 2.2.3 - 2023-01-24

- Add Laravel 10.x support (#331)

## 2.2.2 - 2023-01-09

- Add a way to prepend DataPipes to the pipeline (#305)
- Better IDE completion (#307)
- Make eloquent collection cast respect collection (#308)

## 2.2.1 - 2022-12-21

- fix support to return 201 status code in Json Responses (#291)

## 2.2.0 - 2022-12-21

- Add generic return type for DataCollection::toCollection (#290)
- Improve ide.json completion (#294)
- Pass in payload relative to the data object when generating rules (#264)
- ignore phpstorm attributes when instantiating and add readonly property (#281)

## 2.1.0 - 2022-12-07

- Stop using custom pipeline when creating data magically from requests
- set timezones in datetime casts (#287 )

## 2.0.16 - 2022-11-18

- add support for optional properties in TypeScript transformer (#153)

## 2.0.15 - 2022-11-17

- refactor test suite to Pest (#239)
- update the docs
- add a `StudlyMapper`
- add better support for Livewire

## 2.0.14 - 2022-11-10

- accept 'float' as data type (#237)
- fix typo in mime type validation rule(#243)
- add support for enums in validation attributes
- add support for withoutTrashed to exists validation attribute (#248)
- add PHP 8.2 testing in GH actions
- add ability to modify properties before the data pipeline (#247)

## 2.0.13 - 2022-10-14

- fix first and last page url are never null (#215)
- add ability to statically retrieve a data models rules (#221)
- improved pattern matching in DataCollectionAnnotationReader (#225)
- add ExcludeWithout attribute rule (#230)
- improve getValidationRules to also retrieve wildcard rules (#231)
- return property with or without mapping the name (#199)

## 2.0.12 - 2022-09-29

- Improve pattern matching in DataCollectionAnnotationReader (#214)
- Add ability to retrieve rules for a data object (#221)

## 2.0.11 - 2022-09-28

- Use generics with Data::collection (#213)
- Improve pattern matching in DataCollectionAnnotationReader (#214)
- Fix TypeScript Transformer paginated collections, first and last page url are never null (#215)

## 2.0.10 - 2022-09-07

- Add support for a JsonSerializer
- Fix generic iterator definition for data collections
- Fix validation of DataCollection objects not working as expected

## 2.0.9 - 2022-08-23

- Add support for timezone manipulation in casts and transformers (#200)

## 2.0.8 - 2022-08-18

- use AbstractCloner instead of reflection (#196)

## 2.0.7 - 2022-08-18

- Add var dumper caster (#195)
- Allow direct pipeline call (#193)
- Rename ArrayableNormalizer (#191)
- Make normalizers configurable (#190)

## 2.0.6 - 2022-08-12

- Add cast lazy condition result to bool (#186)
- Add conditional return types for collections (#184)
- Fix windows tests

## 2.0.5 - 2022-08-10

- Fix validation rules not being used for data collections and objects

## 2.0.4 - 2022-08-01

- Add IDE completion support (#182)

## 2.0.3 - 2022-07-29

- Add support for invokable rules (#179)

## 2.0.2 - 2022-07-29

- more consistent use of transform through codebase for transforming collections and data

## 2.0.1 - 2022-07-13

- Add class defined partials (#164)
- Use mapped property names in TypeScript (#154)
- Add make:data command (#157)
- Better support for overwritten rules
- Add support for Lazy inertia props (#163)
- Add support for array query parameters as partials (#162)

## 2.0.0 - 2022-07-08

Version 2 of laravel-data is a complete overhaul, we've almost completely rewritten the package.

This is a (non-complete) list of the new features:

- A DataPipeline
- Data normalizers
- Mappable property names
- Wrapping of data in responses
- `only` and `except` methods on Data and DataCollections
- Multiple parameter magic methods
- Optional properties
- Split DataCollections
- Better support for TypeScript Transformer
- And a lot more ...

## 1.5.1 - 2022-07-08

- Fix optional parameters (#152)
- Use protected properties and methods (#147 )

## 1.5.0 - 2022-05-25

## What's Changed

- add values() on DataCollection by @Nielsvanpach in https://github.com/spatie/laravel-data/pull/135

## New Contributors

- @Nielsvanpach made their first contribution in https://github.com/spatie/laravel-data/pull/135

**Full Changelog**: https://github.com/spatie/laravel-data/compare/1.4.7...1.5.0

## 1.4.7 - 2022-05-16

- support $payload as a dependency in rules (#123)

## 1.4.6 - 2022-04-06

- Add Dependency Injection for rules, messages, and attributes methods (#114)

## 1.4.5 - 2022-03-18

- Add support for stdClass payload casting (#106)

## 1.4.4 - 2022-03-18

- use present validation rule instead of required for data collections

## 1.4.3 - 2022-02-16

- allow using default password config in password validation attribute (#94)
- solve binding issues on Laravel Octane (#101)
- fixes a bug where models nested by relation could not be created due to date casts
- add a `links` array to the paginated response
- stop execution of `lazy::whenLoaded` closure when the relation is `null`

## 1.4.2 - 2022-01-26

- fix for aborting value assignment after a false boolean (#80)
- add a `WithoutValidation` attribute
- allow transformers to target native types, data collections and data objects

## 1.4.1 - 2022-01-21

- Allow transformers to target Data and DataCollections

## 1.4.0 - 2022-01-20

- removes checks for built in types and `isBuiltIn` from `DataProperty`
- add better support for defaults

## 1.3.3 - 2022-01-20

## What's Changed

- Laravel 9.x by @aidan-casey in https://github.com/spatie/laravel-data/pull/77
- Removes Spatie's Laravel Enums from dev requirements by @aidan-casey in https://github.com/spatie/laravel-data/pull/76

## New Contributors

- @aidan-casey made their first contribution in https://github.com/spatie/laravel-data/pull/77

**Full Changelog**: https://github.com/spatie/laravel-data/compare/1.3.2...1.3.3

## 1.3.2 - 2022-01-19

- add support for json_encode to Data objects
- add support for json_encode to DataCollection objects

## 1.3.1 - 2022-01-07

- add basic support for intersection types
- allow casting of built in PHP types
- add support for inferring enum rules
- fix an issue where an Enum validation attribute would not work

## 1.2.5 - 2021-12-29

- fixes the RequiredRuleResolver to support custom rules like `Enum`
- add an Enum validation rule attribute

## 1.2.4 - 2021-12-16

- rename the `authorized` method to `authorize`
- disable the behavior were excluded conditional properties still could be included

## 1.2.3 - 2021-12-03

- fix return type notice message

## 1.2.1 - 2021-11-19

- fixes an issue where data object could not be created when it had lazy nested data object
- fixes windows test suite

## 1.2.0 - 2021-11-16

- when creating data objects, we now will always run validation when a `Request` object is given not only when a data object is injected
- removal of `DataFromRequestResolver`
- added `DataValidatorResolver`

## 1.1.0 - 2021-11-12

- change data property types collection checking procedure
- move `spatie/test-time` dependency to require-dev
- expand support for nested data object creation (#19)
- expand support for annotating data collections

## 1.0.4 - 2021-11-04

- revert allow ignoring with a closure within a unique rule

## 1.0.3 - 2021-11-02

- allow ignoring with a closure within a unique rule

## 1.0.2 - 2021-11-02

- add a `WithData` trait for quicker getting data from objects

## 1.0.1 - 2021-10-28

- fix required rules being added when not allowed

## 1.0.0 - 2021-10-27

- initial release
