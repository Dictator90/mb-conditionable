<?php
namespace MB\Support\Conditionable\Actions\Class;

use MB\Support\Conditionable\Contracts\ActionInterface;

class HasMethodAction implements ActionInterface
{
    public static function operator(): array
    {
        return ['hasMethod', 'has_method'];
    }

    public static function handle($a, $b): bool
    {
        if (!is_object($a) && !is_string($a)) {
            return false;
        }

        if (is_string($a) && !class_exists($a)) {
            return false;
        }

        return method_exists($a, $b);
    }
}
