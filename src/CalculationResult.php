<?php

namespace MB\Support\Conditionable;

use Closure;
use MB\Support\Conditionable\Context\Registry;
use RuntimeException;
use Throwable;

class CalculationResult
{
    protected ?bool $value = null;
    protected bool $resolved = false;

    public function __construct(protected Closure $resolver, protected ?Registry $context)
    {
    }

    /**
     * Выполняет вычисление один раз (lazy)
     */
    protected function resolve(): bool
    {
        if (!$this->resolved) {
            $this->value = (bool) call_user_func($this->resolver);
            $this->resolved = true;
        }

        return $this->value;
    }

    /**
     * Выполняет callback
     * @param callable(bool, Registry):void $callback
     */
    public function then(callable $callback): self
    {
        $value = $this->resolve();

        if (!$this->context) {
            $this->context = new Registry();
        }

        $callback($value, $this->context);

        return $this;
    }

    /**
     * Выполняется всегда
     */
    public function finally(?callable $callback): self
    {
        $this->resolve();

        if ($callback) {
            $callback();
        }

        return $this;
    }

    /**
     * Бросает исключение если false
     *
     * @param Throwable|string|null $exception
     */
    public function throwIfFalse(Throwable|string|null $exception = null): self
    {
        if ($this->resolve()) {
            return $this;
        }

        if ($exception instanceof Throwable) {
            throw $exception;
        }

        if (is_string($exception)) {
            throw new RuntimeException($exception);
        }

        throw new RuntimeException('Condition calculation returned false.');
    }

    /**
     * Явно получить bool
     */
    public function result(): bool
    {
        return $this->resolve();
    }

    /**
     * Позволяет: if ($result())
     */
    public function __invoke(): bool
    {
        return $this->resolve();
    }
}
