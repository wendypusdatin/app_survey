<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class ReusableLabel extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'source_type',
        'description',
        'options',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'options' => 'array',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (ReusableLabel $label) {
            if (empty($label->slug)) {
                $label->slug = Str::slug($label->name) . '-' . Str::lower(Str::random(4));
            }
        });
    }

    public function getResolvedOptions(?string $parentCode = null): array
    {
        return match ($this->source_type) {
            'region_province' => Region::provinces()
                ->orderBy('name')
                ->get()
                ->map(fn ($r) => ['value' => $r->code, 'label' => $r->name, 'score' => 0])
                ->toArray(),

            'region_regency' => Region::regencies($parentCode)
                ->orderBy('name')
                ->get()
                ->map(fn ($r) => ['value' => $r->code, 'label' => $r->name, 'score' => 0])
                ->toArray(),

            'region_district' => Region::districts($parentCode)
                ->orderBy('name')
                ->get()
                ->map(fn ($r) => ['value' => $r->code, 'label' => $r->name, 'score' => 0])
                ->toArray(),

            'organization' => Organization::where('is_active', true)
                ->orderBy('name')
                ->get()
                ->map(fn ($o) => ['value' => (string) $o->id, 'label' => $o->name, 'score' => 0])
                ->toArray(),

            'assessment' => AssessmentStandard::where('is_active', true)
                ->orderBy('name')
                ->get()
                ->map(fn ($a) => ['value' => (string) $a->id, 'label' => $a->name, 'score' => 0])
                ->toArray(),

            default => $this->options ?? [],
        };
    }
}
