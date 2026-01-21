<?php
namespace MB\Support\Conditionable\Contracts;

use MB\Support\Conditionable\CalculationResult;

interface ConditionInterface
{
    public function calculate(): CalculationResult;
}