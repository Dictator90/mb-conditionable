<?php

use MB\Support\Conditionable\Actions\ActionRegistry;
use MB\Support\Conditionable\ConditionTree;
use MB\Support\Conditionable\Contracts\ActionInterface;

if (!function_exists('condition')) {
    function condition(array $contexts = []): ConditionTree
    {
        return ConditionTree::create($contexts);
    }
}

if (!function_exists('action')) {
    /**
     * @param string $operator
     * @return <class-string<ActionInterface>>
     */
    function action(string $operator)
    {
        return ActionRegistry::get($operator);
    }
}