<?php

namespace Spatie\LaravelData\Support\VarDumper;

use Spatie\LaravelData\Contracts\BaseDataCollectable;
use Spatie\LaravelData\Contracts\TransformableData;
use Symfony\Component\VarDumper\Cloner\Stub;

class DataVarDumperCaster
{
    public static function cast(TransformableData $data, array $a, Stub $stub, bool $isNested)
    {
        return $data instanceof BaseDataCollectable
            ? static::castDataCollectable($data, $a, $stub, $isNested)
            : static::castDataObject($data, $a, $stub, $isNested);
    }

    public static function castDataObject(TransformableData $data, array $a, Stub $stub, bool $isNested)
    {
        return $data->all();
    }

    public static function castDataCollectable(TransformableData $data, array $a, Stub $stub, bool $isNested)
    {
        return [
            'items' => $data->all(),
        ];
    }
}
