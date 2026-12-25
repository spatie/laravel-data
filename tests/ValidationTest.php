<?php

namespace Spatie\LaravelData\Tests;

use Closure;
use Exception;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator as ValidatorFacade;
use Illuminate\Validation\Rule as LaravelRule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\Exists as LaravelExists;
use Illuminate\Validation\Rules\In as LaravelIn;
use Illuminate\Validation\Rules\Unique as LaravelUnique;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\mock;
use function Pest\Laravel\patchJson;
use function Pest\Laravel\postJson;
use function Pest\Laravel\putJson;
use function PHPUnit\Framework\assertFalse;

use Spatie\LaravelData\Attributes\DataScenario;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\MergeValidationRules;
use Spatie\LaravelData\Attributes\PropertyForMorph;
use Spatie\LaravelData\Attributes\Validation\ArrayType;
use Spatie\LaravelData\Attributes\Validation\Bail;
use Spatie\LaravelData\Attributes\Validation\Between;
use Spatie\LaravelData\Attributes\Validation\BooleanType;
use Spatie\LaravelData\Attributes\Validation\Exists;
use Spatie\LaravelData\Attributes\Validation\In;
use Spatie\LaravelData\Attributes\Validation\IntegerType;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Nullable;
use Spatie\LaravelData\Attributes\Validation\Present;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Attributes\Validation\RequiredIf;
use Spatie\LaravelData\Attributes\Validation\RequiredUnless;
use Spatie\LaravelData\Attributes\Validation\RequiredWith;
use Spatie\LaravelData\Attributes\Validation\RequiredWithout;
use Spatie\LaravelData\Attributes\Validation\Rule;
use Spatie\LaravelData\Attributes\Validation\RulesWhenScenario;
use Spatie\LaravelData\Attributes\Validation\StringType;
use Spatie\LaravelData\Attributes\Validation\Unique;
use Spatie\LaravelData\Attributes\WithoutValidation;
use Spatie\LaravelData\Contracts\PropertyMorphableData;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\DataCollection;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Optional;
use Spatie\LaravelData\Support\Creation\ValidationStrategy;
use Spatie\LaravelData\Support\Validation\Constraints\WhereConstraint;
use Spatie\LaravelData\Support\Validation\Constraints\WhereInConstraint;
use Spatie\LaravelData\Support\Validation\Constraints\WhereNotConstraint;
use Spatie\LaravelData\Support\Validation\Constraints\WhereNotInConstraint;
use Spatie\LaravelData\Support\Validation\Constraints\WhereNotNullConstraint;
use Spatie\LaravelData\Support\Validation\Constraints\WhereNullConstraint;
use Spatie\LaravelData\Support\Validation\EnsureSupportedCollectionKey;
use Spatie\LaravelData\Support\Validation\References\AuthenticatedUserReference;
use Spatie\LaravelData\Support\Validation\References\ContainerReference;
use Spatie\LaravelData\Support\Validation\References\FieldReference;
use Spatie\LaravelData\Support\Validation\References\RouteParameterReference;
use Spatie\LaravelData\Support\Validation\ValidationContext;
use Spatie\LaravelData\Tests\Fakes\AbstractPropertyMorphableData;
use Spatie\LaravelData\Tests\Fakes\CircData;
use Spatie\LaravelData\Tests\Fakes\DataWithMapper;
use Spatie\LaravelData\Tests\Fakes\DataWithReferenceFieldValidationAttribute;
use Spatie\LaravelData\Tests\Fakes\DummyDataWithContextOverwrittenValidationRules;
use Spatie\LaravelData\Tests\Fakes\Enums\DummyBackedEnum;
use Spatie\LaravelData\Tests\Fakes\Enums\DummyUnitEnum;
use Spatie\LaravelData\Tests\Fakes\Enums\PropertyMorphableEnum;
use Spatie\LaravelData\Tests\Fakes\FakeAuthenticatable;
use Spatie\LaravelData\Tests\Fakes\Models\DummyModel;
use Spatie\LaravelData\Tests\Fakes\MultiData;
use Spatie\LaravelData\Tests\Fakes\NestedData;
use Spatie\LaravelData\Tests\Fakes\NestedNullableData;
use Spatie\LaravelData\Tests\Fakes\SimpleData;
use Spatie\LaravelData\Tests\Fakes\SimpleDataWithOverwrittenRules;
use Spatie\LaravelData\Tests\Fakes\Support\FakeInjectable;
use Spatie\LaravelData\Tests\Fakes\ValidationAttributes\PassThroughCustomValidationAttribute;
use Spatie\LaravelData\Tests\TestSupport\DataValidationAsserter;
use stdClass;

it('can validate a string', function () {
    $dataClass = new class () extends Data {
        public string $property;
    };

    DataValidationAsserter::for($dataClass)
        ->assertOk(['property' => 'Hello World'])
        ->assertRules([
            'property' => ['required', 'string'],
        ]);
});

it('can validate a float', function () {
    $dataClass = new class () extends Data {
        public float $property;
    };

    DataValidationAsserter::for($dataClass)
        ->assertOk(['property' => 10.0])
        ->assertRules([
            'property' => ['required', 'numeric'],
        ]);
});

it('can validate an integer', function () {
    $dataClass = new class () extends Data {
        public int $property;
    };

    DataValidationAsserter::for($dataClass)
        ->assertOk(['property' => 10.0])
        ->assertRules([
            'property' => ['required', 'numeric'],
        ]);
});

it('can validate an array', function () {
    $dataClass = new class () extends Data {
        public array $property;
    };

    DataValidationAsserter::for($dataClass)
        ->assertOk(['property' => ['Hello World']])
        ->assertRules([
            'property' => ['required', 'array'],
        ]);
});

it('can validate a bool', function () {
    $dataClass = new class () extends Data {
        public bool $property;
    };

    DataValidationAsserter::for($dataClass)
        ->assertOk(['property' => true])
        ->assertOk(['property' => false])
        ->assertErrors([])
        ->assertRules([
            'property' => ['required', 'boolean'],
        ]);
});

it('can validate a nullable type', function () {
    $dataClass = new class () extends Data {
        public ?array $property;
    };

    DataValidationAsserter::for($dataClass)
        ->assertOk(['property' => ['Hello World']])
        ->assertOk(['property' => null])
        ->assertOk([])
        ->assertRules([
            'property' => ['nullable', 'array'],
        ]);
});

it('can validated a property with custom rules', function () {
    $dataClass = new class () extends Data {
        public ?array $property;

        public static function rules(): array
        {
            return [
                'property' => ['array', 'min:5'],
            ];
        }
    };

    DataValidationAsserter::for($dataClass)
        ->assertRules([
            'property' => ['array', 'min:5'],
        ]);
});

it('can validate a property with custom rules as string', function () {
    $dataClass = new class () extends Data {
        public ?array $property;

        public static function rules(): array
        {
            return [
                'property' => 'array|min:5',
            ];
        }
    };

    DataValidationAsserter::for($dataClass)
        ->assertRules([
            'property' => ['array', 'min:5'],
        ]);
});

it('can validate a property with custom rules as object', function () {
    $dataClass = new class () extends Data {
        public ?array $property;

        public static function rules(): array
        {
            return [
                'property' => [new ArrayType(), new Min(5)],
            ];
        }
    };

    DataValidationAsserter::for($dataClass)
        ->assertRules([
            'property' => ['array', 'min:5'],
        ]);
});

it('can validate a property with attributes', function () {
    $dataClass = new class () extends Data {
        #[Min(5)]
        public ?array $property;
    };

    DataValidationAsserter::for($dataClass)
        ->assertRules([
            'property' => ['nullable', 'array', 'min:5'],
        ]);
});

it('can validate an optional attribute', function () {
    DataValidationAsserter::for(new class () extends Data {
        public array|Optional $property;
    })
        ->assertOk([])
        ->assertOk(['property' => []])
        ->assertErrors(['property' => null])
        ->assertRules([
            'property' => ['sometimes', 'array'],
        ]);

    DataValidationAsserter::for(new class () extends Data {
        public array|Optional|null $property;
    })
        ->assertOk([])
        ->assertOk(['property' => []])
        ->assertOk(['property' => null])
        ->assertRules([
            'property' => ['nullable', 'sometimes', 'array'],
        ]);

    DataValidationAsserter::for(new class () extends Data {
        #[Max(10)]
        public array|Optional $property;
    })
        ->assertOk([])
        ->assertOk(['property' => []])
        ->assertErrors(['property' => null])
        ->assertRules([
            'property' => ['sometimes', 'array', 'max:10'],
        ]);
});

it('can validate a native enum', function () {
    $dataClass = new class () extends Data {
        public DummyBackedEnum $property;
    };

    DataValidationAsserter::for($dataClass)
        ->assertOk(['property' => 'foo'])
        ->assertRules([
            'property' => ['required', new Enum(DummyBackedEnum::class)],
        ]);
});

it('will never add extra require rules when not required', function () {
    DataValidationAsserter::for(new class () extends Data {
        public ?string $property;
    })->assertRules([
        'property' => [new Nullable(), 'string'],
    ]);

    DataValidationAsserter::for(new class () extends Data {
        #[RequiredWith('other')]
        public string $property;
    })->assertRules([
        'property' => ['string', 'required_with:other'],
    ]);

    DataValidationAsserter::for(new class () extends Data {
        #[Rule('required_with:other')]
        public string $property;
    })->assertRules([
        'property' => ['string', 'required_with:other'],
    ]);
});

it('is possible to have multiple required rules', function () {
    DataValidationAsserter::for(new class () extends Data {
        #[RequiredUnless('is_required', false), RequiredWith('make_required')]
        public string $property;

        public string $make_required;

        public bool $is_required;
    })->assertRules([
        'property' => ['string', 'required_unless:is_required,false', 'required_with:make_required'],
        'make_required' => ['required', 'string'],
        'is_required' => ['required', 'boolean'],
    ]);

    DataValidationAsserter::for(new class () extends Data {
        #[RequiredWith('a'), Rule('required_with:b')]
        public string $property;
    })->assertRules([
        'property' => ['string', 'required_with:a', 'required_with:b'],
    ]);

    DataValidationAsserter::for(new class () extends Data {
        #[Rule('required', 'required_with:b')]
        public string $property;
    })->assertRules([
        'property' => ['string', 'required', 'required_with:b'],
    ]);
});

it('will replace inferred rules with attribute rules of the same type', function () {
    DataValidationAsserter::for(new class () extends Data {
        #[Rule('string|max:10')]
        public string $property;
    })->assertRules([
        'property' => ['required', 'string', 'max:10'],
    ]);
});

it('will take care of mapping', function () {
    DataValidationAsserter::for(new class () extends Data {
        #[MapInputName('some_property')]
        public string $property;
    })
        ->assertOk(['some_property' => 'foo'])
        ->assertErrors(['property' => 'foo'])
        ->assertRules([
            'some_property' => ['required', 'string'],
        ]);

    DataValidationAsserter::for(new class () extends Data {
        #[MapName('some_property')]
        public string $property;
    })
        ->assertOk(['some_property' => 'foo'])
        ->assertErrors(['property' => 'foo'])
        ->assertRules([
            'some_property' => ['required', 'string'],
        ]);


    DataValidationAsserter::for(new class () extends Data {
        #[MapName('some_property')]
        public SimpleData $property;
    })
        ->assertOk(['some_property' => ['string' => 'hi']])
        ->assertErrors(['property' => ['string' => 'hi']])
        ->assertRules([
            'some_property' => ['required', 'array'],
            'some_property.string' => ['required', 'string'],
        ]);

    DataValidationAsserter::for(new class () extends Data {
        /** @var DataCollection<\Spatie\LaravelData\Tests\Fakes\SimpleData> */
        #[MapName('some_property')]
        public DataCollection $property;
    })
        ->assertOk(['some_property' => [['string' => 'hi']]])
        ->assertErrors(['property' => [['string' => 'hi']]])
        ->assertRules([
            'some_property' => ['present', 'array'],
            'some_property.0.string' => ['required', 'string'],
        ], payload: ['some_property' => [[]]]);

    DataValidationAsserter::for(new class () extends Data {
        #[MapName('some_property')]
        public DataWithMapper $property;
    })
        ->assertOk([
            'some_property' => [
                'cased_property' => 'Hi',
                'data_cased_property' => ['string' => 'Hi'],
                'data_collection_cased_property' => [
                    ['string' => 'Hi'],
                ],
            ],
        ])
        ->assertErrors([
            'property' => [
                'cased_property' => 'Hi',
                'data_cased_property' => ['string' => 'Hi'],
                'data_collection_cased_property' => [
                    ['string' => 'Hi'],
                ],
            ],
        ])
        ->assertErrors([
            'some_property' => [
                'casedProperty' => 'Hi',
                'dataCasedProperty' => ['string' => 'Hi'],
                'dataCollectionCasedProperty' => [
                    ['string' => 'Hi'],
                ],
            ],
        ])
        ->assertRules([
            'some_property' => ['required', 'array'],
            'some_property.cased_property' => ['required', 'string'],
            'some_property.data_cased_property' => ['required', 'array'],
            'some_property.data_cased_property.string' => ['required', 'string'],
            'some_property.data_collection_cased_property' => ['present', 'array'],
            'some_property.data_collection_cased_property.0.string' => ['required', 'string'],
        ], payload: [
            'some_property' => [
                'data_collection_cased_property' => [[]],
            ],
        ]);
});

it('will not use original property names for mapped properties during validated creation', function () {
    $dataClass = new class () extends Data {
        #[Between(1, 200)]
        #[MapInputName('page.size')]
        public int $size = 10;
    };

    expect($dataClass::validateAndCreate(['size' => 300])->size)->toBe(10);
    expect($dataClass::from(Request::create('/', 'POST', ['size' => 300]))->size)->toBe(10);
    expect($dataClass::validateAndCreate(['page' => ['size' => 100]])->size)->toBe(100);
    expect($dataClass::validateAndCreate(['page' => collect(['size' => 100])])->size)->toBe(100);
    expect(fn () => $dataClass::validateAndCreate(['page' => ['size' => 300]]))
        ->toThrow(ValidationException::class);
});

it('will not use original property names for mapped properties in nested data during validated creation', function () {
    class TestValidationDataWithOptionalMappedProperty extends Data
    {
        #[MapInputName('mapped'), In(['valid'])]
        public ?string $string = null;
    }

    $dataClass = new class () extends Data {
        public ?TestValidationDataWithOptionalMappedProperty $nested = null;

        /** @var array<\Spatie\LaravelData\Tests\TestValidationDataWithOptionalMappedProperty> */
        public array $collection = [];
    };

    $data = $dataClass::validateAndCreate([
        'nested' => ['string' => 'invalid'],
        'collection' => [['string' => 'invalid'], ['mapped' => 'valid']],
    ]);

    expect($data->nested->string)->toBeNull();
    expect($data->collection[0]->string)->toBeNull();
    expect($data->collection[1]->string)->toBe('valid');
});

it('will not use a literal key equal to a dotted mapped input name during validated creation', function () {
    $dataClass = new class () extends Data {
        #[MapInputName('meta.flag'), In(['on', 'off'])]
        public ?string $flag = null;
    };

    expect($dataClass::validateAndCreate(['meta.flag' => 'evil'])->flag)->toBeNull();
});

