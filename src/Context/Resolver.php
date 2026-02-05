<?php

namespace MB\Support\Conditionable\Context;

use MB\Support\Conditionable\Contracts\ContextResolverInterface;
use ReflectionClass;
use RuntimeException;

final class Resolver implements ContextResolverInterface
{
    /**
     * @var array<string, callable>
     */
    protected array $cache = [];

    public function resolve(mixed $context, string $key, ?string $path): callable
    {
        $cacheKey = $this->makeCacheKey($context, $key, $path);

        if (isset($this->cache[$cacheKey])) {
            return $this->cache[$cacheKey];
        }

        return $this->cache[$cacheKey] =
            $this->buildResolver($context, $path);
    }

    public function clean(): void
    {
        $this->cache = [];
    }

    protected function makeCacheKey(mixed $context, string $key, ?string $path): string
    {
        $type = match (true) {
            is_array($context) => 'array',
            is_object($context) => 'object:' . $context::class,
            is_string($context) => 'class:' . $context,
            default => 'scalar',
        };

        $path ??= 'null';

        return "{$key}|{$path}|{$type}";
    }

    protected function buildResolver(mixed $context, ?string $path): callable
    {
        // array
        if (is_array($context) && $path !== null) {
            return fn () => $context[$path] ?? null;
        }

        if (is_null($path)) {
            return fn () => $context;
        }

        // object
        if (is_object($context)) {
            return $this->buildObjectResolver($context, $path);
        }

        // static class
        if (is_string($context) && class_exists($context)) {
            return $this->buildStaticResolver($context, $path);
        }

        throw new RuntimeException("Unsupported context type");
    }

    protected function buildObjectResolver(object $object, string $key): callable
    {
        $ref = new ReflectionClass($object);

        if ($ref->hasProperty($key) && $ref->getProperty($key)->isPublic()) {
            return fn () => $object->{$key};
        }

        
        if ($ref->hasMethod($key) && $ref->getMethod($key)->isPublic()) {
            return fn () => $object->{$key}();
        }

        foreach (['get', 'is', 'has'] as $prefix) {
            $method = $prefix . ucfirst($key);
            if ($ref->hasMethod($method) && $ref->getMethod($method)->isPublic()) {
                return fn () => $object->{$method}();
            }
        }

        return fn () => null;
    }

    protected function buildStaticResolver(string $class, string $key): callable
    {
        $ref = new ReflectionClass($class);

        try {
            $prop = $ref->getProperty($key);
        } catch (\Throwable) {
            $prop = null;
        }

        try {
            $method = $ref->getMethod($key);
        } catch (\Throwable) {
            $method = null;
        }

        if ($prop && $prop->isStatic()) {
            return fn () => $class::${$key};
        }

        if ($method && $method->isStatic()) {
            return fn () => $class::$key();
        }

        if ($prop && $prop->isPublic()) {
            return fn () => (new $class())->{$key};
        }

        if ($method && $method->isPublic()) {
            return fn () => (new $class())->{$key}();
        }

        return fn () => null;
    }
}
