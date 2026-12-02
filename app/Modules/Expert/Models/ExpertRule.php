<?php

namespace App\Modules\Expert\Models;

use App\Modules\Expert\Enums\Category;
use App\Modules\Expert\Enums\Dimension;
use App\Modules\Expert\Enums\RuleStatus;
use App\Modules\Expert\Enums\Severity;
use Illuminate\Database\Eloquent\Model;

class ExpertRule extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'name' => 'array', 'recommendation' => 'array', 'category' => Category::class,
        'severity' => Severity::class, 'status' => RuleStatus::class, 'source' => 'array',
        'per' => Dimension::class, 'conditions' => 'array', 'actions' => 'array',
        'active' => 'boolean', 'version' => 'integer',
    ];

    // Returns the historical rule data needed to explain a recommendation.
    public function snapshot(): array
    {
        return $this->attributesToArray();
    }
}
