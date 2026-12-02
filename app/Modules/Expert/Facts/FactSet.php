<?php

namespace App\Modules\Expert\Facts;

final class FactSet
{
    private array $global = [];

    private array $subjects = [];

    // Adds a fact to the child or to one domain or topic.
    public function put(string $key, Fact $fact, ?string $subject = null): void
    {
        if ($subject === null) {
            $this->global[$key] = $fact;

            return;
        }

        $this->subjects[FactCatalog::DEFINITIONS[$key][0]][$subject][$key] = $fact;
    }

    // Resolves global facts and facts for the currently evaluated subject.
    public function get(string $key, ?string $subject): ?Fact
    {
        $dimension = FactCatalog::DEFINITIONS[$key][0];

        return $dimension === null ? ($this->global[$key] ?? null) : ($this->subjects[$dimension][$subject][$key] ?? null);
    }

    // Enumerates available subjects for a per-domain or per-topic rule.
    public function subjects(?string $dimension): array
    {
        return $dimension === null ? [null] : array_keys($this->subjects[$dimension] ?? []);
    }

    // Combines the independent fact families for one child.
    public function merge(self $other): void
    {
        $this->global = array_replace($this->global, $other->global);
        $this->subjects = array_replace_recursive($this->subjects, $other->subjects);
    }
}
