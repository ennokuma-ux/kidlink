<?php

namespace App\Modules\Expert\Services;

use App\Modules\Expert\Enums\Category;
use App\Modules\Expert\Enums\Dimension;
use App\Modules\Expert\Enums\Operator;
use App\Modules\Expert\Enums\RuleStatus;
use App\Modules\Expert\Enums\Severity;
use App\Modules\Expert\Facts\FactCatalog;
use App\Modules\Expert\Models\ExpertRule;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class ExpertRuleImporter
{
    // Reads the versioned rule base without modifying the database.
    public function read(?string $path = null): array
    {
        $contents = file_get_contents($path ?? database_path('data/expert/rules.json'));
        $rules = json_decode($contents, true, flags: JSON_THROW_ON_ERROR);
        $this->require(is_array($rules) && array_is_list($rules) && $rules !== [], 'Expected a non-empty rule list');

        return $this->validate($rules);
    }

    // Loads valid rules atomically while preserving activation choices and history.
    public function sync(?string $path = null): int
    {
        $rules = $this->read($path);

        return DB::transaction(
            // Applies the complete validated file under one transaction.
            function () use ($rules): int {
                $stored = ExpertRule::query()->orderBy('id')->lockForUpdate()->get()->keyBy('code');
                foreach ($rules as $rule) {
                    $existing = $stored->get($rule['code']);
                    $storedVersion = $existing?->version ?? 0;
                    $attributes = [
                        'code' => $rule['code'], 'name' => $rule['name'],
                        'recommendation' => $rule['then']['recommend'] ?? [],
                        'category' => $rule['category'], 'severity' => $rule['severity'], 'status' => $rule['status'],
                        'source' => $rule['source'], 'per' => $rule['per'], 'conditions' => $rule['when'],
                        'actions' => ['assert' => $rule['then']['assert'] ?? []],
                    ];
                    $model = $existing ?? new ExpertRule(['active' => $rule['active']]);
                    $model->fill($attributes);
                    $model->version = max($rule['version'], $storedVersion + (int) $model->isDirty());
                    $model->save();
                }

                ExpertRule::query()->whereNotIn('code', array_column($rules, 'code'))->where('active', true)
                    ->update(['active' => false]);

                return count($rules);
            });
    }

    // Rejects invalid definitions before any rule changes reach the database.
    private function validate(array $rules): array
    {
        $codes = [];
        foreach ($rules as $rule) {
            $code = $rule['code'] ?? '';
            $this->require(is_string($code) && preg_match('/^[A-Z][A-Z0-9-]+$/D', $code) && ! isset($codes[$code]), 'Invalid or duplicate code');
            $codes[$code] = true;
            $this->require(is_string($rule['category'] ?? null) && Category::tryFrom($rule['category']) !== null, "$code: unknown category");
            $this->require(is_string($rule['severity'] ?? null) && Severity::tryFrom($rule['severity']) !== null, "$code: unknown severity");
            $this->require(is_string($rule['status'] ?? null) && RuleStatus::tryFrom($rule['status']) !== null, "$code: unknown status");
            $this->require(is_bool($rule['active'] ?? null) && is_int($rule['version'] ?? null) && $rule['version'] > 0, "$code: invalid active state or version");
            $this->require(is_string($rule['source']['citation'] ?? null) && is_string($rule['source']['type'] ?? null), "$code: missing source");
            $this->text($rule['name'] ?? null, $code);

            $per = $rule['per'] ?? null;
            $this->require(array_key_exists('per', $rule) && ($per === null || (is_string($per) && Dimension::tryFrom($per) !== null)), "$code: unsupported per");
            $conditions = $rule['when']['all'] ?? null;
            $this->require(is_array($conditions) && array_is_list($conditions) && $conditions !== [], "$code: expected one or more conditions");
            $hasSubject = false;
            foreach ($conditions as $condition) {
                $dimension = $this->condition($condition, $per, $code);
                $hasSubject = $hasSubject || $dimension !== null;
            }
            $this->require($per === null || $hasSubject, "$code: no fact supports per $per");
            $this->actions($rule['then'] ?? [], $code);
        }

        return $rules;
    }

    // Checks that a condition uses a fact and operand valid for its scope.
    private function condition(array $condition, ?string $per, string $code): ?string
    {
        $fact = $condition['fact'] ?? '';
        $this->require(is_string($fact) && isset(FactCatalog::DEFINITIONS[$fact]), "$code: unknown condition fact");
        [$dimension, $type] = FactCatalog::DEFINITIONS[$fact];
        $this->require($dimension === null || $dimension === $per, "$code: fact $fact does not support per $per");
        $operator = is_string($condition['op'] ?? null) ? Operator::tryFrom($condition['op']) : null;
        $this->require($operator !== null, "$code: unknown operator");
        $value = $condition['value'] ?? null;

        if ($operator === Operator::Exists) {
            $this->require($value === null, "$code: exists takes no operand");
        } elseif (in_array($operator, [Operator::In, Operator::Between], true)) {
            $this->require(is_array($value) && array_is_list($value) && $value !== [], "$code: expected operand list");
            foreach ($value as $entry) {
                $this->require($this->hasType($entry, $type), "$code: wrong operand type for $fact");
            }
            $this->require($operator !== Operator::Between || ($type === 'number' && count($value) === 2 && $value[0] <= $value[1]), "$code: invalid range");
        } else {
            $this->require($this->hasType($value, $type), "$code: wrong operand type for $fact");
            $this->require($type === 'number' || in_array($operator, [Operator::Equal, Operator::Different], true), "$code: ordering requires a number");
        }

        return $dimension;
    }

    // Checks locale maps and permits only registered derived assertions.
    private function actions(array $actions, string $code): void
    {
        $assertions = $actions['assert'] ?? [];
        $this->require(is_array($assertions) && array_is_list($assertions), "$code: expected assertion list");
        $this->require(isset($actions['recommend']) || $assertions !== [], "$code: rule has no action");
        if (isset($actions['recommend'])) {
            $this->text($actions['recommend'], $code);
        }

        foreach ($assertions as $assertion) {
            $fact = $assertion['fact'] ?? '';
            $this->require(in_array($fact, FactCatalog::DERIVED, true), "$code: unknown derived fact");
            $this->require($this->hasType($assertion['value'] ?? null, FactCatalog::DEFINITIONS[$fact][1]), "$code: wrong assertion type");
        }
    }

    // Checks the required English text and all supplied translations.
    private function text(mixed $text, string $code): void
    {
        $this->require(is_array($text) && isset($text['en']), "$code: expected English text");
        foreach ($text as $locale => $message) {
            $this->require(in_array($locale, ['en', 'fil', 'hil'], true) && is_string($message) && trim($message) !== '', "$code: invalid locale text");
        }
    }

    // Verifies raw JSON operand types without coercing string numbers.
    private function hasType(mixed $value, string $type): bool
    {
        return match ($type) {
            'number' => is_int($value) || is_float($value),
            'bool' => is_bool($value),
            'string' => is_string($value),
        };
    }

    // Stops import with a message that identifies the invalid rule or field.
    private function require(bool $valid, string $message): void
    {
        if (! $valid) {
            throw new InvalidArgumentException($message);
        }
    }
}
