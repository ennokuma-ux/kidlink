<?php

namespace App\Modules\Enrollment\Models;

use App\Modules\Enrollment\Enums\ImportRowStatus;
use Illuminate\Database\Eloquent\Model;

class EnrollmentImportRow extends Model
{
    public $timestamps = false;

    protected $fillable = ['number', 'label', 'payload', 'errors', 'status'];
    protected $hidden = ['payload'];

    protected $casts = [
        'label' => 'encrypted',
        'payload' => 'encrypted:array',
        'errors' => 'array',
        'status' => ImportRowStatus::class,
    ];
}
