<x-profiling.field field="occupation" :values="$values" />
<x-profiling.field field="occupational_status" :values="$values" as="select" :options="\App\Modules\Profiling\Enums\OccupationalStatus::cases()" />
<x-profiling.field field="educational_attainment" :values="$values" as="select" :options="\App\Modules\Profiling\Enums\EducationalAttainment::cases()" />
<x-profiling.field field="contact" :values="$values" type="tel" />
