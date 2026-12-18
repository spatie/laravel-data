<?php

namespace Spatie\LaravelData\Resolvers;

use Illuminate\Support\Arr;
use Spatie\LaravelData\Attributes\MergeValidationRules;
use Spatie\LaravelData\Attributes\Validation\ArrayType;
use Spatie\LaravelData\Attributes\Validation\Present;
use Spatie\LaravelData\Support\DataClass;
use Spatie\LaravelData\Support\DataConfig;
use Spatie\LaravelData\Support\DataProperty;
use Spatie\LaravelData\Support\Validation\DataRules;
use Spatie\LaravelData\Support\Validation\EnsurePropertyMorphable;
use Spatie\LaravelData\Support\Validation\EnsureSupportedCollectionKey;
use Spatie\LaravelData\Support\Validation\PropertyRules;
use Spatie\LaravelData\Support\Validation\RuleDenormalizer;
use Spatie\LaravelData\Support\Validation\RuleNormalizer;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\LaravelData\Support\Validation\ValidationPath;
use UnitEnum;

class DataValidationRulesResolver
{
    public function __construct(
        protected DataConfig $dataConfig,
        protected RuleNormalizer $ruleAttributesResolver,
        protected RuleDenormalizer $ruleDenormalizer,
        protected DataMorphClassResolver $dataMorphClassResolver,
        protected DataClassFromValidationPayloadResolver $dataClassFromValidationPayloadResolver,
    ) {
    }

    public function execute(
        string $class,
        array $fullPayload,
        ValidationPath $path,
        DataRules $dataRules,
        string|UnitEnum|null $scenario = null,
    ): array {
        $dataClass = $this->dataClassFromValidationPayloadResolver->execute($class, $fullPayload, $path);

        $overwrittenRules = $this->resolveOverwrittenRules($dataClass, $fullPayload, $path, $scenario);
        $shouldMergeRules = $dataClass->attributes->has(MergeValidationRules::class);

        if (! $shouldMergeRules) {
            $this->registerOverwrittenItemRules($overwrittenRules, $fullPayload, $path, $dataRules);
        }

        foreach ($dataClass->properties as $dataProperty) {
            $propertyPath = $path->property($dataProperty->inputMappedName ?? $dataProperty->name);

            if ($dataProperty->validate === false) {
                continue;
            }

            if ($dataProperty->hasDefaultValue
                && $propertyPath->existsIn($fullPayload) === false
                && ! array_key_exists($dataProperty->name, $overwrittenRules)
            ) {
                continue;
            }

            $isOptionalAndEmpty = $dataProperty->type->isOptional && $propertyPath->existsIn($fullPayload) === false;
            $isNullableAndEmpty = $dataProperty->type->isNullable && $propertyPath->valueIn($fullPayload) === null;

            if ($dataProperty->type->kind->isDataRelated() && ($isOptionalAndEmpty || $isNullableAndEmpty)) {
                $this->resolveToplevelRules(
                    $dataProperty,
                    $fullPayload,
                    $path,
                    $propertyPath,
                    $dataRules,
                    $scenario,
                );

                continue;
            }

            if ($dataProperty->type->kind->isDataObject()) {
                $this->resolveToplevelRules(
                    $dataProperty,
                    $fullPayload,
                    $path,
                    $propertyPath,
                    $dataRules,
                    $scenario,
                );

                $this->execute(
                    $dataProperty->type->dataClass,
                    $fullPayload,
                    $propertyPath,
                    $dataRules,
                    $scenario,
                );

                continue;
            }

            if ($dataProperty->type->kind->isDataCollectable()) {
                $this->resolveDataCollectionSpecificRules(
                    $dataProperty,
                    $fullPayload,
                    $path,
                    $propertyPath,
                    $dataRules,
                    $scenario,
                );

                continue;
            }

            $rules = $this->inferRulesForDataProperty(
                $dataProperty,
                PropertyRules::create(),
                $fullPayload,
                $path,
                $scenario,
            );

            if ($dataProperty->morphable) {
                $rules[] = new EnsurePropertyMorphable($dataClass);
            }

            $dataRules->add($propertyPath, $rules);
        }

        $this->applyOverwrittenRules(
            $overwrittenRules,
            $shouldMergeRules,
            $path,
            $dataRules,
        );

        return $dataRules->rules;
    }

