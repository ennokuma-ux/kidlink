<?php

namespace App\Modules\Eccd\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EccdDomainScore extends Model
{
    public $timestamps = false;

    protected $fillable = ['domain_id', 'raw', 'scaled'];

    // Finds the official domain whose raw score was converted.
    public function domain(): BelongsTo
    {
        return $this->belongsTo(EccdDomain::class);
    }
}
