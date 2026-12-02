<?php

namespace App\Modules\Eccd\Models;

use App\Modules\Eccd\Enums\ScoreType;
use Illuminate\Database\Eloquent\Model;

class EccdInterpretationBand extends Model
{
    public $timestamps = false;

    protected $casts = ['type' => ScoreType::class];
}
