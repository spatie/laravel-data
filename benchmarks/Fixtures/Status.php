<?php

namespace Spatie\LaravelData\Benchmarks\Fixtures;

enum Status: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Archived = 'archived';
}
