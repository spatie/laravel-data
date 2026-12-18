<?php

namespace Spatie\LaravelData\Benchmarks;

use PhpBench\Attributes\BeforeMethods;
use PhpBench\Attributes\Groups;
use PhpBench\Attributes\Iterations;
use PhpBench\Attributes\ParamProviders;
use PhpBench\Attributes\Revs;
use PhpBench\Attributes\Subject;
use PhpBench\Attributes\Warmup;
use Spatie\LaravelData\Benchmarks\Fixtures\NestedData;
use Spatie\LaravelData\Benchmarks\Fixtures\SimpleData;
use Spatie\LaravelData\Benchmarks\Fixtures\UpdateData;
use Spatie\LaravelData\Benchmarks\Fixtures\ValidatedCollectionData;
use Spatie\LaravelData\Benchmarks\Fixtures\ValidatedData;
use Spatie\LaravelData\Benchmarks\Support\BenchmarkCase;
use Spatie\LaravelData\Benchmarks\Support\Payloads;

/**
 * Validation is the slowest path in the package.
 *
 * `rules` measures rule inference and nested rule resolution on its own,
 * `validate` adds the Laravel validator, `validateAndCreate` adds the full
 * creation pipeline on top. `validateAndCreatePatch` is a PATCH request where
 * most properties are missing and end up as `Optional`. `storeScenario`
 * against `storeWithoutScenario` is the cost of a validation scenario.
 */
#[Warmup(1), Iterations(5), Groups(['suite', 'validation'])]
class ValidationBench extends BenchmarkCase
{
    private array $payload;

    private array $collectionPayload;

    private array $updatePayload;

    private array $storePayload;

    public function setUp(): void
    {
        $this->warm(ValidatedData::class, SimpleData::class, NestedData::class);

        $this->payload = Payloads::validationPayload();
    }

    public function setUpUpdate(): void
    {
        $this->warm(UpdateData::class, SimpleData::class);

        $this->updatePayload = Payloads::updatePayload();
        $this->storePayload = Payloads::storePayload();
    }

    #[Subject, Revs(1000), BeforeMethods('setUp')]
    public function rules(): void
    {
        ValidatedData::getValidationRules($this->payload);
    }

    #[Subject, Revs(500), BeforeMethods('setUp')]
    public function validate(): void
    {
        ValidatedData::validate($this->payload);
    }

    #[Subject, Revs(500), BeforeMethods('setUp')]
    public function validateAndCreate(): void
    {
        ValidatedData::validateAndCreate($this->payload);
    }

    #[Subject, Revs(500), BeforeMethods('setUpUpdate')]
    public function validateAndCreatePatch(): void
    {
        UpdateData::validateAndCreate($this->updatePayload);
    }

    /**
     * A full store payload without a scenario. The floor for `storeScenario`.
     */
    #[Subject, Revs(500), BeforeMethods('setUpUpdate')]
    public function storeWithoutScenario(): void
    {
        UpdateData::factory()->alwaysValidate()->from($this->storePayload);
    }

    /**
     * The same payload with the `store` scenario active, which adds the
     * password rules from `RulesWhenScenario`.
     */
    #[Subject, Revs(500), BeforeMethods('setUpUpdate')]
    public function storeScenario(): void
    {
        UpdateData::factory()->withScenario('store')->alwaysValidate()->from($this->storePayload);
    }

    public function setUpCollection(array $params): void
    {
        $this->warm(
            ValidatedCollectionData::class,
            ValidatedData::class,
            SimpleData::class,
            NestedData::class,
        );

        $this->collectionPayload = [
            'items' => Payloads::times($params['size'], fn () => Payloads::validationPayload()),
        ];
    }

    #[Subject, Revs(50), BeforeMethods('setUpCollection'), ParamProviders('provideSizes')]
    public function collectionRules(): void
    {
        ValidatedCollectionData::getValidationRules($this->collectionPayload);
    }

    #[Subject, Revs(20), Iterations(10), BeforeMethods('setUpCollection'), ParamProviders('provideSizes')]
    public function collectionValidateAndCreate(): void
    {
        ValidatedCollectionData::validateAndCreate($this->collectionPayload);
    }

    public function provideSizes(): iterable
    {
        yield '10' => ['size' => 10];
        yield '100' => ['size' => 100];
    }
}
