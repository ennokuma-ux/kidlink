<?php

namespace App\Modules\Eccd\Models;

use App\Modules\Eccd\Enums\Instrument;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EccdDomain extends Model
{
    public $timestamps = false;

    protected $casts = ['instrument' => Instrument::class];

    // Lists the official test items in their printed order.
    public function items(): HasMany
    {
        return $this->hasMany(EccdItem::class, 'domain_id')->orderBy('number');
    }
}
