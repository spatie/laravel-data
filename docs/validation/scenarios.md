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
use Spatie\LaravelData\Optional;

class UserData extends Data
{
    public function __construct(
        public string $name,
        #[RulesWhenScenario('store', new Required(), new Min(8))]
        public Optional|string $password,
    ) {
    }
}
```

The password is `Optional`, so it can be left out when no scenario is set. A property that should be required in a scenario should not have a default value, see [below](#properties-with-a-default-value).

Besides validation attributes, `RulesWhenScenario` accepts the same rules as the `Rule` attribute: strings, arrays and Laravel rule objects:

```php
use Illuminate\Validation\Rules\In;

#[RulesWhenScenario('store', 'required|min:8')]
public Optional|string $password;

#[RulesWhenScenario('store', ['required'], new In(['admin', 'user']))]
public Optional|string $role;
```

A rule can apply to more than one scenario:

```php
#[RulesWhenScenario(['store', 'import'], new Required())]
public Optional|string $password;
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

A property with a default value is not validated when it is missing from the payload. It just gets its default value. This also happens when a scenario is active, so a `RulesWhenScenario` attribute on such a property does nothing when the field is missing:

```php
#[RulesWhenScenario('store', new Required())]
public ?string $password = null; // Not required in the store scenario when the password is missing
```

Use `Optional` instead of a default value for a property that is required in some scenarios:

```php
#[RulesWhenScenario('store', new Required())]
public Optional|string $password; // Required in the store scenario
```

The rules are still checked when the field is sent, also for a property with a default value.
