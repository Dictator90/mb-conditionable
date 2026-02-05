<?php

namespace MB\Support\Conditionable;

use Closure;
use InvalidArgumentException;
use MB\Support\Conditionable\Context\Registry;
use MB\Support\Conditionable\Context\Resolver;
use MB\Support\Conditionable\Contracts\ConditionInterface;
use MB\Support\Conditionable\Contracts\ConditionTreeInterface;
use MB\Support\Conditionable\Enums\ConditionLogic;
use MB\Support\Conditionable\Traits\HasClassWhere;

/**
 * Represents a tree of conditions that can be evaluated together.
 *
 * The tree supports logical operators (AND/OR) and can be negated.
 * Conditions can be added via the {@see where()} method or by directly
 * adding {@see ConditionInterface} or {@see ConditionTreeInterface} instances.
 */
class ConditionTree implements ConditionTreeInterface
{
    use HasClassWhere;

    /**
     * Array of conditions or sub‑trees
     *
     * @var ConditionInterface[]|ConditionTreeInterface[]
     */
    protected array $conditions = [];

    /**
     * Current logical operator
     *
     * @var ConditionLogic
     */
    protected ConditionLogic $logic;

    /**
     * Whether the entire tree is negated
     *
     * @var bool
     */
    protected bool $isNegative = false;

    /**
     * Registry of context objects
     *
     * @var Registry
     */
    protected Registry $contextRegistry;

    /**
     * Resolver used to resolve context values
     *
     * @var Resolver
     */
    protected Resolver $resolver;

