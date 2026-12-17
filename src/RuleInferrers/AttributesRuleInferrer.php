<?php

namespace Spatie\LaravelData\RuleInferrers;

use Spatie\LaravelData\Attributes\Validation\Present;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Attributes\Validation\Sometimes;
use Spatie\LaravelData\Support\DataProperty;
use Spatie\LaravelData\Support\Validation\PropertyRules;
use Spatie\LaravelData\Support\Validation\RequiringRule;
use Spatie\LaravelData\Support\Validation\RuleNormalizer;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\LaravelData\Support\Validation\ValidationRule;

class AttributesRuleInferrer implements RuleInferrer
{
    public function __construct(protected RuleNormalizer $rulesDenormalizer)
    {
    }

    public function handle(
        DataProperty $property,
        PropertyRules $rules,
        ValidationContext $context,
    ): PropertyRules {
        $inferredRules = $rules->all();

        foreach ($property->attributes->all(ValidationRule::class) as $rule) {
            if ($rule instanceof Present && $rules->hasType(RequiringRule::class)) {
                $rules->removeType(RequiringRule::class);
            }

            if ($rule instanceof RequiringRule && $rules->hasType(Sometimes::class)) {
                $rules->removeType(Sometimes::class);
            }

            foreach ($this->rulesDenormalizer->execute($rule) as $attributeRule) {
                $rules->remove(...array_filter(
                    $inferredRules,
                    fn (ValidationRule $inferredRule) => $this->replaces($attributeRule, $inferredRule),
                ));

                $rules->add($attributeRule);
            }
        }

        return $rules;
    }

    protected function replaces(ValidationRule $attributeRule, ValidationRule $inferredRule): bool
    {
        if ($attributeRule instanceof RequiringRule && $inferredRule instanceof Required) {
            return true;
        }

        return $inferredRule instanceof $attributeRule;
    }
}
