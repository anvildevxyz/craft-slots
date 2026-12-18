<?php

namespace anvildev\slots\validators;

use Closure;
use CraftCms\Cms\Element\Validation\ElementRules;
use ReflectionClass;
use yii\validators\Validator;

/**
 * Runs an element's Yii `beforeValidate()` and `defineRules()` inside the
 * Craft 6 ruleset.
 *
 * Craft 6 never calls either one. The adapter's own ruleset also drops Yii
 * errors: it copies them only when `method_exists($element, 'getErrors')`, and
 * on Craft 6 that method is an adapter mixin, so `method_exists()` is false.
 *
 * @since 2.0.0
 */
class LegacyElementRules extends ElementRules
{
    public function prepareForValidation(): void
    {
        $subject = $this->subject;
        if (method_exists($subject, 'beforeValidate')) {
            $subject->beforeValidate();
        }

        parent::prepareForValidation();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = parent::rules();

        $reflectionClass = new ReflectionClass($this->subject);
        if (!$reflectionClass->hasMethod('defineRules')) {
            return $rules;
        }

        $yiiRules = $reflectionClass->getMethod('defineRules')->invoke($this->subject);
        $yiiRules = self::applyWhenConditions($yiiRules, $this->subject);

        $target = $this->subject;
        $rules['*'] = [
            new LegacyYiiRule(function(string $attribute, mixed $value, Closure $fail) use ($target, $yiiRules): void {
                self::runYiiRules($target, $yiiRules, $attribute, $fail);
            }),
            ...(array)($rules['*'] ?? []),
        ];

        return $rules;
    }

    /**
     * Runs the Yii rules for one attribute and reports their errors to Laravel.
     *
     * Errors already on the attribute (from `beforeValidate()`) stay on the
     * element, so `validate()` still fails on them. Only the errors these rules
     * add are reported and then removed again, to avoid listing them twice.
     *
     * @param array<int, mixed> $yiiRules
     */
    private static function runYiiRules(object $target, array $yiiRules, string $attribute, Closure $fail): void
    {
        $knownErrors = $target->getErrors($attribute);

        foreach ($yiiRules as $rule) {
            if (!is_array($rule) || !isset($rule[0], $rule[1]) || !in_array($attribute, (array)$rule[0], true)) {
                continue;
            }

            $type = $rule[1];
            $options = array_slice($rule, 2);
            unset($options['when']);

            if (is_string($type) && method_exists($target, $type)) {
                $method = $type;
                $type = fn(string $attr, mixed $params, Validator $validator, mixed $current) => $target->$method($attr, $params, $validator, $current);
            }

            $validator = Validator::createValidator($type, $target, (array)$rule[0], $options);
            if ($validator->skipOnEmpty && $validator->isEmpty($target->$attribute ?? null)) {
                continue;
            }

            if ($validator->skipOnError && $target->hasErrors($attribute)) {
                continue;
            }

            $validator->validateAttribute($target, $attribute);
        }

        $errors = $target->getErrors($attribute);
        foreach (array_slice($errors, count($knownErrors)) as $error) {
            $fail((string)$error);
        }

        $target->clearErrors($attribute);
        foreach ($knownErrors as $error) {
            $target->addError($attribute, $error);
        }
    }

    /**
     * Yii only honors a rule's `when` callback from `validateAttributes()`.
     * The closure above calls `validateAttribute()` directly, so the callback
     * is evaluated here instead.
     *
     * @param array<int, mixed> $yiiRules
     * @return array<int, mixed>
     */
    private static function applyWhenConditions(array $yiiRules, object $subject): array
    {
        return array_values(array_filter($yiiRules, function($rule) use ($subject) {
            if (!is_array($rule) || !isset($rule['when']) || !is_callable($rule['when'])) {
                return true;
            }

            return (bool)($rule['when'])($subject);
        }));
    }
}
