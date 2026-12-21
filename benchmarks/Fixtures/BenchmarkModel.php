<?php

namespace Spatie\LaravelData\Benchmarks\Fixtures;

use Illuminate\Database\Eloquent\Model;

/**
 * Never touches the database. Attributes are filled directly and relations are
 * pre-set, so the benchmark measures the normalizer and not Eloquent hydration.
 */
class BenchmarkModel extends Model
{
    protected $table = 'benchmark_models';

    protected $guarded = [];

    protected $casts = [
        'published_at' => 'datetime',
        'is_active' => 'boolean',
        'meta' => 'array',
    ];

    public static function build(): self
    {
        $model = new self([
            'id' => 1,
            'title' => 'Hello world',
            'slug' => 'hello-world',
            'body' => 'Lorem ipsum dolor sit amet',
            'views' => 1234,
            'is_active' => true,
            'meta' => ['a' => 1, 'b' => 2],
            'published_at' => '1994-05-16 12:00:00',
        ]);

        $model->setRelation('author', new BenchmarkAuthorModel([
            'id' => 2,
            'name' => 'Ruben',
        ]));

        return $model;
    }
}
