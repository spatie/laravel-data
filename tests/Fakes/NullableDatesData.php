<?php

namespace Spatie\LaravelData\Tests\Fakes;

use DateTimeImmutable;
use Spatie\LaravelData\Data;

class NullableDatesData extends Data
{
    /** @var array<?DateTimeImmutable> */
    public array $dates;
}
