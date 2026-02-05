<?php

namespace MB\Support\Conditionable\Traits;

use MB\Support\Conditionable\Condition;

trait HasClassWhere
{
    public function whereImplement($target, string $interface): static
    {
        $this->conditions[] = new Condition($this->resolveValue($target), 'implement', $interface);
        return $this;
    }

    public function whereInstanceof($target, string $class): static
    {
        $this->conditions[] = new Condition($this->resolveValue($target), 'instanceof', $class);
        return $this;
    }

    public function whereExtends($target, string $interface): static
    {
        $this->conditions[] = new Condition($this->resolveValue($target), 'extends', $interface);
        return $this;
    }

    public function whereUsesTrait($target, string $trait): static
    {
        $this->conditions[] = new Condition($this->resolveValue($target), 'uses_trait', $trait);
        return $this;
    }

    public function whereHasMethod($target, string $method): static
    {
        $this->conditions[] = new Condition($this->resolveValue($target), 'has_method', $method);
        return $this;
    }

    public function whereHasProperty($target, string $property): static
    {
        $this->conditions[] = new Condition($this->resolveValue($target), 'has_property', $property);
        return $this;
    }

    public function whereHasPublicProperty($target, string $property): static
    {
        $this->conditions[] = new Condition($this->resolveValue($target), 'has_public_property', $property);
        return $this;
    }
}