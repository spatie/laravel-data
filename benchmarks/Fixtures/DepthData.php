<?php

namespace Spatie\LaravelData\Benchmarks\Fixtures;

use Spatie\LaravelData\Data;

/**
 * Self referencing data object used to measure how cost grows with nesting
 * depth instead of with collection width.
 */
class DepthData extends Data
{
    public function __construct(
        public string $label,
        public ?DepthData $child,
    ) {
    }

    /**
     * A chain of exactly `$depth` objects, so depth 1 is a single object.
     */
    public static function build(int $depth): self
    {
        $node = null;

        for ($level = $depth - 1; $level >= 0; $level--) {
            $node = new self("level-{$level}", $node);
        }

        return $node;
    }

    public static function payload(int $depth): array
    {
        $node = null;

        for ($level = $depth - 1; $level >= 0; $level--) {
            $node = ['label' => "level-{$level}", 'child' => $node];
        }

        return $node;
    }
}
