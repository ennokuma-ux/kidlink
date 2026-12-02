<?php

namespace App\Modules\SchoolYear\Models;

use Illuminate\Database\Eloquent\Model;

class CenterSetting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $casts = ['value' => 'json'];
}