it('will keep property names used as mapped input names by other properties during validated creation', function () {
    $dataClass = new class () extends Data {
        #[MapInputName('p')]
        public ?array $page = null;

        #[Between(1, 200)]
        #[MapInputName('page.size')]
        public int $size = 10;

        #[MapInputName('display_name')]
        public ?string $name = null;

        #[MapInputName('name')]
        public ?string $username = null;
    };

    $data = $dataClass::validateAndCreate(['page' => ['size' => 100], 'name' => 'Ruben']);

    expect($data->page)->toBeNull();
    expect($data->size)->toBe(100);
    expect($data->name)->toBeNull();
    expect($data->username)->toBe('Ruben');
    expect(fn () => $dataClass::validateAndCreate(['page' => ['size' => 300]]))
        ->toThrow(ValidationException::class);
});

it('can disable validation', function () {
    $dataClass = new class () extends Data {
        #[WithoutValidation]
        public string $property;

        /** @var DataCollection<\Spatie\LaravelData\Tests\Fakes\SimpleData> */
        #[WithoutValidation]
        public DataCollection $collection;

        #[WithoutValidation]
        public SimpleData $data;
    };

    DataValidationAsserter::for($dataClass)
        ->assertOk([])
        ->assertRules([]);
});

it('can write custom rules based upon payloads', function () {
    $dataClass = new class () extends Data {
        public bool $strict;

        public string $property;

        #[MapInputName(SnakeCaseMapper::class)]
        public string $mappedProperty;

        public static function rules(ValidationContext $context): array
        {
            if ($context->payload['strict'] === true) {
                return [
                    'property' => ['in:strict'],
                    'mapped_property' => ['in:strict'],
                ];
            }

            return [];
        }
    };

    DataValidationAsserter::for($dataClass)
        ->assertRules(
            rules: [
                'strict' => ['required', 'boolean'],
                'property' => ['in:strict'],
                'mapped_property' => ['in:strict'],
            ],
            payload: [
                'strict' => true,
            ]
        )
        ->assertRules(
            rules: [
                'strict' => ['required', 'boolean'],
                'property' => ['required', 'string'],
                'mapped_property' => ['required', 'string'],
            ],
            payload: [
                'strict' => false,
            ]
        );
});


it('can write custom rules based upon injected dependencies', function () {
    $dataClass = new class () extends Data {
        public string $environment;

        public static function rules(Application $app): array
        {
            return [
                'environment' => [new Required(), new StringType(), In::create($app->environment())],
            ];
        }
    };

    DataValidationAsserter::for($dataClass)->assertRules([
        'environment' => ['required', 'string', 'in:"testing"'],
    ]);
});

it('can validate nested data', function () {
    $dataClass = new class () extends Data {
        public SimpleData $nested;
    };

    DataValidationAsserter::for($dataClass)
        ->assertOk(['nested' => ['string' => 'Hello World']])
        ->assertErrors(['nested' => []])
        ->assertErrors(['nested' => null])
        ->assertRules([
            'nested' => ['required', 'array'],
            'nested.string' => ['required', 'string'],
        ]);
});

it('can validate nested nullable data', function () {
    $dataClass = new class () extends Data {
        public ?SimpleData $nested;
    };

    DataValidationAsserter::for($dataClass)
        ->assertOk(['nested' => ['string' => 'Hello World']])
        ->assertOk(['nested' => null])
        ->assertErrors(['nested' => ['string' => null]])
        ->assertErrors(['nested' => []])
        ->assertRules(['nested' => ['nullable', 'array']], payload: [])
        ->assertRules([
            'nested' => ['nullable', 'array'],
            'nested.string' => ['required', 'string'],
        ], payload: ['nested' => []]);
});

it('can validate nested optional data', function () {
    $dataClass = new class () extends Data {
        public SimpleData|Optional $nested;
    };

    DataValidationAsserter::for($dataClass)
        ->assertOk(['nested' => ['string' => 'Hello World']])
        ->assertErrors(['nested' => null])
        ->assertErrors(['nested' => ['string' => null]])
        ->assertErrors(['nested' => []])
        ->assertRules([
            'nested' => ['sometimes', 'array'],
        ], payload: [])
        ->assertRules([
            'nested' => ['sometimes', 'array'],
            'nested.string' => ['required', 'string'],
        ], ['nested' => null]);
});

it('can add additional rules to nested data', function () {
    $dataClass = new class () extends Data {
        #[Bail]
        public SimpleData $nested;
    };

    DataValidationAsserter::for($dataClass)
        ->assertRules([
            'nested' => ['required', 'array', 'bail'],
            'nested.string' => ['required', 'string'],
        ]);
});

it('will use name mapping with nested objects', function () {
    $dataClass = new class () extends Data {
        #[MapInputName('some_nested')]
        public SimpleData $nested;
    };

    DataValidationAsserter::for($dataClass)
        ->assertOk(['some_nested' => ['string' => 'Hello World']])
        ->assertRules([
            'some_nested' => ['required', 'array'],
            'some_nested.string' => ['required', 'string'],
        ]);
});

it('can use nested payloads in nested data', function () {
    $dataClass = new class () extends Data {
        public DummyDataWithContextOverwrittenValidationRules $some_nested;
    };

    DataValidationAsserter::for($dataClass)
        ->assertRules(
            rules: [
                'some_nested' => ['required', 'array'],
                'some_nested.validate_as_email' => ['boolean', 'required'],
                'some_nested.string' => ['required', 'string', 'email'],
            ],
            payload: [
                'some_nested' => [
                    'validate_as_email' => true,
                ],
            ]
        )
        ->assertRules(
            rules: [
                'some_nested' => ['required', 'array'],
                'some_nested.validate_as_email' => ['boolean', 'required'],
                'some_nested.string' => ['required', 'string'],
            ],
            payload: [
                'some_nested' => [
                    'validate_as_email' => false,
                ],
            ]
        );
});

test('can use a reference to another field in data', function () {
    DataValidationAsserter::for(DataWithReferenceFieldValidationAttribute::class)
        ->assertOk([
            'check_string' => '0',
        ])
        ->assertOk([
            'check_string' => false,
        ])
        ->assertErrors([
            'check_string' => '1',
        ])
        ->assertErrors([
            'check_string' => true,
        ])
        ->assertRules(
            rules: [
                'check_string' => ['required', 'boolean'],
                'string' => ['string', 'required_if:check_string,true'],
            ],
            payload: [
                'check_string' => '1',
            ]
        );
});

test('can use a reference to another field in nested data', function () {
    $dataClass = new class () extends Data {
        public DataWithReferenceFieldValidationAttribute $nested;
    };

    DataValidationAsserter::for($dataClass)
        ->assertOk([
            'nested' => ['check_string' => '0'],
        ])
        ->assertErrors([
            'nested' => ['check_string' => '1'],
        ])
        ->assertRules(
            rules: [
                'nested' => ['required', 'array'],
                'nested.check_string' => ['required', 'boolean'],
                'nested.string' => ['string', 'required_if:nested.check_string,true'],
            ],
            payload: [
                'nested' => ['check_string' => '1'],
            ]
        );
});

test('can use a reference to another field in a collection', function () {
    $dataClass = new class () extends Data {
        /** @var DataCollection<\Spatie\LaravelData\Tests\Fakes\DataWithReferenceFieldValidationAttribute> */
        public DataCollection $collection;
    };

    DataValidationAsserter::for($dataClass)
        ->assertOk([
            'collection' => [
                ['check_string' => '0'],
            ],
        ])
        ->assertErrors([
            'collection' => [
                ['check_string' => '1'],
            ],
        ])
        ->assertRules(
            rules: [
                'collection' => ['present', 'array'],
                'collection.0.check_string' => ['required', 'boolean'],
                'collection.0.string' => ['string', 'required_if:collection.0.check_string,true'],
            ],
            payload: [
                'collection' => [['check_string' => '1']],
            ]
        );
});

test('can use a reference to another field in a collection with nested data', function () {
    class TestValidationDataWithCollectionNestedDataWithFieldReference extends Data
    {
        public DataWithReferenceFieldValidationAttribute $nested;
    }

    $dataClass = new class () extends Data {
        /** @var DataCollection<\Spatie\LaravelData\Tests\TestValidationDataWithCollectionNestedDataWithFieldReference> */
        public DataCollection $collection;
    };

    DataValidationAsserter::for($dataClass)
        ->assertOk([
            'collection' => [
                ['nested' => ['check_string' => '0']],
            ],
        ])
        ->assertErrors([
            'collection' => [
                ['nested' => ['check_string' => '1']],
            ],
        ])
        ->assertRules(
            rules: [
                'collection' => ['present', 'array'],
                'collection.0.nested' => ['required', 'array'],
                'collection.0.nested.check_string' => ['required', 'boolean'],
                'collection.0.nested.string' => ['string', 'required_if:collection.0.nested.check_string,true'],
            ],
            payload: [
                'collection' => [
                    ['nested' => ['check_string' => '1']],
                ],
            ]
        );
});

it('can reference to the root validated object in nested data', function () {
    class TestDataWithRootReferenceFieldValidationAttribute extends Data
    {
        #[RequiredIf(new FieldReference('check_string', true), true)]
        public string $string;
    }

    $dataClass = new class () extends Data {
        public bool $check_string;

        public TestDataWithRootReferenceFieldValidationAttribute $nested;
    };

    DataValidationAsserter::for($dataClass)
        ->assertOk([
            'check_string' => '0',
            'nested' => ['something'],
        ])
        ->assertErrors([
            'check_string' => '1',
            'nested' => ['something'],
        ])
        ->assertRules(
            rules: [
                'check_string' => ['required', 'boolean'],
                'nested' => ['required', 'array'],
                'nested.string' => ['string', 'required_if:check_string,true'],
            ],
            payload: [
                'nested' => ['check_string' => '1'],
            ]
        );
});

it('will validate a collection', function () {
    $dataClass = new class () extends Data {
        /** @var DataCollection<\Spatie\LaravelData\Tests\Fakes\SimpleData> */
        public DataCollection $collection;
    };

    DataValidationAsserter::for($dataClass)
        ->assertOk([
            'collection' => [
                ['string' => 'Never Gonna'],
                ['string' => 'Give You Up'],
            ],
        ])
        ->assertOk(['collection' => []])
        ->assertErrors(['collection' => null])
        ->assertErrors([])
        ->assertErrors(['collection' => ['strings', 'here', 'instead', 'of', 'arrays']])
        ->assertErrors([
            'collection' => [
                ['other_string' => 'Hello World'],
            ],
        ])
        ->assertRules([
            'collection' => ['present', 'array'],
        ])
        ->assertRules([
            'collection' => ['present', 'array'],
            'collection.0.string' => ['required', 'string'],
        ], [
            'collection' => [[]],
        ]);
});

it('will validate collection with explicit require', function () {
    $dataClass = new class () extends Data {
        #[Required]
        /** @var DataCollection<\Spatie\LaravelData\Tests\Fakes\SimpleData> */
        public DataCollection $collection;
    };

    DataValidationAsserter::for($dataClass)
        ->assertOk([
            'collection' => [
                ['string' => 'Never Gonna'],
                ['string' => 'Give You Up'],
            ],
        ])
        ->assertErrors(['collection' => []])
        ->assertErrors(['collection' => null])
        ->assertErrors([])
        ->assertErrors([
            'collection' => [
                ['other_string' => 'Hello World'],
            ],
        ])
        ->assertRules([
            'collection' => ['present', 'array', 'required'],
        ])
        ->assertRules([
            'collection' => ['present', 'array', 'required'],
            'collection.0.string' => ['required', 'string'],
        ], [
            'collection' => [[]],
        ]);
});


it('will validate a collection with extra attributes', function () {
    $dataClass = new class () extends Data {
        /** @var DataCollection<\Spatie\LaravelData\Tests\Fakes\SimpleDataWithExplicitValidationRuleAttributeData> */
        #[Min(2)]
        public DataCollection $collection;
    };

    DataValidationAsserter::for($dataClass)
        ->assertOk([
            'collection' => [
                ['email' => 'ruben@spatie.be'],
                ['email' => 'freek@spatie.be'],
            ],
        ])
        ->assertErrors([
            'collection' => [
                ['email' => 'not-an'],
                ['email' => 'email-address'],
            ],
        ])
        ->assertErrors(['collection' => []])
        ->assertRules([
            'collection' => ['present', 'array', 'min:2'],
        ])
        ->assertRules([
            'collection' => ['present', 'array', 'min:2'],
            'collection.0.email' => ['required', 'string', 'email:rfc'],
        ], [
            'collection' => [[]],
        ]);
});

it('will validate a nullable collection', function () {
    $dataClass = new class () extends Data {
        /** @var DataCollection<\Spatie\LaravelData\Tests\Fakes\SimpleData>|null */
        public ?DataCollection $collection;
    };

    DataValidationAsserter::for($dataClass)
        ->assertOk([
            'collection' => [
                ['string' => 'Never Gonna'],
                ['string' => 'Give You Up'],
            ],
        ])
        ->assertOk(['collection' => []])
        ->assertOk(['collection' => null])
        ->assertOk([])
        ->assertErrors([
            'collection' => [
                ['other_string' => 'Hello World'],
            ],
        ])
        ->assertRules(['collection' => ['nullable', 'array']], payload: [])
        ->assertRules(['collection' => ['nullable', 'array']], payload: ['collection' => null])
        ->assertRules([
            'collection' => ['nullable', 'present', 'array'],
            'collection.0.string' => ['required', 'string'],
        ], payload: [
            'collection' => [[]],
        ]);
});

it('will validate an optional collection', function () {
    $dataClass = new class () extends Data {
        /** @var Optional|DataCollection<\Spatie\LaravelData\Tests\Fakes\SimpleData> */
        public Optional|DataCollection $collection;
    };

    DataValidationAsserter::for($dataClass)
        ->assertOk([
            'collection' => [
                ['string' => 'Never Gonna'],
                ['string' => 'Give You Up'],
            ],
        ])
        ->assertOk(['collection' => []])
        ->assertOk([])
        ->assertErrors(['collection' => null])
        ->assertErrors([
            'collection' => [
                ['other_string' => 'Hello World'],
            ],
        ])
        ->assertRules([
            'collection' => ['sometimes', 'present', 'array'],
        ], payload: ['collection' => null])
        ->assertRules([
            'collection' => ['sometimes', 'present', 'array'],
            'collection.0.string' => ['required', 'string'],
        ], payload: [
            'collection' => [[]],
        ]);
});

it('can overwrite collection class rules', function () {
    $dataClass = new class () extends Data {
        /** @var DataCollection<\Spatie\LaravelData\Tests\Fakes\SimpleData> */
        public DataCollection $collection;

        public static function rules(): array
        {
            return [
                'collection' => ['array', 'min:1', 'max:2'],
                // TODO: should we allow this, how to handle this?
//                'collection.*.string' => ['required', 'string', 'min:100'],
            ];
        }
    };

    DataValidationAsserter::for($dataClass)
        ->assertOk([
            'collection' => [
                ['string' => 'Never Gonna'],
                ['string' => 'Give You Up'],
            ],
        ])
        ->assertOk([
            'collection' => [
                ['string' => 'Never Gonna'],
            ],
        ])
        ->assertErrors([
            'collection' => [
                ['string' => 'Never Gonna'],
                ['string' => 'Give You Up'],
                ['string' => 'Never Gonna'],
            ],
        ])
        ->assertErrors(['collection' => []])
        ->assertRules([
            'collection' => ['array', 'min:1', 'max:2'],
        ], payload: [])
        ->assertRules([
            'collection' => ['array', 'min:1', 'max:2'],
            'collection.0.string' => ['required', 'string'],
        ], payload: [
            'collection' => [[]],
        ]);
});

