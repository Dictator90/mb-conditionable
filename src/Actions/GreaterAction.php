<?php
namespace MB\Support\Conditionable\Actions;

use MB\Support\Conditionable\Contracts\ActionInterface;

class GreaterAction implements ActionInterface
{
    public static function operator(): string
    {
        return '>';
    }

    public static function handle($a, $b): bool
    {
        return $a > $b;
    }
}
