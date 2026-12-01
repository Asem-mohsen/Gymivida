<?php

namespace App\Services;

use App\Models\ComparisonRow;
use App\Models\Product;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Data for the /compare pages: the comparison rows (Filament-managed) plus,
 * per row, the active plans that include its linked features, so plan
 * availability on these pages always matches the pricing section.
 */
class ComparisonService
{
    /** Comparison sub-pages: seo key => route name. Order = order on the hub. */
    public const PAGES = [
        'compare_spreadsheets' => 'compare.spreadsheets',
        'compare_traditional' => 'compare.traditional',
        'compare_competitors' => 'compare.competitors',
    ];

    /**
     * @return Collection<int, array{
     *   key: string, dimension: string, description: ?string, question: ?string,
     *   gymivida: array{status: \App\Enums\ComparisonStatus, note: ?string},
     *   spreadsheet: array{status: \App\Enums\ComparisonStatus, note: ?string},
     *   manual: array{status: \App\Enums\ComparisonStatus, note: ?string},
     *   traditional: array{status: \App\Enums\ComparisonStatus, note: ?string},
     *   plans: list<array{name: string, limit: ?int}>, all_plans: bool
     * }>
     */
    public function rows(?string $locale = null): Collection
    {
        $locale ??= app()->getLocale();
        $ttl = now()->addMinutes((int) config('app.home_page_cache_ttl', 10));

        return Cache::remember('compare_rows_'.$locale, $ttl, function () use ($locale) {
            try {
                $rows = ComparisonRow::query()->active()->ordered()->get();
                $products = Product::query()
                    ->where('is_active', true)
                    ->with(['features' => fn ($q) => $q->where('is_active', true)])
                    ->orderBy('monthly_price')
                    ->get();
            } catch (\Throwable) {
                return collect(); // table missing (fresh install before migrate)
            }

            return $rows->map(function (ComparisonRow $row) use ($locale, $products) {
                $keys = array_values(array_filter((array) $row->feature_keys));
                $plans = [];

                if ($keys !== []) {
                    foreach ($products as $product) {
                        $features = $product->features->keyBy('key');
                        if (collect($keys)->every(fn ($k) => $features->has($k))) {
                            $limit = $features->get($keys[0])?->pivot?->limit;
                            $plans[] = [
                                'name' => $product->getTranslation('name', $locale),
                                'limit' => $limit !== null && $limit !== '' ? (int) $limit : null,
                            ];
                        }
                    }
                }

                $data = [
                    'key' => $row->key,
                    'dimension' => $row->text('dimension', $locale),
                    'description' => $row->text('description', $locale),
                    'question' => $row->text('vendor_question', $locale),
                    'gymivida' => ['status' => $row->status('gymivida'), 'note' => $row->text('gymivida_note', $locale)],
                    'plans' => $plans,
                    'all_plans' => $keys !== [] && count($plans) === $products->count() && $products->isNotEmpty(),
                ];

                foreach (ComparisonRow::ALTERNATIVES as $alt) {
                    $data[$alt] = ['status' => $row->status($alt), 'note' => $row->text("{$alt}_note", $locale)];
                }

                return $data;
            })->values();
        });
    }

    /** Count of Gymivida statuses, e.g. ['available' => 15, 'partial' => 2, ...]. */
    public function gymividaSummary(Collection $rows): array
    {
        return $rows->countBy(fn ($r) => $r['gymivida']['status']->value)->all();
    }
}
