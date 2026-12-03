<?php

namespace App\Modules\Expert\Services;

use App\Modules\Expert\Enums\Category;
use App\Modules\Expert\Models\ExpertRule;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Str;

final class RuleGuide
{
    // Lists every active rule in plain words for the codes panel.
    public function rules(): Collection
    {
        return ExpertRule::query()->where('active', true)->orderBy('id')->get()->map(
            // Describes one rule with its trigger and recommended action.
            static fn (ExpertRule $rule): array => [
                'code' => $rule->code, 'category' => $rule->category, 'name' => RuleText::localized($rule->name),
                'meaning' => self::meaning($rule->code, $rule->name),
                'triggers' => array_map(static fn (array $condition): string => RuleText::condition($condition), $rule->conditions['all'] ?? []),
                'action' => RuleText::template($rule->recommendation),
            ]);
    }

    // Maps each category that has rules to the code prefix its rules share, in category order.
    public function chips(): Collection
    {
        $prefixes = ExpertRule::query()->orderBy('id')->get(['code', 'category'])
            ->groupBy(static fn (ExpertRule $rule): string => $rule->category->value)
            ->map(static fn (Collection $rules): string => Str::before($rules->first()->code, '-'));

        return collect(Category::cases())->filter(static fn (Category $category): bool => $prefixes->has($category->value))
            ->mapWithKeys(static fn (Category $category): array => [$category->value => $prefixes[$category->value]]);
    }

    // Explains a rule in one plain sentence, falling back to the rule name.
    public static function meaning(string $code, array $name): string
    {
        $key = 'expert.meanings.'.$code;

        return Lang::has($key) ? __($key) : RuleText::localized($name);
    }
}
