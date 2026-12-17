<?php

namespace Spatie\LaravelData\Attributes;

use Attribute;
use Exception;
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

    public function resolve(self $attribute, Container $container, ?ReflectionParameter $parameter = null): BaseData
    {
        if ($parameter === null) {
            throw new Exception('The DataScenario attribute requires Laravel 13.15 or higher');
        }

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
