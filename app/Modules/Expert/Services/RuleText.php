<?php

namespace App\Modules\Expert\Services;

use App\Modules\Expert\Models\ExpertRecommendation;

final class RuleText
{
    // Resolves a rule translation with the required English fallback.
    public static function localized(array $text, ?string $locale = null): string
    {
        return $text[$locale ?? app()->getLocale()] ?? $text['en'] ?? '';
    }

    // Renders stored recommendation text with the facts that produced it.
    public static function recommendation(ExpertRecommendation $row): string
    {
        $tokens = ['child' => $row->student->name] + ($row->facts_snapshot['tokens'] ?? []);
        $facts = $row->facts_snapshot['conditions'] ?? [];
        $first = reset($facts);
        if ($first !== false) {
            $tokens['value'] = self::value($first['value']);
        }

        $replacements = [];
        foreach ($tokens as $key => $value) {
            $replacements[':'.$key] = $value;
        }

        return strtr(self::localized($row->rule_snapshot['recommendation']), $replacements);
    }

    // Expands placeholders into plain language for the printable rule base.
    public static function template(array $text, ?string $locale = null): string
    {
        return strtr(self::localized($text, $locale), __('expert.template_tokens', [], $locale));
    }

    // Describes a condition with the localized fact and operator wording.
    public static function condition(array $condition, ?string $locale = null): string
    {
        return self::fact($condition['fact'], $locale).' '.__('expert.operators.'.$condition['op'],
            ['value' => self::value($condition['value'] ?? null, $locale)], $locale);
    }

    // Looks up a registered fact label even when the fact key contains dots.
    public static function fact(string $key, ?string $locale = null): string
    {
        return __('expert.facts', [], $locale)[$key];
    }

    // Formats values from rule definitions and evidence snapshots.
    public static function value(mixed $value, ?string $locale = null): string
    {
        return match (true) {
            is_bool($value) => $value ? __('expert.yes', [], $locale) : __('expert.no', [], $locale),
            is_array($value) => implode(', ', $value),
            default => (string) $value,
        };
    }
}
