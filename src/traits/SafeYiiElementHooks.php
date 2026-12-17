<?php

namespace anvildev\slots\traits;

/**
 * Craft 6's element base has no Yii `defineRules()` or `beforeValidate()`,
 * so an unconditional `parent::` call to either one is a fatal.
 *
 * @since 2.0.0
 */
trait SafeYiiElementHooks
{
    /**
     * @return array<int, mixed>
     */
    protected function safeParentDefineRules(): array
    {
        if (!method_exists(parent::class, 'defineRules')) {
            return [];
        }

        return parent::defineRules();
    }

    protected function safeParentBeforeValidate(): bool
    {
        if (!method_exists(parent::class, 'beforeValidate')) {
            return true;
        }

        return parent::beforeValidate();
    }
}
