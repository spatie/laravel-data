---
title: Scenarios
weight: 8
---

Sometimes a data object needs different rules depending on the action. For example, a password is required when a user is created, but optional when the user is updated. A scenario lets you use one data object for both actions.

A scenario is a string or an enum.

## Adding rules for a scenario

Wrap the rules in a `RulesWhenScenario` attribute. They are only added when that scenario is active:

```php
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Required;
use Spatie\LaravelData\Attributes\Validation\RulesWhenScenario;

class UserData extends Data
{
    public function __construct(
        public string $name,
        #[RulesWhenScenario('store', new Required(), new Min(8))]
        public ?string $password = null,
    ) {
    }
}
```

Besides validation attributes, `RulesWhenScenario` accepts the same rules as the `Rule` attribute: strings, arrays and Laravel rule objects:

```php
use Illuminate\Validation\Rules\In;

#[RulesWhenScenario('store', 'required|min:8')]
public ?string $password = null;

#[RulesWhenScenario('store', ['required'], new In(['admin', 'user']))]
public ?string $role = null;
```

A rule can apply to more than one scenario:

```php
#[RulesWhenScenario(['store', 'import'], new Required())]
public ?string $password = null;
```

Rules outside a `RulesWhenScenario` attribute always apply.

## Setting the scenario

Pass the scenario when you create the data object:

```php
UserData::factory()->withScenario('store')->from($request);
```

When a data object is injected into a controller, add the `DataScenario` attribute to the parameter. This requires Laravel 13.15 or higher:

```php
use Spatie\LaravelData\Attributes\DataScenario;

class UsersController
{
    public function store(#[DataScenario('store')] UserData $data)
    {
        // ...
    }

    public function update(User $user, UserData $data)
    {
        // No scenario, so the password is optional
    }
}
```

The scenario is also used for nested data objects and collections of data objects.

## Properties with a default value

Normally, a property with a default value is not validated when it is missing from the payload. It just gets its default value.

When such a property has a `RulesWhenScenario` attribute for the active scenario, it is validated again. All its validation attributes are added, but no rules are inferred from its type:

```php
class UserData extends Data
{
    public function __construct(
        #[RulesWhenScenario('store', new Required(), new Min(8))]
        #[Max(20)]
        public ?string $password = null,
        #[RulesWhenScenario('store', new In(['user', 'admin']))]
        public string $role = 'user',
    ) {
    }
}
```

When both fields are missing in the `store` scenario:

* The password gets `required`, `min:8` and `max:20`, so it fails.
* The role only gets the `In` rule. That rule only checks a value when the field is present, so the role passes and gets its default value. No `required` rule is inferred from the `string` type.

So rules that check missing fields, like `Required`, `Present` or `Accepted`, make the field mandatory in that scenario. Other rules only apply when the field is sent.