it('can overwrite collection item rules with wildcard rules', function () {
    // https://github.com/spatie/laravel-data/issues/1121
    $dataClass = new class () extends Data {
        /** @var array<\Spatie\LaravelData\Tests\Fakes\SimpleData> */
        public array $years;

        public static function rules(): array
        {
            return [
                'years' => ['required', 'array'],
                'years.*' => ['date_format:Y', 'required'],
            ];
        }
    };

    DataValidationAsserter::for($dataClass)
        ->assertOk(['years' => ['2025']])
        ->assertOk(['years' => ['a*b' => '2025']])
        ->assertErrors(['years' => ['not-a-year']], [
            'years.0' => ['The years.0 field must match the format Y.'],
        ])
        ->assertRules([
            'years' => ['required', 'array'],
        ], payload: [])
        ->assertRules([
            'years' => ['required', 'array'],
            'years.0' => ['date_format:Y', 'required'],
        ], payload: [
            'years' => ['2025'],
        ]);
});

it('merges wildcard rules of the parent with the rules of data collection items', function () {
    $dataClass = new #[MergeValidationRules] class () extends Data {
        /** @var array<\Spatie\LaravelData\Tests\Fakes\SimpleData> */
        public array $collection;

        public static function rules(): array
        {
            return [
                'collection.*' => ['array', 'min:2'],
            ];
        }
    };

    DataValidationAsserter::for($dataClass)
        ->assertErrors([
            'collection' => [
                ['string' => null],
            ],
        ], [
            'collection.0.string' => ['The collection.0.string field is required.'],
            'collection.0' => ['The collection.0 field must have at least 2 items.'],
        ])
        ->assertRules([
            'collection' => ['present', 'array'],
            'collection.0.string' => ['required', 'string'],
            'collection.0' => ['array', 'min:2'],
        ], [
            'collection' => [
                ['string' => null],
            ],
        ]);
});

it('replaces the rules of data collection items with wildcard rules of a higher class', function () {
    class TestValidationWildcardOverrideNestedData extends Data
    {
        /** @var array<\Spatie\LaravelData\Tests\Fakes\SimpleData> */
        public array $items;
    }

    $nestedDataClass = new class () extends Data {
        public TestValidationWildcardOverrideNestedData $nested;

        public static function rules(): array
        {
            return [
                'nested.items.*' => ['string'],
            ];
        }
    };

    DataValidationAsserter::for($nestedDataClass)
        ->assertOk(['nested' => ['items' => ['a', 'b']]])
        ->assertErrors(['nested' => ['items' => ['a', 1]]], [
            'nested.items.1' => ['The nested.items.1 field must be a string.'],
        ])
        ->assertRules([
            'nested' => ['required', 'array'],
            'nested.items' => ['present', 'array'],
            'nested.items.0' => ['string'],
            'nested.items.1' => ['string'],
        ], [
            'nested' => ['items' => ['a', 'b']],
        ]);

    $collectionDataClass = new class () extends Data {
        /** @var array<\Spatie\LaravelData\Tests\TestValidationWildcardOverrideNestedData> */
        public array $collection;

        public static function rules(): array
        {
            return [
                'collection.*.items.*' => ['string'],
            ];
        }
    };

    DataValidationAsserter::for($collectionDataClass)
        ->assertOk(['collection' => [['items' => ['a', 'b']], ['items' => ['c']]]])
        ->assertErrors(['collection' => [['items' => ['a', 'b']], ['items' => [1]]]], [
            'collection.1.items.0' => ['The collection.1.items.0 field must be a string.'],
        ])
        ->assertRules([
            'collection' => ['present', 'array'],
            'collection.0.items' => ['present', 'array'],
            'collection.1.items' => ['present', 'array'],
            'collection.0.items.0' => ['string'],
            'collection.0.items.1' => ['string'],
            'collection.1.items.0' => ['string'],
        ], [
            'collection' => [['items' => ['a', 'b']], ['items' => ['c']]],
        ]);
});

it('rejects collection items with a key that cannot be written as a rule', function (string $key) {
    $dataClass = new class () extends Data {
        /** @var array<\Spatie\LaravelData\Tests\Fakes\SimpleData> */
        public array $collection;
    };

    $errors = ["collection.{$key}" => ["The collection.{$key} key must not contain an asterisk or end with a backslash."]];

    DataValidationAsserter::for($dataClass)
        ->assertOk(['collection' => ['a\\b' => ['string' => 'Hello World']]])
        ->assertErrors(['collection' => [$key => ['string' => 'Hello World'], 'other' => ['string' => 'Hello World']]], $errors)
        ->assertErrors(['collection' => [$key => '']], $errors);

    $rules = $dataClass::getValidationRules([
        'collection' => [$key => ['string' => 'Hello World'], 'other' => ['string' => 'Hello World']],
    ]);

    expect($rules)->toEqual([
        'collection' => ['present', 'array'],
        'collection.*' => [new EnsureSupportedCollectionKey()],
        'collection.other.string' => ['required', 'string'],
    ]);
})->with(['a*b', '*', 'a\\']);

it('keeps rejecting unsupported collection keys when the rules of the collection are overwritten', function () {
    $dataClass = new class () extends Data {
        /** @var array<\Spatie\LaravelData\Tests\Fakes\SimpleData> */
        public array $collection;

        public static function rules(): array
        {
            return [
                'collection' => ['array', 'min:1'],
            ];
        }
    };

    DataValidationAsserter::for($dataClass)
        ->assertOk(['collection' => ['a' => ['string' => 'Hello World']]])
        ->assertErrors(['collection' => ['a*b' => ['string' => 123]]], [
            'collection.a*b' => ['The collection.a*b key must not contain an asterisk or end with a backslash.'],
        ]);

    expect($dataClass::getValidationRules(['collection' => ['a*b' => ['string' => 123]]]))->toEqual([
        'collection' => ['array', 'min:1'],
        'collection.*' => [new EnsureSupportedCollectionKey()],
    ]);
});

/**
 * Complex Examples
 */

it('can nest data in collections', function () {
    class CollectionClassA extends Data
    {
        public SimpleData $nested;
    }

    $dataClass = new class () extends Data {
        /** @var DataCollection<\Spatie\LaravelData\Tests\CollectionClassA> */
        public DataCollection $collection;
    };

    DataValidationAsserter::for($dataClass)
        ->assertOk(['collection' => [['nested' => ['string' => 'Hello World']]]])
        ->assertErrors(['collection' => [['nested' => null]]])
        ->assertErrors(['collection' => [['nested' => []]]])
        ->assertRules([
            'collection' => ['present', 'array'],
        ])
        ->assertRules([
            'collection' => ['present', 'array'],
            'collection.0.nested' => ['required', 'array'],
            'collection.0.nested.string' => ['required', 'string'],
        ], [
            'collection' => [[]],
        ]);
});

it('can nest nullable data in collections', function () {
    class CollectionClassTable extends Data
    {
        public ?SimpleData $nested;
    }

    $dataClass = new class () extends Data {
        /** @var DataCollection<\Spatie\LaravelData\Tests\CollectionClassTable> */
        public DataCollection $collection;
    };

    DataValidationAsserter::for($dataClass)
        ->assertOk(['collection' => [['nested' => ['string' => 'Hello World']]]])
        ->assertRules([
            'collection' => ['present', 'array'],
        ])
        ->assertRules([
            'collection' => ['present', 'array'],
            'collection.0.nested' => ['nullable', 'array'],
        ], [
            'collection' => [[]],
        ])
        ->assertRules([
            'collection' => ['present', 'array'],
            'collection.0.nested' => ['nullable', 'array'],
        ], [
            'collection' => [['nested' => null]],
        ])
        ->assertRules([
            'collection' => ['present', 'array'],
            'collection.0.nested' => ['nullable', 'array'],
            'collection.0.nested.string' => ['required', 'string'],
        ], [
            'collection' => [['nested' => []]],
        ]);
});


it('can nest optional data in collections', function () {
    class CollectionClassC extends Data
    {
        public Optional|SimpleData $nested;
    }

    $dataClass = new class () extends Data {
        /** @var DataCollection<\Spatie\LaravelData\Tests\CollectionClassC> */
        public DataCollection $collection;
    };

    DataValidationAsserter::for($dataClass)
        ->assertOk(['collection' => [['nested' => ['string' => 'Hello World']]]])
        ->assertErrors(['collection' => [['nested' => null]]])
        ->assertErrors(['collection' => [['nested' => []]]])
        ->assertRules([
            'collection' => ['present', 'array'],
        ])
        ->assertRules([
            'collection' => ['present', 'array'],
            'collection.0.nested' => ['sometimes', 'array'],
        ], [
            'collection' => [[]],
        ])
        ->assertRules([
            'collection' => ['present', 'array'],
            'collection.0.nested' => ['sometimes', 'array'],
            'collection.0.nested.string' => ['required', 'string'],
        ], [
            'collection' => [['nested' => null]],
        ])
        ->assertRules([
            'collection' => ['present', 'array'],
            'collection.0.nested' => ['sometimes', 'array'],
            'collection.0.nested.string' => ['required', 'string'],
        ], [
            'collection' => [['nested' => []]],
        ]);
});

it('can nest data in collections using relative rule generation', function () {
    $dataClass = new class () extends Data {
        /** @var DataCollection<\Spatie\LaravelData\Tests\Fakes\DummyDataWithContextOverwrittenValidationRules> */
        public DataCollection $collection;
    };

    DataValidationAsserter::for($dataClass)
        ->assertOk([
            'collection' => [
                ['string' => 'Hello World', 'validate_as_email' => false],
                ['string' => 'hello@world.test', 'validate_as_email' => true],
            ],
        ])
        ->assertErrors([
            'collection' => [
                ['string' => 'Invalid Email', 'validate_as_email' => true],
                ['string' => 'Hello World', 'validate_as_email' => false],
                ['string' => 'Invalid Email', 'validate_as_email' => true],
            ],
        ], [
            'collection.0.string' => [__('validation.email', ['attribute' => 'collection.0.string'])],
            'collection.2.string' => [__('validation.email', ['attribute' => 'collection.2.string'])],
        ])
        ->assertRules(
            [
                'collection' => ['present', 'array'],
                'collection.0.string' => ['required', 'string'],
                'collection.0.validate_as_email' => ['boolean', 'required'],
                'collection.1.string' => ['required', 'string', 'email'],
                'collection.1.validate_as_email' => ['boolean', 'required'],
            ],
            [
                'collection' => [
                    ['string' => 'Hello World', 'validate_as_email' => false],
                    ['string' => 'hello@world.test', 'validate_as_email' => true],
                ],
            ]
        );
});

it('supports required without validation for optional collections', function () {
    $dataClass = new class () extends Data {
        #[RequiredWithout('someOtherData')]
        /** @var DataCollection<\Spatie\LaravelData\Tests\Fakes\SimpleData>|Optional */
        public DataCollection|Optional $someData;

        #[RequiredWithout('someData')]
        /** @var DataCollection<\Spatie\LaravelData\Tests\Fakes\SimpleData>|Optional */
        public DataCollection|Optional $someOtherData;
    };

    DataValidationAsserter::for($dataClass)
        ->assertRules(
            [
                'someData' => [
                    'array',
                    'required_without:someOtherData',
                ],
                'someOtherData' => [
                    'array',
                    'required_without:someData',
                ],
            ],
        )
        ->assertOk([
            'someData' => [["string" => "Hello World"]],
        ])
        ->assertOk([
            'someOtherData' => [["string" => "Hello World"]],
        ])
        ->assertOk([
            'someData' => [["string" => "Hello World"]],
            'someOtherData' => [["string" => "Hello World"]],
        ])
        ->assertErrors([]);
});

it('supports required without validation for nullable collections', function () {
    $dataClass = new class () extends Data {
        #[RequiredWithout('someOtherData')]
        /** @var DataCollection<\Spatie\LaravelData\Tests\Fakes\SimpleData>|null */
        public ?DataCollection $someData;

        #[RequiredWithout('someData')]
        /** @var DataCollection<\Spatie\LaravelData\Tests\Fakes\SimpleData>|null */
        public ?DataCollection $someOtherData;
    };

    DataValidationAsserter::for($dataClass)
        ->assertRules(
            [
                'someData' => [
                    'nullable',
                    'array',
                    'required_without:someOtherData',
                ],
                'someOtherData' => [
                    'nullable',
                    'array',
                    'required_without:someData',
                ],
            ],
            []
        );
});

it('can nest data in classes inside collections using relative rule generation', function () {
    class CollectionClassK extends Data
    {
        public DummyDataWithContextOverwrittenValidationRules $nested;
    }

    $dataClass = new class () extends Data {
        /** @var DataCollection<\Spatie\LaravelData\Tests\CollectionClassK> */
        public DataCollection $collection;
    };

    DataValidationAsserter::for($dataClass)
        ->assertRules([
            'collection' => ['present', 'array'],
            'collection.0.nested' => ['required', 'array'],
            'collection.0.nested.string' => ['required', 'string'],
            'collection.0.nested.validate_as_email' => ['boolean', 'required'],
            'collection.1.nested' => ['required', 'array'],
            'collection.1.nested.string' => ['required', 'string', 'email'],
            'collection.1.nested.validate_as_email' => ['boolean', 'required'],
        ], [
            'collection' => [
                ['nested' => ['string' => 'Hello World', 'validate_as_email' => false]],
                ['nested' => ['string' => 'hello@world.test', 'validate_as_email' => true]],
            ],
        ])
        ->assertOk([
            'collection' => [
                ['nested' => ['string' => 'Hello World', 'validate_as_email' => false]],
                ['nested' => ['string' => 'hello@world.test', 'validate_as_email' => true]],
            ],
        ])
        ->assertErrors([
            'collection' => [
                ['nested' => ['string' => 'Invalid Email', 'validate_as_email' => true]],
                ['nested' => ['string' => 'Hello World', 'validate_as_email' => false]],
                ['nested' => ['string' => 'Invalid Email', 'validate_as_email' => true]],
            ],
        ], [
            'collection.0.nested.string' => [__('validation.email', ['attribute' => 'collection.0.nested.string'])],
            'collection.2.nested.string' => [__('validation.email', ['attribute' => 'collection.2.nested.string'])],
        ]);
});

