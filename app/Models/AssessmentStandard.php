<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AssessmentStandard extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'code',
        'name',
        'category',
        'description',
        'low_max_score',
        'medium_max_score',
        'low_label',
        'medium_label',
        'high_label',
        'criteria_items',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'low_max_score' => 'decimal:2',
            'medium_max_score' => 'decimal:2',
            'criteria_items' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function evaluateScore(float $score): string
    {
        if ($score <= (float) $this->low_max_score) {
            return $this->low_label;
        }

        if ($score <= (float) $this->medium_max_score) {
            return $this->medium_label;
        }

        return $this->high_label;
    }
}
