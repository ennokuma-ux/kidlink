<?php

namespace App\Modules\Eccd\Services;

use App\Modules\Eccd\Models\EccdEvaluation;
use Illuminate\Support\Facades\DB;

class EccdInterpretationTexts
{
    // Reads the current locale and fallback wording with one reference query.
    public function localized(): array
    {
        $locale = app()->getLocale();
        $fallback = config('app.fallback_locale');
        $rows = DB::table('eccd_interpretation_texts')->whereIn('locale', [$locale, $fallback])->get();
        $texts = [];
        foreach ($rows->groupBy('locale')->only([$fallback, $locale]) as $language => $entries) {
            foreach ($entries as $row) {
                $texts[$language][$row->band_id][$row->domain_key] = [
                    'meaning' => $row->meaning, 'activities' => json_decode($row->activities, true, flags: JSON_THROW_ON_ERROR),
                ];
            }
        }

        return array_replace_recursive($texts[$fallback] ?? [], $texts[$locale] ?? []);
    }

    // Combines the overall meaning with the most useful area to practice and an activity.
    public function summary(EccdEvaluation $evaluation, array $domains, array $texts): string
    {
        $overall = $texts[$evaluation->interpretation_band][''] ?? null;
        $focus = null;
        foreach ($domains as $domain) {
            if ($domain['text'] !== null && ($focus === null || $domain['score'] < $focus['score'])) {
                $focus = $domain;
            }
        }

        $child = $evaluation->student->first_name;
        $meaning = $overall === null ? __('eccd_terms.no_overall_meaning', ['child' => $child])
            : str_replace(':child', $child, $overall['meaning']);
        $activity = $overall['activities'][0] ?? null;
        if ($focus !== null) {
            $meaning .= ' '.$focus['text']['meaning'];
            $activity = $focus['text']['activities'][0];
        }

        return $activity === null ? $meaning : $meaning.' '.__('eccd_terms.try_activity', ['activity' => $activity]);
    }
}