it('can nest data in deep collections using relative rule generation', function () {
    class ValidationTestDeepNestedDataWithContextOverwrittenRules extends Data
    {
        public string $deep_string;

        #[Required]
        public bool $deep_validate_as_email;

        public static function rules(ValidationContext $context): array
        {
            return $context->payload['deep_validate_as_email'] ?? false
                ? ['deep_string' => ['required', 'string', 'email']]
                : [];
        }
    }

    class ValidationTestNestedDataWithContextOverwrittenRules extends Data
    {
        public string $string;

        #[Required]
        public bool $validate_as_email;

        /** @var DataCollection<\Spatie\LaravelData\Tests\ValidationTestDeepNestedDataWithContextOverwrittenRules> */
        #[Required]
        public DataCollection $items;

        public static function rules(ValidationContext $context): array
        {
            return $context->payload['validate_as_email'] ?? false
                ? ['string' => ['required', 'string', 'email']]
                : [];
        }
    }

    $dataClass = new class () extends Data {
        /** @var DataCollection<\Spatie\LaravelData\Tests\ValidationTestNestedDataWithContextOverwrittenRules> */
        public DataCollection $collection;
    };

    DataValidationAsserter::for($dataClass)
        ->assertRules([
            'collection' => ['present', 'array',],
            'collection.0.validate_as_email' => ['boolean', 'required'],
            'collection.0.string' => ['required', 'string'],
            'collection.0.items' => ['present', 'array', 'required'],
            'collection.0.items.0.deep_validate_as_email' => ['boolean', 'required'],
            'collection.0.items.0.deep_string' => ['required', 'string'],
            'collection.0.items.1.deep_validate_as_email' => ['boolean', 'required'],
            'collection.0.items.1.deep_string' => ['required', 'string', 'email'],
        ], [
            'collection' => [
                [
                    'string' => 'Hello World',
                    'validate_as_email' => false,
                    'items' => [
                        ['deep_string' => 'Hello World', 'deep_validate_as_email' => false],
                        ['deep_string' => 'hello@world.test', 'deep_validate_as_email' => true],
                    ],
                ],
            ],
        ])
        ->assertOk([
            'collection' => [
                [
                    'string' => 'Hello World',
                    'validate_as_email' => false,
                    'items' => [
                        ['deep_string' => 'Hello World', 'deep_validate_as_email' => false],
                        ['deep_string' => 'hello@world.test', 'deep_validate_as_email' => true],
                    ],
                ],
            ],
        ])
        ->assertErrors([
            'collection' => [
                [
                    'string' => 'Hello World',
                    'validate_as_email' => false,
                    'items' => [
                        ['deep_string' => 'Invalid Email', 'deep_validate_as_email' => true],
                        ['deep_string' => 'Hello World', 'deep_validate_as_email' => false],
                        ['deep_string' => 'hello@world.test', 'deep_validate_as_email' => true],
                    ],
                ],
                [
                    'string' => 'Invalid Email',
                    'validate_as_email' => true,
                    'items' => [
                        ['deep_string' => 'Invalid Email', 'deep_validate_as_email' => true],
                        ['deep_string' => 'Hello World', 'deep_validate_as_email' => false],
                        ['deep_string' => 'hello@world.test', 'deep_validate_as_email' => true],
                    ],
                ],
            ],
        ], [
            'collection.0.items.0.deep_string' => [__('validation.email', ['attribute' => 'collection.0.items.0.deep string'])],
            'collection.1.string' => [__('validation.email', ['attribute' => 'collection.1.string'])],
            'collection.1.items.0.deep_string' => [__('validation.email', ['attribute' => 'collection.1.items.0.deep string'])],
        ]);
});

it('can nest data using relative rule generation', function () {
    $dataClass = new class () extends Data {
        public DummyDataWithContextOverwrittenValidationRules $nested;
    };

    $payload = [
        'nested' => [
            'string' => 'Hello World',
            'validate_as_email' => true,
        ],
    ];

    DataValidationAsserter::for($dataClass)
        ->assertRules([
            'nested' => ['required', 'array'],
            'nested.string' => ['required', 'string', 'email'],
            'nested.validate_as_email' => ['boolean', 'required'],
        ], $payload)
        ->assertErrors($payload);
});

it('correctly_injects_context_in_the_rules_method', function () {
    class NestedClassJ extends Data
    {
        public string $property;

        public static function rules(ValidationContext $context): array
        {
            $correct = $context->payload['property'] === 'J'
                && $context->fullPayload['property'] === 'Root'
                && $context->path->equals('nested.data');

            if (! $correct) {
                throw new Exception('Should not end up here');
            }

            return [];
        }
    }

    class NestedClassK extends Data
    {
        public string $property;

        public static function rules(ValidationContext $context): array
        {
            $correct = $context->payload['property'] === 'K'
                && $context->fullPayload['property'] === 'Root'
                && $context->path->equals('nested.collection.0.nested');

            if (! $correct) {
                throw new Exception('Should not end up here');
            }

            return [];
        }
    }


    class NestedClassL extends Data
    {
        public string $property;

        public static function rules(ValidationContext $context): array
        {
            $correct = $context->payload['property'] === 'L'
                && $context->fullPayload['property'] === 'Root'
                && $context->path->equals('nested.collection.0.collection.0');

            if (! $correct) {
                throw new Exception('Should not end up here');
            }

            return [];
        }
    }

    class NestedClassM extends Data
    {
        public string $property;

        public NestedClassK $nested;

        /** @var DataCollection<\Spatie\LaravelData\Tests\NestedClassL> */
        public DataCollection $collection;

        public static function rules(ValidationContext $context): array
        {
            $correct = $context->payload['property'] === 'M'
                && $context->fullPayload['property'] === 'Root'
                && $context->path->equals('nested.collection.0');

            if (! $correct) {
                throw new Exception('Should not end up here');
            }

            return [];
        }
    }

    class NestedClassN extends Data
    {
        public string $property;

        public NestedClassJ $data;

        /** @var DataCollection<\Spatie\LaravelData\Tests\NestedClassM> */
        public DataCollection $collection;

        public static function rules(ValidationContext $context): array
        {
            $correct = $context->payload['property'] === 'N'
                && $context->fullPayload['property'] === 'Root'
                && $context->path->equals('nested');

            if (! $correct) {
                throw new Exception('Should not end up here');
            }

            return [];
        }
    }

    $dataClass = new class () extends Data {
        public string $property;

        public NestedClassN $nested;

        public static function rules(ValidationContext $context): array
        {
            $correct = $context->payload['property'] === 'Root'
                && $context->fullPayload['property'] === 'Root'
                && $context->path->isRoot();

            if (! $correct) {
                throw new Exception('Should not end up here');
            }

            return [];
        }
    };

    $payload = [
        'property' => 'Root',
        'nested' => [
            'property' => 'N',
            'data' => [
                'property' => 'J',
            ],
            'collection' => [
                [
                    'property' => 'M',
                    'nested' => [
                        'property' => 'K',
                    ],
                    'collection' => [
                        [
                            'property' => 'L',
                        ],
                    ],
                ],
            ],
        ],
    ];

    DataValidationAsserter::for($dataClass)
        ->assertRules([
            'property' => ['required', 'string'],
            'nested' => ['required', 'array'],
            'nested.property' => ['required', 'string'],
            'nested.data' => ['required', 'array'],
            'nested.data.property' => ['required', 'string'],
            'nested.collection' => ['present', 'array'],
            'nested.collection.0.property' => ['required', 'string'],
            'nested.collection.0.nested' => ['required', 'array'],
            'nested.collection.0.nested.property' => ['required', 'string'],
            'nested.collection.0.collection' => ['present', 'array'],
            'nested.collection.0.collection.0.property' => ['required', 'string'],
        ], $payload);
});

it('will merge overwritten rules on inherited data objects', function () {
    $data = new class () extends Data {
        public SimpleDataWithOverwrittenRules $nested;

        /** @var DataCollection<\Spatie\LaravelData\Tests\Fakes\SimpleDataWithOverwrittenRules> */
        public DataCollection $collection;
    };

    $payload = [
        'nested' => ['string' => 'test'],
        'collection' => [
            ['string' => 'test'],
        ],
    ];

    DataValidationAsserter::for($data)->assertRules([
        'nested' => ['required', 'array'],
        'nested.string' => ['string', 'required', 'min:10', 'max:100'],
        'collection' => ['present', 'array'],
        'collection.0.string' => ['string', 'required', 'min:10', 'max:100'],
    ], $payload)->assertErrors($payload);
});

it('will reduce attribute rules to Laravel rules in the end', function () {
    $dataClass = new class () extends Data {
        public int $property;

        public static Closure $where;

        public static function rules(): array
        {
            return [
                'property' => [
                    new IntegerType(),
                    new Exists('table', where: self::$where),
                ],
            ];
        }
    };

    // Otherwise Pest is complaining that the closures aren't the same
    $dataClass::$where = fn (Builder $builder) => $builder->is_admin;

    DataValidationAsserter::for($dataClass)->assertRules([
        'property' => [
            'integer',
            (new LaravelExists('table'))->where($dataClass::$where),
        ],
    ]);
});

it('can use database constraints with Exists validation', function () {
    $dataClass = new class () extends Data {
        public int $property;

        public static function rules(): array
        {
            return [
                'property' => [
                    new Exists('users', where: [
                        new WhereConstraint('status', 'active'),
                        new WhereNullConstraint('deleted_at'),
                    ]),
                ],
            ];
        }
    };

    DataValidationAsserter::for($dataClass)->assertRules([
        'property' => [
            (new LaravelExists('users'))
                ->where('status', 'active')
                ->whereNull('deleted_at'),
        ],
    ]);
});


it('can use multiple database constraints with Exists validation', function () {
    $dataClass = new class () extends Data {
        public int $userId;

        public static function rules(): array
        {
            return [
                'userId' => [
                    new Exists('users', where: [
                        new WhereConstraint('active', true),
                        new WhereNotConstraint('name', 'Unlucky'),
                        new WhereInConstraint('role', ['admin', 'user']),
                        new WhereNotInConstraint('type', ['guest', 'temp']),
                        new WhereNullConstraint('deleted_at'),
                        new WhereNotNullConstraint('email_verified_at'),
                    ]),
                ],
            ];
        }
    };

    DataValidationAsserter::for($dataClass)->assertRules([
        'userId' => [
            (new LaravelExists('users'))
                ->where('active', true)
                ->whereNot('name', 'Unlucky')
                ->whereIn('role', ['admin', 'user'])
                ->whereNotIn('type', ['guest', 'temp'])
                ->whereNull('deleted_at')
                ->whereNotNull('email_verified_at'),
        ],
    ]);
});

it('can combine database constraints with closure constraints in Exists validation', function () {
    $dataClass = new class () extends Data {
        public int $userId;

        public static function rules(): array
        {
            return [
                'userId' => [
                    new Exists('users', where: [
                        new WhereConstraint('active', true),
                        fn ($query) => $query->where('created_at', '>', now()->subYear()),
                    ]),
                ],
            ];
        }
    };

    DataValidationAsserter::for($dataClass)->assertRules([
        'userId' => [
            (new LaravelExists('users'))
                ->where('active', true)
                ->where(fn ($query) => $query->where('created_at', '>', now()->subYear())),
        ],
    ]);
});

it('throws exception for invalid database constraint in Exists validation', function () {
    $dataClass = new class () extends Data {
        public int $userId;

        public static function rules(): array
        {
            return [
                'userId' => [
                    new Exists('users', where: ['invalid_constraint']),
                ],
            ];
        }
    };

    expect(fn () => $dataClass::getValidationRules([]))->toThrow(\InvalidArgumentException::class, 'Each where item must be a DatabaseConstraint or Closure');
});

it('can use database constraints with Unique validation', function () {
    $dataClass = new class () extends Data {
        public string $email;

        public static function rules(): array
        {
            return [
                'email' => [
                    new Unique('users', where: [
                        new WhereConstraint('active', true),
                        new WhereNullConstraint('deleted_at'),
                    ]),
                ],
            ];
        }
    };

    DataValidationAsserter::for($dataClass)->assertRules([
        'email' => [
            (new LaravelUnique('users'))
                ->where('active', true)
                ->whereNull('deleted_at'),
        ],
    ]);
});

it('can use multiple database constraints with Unique validation', function () {
    $dataClass = new class () extends Data {
        public string $email;

        public static function rules(): array
        {
            return [
                'email' => [
                    new Unique('users', where: [
                        new WhereConstraint('active', true),
                        new WhereNotConstraint('name', 'Unlucky'),
                        new WhereInConstraint('role', ['admin', 'user']),
                        new WhereNotInConstraint('type', ['guest', 'temp']),
                        new WhereNullConstraint('deleted_at'),
                        new WhereNotNullConstraint('email_verified_at'),
                    ]),
                ],
            ];
        }
    };

    DataValidationAsserter::for($dataClass)->assertRules([
        'email' => [
            (new LaravelUnique('users'))
                ->where('active', true)
                ->whereNot('name', 'Unlucky')
                ->whereIn('role', ['admin', 'user'])
                ->whereNotIn('type', ['guest', 'temp'])
                ->whereNull('deleted_at')
                ->whereNotNull('email_verified_at'),
        ],
    ]);
});

it('can combine database constraints with closure constraints in Unique validation', function () {
    $dataClass = new class () extends Data {
        public string $email;

        public static function rules(): array
        {
            return [
                'email' => [
                    new Unique('users', where: [
                        new WhereConstraint('active', true),
                        fn (Builder $query) => $query->where('created_at', '>', now()->subYear()),
                    ]),
                ],
            ];
        }
    };

    DataValidationAsserter::for($dataClass)->assertRules([
        'email' => [
            (new LaravelUnique('users'))
                ->where('active', true)
                ->where(fn (Builder $query) => $query->where('created_at', '>', now()->subYear())),
        ],
    ]);
});

it('can use database constraints with Unique validation while maintaining ignore functionality', function () {
    $dataClass = new class () extends Data {
        public string $email;

        public static function rules(): array
        {
            return [
                'email' => [
                    new Unique('users', ignore: 5, where: [
                        new WhereConstraint('active', true),
                        new WhereNotConstraint('deleted_at', null),
                    ]),
                ],
            ];
        }
    };

    DataValidationAsserter::for($dataClass)->assertRules([
        'email' => [
            (new LaravelUnique('users'))
                ->ignore(5)
                ->where('active', true)
                ->whereNot('deleted_at', null),
        ],
    ]);
});

it('throws exception for invalid database constraint in Unique validation', function () {
    $dataClass = new class () extends Data {
        #[Unique('users', where: ['invalid_constraint'])]
        public string $email;
    };

    expect(fn () => $dataClass::getValidationRules([]))->toThrow(\InvalidArgumentException::class, 'Each where item must be a DatabaseConstraint or Closure');
});

it('can use external reference as database constraint value', function () {
    $dataClass = new class () extends Data {
        #[Unique('users', where: [
            new WhereConstraint('is_active', new RouteParameterReference('active')),
        ])]
        public string $email;
    };

    $requestMock = mock(Request::class);
    $requestMock->expects('route')->with('active')->andReturns(true);
    $this->app->bind('request', fn () => $requestMock);

    DataValidationAsserter::for($dataClass)->assertRules([
        'email' => [
            'required',
            'string',
            'unique:users,NULL,NULL,id,is_active,"1"',
        ],
    ]);
});

it('can reference route parameters as values within rules', function () {
    $dataClass = new class () extends Data {
        #[Unique('posts', ignore: new RouteParameterReference('post_id'))]
        public int $property;
    };

    $requestMock = mock(Request::class);
    $requestMock->expects('route')->with('post_id')->andReturns('69');
    $this->app->bind('request', fn () => $requestMock);

    DataValidationAsserter::for($dataClass)->assertRules([
        'property' => [
            'required',
            'numeric',
            'unique:posts,NULL,"69",id',
        ],
    ]);
});

it('can reference route models with a property as values within rules', function () {
    $dataClass = new class () extends Data {
        #[Unique('posts', ignore: new RouteParameterReference('post', 'id'))]
        public int $property;
    };

    $requestMock = mock(Request::class);
    $requestMock->expects('route')->with('post')->andReturns(new DummyModel([
        'id' => 69,
    ]));
    $this->app->bind('request', fn () => $requestMock);

    DataValidationAsserter::for($dataClass)->assertRules([
        'property' => [
            'required',
            'numeric',
            'unique:posts,NULL,"69",id',
        ],
    ]);
});

it('can reference the current logged in user as values within rules', function () {
    actingAs($user = new FakeAuthenticatable());

    $dataClass = new class () extends Data {
        #[Unique('users', ignore: new AuthenticatedUserReference())]
        public int $property;
    };

    expect($dataClass::getValidationRules([]))->toEqual([
        'property' => [
            'required',
            'numeric',
            LaravelRule::unique('users')->ignore($user),
        ],
    ]);
});

it('can reference a container dependency as values within rules', function () {
    app()->bind('max-allowed-size', fn () => 100);

    $dataClass = new class () extends Data {
        #[Max(value: new ContainerReference('max-allowed-size'))]
        public int $property;
    };

    DataValidationAsserter::for($dataClass)->assertRules([
        'property' => [
            'required',
            'numeric',
            'max:100',
        ],
    ]);
});

