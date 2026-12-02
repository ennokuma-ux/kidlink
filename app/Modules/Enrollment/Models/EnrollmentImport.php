<?php

namespace App\Modules\Enrollment\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EnrollmentImport extends Model
{
    use HasUuids;

    protected $fillable = ['user_id', 'expires_at', 'confirmed_at'];

    protected $casts = ['expires_at' => 'datetime', 'confirmed_at' => 'datetime'];

    // Returns the staged rows for this upload.
    public function rows(): HasMany
    {
        return $this->hasMany(EnrollmentImportRow::class);
    }
}
