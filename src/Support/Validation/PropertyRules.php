<?php

namespace Spatie\LaravelData\Support\Validation;

class PropertyRules
{
    /**
     * @param array<int, ValidationRule> $rules
     */
    public function __construct(
        protected array $rules = []
    ) {
    }

    public static function create(ValidationRule ...$rules): self
    {
        return (new self())->add(...$rules);
    }

    public function add(ValidationRule ...$rules): static
    {
        array_push($this->rules, ...$rules);

        return $this;
    }

    public function prepend(ValidationRule ...$rules): static
    {
        array_unshift($this->rules, ...$rules);

        return $this;
    }

    public function removeType(string|ValidationRule ...$classes): static
    {
        foreach ($this->rules as $i => $rule) {
            foreach ($classes as $class) {
                if ($rule instanceof $class) {
                    unset($this->rules[$i]);

                    continue 2;
                }
            }
        }

        $this->rules = array_values($this->rules);

        return $this;
    }

    public function remove(ValidationRule ...$rules): static
    {
        $this->rules = array_values(array_filter(
            $this->rules,
            fn (ValidationRule $rule) => ! in_array($rule, $rules, true),
        ));

        return $this;
    }

    public function hasType(string $class): bool
    {
        foreach ($this->rules as $rule) {
            if ($rule instanceof $class) {
                return true;
            }
        }

        return false;
    }

    public function all(): array
    {
        return $this->rules;
    }
}
