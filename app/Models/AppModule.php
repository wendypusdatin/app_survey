<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class AppModule extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'code',
        'name',
        'badge_color',
        'use_assessment_standard',
        'use_period_label',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'use_assessment_standard' => 'boolean',
            'use_period_label' => 'boolean',
            'is_active' => 'boolean',
        ];
    }
}
