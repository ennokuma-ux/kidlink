<?php

namespace App\Modules\Expert\Services;

use App\Modules\Expert\Enums\Operator;
use App\Modules\Expert\Facts\Fact;
use App\Modules\Expert\Facts\FactSet;
use App\Modules\Expert\Models\ExpertRule;

final class InferenceEngine
{
    // Evaluates each rule and subject at most once, with assertions visible on the next pass.
    public function infer(FactSet $input, iterable $rules, int $maxPasses): array
    {
        $memory = clone $input;
        $fired = [];
        $rules = collect($rules)->all();

        for ($pass = 0; $pass < $maxPasses; $pass++) {
            $new = [];
            foreach ($rules as $rule) {
                if (! $rule->active) {
                    continue;
                }

                foreach ($memory->subjects($rule->per?->value) as $subject) {
                    $key = $rule->code.':'.$subject;
                    if (isset($fired[$key])) {
                        continue;
                    }

                    $matched = $this->matches($rule, $memory, $subject);
                    if ($matched !== null) {
                        $new[$key] = ['rule' => $rule, 'subject' => $subject, 'matched' => $matched];
                    }
                }
            }

            if ($new === []) {
                break;
            }

            $fired += $new;
            $this->assertFacts($memory, $new);
        }

        return $fired;
    }

    // Returns matched facts only after all conditions succeed.
    private function matches(ExpertRule $rule, FactSet $memory, ?string $subject): ?array
    {
        $matched = [];
        foreach ($rule->conditions['all'] as $condition) {
            $fact = $memory->get($condition['fact'], $subject);
            if ($fact?->value === null || ! $this->compare(Operator::from($condition['op']), $fact->value, $condition['value'] ?? null)) {
                return null;
            }

            $matched[$condition['fact']] = $fact;
        }

        return $matched;
    }

    // Applies the operator to a non-null fact using inclusive range endpoints.
    private function compare(Operator $operator, mixed $actual, mixed $expected): bool
    {
        return match ($operator) {
            Operator::Less => $actual < $expected,
            Operator::AtMost => $actual <= $expected,
            Operator::Greater => $actual > $expected,
            Operator::AtLeast => $actual >= $expected,
            Operator::Equal => $actual === $expected || (is_numeric($actual) && is_numeric($expected) && $actual == $expected),
            Operator::Different => ! $this->compare(Operator::Equal, $actual, $expected),
            Operator::In => in_array($actual, $expected, true)
                || (is_float($actual) && floor($actual) === $actual && in_array((int) $actual, $expected, true))
                || (is_int($actual) && in_array((float) $actual, $expected, true)),
            Operator::Between => $actual >= $expected[0] && $actual <= $expected[1],
            Operator::Exists => true,
        };
    }

    // Records every matching assertion and its upstream facts for later explanations.
    private function assertFacts(FactSet $memory, array $firings): void
    {
        foreach ($firings as $firing) {
            foreach ($firing['rule']->actions['assert'] as $assertion) {
                $key = $assertion['fact'];
                $existing = $memory->get($key, null);
                $facts = [];
                $evidenceKeys = [];
                foreach ($firing['matched'] as $name => $fact) {
                    $facts[$name] = $fact->snapshot();
                    if ($fact->key !== null) {
                        $evidenceKeys[$name] = $fact->key;
                    }
                }

                $chain = $existing?->derivedFrom ?? [];
                $chain[] = ['code' => $firing['rule']->code, 'subject' => $firing['subject'], 'facts' => $facts];
                $identity = $existing?->key === null && $evidenceKeys === [] ? null : [$existing?->key, $evidenceKeys];
                $memory->put($key, new Fact($assertion['value'], [], $identity, derivedFrom: $chain));
            }
        }
    }
}
