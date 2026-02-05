<?php
namespace MB\Support\Conditionable\Actions;

use InvalidArgumentException;
use MB\Support\Conditionable\Contracts\ActionInterface;
use MB\Support\Conditionable\Actions\Class\{ExtendsClassAction,
    HasMethodAction,
    HasPropertyAction,
    HasPublicPropertyAction,
    ImplementAction,
    InstanceofAction,
    UsesTraitAction};

final class ActionRegistry
{
    /**
     * @var array<int, class-string<ActionInterface>> $actions
     */
    protected static array $defaultActions = [
        EqualAction::class,
        EqualStrictAction::class,
        UnequalAction::class,
        UnequalStrictAction::class,
        GreaterAction::class,
        GreaterEqualAction::class,
        LessAction::class,
        LessEqualAction::class,
        InAction::class,
        BetweenAction::class,
        LikeAction::class,
        RegexAction::class,

        InstanceofAction::class,
        ImplementAction::class,
        ExtendsClassAction::class,
        HasMethodAction::class,
        HasPropertyAction::class,
        HasPublicPropertyAction::class,
        UsesTraitAction::class,
    ];

    /**
     * @var array<int, class-string<ActionInterface>>
     */
    protected static array $registeredActions = [];

    /**
     * @var array<string, class-string<ActionInterface>>
     */
    protected static array $operatorToAction = [];

    /**
     * @param string $operator
     * @return class-string<ActionInterface>
     */
    public static function get(string $operator): string
    {
        self::initialize();

        if (!isset(self::$operatorToAction[$operator])) {
            throw new InvalidArgumentException("Unknown operator '{$operator}'");
        }

        return self::$operatorToAction[$operator];
    }

    /**
     * @param class-string<ActionInterface> $actionClass
     */
    public static function register(string ...$actionClass): void
    {
        foreach ($actionClass as $class) {
            if (!is_subclass_of($class, ActionInterface::class)) {
                throw new InvalidArgumentException(
                    sprintf('Class %s must implement %s', $class, ActionInterface::class)
                );
            }

            if (!in_array($class, self::$registeredActions, true)) {
                self::$registeredActions[] = $class;
                self::mapOperators($class);
            }
        }
    }

    private static function initialize(): void
    {
        if (empty(self::$operatorToAction)) {
            foreach (self::$defaultActions as $actionClass) {
                self::mapOperators($actionClass);
            }

            foreach (self::$registeredActions as $actionClass) {
                self::mapOperators($actionClass);
            }
        }
    }

    /**
     * @param class-string<ActionInterface> $actionClass
     */
    private static function mapOperators(string $actionClass): void
    {
        $operator = $actionClass::operator();

        if (is_array($operator)) {
            foreach ($operator as $op) {
                self::$operatorToAction[$op] = $actionClass;
            }
        } else {
            self::$operatorToAction[$operator] = $actionClass;
        }
    }

    /**
     * @return array<string, class-string<ActionInterface>>
     */
    public static function all(): array
    {
        self::initialize();
        return self::$operatorToAction;
    }

    public static function operators(): array
    {
        self::initialize();
        return array_keys(self::$operatorToAction);
    }
}