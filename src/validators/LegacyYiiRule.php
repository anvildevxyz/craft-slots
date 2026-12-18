<?php

namespace anvildev\slots\validators;

use Closure;
use Illuminate\Contracts\Validation\ImplicitRule;

/**
 * Wraps a closure-style validation callback as an implicit Laravel rule, so it
 * still runs when the attribute is empty. Laravel skips a plain closure rule
 * for an empty value, so a bridged Yii `required` rule could never fail.
 *
 * @since 2.0.0
 */
class LegacyYiiRule implements ImplicitRule
{
    private bool $failed = false;

    /** @var array<int, string> */
    private array $messages = [];

    /**
     * @param Closure(string, mixed, Closure): void $callback
     */
    public function __construct(private readonly Closure $callback)
    {
    }

    /**
     * @param string $attribute
     * @param mixed $value
     */
    public function passes($attribute, $value): bool
    {
        $this->failed = false;
        $this->messages = [];

        ($this->callback)($attribute, $value, function(string $message): void {
            $this->failed = true;
            $this->messages[] = $message;
        });

        return !$this->failed;
    }

    /**
     * @return array<int, string>
     */
    public function message(): array
    {
        return $this->messages;
    }
}
