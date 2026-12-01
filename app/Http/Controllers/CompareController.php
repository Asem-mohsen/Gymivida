<?php

namespace App\Http\Controllers;

use App\Services\ComparisonService;
use App\Services\SeoService;
use Illuminate\View\View;

/**
 * /{locale}/compare: why choose Gymivida over spreadsheets, paper,
 * traditional gym software and other vendors. Rows come from
 * comparison_rows (Filament); page copy from lang/{en,ar}/compare.php.
 */
class CompareController extends Controller
{
    public function __construct(
        protected ComparisonService $comparison,
        protected SeoService $seo,
    ) {}

    public function index(): View
    {
        $rows = $this->comparison->rows();

        return view('compare.index', $this->shared($rows) + [
            'summary' => $this->comparison->gymividaSummary($rows),
        ]);
    }

    public function spreadsheets(): View
    {
        return view('compare.spreadsheets', $this->shared($this->comparison->rows()));
    }

    public function traditional(): View
    {
        return view('compare.traditional', $this->shared($this->comparison->rows()));
    }

    public function competitors(): View
    {
        return view('compare.competitors', $this->shared($this->comparison->rows()));
    }

    private function shared($rows): array
    {
        return [
            'rows' => $rows,
            'trialDays' => $this->seo->trialDays(),
        ];
    }
}
