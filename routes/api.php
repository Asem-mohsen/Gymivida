<?php

use App\Http\Controllers\ContactUsController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\FeatureController;
use App\Http\Controllers\SubscriptionController;
use Illuminate\Support\Facades\Route;

// The third value gives each route its own counter; without it they share one per visitor.
Route::post('/subscription/upgrade', [SubscriptionController::class, 'upgrade'])->middleware('throttle:10,1,upgrade');

Route::prefix('v1')->group(function () {
    Route::post('/contact', [ContactUsController::class, 'store'])->middleware('throttle:5,1,contact');
    Route::get('/products', [ProductController::class, 'getActiveProducts']);
    Route::get('/products/{id}', [ProductController::class, 'getActiveProductById']);

    Route::post('/features', [FeatureController::class, 'getActiveFeatures']);
});

