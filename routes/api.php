<?php

use App\Modules\Nominatif\Http\Controllers\Api\NominatifApiController;
use Illuminate\Support\Facades\Route;

// US-12.5: API v1 hanya-baca; token Sanctum dengan ability, kedaluwarsa 90 hari, dibatasi laju.
Route::prefix('v1')->middleware(['auth:sanctum', 'abilities:nominatif:read', 'throttle:60,1'])->group(function () {
    Route::get('/nominatif', [NominatifApiController::class, 'index'])->name('api.v1.nominatif');
});
