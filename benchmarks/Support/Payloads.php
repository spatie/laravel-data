<?php

namespace Spatie\LaravelData\Benchmarks\Support;

use Spatie\LaravelData\Benchmarks\Fixtures\ComplicatedData;
use Spatie\LaravelData\Benchmarks\Fixtures\ScalarData;
use Spatie\LaravelData\Benchmarks\Fixtures\WideData;

/**
 * Every payload and object used by the benchmarks lives here, so a scenario and
 * its input can never drift apart between two runs.
 */
class Payloads
{
    public static function scalarPayload(): array
    {
        return [
            'int' => 42,
            'string' => 'Hello world',
            'bool' => true,
            'float' => 3.14,
        ];
    }

    public static function scalarObject(): ScalarData
    {
        return new ScalarData(42, 'Hello world', true, 3.14);
    }

    public static function widePayload(): array
    {
        $payload = [];

        foreach (self::wideNames() as $index => $name) {
            $payload[$name] = match (true) {
                $index < 10 => "value-{$index}",
                $index < 20 => $index,
                $index < 25 => $index % 2 === 0,
                default => "nullable-{$index}",
            };
        }

        return $payload;
    }

    public static function wideObject(): WideData
    {
        return WideData::from(self::widePayload());
    }

    public static function complicatedPayload(): array
    {
        return [
            'withoutType' => 42,
            'int' => 42,
            'bool' => true,
            'float' => 3.14,
            'string' => 'Hello world',
            'array' => [1, 1, 2, 3, 5, 8],
            'nullable' => null,
            'mixed' => 42,
            'explicitCast' => '16-06-1994',
            'defaultCast' => '1994-05-16T12:00:00+01:00',
            'nestedData' => [
                'string' => 'hello',
            ],
            'nestedCollection' => [
                ['simple' => ['string' => 'never']],
                ['simple' => ['string' => 'gonna']],
                ['simple' => ['string' => 'give']],
                ['simple' => ['string' => 'you']],
                ['simple' => ['string' => 'up']],
            ],
            'nestedArray' => [
                ['simple' => ['string' => 'never']],
                ['simple' => ['string' => 'gonna']],
                ['simple' => ['string' => 'give']],
                ['simple' => ['string' => 'you']],
                ['simple' => ['string' => 'up']],
            ],
        ];
    }

    /**
     * Built from `complicatedPayload()`, so creation and transformation of the
     * complicated shape always work on the same amount of data.
     */
    public static function complicatedObject(): ComplicatedData
    {
        return ComplicatedData::from(self::complicatedPayload());
    }

    public static function mappedPayload(): array
    {
        return [
            'first_name' => 'Ruben',
            'last_name' => 'Van Assche',
            'email_address' => 'ruben@spatie.be',
            'number_of_children' => 2,
            'has_subscription' => true,
            'street_address_line_one' => 'Kruikstraat 22',
            'street_address_line_two' => 'Box 12',
            'postal_code_number' => '2018',
        ];
    }

    public static function enumPayload(): array
    {
        return [
            'first' => 'draft',
            'second' => 'published',
            'nullable' => null,
        ];
    }

    public static function validationPayload(): array
    {
        return [
            'name' => 'Ruben',
            'email' => 'ruben@spatie.be',
            'age' => 32,
            'subscribed' => true,
            'website' => 'https://spatie.be',
            'nested' => ['string' => 'hello'],
            'children' => [
                ['simple' => ['string' => 'one']],
                ['simple' => ['string' => 'two']],
            ],
        ];
    }

    /**
     * A PATCH request that sends three of the twelve properties.
     */
    public static function updatePayload(): array
    {
        return [
            'name' => 'Ruben',
            'email' => 'ruben@spatie.be',
            'nested' => ['string' => 'hello'],
        ];
    }

    /**
     * A store request for the same object: every property is sent.
     */
    public static function storePayload(): array
    {
        return [
            'name' => 'Ruben',
            'email' => 'ruben@spatie.be',
            'age' => 32,
            'subscribed' => true,
            'website' => 'https://spatie.be',
            'street' => 'Kruikstraat 22',
            'city' => 'Antwerp',
            'postalCode' => '2018',
            'country' => 'Belgium',
            'status' => 'published',
            'nested' => ['string' => 'hello'],
            'password' => 'correct horse battery staple',
        ];
    }

    public static function modelPayload(): array
    {
        return [
            'id' => 1,
            'title' => 'Hello world',
            'slug' => 'hello-world',
            'body' => 'Lorem ipsum dolor sit amet',
            'views' => 1234,
            'isActive' => true,
            'meta' => ['a' => 1, 'b' => 2],
            'publishedAt' => '1994-05-16T12:00:00+00:00',
            'author' => ['id' => 2, 'name' => 'Ruben'],
        ];
    }

    /**
     * @param  callable(int): mixed  $builder
     * @return array<int, mixed>
     */
    public static function times(int $count, callable $builder): array
    {
        $items = [];

        for ($index = 0; $index < $count; $index++) {
            $items[] = $builder($index);
        }

        return $items;
    }

    /** @return array<int, string> */
    private static function wideNames(): array
    {
        return [
            'one', 'two', 'three', 'four', 'five',
            'six', 'seven', 'eight', 'nine', 'ten',
            'eleven', 'twelve', 'thirteen', 'fourteen', 'fifteen',
            'sixteen', 'seventeen', 'eighteen', 'nineteen', 'twenty',
            'twentyOne', 'twentyTwo', 'twentyThree', 'twentyFour', 'twentyFive',
            'twentySix', 'twentySeven', 'twentyEight', 'twentyNine', 'thirty',
        ];
    }
}
