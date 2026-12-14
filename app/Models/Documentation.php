<?php

namespace App\Models;

use App\Enums\AppLocale;
use App\Enums\DocumentationType;
use Illuminate\Database\Eloquent\Model;

class Documentation extends Model
{
    protected $fillable = [
        'type',
        'locale',
        'file_path',
        'file_name',
    ];

    protected $casts = [
        'type' => DocumentationType::class,
        'locale' => AppLocale::class,
    ];

    /**
     * Get documentation by type for a locale, falling back to English when missing.
     */
    public static function getByType(string $type, ?string $locale = null): ?self
    {
        $resolvedLocale = AppLocale::normalize($locale)->value;

        $documentation = static::query()
            ->where('type', $type)
            ->where('locale', $resolvedLocale)
            ->first();

        if ($documentation || $resolvedLocale === AppLocale::En->value) {
            return $documentation;
        }

        return static::query()
            ->where('type', $type)
            ->where('locale', AppLocale::En->value)
            ->first();
    }

    /**
     * Download URL for this documentation, in the language of the page that shows it:
     * /ar pages link to ?locale=ar even when only the English PDF exists (getByType falls
     * back to it), so the Arabic PDF is served as soon as it is uploaded.
     */
    public function getFileUrlAttribute(): ?string
    {
        if (!$this->file_path) {
            return null;
        }

        $type = $this->type instanceof DocumentationType
            ? $this->type->value
            : (string) $this->type;

        $locale = AppLocale::normalize(app()->getLocale())->value;

        return route('download.documentation', [
            'type' => $type,
            'locale' => $locale,
        ]);
    }
}