it('can set the validator to stop on the first failure', function () {
    $dataClass = new class () extends Data {
        #[Min(10)]
        public int $propertyA;

        #[Min(10)]
        public int $propertyB;

        public static function stopOnFirstFailure(): bool
        {
            return true;
        }
    };

    DataValidationAsserter::for($dataClass)->assertRules([
        'propertyA' => ['required', 'numeric', 'min:10'],
        'propertyB' => ['required', 'numeric', 'min:10'],
    ])->assertErrors([
        'propertyA' => 0,
        'propertyB' => 0,
    ], ['propertyA' => [__('validation.min.numeric', ['attribute' => 'property a', 'min' => '10']),]]);
});

it('can manually set validation messages', function () {
    $data = new class () extends Data {
        public string $name;

        public string $song;

        public static function messages(): array
        {
            return [
                'name.required' => 'Fix it Rick!',
            ];
        }
    };

    DataValidationAsserter::for($data)
        ->assertMessages(
            messages: ['name.required' => 'Fix it Rick!'],
            payload: ['song' => 'Never Gonna Give You Up'],
        )
        ->assertErrors(
            payload: ['song' => 'Never Gonna Give You Up'],
            errors: ['name' => ['Fix it Rick!']]
        );

    $data = new class () extends Data {
        public string $name;

        public string $song;

        public static function messages(): array
        {
            return [
                'name' => ['required' => 'Fix it Rick!'],
            ];
        }
    };

    DataValidationAsserter::for($data)
        ->assertMessages(
            messages: ['name' => ['required' => 'Fix it Rick!']],
            payload: ['song' => 'Never Gonna Give You Up'],
        )
        ->assertErrors(
            payload: ['song' => 'Never Gonna Give You Up'],
            errors: ['name' => ['Fix it Rick!']]
        );

    $data = new class () extends Data {
        public string $name;

        public string $song;

        public static function messages(): array
        {
            return [
                'required' => 'Fix it Rick!',
            ];
        }
    };

    DataValidationAsserter::for($data)
        ->assertMessages(
            messages: ['*.required' => 'Fix it Rick!'],
            payload: [],
        )
        ->assertErrors(
            payload: [],
            errors: ['name' => ['Fix it Rick!'], 'song' => ['Fix it Rick!']]
        );
});

it('can manually set messages nested', function () {
    class TestNestedValidationMessagesDataA extends Data
    {
        public string $name;

        public string $song;

        public static function messages(): array
        {
            return [
                'name.required' => 'Fix it Rick!',
            ];
        }
    }

    DataValidationAsserter::for(new class () extends Data {
        public TestNestedValidationMessagesDataA $nested;
    })
        ->assertMessages(
            messages: ['nested.name.required' => 'Fix it Rick!'],
            payload: ['nested' => ['song' => 'Never Gonna Give You Up']],
        )
        ->assertErrors(
            payload: ['nested' => ['song' => 'Never Gonna Give You Up']],
            errors: ['nested.name' => ['Fix it Rick!']]
        );

    class TestNestedValidationMessagesDataB extends Data
    {
        public string $name;

        public string $song;

        public static function messages(): array
        {
            return [
                'name' => ['required' => 'Fix it Rick!'],
            ];
        }
    }

    DataValidationAsserter::for(new class () extends Data {
        public TestNestedValidationMessagesDataB $nested;
    })
        ->assertMessages(
            messages: ['nested.name' => ['required' => 'Fix it Rick!']],
            payload: ['nested' => ['song' => 'Never Gonna Give You Up']],
        )
        ->assertErrors(
            payload: ['nested' => ['song' => 'Never Gonna Give You Up']],
            errors: ['nested.name' => ['Fix it Rick!']]
        );

    class TestNestedValidationMessagesDataC extends Data
    {
        public string $name;

        public string $song;

        public static function messages(): array
        {
            return [
                'required' => 'Fix it Rick!',
            ];
        }
    }

    DataValidationAsserter::for(new class () extends Data {
        public TestNestedValidationMessagesDataC $nested;
    })
        ->assertMessages(
            messages: ['nested.*.required' => 'Fix it Rick!'],
            payload: ['nested' => []],
        )
        ->assertErrors(
            payload: ['nested' => []],
            errors: [
                'nested' => [__('validation.required', ['attribute' => 'nested'])],
                'nested.name' => ['Fix it Rick!'],
                'nested.song' => ['Fix it Rick!'],
            ]
        );

    DataValidationAsserter::for(new class () extends Data {
        public TestNestedValidationMessagesDataC $nested;

        public static function messages(...$args): array
        {
            return [
                'required' => 'Fix it Rick root!',
            ];
        }
    })
        ->assertMessages(
            messages: [
                '*.required' => 'Fix it Rick root!',
                'nested.*.required' => 'Fix it Rick!',
            ],
            payload: ['nested' => []],
        )
        ->assertErrors(
            payload: ['nested' => []],
            errors: [
                'nested' => ['Fix it Rick root!'],
                'nested.name' => ['Fix it Rick!'],
                'nested.song' => ['Fix it Rick!'],
            ]
        );
});

it('can manually set messages and attributes in recursive data objects', function () {
    class TestRecursiveValidationMessagesData extends Data
    {
        public function __construct(
            public string $body,
            public ?TestRecursiveValidationMessagesData $reply = null,
        ) {
        }

        public static function messages(): array
        {
            return ['body.required' => 'Write something first.'];
        }

        public static function attributes(): array
        {
            return ['body' => 'comment'];
        }
    }

    DataValidationAsserter::for(TestRecursiveValidationMessagesData::class)
        ->assertErrors(
            payload: ['reply' => ['reply' => ['reply' => []]]],
            errors: [
                'body' => ['Write something first.'],
                'reply.body' => ['Write something first.'],
                'reply.reply.body' => ['Write something first.'],
                'reply.reply.reply.body' => ['Write something first.'],
            ]
        );
});

it('can manually set messages in recursive collections', function () {
    class TestRecursiveCollectionValidationMessagesData extends Data
    {
        public function __construct(
            public string $name,
            /** @var DataCollection<\Spatie\LaravelData\Tests\TestRecursiveCollectionValidationMessagesData> */
            public ?DataCollection $children = null,
        ) {
        }

        public static function messages(): array
        {
            return ['name.required' => 'Name it first.'];
        }
    }

    DataValidationAsserter::for(TestRecursiveCollectionValidationMessagesData::class)
        ->assertErrors(
            payload: [
                'name' => 'root',
                'children' => [
                    ['children' => [['children' => [[]]]]],
                ],
            ],
            errors: [
                'children.0.name' => ['Name it first.'],
                'children.0.children.0.name' => ['Name it first.'],
                'children.0.children.0.children.0.name' => ['Name it first.'],
            ]
        );
});

it('can manually set messages in collections', function () {
    class TestCollectionValidationMessagesDataA extends Data
    {
        public string $name;

        public string $song;

        public static function messages(): array
        {
            return [
                'name.required' => 'Fix it Rick!',
            ];
        }
    }

    DataValidationAsserter::for(new class () extends Data {
        /** @var DataCollection<\Spatie\LaravelData\Tests\TestCollectionValidationMessagesDataA> */
        public DataCollection $collection;
    })
        ->assertMessages(
            messages: ['collection.*.name.required' => 'Fix it Rick!'],
            payload: ['collection' => [['song' => 'Never Gonna Give You Up']]],
        )
        ->assertErrors(
            payload: [
                'collection' => [
                    ['song' => 'Never Gonna Give You Up'],
                    ['song' => 'Together Forever'],
                ],
            ],
            errors: [
                'collection.0.name' => ['Fix it Rick!'],
                'collection.1.name' => ['Fix it Rick!'],
            ]
        );

    class TestCollectionValidationMessagesDataB extends Data
    {
        public string $name;

        public string $song;

        public static function messages(): array
        {
            return [
                'name' => ['required' => 'Fix it Rick!'],
            ];
        }
    }

    DataValidationAsserter::for(new class () extends Data {
        /** @var DataCollection<\Spatie\LaravelData\Tests\TestCollectionValidationMessagesDataB> */
        public DataCollection $collection;
    })
        ->assertMessages(
            messages: ['collection.*.name' => ['required' => 'Fix it Rick!']],
            payload: ['collection' => [['song' => 'Never Gonna Give You Up']]],
        )
        ->assertErrors(
            payload: [
                'collection' => [
                    ['song' => 'Never Gonna Give You Up'],
                    ['song' => 'Together Forever'],
                ],
            ],
            errors: [
                'collection.0.name' => ['Fix it Rick!'],
                'collection.1.name' => ['Fix it Rick!'],
            ]
        );

    class TestCollectionValidationMessagesDataC extends Data
    {
        public string $name;

        public string $song;

        public static function messages(): array
        {
            return [
                'required' => 'Fix it Rick!',
            ];
        }
    }

    DataValidationAsserter::for(new class () extends Data {
        /** @var DataCollection<\Spatie\LaravelData\Tests\TestCollectionValidationMessagesDataC> */
        public DataCollection $collection;
    })
        ->assertMessages(
            messages: ['collection.*.*.required' => 'Fix it Rick!'],
            payload: ['collection' => [['song' => 'Never Gonna Give You Up']]],
        )
        ->assertErrors(
            payload: [
                'collection' => [
                    ['song' => 'Never Gonna Give You Up'],
                    ['song' => 'Together Forever'],
                ],
            ],
            errors: [
                'collection.0.name' => ['Fix it Rick!'],
                'collection.1.name' => ['Fix it Rick!'],
            ]
        );
});

it('can manually set messages in double nested collections (yeah this failed once)', function () {
    class TestDoubleNestedCollectionValidationMessagesDataA extends Data
    {
        public string $name;

        public string $song;

        public static function messages(): array
        {
            return [
                'name.required' => 'Fix it Rick!',
            ];
        }
    }

    class TestDoubleNestedCollectionValidationMessagesInitialDataA extends Data
    {
        /** @var DataCollection<\Spatie\LaravelData\Tests\TestDoubleNestedCollectionValidationMessagesDataA> */
        public DataCollection $nestedCollection;
    }

    DataValidationAsserter::for(new class () extends Data {
        /** @var DataCollection<\Spatie\LaravelData\Tests\TestDoubleNestedCollectionValidationMessagesInitialDataA> */
        public DataCollection $collection;
    })
        ->assertMessages(
            messages: ['collection.*.nestedCollection.*.name.required' => 'Fix it Rick!'],
            payload: ['collection' => [['nestedCollection' => ['collection' => [['song' => 'Never Gonna Give You Up']]]]]],
        )
        ->assertErrors(
            payload: [
                'collection' => [
                    [
                        'nestedCollection' => [
                            ['song' => 'Never Gonna Give You Up'],
                            ['song' => 'Giving up on love'],
                        ],
                    ],
                    ['nestedCollection' => [['song' => 'Together Forever']]],
                ],
            ],
            errors: [
                'collection.0.nestedCollection.0.name' => ['Fix it Rick!'],
                'collection.0.nestedCollection.1.name' => ['Fix it Rick!'],
                'collection.1.nestedCollection.0.name' => ['Fix it Rick!'],
            ]
        );
});

it('can resolve validation dependencies for messages', function () {
    FakeInjectable::setup('Rick Astley');

    $data = new class () extends Data {
        public string $name;

        public static function messages(FakeInjectable $injectable): array
        {
            return [
                'name.required' => $injectable->value === 'Rick Astley' ? 'Fix it Rick!' : 'Fix it!',
            ];
        }
    };

    DataValidationAsserter::for($data)->assertErrors(
        payload: ['name' => null],
        errors: ['name' => ['Fix it Rick!']]
    );
});

it('can manually set validation attributes ', function () {
    $data = new class () extends Data {
        public string $name;

        public static function attributes(): array
        {
            return [
                'name' => 'rickster',
            ];
        }
    };

    DataValidationAsserter::for($data)
        ->assertAttributes([
            'name' => 'rickster',
        ])
        ->assertErrors(
            payload: ['name' => null],
            errors: ['name' => [__('validation.required', ['attribute' => 'rickster'])]]
        );
});

it('can manually set nested validation attributes ', function () {
    class TestNestedValidationAttributesData extends Data
    {
        public string $name;

        public static function attributes(): array
        {
            return [
                'name' => 'rickster',
            ];
        }
    }

    $data = new class () extends Data {
        public TestNestedValidationAttributesData $nested;
    };

    DataValidationAsserter::for($data)
        ->assertAttributes(
            ['nested.name' => 'rickster'],
            payload: ['nested' => ['name' => null]]
        )
        ->assertErrors(
            payload: ['nested' => ['name' => null]],
            errors: ['nested.name' => [__('validation.required', ['attribute' => 'rickster'])]]
        );
});

it('can manually set collected validation attributes ', function () {
    class TestCollectedValidationAttributesData extends Data
    {
        public string $name;

        public static function attributes(): array
        {
            return [
                'name' => 'rickster',
            ];
        }
    }

    $data = new class () extends Data {
        /** @var DataCollection<\Spatie\LaravelData\Tests\TestCollectedValidationAttributesData> */
        public DataCollection $collection;
    };

    DataValidationAsserter::for($data)
        ->assertAttributes(
            ['collection.*.name' => 'rickster'],
            payload: ['collection' => [['name' => null]]],
        )
        ->assertErrors(
            payload: ['collection' => [['name' => null]]],
            errors: ['collection.0.name' => [__('validation.required', ['attribute' => 'rickster'])]]
        );
})->skip('Feature not supported by Laravel at the moment');

it('can resolve validation dependencies for attributes ', function () {
    FakeInjectable::setup('Rick Astley');

    $data = new class () extends Data {
        public string $name;

        public static function attributes(FakeInjectable $injectable): array
        {
            return [
                'name' => $injectable->value === 'Rick Astley' ? 'rickster' : 'someone',
            ];
        }
    };

    DataValidationAsserter::for($data)->assertErrors(
        payload: ['name' => null],
        errors: ['name' => [__('validation.required', ['attribute' => 'rickster'])]]
    );
});

it('can manually set the redirect url', function () {
    $data = new class () extends Data {
        public string $name;

        public static function redirect(): string
        {
            return '/never-given-up';
        }
    };

    DataValidationAsserter::for($data)->assertRedirect(
        payload: ['name' => null],
        redirect: '/never-given-up'
    );
});

it('can resolve validation dependencies for redirect url', function () {
    FakeInjectable::setup('Rick Astley');

    $data = new class () extends Data {
        public string $name;

        public static function redirect(FakeInjectable $injectable): string
        {
            return $injectable->value === 'Rick Astley' ? '/never-given-up' : '/given-up';
        }
    };

    DataValidationAsserter::for($data)->assertRedirect(
        payload: ['name' => null],
        redirect: '/never-given-up'
    );
});

it('can manually set the redirect route', function () {
    Route::get('/never-given-up', fn () => 'Never gonna give you up')->name('never-given-up');

    $data = new class () extends Data {
        public string $name;

        public static function redirectRoute(): string
        {
            return 'never-given-up';
        }
    };

    DataValidationAsserter::for($data)->assertRedirect(
        payload: ['name' => null],
        redirect: 'http://localhost/never-given-up'
    );
});

it('can resolve validation dependencies for redirect route', function () {
    FakeInjectable::setup('Rick Astley');

    Route::get('/never-given-up', fn () => 'Never gonna give you up')->name('never-given-up');

    $data = new class () extends Data {
        public string $name;

        public static function redirectRoute(FakeInjectable $injectable): string
        {
            return $injectable->value === 'Rick Astley' ? 'never-given-up' : 'given-up';
        }
    };

    DataValidationAsserter::for($data)->assertRedirect(
        payload: ['name' => null],
        redirect: 'http://localhost/never-given-up'
    );
});

