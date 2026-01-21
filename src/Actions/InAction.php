<?php
namespace MB\Support\Conditionable\Actions;

use MB\Support\Conditionable\Contracts\ActionInterface;

class InAction implements ActionInterface
{
    public static function operator(): string
    {
        return 'in';
    }

    public static function handle($a, $b): bool
    {
        return in_array($a, is_array($b) ? $b : [$b]);
    }
}
