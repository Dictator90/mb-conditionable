<?php
namespace MB\Support\Conditionable\Actions\Class;

use MB\Support\Conditionable\Contracts\ActionInterface;

class HasPublicPropertyAction implements ActionInterface
{
    public static function operator(): array
    {
        return ['has_public_property'];
    }

    public static function handle($a, $b): bool
    {
        if (!is_object($a) && !is_string($a)) {
            return false;
        }

        if (is_string($a) && !class_exists($a)) {
            return false;
        }

        $ref = new \ReflectionClass($a);
        return $ref->hasProperty($b) && $ref->getProperty($b)->isPublic();
    }
}
