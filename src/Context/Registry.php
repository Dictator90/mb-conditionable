<?php

namespace MB\Support\Conditionable\Context;

use RuntimeException;

final class Registry
{
    protected array $contexts = [];

    public function add(string $key, mixed $context): void
    {
        $this->contexts[$key] = $context;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->contexts);
    }

    public function get(string $key): mixed
    {
        if (!$this->has($key)) {
            throw new RuntimeException("Context '{$key}' not found.");
        }

        return $this->contexts[$key];
    }

    public function all(): array
    {
        return $this->contexts;
    }
}
