<?php
namespace MB\Support\Conditionable\Actions\Class;

use MB\Support\Conditionable\Contracts\ActionInterface;

class InstanceofAction implements ActionInterface
{
    public static function operator(): array
    {
        return ['instanceof'];
    }

    public static function handle($a, $b): bool
    {
        return $a instanceof $b;
    }
}
