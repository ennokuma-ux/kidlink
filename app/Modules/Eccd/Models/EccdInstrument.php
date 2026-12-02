<?php

namespace App\Modules\Eccd\Models;

use App\Modules\Eccd\Enums\Instrument;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EccdInstrument extends Model
{
    public $timestamps = false;

    protected $casts = [
        'code' => Instrument::class,
        'assessment_windows' => 'array',
        'rules' => 'array',
    ];

    // Lists the domains in the order they appear in this booklet.
    public function domains(): HasMany
    {
        return $this->hasMany(EccdDomain::class, 'instrument', 'code')->orderBy('position');
    }
}