it('can manually specify the validator', function () {
    $dataClass = new class () extends Data {
        public string $property;

        public static function withValidator(Validator $validator): void
        {
            $validator->setRules([]);
        }
    };

    DataValidationAsserter::for($dataClass)->assertOk([]);
});

it('can resolve validation dependencies for error bag', function () {
    FakeInjectable::setup('Rick Astley');

    $data = new class () extends Data {
        public string $name;

        public static function errorBag(FakeInjectable $injectable): string
        {
            return $injectable->value === 'Rick Astley' ? 'never-given-up' : 'given-up';
        }
    };

    DataValidationAsserter::for($data)->assertErrorBag(
        payload: ['name' => null],
        errorBag: 'never-given-up'
    );
});

it('can validate a payload for a data object without creating one', function () {
    expect(SimpleData::validate(['string' => 'Hello World']))->toMatchArray([
        'string' => 'Hello World',
    ]);

    try {
        SimpleData::validate(['string' => 10]);
    } catch (ValidationException $exception) {
        expect($exception->errors())->toMatchArray([
            'string' => [__('validation.string', ['attribute' => 'string'])],
        ]);

        return;
    }

    assertFalse(true, 'We should not end up here');
});

it('can validate a payload for a data object and create one', function () {
    $data = SimpleData::validateAndCreate(['string' => 'Hello World']);

    expect($data->string)->toEqual('Hello World');

    try {
        SimpleData::validateAndCreate(['string' => 10]);
    } catch (ValidationException $exception) {
        expect($exception->errors())->toMatchArray([
            'string' => [__('validation.string', ['attribute' => 'string'])],
        ]);

        return;
    }

    assertFalse(true, 'We should not end up here');
});

it('can validate a payload for a data object and create one using a magic from method', function () {
    $dataClass = new class () extends Data {
        public string $string;

        public static function fromRequest(Request $request): self
        {
            $self = new self();

            $self->string = strtoupper($request->input('string'));

            return $self;
        }
    };

    $data = $dataClass::validateAndCreate(
        (new Request())->merge(['string' => 'hello world']),
    );

    expect($data)
        ->string->toBe('HELLO WORLD')
        ->string->not()->toBe('hello world');

    try {
        SimpleData::validateAndCreate(new Request());
    } catch (ValidationException $exception) {
        expect($exception->errors())->toMatchArray([
            'string' => [__('validation.required', ['attribute' => 'string'])],
        ]);

        return;
    }

    assertFalse(true, 'We should not end up here');
});

it('can the validation rules for a data object', function () {
    expect(MultiData::getValidationRules([]))->toEqual([
        'first' => ['required', 'string'],
        'second' => ['required', 'string'],
    ]);

    expect(NestedNullableData::getValidationRules(payload: []))->toEqual(['nested' => ['nullable', 'array']]);

    expect(NestedNullableData::getValidationRules(payload: ['nested' => []]))->toEqual([
        'nested' => ['nullable', 'array'],
        'nested.string' => ['required', 'string'],
    ]);
});

it('can apply custom rules onto array properties', function () {
    $dataClass = new class () extends Data {
        #[Min(1)]
        #[Max(5)]
        public readonly array $emails;

        public static function rules(): array
        {
            return [
                'emails.*' => ['email'],
            ];
        }
    };

    expect($dataClass::getValidationRules([]))->toEqual([
        'emails' => ['required', 'array', 'min:1', 'max:5'],
        'emails.*' => ['email'],
    ]);
});

it('can validate data with circular dependencies', function () {
    DataValidationAsserter::for(CircData::class)
        ->assertRules([
            'string' => ['required', 'string'],
            'ular' => ['nullable', 'array'],
        ]);

    DataValidationAsserter::for(CircData::class)
        ->assertOk([
            'string' => 'Hello World',
            'ular' => [
                'string' => 'Hello World',
                'circ' => [
                    'string' => 'Hello World',
                ],
            ],
        ])
        ->assertRules([
            'string' => ['required', 'string'],
            'ular' => ['nullable', 'array'],
            'ular.string' => ['required', 'string'],
            'ular.circ' => ['nullable', 'array'],
            'ular.circ.string' => ['required', 'string'],
            'ular.circ.ular' => ['nullable', 'array'],
        ], payload: [
            'string' => 'Hello World',
            'ular' => [
                'string' => 'Hello World',
                'circ' => [
                    'string' => 'Hello World',
                ],
            ],
        ]);
});

it('can validate a property with custom rules as array containing regex rule with "|"', function () {
    $dataClass = new class () extends Data {
        public string $property;

        public static function rules(): array
        {
            return [
                'property' => ['string', 'required', 'regex:/test|ok/'],
            ];
        }
    };

    DataValidationAsserter::for($dataClass)
        ->assertRules([
            'property' => ['string', 'required', 'regex:/test|ok/'],
        ])
        ->assertOk([
            'property' => 'ok',
        ]);
});

it('can handle a string as (wrong) payload', function () {
    DataValidationAsserter::for(NestedData::class)
        ->assertErrors(['hello world'])
        ->assertErrors([
            'simple' => 'hello-world',
        ]);
});

it('can use laravel-data validation rules in laravel validator', function () {
    $rules = [new Required(), new StringType(), new Max(10)];

    $validatorToPass = ValidatorFacade::make(
        [
            'property' => 'test',
        ],
        [
            'property' => $rules,
        ],
    );

    $validatorToFail = ValidatorFacade::make(
        [
            'property' => 'testLongerText',
        ],
        [
            'property' => $rules,
        ],
    );

    expect($validatorToPass->passes())->toBeTrue()
        ->and($validatorToFail->passes())->toBeFalse();
});

it('wont validate default values when they are not provided', function () {
    $dataClass = new class () extends Data {
        #[Min(10)]
        public string $default = 'Hello World';
    };

    DataValidationAsserter::for($dataClass)
        ->assertOk([])
        ->assertOk(['default' => 'Hi there in this world'])
        ->assertErrors(['default' => 'minimal'])
        ->assertErrors(['default' => null])
        ->assertRules([], payload: [])
        ->assertRules([
            'default' => ['required', 'string', 'min:10'],
        ], ['default' => 'something']);
});

it('will validate default values when rules are overwritten', function () {
    $dataClass = new class () extends Data {
        public string $default = 'Hello World';

        public static function rules(ValidationContext $context): array
        {
            return [
                'default' => ['required', 'string', 'min:10'],
            ];
        }
    };

    DataValidationAsserter::for($dataClass)
        ->assertErrors([])
        ->assertOk(['default' => 'Hi there in this world'])
        ->assertErrors(['default' => 'minimal'])
        ->assertErrors(['default' => null])
        ->assertRules([
            'default' => ['required', 'string', 'min:10'],
        ], payload: [])
        ->assertRules([
            'default' => ['required', 'string', 'min:10'],
        ], ['default' => 'something']);
});

it('will ignore default values which are optional', function () {
    $dataClass = new class () extends Data {
        public function __construct(public string|Optional $property = new Optional())
        {
        }
    };

    DataValidationAsserter::for($dataClass)
        ->assertOk([])
        ->assertOk(['property' => 'Hello World'])
        ->assertErrors(['property' => 123])
        ->assertErrors(['property' => null])
        ->assertRules(['property' => ['sometimes', 'string']]);
});

it('a manual written present attribute rule always overwrites a generated required rule', function () {
    $dataClass = new class () extends Data {
        #[Present]
        public array $array;
    };

    DataValidationAsserter::for($dataClass)
        ->assertOk(['array' => []])
        ->assertOk(['array' => ['a', 'b']])
        ->assertErrors(['array' => null])
        ->assertRules([
            'array' => ['array', 'present'],
        ], []);
});

it('supports custom validation attributes', function () {
    $dataClass = new class () extends Data {
        #[PassThroughCustomValidationAttribute(['url'])]
        public string $url;
    };

    DataValidationAsserter::for($dataClass)
        ->assertOk(['url' => 'https://spatie.be'])
        ->assertErrors(['url' => 'nowp'])
        ->assertRules([
            'url' => ['required', 'string', 'url'],
        ], []);

    $dataClass = new class () extends Data {
        #[PassThroughCustomValidationAttribute(['url', 'max:20'])]
        public string $url;
    };

    DataValidationAsserter::for($dataClass)
        ->assertOk(['url' => 'https://spatie.be'])
        ->assertErrors(['url' => 'nowp'])
        ->assertErrors(['url' => 'https://rubenvanassche.com'])
        ->assertRules([
            'url' => ['required', 'string', 'url', 'max:20'],
        ], []);

    $dataClass = new class () extends Data {
        #[PassThroughCustomValidationAttribute([new LaravelIn(['a', 'b'])])]
        public string $something;
    };


    DataValidationAsserter::for($dataClass)
        ->assertOk(['something' => 'a'])
        ->assertOk(['something' => 'b'])
        ->assertErrors(['something' => 'c'])
        ->assertRules([
            'something' => ['required', 'string', new LaravelIn(['a', 'b'])],
        ], []);
});

it('can add a requiring rule on an attribute which will overwrite the optional type', function () {
    $dataClass = new class () extends Data {
        #[Required]
        #[BooleanType]
        public bool $success;

        #[RequiredIf('success', 'false')]
        #[StringType]
        public string $error = '';

        #[RequiredIf('success', 'true')]
        #[IntegerType]
        public Optional|int $id;
    };

    DataValidationAsserter::for($dataClass)
        ->assertOk(['success' => true, 'id' => 1])
        ->assertErrors(['success' => true]);
})->skip('V5: The rule inferrers need to be rewritten/removed for this, we need to first add attribute rules and then decide require stuff');

it('can validate an optional but nonexists attribute', function () {
    $dataClass = new class () extends Data {
        public array|null|Optional $property;
    };

    expect($dataClass::from()->toArray())->toBe([]);
    expect($dataClass::from([])->toArray())->toBe([]);
    expect($dataClass::from(['property' => null])->toArray())->toBe(['property' => null]);
    expect($dataClass::from(['property' => []])->toArray())->toBe(['property' => []]);
    expect($dataClass::validateAndCreate([])->toArray())->toBe([]);
});

it('is possible to define the validation strategy for each data object globally using config', function () {
    $dataClass = new class () extends Data {
        #[In('Hello World')]
        public string $string;
    };

    expect($dataClass::from(['string' => 'Nowp']))
        ->toBeInstanceOf(Data::class)
        ->string->toBe('Nowp');

    config()->set('data.validation_strategy', ValidationStrategy::Always->value);

    expect(fn () => $dataClass::from(['string' => 'Nowp']))
        ->toThrow(ValidationException::class);
});

it('handles validation with mapped attributes', function () {
    #[MapInputName(SnakeCaseMapper::class)]
    class TestValidationWithClassMappedAttribute extends Data
    {
        public function __construct(
            #[Required]
            public readonly int $someProperty,
        ) {
        }
    }

    // Problem:
    // some_property is mapped onto someProperty
    // We generate rules for some_property -> we always generate rules for the mapped attribute if present
    // So validation fails

    $data = TestValidationWithClassMappedAttribute::factory()->alwaysValidate()->from([
        'some_property' => 1,
    ]);
})->skip('Validation problem, fix in v5');

it('will remove a sometimes rule generated by an Optional type when manually requiring something', function () {
    $dataClass = new class () extends Data {
        #[RequiredWith('otherProperty')]
        public string|Optional $property;

        public string|null $otherProperty;
    };

    DataValidationAsserter::for($dataClass)
        ->assertRules([
            'property' => ['string', 'required_with:otherProperty'],
            'otherProperty' => ['nullable', 'string'],
        ], ['property' => 'Hello World', 'otherProperty' => 'Hello World'])
        ->assertOk([
            'property' => 'Hello World',
            'otherProperty' => 'Hello World',
        ])
        ->assertOk([
            'otherProperty' => null,
        ])
        ->assertErrors([
            'otherProperty' => 'Hello World',
        ]);
});

it('it will merge validation rules', function () {
    #[MergeValidationRules]
    class TestNestedDataWithMergedRules extends SimpleData
    {
        public static function rules(ValidationContext $context): array
        {
            return [
                'string' => ['max:10', 'min:2'],
            ];
        }
    }

    #[MergeValidationRules]
    class TestDataWithMergedRuleset extends Data
    {
        public function __construct(
            #[Max(10)]
            public string $array_rules,
            #[Max(10)]
            public string $string_rules,
            #[WithoutValidation]
            public string $without_validation,
            public TestNestedDataWithMergedRules $nested
        ) {
        }

        public static function rules(): array
        {
            return [
                'array_rules' => ['min:2', 'alpha'],
                'string_rules' => 'min:2|alpha',
            ];
        }
    }

    DataValidationAsserter::for(TestDataWithMergedRuleset::class)
        ->assertRules([
            'array_rules' => ['required', 'string', 'max:10', 'min:2', 'alpha'],
            'string_rules' => ['required', 'string', 'max:10', 'min:2', 'alpha'],
            'nested' => ['required', 'array'],
            'nested.string' => ['required', 'string', 'max:10', 'min:2'],
        ], [])
        ->assertOk([
            'array_rules' => 'Ruben',
            'string_rules' => 'Ruben',
            'nested' => ['string' => 'Ruben'],
        ])
        ->assertErrors([
            'array_rules' => 'r',
            'string_rules' => 'r',
            'nested' => ['string' => 'r'],
        ], [
            'array_rules' => [__('validation.min.string', ['attribute' => 'array rules', 'min' => 2])],
            'string_rules' => [__('validation.min.string', ['attribute' => 'string rules', 'min' => 2])],
            'nested.string' => [__('validation.min.string', ['attribute' => 'nested.string', 'min' => 2])],
        ])
        ->assertErrors([
            'array_rules' => 'rubenvanassche',
            'string_rules' => 'rubenvanassche',
            'nested' => ['string' => 'rubenvanassche'],
        ], [
            'array_rules' => [__('validation.max.string', ['attribute' => 'array rules', 'max' => 10])],
            'string_rules' => [__('validation.max.string', ['attribute' => 'string rules', 'max' => 10])],
            'nested.string' => [__('validation.max.string', ['attribute' => 'nested.string', 'max' => 10])],
        ])
        ->assertErrors([
            'array_rules' => null,
            'string_rules' => null,
            'nested' => ['string' => null],
        ], [
            'array_rules' => [__('validation.required', ['attribute' => 'array rules'])],
            'string_rules' => [__('validation.required', ['attribute' => 'string rules'])],
            'nested.string' => [__('validation.required', ['attribute' => 'nested.string'])],
        ]);
});

