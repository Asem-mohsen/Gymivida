<?php

namespace App\Http\Controllers;

use App\Support\LegalDocuments;

class LegalController extends Controller
{
    public function index()
    {
        return view('legal.index');
    }

    public function terms()
    {
        return $this->document('terms');
    }

    public function privacy()
    {
        return $this->document('privacy');
    }

    public function cookies()
    {
        return $this->document('cookies');
    }

    public function dataProcessing()
    {
        return $this->document('data-processing');
    }

    public function dataRetention()
    {
        return $this->document('data-retention');
    }

    private function document(string $slug)
    {
        $locale = app()->getLocale();

        return view('legal.show', [
            'slug' => $slug,
            'seoPage' => str_replace('-', '_', $slug),
            'meta' => LegalDocuments::meta($slug),
            'updated' => LegalDocuments::updatedLabel($slug, $locale),
            'document' => LegalDocuments::render($slug, $locale),
        ]);
    }
}
