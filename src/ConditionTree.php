<?php

namespace MB\Support\Conditionable;

use InvalidArgumentException;
use MB\Support\Conditionable\Context\Registry;
use MB\Support\Conditionable\Context\Resolver;
use MB\Support\Conditionable\Contracts\ConditionInterface;
use MB\Support\Conditionable\Contracts\ConditionTreeInterface;

/**
 * Represents a tree of conditions that can be evaluated together.
 *
 * The tree supports logical operators (AND/OR) and can be negated.
 * Conditions can be added via the {@see where()} method or by directly
 * adding {@see ConditionInterface} or {@see ConditionTreeInterface} instances.
 */
class ConditionTree implements ConditionTreeInterface
{
    /** @var string Logical operator for AND */
    const LOGIC_AND = 'and';
    /** @var string Logical operator for OR */
    const LOGIC_OR = 'or';

    /** @var ConditionInterface[]|ConditionTreeInterface[] Array of conditions or sub‑trees */
    protected array $conditions = [];

    /** @var string Current logical operator ('and' or 'or') */
    protected string $logic;

    /** @var bool Whether the entire tree is negated */
    protected bool $isNegative = false;

    /** @var Registry Registry of context objects */
    protected Registry $contextRegistry;
    /** @var Resolver Resolver used to resolve context values */
    protected Resolver $resolver;

    /**
     * Constructor.
     *
     * @param array $contexts Optional array of context objects indexed by alias
     */
    public function __construct(array $contexts = [])
    {
        $this->logic = static::LOGIC_AND;
        $this->contextRegistry = new Registry();
        $this->resolver = new Resolver();

        if (!empty($contexts)) {
            foreach ($contexts as $alias => $context) {
                $this->context($context, $alias);
            }
        }
    }

    /**
     * Creates a new instance of the condition tree.
     *
     * @param array<string|int, class-string> $contexts Optional context array
     * @return static
     */
    public static function create(array $contexts = [])
    {
        return new self($contexts);
    }

    /**
     * Adds a context object to the registry.
     *
     * @param object|array|string $context Context object, array, or class name
     * @param string $alias alias for the context
     * @return static
     */
    public function context(object|array|string $context, string $alias): static
    {
        $this->contextRegistry->add($alias, $context);
        return $this;
    }

    /**
     * Sets a custom context registry.
     *
     * @param Registry $context Registry instance
     * @return static
     */
    public function setContext(Registry $context): static
    {
        $this->contextRegistry = $context;
        return $this;
    }

    /**
     * Clears the resolver cache.
     */
    public function clearCache(): void
    {
        $this->resolver->clean();
    }

    /**
     * Sets the logical operator for combining conditions.
     *
     * @param string $logic 'and' or 'or'
     * @return static
     * @throws InvalidArgumentException If an unknown logic is provided
     */
    public function logic($logic): static
    {
        if (!in_array(strtolower($logic), [static::LOGIC_AND, static::LOGIC_OR], true)) {
            throw new InvalidArgumentException("Unknown logic");
        }

        $this->logic = strtolower($logic);

        return $this;
    }

    /**
     * Sets whether the entire tree should be negated.
     *
     * @param bool $negative True to negate
     * @return static
     */
    public function negative(bool $negative = true): static
    {
        $this->isNegative = $negative;
        return $this;
    }

    /**
     * Adds a general condition to the tree.
     *
     * The method supports multiple signatures:
     * - where(target, operator, value)
     * - where(target, value) (operator defaults to '=')
     * - where(target) (boolean field, operator defaults to '=', value defaults to true)
     * - where(ConditionTree) (sub‑tree)
     * - where(['Class', 'method'], operator, value)
     *
     * @param mixed ...$condition Condition parameters
     * @return static
     * @throws InvalidArgumentException
     */
    public function where(...$condition): static
    {
        if (count($condition) == 1 && $condition[0] instanceof ConditionTreeInterface) {
            $this->conditions[] = $condition[0];
            return $this;
        }

        if (count($condition) == 1 && $condition[0] instanceof ConditionInterface) {
            $this->conditions[] = $condition[0];
            return $this;
        }

        if (count($condition) == 1 && is_array($condition[0])) {
            foreach ($condition[0] as $condition) {
                call_user_func_array([$this, 'where'], $condition);
            }
            return $this;
        }

        if (count($condition) == 3) {
            [$target, $operator, $value] = $condition;
        } elseif (count($condition) == 2) {
            [$target, $value] = $condition;
            $operator = '=';
        } elseif (count($condition) == 1) {
            $target = $condition[0];
            $operator = '=';
            $value = true;
        } else {
            throw new InvalidArgumentException('Wrong arguments');
        }

        $this->conditions[] = Condition::create($this->resolveValue($target), $operator, $this->resolveValue($value));
        return $this;
    }