describe('property-morphable validation tests', function () {
    it('can validate property-morphable data', function () {
        DataValidationAsserter::for(AbstractPropertyMorphableData::class)
            ->assertErrors([], [
                'variant' => ['The variant field is required.'],
            ])
            ->assertErrors([
                'variant' => 'c',
            ], [
                'variant' => [
                    'The selected variant is invalid.',
                    'The selected variant is invalid for morph.',
                ],
            ])
            ->assertErrors([
                'variant' => ['a'],
            ], [
                'variant' => [
                    'The selected variant is invalid.',
                    'The selected variant is invalid for morph.',
                ],
            ])
            ->assertErrors([
                'variant' => new stdClass(),
            ], [
                'variant' => [
                    'The selected variant is invalid.',
                    'The selected variant is invalid for morph.',
                ],
            ])
            ->assertErrors([
                'variant' => 'a',
            ], [
                'a' => ['The a field is required.'],
                'enum' => ['The enum field is required.'],
            ])
            ->assertErrors([
                'variant' => 'a',
                'a' => 'foo',
                'enum' => 'invalid',
            ], [
                'enum' => ['The selected enum is invalid.'],
            ])
            ->assertErrors([
                'variant' => 'b',
            ], [
                'b' => ['The b field is required.'],
            ])
            ->assertOk([
                'variant' => 'a',
                'a' => 'foo',
                'enum' => 'foo',
            ])
            ->assertOk([
                'variant' => 'b',
                'b' => 'foo',
            ]);
    });

    it('allows nullable property-morphable data', function () {
        DataValidationAsserter::for(new class () extends Data {
            public ?AbstractPropertyMorphableData $morphable;
        })
            ->assertOk([])
            ->assertOk(['morphable' => null])
            ->assertErrors(['morphable' => []], [
                'morphable.variant' => ['The morphable.variant field is required.'],
            ]);
    });

    it('can validate nested property-morphable data', function () {
        class TestValidationNestedPropertyMorphableData extends Data
        {
            public function __construct(
                /** @var AbstractPropertyMorphableData[] */
                public ?DataCollection $nestedCollection,
            ) {
            }
        }

        DataValidationAsserter::for(TestValidationNestedPropertyMorphableData::class)
            ->assertErrors([
                'nestedCollection' => [[]],
            ], [
                'nestedCollection.0.variant' => ['The nested collection.0.variant field is required.'],
            ])
            ->assertErrors([
                'nestedCollection' => [['variant' => 'c']],
            ], [
                'nestedCollection.0.variant' => [
                    'The selected nested collection.0.variant is invalid.',
                    'The selected nested collection.0.variant is invalid for morph.',
                ],
            ])
            ->assertErrors([
                'nestedCollection' => [['variant' => 'a'], ['variant' => 'b']],
            ], [
                'nestedCollection.0.a' => ['The nested collection.0.a field is required.'],
                'nestedCollection.0.enum' => ['The nested collection.0.enum field is required.'],
                'nestedCollection.1.b' => ['The nested collection.1.b field is required.'],
            ])
            ->assertErrors([
                'nestedCollection' => [['variant' => 'a', 'a' => 'foo', 'enum' => 'invalid']],
            ], [
                'nestedCollection.0.enum' => ['The selected nested collection.0.enum is invalid.'],
            ])
            ->assertErrors([
                'nestedCollection' => [['variant' => ['a']]],
            ], [
                'nestedCollection.0.variant' => [
                    'The selected nested collection.0.variant is invalid.',
                    'The selected nested collection.0.variant is invalid for morph.',
                ],
            ])
            ->assertErrors([
                'nestedCollection' => ['dog'],
            ], [
                'nestedCollection.0' => ['The nested collection.0 field must be an array.'],
            ])
            ->assertOk([
                'nestedCollection' => [['variant' => 'a', 'a' => 'foo', 'enum' => 'foo'], ['variant' => 'b', 'b' => 'bar']],
            ]);

        DataValidationAsserter::for(new class () extends Data {
            public AbstractPropertyMorphableData $nested;
        })
            ->assertErrors([
                'nested' => ['variant' => ['a']],
            ], [
                'nested.variant' => [
                    'The selected nested.variant is invalid.',
                    'The selected nested.variant is invalid for morph.',
                ],
            ])
            ->assertErrors([
                'nested' => 'dog',
            ], [
                'nested' => ['The nested field must be an array.'],
                'nested.variant' => ['The nested.variant field is required.'],
            ]);
    });

    it('can validate property-morphable data with custom messages and attributes', function () {
        abstract class TestValidationCustomMessageAbstractPropertyMorphableData extends Data implements PropertyMorphableData
        {
            public function __construct(
                #[PropertyForMorph]
                public PropertyMorphableEnum $variant,
                #[Max(1)]
                public int $abstract_integer,
                public string $abstract_string,
            ) {
            }

            public static function morph(array $properties): ?string
            {
                return match ($properties['variant']) {
                    PropertyMorphableEnum::A => TestValidationCustomMessagePropertyMorphableDataA::class,
                    default => null,
                };
            }

            public static function messages()
            {
                return [
                    'abstract_integer.max' => 'Abstract class integer test message.',
                ];
            }

            public static function attributes()
            {
                return [
                    'abstract_string' => '[Abstract String]',
                ];
            }
        }

        class TestValidationCustomMessagePropertyMorphableDataA extends TestValidationCustomMessageAbstractPropertyMorphableData
        {
            public function __construct(
                int $abstract_integer,
                string $abstract_string,
                #[Max(1)]
                public int $concrete_integer,
                public string $concrete_string,
            ) {
                parent::__construct(PropertyMorphableEnum::A, $abstract_integer, $abstract_string);
            }

            public static function messages()
            {
                return [
                    ...parent::messages(),
                    'concrete_integer.max' => 'Concrete class integer test message.',
                ];
            }

            public static function attributes()
            {
                return [
                    ...parent::attributes(),
                    'concrete_string' => '[Concrete String]',
                ];
            }
        }

        DataValidationAsserter::for(TestValidationCustomMessagePropertyMorphableDataA::class)
            ->assertErrors([
                'variant' => 'a',
                'abstract_integer' => 2,
                'concrete_integer' => 2,
            ], [
                'concrete_integer' => ['Concrete class integer test message.'],
                'concrete_string' => ['The [Concrete String] field is required.'],
                'abstract_integer' => ['Abstract class integer test message.'],
                'abstract_string' => ['The [Abstract String] field is required.'],
            ]);
    });

    it('can validate collections of property-morphable data with custom messages and attributes', function () {
        class TestCustomMessagesInCollectionOfPropertyMorphableData extends Data
        {
            public function __construct(
                /**
                 * @var array<TestCustomMessageOfPropertyMorphableData>
                 */
                public array $items,
            ) {
            }
        }

        abstract class TestCustomMessageOfPropertyMorphableData extends Data implements PropertyMorphableData
        {
            public function __construct(
                #[PropertyForMorph]
                public PropertyMorphableEnum $variant,
                #[Max(1)]
                public int $abstract_integer,
                public string $abstract_string,
            ) {
            }

            public static function morph(array $properties): ?string
            {
                return match ($properties['variant']) {
                    PropertyMorphableEnum::A => TestCustomMessagePropertyMorphableDataA::class,
                    PropertyMorphableEnum::B => TestCustomMessagePropertyMorphableDataB::class,
                    default => null,
                };
            }

            public static function messages()
            {
                return [
                    'abstract_integer.max' => 'Abstract class integer test message.',
                ];
            }

            public static function attributes()
            {
                return [
                    'abstract_string' => '[Abstract String]',
                ];
            }
        }

        class TestCustomMessagePropertyMorphableDataA extends TestCustomMessageOfPropertyMorphableData
        {
            public function __construct(
                int $abstract_integer,
                string $abstract_string,
                #[Max(1)]
                public int $concrete_integer,
                public string $concrete_string,
            ) {
                parent::__construct(PropertyMorphableEnum::A, $abstract_integer, $abstract_string);
            }

            public static function messages()
            {
                return [
                    ...parent::messages(),
                    'concrete_integer.max' => 'Concrete class A integer test message.',
                ];
            }

            public static function attributes()
            {
                return [
                    ...parent::attributes(),
                    'concrete_string' => '[Concrete String A]',
                ];
            }
        }

        class TestCustomMessagePropertyMorphableDataB extends TestCustomMessageOfPropertyMorphableData
        {
            public function __construct(
                int $abstract_integer,
                string $abstract_string,
                #[Max(1)]
                public int $concrete_integer,
                public string $concrete_string,
            ) {
                parent::__construct(PropertyMorphableEnum::B, $abstract_integer, $abstract_string);
            }

            public static function messages()
            {
                return [
                    ...parent::messages(),
                    'abstract_integer.max' => 'Concrete Class B override of Abstract class integer test message.',
                    'concrete_integer.max' => 'Concrete class B integer test message.',
                ];
            }

            public static function attributes()
            {
                return [
                    ...parent::attributes(),
                    'concrete_string' => '[Concrete String B]',
                ];
            }
        }

        DataValidationAsserter::for(TestCustomMessagesInCollectionOfPropertyMorphableData::class)
            ->assertErrors([
                'items' => [
                    [
                        'variant' => 'a',
                        'abstract_integer' => 2,
                        'concrete_integer' => 2,
                    ],
                    [
                        'variant' => 'invalid',
                        'abstract_integer' => 2,
                        'concrete_integer' => 2,
                    ],
                    [
                        'variant' => 'b',
                        'abstract_integer' => 2,
                        'concrete_integer' => 2,
                    ],
                ]], [
                'items.0.concrete_integer' => ['Concrete class A integer test message.'],
                'items.0.concrete_string' => ['The [Concrete String A] field is required.'],
                'items.0.abstract_integer' => ['Abstract class integer test message.'],
                'items.0.abstract_string' => ['The [Abstract String] field is required.'],

                'items.1.variant' => [
                    'The selected items.1.variant is invalid.',
                    'The selected items.1.variant is invalid for morph.',
                ],
                'items.1.abstract_integer' => ['Abstract class integer test message.'],
                'items.1.abstract_string' => ['The [Abstract String] field is required.'],

                'items.2.concrete_integer' => ['Concrete class B integer test message.'],
                'items.2.concrete_string' => ['The [Concrete String B] field is required.'],
                'items.2.abstract_integer' => ['Concrete Class B override of Abstract class integer test message.'],
                'items.2.abstract_string' => ['The [Abstract String] field is required.'],
            ]);
    });

    it('can validate property-morphable data with a default', function () {
        abstract class TestValidationAbstractPropertyMorphableDefaultData extends Data implements PropertyMorphableData
        {
            #[\Spatie\LaravelData\Attributes\PropertyForMorph]
            public PropertyMorphableEnum $variant = PropertyMorphableEnum::A;

            public static function morph(array $properties): ?string
            {
                return match ($properties['variant'] ?? null) {
                    PropertyMorphableEnum::A => TestValidationPropertyMorphableDefaultDataA::class,
                    default => null,
                };
            }
        }

        class TestValidationPropertyMorphableDefaultDataA extends TestValidationAbstractPropertyMorphableDefaultData
        {
            public function __construct(public string $a, public DummyBackedEnum $enum)
            {
                $this->variant = PropertyMorphableEnum::A;
            }
        }

        DataValidationAsserter::for(TestValidationAbstractPropertyMorphableDefaultData::class)
            ->assertErrors([], [
                'a' => ['The a field is required.'],
                'enum' => ['The enum field is required.'],
            ])
            ->assertOk([
                'a' => 'foo',
                'enum' => 'foo',
            ])
            ->assertOk([
                'variant' => 'a',
                'a' => 'foo',
                'enum' => 'foo',
            ]);
    });

    it('can validate property-morphable data inside an array of non-morphable data', function () {
        abstract class TestValidationNestedMorphableAbstractData extends Data implements PropertyMorphableData
        {
            public function __construct(
                #[PropertyForMorph]
                public string $type,
            ) {
            }

            public static function morph(array $properties): ?string
            {
                return match ($properties['type']) {
                    'a' => TestValidationNestedMorphableDataA::class,
                    'b' => TestValidationNestedMorphableDataB::class,
                    default => null,
                };
            }
        }

        class TestValidationNestedMorphableDataA extends TestValidationNestedMorphableAbstractData
        {
            public function __construct(
                public string $a_string,
                public string $a_other_string,
            ) {
                parent::__construct('a');
            }

            public static function messages()
            {
                return [
                    'a_string.required' => 'Data A string required test.',
                ];
            }

            public static function attributes()
            {
                return [
                    'a_other_string' => '[A Other String]',
                ];
            }
        }

        class TestValidationNestedMorphableDataB extends TestValidationNestedMorphableAbstractData
        {
            public function __construct(
                public float $b_float,
            ) {
                parent::__construct('b');
            }
        }

        class TestValidationNestedMorphableWrapperData extends Data
        {
            public function __construct(
                public ?TestValidationNestedMorphableAbstractData $morphable,
            ) {
            }
        }

        class TestValidationNestedMorphableCollectionData extends Data
        {
            public function __construct(
                /** @var TestValidationNestedMorphableWrapperData[] */
                public array $items,
            ) {
            }
        }

        DataValidationAsserter::for(TestValidationNestedMorphableCollectionData::class)
            ->assertOk([
                'items' => [
                    ['morphable' => ['type' => 'a', 'a_string' => 'foo', 'a_other_string' => 'bar']],
                    ['morphable' => null],
                    ['morphable' => ['type' => 'b', 'b_float' => 1500.5]],
                ],
            ])
            ->assertErrors([
                'items' => [
                    ['morphable' => ['type' => 'a']],
                    ['morphable' => ['type' => 'b']],
                    ['morphable' => ['type' => 'invalid']],
                ],
            ], [
                'items.0.morphable.a_string' => ['Data A string required test.'],
                'items.0.morphable.a_other_string' => ['The [A Other String] field is required.'],
                'items.1.morphable.b_float' => ['The items.1.morphable.b float field is required.'],
                'items.2.morphable.type' => ['The selected items.2.morphable.type is invalid for morph.'],
            ]);
    });
});

