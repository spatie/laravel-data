<?php

namespace Spatie\LaravelData\Attributes;

use Attribute;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Container\ContextualAttribute;
use ReflectionNamedType;
use ReflectionParameter;
use Spatie\LaravelData\Contracts\BaseData;
use Spatie\LaravelData\Exceptions\InvalidDataClass;
use UnitEnum;

#[Attribute(Attribute::TARGET_PARAMETER)]
class DataScenario implements ContextualAttribute
{
    public function __construct(
        public string|UnitEnum $scenario,
    ) {
    }

    public function resolve(self $attribute, Container $container, ReflectionParameter $parameter): BaseData
    {
        $type = $parameter->getType();

        if (! $type instanceof ReflectionNamedType || $type->isBuiltin()) {
            throw InvalidDataClass::create(null);
        }

        $dataClass = $type->getName();

        if (! is_a($dataClass, BaseData::class, true)) {
            throw InvalidDataClass::create($dataClass);
        }

        return $dataClass::factory()->withScenario($attribute->scenario)->from($container['request']);
    }
}
