<?php

use App\Http\Middleware\DeprecateApiV1;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')
    ->name('v1.')
    ->middleware([DeprecateApiV1::class, 'throttle:api'])
    ->group(base_path('routes/api_v1.php'));

// Le groupe v2 (BIL-304) n'a PAS ce middleware.