    /**
     * Adds a condition to the tree using the OR operator.
     * @param ...$condition
     * @return static
     *
     * <code>
     *     $tree->whereOr(['el.id', 1], ['el.id', 2]);
     * </code>
     */
    public function whereOr(array ...$condition): static
    {
        $where = self::create()->setContext($this->contextRegistry)->logic('or');
        foreach ($condition as $cond) {
            if (is_array($cond)) {
                $where->where(...$cond);
            }
        }
        $this->where($where);

        return $this;
    }

    /**
     * Adds a condition to the tree using the AND operator.
     * @param ...$condition
     * @return static
     *
     * <code>
     *     $tree->whereAnd(['el.id', 1], ['el.id', 2]);
     * </code>
     */
    public function whereAnd(array ...$condition): static
    {
        $where = self::create()->setContext($this->contextRegistry)->logic('and');
        foreach ($condition as $cond) {
            if (is_array($cond)) {
                $where->where(...$cond);
            }
        }
        $this->where($where);

        return $this;
    }

    /**
     * Adds a NOT condition (negated sub‑tree) to the tree.
     *
     * @param mixed ...$condition Condition parameters
     * @return static
     */
    public function whereNot(...$condition): static
    {
        $subFilter = new static();
        $subFilter->setContext($this->contextRegistry);
        call_user_func_array([$subFilter, 'where'], $condition);

        $this->conditions[] = $subFilter->negative();
        return $this;
    }

    /**
     * Adds a condition checking for NULL.
     *
     * @param string $target Target field
     * @return static
     */
    public function whereNull($target): static
    {
        $this->conditions[] = Condition::create($this->resolveValue($target), '=', null);
        return $this;
    }

    /**
     * Adds a condition checking for NOT NULL.
     *
     * @param string $target Target field
     * @return static
     */
    public function whereNotNull($target): static
    {
        $this->conditions[] = Condition::create($this->resolveValue($target), '<>', null);
        return $this;
    }

    /**
     * Adds an IN condition.
     *
     * @param string|callable $target Target field
     * @param array $values Values for the IN clause
     * @return static
     */
    public function whereIn($target, $values): static
    {
        if (!empty($values)) {
            $this->conditions[] = Condition::create($this->resolveValue($target), 'in', $this->resolveValue($values));
        }

        return $this;
    }

    /**
     * Adds a NOT IN condition.
     *
     * @param string|callable $target Target field
     * @param array $values Values for the IN clause
     * @return static
     */
    public function whereNotIn($target, $values): static
    {
        $this->conditions[] = (new static())->setContext($this->contextRegistry)->whereIn($target, $values)->negative();
        return $this;
    }

    /**
     * Adds a BETWEEN condition.
     *
     * @param mixed $target Target field
     * @param mixed $valueMin Lower bound
     * @param mixed $valueMax Upper bound
     * @return static
     */
    public function whereBetween($target, $valueMin, $valueMax): static
    {
        $this->conditions[] = Condition::create($this->resolveValue($target), 'between', [$valueMin, $valueMax]);
        return $this;
    }

    /**
     * Adds a NOT BETWEEN condition.
     *
     * @param mixed $target Target field
     * @param mixed $valueMin Lower bound
     * @param mixed $valueMax Upper bound
     * @return static
     */
    public function whereNotBetween($target, $valueMin, $valueMax): static
    {
        $this->conditions[] = (new static())->setContext($this->contextRegistry)->whereBetween($target, $valueMin, $valueMax)->negative();
        return $this;
    }

    /**
     * Adds a LIKE condition.
     *
     * @param mixed $target Target field
     * @param mixed $value Pattern
     * @return static
     */
    public function whereLike($target, $value): static
    {
        $this->conditions[] = Condition::create($this->resolveValue($target), 'like', $this->resolveValue($value));
        return $this;
    }

    /**
     * Adds a NOT LIKE condition.
     *
     * @param mixed $target Target field
     * @param mixed $value Pattern
     * @return static
     */
    public function whereNotLike($target, $value): static
    {
        $this->conditions[] = (new static())->setContext($this->contextRegistry)->whereLike($target, $value)->negative();
        return $this;
    }

    /**
     * Calculates the result of the condition tree.
     *
     * @return CalculationResult Result object containing the boolean outcome
     */
    public function calculate(): CalculationResult
    {
        return new CalculationResult(function () {
            $result = [];

            foreach ($this->conditions as $condition) {
                $result[] = $condition->calculate()->result();
            }

            if ($this->logic === self::LOGIC_OR) {
                $finalResult = in_array(true, $result, true);
            } else {
                $unique = array_unique($result);
                $finalResult = count($unique) === 1 && $unique[0] !== false;
            }

            if ($this->isNegative) {
                $finalResult = !$finalResult;
            }

            return $finalResult;
        });
    }

