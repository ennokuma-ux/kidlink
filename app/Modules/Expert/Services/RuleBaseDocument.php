<?php

namespace App\Modules\Expert\Services;

final class RuleBaseDocument
{
    // Generates a stable English Appendix L reference directly from rule definitions.
    public function render(array $rules): string
    {
        $lines = ['# KidLink expert rule base', '', 'Generated from `database/data/expert/rules.json`.', ''];
        foreach ($rules as $rule) {
            $lines[] = '## '.$rule['code'].' '.$rule['name']['en'];
            $lines[] = '';
            $lines[] = '- Status: '.__('expert.rule_status.'.$rule['status'], [], 'en');
            $lines[] = '- Severity: '.__('expert.severity.'.$rule['severity'], [], 'en');
            $lines[] = '- Version: '.$rule['version'];
            $lines[] = '- Source: '.$rule['source']['citation'];
            $lines[] = $rule['per'] === null ? '- Scope: Per child' : '- Scope: Per '.$rule['per'];
            $lines[] = '- IF all of the following are true';
            foreach ($rule['when']['all'] as $condition) {
                $lines[] = '  - '.RuleText::condition($condition, 'en');
            }
            if (isset($rule['then']['recommend'])) {
                $lines[] = '- THEN '.RuleText::template($rule['then']['recommend'], 'en');
            }
            foreach ($rule['then']['assert'] ?? [] as $assertion) {
                $lines[] = '- THEN assert '.RuleText::condition($assertion + ['op' => '='], 'en');
            }
            $lines[] = '';
        }

        return implode("\n", $lines);
    }
}
