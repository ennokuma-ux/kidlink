<?php

namespace App\Modules\Profiling\Enums;

enum EducationalAttainment: string
{
    case ElementaryGraduate = 'elementary_graduate';
    case HighSchoolGraduate = 'high_school_graduate';
    case CollegeGraduate = 'college_graduate';
    case TechnicalVocationalGraduate = 'technical_vocational_graduate';
    case Masteral = 'masteral';
    case Doctoral = 'doctoral';

    // Returns the localized educational attainment label.
    public function label(): string
    {
        return __('profiling.education.'.$this->value);
    }
}
