<?php

namespace MB\Support\Conditionable\Traits;

use MB\Support\Conditionable\Condition;
use MB\Support\Conditionable\ConditionTree;
use MB\Support\Conditionable\Contracts\ConditionInterface;
use MB\Support\Conditionable\Contracts\ConditionTreeInterface;

/**
 * Trait Conditionable
 *
 * Provides fluent condition building capabilities directly within a class.
 * The class instance itself becomes the context for value resolution.
 *
 * Usage:
 *
 *   class User
 *   {
 *       use Conditionable;
 *
 *       public string $name = 'John';
 *       public int $age = 25;
 *       public bool $isActive = true;
 *   }
 *
 *   $user = new User();
 *   $result = $user->condition()
 *       ->where('this.name', 'John')
 *       ->where('this.age', '>=', 18)
 *       ->calculate()
 *       ->result();
 *
 * @see ConditionTree
 */
trait Conditionable
{
    /**
     * Get or create a ConditionTree instance with $this as context.
     *
     * @param bool $fresh Create a new instance instead of reusing
     * @return ConditionTree
     */
    public function condition(bool $fresh = false): ConditionTree
    {
        return ConditionTree::create(['this' => $this]);
    }


    /**
     * Check if conditions pass.
     *
     * Shortcut for condition()->where(...)->calculate()->result()
     *
     * @param array ...$filter Conditions in various formats:
     *
     * ->check(['field', 'value'])
     * ->check(['field', '=', 'value'], ['other', '>', 10])
     * ->check([['field', '=', 'value'], ['other', '>', 10]])
     *
     * @return bool
     */
    public function check(...$filter): bool
    {
        $condition = $this->condition();
        foreach ($filter as $f) {
            if (is_array($f)) {
                if (!str_contains($f[0], '.')) {
                    $f[0] = 'this.' . $f[0];
                }
                $condition->where(...$f);
            }
        }

        return $condition->calculate()->result();
    }
}
