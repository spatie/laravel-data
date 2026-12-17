<?php

namespace Spatie\LaravelData\Attributes\Validation;

use Attribute;
use BackedEnum;
use Illuminate\Contracts\Validation\InvokableRule as InvokableRuleContract;
use Illuminate\Contracts\Validation\Rule as RuleContract;
use Illuminate\Contracts\Validation\ValidationRule as ValidationRuleContract;
use Spatie\LaravelData\Support\Validation\ValidationRule;
use UnitEnum;

#[Attribute(Attribute::TARGET_PROPERTY | Attribute::TARGET_PARAMETER | Attribute::IS_REPEATABLE)]
class RulesWhenScenario extends ValidationRule
{
    /** @var array<string> */
    public array $scenarios;

    /** @var array<string|array|ValidationRule|RuleContract|InvokableRuleContract|ValidationRuleContract> */
    public array $rules;

    /** @param string|UnitEnum|array<string|UnitEnum> $scenarios */
    public function __construct(
        string|UnitEnum|array $scenarios,
        string|array|ValidationRule|RuleContract|InvokableRuleContract|ValidationRuleContract ...$rules,
    ) {
        $this->scenarios = array_map(
            fn (string|UnitEnum $scenario) => $this->normalizeScenario($scenario),
            is_array($scenarios) ? $scenarios : [$scenarios],
        );

        $this->rules = $rules;
    }

    public function appliesTo(string|UnitEnum|null $scenario): bool
    {
        if ($scenario === null) {
            return false;
        }

        return in_array($this->normalizeScenario($scenario), $this->scenarios, true);
    }

    protected function normalizeScenario(string|UnitEnum $scenario): string
    {
        return match (true) {
            $scenario instanceof BackedEnum => (string) $scenario->value,
            $scenario instanceof UnitEnum => $scenario->name,
            default => $scenario,
        };
    }
}