    protected function resolveDataCollectionSpecificRules(
        DataProperty $dataProperty,
        array $fullPayload,
        ValidationPath $path,
        ValidationPath $propertyPath,
        DataRules $dataRules,
        string|UnitEnum|null $scenario,
    ): void {
        $this->resolveToplevelRules(
            $dataProperty,
            $fullPayload,
            $path,
            $propertyPath,
            $dataRules,
            $scenario,
            shouldBePresent: true
        );

        if ($dataRules->hasOverwrittenItemRules($propertyPath)) {
            return;
        }

        $collectionPayload = $propertyPath->valueIn($fullPayload);

        if (! is_array($collectionPayload)) {
            return;
        }

        foreach ($collectionPayload as $key => $value) {
            if (! EnsureSupportedCollectionKey::supports($key)) {
                $dataRules->add($propertyPath->property('*'), [new EnsureSupportedCollectionKey()]);

                continue;
            }

            $itemPath = $propertyPath->key($key);

            if (! is_array($value)) {
                $dataRules->add($itemPath, ['array']);

                continue;
            }

            $this->execute(
                $dataProperty->type->dataClass,
                $fullPayload,
                $itemPath,
                $dataRules,
                $scenario,
            );
        }
    }

    protected function registerOverwrittenItemRules(
        array $overwrittenRules,
        array $fullPayload,
        ValidationPath $path,
        DataRules $dataRules,
    ): void {
        foreach (array_keys($overwrittenRules) as $key) {
            if (! str_ends_with($key, '.*')) {
                continue;
            }

            $collectionPath = $path->property(substr($key, 0, -2));

            foreach ($collectionPath->matchingWildcardPayloadValidationPaths($fullPayload) as $matchingPath) {
                $dataRules->overwriteItemRules($matchingPath);
            }
        }
    }

    protected function resolveToplevelRules(
        DataProperty $dataProperty,
        array $fullPayload,
        ValidationPath $path,
        ValidationPath $propertyPath,
        DataRules $dataRules,
        string|UnitEnum|null $scenario,
        bool $shouldBePresent = false
    ): void {
        $rules = [];

        if ($shouldBePresent) {
            $rules[] = Present::create();
        }

        $rules[] = ArrayType::create();

        $toplevelRules = $this->inferRulesForDataProperty(
            $dataProperty,
            PropertyRules::create(...$rules),
            $fullPayload,
            $path,
            $scenario,
        );

        $dataRules->add($propertyPath, $toplevelRules);
    }


    protected function resolveOverwrittenRules(
        DataClass $class,
        array $fullPayload,
        ValidationPath $path,
        string|UnitEnum|null $scenario,
    ): array {
        if (! $class->hasDynamicValidationRules) {
            return [];
        }

        $validationContext = new ValidationContext(
            $path->valueIn($fullPayload, []),
            $fullPayload,
            $path,
            $scenario,
        );

        return app()->call([$class->name, 'rules'], ['context' => $validationContext]);
    }

    protected function applyOverwrittenRules(
        array $overwrittenRules,
        bool $shouldMergeRules,
        ValidationPath $path,
        DataRules $dataRules,
    ): void {
        foreach ($overwrittenRules as $key => $rules) {
            $rules = collect(Arr::wrap($rules))
                ->map(fn (mixed $rule) => $this->ruleDenormalizer->execute($rule, $path))
                ->flatten()
                ->all();

            $shouldMergeRules
                ? $dataRules->merge($path->property($key), $rules)
                : $dataRules->add($path->property($key), $rules);
        }
    }

    protected function inferRulesForDataProperty(
        DataProperty $property,
        PropertyRules $rules,
        array $fullPayload,
        ValidationPath $path,
        string|UnitEnum|null $scenario,
    ): array {
        $context = new ValidationContext(
            $path->valueIn($fullPayload),
            $fullPayload,
            $path,
            $scenario,
        );

        foreach ($this->dataConfig->ruleInferrers as $inferrer) {
            $inferrer->handle($property, $rules, $context);
        }

        return $this->ruleDenormalizer->execute(
            $rules->all(),
            $path
        );
    }
}
