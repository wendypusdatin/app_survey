<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class SurveyResponse extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'survey_id',
        'user_id',
        'organization_id',
        'province_code',
        'regency_code',
        'district_code',
        'respondent_name',
        'respondent_email',
        'respondent_token',
        'ip_address',
        'user_agent',
        'total_score',
        'assessment_result',
        'is_test',
        'submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'total_score' => 'decimal:2',
            'is_test' => 'boolean',
            'submitted_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (SurveyResponse $response) {
            if (empty($response->respondent_token)) {
                $response->respondent_token = Str::random(40);
            }
        });
    }

    public function survey(): BelongsTo
    {
        return $this->belongsTo(Survey::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function province(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'province_code', 'code');
    }

    public function regency(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'regency_code', 'code');
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'district_code', 'code');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(ResponseAnswer::class);
    }
}
