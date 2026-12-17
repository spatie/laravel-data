<?php

namespace Spatie\LaravelData\Resolvers;

use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Spatie\LaravelData\Attributes\MergeValidationRules;
use Spatie\LaravelData\Attributes\Validation\ArrayType;
use Spatie\LaravelData\Attributes\Validation\Present;
use Spatie\LaravelData\Attributes\Validation\RulesWhenScenario;
use Spatie\LaravelData\RuleInferrers\AttributesRuleInferrer;
use Spatie\LaravelData\Support\DataClass;
use Spatie\LaravelData\Support\DataConfig;
use Spatie\LaravelData\Support\DataProperty;
use Spatie\LaravelData\Support\Validation\DataRules;
use Spatie\LaravelData\Support\Validation\EnsurePropertyMorphable;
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
        protected AttributesRuleInferrer $attributesRuleInferrer,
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

        foreach ($dataClass->properties as $dataProperty) {
            $propertyPath = $path->property($dataProperty->inputMappedName ?? $dataProperty->name);

            if ($dataProperty->validate === false) {
                continue;
            }

            $usesDefaultValue = $dataProperty->hasDefaultValue
                && Arr::has($fullPayload, $propertyPath->get()) === false
                && ! array_key_exists($dataProperty->name, $overwrittenRules);

            if ($usesDefaultValue && $scenario !== null) {
                $this->resolveScenarioRulesForDefaultValue($dataProperty, $fullPayload, $path, $propertyPath, $dataRules, $scenario);
            }

            if ($usesDefaultValue) {
                continue;
            }

            $isOptionalAndEmpty = $dataProperty->type->isOptional && Arr::has($fullPayload, $propertyPath->get()) === false;
            $isNullableAndEmpty = $dataProperty->type->isNullable && Arr::get($fullPayload, $propertyPath->get()) === null;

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
                    $dataClass,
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
            $dataClass->attributes->has(MergeValidationRules::class),
            $path,
            $dataRules,
        );

        return $dataRules->rules;
    }

    protected function resolveScenarioRulesForDefaultValue(
        DataProperty $dataProperty,
        array $fullPayload,
        ValidationPath $path,
        ValidationPath $propertyPath,
        DataRules $dataRules,
        string|UnitEnum $scenario,
    ): void {
        $hasScenarioRules = collect($dataProperty->attributes->all(RulesWhenScenario::class))
            ->contains(fn (RulesWhenScenario $rulesWhenScenario) => $rulesWhenScenario->appliesTo($scenario));

        if (! $hasScenarioRules) {
            return;
        }

        $rules = $this->attributesRuleInferrer->handle(
            $dataProperty,
            PropertyRules::create(),
            $this->createValidationContext($fullPayload, $path, $scenario),
        );

        $dataRules->add($propertyPath, $this->ruleDenormalizer->execute($rules->all(), $path));
    }

    protected function resolveDataCollectionSpecificRules(
        DataClass $dataClass,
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

        $collectionPayload = Arr::get($fullPayload, $propertyPath->get());

        if (! is_array($collectionPayload)) {
            return;
        }

        $itemDataClass = $this->dataConfig->getDataClass($dataProperty->type->dataClass);

        if (! $itemDataClass->hasDynamicValidationRules && ! $dataClass->hasDynamicValidationRules) {
            $this->resolveStaticCollectionRules(
                $itemDataClass,
                $collectionPayload,
                $fullPayload,
                $propertyPath,
                $dataRules,
                $scenario,
            );

            return;
        }

        $this->resolveDynamicCollectionRules(
            $dataProperty,
            $fullPayload,
            $propertyPath,
            $dataRules,
            $scenario,
        );
    }

    protected function resolveStaticCollectionRules(
        DataClass $itemDataClass,
        array $collectionPayload,
        array $fullPayload,
        ValidationPath $propertyPath,
        DataRules $dataRules,
        string|UnitEnum|null $scenario,
    ): void {
        foreach ($collectionPayload as $key => $value) {
            $itemPath = $propertyPath->property($key);

            if (! is_array($value)) {
                $dataRules->add($itemPath, ['array']);

                continue;
            }

            $this->execute(
                $itemDataClass->name,
                $fullPayload,
                $itemPath,
                $dataRules,
                $scenario,
            );
        }
    }

    protected function resolveDynamicCollectionRules(
        DataProperty $dataProperty,
        array $fullPayload,
        ValidationPath $propertyPath,
        DataRules $dataRules,
        string|UnitEnum|null $scenario,
    ): void {
        $dataRules->addCollection($propertyPath, Rule::forEach(function (mixed $value, mixed $attribute) use ($fullPayload, $dataProperty, $scenario) {
            if (! is_array($value)) {
                return ['array'];
            }

            $rules = $this->execute(
                $dataProperty->type->dataClass,
                $fullPayload,
                ValidationPath::create($attribute),
                DataRules::create(),
                $scenario,
            );

            return collect($rules)->keyBy(
                fn (mixed $rules, string $key) => Str::after($key, "{$attribute}.") // TODO: let's do this better
            )->all();
        }));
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
            $path->isRoot() ? $fullPayload : Arr::get($fullPayload, $path->get(), []),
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
        $context = $this->createValidationContext($fullPayload, $path, $scenario);

        foreach ($this->dataConfig->ruleInferrers as $inferrer) {
            $inferrer->handle($property, $rules, $context);
        }

        return $this->ruleDenormalizer->execute(
            $rules->all(),
            $path
        );
    }

    protected function createValidationContext(
        array $fullPayload,
        ValidationPath $path,
        string|UnitEnum|null $scenario,
    ): ValidationContext {
        return new ValidationContext(
            $path->isRoot() ? $fullPayload : Arr::get($fullPayload, $path->get(), null),
            $fullPayload,
            $path,
            $scenario,
        );
    }
}
