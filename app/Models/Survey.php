<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Survey extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'survey_group_id',
        'assessment_standard_id',
        'created_by',
        'module_type',
        'title',
        'slug',
        'short_code',
        'description',
        'welcome_message',
        'closing_message',
        'visibility',
        'status',
        'period_label',
        'starts_at',
        'ends_at',
        'max_responses',
        'allow_multiple_submissions',
        'require_region',
        'require_organization',
        'settings',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'allow_multiple_submissions' => 'boolean',
            'require_region' => 'boolean',
            'require_organization' => 'boolean',
            'settings' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Survey $survey) {
            if (empty($survey->slug)) {
                $survey->slug = Str::slug($survey->title) . '-' . Str::lower(Str::random(5));
            }
            if (empty($survey->short_code)) {
                $survey->short_code = self::generateUniqueShortCode($survey->module_type ?? 'survey');
            } else {
                $survey->short_code = strtolower(trim($survey->short_code));
            }
            if (empty($survey->created_by) && auth()->check()) {
                $survey->created_by = auth()->id();
            }
        });
    }

    public static function generateUniqueShortCode(string $moduleType = 'survey'): string
    {
        $prefix = strtolower(substr(preg_replace('/[^a-zA-Z]/', '', $moduleType) ?: 's', 0, 1));
        $alphabet = '23456789abcdefghjkmnpqrstuvwxyz';
        $len = strlen($alphabet);

        do {
            $rand = '';
            for ($i = 0; $i < 5; $i++) {
                $rand .= $alphabet[random_int(0, $len - 1)];
            }
            $code = $prefix . '-' . $rand;
        } while (self::where('short_code', $code)->exists());

        return $code;
    }

    public function getShortUrlAttribute(): string
    {
        return url('/' . $this->short_code);
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(SurveyGroup::class, 'survey_group_id');
    }

    public function assessmentStandard(): BelongsTo
    {
        return $this->belongsTo(AssessmentStandard::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function questionGroups(): HasMany
    {
        return $this->hasMany(QuestionGroup::class)->orderBy('sort_order');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class)->orderBy('sort_order');
    }

    public function responses(): HasMany
    {
        return $this->hasMany(SurveyResponse::class);
    }
}
