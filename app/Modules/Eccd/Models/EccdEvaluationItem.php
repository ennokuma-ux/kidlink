<?php

namespace App\Modules\Eccd\Models;

use App\Modules\Eccd\Enums\Mark;
use Illuminate\Database\Eloquent\Model;

class EccdEvaluationItem extends Model
{
    public $timestamps = false;

    protected $fillable = ['item_id', 'mark', 'comment'];

    protected $casts = ['mark' => Mark::class];
}
