<?php

namespace App\Modules\Eccd\Models;

use App\Modules\Eccd\Enums\Instrument;
use App\Modules\Eccd\Enums\ItemSection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EccdItem extends Model
{
    public $timestamps = false;

    protected $casts = [
        'instrument' => Instrument::class,
        'section' => ItemSection::class,
        'parental_report_allowed' => 'boolean',
        'must_be_elicited' => 'boolean',
    ];

    // Finds the item's official domain and its key for the checklist.
    public function domain(): BelongsTo
    {
        return $this->belongsTo(EccdDomain::class, 'domain_id');
    }
}
