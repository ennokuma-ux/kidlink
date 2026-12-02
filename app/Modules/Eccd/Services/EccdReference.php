<?php

namespace App\Modules\Eccd\Services;

use App\Modules\Eccd\Enums\Instrument;
use App\Modules\Eccd\Models\EccdInstrument;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class EccdReference
{
    private array $metadata = [];

    private ?Collection $instruments = null;

    // Returns the imported booklets in ascending age order.
    public function instruments(): Collection
    {
        return $this->instruments ??= EccdInstrument::query()->orderBy('age_min_months')->get()->keyBy('code.value');
    }

    // Locates the booklet covering the given age in completed months.
    public function forAge(int $months): ?EccdInstrument
    {
        // Matches the inclusive age bounds published for the booklet.
        return $this->instruments()->first(function (EccdInstrument $booklet) use ($months): bool {
            return $booklet->age_min_months <= $months && $booklet->age_max_months >= $months;
        });
    }

    // Resolves one current booklet by its official code.
    public function booklet(Instrument $instrument): EccdInstrument
    {
        return $this->instruments()->get($instrument->value);
    }

    // Returns the supplemental reference data imported from one official file.
    public function metadata(string $file): array
    {
        return $this->metadata[$file] ??= json_decode(
            DB::table('eccd_reference_versions')->where('file', $file.'.json')->value('metadata'),
            true,
            flags: JSON_THROW_ON_ERROR,
        );
    }

    // Returns the examiner's narrative prompts in booklet order.
    public function noteFields(): array
    {
        $notes = [];
        foreach ($this->metadata('examiner-notes')['fields'] as $field) {
            if ($field['multiline'] ?? false) {
                $notes[$field['key']] = $field['label'];
            }
        }

        return $notes;
    }
}