describe('scenarios', function () {
    it('only applies scenario rules when the scenario is active', function () {
        $dataClass = new class () extends Data {
            #[RulesWhenScenario('store', new Required(), new Min(8))]
            public ?string $password = null;
        };

        DataValidationAsserter::for($dataClass)
            ->assertRules(['password' => ['nullable', 'string']], ['password' => 'secret'])
            ->assertOk(['password' => 'secret'])
            ->assertRules([
                'password' => ['nullable', 'string', 'required', 'min:8'],
            ], ['password' => 'secret'], scenario: 'store')
            ->assertErrors(['password' => 'secret'], [
                'password' => ['The password field must be at least 8 characters.'],
            ], scenario: 'store')
            ->assertRules(['password' => ['nullable', 'string']], ['password' => 'secret'], scenario: 'update')
            ->assertOk(['password' => 'secret'], scenario: 'update');
    });

    it('accepts string, array and rule object rules for a scenario', function () {
        $dataClass = new class () extends Data {
            #[RulesWhenScenario('store', 'required|min:3', ['max:10'], new LaravelIn(['admin', 'user']))]
            public ?string $role = null;
        };

        DataValidationAsserter::for($dataClass)
            ->assertRules([
                'role' => ['nullable', 'string', 'required', 'min:3', 'max:10', new LaravelIn(['admin', 'user'])],
            ], ['role' => 'admin'], scenario: 'store')
            ->assertOk(['role' => 'admin'], scenario: 'store')
            ->assertErrors(['role' => 'ab'], [
                'role' => ['The role field must be at least 3 characters.', 'The selected role is invalid.'],
            ], scenario: 'store');
    });

    it('requires an optional property in a scenario but skips a property with a default value', function () {
        $dataClass = new class () extends Data {
            #[RulesWhenScenario('store', new Required())]
            public Optional|string $password;

            #[RulesWhenScenario('store', new Required())]
            public ?string $nickname = null;
        };

        DataValidationAsserter::for($dataClass)
            ->assertRules(['password' => ['sometimes', 'string']])
            ->assertOk([])
            ->assertRules(['password' => ['string', 'required']], scenario: 'store')
            ->assertErrors([], ['password' => ['The password field is required.']], scenario: 'store');
    });

    it('passes the scenario to nested data and collections', function () {
        class TestValidationScenarioNestedData extends Data
        {
            public function __construct(
                public string $role,
                #[RulesWhenScenario('store', new RequiredIf('role', 'admin'), new Min(8))]
                public Optional|string $password,
            ) {
            }
        }

        $parentClass = new class () extends Data {
            public TestValidationScenarioNestedData $user;

            /** @var array<\Spatie\LaravelData\Tests\TestValidationScenarioNestedData> */
            public array $users;
        };

        $payload = [
            'user' => ['role' => 'admin'],
            'users' => [
                ['role' => 'admin'],
                ['role' => 'user', 'password' => 'short'],
            ],
        ];

        DataValidationAsserter::for($parentClass)
            ->assertRules([
                'user' => ['required', 'array'],
                'user.role' => ['required', 'string'],
                'user.password' => ['sometimes', 'string'],
                'users' => ['present', 'array'],
                'users.0.role' => ['required', 'string'],
                'users.0.password' => ['sometimes', 'string'],
                'users.1.role' => ['required', 'string'],
                'users.1.password' => ['sometimes', 'string'],
            ], $payload)
            ->assertOk($payload)
            ->assertRules([
                'user' => ['required', 'array'],
                'user.role' => ['required', 'string'],
                'user.password' => ['string', 'required_if:user.role,admin', 'min:8'],
                'users' => ['present', 'array'],
                'users.0.role' => ['required', 'string'],
                'users.0.password' => ['string', 'required_if:users.0.role,admin', 'min:8'],
                'users.1.role' => ['required', 'string'],
                'users.1.password' => ['string', 'required_if:users.1.role,admin', 'min:8'],
            ], $payload, scenario: 'store')
            ->assertErrors($payload, [
                'user.password' => ['The user.password field is required when user.role is admin.'],
                'users.0.password' => ['The users.0.password field is required when users.0.role is admin.'],
                'users.1.password' => ['The users.1.password field must be at least 8 characters.'],
            ], scenario: 'store');
    });

    it('passes the scenario to collections of a data object with a rules method', function () {
        class TestValidationScenarioItemData extends Data
        {
            public function __construct(
                #[RulesWhenScenario('store', new Required())]
                public Optional|string $password,
            ) {
            }
        }

        $dataClass = new class () extends Data {
            /** @var array<\Spatie\LaravelData\Tests\TestValidationScenarioItemData> */
            public array $items;

            public static function rules(): array
            {
                return [];
            }
        };

        DataValidationAsserter::for($dataClass)
            ->assertRules([
                'items' => ['present', 'array'],
                'items.0.password' => ['sometimes', 'string'],
            ], ['items' => [[]]])
            ->assertOk(['items' => [[]]])
            ->assertRules([
                'items' => ['present', 'array'],
                'items.0.password' => ['string', 'required'],
            ], ['items' => [[]]], scenario: 'store')
            ->assertErrors(['items' => [[]]], [
                'items.0.password' => ['The items.0.password field is required.'],
            ], scenario: 'store');
    });

    it('can set the scenario on an injected data object', function () {
        class TestValidationScenarioInjectedData extends Data
        {
            public function __construct(
                public string $name,
                #[RulesWhenScenario('store', new Required())]
                public Optional|string $password,
            ) {
            }
        }

        class TestValidationScenarioController
        {
            public function update(#[DataScenario('store')] TestValidationScenarioInjectedData $data): TestValidationScenarioInjectedData
            {
                return $data;
            }
        }

        Route::post('/users', fn (#[DataScenario('store')] TestValidationScenarioInjectedData $data) => $data);
        Route::put('/users', fn (TestValidationScenarioInjectedData $data) => $data);
        Route::patch('/users', [TestValidationScenarioController::class, 'update']);

        postJson('/users', ['name' => 'Ruben'])->assertJsonValidationErrors(['password' => 'The password field is required.']);
        putJson('/users', ['name' => 'Ruben'])->assertOk();
        patchJson('/users', ['name' => 'Ruben'])->assertJsonValidationErrors(['password' => 'The password field is required.']);
    })->skip(fn () => version_compare(app()->version(), '13.15.0', '<'), 'Requires Laravel 13.15 or higher');

    it('accepts one or more scenarios as strings or enums', function () {
        $dataClass = new class () extends Data {
            #[RulesWhenScenario([DummyBackedEnum::FOO, DummyUnitEnum::FOO], new Required())]
            public Optional|string $password;
        };

        DataValidationAsserter::for($dataClass)
            ->assertRules(['password' => ['string', 'required']], scenario: DummyBackedEnum::FOO)
            ->assertErrors([], scenario: DummyBackedEnum::FOO)
            ->assertRules(['password' => ['string', 'required']], scenario: 'foo')
            ->assertErrors([], scenario: 'foo')
            ->assertRules(['password' => ['string', 'required']], scenario: DummyUnitEnum::FOO)
            ->assertErrors([], scenario: DummyUnitEnum::FOO)
            ->assertRules(['password' => ['sometimes', 'string']], scenario: DummyBackedEnum::BOO)
            ->assertOk([], scenario: DummyBackedEnum::BOO);
    });

    it('passes the scenario as it was set to the rules method', function () {
        $dataClass = new class () extends Data {
            public string $name;

            public static function rules(ValidationContext $context): array
            {
                return $context->scenario === DummyBackedEnum::FOO
                    ? ['name' => ['required', 'min:3']]
                    : ['name' => ['required']];
            }
        };

        DataValidationAsserter::for($dataClass)
            ->assertRules(['name' => ['required', 'min:3']], ['name' => 'Ru'], scenario: DummyBackedEnum::FOO)
            ->assertErrors(['name' => 'Ru'], [
                'name' => ['The name field must be at least 3 characters.'],
            ], scenario: DummyBackedEnum::FOO)
            ->assertRules(['name' => ['required']], ['name' => 'Ru'], scenario: 'foo')
            ->assertOk(['name' => 'Ru'], scenario: 'foo');
    });
});

it('uses the child constructor to decide if a property promoted in a parent constructor is required', function () {
    abstract class TestValidationInheritedDefaultParentData extends Data
    {
        public function __construct(
            public string $string = 'parent',
        ) {
        }
    }

    $childWithDefault = new class () extends TestValidationInheritedDefaultParentData {
        public function __construct(string $string = 'child')
        {
            parent::__construct($string);
        }
    };

    $childWithoutDefault = new class ('value') extends TestValidationInheritedDefaultParentData {
        public function __construct(string $string)
        {
            parent::__construct($string);
        }
    };

    DataValidationAsserter::for($childWithDefault)
        ->assertOk([]);

    DataValidationAsserter::for($childWithoutDefault)
        ->assertErrors([], [
            'string' => ['The string field is required.'],
        ]);
});

describe('keyed collections with dots in the keys', function () {
    it('can validate a keyed collection with dots in the keys', function () {
        class TestValidationDottedKeyCollectionData extends Data
        {
            /** @var array<\Spatie\LaravelData\Tests\Fakes\SimpleData> */
            public array $translations;
        }

        DataValidationAsserter::for(TestValidationDottedKeyCollectionData::class)
            ->assertOk([
                'translations' => [
                    'en.greeting' => ['string' => 'hello'],
                    'plain' => ['string' => 'hello'],
                ],
            ])
            ->assertErrors([
                'translations' => [
                    'en.greeting' => ['string' => null],
                    'nl.greeting' => 'not an array',
                ],
            ], [
                'translations.en.greeting.string' => ['The translations.en.greeting.string field is required.'],
                'translations.nl.greeting' => ['The translations.nl.greeting field must be an array.'],
            ])
            ->assertRules([
                'translations' => ['present', 'array'],
                'translations.en\.greeting.string' => ['required', 'string'],
            ], [
                'translations' => ['en.greeting' => ['string' => 'hello']],
            ]);

        $data = TestValidationDottedKeyCollectionData::validateAndCreate([
            'translations' => ['en.greeting' => ['string' => 'hello']],
        ]);

        expect($data->translations)->toEqual(['en.greeting' => new SimpleData('hello')]);
    });

    it('validates values nested below a key with dots', function () {
        class TestValidationDottedKeyItemData extends Data
        {
            public function __construct(
                /** @var array<\Spatie\LaravelData\Tests\Fakes\SimpleData> */
                public array $children,
                public ?SimpleData $nullable,
                public SimpleData|Optional $optional,
                #[Max(3)]
                public string $default = 'abc',
            ) {
            }
        }

        class TestValidationDottedKeyNestedData extends Data
        {
            /** @var array<\Spatie\LaravelData\Tests\TestValidationDottedKeyItemData> */
            public array $items;
        }

        DataValidationAsserter::for(TestValidationDottedKeyNestedData::class)
            ->assertOk([
                'items' => [
                    'a.b' => [
                        'children' => ['c.d' => ['string' => 'hello']],
                        'nullable' => ['string' => 'hello'],
                        'optional' => ['string' => 'hello'],
                        'default' => 'abc',
                    ],
                    'e.f' => [
                        'children' => [],
                        'nullable' => null,
                    ],
                ],
            ])
            ->assertErrors([
                'items' => [
                    'a.b' => [
                        'children' => ['c.d' => ['string' => null]],
                        'nullable' => ['string' => null],
                        'optional' => ['string' => null],
                        'default' => 'too long',
                    ],
                ],
            ], [
                'items.a.b.children.c.d.string' => ['The items.a.b.children.c.d.string field is required.'],
                'items.a.b.nullable.string' => ['The items.a.b.nullable.string field is required.'],
                'items.a.b.optional.string' => ['The items.a.b.optional.string field is required.'],
                'items.a.b.default' => ['The items.a.b.default field must not be greater than 3 characters.'],
            ])
            ->assertRules([
                'items' => ['present', 'array'],
                'items.a\.b.children' => ['present', 'array'],
                'items.a\.b.children.c\.d.string' => ['required', 'string'],
                'items.a\.b.nullable' => ['nullable', 'array'],
                'items.a\.b.nullable.string' => ['required', 'string'],
                'items.a\.b.optional' => ['sometimes', 'array'],
                'items.a\.b.optional.string' => ['required', 'string'],
                'items.a\.b.default' => ['required', 'string', 'max:3'],
                'items.e\.f.children' => ['present', 'array'],
                'items.e\.f.nullable' => ['nullable', 'array'],
                'items.e\.f.optional' => ['sometimes', 'array'],
            ], [
                'items' => [
                    'a.b' => [
                        'children' => ['c.d' => ['string' => 'hello']],
                        'nullable' => ['string' => 'hello'],
                        'optional' => ['string' => 'hello'],
                        'default' => 'abc',
                    ],
                    'e.f' => [
                        'children' => [],
                        'nullable' => null,
                    ],
                ],
            ]);
    });

    it('can use a reference to another field below a key with dots', function () {
        class TestValidationDottedKeyReferenceData extends Data
        {
            /** @var array<\Spatie\LaravelData\Tests\Fakes\DataWithReferenceFieldValidationAttribute> */
            public array $items;
        }

        DataValidationAsserter::for(TestValidationDottedKeyReferenceData::class)
            ->assertOk([
                'items' => ['a.b' => ['check_string' => '0']],
            ])
            ->assertErrors([
                'items' => ['a.b' => ['check_string' => '1']],
            ])
            ->assertRules([
                'items' => ['present', 'array'],
                'items.a\.b.check_string' => ['required', 'boolean'],
                'items.a\.b.string' => ['string', 'required_if:items.a\.b.check_string,true'],
            ], [
                'items' => ['a.b' => ['check_string' => '1']],
            ]);
    });

    it('passes the payload below a key with dots to the rules method', function () {
        class TestValidationDottedKeyContextItemData extends Data
        {
            public string $string;

            public bool $strict = false;

            public static function rules(ValidationContext $context): array
            {
                if (! ($context->payload['strict'] ?? false)) {
                    return [];
                }

                return ['string' => ['required', 'string', 'max:2']];
            }
        }

        class TestValidationDottedKeyContextData extends Data
        {
            /** @var array<\Spatie\LaravelData\Tests\TestValidationDottedKeyContextItemData> */
            public array $items;
        }

        DataValidationAsserter::for(TestValidationDottedKeyContextData::class)
            ->assertOk([
                'items' => ['a.b' => ['string' => 'hello']],
            ])
            ->assertErrors([
                'items' => ['a.b' => ['string' => 'hello', 'strict' => true]],
            ], [
                'items.a.b.string' => ['The items.a.b.string field must not be greater than 2 characters.'],
            ])
            ->assertRules([
                'items' => ['present', 'array'],
                'items.a\.b.string' => ['required', 'string', 'max:2'],
                'items.a\.b.strict' => ['required', 'boolean'],
                'items.c\.d.string' => ['required', 'string'],
            ], [
                'items' => [
                    'a.b' => ['string' => 'hello', 'strict' => true],
                    'c.d' => ['string' => 'hello'],
                ],
            ]);
    });

    it('uses the messages and attributes of property-morphable data below a key with dots', function () {
        abstract class TestValidationDottedKeyMessagesAbstractData extends Data implements PropertyMorphableData
        {
            public function __construct(
                #[PropertyForMorph]
                public string $type,
            ) {
            }

            public static function morph(array $properties): ?string
            {
                return match ($properties['type']) {
                    'a' => TestValidationDottedKeyMessagesDataA::class,
                    default => null,
                };
            }
        }

        class TestValidationDottedKeyMessagesDataA extends TestValidationDottedKeyMessagesAbstractData
        {
            public function __construct(
                public string $string,
                public string $other,
            ) {
                parent::__construct('a');
            }

            public static function messages(): array
            {
                return ['string.required' => 'A custom message'];
            }

            public static function attributes(): array
            {
                return ['other' => 'custom attribute'];
            }
        }

        class TestValidationDottedKeyMessagesItemData extends Data
        {
            public ?TestValidationDottedKeyMessagesAbstractData $morphable;
        }

        class TestValidationDottedKeyMessagesData extends Data
        {
            /** @var array<\Spatie\LaravelData\Tests\TestValidationDottedKeyMessagesItemData> */
            public array $items;

            /** @var array<\Spatie\LaravelData\Tests\TestValidationDottedKeyMessagesAbstractData> */
            public array $morphables;
        }

        DataValidationAsserter::for(TestValidationDottedKeyMessagesData::class)->assertErrors([
            'items' => ['a.b' => ['morphable' => ['type' => 'a']]],
            'morphables' => ['c.d' => ['type' => 'a']],
        ], [
            'items.a.b.morphable.string' => ['A custom message'],
            'items.a.b.morphable.other' => ['The custom attribute field is required.'],
            'morphables.c.d.string' => ['A custom message'],
            'morphables.c.d.other' => ['The custom attribute field is required.'],
        ]);
    });

    it('keeps dots in mapped names and rules as nesting below a key with dots', function () {
        class TestValidationDottedKeyMappedItemData extends Data
        {
            #[MapInputName('meta.title')]
            public string $title;

            public static function rules(): array
            {
                return ['meta.subtitle' => ['required']];
            }
        }

        class TestValidationDottedKeyMappedData extends Data
        {
            /** @var array<\Spatie\LaravelData\Tests\TestValidationDottedKeyMappedItemData> */
            public array $items;
        }

        DataValidationAsserter::for(TestValidationDottedKeyMappedData::class)
            ->assertOk([
                'items' => ['a.b' => ['meta' => ['title' => 'hello', 'subtitle' => 'world']]],
            ])
            ->assertErrors([
                'items' => ['a.b' => ['meta' => []]],
            ], [
                'items.a.b.meta.title' => ['The items.a.b.meta.title field is required.'],
                'items.a.b.meta.subtitle' => ['The items.a.b.meta.subtitle field is required.'],
            ])
            ->assertRules([
                'items' => ['present', 'array'],
                'items.a\.b.meta.title' => ['required', 'string'],
                'items.a\.b.meta.subtitle' => ['required'],
            ], [
                'items' => ['a.b' => ['meta' => ['title' => 'hello', 'subtitle' => 'world']]],
            ]);
    });
});
