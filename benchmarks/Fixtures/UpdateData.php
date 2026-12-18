<?php

namespace Spatie\LaravelData\Benchmarks\Fixtures;

use Spatie\LaravelData\Attributes\Validation\Email;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Attributes\Validation\RulesWhenScenario;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;

/**
 * One data object for both store and update, the way validation scenarios are
 * meant to be used.
 *
 * Every property may be missing, so a PATCH request that sends two or three of
 * them ends up with mostly `Optional` properties. The password is only required
 * in the `store` scenario.
 */
class UpdateData extends Data
{
    public function __construct(
        #[Min(2), Max(255)]
        public string|Optional $name,
        #[Email]
        public string|Optional $email,
        #[Min(0), Max(150)]
        public int|Optional $age,
        public bool|Optional $subscribed,
        public string|Optional|null $website,
        public string|Optional $street,
        public string|Optional $city,
        public string|Optional $postalCode,
        public string|Optional $country,
        public Status|Optional $status,
        public SimpleData|Optional $nested,
        #[RulesWhenScenario('store', new Required(), new Min(8))]
        public string|Optional $password,
    ) {
    }
}
