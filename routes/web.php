<?php

use App\Http\Controllers\CompareController;
use App\Http\Controllers\DemoController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LegalController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\OutboundController;
use App\Http\Controllers\RegistrationApiController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\SocialRegistrationController;
use Illuminate\Support\Facades\Route;

// Redirect root to default locale, keeping the query string (UTMs / click IDs for GA4).
Route::get('/', function (\Illuminate\Http\Request $request) {
    $query = (string) $request->server('QUERY_STRING');

    return redirect('/' . config('app.fallback_locale', 'en') . ($query ? '?' . $query : ''), 301);
});

// Links to gymivida.com: adds this visitor's signed touches (?gv_at=) at click time.
Route::get('/out/gymivida', [OutboundController::class, 'gymivida'])
    ->middleware('throttle:60,1')
    ->name('out.gymivida');

// Locale switcher route
Route::post('/locale/switch', [LocaleController::class, 'switch'])->name('locale.switch');

// Download route: no locale prefix so it always hits Laravel and returns the PDF (not HTML)
Route::get('/download/documentation/{type}', [HomeController::class, 'downloadDocumentation'])
    ->where('type', 'documentation|registration')
    ->name('download.documentation');

Route::prefix('api/v1/registration')
    ->middleware('throttle:60,1')
    ->controller(RegistrationApiController::class)
    ->group(function () {
        Route::post('/start', 'start')->name('registration.api.start');
        Route::get('/current', 'show')->name('registration.api.current');
        Route::post('/draft', 'saveDraft')->name('registration.api.draft');
        Route::post('/step', 'submitStep')->name('registration.api.step');
        Route::post('/upload', 'upload')->name('registration.api.upload');
        Route::post('/submit', 'submit')->name('registration.api.submit');
    });

// Social sign-up for the register form. OAuth runs on the gym platform (gymivida.com);
// these routes only start it and redeem the single-use code it returns. No locale prefix,
// so the platform's return_url allowlist needs a single entry.
Route::post('/auth/social/{provider}', [SocialRegistrationController::class, 'redirect'])
    ->where('provider', 'google|facebook')
    ->middleware('throttle:10,1')
    ->name('registration.social.redirect');
Route::get('/auth/social/callback', [SocialRegistrationController::class, 'callback'])
    ->middleware('throttle:20,1')
    ->name('registration.social.callback');
Route::post('/api/v1/registration/social/unlink', [SocialRegistrationController::class, 'unlink'])
    ->middleware('throttle:20,1')
    ->name('registration.api.social.unlink');

// Localized routes
Route::prefix('{locale}')->where(['locale' => 'en|ar'])->group(function () {
    Route::get('/', [HomeController::class, 'index'])->name('home');
    // Legal documents (text: resources/legal/*.md, registry: App\Support\LegalDocuments)
    Route::get('/terms', [LegalController::class, 'terms'])->name('terms');
    Route::get('/privacy', [LegalController::class, 'privacy'])->name('privacy');
    Route::prefix('legal')->controller(LegalController::class)->group(function () {
        Route::get('/', 'index')->name('legal.index');
        Route::get('/cookies', 'cookies')->name('legal.cookies');
        Route::get('/data-processing', 'dataProcessing')->name('legal.data_processing');
        Route::get('/data-retention', 'dataRetention')->name('legal.data_retention');
    });
    Route::get('/faq', [HomeController::class, 'faqs'])->name('faqs');
    Route::get('/pricing', [HomeController::class, 'pricing'])->name('pricing');

    // Comparison pages (rows: Filament → Comparison Rows; copy: lang/*/compare.php)
    Route::prefix('compare')->controller(CompareController::class)->group(function () {
        Route::get('/', 'index')->name('compare.index');
        Route::get('/gymivida-vs-spreadsheets', 'spreadsheets')->name('compare.spreadsheets');
        Route::get('/gymivida-vs-traditional-gym-management', 'traditional')->name('compare.traditional');
        Route::get('/gymivida-vs-competitors', 'competitors')->name('compare.competitors');
    });

    Route::get('/register', [RegistrationController::class, 'show'])->name('registration.show');
    Route::get('/register/success', [RegistrationController::class, 'success'])->name('registration.success');

    // "Try Interactive Demo". The platform's "Exit demo" / expired pages link to /{locale}/demo.
    Route::get('/demo', [DemoController::class, 'show'])->name('demo.show');
    Route::post('/demo', [DemoController::class, 'store'])->middleware('throttle:10,1')->name('demo.store');
    Route::get('/demo/launch', [DemoController::class, 'launch'])->middleware('throttle:20,1')->name('demo.launch');
});

// Unknown URLs: the branded 404 (resources/views/errors/404.blade.php). As a route, not the
// bare exception page, so it runs through the web middleware: /ar/... renders in Arabic.
Route::fallback(fn () => abort(404));
