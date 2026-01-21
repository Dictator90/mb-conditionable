<?php
namespace MB\Support\Conditionable\Actions;

use MB\Support\Conditionable\Contracts\ActionInterface;

class UnequalAction implements ActionInterface
{
    public static function operator(): array
    {
        return ['!=', '<>'];
    }

    public static function handle($a, $b): bool
    {
        return $a == $b;
    }
}
