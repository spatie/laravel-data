<?php

namespace Spatie\LaravelData\Support\Validation;

class DataRules
{
    /** @var array<string, true> */
    protected array $overwrittenItemRules = [];

    /**
     * @param array<array|\Spatie\LaravelData\Support\Validation\PropertyRules> $rules
     */
    public function __construct(
        public array $rules = [],
    ) {
    }

    public static function create(): self
    {
        return new self();
    }

    public function add(
        ValidationPath $path,
        array $rules
    ): self {
        $this->rules[$path->get()] = $rules;

        return $this;
    }

    public function merge(
        ValidationPath $path,
        array $rules
    ): self {
        $this->rules[$path->get()] = array_merge($this->rules[$path->get()] ?? [], $rules);

        return $this;
    }

    public function overwriteItemRules(ValidationPath $collectionPath): self
    {
        $this->overwrittenItemRules[$collectionPath->get()] = true;

        return $this;
    }

    public function hasOverwrittenItemRules(ValidationPath $collectionPath): bool
    {
        return isset($this->overwrittenItemRules[$collectionPath->get()]);
    }
}
