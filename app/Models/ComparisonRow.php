<?php

namespace App\Models;

use App\Enums\ComparisonStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * One dimension of the /compare tables (e.g. "QR check-in"), with Gymivida's
 * verified status and how spreadsheets, paper and traditional software compare.
 * Edited in Filament → Content Management → Comparison Rows.
 */
class ComparisonRow extends Model
{
    public const ALTERNATIVES = ['spreadsheet', 'manual', 'traditional'];

    protected $fillable = [
        'key', 'sort_order', 'is_active', 'feature_keys',
        'dimension_en', 'dimension_ar', 'description_en', 'description_ar',
        'gymivida_status', 'gymivida_note_en', 'gymivida_note_ar',
        'spreadsheet_status', 'spreadsheet_note_en', 'spreadsheet_note_ar',
        'manual_status', 'manual_note_en', 'manual_note_ar',
        'traditional_status', 'traditional_note_en', 'traditional_note_ar',
        'vendor_question_en', 'vendor_question_ar',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
        'feature_keys' => 'array',
        'gymivida_status' => ComparisonStatus::class,
        'spreadsheet_status' => ComparisonStatus::class,
        'manual_status' => ComparisonStatus::class,
        'traditional_status' => ComparisonStatus::class,
    ];

    protected static function booted(): void
    {
        static::saved(fn () => static::forgetPublicCaches());
        static::deleted(fn () => static::forgetPublicCaches());
    }

    public static function forgetPublicCaches(): void
    {
        foreach (['en', 'ar'] as $locale) {
            Cache::forget('compare_rows_'.$locale);
        }
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    /** A localized text column, e.g. text('gymivida_note'), falling back to English. */
    public function text(string $field, ?string $locale = null): ?string
    {
        $locale = ($locale ?? app()->getLocale()) === 'ar' ? 'ar' : 'en';
        $value = $this->getAttribute("{$field}_{$locale}");

        return filled($value) ? $value : $this->getAttribute("{$field}_en");
    }

    public function status(string $column): ComparisonStatus
    {
        $value = $this->getAttribute("{$column}_status");

        return $value instanceof ComparisonStatus ? $value : ComparisonStatus::NotSupported;
    }
}
