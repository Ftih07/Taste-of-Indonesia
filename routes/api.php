<?php

use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

// Businesses near a lat/lng (or all with coordinates), used by the home page map.
Route::get('/nearby-businesses', [HomeController::class, 'getNearbyBusinesses']);
