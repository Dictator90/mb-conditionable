<?php

namespace MB\Support\Conditionable;

use Closure;
use RuntimeException;
use Throwable;

class CalculationResult
{
    protected ?bool $value = null;
    protected bool $resolved = false;

    public function __construct(protected Closure $resolver){}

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
     * Выполняет callback'и в зависимости от результата
     */
    public function then(?callable $onTrue = null, ?callable $onFalse = null): self
    {
        $value = $this->resolve();

        if ($value && $onTrue) {
            $onTrue();
        }

        if (!$value && $onFalse) {
            $onFalse();
        }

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
