<?php
namespace MB\Support\Conditionable\Contracts;

interface ContextResolverInterface
{
    public function resolve(mixed $context, string $key, string $path);
    public function clean();
}