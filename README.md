# MB Conditionable

A lightweight PHP library providing a fluent API for building and evaluating complex conditional logic structures.

[![PHP >= 8.1](https://img.shields.io/badge/PHP-%3E%3D%208.1-777BB4?logo=php)](https://php.net)
[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg)](https://opensource.org/licenses/MIT)

## Features

- **Fluent Interface** - Chainable methods for intuitive condition building
- **AND/OR Logic** - Combine conditions with logical operators
- **Nested Conditions** - Support for sub-filters and complex logic trees
- **Context Resolution** - Resolve values from objects, arrays, classes, and callables
- **Lazy Evaluation** - Results are computed only when needed
- **Extensible Actions** - Register custom comparison operators

## Installation

```bash
composer require mb4it/conditionable
```

## Quick Start

```php
use function MB\Support\Conditionable\condition;

$result = condition()
    ->where('name', '=', 'John')
    ->where('age', '>', 18)
    ->calculate()
    ->result(); // true or false
```

## Usage

### Basic Conditions

```php
// Three arguments: target, operator, value
->where('price', '>', 100)

// Two arguments: target, value (operator defaults to '=')
->where('status', 'active')

// One argument: target (operator '=', value true)
->where('isValid')
```

### Context Objects

```php
$user = new User();
$user->name = 'Alice';
$user->age = 25;

$result = condition()
    ->context($user, 'u')
    ->where('u.name', 'Alice')
    ->where('u.age', '>=', 18)
    ->calculate()
    ->result();
```

### Array Context

```php
$data = ['age' => 25, 'city' => 'New York'];

$result = condition()
    ->context($data, 'user')
    ->where('user.age', '>', 18)
    ->calculate()
    ->result();
```

### Logical Operations

```php
// AND logic (default)
$result = condition()
    ->where('status', 'active')
    ->where('type', 'premium')
    ->calculate()
    ->result();

// OR logic
$result = condition()
    ->logic('or')
    ->where('status', 'active')
    ->where('type', 'premium')
    ->calculate()
    ->result();
```

### Nested Conditions

```php
$inner = condition()
    ->where('score', '>', 100);

$result = condition()
    ->where('isValid', true)
    ->where($inner)  // Nested condition
    ->calculate()
    ->result();
```

### Special Operators

```php
// IN
->whereIn('status', ['active', 'pending'])

// BETWEEN
->whereBetween('age', 18, 65)

// LIKE (with % wildcard support)
->whereLike('name', 'John%')
->whereLike('email', '%@example.com')

// NULL checks
->whereNull('deleted_at')
->whereNotNull('published_at')
```

### Lazy Evaluation

```php
$result = condition()
    ->where('isValid', true)
    ->calculate()
    ->then(
        onTrue: fn() => echo 'Condition passed!',
        onFalse: fn() => echo 'Condition failed!'
    )
    ->finally(fn() => cleanup());
```

### Negation

```php
// Negate a single condition
->whereNot('status', '=', 'banned')

// Negate the entire tree
->negative()
```

### Custom Actions

```php
use MB\Support\Conditionable\Actions\ActionRegistry;
use MB\Support\Conditionable\Contracts\ActionInterface;

class MyAction implements ActionInterface
{
    public static function operator(): string
    {
        return 'myOperator';
    }

    public static function handle($a, $b): bool
    {
        return /* your comparison logic */;
    }
}

// Register the action
ActionRegistry::register(MyAction::class);

// Use it
condition()
    ->where('field', 'myOperator', $value)
    ->calculate();
```

### Using with Trait

Add conditionable functionality directly to your classes using the `Conditionable` trait:

```php
use MB\Support\Conditionable\Traits\Conditionable;

class User
{
    use Conditionable;
    
    public string $name = 'John';
    public int $age = 25;
    public bool $isActive = true;
}

$user = new User();

// Build conditions using the class as context
// this - is alias for context User
$result = $user->condition()
    ->where('this.name', 'John')
    ->where('this.age', '>=', 18)
    ->calculate()
    ->then(
        onTrue: fn() => $logger->info('User is valid'),
        onFalse: fn() => $logger->info('User is invalid')
    )
    ->result();

// Or use the shortcut check() method (no need prefix this.)
$passed = $user->check(['name', 'John'], ['age', '>=', 18]);
// same as $user->check(['this.name', 'John'], ['this.age', '>=', 18])
// true or false
```

## Available Operators

| Operator | Class | Description |
|----------|-------|-------------|
| `=`, `==` | `EqualAction` | Loose equality |
| `===` | `EqualStrictAction` | Strict equality |
| `!=`, `<>` | `UnequalAction` | Loose inequality |
| `!==` | `UnequalStrictAction` | Strict inequality |
| `>` | `GreaterAction` | Greater than |
| `>=` | `GreaterEqualAction` | Greater than or equal |
| `<` | `LessAction` | Less than |
| `<=` | `LessEqualAction` | Less than or equal |
| `in` | `InAction` | Value in list |
| `between` | `BetweenAction` | Value in range [min, max] |
| `like` | `LikeAction` | Pattern matching |

## Requirements

- PHP >= 8.1
- 
## Testing

```bash
./vendor/bin/phpunit tests/ConditionTest.php
```
## License

This project is licensed under the MIT License.
