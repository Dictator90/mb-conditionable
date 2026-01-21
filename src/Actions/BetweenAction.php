<?php
namespace MB\Support\Conditionable\Actions;

use MB\Support\Conditionable\Contracts\ActionInterface;

class BetweenAction implements ActionInterface
{
    public static function operator(): string
    {
        return 'between';
    }

    public static function handle($a, $b): bool
    {
        return is_array($b) && $a >= $b[0] && $a <= $b[1];
    }
}