    /**
     * Constructor.
     *
     * @param array $contexts Optional array of context objects indexed by alias
     */
    public function __construct(array $contexts = [])
    {
        $this->logic = ConditionLogic::AND;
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
     * @param string|null $alias alias for the context
     * @return static
     */
    public function context(object|array|string $context, ?string $alias): static
    {
        if (is_null($alias) && !is_array($context)) {
            $alias = is_object($context) ? get_class($context) : $context;
        }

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

    public function logicOr(): static
    {
        return $this->logic(ConditionLogic::OR);
    }

    public function logicAnd(): static
    {
        return $this->logic(ConditionLogic::AND);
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
     * @param Closure $closure
     * @return static
     *
     * <code>
     *     $tree->orGroup(function($condition) {
     *         $condition->where('el.id', 1)
     *             ->where('el.id', 2); )
     *     });
     * </code>
     *
     */
    public function orGroup(Closure $closure): static
    {
        $where = self::create()->setContext($this->contextRegistry);
        $closure($where);
        $where->logicOr();
        $this->where($where);

        return $this;
    }

    /**
     * @param Closure $closure
     * @return static
     *
     * @see orGroup
     *
     */
    public function or(Closure $closure): static
    {
        return $this->orGroup($closure);
    }

    /**
     * Adds a condition to the tree using the AND operator.
     * @param Closure $closure
     * @return static
     *
     * <code>
     *     $tree->and(function($condition) {
     *          $condition->where('el.id', 1)
     *              ->where('el.id', 2); )
     *      });
     * </code>
     */
    public function andGroup(Closure $closure): static
    {
        $where = self::create()->setContext($this->contextRegistry);
        $closure($where);
        $where->logicAnd();
        $this->where($where);

        return $this;
    }

    /**
     * @param Closure $closure
     * @return $this
     * @see andGroup
     */
    public function and(Closure $closure): static
    {
        return $this->andGroup($closure);
    }

    /**
     * Adds a NOT condition (negated sub‑tree) to the tree.
     *
     * @param Closure $closure Condition parameters
     * @return static
     *
     * ---
     * <code>
     *     $tree->not(function(ConditionTree $condition) {
     *         $condition
     *             ->where('el.id', 1)
     *             ->where('el.id', 2); )
     *     });
     * </code>
     */
    public function notGroup(Closure $closure): static
    {
        $subFilter = (new static())->setContext($this->contextRegistry);
        $closure($subFilter);
        $this->conditions[] = $subFilter->negative();
        return $this;
    }

    /**
     * @param Closure $closure
     * @return $this
     *
     * @see notGroup
     */
    public function not(Closure $closure): static
    {
        return $this->notGroup($closure);
    }

    /**
     * Adds a condition checking for NULL.
     *
     * @param callable|string $target Target field
     * @return static
     */
    public function whereNull(callable|string $target): static
    {
        $this->conditions[] = Condition::create($this->resolveValue($target), '===', null);
        return $this;
    }

    /**
     * Adds a condition checking for NOT NULL.
     *
     * @param callable|string $target Target field
     * @return static
     */
    public function whereNotNull(callable|string $target): static
    {
        $this->conditions[] = Condition::create($this->resolveValue($target), '<>', null);
        return $this;
    }

    /**
     * Adds an IN condition.
     *
     * @param callable|string $target Target field
     * @param callable|array $values Values for the IN clause
     * @return static
     */
    public function whereIn(callable|string $target, callable|array $values): static
    {
        if (!empty($values)) {
            $this->conditions[] = Condition::create($this->resolveValue($target), 'in', $this->resolveValue($values));
        }

        return $this;
    }

    /**
     * Adds a NOT IN condition.
     *
     * @param callable|string $target Target field
     * @param callable|array $values Values for the IN clause
     * @return static
     */
    public function whereNotIn(callable|string $target, callable|array $values): static
    {
        $this->conditions[] = (new static())->setContext($this->contextRegistry)->whereIn($target, $values)->negative();
        return $this;
    }

    /**
     * Adds a BETWEEN condition.
     *
     * @param callable|string $target Target field
     * @param mixed $valueMin Lower bound
     * @param mixed $valueMax Upper bound
     * @return static
     */
    public function whereBetween(callable|string $target, $valueMin, $valueMax): static
    {
        $this->conditions[] = Condition::create($this->resolveValue($target), 'between', [$valueMin, $valueMax]);
        return $this;
    }

    /**
     * Adds a NOT BETWEEN condition.
     *
     * @param callable|string $target Target field
     * @param mixed $valueMin Lower bound
     * @param mixed $valueMax Upper bound
     * @return static
     */
    public function whereNotBetween(callable|string $target, $valueMin, $valueMax): static
    {
        $this->addCondition(
            (new static())
                ->setContext($this->contextRegistry)
                ->whereBetween($target, $valueMin, $valueMax)
                ->negative()
        );
        return $this;
    }

    /**
     * Adds a LIKE condition.
     *
     * @param callable|string $target Target field
     * @param callable|string $value Pattern
     * @return static
     */
    public function whereLike(callable|string $target, callable|string $value): static
    {
        $this->addCondition(
            Condition::create($this->resolveValue($target), 'like', $this->resolveValue($value))
        );
        return $this;
    }

    /**
     * Adds a NOT LIKE condition.
     *
     * @param callable|string $target Target field
     * @param callable|string $value Pattern
     * @return static
     */
    public function whereNotLike(callable|string $target, callable|string $value): static
    {
        $this->addCondition(
            (new static())->setContext($this->contextRegistry)->whereLike($target, $value)->negative()
        );

        return $this;
    }

    public function whereRegex(callable|string $target, string $value): static
    {
        $this->addCondition(
            Condition::create($this->resolveValue($target), 'regex', $value)
        );

        return $this;
    }

    /**
     * Calculates the result of the condition tree.
     *
     * @return CalculationResult Result object containing the boolean outcome
     */
    public function calculate(): CalculationResult
    {
        if (!$this->hasConditions()) {
            return new CalculationResult(fn () => false, null);
        }

        return new CalculationResult(
            function () {
                $result = [];

                foreach ($this->getConditions() as $condition) {
                    $result[] = $condition->calculate()->result();
                }

                if ($this->logic === ConditionLogic::OR) {
                    $finalResult = in_array(true, $result, true);
                } else {
                    $unique = array_unique($result);
                    $finalResult = count($unique) === 1 && $unique[0] !== false;
                }

                if ($this->isNegative) {
                    $finalResult = !$finalResult;
                }

                return $finalResult;
            },
            $this->contextRegistry
        );
    }

    public function result(): bool
    {
        return $this->calculate()->result();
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
     * Clears the resolver cache.
     */
    public function clearCache(): static
    {
        $this->resolver->clean();
        return $this;
    }

    /**
     * Removes all conditions from the tree.
     */
    public function clear(): static
    {
        $this->conditions = [];
        return $this;
    }

    /**
     * Sets the logical operator for combining conditions.
     *
     * @param ConditionLogic $logic
     * @return static
     * @throws InvalidArgumentException If an unknown logic is provided
     */
    protected function logic(ConditionLogic $logic): static
    {
        $this->logic = $logic;
        return $this;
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
        if (
            !is_string($value)
            || (!str_contains($value, '.') && !$this->contextRegistry->has($value))
        ) {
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