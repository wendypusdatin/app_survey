<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Question extends Model
{
    use HasFactory;

    protected $fillable = [
        'survey_id',
        'question_group_id',
        'question_type_id',
        'reusable_label_id',
        'code',
        'question_text',
        'help_text',
        'question_type',
        'options',
        'matrix_rows',
        'matrix_columns',
        'scale_1_label',
        'scale_2_label',
        'matrix_columns_secondary',
        'mask_pattern',
        'mask_placeholder',
        'weight',
        'is_required',
        'sort_order',
        'condition_rules',
        'is_active',
    ];

    protected $casts = [
        'options' => 'array',
        'matrix_rows' => 'array',
        'matrix_columns' => 'array',
        'matrix_columns_secondary' => 'array',
        'condition_rules' => 'array',
        'weight' => 'decimal:2',
        'is_required' => 'boolean',
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (Question $question) {
            if (blank($question->code)) {
                $next = (self::where('survey_id', $question->survey_id)->max('sort_order') ?? 0) + 1;
                $question->code = 'P' . str_pad((string) $next, 2, '0', STR_PAD_LEFT);
            }
            if (blank($question->question_type)) {
                $question->question_type = QuestionType::where('id', $question->question_type_id)->value('code') ?? 'short_text';
            }
            if (blank($question->sort_order)) {
                $question->sort_order = (self::where('survey_id', $question->survey_id)->max('sort_order') ?? 0) + 1;
            }
        });
    }

    public function survey(): BelongsTo
    {
        return $this->belongsTo(Survey::class);
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(QuestionGroup::class, 'question_group_id');
    }

    public function typeDefinition(): BelongsTo
    {
        return $this->belongsTo(QuestionType::class, 'question_type_id');
    }

    public function reusableLabel(): BelongsTo
    {
        return $this->belongsTo(ReusableLabel::class);
    }

    public function getEffectiveOptions(): array
    {
        if ($this->reusable_label_id && $this->reusableLabel) {
            return $this->reusableLabel->items ?? [];
        }

        return $this->options ?? [];
    }

    public function getEffectiveMatrixColumns(): array
    {
        if ($this->reusable_label_id && $this->reusableLabel) {
            return $this->reusableLabel->items ?? [];
        }

        return $this->matrix_columns ?? [];
    }
}