    /**
     * Returns all conditions and sub‑trees in the tree.
     *
     * @return ConditionTreeInterface[]|ConditionInterface[]
     */
    public function getConditions()
    {
        return $this->conditions;
    }

    /**
     * Adds a pre‑built condition or sub‑tree to the tree.
     *
     * @param ConditionInterface|ConditionTreeInterface $condition Condition instance
     * @return static
     */
    public function addCondition(ConditionInterface|ConditionTreeInterface $condition)
    {
        $this->conditions[] = $condition;
        return $this;
    }

    /**
     * Checks whether the tree has any conditions.
     *
     * @return bool
     */
    public function hasConditions(): bool
    {
        return !empty($this->conditions);
    }

    /**
     * Replaces an existing condition with a new one.
     *
     * @param mixed $currentCondition Condition to replace
     * @param mixed $newCondition New condition
     * @return bool True if replacement succeeded
     */
    public function replaceCondition($currentCondition, $newCondition)
    {
        foreach ($this->conditions as $k => $condition) {
            if ($condition === $currentCondition) {
                $this->conditions[$k] = $newCondition;
                return true;
            }
        }

        return false;
    }

    /**
     * Removes a condition from the tree.
     *
     * @param mixed $condition Condition to remove
     * @return bool True if condition was removed
     */
    public function removeCondition($condition)
    {
        foreach ($this->conditions as $k => $_condition) {
            if ($condition == $_condition) {
                unset($this->conditions[$k]);
                return true;
            }
        }

        return false;
    }

    /**
     * Removes all conditions from the tree.
     */
    public function removeAllConditions()
    {
        $this->conditions = [];
    }

    /**
     * Resolves a value that may refer to a context path.
     *
     * @param mixed $value Value to resolve
     * @param bool $isPath Whether this is a context path (default: false for values)
     * @return mixed Resolved value
     */
    protected function resolveValue(mixed $value): mixed
    {
        if (!is_string($value) || !str_contains($value, '.')) {
            return $value;
        }

        [$contextKey, $path] = explode('.', $value, 2);
        if (!$this->contextRegistry->has($contextKey)) {
            return $value;
        }

        $context = $this->contextRegistry->get($contextKey);

        return $this->resolver->resolve(
            $context,
            $contextKey,
            $path
        );
    }

    /**
     * Resolves a value from a context path string.
     *
     * @param string $path Context path in the form "contextKey.property"
     * @return mixed Resolved value
     */
    protected function resolveFromContextPath(string $path): mixed
    {
        [$contextKey, $propertyPath] = explode('.', $path, 2);

        $context = $this->contextRegistry->get($contextKey);

        return $this->resolveContextValue($context, $propertyPath);
    }

    /**
     * Resolves a value from a given context.
     *
     * @param mixed $context Context object, array, callable, or class name
     * @param string $key Property or method name
     * @return mixed Resolved value
     */
    protected function resolveContextValue(mixed $context, string $key): mixed
    {
        // array
        if (is_array($context)) {
            return $context[$key] ?? null;
        }

        // callable
        if (is_callable($context)) {
            return $context($key);
        }

        // object
        if (is_object($context)) {
            if (property_exists($context, $key)) {
                return $context->{$key};
            }

            if (method_exists($context, $key)) {
                return $context->{$key}();
            }

            $getter = 'get' . ucfirst($key);
            if (method_exists($context, $getter)) {
                return $context->{$getter}();
            }

            $isser = 'is' . ucfirst($key);
            if (method_exists($context, $isser)) {
                return $context->{$isser}();
            }
        }

        // static class
        if (is_string($context) && class_exists($context)) {
            if (property_exists($context, $key)) {
                return $context::${$key};
            }

            if (method_exists($context, $key)) {
                return $context::$key();
            }
        }

        return null;
    }

    /**
     * Retrieves the base name of a class.
     *
     * @param mixed $class Class name or object
     * @return string Base class name
     */
    protected function getClassBaseName($class) {
        $class = is_object($class) ? get_class($class) : $class;
        return basename(str_replace('\\', '/', $class));
    }

    /**
     * Clones the condition tree, deep‑cloning its conditions.
     */
    public function __clone()
    {
        $newConditions = [];

        foreach ($this->conditions as $k => $condition) {
            $newConditions[$k] = clone $condition;
        }

        $this->conditions = $newConditions;
    }
}