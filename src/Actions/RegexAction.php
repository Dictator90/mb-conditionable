<?php
namespace MB\Support\Conditionable\Actions;

use MB\Support\Conditionable\Contracts\ActionInterface;

class RegexAction implements ActionInterface
{
    public static function operator(): string
    {
        return 'regex';
    }

    public static function handle($a, $b): bool
    {
        return preg_match($b, $a);
    }
}
