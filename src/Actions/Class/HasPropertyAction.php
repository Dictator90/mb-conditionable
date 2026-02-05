<?php
namespace MB\Support\Conditionable\Actions\Class;

use MB\Support\Conditionable\Contracts\ActionInterface;

class HasPropertyAction implements ActionInterface
{
    public static function operator(): array
    {
        return ['hasProperty', 'has_property'];
    }

    public static function handle($a, $b): bool
    {
        if (!is_object($a) && !is_string($a)) {
            return false;
        }

        if (is_string($a) && !class_exists($a)) {
            return false;
        }

        return property_exists($a, $b);
    }
}
