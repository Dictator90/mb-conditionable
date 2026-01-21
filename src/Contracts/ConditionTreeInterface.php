<?php
namespace MB\Support\Conditionable\Contracts;

use MB\Support\Conditionable\CalculationResult;

interface ConditionTreeInterface
{
    public function logic($logic): static;
    public function negative(bool $negative = true): static;
    public function where(...$filter): static;
    public function whereNot(...$filter): static;
    public function whereNull($target): static;
    public function whereNotNull($target): static;
    public function whereIn($target, $values): static;
    public function whereNotIn($target, $values): static;
    public function whereBetween($target, $valueMin, $valueMax): static;
    public function whereNotBetween($target, $valueMin, $valueMax): static;
    public function whereLike($target, $value): static;
    public function whereNotLike($target, $value): static;
    public function calculate(): CalculationResult;

}