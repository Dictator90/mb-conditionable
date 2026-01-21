<?php

namespace MB\Support\Conditionable;

use MB\Support\Conditionable\Contracts\ConditionInterface;

class Condition implements ConditionInterface
{
    /**
     * @var string|int|float|callable|\Closure
     */
    protected mixed $target;

    /**
     * @var string
     */
    protected string $operator;

    /**
     * @var mixed|string|true
     */
    protected mixed $value;

    public function __construct($target, $operator, $value) {
        if (func_num_args() === 1) {
            $value = true;
            $operator = '=';
        }

        if (func_num_args() === 2) {
            $value = $operator;
            $operator = '=';
        }

        $this->target = $target;
        $this->operator = $operator;
        $this->value = $value;
    }

    public static function create($target, $operator, $value): static
    {
        return new self($target, $operator, $value);
    }

    public function getTarget(): mixed
    {
        return $this->target;
    }

    public function setTarget(mixed $target): static
    {
        $this->target = $target;
        return $this;
    }

    public function getOperator(): string
    {
        return $this->operator;
    }

    public function setOperator(string $operator): static
    {
        $this->operator = $operator;
        return $this;
    }

    public function getValue(): mixed
    {
        return $this->value;
    }

    public function setValue(mixed $value): static
    {
        $this->value = $value;
        return $this;
    }

    public function calculate(): CalculationResult
    {
        $target = $this->getRealValueToCalculate($this->target);
        $value = $this->getRealValueToCalculate($this->value);

        return new CalculationResult(
            function () use ($target, $value) {
                return action($this->operator ?: '=')::handle($target, $value);
            }
        );
    }

    protected function getRealValueToCalculate($target)
    {
        if (is_callable($target)) {
            $result = call_user_func($target);
        }
        elseif (is_array($target) && count($target) > 1 && is_callable($target[0])) {
            $result = call_user_func_array(...$this->target);
        } else {
            $result = $target;
        }

        return $result;
    }

}
