<?php

use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

// Businesses near a lat/lng: the home page "near me" list (used when no Maps key is set).
Route::get('/nearby-businesses', [HomeController::class, 'getNearbyBusinesses']);

// Every business with coordinates: the home page map.
Route::get('/map-businesses', [HomeController::class, 'mapBusinesses'])->name('api.map-businesses');
