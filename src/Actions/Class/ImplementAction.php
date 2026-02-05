<?php
namespace MB\Support\Conditionable\Actions\Class;

use MB\Support\Conditionable\Contracts\ActionInterface;

class ImplementAction implements ActionInterface
{
    public static function operator(): array
    {
        return ['implement'];
    }

    public static function handle($a, $b): bool
    {
        if (!is_object($a) && !is_string($a)) {
            return false;
        }

        if ((is_string($a) && !class_exists($a)) || !interface_exists($b)) {
            return false;
        }

        $implements = class_implements($a);

        return in_array($b, $implements, true);
    }
}
