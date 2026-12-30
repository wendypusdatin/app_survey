<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class SurveyGroup extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'module_type',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (SurveyGroup $group) {
            if (empty($group->slug)) {
                $group->slug = Str::slug($group->name) . '-' . Str::lower(Str::random(4));
            }
        });
    }

    public function surveys(): HasMany
    {
        return $this->hasMany(Survey::class);
    }
}
