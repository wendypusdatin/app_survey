<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QuestionType extends Model
{
    protected $fillable = [
        'category_code',
        'category_name',
        'category_order',
        'code',
        'name',
        'description',
        'preview_mode',
        'preview_sample',
        'builder_capabilities',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'preview_sample' => 'array',
            'builder_capabilities' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class);
    }
}
