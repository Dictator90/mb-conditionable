# Обзор проекта Conditionable

## Тип проекта
PHP-библиотека для построения и вычисления сложных условных логических структур с fluent API.

## Основные технологии
- PHP 8.1+
- Composer для автозагрузки и управления зависимостями
- PHPUnit для тестирования

## Архитектура проекта

### Основные классы
1. **Condition** (`src/Condition.php`) - представляет отдельное условие с target, operator и value
2. **ConditionTree** (`src/ConditionTree.php`) - представляет дерево условий с логикой AND/OR и поддержкой вложенных условий
3. **Conditionable Trait** (`src/Traits/Conditionable.php`) - трейт для интеграции возможностей в другие классы
4. **HasClassWhere Trait** (`src/Traits/HasClassWhere.php`) - трейт с методами для работы с классами
5. **Action Registry** (`src/Actions/ActionRegistry.php`) - реестр операторов и их реализаций

### Директории
- `src/` - основной исходный код
  - `Actions/` - реализации операторов сравнения
  - `Context/` - система контекстов для разрешения значений
  - `Contracts/` - интерфейсы
  - `Traits/` - трейты для расширения функциональности
- `tests/` - тесты PHPUnit
- `vendor/` - зависимости Composer (не включен в репозиторий)

## Ключевые функции

### Поддерживаемые операторы
- Сравнения: `=`, `===`, `<>`, `!==`, `>`, `>=`, `<`, `<=`
- Проверки на вхождение: `in`, `between`
- Строковые операции: `like`, `regex`
- Операции с классами: `instanceof`, `implement`, `extends`, `uses_trait`, `has_method`, `has_property`, `has_public_property`

### Особенности
- Fluent API для построения условий
- Контекстная система для разрешения значений из объектов, массивов и классов
- Поддержка callable в условиях
- Вложенные условия с разной логикой (AND/OR)
- Возможность отрицания условий
- Trait для интеграции в пользовательские классы
- Расширяемость через пользовательские операторы

## Сборка и запуск

### Установка зависимостей
```bash
composer install
```

### Запуск тестов
```bash
./vendor/bin/phpunit
```

### Использование в проектах
```bash
composer require mb4it/conditionable
```

## Правила разработки

### Стиль кодирования
- Следование стандартам PSR-12
- Типизация согласно возможностям PHP 8.1+
- Использование строгой типизации (declare(strict_types=1))

### Тестирование
- Использование PHPUnit 10.0+
- Каждый оператор покрывается unit-тестами
- Тестирование различных сценариев использования

### Расширяемость
- Новые операторы реализуют `ActionInterface`
- Регистрация через `ActionRegistry::register()`
- Следование принципам SOLID

## Примеры использования

### Простое условие
```php
$result = condition()
    ->where(fn() => time(), '>', 0)
    ->calculate()
    ->result();
```

### Работа с контекстом
```php
class User {
    public string $name = 'John';
    public int $age = 25;
}

$user = new User();

$result = condition()
    ->context($user, 'u')
    ->where('u.name', 'John')
    ->where('u.age', '>=', 18)
    ->calculate()
    ->result();
```

### Использование трейта
```php
use MB\Support\Conditionable\Traits\Conditionable;

class Product {
    use Conditionable;
    
    public float $price = 150.0;
    public string $category = 'electronics';
}

$product = new Product();

$result = $product->condition()
    ->where('this.price', '>', 100)
    ->where('this.category', 'electronics')
    ->calculate()
    ->result();
```