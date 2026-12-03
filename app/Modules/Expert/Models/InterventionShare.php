<?php

namespace App\Modules\Expert\Models;

use Illuminate\Database\Eloquent\Model;

class InterventionShare extends Model
{
    protected $fillable = ['student_id', 'shared_by', 'worker_name', 'area', 'note'];

    // Builds the plain-language message variables shared by the inbox and the parent page.
    public function messageParameters(string $child): array
    {
        return [
            'worker' => $this->worker_name,
            'child' => $child,
            'area' => $this->area,
        ];
    }

    // Chooses the parent-facing wording for an overall or area-specific discussion.
    public function messageKey(): string
    {
        return $this->area === null ? 'interventions.message' : 'interventions.message_area';
    }
}
