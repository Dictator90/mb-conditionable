<?php
namespace MB\Support\Conditionable\Contracts;

use MB\Support\Conditionable\CalculationResult;

interface ConditionTreeInterface
{
    public function where(...$filter): static;
    public function calculate(): CalculationResult;

}