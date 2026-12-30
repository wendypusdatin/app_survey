<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Region extends Model
{
    protected $fillable = [
        'code',
        'dukcapil_code',
        'parent_code',
        'level',
        'name',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'parent_code', 'code');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Region::class, 'parent_code', 'code');
    }

    public function scopeProvinces($query)
    {
        return $query->where('level', 'province')->where('is_active', true);
    }

    public function scopeRegencies($query, ?string $provinceCode = null)
    {
        return $query->where('level', 'regency')
            ->where('is_active', true)
            ->when($provinceCode, fn ($q) => $q->where('parent_code', $provinceCode));
    }

    public function scopeDistricts($query, ?string $regencyCode = null)
    {
        return $query->where('level', 'district')
            ->where('is_active', true)
            ->when($regencyCode, fn ($q) => $q->where('parent_code', $regencyCode));
    }
}
