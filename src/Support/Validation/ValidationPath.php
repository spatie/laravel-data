<?php

namespace Spatie\LaravelData\Support\Validation;

use ArrayAccess;
use Stringable;

class ValidationPath implements Stringable
{
    public function __construct(
        protected readonly array $path = []
    ) {
    }

    public static function create(?string $path = null): self
    {
        if ($path === null) {
            return new self();
        }

        return new self(explode('.', $path));
    }

    public function property(string $property): self
    {
        return new self([...$this->path, ...explode('.', $property)]);
    }

    public function key(int|string $key): self
    {
        return new self([...$this->path, (string) $key]);
    }

    public function isRoot(): bool
    {
        return empty($this->path);
    }

    public function equals(string|ValidationPath $other): bool
    {
        $otherPath = $other instanceof ValidationPath
            ? $other->path
            : explode('.', $other);

        return $this->path === $otherPath;
    }

    public function get(bool $escaped = true): ?string
    {
        if (! $escaped) {
            return implode('.', $this->path);
        }

        return implode('.', array_map(
            fn (int|string $segment) => str_replace('.', '\\.', (string) $segment),
            $this->path
        ));
    }

    public function existsIn(array $payload): bool
    {
        $value = $payload;

        foreach ($this->path as $segment) {
            if (! $this->hasKey($value, $segment)) {
                return false;
            }

            $value = $value[$segment];
        }

        return true;
    }

    public function valueIn(array $payload, mixed $default = null): mixed
    {
        $value = $payload;

        foreach ($this->path as $segment) {
            if (! $this->hasKey($value, $segment)) {
                return $default;
            }

            $value = $value[$segment];
        }

        return $value;
    }

    protected function hasKey(mixed $value, int|string $key): bool
    {
        return match (true) {
            is_array($value) => array_key_exists($key, $value),
            $value instanceof ArrayAccess => $value->offsetExists($key),
            default => false,
        };
    }

    public function __toString()
    {
        return $this->get();
    }

    public function containsWildcards(): bool
    {
        return in_array('*', $this->path, true);
    }

    /**
     * @param array $fullPayload
     * @return array<array-key,self>
     */
    public function matchingWildcardPayloadValidationPaths(array $fullPayload): array
    {
        return $this->expandWildcardPath($this->path, $fullPayload);
    }

    protected function expandWildcardPath(array $remainingSegments, mixed $payload, array $resolvedSegments = []): array
    {
        if (empty($remainingSegments)) {
            return [new self($resolvedSegments)];
        }

        if (! is_array($payload)) {
            return [];
        }

        $segment = array_shift($remainingSegments);

        if ($segment === '*') {
            $results = [];
            foreach (array_keys($payload) as $key) {
                array_push($results, ...$this->expandWildcardPath($remainingSegments, $payload[$key], array_merge($resolvedSegments, [$key])));
            }

            return $results;
        }

        if (array_key_exists($segment, $payload)) {
            return $this->expandWildcardPath($remainingSegments, $payload[$segment], array_merge($resolvedSegments, [$segment]));
        }

        return [];
    }
}
