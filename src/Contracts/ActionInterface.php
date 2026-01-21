<?php
namespace MB\Support\Conditionable\Contracts;

interface ActionInterface
{
    public static function operator(): string|array;
    public static function handle($a, $b): bool;
}