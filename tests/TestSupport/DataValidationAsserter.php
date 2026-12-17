<?php

namespace Spatie\LaravelData\Tests\TestSupport;

use Illuminate\Validation\Rules\DatabaseRule;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\ValidationRuleParser;

use function PHPUnit\Framework\assertTrue;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\DataPipeline;
use Spatie\LaravelData\DataPipes\MapPropertiesDataPipe;
use Spatie\LaravelData\DataPipes\ValidatePropertiesDataPipe;
use Spatie\LaravelData\Normalizers\ArrayNormalizer;
use Spatie\LaravelData\Resolvers\DataValidationRulesResolver;
use Spatie\LaravelData\Resolvers\DataValidatorResolver;
use Spatie\LaravelData\Resolvers\ValidatedPayloadResolver;
use Spatie\LaravelData\Support\Creation\CreationContextFactory;
use Spatie\LaravelData\Support\Validation\DataRules;
use Spatie\LaravelData\Support\Validation\ValidationPath;
use UnitEnum;

/**
 * @property class-string<Data::class> $dataClass
 */
class DataValidationAsserter
{
    private readonly string $dataClass;

    public static function for(
        string|object $dataClass
    ): self {
        return new self($dataClass);
    }

    public function __construct(
        string|object $dataClass,
    ) {
        $this->dataClass = is_object($dataClass)
            ? $dataClass::class
            : $dataClass;
    }

    public function assertOk(
        array $payload,
        string|UnitEnum|null $scenario = null,
    ): self {
        $this->validate($payload, $scenario);

        expect(true)->toBeTrue();

        return $this;
    }

    public function assertErrors(
        array $payload,
        ?array $errors = null,
        string|UnitEnum|null $scenario = null,
    ): self {
        try {
            $this->validate($payload, $scenario);
        } catch (ValidationException $exception) {
            expect(true)->toBeTrue();

            if ($errors !== null) {
                expect($exception->errors())->toBe($errors);
            }

            return $this;
        }

        assertTrue(false, 'No validation errors');

        return $this;
    }

    public function assertRules(
        array $rules,
        array $payload = [],
        string|UnitEnum|null $scenario = null,
    ): self {
        $inferredRules = app(DataValidationRulesResolver::class)->execute(
            $this->dataClass,
            $this->pipePayload($payload),
            ValidationPath::create(),
            DataRules::create(),
            $scenario,
        );

        $parser = new ValidationRuleParser($payload);

        $normalizeDatabaseRules = fn (array $rules) => array_map(fn ($fieldRules) => array_map(function ($rule) {
            if (is_object($rule) && in_array(DatabaseRule::class, trait_uses_recursive($rule)) && $rule->queryCallbacks()) {
                // We cannot compare closures

                return (string) $rule;
            }

            return $rule;
        }, $fieldRules), $rules);

        expect($normalizeDatabaseRules($parser->explode($inferredRules)->rules))->toEqual($normalizeDatabaseRules($rules));

        return $this;
    }

    public function assertRedirect(array $payload, string $redirect): self
    {
        try {
            $this->validate($payload);
        } catch (ValidationException $exception) {
            expect($exception->redirectTo)->toBe($redirect);

            return $this;
        }

        assertTrue(false, 'No validation errors');

        return $this;
    }

    public function assertErrorBag(array $payload, string $errorBag): self
    {
        try {
            $this->validate($payload);
        } catch (ValidationException $exception) {
            expect($exception->errorBag)->toBe($errorBag);

            return $this;
        }

        assertTrue(false, 'No validation errors');

        return $this;
    }

    public function assertMessages(
        array $messages,
        array $payload = []
    ): self {
        $validator = app(DataValidatorResolver::class)->execute(
            $this->dataClass,
            $this->pipePayload($payload),
        );

        expect($validator->customMessages)->toEqual($messages);

        return $this;
    }

    public function assertAttributes(
        array $attributes,
        array $payload = []
    ): self {
        $validator = app(DataValidatorResolver::class)->execute(
            $this->dataClass,
            $this->pipePayload($payload),
        );

        expect($validator->customAttributes)->toEqual($attributes);

        return $this;
    }

    private function validate(
        array $payload,
        string|UnitEnum|null $scenario = null,
    ): void {
        $validator = app(DataValidatorResolver::class)->execute(
            $this->dataClass,
            $this->pipePayload($payload),
            $scenario,
        );

        app(ValidatedPayloadResolver::class)->execute($this->dataClass, $validator);
    }

    private function pipePayload(array $payload): array
    {
        $pipeline = app(DataPipeline::class)
            ->normalizer(ArrayNormalizer::class)
            ->into($this->dataClass)
            ->through(MapPropertiesDataPipe::class)
            ->through(ValidatePropertiesDataPipe::class)
            ->resolve();

        $normalizedProperties = $pipeline->normalize($payload);

        $creationContext = CreationContextFactory::createFromConfig($this->dataClass)->get();

        $normalizedProperties = $pipeline->transformNormalizedToArray($normalizedProperties, $creationContext);

        return $pipeline->runPipelineOnNormalizedValue(
            $payload,
            $normalizedProperties,
            $creationContext
        );
    }
}
