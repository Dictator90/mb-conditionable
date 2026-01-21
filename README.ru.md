# MB Conditionable

Легковесная PHP-библиотека с fluent API для построения и вычисления сложных условных выражений.

[![PHP >= 8.1](https://img.shields.io/badge/PHP-%3E%3D%208.1-777BB4?logo=php)](https://php.net)
[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg)](https://opensource.org/licenses/MIT)

## Возможности

- **Fluent-интерфейс** - Цепочки вызовов для интуитивного построения условий
- **Логика AND/OR** - Комбинирование условий с логическими операторами
- **Вложенные условия** - Поддержка подфильтров и сложных логических деревьев
- **Разрешение контекстов** - Получение значений из объектов, массивов, классов и callable-функций
- **Ленивое вычисление** - Результаты вычисляются только при необходимости
- **Расширяемые действия** - Регистрация собственных операторов сравнения

## Установка

```bash
composer require mb4it/conditionable
```

## Быстрый старт

```php
$condition = condition();
// или ConditionTree::create();
$result = $condition
    ->where('name', '=', 'John')
    ->where('age', '>', 18)
    ->calculate()
    ->result(); // true или false
```

## Использование

### Базовые условия

```php
// Три аргумента: target, operator, value
->where('price', '>', 100)

// Два аргумента: target, value (оператор по умолчанию '=')
->where('status', 'active')

// Один аргумент: target (оператор '=', значение true)
->where('isValid')
```

### Контекстные объекты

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

### Контекст массива

```php
$data = ['age' => 25, 'city' => 'New York'];

$result = condition()
    ->context($data, 'user')
    ->where('user.age', '>', 18)
    ->calculate()
    ->result();
```

### Логические операции

```php
// Логика AND (по умолчанию)
$result = condition()
    ->where('status', 'active')
    ->where('type', 'premium')
    ->calculate()
    ->result();

// Логика OR
$result = condition()
    ->logic('or')
    ->where('status', 'active')
    ->where('type', 'premium')
    ->calculate()
    ->result();
```

### Вложенные условия

```php
$inner = condition()
    ->where('score', '>', 100);

$result = condition()
    ->where('isValid', true)
    ->where($inner)  // Вложенное условие
    ->calculate()
    ->result();
```

### Специальные операторы

```php
// IN
->whereIn('status', ['active', 'pending'])

// BETWEEN
->whereBetween('age', 18, 65)

// LIKE (с поддержкой % как подстановочного символа)
->whereLike('name', 'John%')
->whereLike('email', '%@example.com')

// Проверки на NULL
->whereNull('deleted_at')
->whereNotNull('published_at')
```

### Ленивое вычисление

```php
$result = condition()
    ->where('isValid', true)
    ->calculate()
    ->then(
        onTrue: fn() => echo 'Условие выполнено!',
        onFalse: fn() => echo 'Условие не выполнено!'
    )
    ->finally(fn() => cleanup());
```

### Отрицание

```php
// Отрицание одного условия
->whereNot('status', '=', 'banned')

// Отрицание всего дерева условий
->negative()
```

### Пользовательские действия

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
        return /* ваша логика сравнения */;
    }
}

// Регистрация действия
ActionRegistry::register(MyAction::class);

// Использование
condition()
    ->where('field', 'myOperator', $value)
    ->calculate();
```
### Использование с трейтом

Добавьте функциональность условий напрямую в свои классы с помощью трейта `Conditionable`:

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

// Постройте условия, используя класс как контекст
$result = $user->condition()
    ->where('this.name', 'John')
    ->where('this.age', '>=', 18)
    ->calculate()
    ->result(); // true или false

// Или используйте метод check() для быстрой проверки
$passed = $user->check(['name', 'John'], ['age', '>=', 18]); // true или false
```

## Доступные операторы

| Оператор | Класс | Описание |
|----------|-------|----------|
| `=`, `==` | `EqualAction` | Нестрогое равенство |
| `===` | `EqualStrictAction` | Строгое равенство |
| `!=`, `<>` | `UnequalAction` | Нестрогое неравенство |
| `!==` | `UnequalStrictAction` | Строгое неравенство |
| `>` | `GreaterAction` | Больше |
| `>=` | `GreaterEqualAction` | Больше или равно |
| `<` | `LessAction` | Меньше |
| `<=` | `LessEqualAction` | Меньше или равно |
| `in` | `InAction` | Значение в списке |
| `between` | `BetweenAction` | Значение в диапазоне [мин, макс] |
| `like` | `LikeAction` | Поиск по шаблону |

## Требования

- PHP >= 8.1

## Тестирование

```bash
./vendor/bin/phpunit tests/ConditionTest.php
```

## Лицензия

Этот проект распространяется под лицензией MIT.