<?php
namespace MB\Support\Conditionable\Actions\Class;

use MB\Support\Conditionable\Contracts\ActionInterface;

class UsesTraitAction implements ActionInterface
{
    public static function operator(): string
    {
        return 'uses_trait';
    }

    public static function handle($a, $b): bool
    {
        if (!is_object($a) && !is_string($a)) {
            return false;
        }

        if ((is_string($a) && !class_exists($a)) || !trait_exists($b)) {
            return false;
        }

        $traits = self::classUsesDeep($a);

        return in_array($b, $traits, true);
    }

    protected static function classUsesDeep($class, $autoload = true) {
        $traits = [];
        do {
            $traits = array_merge(class_uses($class, $autoload), $traits);
        } while($class = get_parent_class($class));
        foreach ($traits as $trait => $same) {
            $traits = array_merge(class_uses($trait, $autoload), $traits);
        }
        return array_unique($traits);
    }
}
