<?php
namespace MB\Support\Conditionable\Actions;

use MB\Support\Conditionable\Contracts\ActionInterface;

class LikeAction implements ActionInterface
{
    public static function operator(): string
    {
        return 'like';
    }

    public static function handle($a, $b): bool
    {
        $pattern = $b;
        $a = (string) $a;

        if (!str_contains($pattern, '%')) {
            return self::contains($a, $pattern);
        }

        $pattern = preg_quote($pattern, '/');
        $pattern = str_replace('%', '.*?', $pattern);
        $pattern = str_replace('\\\\', '\\', $pattern);
        $regex = '/^' . $pattern . '$/iu';

        return preg_match($regex, $a) === 1;
    }

    protected static function contains(string $haystack, string $needle): bool
    {
        if (function_exists('mb_stripos')) {
            return mb_stripos($haystack, $needle) !== false;
        }

        return stripos($haystack, $needle) !== false;
    }
}
